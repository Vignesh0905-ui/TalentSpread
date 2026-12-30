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

try {
    $guardStmt = $conn->prepare('SELECT status FROM talent_profiles WHERE user_id = ? LIMIT 1');
    $guardStmt->bind_param('i', $userId);
    $guardStmt->execute();
    $guardRow = $guardStmt->get_result()->fetch_assoc();
    $guardStmt->close();

    if ($guardRow !== null && $guardRow['status'] === 'suspended') {
        portal_flash_set('danger', 'This profile is suspended and cannot be changed right now.');
        portal_redirect('index2.php#profile');
    }
} catch (Throwable $e) {
    error_log('TalentSpread profile guard failed: ' . $e->getMessage());
    portal_flash_set('danger', 'We could not load your profile. Please try again.');
    portal_redirect('index2.php#profile');
}

function talent_profile_old_input(): array
{
    return [
        'headline' => portal_post_text('headline'),
        'bio' => portal_post_text('bio'),
        'category' => portal_post_text('category'),
        'skills_text' => portal_post_text('skills'),
        'experience_years' => portal_post_text('experience_years'),
        'location_city' => portal_post_text('location_city'),
        'location_country' => portal_post_text('location_country'),
        'availability' => portal_post_text('availability'),
        'showreel_url' => portal_post_text('showreel_url'),
        'phone' => portal_post_text('phone'),
        'share_phone_with_applied' => isset($_POST['share_phone_with_applied']) && $_POST['share_phone_with_applied'] === '1' ? '1' : '',
        'avatar_url_input' => portal_post_text('avatar_url'),
        'remove_avatar' => isset($_POST['remove_avatar']) ? '1' : '',
    ];
}

if ($action === 'change_password') {
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        portal_flash_set('danger', 'Please fill in all password fields.');
        portal_redirect('index2.php#settings');
    }
    if (strlen($newPassword) < 8) {
        portal_flash_set('danger', 'New password must be at least 8 characters long.');
        portal_redirect('index2.php#settings');
    }
    if (strlen($newPassword) > 200) {
        portal_flash_set('danger', 'New password is too long.');
        portal_redirect('index2.php#settings');
    }
    if ($newPassword !== $confirmPassword) {
        portal_flash_set('danger', 'New password and confirmation do not match.');
        portal_redirect('index2.php#settings');
    }

    try {
        $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$userRow || !password_verify($currentPassword, (string) $userRow['password_hash'])) {
            portal_flash_set('danger', 'Your current password is incorrect.');
            portal_redirect('index2.php#settings');
        }
        if (password_verify($newPassword, (string) $userRow['password_hash'])) {
            portal_flash_set('danger', 'New password must be different from your current password.');
            portal_redirect('index2.php#settings');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->bind_param('si', $newHash, $userId);
        $upd->execute();
        $upd->close();

        session_regenerate_id(true);
        portal_flash_set('success', 'Password updated successfully.');
        portal_redirect('index2.php#settings');
    } catch (Throwable $e) {
        error_log('TalentSpread password change failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not update your password. Please try again.');
        portal_redirect('index2.php#settings');
    }
}

if ($action === 'update_privacy') {
    $sharePhone = (isset($_POST['share_phone_with_applied']) && $_POST['share_phone_with_applied'] === '1') ? 1 : 0;
    try {
        $stmt = $conn->prepare('SELECT id FROM talent_profiles WHERE user_id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            portal_flash_set('danger', 'Create your talent profile first to update contact privacy.');
            portal_redirect('index2.php?edit_profile=1#profile');
        }

        $upd = $conn->prepare('UPDATE talent_profiles SET share_phone_with_applied = ? WHERE user_id = ?');
        $upd->bind_param('ii', $sharePhone, $userId);
        $upd->execute();
        $upd->close();

        portal_flash_set('success', 'Contact privacy setting updated.');
        portal_redirect('index2.php#settings');
    } catch (Throwable $e) {
        error_log('TalentSpread privacy update failed: ' . $e->getMessage());
        portal_flash_set('danger', 'Could not update privacy setting. Please try again.');
        portal_redirect('index2.php#settings');
    }
}

