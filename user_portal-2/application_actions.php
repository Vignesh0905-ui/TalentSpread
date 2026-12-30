<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth_check.php';
requireRole('talent');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/portal_security.php';
require_once __DIR__ . '/../includes/public_bootstrap.php';

portal_require_post();
portal_verify_csrf();

$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    portal_abort(403, 'Access Denied');
}

$action = portal_post_text('action');
if (!in_array($action, ['submit_application', 'update_application', 'withdraw_application'], true)) {
    portal_abort(400, 'Invalid request.');
}

// Ensure talent profile exists (required FK for applications)
try {
    $profStmt = $conn->prepare('SELECT id, status FROM talent_profiles WHERE user_id = ? LIMIT 1');
    $profStmt->bind_param('i', $userId);
    $profStmt->execute();
    $profile = $profStmt->get_result()->fetch_assoc();
    $profStmt->close();
} catch (Throwable $e) {
    error_log('TalentSpread application profile lookup failed: ' . $e->getMessage());
    portal_flash_set('danger', 'We could not load your profile. Please try again.');
    portal_redirect('index2.php#application');
}

if (!$profile) {
    portal_flash_set('danger', 'Please create your talent profile before applying to openings.');
    portal_redirect('index2.php?edit_profile=1#profile');
}

if (($profile['status'] ?? '') === 'suspended') {
    portal_flash_set('danger', 'Your profile is suspended and cannot submit or change applications right now.');
    portal_redirect('index2.php#application');
}

$profileId = (int) $profile['id'];

function app_parse_rate(string $rawRate, string $rawCurrency, array &$errors): array
{
    $rate = null;
    $currency = strtoupper(trim($rawCurrency));

    if ($rawRate !== '') {
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $rawRate)) {
            $errors[] = 'Expected rate must be a non-negative number with up to 2 decimal places.';
        } else {
            $num = (float) $rawRate;
            if ($num < 0 || $num > 9999999999.99) {
                $errors[] = 'Expected rate is outside the allowed range.';
            } else {
                $rate = number_format($num, 2, '.', '');
            }
        }
    }

    if ($rate !== null) {
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $errors[] = 'Currency must be a 3-letter code (for example INR or USD) when an expected rate is entered.';
        }
    } else {
        $currency = $currency !== '' ? $currency : null;
        if ($currency !== null && !preg_match('/^[A-Z]{3}$/', $currency)) {
            $errors[] = 'Currency must be a 3-letter code.';
        }
    }

    return [$rate, $currency];
}

/* -------------------------------------------------------------------------
 * Withdraw application (preserves history & releases active slot)
 * ---------------------------------------------------------------------- */
if ($action === 'withdraw_application') {
    $rawId = portal_post_text('application_id');
    $appId = ctype_digit($rawId) ? (int) $rawId : 0;

    if ($appId <= 0) {
        portal_flash_set('danger', 'Invalid application.');
        portal_redirect('index2.php#application');
    }

    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare('SELECT id, status FROM applications WHERE id = ? AND talent_profile_id = ? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('ii', $appId, $profileId);
        $stmt->execute();
        $app = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$app) {
            $conn->rollback();
            portal_abort(404, 'Application not found.');
        }

        $fromStatus = (string) $app['status'];
        if (in_array($fromStatus, ['withdrawn', 'rejected'], true)) {
            $conn->rollback();
            portal_flash_set('danger', 'This application is already closed and cannot be withdrawn.');
            portal_redirect('index2.php#application');
        }

        $upd = $conn->prepare("UPDATE applications SET status = 'withdrawn' WHERE id = ? AND talent_profile_id = ?");
        $upd->bind_param('ii', $appId, $profileId);
        $upd->execute();
        $upd->close();

        $note = 'Withdrawn by talent';
        $hist = $conn->prepare(
            "INSERT INTO application_status_history (application_id, from_status, to_status, changed_by_user_id, note)
             VALUES (?, ?, 'withdrawn', ?, ?)"
        );
        $hist->bind_param('isis', $appId, $fromStatus, $userId, $note);
        $hist->execute();
        $hist->close();

        $conn->commit();
        portal_flash_set('success', 'Application withdrawn.');
        portal_redirect('index2.php#application');
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        error_log('TalentSpread application withdraw failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not withdraw your application. Please try again.');
        portal_redirect('index2.php#application');
    }
}

