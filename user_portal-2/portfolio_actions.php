<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth/auth_check.php';
requireRole('talent');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/portal_security.php';

portal_require_post();
portal_verify_csrf();

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    portal_abort(403, 'Access Denied');
}

$action = portal_post_text('action');
$allowedActions = ['create_item', 'update_item', 'delete_item', 'move_item', 'set_primary'];

if (!in_array($action, $allowedActions, true)) {
    portal_abort(400, 'Invalid request.');
}

$mediaTypes = ['image', 'video', 'audio', 'document', 'link'];
$uploadKindByType = [
    'image' => 'image',
    'video' => 'video',
    'audio' => 'audio',
    'document' => 'document',
];

/**
 * @return array<string, mixed>|null
 */
function portfolio_get_profile(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare('SELECT id, user_id, status FROM talent_profiles WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * @return array<string, mixed>|null
 */
function portfolio_get_item(mysqli $conn, int $itemId, int $profileId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT * FROM portfolio_media WHERE id = ? AND talent_profile_id = ? LIMIT 1';

    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $itemId, $profileId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function portfolio_has_upload(string $field): bool
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return false;
    }

    return (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function portfolio_cleanup_upload(mysqli $conn, string $url): void
{
    if ($url === '' || !str_starts_with($url, 'uploads/') || str_contains($url, '..')) {
        return;
    }

    try {
        $stmt = $conn->prepare(
            'SELECT COUNT(*) AS c
             FROM portfolio_media
             WHERE url = ? OR thumbnail_url = ?'
        );
        $stmt->bind_param('ss', $url, $url);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();

        if ($count === 0) {
            portal_delete_local_upload($url);
        }
    } catch (Throwable $e) {
        error_log('TalentSpread portfolio upload cleanup check failed: ' . $e->getMessage());
    }
}

function portfolio_valid_item_id(string $raw): int
{
    return $raw !== '' && ctype_digit($raw) ? (int) $raw : 0;
}

try {
    $profile = portfolio_get_profile($conn, $userId);
} catch (Throwable $e) {
    error_log('TalentSpread portfolio profile lookup failed: ' . $e->getMessage());
    portal_flash_set('danger', 'We could not load your profile. Please try again.');
    portal_redirect('index2.php#upload');
}

if ($profile === null) {
    portal_flash_set('danger', 'Save your talent profile before adding portfolio items.');
    portal_redirect('index2.php?edit_profile=1#profile');
}

if (($profile['status'] ?? '') === 'suspended') {
    portal_flash_set('danger', 'This profile is suspended and its portfolio cannot be changed right now.');
    portal_redirect('index2.php#upload');
}

$profileId = (int) $profile['id'];

/* -------------------------------------------------------------------------
 * Delete item
 * ---------------------------------------------------------------------- */
if ($action === 'delete_item') {
    $itemId = portfolio_valid_item_id(portal_post_text('item_id'));

    if ($itemId <= 0) {
        portal_flash_set('danger', 'Invalid portfolio item.');
        portal_redirect('index2.php#upload');
    }

    $filesToClean = [];

    try {
        $conn->begin_transaction();

        $item = portfolio_get_item($conn, $itemId, $profileId, true);

        if ($item === null) {
            $conn->rollback();
            portal_abort(404, 'Portfolio item not found.');
        }

        $lockProfile = $conn->prepare('SELECT id, status FROM talent_profiles WHERE id = ? AND user_id = ? FOR UPDATE');
        $lockProfile->bind_param('ii', $profileId, $userId);
        $lockProfile->execute();
        $lockedProfile = $lockProfile->get_result()->fetch_assoc();
        $lockProfile->close();

        if (!$lockedProfile || ($lockedProfile['status'] ?? '') === 'suspended') {
            $conn->rollback();
            portal_flash_set('danger', 'This profile is suspended and its portfolio cannot be changed right now.');
            portal_redirect('index2.php#upload');
        }

        $delete = $conn->prepare('DELETE FROM portfolio_media WHERE id = ? AND talent_profile_id = ?');
        $delete->bind_param('ii', $itemId, $profileId);
        $delete->execute();
        $affected = $delete->affected_rows;
        $delete->close();

        if ($affected !== 1) {
            $conn->rollback();
            portal_flash_set('danger', 'The portfolio item could not be deleted. Please try again.');
            portal_redirect('index2.php#upload');
        }

        $filesToClean[] = (string) ($item['url'] ?? '');
        $filesToClean[] = (string) ($item['thumbnail_url'] ?? '');

        $conn->commit();
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }

        error_log('TalentSpread portfolio delete failed: ' . $e->getMessage());
        portal_flash_set('danger', 'We could not delete this portfolio item. Please try again.');
        portal_redirect('index2.php#upload');
    }

    foreach (array_unique(array_filter($filesToClean)) as $fileUrl) {
        portfolio_cleanup_upload($conn, $fileUrl);
    }

    portal_flash_set('success', 'Portfolio item deleted.');
    portal_redirect('index2.php#upload');
}

/* -------------------------------------------------------------------------
 * Move item up/down
 * ---------------------------------------------------------------------- */
if ($action === 'move_item') {
    $itemId = portfolio_valid_item_id(portal_post_text('item_id'));
    $direction = portal_post_text('direction');

    if ($itemId <= 0 || !in_array($direction, ['up', 'down'], true)) {
        portal_flash_set('danger', 'Invalid reorder request.');
        portal_redirect('index2.php#upload');
    }

    try {
        $conn->begin_transaction();

        $lockProfile = $conn->prepare('SELECT id, status FROM talent_profiles WHERE id = ? AND user_id = ? FOR UPDATE');
        $lockProfile->bind_param('ii', $profileId, $userId);
        $lockProfile->execute();
        $lockedProfile = $lockProfile->get_result()->fetch_assoc();
        $lockProfile->close();

        if (!$lockedProfile || ($lockedProfile['status'] ?? '') === 'suspended') {
            $conn->rollback();
            portal_flash_set('danger', 'This profile is suspended and its portfolio cannot be changed right now.');
            portal_redirect('index2.php#upload');
        }

        $listStmt = $conn->prepare(
            'SELECT id FROM portfolio_media WHERE talent_profile_id = ? ORDER BY sort_order ASC, id ASC FOR UPDATE'
        );
        $listStmt->bind_param('i', $profileId);
        $listStmt->execute();
        $rows = $listStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $listStmt->close();

        $ids = array_map(static fn(array $row): int => (int) $row['id'], $rows);
        $index = array_search($itemId, $ids, true);

        if ($index === false) {
            $conn->rollback();
            portal_abort(404, 'Portfolio item not found.');
        }

        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if ($targetIndex < 0 || $targetIndex >= count($ids)) {
            $conn->rollback();
            portal_flash_set('danger', $direction === 'up' ? 'This item is already first.' : 'This item is already last.');
            portal_redirect('index2.php#upload');
        }

        $temp = $ids[$index];
        $ids[$index] = $ids[$targetIndex];
        $ids[$targetIndex] = $temp;

        $update = $conn->prepare(
            'UPDATE portfolio_media SET sort_order = ? WHERE id = ? AND talent_profile_id = ?'
        );

        foreach ($ids as $order => $id) {
            $update->bind_param('iii', $order, $id, $profileId);
            $update->execute();
        }

        $update->close();
        $conn->commit();

        portal_flash_set('success', 'Portfolio order updated.');
        portal_redirect('index2.php#upload');
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }

        error_log('TalentSpread portfolio reorder failed: ' . $e->getMessage());
        portal_flash_set('danger', 'We could not reorder your portfolio. Please try again.');
        portal_redirect('index2.php#upload');
    }
}

/* -------------------------------------------------------------------------
 * Set primary item
 * ---------------------------------------------------------------------- */
if ($action === 'set_primary') {
    $itemId = portfolio_valid_item_id(portal_post_text('item_id'));

    if ($itemId <= 0) {
        portal_flash_set('danger', 'Invalid portfolio item.');
        portal_redirect('index2.php#upload');
    }

    try {
        $conn->begin_transaction();

        $lockProfile = $conn->prepare('SELECT id, status FROM talent_profiles WHERE id = ? AND user_id = ? FOR UPDATE');
        $lockProfile->bind_param('ii', $profileId, $userId);
        $lockProfile->execute();
        $lockedProfile = $lockProfile->get_result()->fetch_assoc();
        $lockProfile->close();

        if (!$lockedProfile || ($lockedProfile['status'] ?? '') === 'suspended') {
            $conn->rollback();
            portal_flash_set('danger', 'This profile is suspended and its portfolio cannot be changed right now.');
            portal_redirect('index2.php#upload');
        }

        $item = portfolio_get_item($conn, $itemId, $profileId, true);

        if ($item === null) {
            $conn->rollback();
            portal_abort(404, 'Portfolio item not found.');
        }

        if ((int) $item['is_primary'] === 1) {
            $conn->rollback();
            portal_flash_set('success', 'This item is already your primary portfolio piece.');
            portal_redirect('index2.php#upload');
        }

        $clear = $conn->prepare('UPDATE portfolio_media SET is_primary = 0 WHERE talent_profile_id = ? AND is_primary = 1');
        $clear->bind_param('i', $profileId);
        $clear->execute();
        $clear->close();

        $set = $conn->prepare('UPDATE portfolio_media SET is_primary = 1 WHERE id = ? AND talent_profile_id = ?');
        $set->bind_param('ii', $itemId, $profileId);
        $set->execute();
        $set->close();

        $conn->commit();

        portal_flash_set('success', 'Primary portfolio item updated.');
        portal_redirect('index2.php#upload');
    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }

        error_log('TalentSpread portfolio primary update failed: ' . $e->getMessage());
        portal_flash_set('danger', 'We could not update your primary item. Please try again.');
        portal_redirect('index2.php#upload');
    }
}

