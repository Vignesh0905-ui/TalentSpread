<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth_check.php';
requireRole('company');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/portal_security.php';

portal_require_post();
portal_verify_csrf();

$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    portal_abort(403, 'Access Denied');
}

$house = portal_get_owned_house($conn, $userId);
if ($house === null) {
    portal_flash_set('danger', 'Set up your production house first.');
    portal_redirect('index1.php#home');
}

$houseId = (int) $house['id'];
$action = portal_post_text('action');
if ($action !== 'update_status') {
    portal_abort(400, 'Invalid request.');
}

$rawAppId = portal_post_text('application_id');
$appId = ctype_digit($rawAppId) ? (int) $rawAppId : 0;
$newStatus = portal_post_text('status');
$note = portal_post_text('note');

$allowedTargets = ['under_review', 'shortlisted', 'interview', 'approved', 'rejected'];
if ($appId <= 0 || !in_array($newStatus, $allowedTargets, true) || portal_strlen($note) > 1000) {
    portal_flash_set('danger', 'Invalid status update request.');
    portal_redirect('index1.php#applications');
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare(
        'SELECT a.id, a.status
         FROM applications a
         INNER JOIN openings o ON o.id = a.opening_id
         WHERE a.id = ? AND o.production_house_id = ?
         LIMIT 1 FOR UPDATE'
    );
    $stmt->bind_param('ii', $appId, $houseId);
    $stmt->execute();
    $app = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$app) {
        $conn->rollback();
        portal_abort(404, 'Application not found.');
    }

    $fromStatus = (string) $app['status'];
    if ($fromStatus === 'withdrawn') {
        $conn->rollback();
        portal_flash_set('danger', 'Withdrawn applications cannot be updated.');
        portal_redirect('index1.php#applications');
    }

    if ($fromStatus === $newStatus) {
        $conn->rollback();
        portal_flash_set('success', 'Application is already marked as ' . portal_label($newStatus) . '.');
        portal_redirect('index1.php#applications');
    }

    $upd = $conn->prepare('UPDATE applications SET status = ?, reviewed_at = NOW() WHERE id = ?');
    $upd->bind_param('si', $newStatus, $appId);
    $upd->execute();
    $upd->close();

    $noteVal = $note !== '' ? $note : null;
    $hist = $conn->prepare(
        'INSERT INTO application_status_history (application_id, from_status, to_status, changed_by_user_id, note)
         VALUES (?, ?, ?, ?, ?)'
    );
    $hist->bind_param('issis', $appId, $fromStatus, $newStatus, $userId, $noteVal);
    $hist->execute();
    $hist->close();

    $conn->commit();
    portal_flash_set('success', 'Application status updated to ' . portal_label($newStatus) . '.');
    portal_redirect('index1.php#applications');
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    error_log('TalentSpread company application status update failed: ' . $e->getMessage());
    portal_flash_set('danger', 'Could not update application status. Please try again.');
    portal_redirect('index1.php#applications');
}
