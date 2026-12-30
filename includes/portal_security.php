<?php
declare(strict_types=1);

/**
 * Shared security, validation, flash, URL and upload helpers for the
 * authenticated talent and production portals.
 *
 * This file does not start sessions or change authentication logic.
 * Endpoints must require auth/auth_check.php and call requireRole(...) first.
 */

function portal_abort(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    $safe = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!DOCTYPE html><html lang="en" data-bs-theme="dark"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'
        . $status . ' | TalentSpread</title></head><body style="background:#07080a;color:#f5f5f7;font-family:Inter,sans-serif;padding:2rem;">'
        . '<h1 style="font-size:1.25rem;">' . $safe . '</h1></body></html>';
    exit;
}

function portal_redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function portal_require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        portal_abort(405, 'Method Not Allowed');
    }
}

function portal_csrf_token(): string
{
    if (!isset($_SESSION['portal_csrf_token']) || !is_string($_SESSION['portal_csrf_token']) || strlen($_SESSION['portal_csrf_token']) !== 64) {
        $_SESSION['portal_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['portal_csrf_token'];
}

function portal_csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(portal_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function portal_verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || $token === '' || !hash_equals(portal_csrf_token(), $token)) {
        portal_abort(403, 'Invalid security token. Please refresh the page and try again.');
    }
}

/**
 * @param array<string, mixed> $old
 */
function portal_flash_set(string $type, string $message, array $old = []): void
{
    $_SESSION['portal_flash'] = [
        'type' => $type === 'success' ? 'success' : 'danger',
        'message' => $message,
        'old' => $old,
    ];
}

/**
 * @return array{type:string,message:string,old:array<string,mixed>}|null
 */
function portal_flash_get(): ?array
{
    $flash = $_SESSION['portal_flash'] ?? null;
    unset($_SESSION['portal_flash']);

    if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
        return null;
    }

    return [
        'type' => $flash['type'] === 'success' ? 'success' : 'danger',
        'message' => (string) $flash['message'],
        'old' => is_array($flash['old'] ?? null) ? $flash['old'] : [],
    ];
}

function portal_post_text(string $key): string
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);

    if ($value !== '' && !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }

    return $value;
}

function portal_strlen(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

function portal_slugify(string $text, string $fallback = 'item', int $maxLength = 180): string
{
    $text = trim($text);

    if ($text !== '' && function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        if (is_string($converted) && $converted !== '') {
            $text = $converted;
        }
    }

    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');

    if ($text === '') {
        $text = $fallback;
    }

    if (strlen($text) > $maxLength) {
        $text = rtrim(substr($text, 0, $maxLength), '-');
    }

    return $text !== '' ? $text : $fallback;
}

/**
 * Validate an external URL. Only http(s) URLs with a host are accepted.
 */
function portal_validate_http_url(string $url, string $label, bool $required = false): ?string
{
    if ($url === '') {
        return $required ? $label . ' is required.' : null;
    }

    if (portal_strlen($url) > 2048) {
        return $label . ' is too long.';
    }

    if (preg_match('/[\x00-\x1F\x7F\s]/', $url)) {
        return $label . ' is not a valid URL.';
    }

    $parts = parse_url($url);

    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return $label . ' must be a valid http:// or https:// URL.';
    }

    $scheme = strtolower((string) $parts['scheme']);

    if (!in_array($scheme, ['http', 'https'], true)) {
        return $label . ' must start with http:// or https://.';
    }

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return $label . ' is not a valid URL.';
    }

    return null;
}

/**
 * Validate a URL that may be external http(s) or an app-relative upload path.
 */
function portal_is_safe_media_url(string $url): bool
{
    if ($url === '' || portal_strlen($url) > 2048 || preg_match('/[\x00-\x1F\x7F\s]/', $url)) {
        return false;
    }

    if (preg_match('~^https?://~i', $url)) {
        return portal_validate_http_url($url, 'URL') === null;
    }

    if (str_starts_with($url, 'uploads/')) {
        return (bool) preg_match('~^uploads/(avatars|portfolio|home_media)/[A-Za-z0-9._-]+$~', $url)
            && !str_contains($url, '..');
    }

    return false;
}

function portal_upload_root(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
}

function portal_upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the allowed upload limit.',
        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'The upload could not be stored. Please try again.',
        default => 'The upload failed. Please try again.',
    };
}

/**
 * @return array<string, array{max:int, ext:array<string,string>}>
 */
