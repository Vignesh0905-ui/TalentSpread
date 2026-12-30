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
    portal_flash_set('danger', 'Create your production house before managing Home media.');
    portal_redirect('index1.php#home');
}

$houseId = (int) $house['id'];
$action = portal_post_text('action');
$redirect = 'index1.php?manage_media=1#home';

function phm_cleanup_file(mysqli $conn, string $url): void
{
    if ($url === '' || !str_starts_with($url, 'uploads/home_media/') || str_contains($url, '..')) {
        return;
    }
    try {
        $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM production_home_media WHERE url = ?');
        $stmt->bind_param('s', $url);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();
        if ($count === 0) {
            portal_delete_local_upload($url);
        }
    } catch (Throwable $e) {
        error_log('TalentSpread home media cleanup check failed: ' . $e->getMessage());
    }
}

function phm_valid_int(string $raw, int $min, int $max, int $fallback): ?int
{
    if ($raw === '') {
        return $fallback;
    }
    if (!ctype_digit($raw)) {
        return null;
    }
    $val = (int) $raw;
    return ($val >= $min && $val <= $max) ? $val : null;
}

if ($action === 'update_rotation') {
    $autoplay = isset($_POST['autoplay']) && $_POST['autoplay'] === '1';
    $nextInterval = phm_valid_int(portal_post_text('next_interval_seconds'), 0, 60, 0);

    if ($nextInterval === null) {
        portal_flash_set('danger', 'Next-media interval must be a whole number between 0 and 60 seconds.');
        portal_redirect($redirect);
    }

    try {
        $stmt = $conn->prepare('SELECT id, branding FROM company_settings WHERE production_house_id = ? LIMIT 1');
        $stmt->bind_param('i', $houseId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $branding = [];
        if ($existing && !empty($existing['branding'])) {
            $decoded = json_decode((string) $existing['branding'], true);
            if (is_array($decoded)) {
                $branding = $decoded;
            }
        }
        $branding['hero_autoplay'] = $autoplay;
        $branding['hero_next_interval_seconds'] = $nextInterval;
        $brandingJson = json_encode($branding, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($existing) {
            $upd = $conn->prepare('UPDATE company_settings SET branding = ? WHERE production_house_id = ?');
            $upd->bind_param('si', $brandingJson, $houseId);
            $upd->execute();
            $upd->close();
        } else {
            $ins = $conn->prepare(
                "INSERT INTO company_settings (production_house_id, timezone, locale, branding)
                 VALUES (?, 'UTC', 'en', ?)"
            );
            $ins->bind_param('is', $houseId, $brandingJson);
            $ins->execute();
            $ins->close();
        }

        portal_flash_set('success', 'Hero media rotation settings saved.');
        portal_redirect($redirect);
    } catch (Throwable $e) {
        error_log('TalentSpread hero rotation save failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not save rotation settings. Please try again.');
        portal_redirect($redirect);
    }
}

if ($action === 'delete_media') {
    $rawId = portal_post_text('media_id');
    $mediaId = ctype_digit($rawId) ? (int) $rawId : 0;
    if ($mediaId <= 0) {
        portal_flash_set('danger', 'Invalid media item.');
        portal_redirect($redirect);
    }

    $fileToClean = '';
    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare('SELECT id, url FROM production_home_media WHERE id = ? AND production_house_id = ? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('ii', $mediaId, $houseId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $conn->rollback();
            portal_abort(404, 'Media item not found.');
        }

        $del = $conn->prepare('DELETE FROM production_home_media WHERE id = ? AND production_house_id = ?');
        $del->bind_param('ii', $mediaId, $houseId);
        $del->execute();
        $del->close();

        $fileToClean = (string) ($row['url'] ?? '');
        $conn->commit();
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        error_log('TalentSpread home media delete failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not delete media item. Please try again.');
        portal_redirect($redirect);
    }

    if ($fileToClean !== '') {
        phm_cleanup_file($conn, $fileToClean);
    }

    portal_flash_set('success', 'Hero media item deleted.');
    portal_redirect($redirect);
}

if ($action === 'move_media') {
    $rawId = portal_post_text('media_id');
    $mediaId = ctype_digit($rawId) ? (int) $rawId : 0;
    $direction = portal_post_text('direction');

    if ($mediaId <= 0 || !in_array($direction, ['up', 'down'], true)) {
        portal_flash_set('danger', 'Invalid reorder request.');
        portal_redirect($redirect);
    }

    try {
        $conn->begin_transaction();
        $list = $conn->prepare('SELECT id FROM production_home_media WHERE production_house_id = ? ORDER BY sort_order ASC, id ASC FOR UPDATE');
        $list->bind_param('i', $houseId);
        $list->execute();
        $rows = $list->get_result()->fetch_all(MYSQLI_ASSOC);
        $list->close();

        $ids = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $idx = array_search($mediaId, $ids, true);
        if ($idx === false) {
            $conn->rollback();
            portal_abort(404, 'Media item not found.');
        }

        $targetIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
        if ($targetIdx < 0 || $targetIdx >= count($ids)) {
            $conn->rollback();
            portal_flash_set('danger', $direction === 'up' ? 'Item is already first.' : 'Item is already last.');
            portal_redirect($redirect);
        }

        $tmp = $ids[$idx];
        $ids[$idx] = $ids[$targetIdx];
        $ids[$targetIdx] = $tmp;

        $upd = $conn->prepare('UPDATE production_home_media SET sort_order = ? WHERE id = ? AND production_house_id = ?');
        foreach ($ids as $order => $id) {
            $upd->bind_param('iii', $order, $id, $houseId);
            $upd->execute();
        }
        $upd->close();
        $conn->commit();

        portal_flash_set('success', 'Hero media order updated.');
        portal_redirect($redirect);
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        error_log('TalentSpread home media move failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not reorder media. Please try again.');
        portal_redirect($redirect);
    }
}

if ($action === 'update_timing') {
    $rawId = portal_post_text('media_id');
    $mediaId = ctype_digit($rawId) ? (int) $rawId : 0;
    $title = portal_post_text('title');
    $duration = phm_valid_int(portal_post_text('duration_seconds'), 1, 300, 5);
    $transition = phm_valid_int(portal_post_text('transition_seconds'), 0, 30, 1);

    if ($mediaId <= 0 || $duration === null || $transition === null || portal_strlen($title) > 160) {
        portal_flash_set('danger', 'Please provide valid timing values (duration 1–300s, transition 0–30s, title up to 160 chars).');
        portal_redirect($redirect);
    }

    try {
        $check = $conn->prepare('SELECT id FROM production_home_media WHERE id = ? AND production_house_id = ? LIMIT 1');
        $check->bind_param('ii', $mediaId, $houseId);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$exists) {
            portal_abort(404, 'Media item not found.');
        }

        $titleVal = $title !== '' ? $title : null;
        $upd = $conn->prepare(
            'UPDATE production_home_media
             SET title = ?, duration_seconds = ?, transition_seconds = ?
             WHERE id = ? AND production_house_id = ?'
        );
        $upd->bind_param('siiii', $titleVal, $duration, $transition, $mediaId, $houseId);
        $upd->execute();
        $upd->close();

        portal_flash_set('success', 'Media item timing updated.');
        portal_redirect($redirect);
    } catch (Throwable $e) {
        error_log('TalentSpread home media timing failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not update timing. Please try again.');
        portal_redirect($redirect);
    }
}