/* -------------------------------------------------------------------------
 * Create / update item
 * ---------------------------------------------------------------------- */
$isUpdate = $action === 'update_item';
$rawItemId = portal_post_text('item_id');
$itemId = $isUpdate ? portfolio_valid_item_id($rawItemId) : 0;

if ($isUpdate && $itemId <= 0) {
    portal_flash_set('danger', 'Invalid portfolio item.');
    portal_redirect('index2.php#upload');
}

$existingItem = null;

if ($isUpdate) {
    try {
        $existingItem = portfolio_get_item($conn, $itemId, $profileId);

        if ($existingItem === null) {
            portal_abort(404, 'Portfolio item not found.');
        }
    } catch (Throwable $e) {
        error_log('TalentSpread portfolio item lookup failed: ' . $e->getMessage());
        portal_flash_set('danger', 'We could not load this portfolio item. Please try again.');
        portal_redirect('index2.php#upload');
    }
}

$formTarget = $isUpdate ? 'index2.php?edit_item=' . $itemId . '#upload' : 'index2.php#upload';

$title = portal_post_text('title');
$description = portal_post_text('description');
$mediaType = portal_post_text('media_type');
$urlInput = portal_post_text('url');
$thumbnailUrlInput = portal_post_text('thumbnail_url');
$removeThumbnail = isset($_POST['remove_thumbnail']) && $_POST['remove_thumbnail'] === '1';
$requestedPrimary = isset($_POST['is_primary']) && $_POST['is_primary'] === '1';
$hasMediaFile = portfolio_has_upload('media_file');
$hasThumbFile = portfolio_has_upload('thumbnail_file');