function portal_upload_rules(): array
{
    return [
        'avatar' => [
            'max' => 3 * 1024 * 1024,
            'dir' => 'avatars',
            'ext' => [
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png'],
                'webp' => ['image/webp'],
            ],
        ],
        'image' => [
            'max' => 5 * 1024 * 1024,
            'dir' => 'portfolio',
            'ext' => [
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png'],
                'webp' => ['image/webp'],
                'gif' => ['image/gif'],
            ],
        ],
        'video' => [
            'max' => 25 * 1024 * 1024,
            'dir' => 'portfolio',
            'ext' => [
                'mp4' => ['video/mp4'],
                'webm' => ['video/webm'],
                'mov' => ['video/quicktime'],
            ],
        ],
        'audio' => [
            'max' => 15 * 1024 * 1024,
            'dir' => 'portfolio',
            'ext' => [
                'mp3' => ['audio/mpeg'],
                'wav' => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
                'ogg' => ['audio/ogg'],
            ],
        ],
        'document' => [
            'max' => 10 * 1024 * 1024,
            'dir' => 'portfolio',
            'ext' => [
                'pdf' => ['application/pdf'],
            ],
        ],
        'home_image' => [
            'max' => 5 * 1024 * 1024,
            'dir' => 'home_media',
            'ext' => [
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png'],
                'webp' => ['image/webp'],
                'gif' => ['image/gif'],
            ],
        ],
        'home_video' => [
            'max' => 30 * 1024 * 1024,
            'dir' => 'home_media',
            'ext' => [
                'mp4' => ['video/mp4'],
                'webm' => ['video/webm'],
                'mov' => ['video/quicktime'],
            ],
        ],
    ];
}

/**
 * Store a validated upload and return its app-relative public URL.
 *
 * @param array<string, mixed> $file
 * @return array{ok:bool,error:string,url:string}
 */
function portal_store_upload(array $file, string $kind): array
{
    $rules = portal_upload_rules();

    if (!isset($rules[$kind])) {
        return ['ok' => false, 'error' => 'Unsupported upload type.', 'url' => ''];
    }

    $rule = $rules[$kind];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => portal_upload_error_message($error), 'url' => ''];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $originalName = (string) ($file['name'] ?? '');
    $size = (int) ($file['size'] ?? 0);

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'The upload could not be verified.', 'url' => ''];
    }

    if ($size <= 0 || $size > (int) $rule['max']) {
        return ['ok' => false, 'error' => 'The file size is not allowed.', 'url' => ''];
    }

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($extension === '' || !isset($rule['ext'][$extension])) {
        return ['ok' => false, 'error' => 'This file extension is not allowed.', 'url' => ''];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    if (!is_string($mime) || !in_array($mime, $rule['ext'][$extension], true)) {
        return ['ok' => false, 'error' => 'The file content does not match an allowed file type.', 'url' => ''];
    }

    if ($kind === 'avatar' || $kind === 'image' || $kind === 'home_image') {
        $imageInfo = @getimagesize($tmp);

        if ($imageInfo === false) {
            return ['ok' => false, 'error' => 'The uploaded image is not valid.', 'url' => ''];
        }
    }

    $root = portal_upload_root();
    $targetDir = $root . DIRECTORY_SEPARATOR . $rule['dir'];

    if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        error_log('TalentSpread upload directory could not be created.');
        return ['ok' => false, 'error' => 'The upload directory is unavailable.', 'url' => ''];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmp, $destination)) {
        error_log('TalentSpread upload could not be moved into storage.');
        return ['ok' => false, 'error' => 'The file could not be stored. Please try again.', 'url' => ''];
    }

    @chmod($destination, 0644);

    return ['ok' => true, 'error' => '', 'url' => 'uploads/' . $rule['dir'] . '/' . $filename];
}

/**
 * Delete a previously stored local upload (only inside uploads/).
 */
function portal_delete_local_upload(string $url): void
{
    if (!str_starts_with($url, 'uploads/') || str_contains($url, '..')) {
        return;
    }

    $root = realpath(portal_upload_root());
    $target = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $url));

    if ($root === false || $target === false) {
        return;
    }

    $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    if (str_starts_with($target, $rootPrefix) && is_file($target)) {
        @unlink($target);
    }
}

/**
 * Parse comma/newline separated skills into a clean JSON array.
 *
 * @return array{ok:bool,error:string,skills:array<int,string>}
 */
function portal_parse_skills(string $raw): array
{
    $parts = preg_split('/[\r\n,]+/', $raw) ?: [];
    $skills = [];

    foreach ($parts as $part) {
        $skill = trim((string) preg_replace('/\s+/', ' ', $part));

        if ($skill === '') {
            continue;
        }

        if (portal_strlen($skill) > 60) {
            return ['ok' => false, 'error' => 'Each skill must be 60 characters or fewer.', 'skills' => []];
        }

        $key = mb_strtolower($skill, 'UTF-8');

        if (!isset($skills[$key])) {
            $skills[$key] = $skill;
        }
    }

    $skills = array_values($skills);

    if (count($skills) > 30) {
        return ['ok' => false, 'error' => 'Please list no more than 30 skills.', 'skills' => []];
    }

    return ['ok' => true, 'error' => '', 'skills' => $skills];
}