if (!in_array($action, ['add_media', 'replace_media'], true)) {
    portal_abort(400, 'Invalid request.');
}

$isReplace = $action === 'replace_media';
$rawMediaId = portal_post_text('media_id');
$mediaId = $isReplace && ctype_digit($rawMediaId) ? (int) $rawMediaId : 0;

if ($isReplace && $mediaId <= 0) {
    portal_flash_set('danger', 'Invalid media item to replace.');
    portal_redirect($redirect);
}

$mediaType = portal_post_text('media_type');
$title = portal_post_text('title');
$urlInput = portal_post_text('media_url');
$defaultDuration = $mediaType === 'video' ? 15 : 5;
$duration = phm_valid_int(portal_post_text('duration_seconds'), 1, 300, $defaultDuration);
$transition = phm_valid_int(portal_post_text('transition_seconds'), 0, 30, 1);

$hasFile = isset($_FILES['media_file'])
    && is_array($_FILES['media_file'])
    && (int) ($_FILES['media_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

$errors = [];
if (!in_array($mediaType, ['image', 'video'], true)) {
    $errors[] = 'Choose Image or Video.';
}
if (portal_strlen($title) > 160) {
    $errors[] = 'Title must be 160 characters or fewer.';
}
if ($duration === null) {
    $errors[] = 'Display duration must be between 1 and 300 seconds.';
}
if ($transition === null) {
    $errors[] = 'Transition interval must be between 0 and 30 seconds.';
}
if ($urlInput !== '') {
    $urlErr = portal_validate_http_url($urlInput, 'Media URL');
    if ($urlErr !== null) {
        $errors[] = $urlErr;
    }
}
if (!$hasFile && $urlInput === '') {
    $errors[] = 'Upload a local image/video file or enter a valid http(s) URL.';
}
if ($hasFile && $urlInput !== '') {
    $errors[] = 'Provide either an uploaded file or a URL, not both.';
}

if ($errors !== []) {
    portal_flash_set('danger', implode(' ', $errors));
    portal_redirect($redirect);
}

$existingRow = null;
if ($isReplace) {
    $check = $conn->prepare('SELECT id, url FROM production_home_media WHERE id = ? AND production_house_id = ? LIMIT 1');
    $check->bind_param('ii', $mediaId, $houseId);
    $check->execute();
    $existingRow = $check->get_result()->fetch_assoc();
    $check->close();
    if (!$existingRow) {
        portal_abort(404, 'Media item not found.');
    }
}

$storedUrl = '';
$finalUrl = $urlInput;

if ($hasFile) {
    $uploadKind = $mediaType === 'video' ? 'home_video' : 'home_image';
    $res = portal_store_upload($_FILES['media_file'], $uploadKind);
    if (!$res['ok']) {
        portal_flash_set('danger', $res['error']);
        portal_redirect($redirect);
    }
    $storedUrl = $res['url'];
    $finalUrl = $storedUrl;
}

$titleVal = $title !== '' ? $title : null;
$oldUrlToClean = '';

try {
    $conn->begin_transaction();

    if ($isReplace) {
        $lock = $conn->prepare('SELECT id, url FROM production_home_media WHERE id = ? AND production_house_id = ? LIMIT 1 FOR UPDATE');
        $lock->bind_param('ii', $mediaId, $houseId);
        $lock->execute();
        $current = $lock->get_result()->fetch_assoc();
        $lock->close();

        if (!$current) {
            $conn->rollback();
            if ($storedUrl !== '') {
                portal_delete_local_upload($storedUrl);
            }
            portal_abort(404, 'Media item not found.');
        }

        $oldUrlToClean = (string) ($current['url'] ?? '');
        $upd = $conn->prepare(
            'UPDATE production_home_media
             SET media_type = ?, title = ?, url = ?, duration_seconds = ?, transition_seconds = ?
             WHERE id = ? AND production_house_id = ?'
        );
        $upd->bind_param('sssiiii', $mediaType, $titleVal, $finalUrl, $duration, $transition, $mediaId, $houseId);
        $upd->execute();
        $upd->close();
        $conn->commit();

        if ($oldUrlToClean !== '' && $oldUrlToClean !== $finalUrl) {
            phm_cleanup_file($conn, $oldUrlToClean);
        }

        portal_flash_set('success', 'Hero media item replaced.');
        portal_redirect($redirect);
    }

    $sortStmt = $conn->prepare('SELECT COALESCE(MAX(sort_order) + 1, 0) AS next_sort FROM production_home_media WHERE production_house_id = ?');
    $sortStmt->bind_param('i', $houseId);
    $sortStmt->execute();
    $nextSort = (int) $sortStmt->get_result()->fetch_assoc()['next_sort'];
    $sortStmt->close();

    $ins = $conn->prepare(
        'INSERT INTO production_home_media
            (production_house_id, media_type, title, url, duration_seconds, transition_seconds, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $ins->bind_param('isssiii', $houseId, $mediaType, $titleVal, $finalUrl, $duration, $transition, $nextSort);
    $ins->execute();
    $ins->close();

    $conn->commit();
    portal_flash_set('success', 'Hero media item added.');
    portal_redirect($redirect);
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }
    if ($storedUrl !== '') {
        portal_delete_local_upload($storedUrl);
    }
    error_log('TalentSpread home media save failed: ' . $e->getMessage());
    portal_flash_set('danger', 'Could not save hero media item. Please try again.');
    portal_redirect($redirect);
}