$old = [
    'title' => $title,
    'description' => $description,
    'media_type' => $mediaType,
    'url' => $urlInput,
    'thumbnail_url' => $thumbnailUrlInput,
    'is_primary' => $requestedPrimary ? '1' : '',
    'remove_thumbnail' => $removeThumbnail ? '1' : '',
];

$errors = [];

if ($title === '') {
    $errors[] = 'Title is required.';
} elseif (portal_strlen($title) > 200) {
    $errors[] = 'Title must be 200 characters or fewer.';
}

if (portal_strlen($description) > 2000) {
    $errors[] = 'Description must be 2000 characters or fewer.';
}

if (!in_array($mediaType, $mediaTypes, true)) {
    $errors[] = 'Please choose a valid media type.';
}

if ($urlInput !== '') {
    $urlError = portal_validate_http_url($urlInput, 'External URL');

    if ($urlError !== null) {
        $errors[] = $urlError;
    }
}

if ($mediaType === 'link') {
    if ($hasMediaFile) {
        $errors[] = 'Link items cannot include an uploaded file. Use the external URL field instead.';
    }

    if ($urlInput === '') {
        $errors[] = 'External URL is required for link items.';
    }
} elseif (in_array($mediaType, $uploadKindByType, true)) {
    if (!$hasMediaFile && $urlInput === '') {
        $keepExistingLocal = $existingItem !== null
            && (string) $existingItem['media_type'] === $mediaType
            && str_starts_with((string) $existingItem['url'], 'uploads/');

        if (!$keepExistingLocal) {
            $errors[] = 'Upload a file or provide an http(s) URL.';
        }
    }
}