if ($action === 'hide_profile' || $action === 'publish_profile') {
    try {
        $stmt = $conn->prepare('SELECT id, status FROM talent_profiles WHERE user_id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $profile = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$profile) {
            portal_flash_set('danger', 'Create your talent profile first.');
            portal_redirect('index2.php?edit_profile=1#profile');
        }

        $newStatus = $action === 'hide_profile' ? 'hidden' : 'active';
        $update = $conn->prepare('UPDATE talent_profiles SET status = ? WHERE user_id = ?');
        $update->bind_param('si', $newStatus, $userId);
        $update->execute();
        $update->close();

        portal_flash_set(
            'success',
            $action === 'hide_profile'
                ? 'Profile hidden. It is no longer publicly visible.'
                : 'Profile published successfully.'
        );
        portal_redirect('index2.php#profile');
    } catch (Throwable $e) {
        error_log('TalentSpread profile status change failed: ' . $e->getMessage());
        portal_flash_set('danger', 'We could not update your profile status. Please try again.');
        portal_redirect('index2.php#profile');
    }
}

if ($action !== 'save_profile') {
    portal_abort(400, 'Invalid request.');
}

$intent = portal_post_text('intent');
$old = talent_profile_old_input();
$errors = [];
$redirect = 'index2.php?edit_profile=1#profile';

if (!in_array($intent, ['draft', 'active'], true)) {
    $errors[] = 'Please choose Save as Draft or Publish Profile.';
}

$headline = $old['headline'];
$bio = $old['bio'];
$category = $old['category'];
$skillsRaw = $old['skills_text'];
$experienceRaw = $old['experience_years'];
$city = $old['location_city'];
$country = $old['location_country'];
$availability = $old['availability'];
$showreelUrl = $old['showreel_url'];
$avatarUrlInput = $old['avatar_url_input'];
$removeAvatar = $old['remove_avatar'] === '1';

if (portal_strlen($headline) > 200) {
    $errors[] = 'Headline must be 200 characters or fewer.';
}

if (portal_strlen($bio) > 10000) {
    $errors[] = 'Bio must be 10000 characters or fewer.';
}

if (portal_strlen($category) > 120) {
    $errors[] = 'Category must be 120 characters or fewer.';
}

$parsedSkills = portal_parse_skills($skillsRaw);

if (!$parsedSkills['ok']) {
    $errors[] = $parsedSkills['error'];
}

$experience = null;

if ($experienceRaw !== '') {
    if (!ctype_digit($experienceRaw) || portal_strlen($experienceRaw) > 3 || (int) $experienceRaw > 80) {
        $errors[] = 'Experience must be a whole number between 0 and 80 years.';
    } else {
        $experience = (int) $experienceRaw;
    }
}

if (portal_strlen($city) > 120) {
    $errors[] = 'Location city must be 120 characters or fewer.';
}

if (portal_strlen($country) > 120) {
    $errors[] = 'Location country must be 120 characters or fewer.';
}

if (!in_array($availability, ['available', 'open_to_work', 'not_available'], true)) {
    $errors[] = 'Please choose a valid availability.';
}

$showreelError = portal_validate_http_url($showreelUrl, 'Showreel URL');
if ($showreelError !== null) {
    $errors[] = $showreelError;
}

$avatarUrlError = portal_validate_http_url($avatarUrlInput, 'Avatar URL');
if ($avatarUrlError !== null) {
    $errors[] = $avatarUrlError;
}

$phone = $old['phone'];
$sharePhoneWithApplied = $old['share_phone_with_applied'] === '1' ? 1 : 0;
if ($phone !== '') {
    if (portal_strlen($phone) > 30 || !preg_match('/^[0-9+\-\s()]{6,30}$/', $phone)) {
        $errors[] = 'Phone number must be 6 to 30 characters containing only digits, spaces, +, -, or parentheses.';
    }
}

$uploadedAvatarUrl = '';
$avatarFile = $_FILES['avatar_file'] ?? null;
$hasAvatarUpload = is_array($avatarFile) && (int) ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($errors === [] && $hasAvatarUpload) {
    $upload = portal_store_upload($avatarFile, 'avatar');

    if (!$upload['ok']) {
        $errors[] = $upload['error'];
    } else {
        $uploadedAvatarUrl = $upload['url'];
    }
}

if ($errors !== []) {
    if ($uploadedAvatarUrl !== '') {
        portal_delete_local_upload($uploadedAvatarUrl);
    }

    portal_flash_set('danger', implode(' ', $errors), $old);
    portal_redirect($redirect);
}

$skillsJson = portal_encode_skills($parsedSkills['skills']);
$headlineValue = $headline !== '' ? $headline : null;
$bioValue = $bio !== '' ? $bio : null;
$categoryValue = $category !== '' ? $category : null;
$cityValue = $city !== '' ? $city : null;
$countryValue = $country !== '' ? $country : null;
$showreelValue = $showreelUrl !== '' ? $showreelUrl : null;
$oldAvatarToDelete = '';
$newAvatar = null;