/* -------------------------------------------------------------------------
 * Update application (permitted fields while submitted or under_review)
 * ---------------------------------------------------------------------- */
if ($action === 'update_application') {
    $rawId = portal_post_text('application_id');
    $appId = ctype_digit($rawId) ? (int) $rawId : 0;
    $coverLetter = portal_post_text('cover_letter');
    $errors = [];

    if ($appId <= 0) {
        $errors[] = 'Invalid application.';
    }
    if (portal_strlen($coverLetter) > 5000) {
        $errors[] = 'Cover message must be 5000 characters or fewer.';
    }
    [$expectedRate, $currency] = app_parse_rate(portal_post_text('expected_rate'), portal_post_text('currency'), $errors);

    if ($errors !== []) {
        portal_flash_set('danger', implode(' ', $errors));
        portal_redirect('index2.php?edit_app=' . $appId . '#application');
    }

    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare('SELECT id, status FROM applications WHERE id = ? AND talent_profile_id = ? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('ii', $appId, $profileId);
        $stmt->execute();
        $app = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$app) {
            $conn->rollback();
            portal_abort(404, 'Application not found.');
        }

        if (!in_array((string) $app['status'], ['submitted', 'under_review'], true)) {
            $conn->rollback();
            portal_flash_set('danger', 'This application can no longer be edited at its current status.');
            portal_redirect('index2.php#application');
        }

        $coverVal = $coverLetter !== '' ? $coverLetter : null;
        $upd = $conn->prepare(
            'UPDATE applications
             SET cover_letter = ?, expected_rate = ?, currency = ?
             WHERE id = ? AND talent_profile_id = ?'
        );
        $upd->bind_param('sssii', $coverVal, $expectedRate, $currency, $appId, $profileId);
        $upd->execute();
        $upd->close();

        $conn->commit();
        portal_flash_set('success', 'Application updated successfully.');
        portal_redirect('index2.php#application');
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        error_log('TalentSpread application update failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not update your application. Please try again.');
        portal_redirect('index2.php#application');
    }
}

/* -------------------------------------------------------------------------
 * Submit application
 * ---------------------------------------------------------------------- */
$rawOpeningId = portal_post_text('opening_id');
$openingId = ctype_digit($rawOpeningId) ? (int) $rawOpeningId : 0;
$coverLetter = portal_post_text('cover_letter');
$selectedMediaIds = $_POST['portfolio_media_ids'] ?? [];
$errors = [];

if ($openingId <= 0) {
    $errors[] = 'Invalid opening.';
}
if (portal_strlen($coverLetter) > 5000) {
    $errors[] = 'Cover message must be 5000 characters or fewer.';
}
[$expectedRate, $currency] = app_parse_rate(portal_post_text('expected_rate'), portal_post_text('currency'), $errors);

$cleanMediaIds = [];
if (is_array($selectedMediaIds)) {
    foreach ($selectedMediaIds as $rawMid) {
        if (is_string($rawMid) && ctype_digit($rawMid) && (int) $rawMid > 0) {
            $cleanMediaIds[] = (int) $rawMid;
        }
    }
    $cleanMediaIds = array_slice(array_values(array_unique($cleanMediaIds)), 0, 5);
}

if ($errors !== []) {
    portal_flash_set('danger', implode(' ', $errors));
    portal_redirect('index2.php' . ($openingId > 0 ? '?apply_opening=' . $openingId : '') . '#application');
}