/**
 * @param array<int, string> $skills
 */
function portal_encode_skills(array $skills): string
{
    $json = json_encode(array_values($skills), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return is_string($json) ? $json : '[]';
}

/**
 * Human label for portal status values.
 */
function portal_label(string $value): string
{
    $labels = [
        'open' => 'Open',
        'draft' => 'Draft',
        'closed' => 'Closed',
        'archived' => 'Archived',
        'active' => 'Active',
        'hidden' => 'Hidden',
        'suspended' => 'Suspended',
        'pending' => 'Pending',
        'full_time' => 'Full Time',
        'part_time' => 'Part Time',
        'contract' => 'Contract',
        'freelance' => 'Freelance',
        'internship' => 'Internship',
        'on_site' => 'On Site',
        'remote' => 'Remote',
        'hybrid' => 'Hybrid',
        'available' => 'Available',
        'open_to_work' => 'Open to Work',
        'not_available' => 'Not Available',
        'image' => 'Image',
        'video' => 'Video',
        'audio' => 'Audio',
        'document' => 'Document',
        'link' => 'Link',
    ];

    if (isset($labels[$value])) {
        return $labels[$value];
    }

    return ucwords(str_replace('_', ' ', $value));
}

function portal_format_datetime_local($value): string
{
    $value = trim((string) ($value ?? ''));

    if ($value === '') {
        return '';
    }

    $timestamp = strtotime($value);

    return $timestamp !== false ? date('Y-m-d\TH:i', $timestamp) : '';
}

function portal_format_date($value): string
{
    $value = trim((string) ($value ?? ''));

    if ($value === '') {
        return '';
    }

    $timestamp = strtotime($value);

    return $timestamp !== false ? date('M j, Y', $timestamp) : $value;
}

/**
 * Parse an HTML datetime-local value into MySQL DATETIME or null.
 * Returns false when the value is invalid and non-empty.
 *
 * @return string|false|null
 */
function portal_parse_datetime_local(string $value)
{
    $value = trim($value);

    if ($value === '') {
        return null;
    }

    $formats = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'];

    foreach ($formats as $format) {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

        if ($date !== false && $date->format($format) === $value) {
            return $date->format('Y-m-d H:i:s');
        }
    }

    return false;
}

function portal_safe_url($url): string
{
    $url = trim((string) ($url ?? ''));

    if ($url === '') {
        return '';
    }

    if (preg_match('~^https?://~i', $url) && portal_validate_http_url($url, 'URL') === null) {
        return $url;
    }

    if (portal_is_safe_media_url($url)) {
        return $url;
    }

    return '';
}

function portal_initials(string $first, string $last): string
{
    $a = trim($first) !== '' ? mb_substr(trim($first), 0, 1, 'UTF-8') : '';
    $b = trim($last) !== '' ? mb_substr(trim($last), 0, 1, 'UTF-8') : '';
    $initials = trim($a . $b);

    return $initials !== '' ? strtoupper($initials) : 'TS';
}

/**
 * Return the production house owned by the user, requiring both the owner
 * pointer on production_houses and an active owner membership row.
 *
 * @return array<string, mixed>|null
 */
function portal_get_owned_house(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare(
        "SELECT ph.*
         FROM production_houses ph
         INNER JOIN production_members pm
             ON pm.production_house_id = ph.id
            AND pm.user_id = ph.owner_user_id
         WHERE ph.owner_user_id = ?
           AND pm.user_id = ?
           AND pm.member_role = 'owner'
           AND pm.status = 'active'
         ORDER BY ph.id ASC
         LIMIT 1"
    );
    $stmt->bind_param('ii', $userId, $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Generate a unique production-house slug.
 */
function portal_unique_house_slug(mysqli $conn, string $name): string
{
    $base = portal_slugify($name, 'production-house', 170);

    for ($i = 1; $i <= 500; $i++) {
        $slug = $i === 1 ? $base : $base . '-' . $i;
        $stmt = $conn->prepare('SELECT id FROM production_houses WHERE slug = ? LIMIT 1');
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$exists) {
            return $slug;
        }
    }

    return $base . '-' . bin2hex(random_bytes(4));
}

/**
 * Generate a unique opening slug within one production house.
 */
function portal_unique_opening_slug(mysqli $conn, int $houseId, string $title, int $excludeOpeningId = 0): string
{
    $base = portal_slugify($title, 'opening', 170);

    for ($i = 1; $i <= 500; $i++) {
        $slug = $i === 1 ? $base : $base . '-' . $i;
        $stmt = $conn->prepare(
            'SELECT id FROM openings WHERE production_house_id = ? AND slug = ? AND id <> ? LIMIT 1'
        );
        $stmt->bind_param('isi', $houseId, $slug, $excludeOpeningId);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$exists) {
            return $slug;
        }
    }

    return $base . '-' . bin2hex(random_bytes(4));
}
