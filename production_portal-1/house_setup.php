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

$action = portal_post_text('action');
if ($action === '') {
    $action = 'create_house';
}

if (!in_array($action, ['create_house', 'update_house'], true)) {
    portal_abort(400, 'Invalid request.');
}

$isUpdate = $action === 'update_house';
$redirect = $isUpdate ? 'index1.php?edit_house=1#home' : 'index1.php#home';
$old = [
    'name' => portal_post_text('name'),
    'description' => portal_post_text('description'),
    'city' => portal_post_text('city'),
    'country' => portal_post_text('country'),
    'website_url' => portal_post_text('website_url'),
    'logo_url' => portal_post_text('logo_url'),
];

$errors = [];

if ($old['name'] === '') {
    $errors[] = 'Production house name is required.';
} elseif (portal_strlen($old['name']) > 200) {
    $errors[] = 'Production house name must be 200 characters or fewer.';
}

if (portal_strlen($old['description']) > 5000) {
    $errors[] = 'Description must be 5000 characters or fewer.';
}

foreach (['city' => 'City', 'country' => 'Country'] as $field => $label) {
    if (portal_strlen($old[$field]) > 120) {
        $errors[] = $label . ' must be 120 characters or fewer.';
    }
}

$websiteError = portal_validate_http_url($old['website_url'], 'Website URL');
if ($websiteError !== null) {
    $errors[] = $websiteError;
}

$logoError = portal_validate_http_url($old['logo_url'], 'Logo URL');
if ($logoError !== null) {
    $errors[] = $logoError;
}

if ($errors) {
    portal_flash_set('danger', implode(' ', $errors), $old);
    portal_redirect($redirect);
}

$description = $old['description'] !== '' ? $old['description'] : null;
$city = $old['city'] !== '' ? $old['city'] : null;
$country = $old['country'] !== '' ? $old['country'] : null;
$website = $old['website_url'] !== '' ? $old['website_url'] : null;
$logo = $old['logo_url'] !== '' ? $old['logo_url'] : null;

try {
    $ownedHouse = portal_get_owned_house($conn, $userId);

    if ($isUpdate) {
        if ($ownedHouse === null) {
            portal_flash_set('danger', 'Create your production house first.');
            portal_redirect('index1.php#home');
        }

        $houseId = (int) $ownedHouse['id'];
        $rawHouseId = portal_post_text('house_id');
        if ($rawHouseId !== '' && (!ctype_digit($rawHouseId) || (int) $rawHouseId !== $houseId)) {
            portal_abort(403, 'Access Denied');
        }

        $conn->begin_transaction();

        $lock = $conn->prepare(
            'SELECT id, name, slug FROM production_houses WHERE id = ? AND owner_user_id = ? LIMIT 1 FOR UPDATE'
        );
        $lock->bind_param('ii', $houseId, $userId);
        $lock->execute();
        $current = $lock->get_result()->fetch_assoc();
        $lock->close();

        if (!$current) {
            $conn->rollback();
            portal_abort(404, 'Production house not found.');
        }

        $slug = (string) $current['slug'];
        if ((string) $current['name'] !== $old['name']) {
            $slug = portal_unique_house_slug($conn, $old['name']);
        }

        $updateHouse = $conn->prepare(
            'UPDATE production_houses
             SET name = ?, slug = ?, description = ?, logo_url = ?, website_url = ?, city = ?, country = ?
             WHERE id = ? AND owner_user_id = ?'
        );
        $updateHouse->bind_param(
            'sssssssii',
            $old['name'],
            $slug,
            $description,
            $logo,
            $website,
            $city,
            $country,
            $houseId,
            $userId
        );
        $updateHouse->execute();
        $updateHouse->close();

        $conn->commit();

        portal_flash_set('success', 'Production house updated successfully.');
        portal_redirect('index1.php#home');
    }

    if ($ownedHouse !== null) {
        portal_flash_set('danger', 'You already have a production house.');
        portal_redirect($redirect);
    }

    $conn->begin_transaction();

    $check = $conn->prepare('SELECT id FROM production_houses WHERE owner_user_id = ? LIMIT 1 FOR UPDATE');
    $check->bind_param('i', $userId);
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();
    $check->close();

    if ($existing) {
        $conn->rollback();
        portal_flash_set('danger', 'You already have a production house.');
        portal_redirect($redirect);
    }

    $slug = portal_unique_house_slug($conn, $old['name']);
    $status = 'active';

    $insertHouse = $conn->prepare(
        'INSERT INTO production_houses
            (owner_user_id, name, slug, description, logo_url, website_url, city, country, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertHouse->bind_param(
        'issssssss',
        $userId,
        $old['name'],
        $slug,
        $description,
        $logo,
        $website,
        $city,
        $country,
        $status
    );
    $insertHouse->execute();
    $houseId = (int) $conn->insert_id;
    $insertHouse->close();

    if ($houseId <= 0) {
        throw new RuntimeException('Production house insert did not return an id.');
    }

    $role = 'owner';
    $memberStatus = 'active';
    $insertMember = $conn->prepare(
        "INSERT INTO production_members
            (production_house_id, user_id, member_role, status, joined_at)
         VALUES (?, ?, ?, ?, NOW())"
    );
    $insertMember->bind_param('iiss', $houseId, $userId, $role, $memberStatus);
    $insertMember->execute();
    $insertMember->close();

    $conn->commit();

    unset($_SESSION['portal_flash']);
    portal_flash_set('success', 'Production house created successfully.');
    portal_redirect($redirect);
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
    }

    error_log('TalentSpread house setup failed: ' . $e->getMessage());
    portal_flash_set(
        'danger',
        $isUpdate ? 'We could not update your production house. Please try again.' : 'We could not create your production house. Please try again.',
        $old
    );
    portal_redirect($redirect);
}