if ($thumbnailUrlInput !== '') {
    $thumbError = portal_validate_http_url($thumbnailUrlInput, 'Thumbnail URL');

    if ($thumbError !== null) {
        $errors[] = $thumbError;
    }
}

if ($hasThumbFile && $thumbnailUrlInput !== '') {
    $errors[] = 'Choose either a thumbnail upload or a thumbnail URL, not both.';
}

if ($errors !== []) {
    portal_flash_set('danger', implode(' ', $errors), $old);
    portal_redirect($formTarget);
}

$storedMediaUrl = '';
$storedThumbUrl = '';

if ($hasMediaFile) {
    $upload = portal_store_upload($_FILES['media_file'], $uploadKindByType[$mediaType]);

    if (!$upload['ok']) {
        portal_flash_set('danger', $upload['error'], $old);
        portal_redirect($formTarget);
    }

    $storedMediaUrl = $upload['url'];
}

if ($hasThumbFile) {
    $thumbUpload = portal_store_upload($_FILES['thumbnail_file'], 'image');

    if (!$thumbUpload['ok']) {
        if ($storedMediaUrl !== '') {
            portal_delete_local_upload($storedMediaUrl);
        }

        portal_flash_set('danger', $thumbUpload['error'], $old);
        portal_redirect($formTarget);
    }

    $storedThumbUrl = $thumbUpload['url'];
}

$existingUrl = $existingItem !== null ? (string) $existingItem['url'] : '';
$existingThumb = $existingItem !== null ? (string) ($existingItem['thumbnail_url'] ?? '') : '';
$filesToDeleteAfterCommit = [];

if ($storedMediaUrl !== '') {
    $mediaUrl = $storedMediaUrl;

    if ($isUpdate && $existingUrl !== '' && $existingUrl !== $mediaUrl && str_starts_with($existingUrl, 'uploads/')) {
        $filesToDeleteAfterCommit[] = $existingUrl;
    }
} elseif ($urlInput !== '') {
    $mediaUrl = $urlInput;

    if ($isUpdate && $existingUrl !== '' && $existingUrl !== $mediaUrl && str_starts_with($existingUrl, 'uploads/')) {
        $filesToDeleteAfterCommit[] = $existingUrl;
    }
} elseif ($isUpdate && $existingUrl !== '' && $mediaType !== 'link') {
    $mediaUrl = $existingUrl;
} else {
    if ($storedMediaUrl !== '') {
        portal_delete_local_upload($storedMediaUrl);
    }

    if ($storedThumbUrl !== '') {
        portal_delete_local_upload($storedThumbUrl);
    }

    portal_flash_set('danger', 'A portfolio file or URL is required.', $old);
    portal_redirect($formTarget);
}

if ($storedThumbUrl !== '') {
    $thumbnailUrl = $storedThumbUrl;

    if ($isUpdate && $existingThumb !== '' && $existingThumb !== $thumbnailUrl && str_starts_with($existingThumb, 'uploads/')) {
        $filesToDeleteAfterCommit[] = $existingThumb;
    }
} elseif ($thumbnailUrlInput !== '') {
    $thumbnailUrl = $thumbnailUrlInput;

    if ($isUpdate && $existingThumb !== '' && $existingThumb !== $thumbnailUrl && str_starts_with($existingThumb, 'uploads/')) {
        $filesToDeleteAfterCommit[] = $existingThumb;
    }
} elseif ($removeThumbnail) {
    $thumbnailUrl = null;

    if ($isUpdate && $existingThumb !== '' && str_starts_with($existingThumb, 'uploads/')) {
        $filesToDeleteAfterCommit[] = $existingThumb;
    }
} elseif ($isUpdate && $existingThumb !== '') {
    $thumbnailUrl = $existingThumb;
} else {
    $thumbnailUrl = null;
}

$descriptionValue = $description !== '' ? $description : null;