try {
    $conn->begin_transaction();

    $lock = $conn->prepare(
        'SELECT id, avatar_url, status FROM talent_profiles WHERE user_id = ? LIMIT 1 FOR UPDATE'
    );
    $lock->bind_param('i', $userId);
    $lock->execute();
    $existing = $lock->get_result()->fetch_assoc();
    $lock->close();

    if ($existing !== null && $existing['status'] === 'suspended') {
        $conn->rollback();

        if ($uploadedAvatarUrl !== '') {
            portal_delete_local_upload($uploadedAvatarUrl);
        }

        portal_flash_set('danger', 'This profile is suspended and cannot be changed right now.');
        portal_redirect('index2.php#profile');
    }

    $existingAvatar = $existing !== null ? (string) ($existing['avatar_url'] ?? '') : '';

    if ($removeAvatar) {
        $newAvatar = null;

        if ($existingAvatar !== '' && str_starts_with($existingAvatar, 'uploads/')) {
            $oldAvatarToDelete = $existingAvatar;
        }
    } elseif ($uploadedAvatarUrl !== '') {
        $newAvatar = $uploadedAvatarUrl;

        if ($existingAvatar !== '' && $existingAvatar !== $newAvatar && str_starts_with($existingAvatar, 'uploads/')) {
            $oldAvatarToDelete = $existingAvatar;
        }
    } elseif ($avatarUrlInput !== '') {
        $newAvatar = $avatarUrlInput;

        if ($existingAvatar !== '' && $existingAvatar !== $newAvatar && str_starts_with($existingAvatar, 'uploads/')) {
            $oldAvatarToDelete = $existingAvatar;
        }
    } else {
        $newAvatar = $existingAvatar !== '' ? $existingAvatar : null;
    }

    if ($existing !== null) {
        $profileId = (int) $existing['id'];
        $status = $intent;
        $update = $conn->prepare(
            'UPDATE talent_profiles
             SET headline = ?, bio = ?, category = ?, skills = ?, experience_years = ?,
                 location_city = ?, location_country = ?, availability = ?, showreel_url = ?,
                 avatar_url = ?, share_phone_with_applied = ?, status = ?
             WHERE id = ? AND user_id = ?'
        );
        $update->bind_param(
            'ssssisssssisii',
            $headlineValue,
            $bioValue,
            $categoryValue,
            $skillsJson,
            $experience,
            $cityValue,
            $countryValue,
            $availability,
            $showreelValue,
            $newAvatar,
            $sharePhoneWithApplied,
            $status,
            $profileId,
            $userId
        );
        $update->execute();
        $update->close();
    } else {
        $status = $intent;
        $insert = $conn->prepare(
            'INSERT INTO talent_profiles
                (user_id, headline, bio, category, skills, experience_years,
                 location_city, location_country, availability, showreel_url, avatar_url, share_phone_with_applied, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->bind_param(
            'issssisssssis',
            $userId,
            $headlineValue,
            $bioValue,
            $categoryValue,
            $skillsJson,
            $experience,
            $cityValue,
            $countryValue,
            $availability,
            $showreelValue,
            $newAvatar,
            $sharePhoneWithApplied,
            $status
        );
        $insert->execute();
        $insert->close();
    }

    // Save optional phone number on users table when profile form included the field
    if (array_key_exists('phone', $_POST)) {
        $phoneValue = $phone !== '' ? $phone : null;
        $updPhone = $conn->prepare('UPDATE users SET phone = ? WHERE id = ?');
        $updPhone->bind_param('si', $phoneValue, $userId);
        $updPhone->execute();
        $updPhone->close();
    }

    $conn->commit();

    if ($oldAvatarToDelete !== '' && $oldAvatarToDelete !== (string) $newAvatar) {
        portal_delete_local_upload($oldAvatarToDelete);
    }

    portal_flash_set(
        'success',
        $intent === 'active' ? 'Profile published successfully.' : 'Profile saved as draft.'
    );
    portal_redirect('index2.php#profile');
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }

    if ($uploadedAvatarUrl !== '') {
        portal_delete_local_upload($uploadedAvatarUrl);
    }

    error_log('TalentSpread profile save failed: ' . $e->getMessage());
    portal_flash_set('danger', 'We could not save your profile. Please check your input and try again.', $old);
    portal_redirect($redirect);
}