try {
    $conn->begin_transaction();

    // Verify opening is open, published, non-expired, and house is active
    $openStmt = $conn->prepare(
        'SELECT o.id, o.title, o.production_house_id
         FROM openings o
         INNER JOIN production_houses ph ON ph.id = o.production_house_id
         WHERE o.id = ?
           AND ' . public_project_visibility_sql('o') . "
           AND ph.status = 'active'
         LIMIT 1 FOR UPDATE"
    );
    $openStmt->bind_param('i', $openingId);
    $openStmt->execute();
    $opening = $openStmt->get_result()->fetch_assoc();
    $openStmt->close();

    if (!$opening) {
        $conn->rollback();
        portal_flash_set('danger', 'This opening is no longer open for applications.');
        portal_redirect('index2.php#application');
    }

    // Duplicate active application check
    $dupStmt = $conn->prepare(
        "SELECT id FROM applications
         WHERE opening_id = ? AND talent_profile_id = ?
           AND status IN ('submitted', 'under_review', 'shortlisted', 'interview', 'approved')
         LIMIT 1 FOR UPDATE"
    );
    $dupStmt->bind_param('ii', $openingId, $profileId);
    $dupStmt->execute();
    $dup = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($dup) {
        $conn->rollback();
        portal_flash_set('danger', 'You already have an active application for this opening.');
        portal_redirect('index2.php#application');
    }

    $coverVal = $coverLetter !== '' ? $coverLetter : null;
    $ins = $conn->prepare(
        "INSERT INTO applications (opening_id, talent_profile_id, status, cover_letter, expected_rate, currency, applied_at)
         VALUES (?, ?, 'submitted', ?, ?, ?, NOW())"
    );
    $ins->bind_param('iisss', $openingId, $profileId, $coverVal, $expectedRate, $currency);
    $ins->execute();
    $appId = (int) $conn->insert_id;
    $ins->close();

    $note = 'Application submitted';
    $hist = $conn->prepare(
        "INSERT INTO application_status_history (application_id, from_status, to_status, changed_by_user_id, note)
         VALUES (?, NULL, 'submitted', ?, ?)"
    );
    $hist->bind_param('iis', $appId, $userId, $note);
    $hist->execute();
    $hist->close();

    // Snapshot selected owned portfolio items into application_media
    if ($cleanMediaIds !== []) {
        $getMedia = $conn->prepare(
            'SELECT id, media_type, title, url, thumbnail_url
             FROM portfolio_media
             WHERE id = ? AND talent_profile_id = ?
             LIMIT 1'
        );
        $insMedia = $conn->prepare(
            'INSERT INTO application_media (application_id, portfolio_media_id, media_type, title, url, thumbnail_url, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $order = 0;
        foreach ($cleanMediaIds as $mid) {
            $getMedia->bind_param('ii', $mid, $profileId);
            $getMedia->execute();
            $mRow = $getMedia->get_result()->fetch_assoc();
            if ($mRow) {
                $pmId = (int) $mRow['id'];
                $mType = (string) $mRow['media_type'];
                $mTitle = (string) $mRow['title'];
                $mUrl = (string) $mRow['url'];
                $mThumb = $mRow['thumbnail_url'] !== null ? (string) $mRow['thumbnail_url'] : null;
                $insMedia->bind_param('iissssi', $appId, $pmId, $mType, $mTitle, $mUrl, $mThumb, $order);
                $insMedia->execute();
                $order++;
            }
        }
        $getMedia->close();
        $insMedia->close();
    }

    $conn->commit();
    portal_flash_set('success', 'Application submitted successfully.');
    portal_redirect('index2.php#application');
} catch (mysqli_sql_exception $e) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    if ((int) $e->getCode() === 1062) {
        portal_flash_set('danger', 'You already have an active application for this opening.');
    } else {
        error_log('TalentSpread application submit failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not submit your application. Please try again.');
    }
    portal_redirect('index2.php#application');
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    error_log('TalentSpread application submit failed: ' . $e->getMessage());
    portal_flash_set('danger', 'Could not submit your application. Please try again.');
    portal_redirect('index2.php#application');
}