try {
    $conn->begin_transaction();

    $lockProfile = $conn->prepare('SELECT id, status FROM talent_profiles WHERE id = ? AND user_id = ? FOR UPDATE');
    $lockProfile->bind_param('ii', $profileId, $userId);
    $lockProfile->execute();
    $lockedProfile = $lockProfile->get_result()->fetch_assoc();
    $lockProfile->close();

    if (!$lockedProfile || ($lockedProfile['status'] ?? '') === 'suspended') {
        $conn->rollback();

        if ($storedMediaUrl !== '') {
            portal_delete_local_upload($storedMediaUrl);
        }

        if ($storedThumbUrl !== '') {
            portal_delete_local_upload($storedThumbUrl);
        }

        portal_flash_set('danger', 'This profile is suspended and its portfolio cannot be changed right now.');
        portal_redirect('index2.php#upload');
    }

    if ($isUpdate) {
        $lockedItem = portfolio_get_item($conn, $itemId, $profileId, true);

        if ($lockedItem === null) {
            $conn->rollback();

            if ($storedMediaUrl !== '') {
                portal_delete_local_upload($storedMediaUrl);
            }

            if ($storedThumbUrl !== '') {
                portal_delete_local_upload($storedThumbUrl);
            }

            portal_abort(404, 'Portfolio item not found.');
        }
    }

    $countStmt = $conn->prepare('SELECT COUNT(*) AS c FROM portfolio_media WHERE talent_profile_id = ?');
    $countStmt->bind_param('i', $profileId);
    $countStmt->execute();
    $itemCount = (int) $countStmt->get_result()->fetch_assoc()['c'];
    $countStmt->close();

    if ($requestedPrimary || (!$isUpdate && $itemCount === 0)) {
        $isPrimary = 1;
    } else {
        $isPrimary = 0;
    }

    if ($isPrimary === 1) {
        $clear = $conn->prepare('UPDATE portfolio_media SET is_primary = 0 WHERE talent_profile_id = ? AND is_primary = 1');
        $clear->bind_param('i', $profileId);
        $clear->execute();
        $clear->close();
    }

    if ($isUpdate) {
        $update = $conn->prepare(
            'UPDATE portfolio_media
             SET media_type = ?, title = ?, description = ?, url = ?, thumbnail_url = ?, is_primary = ?
             WHERE id = ? AND talent_profile_id = ?'
        );
        $update->bind_param(
            'sssssiii',
            $mediaType,
            $title,
            $descriptionValue,
            $mediaUrl,
            $thumbnailUrl,
            $isPrimary,
            $itemId,
            $profileId
        );
        $update->execute();
        $update->close();

        $conn->commit();

        foreach (array_unique(array_filter($filesToDeleteAfterCommit)) as $fileUrl) {
            if ($fileUrl !== $mediaUrl && $fileUrl !== (string) $thumbnailUrl) {
                portfolio_cleanup_upload($conn, $fileUrl);
            }
        }

        portal_flash_set('success', 'Portfolio item updated.');
        portal_redirect('index2.php#upload');
    }

    $sortStmt = $conn->prepare(
        'SELECT COALESCE(MAX(sort_order) + 1, 0) AS next_sort FROM portfolio_media WHERE talent_profile_id = ?'
    );
    $sortStmt->bind_param('i', $profileId);
    $sortStmt->execute();
    $nextSort = (int) $sortStmt->get_result()->fetch_assoc()['next_sort'];
    $sortStmt->close();

    $insert = $conn->prepare(
        'INSERT INTO portfolio_media
            (talent_profile_id, media_type, title, description, url, thumbnail_url, sort_order, is_primary)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->bind_param(
        'isssssii',
        $profileId,
        $mediaType,
        $title,
        $descriptionValue,
        $mediaUrl,
        $thumbnailUrl,
        $nextSort,
        $isPrimary
    );
    $insert->execute();
    $insert->close();

    $conn->commit();

    portal_flash_set('success', 'Portfolio item added.');
    portal_redirect('index2.php#upload');
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }

    if ($storedMediaUrl !== '') {
        portal_delete_local_upload($storedMediaUrl);
    }

    if ($storedThumbUrl !== '') {
        portal_delete_local_upload($storedThumbUrl);
    }

    error_log('TalentSpread portfolio save failed: ' . $e->getMessage());
    portal_flash_set('danger', 'We could not save this portfolio item. Please check your input and try again.', $old);
    portal_redirect($formTarget);
}
