<?php
declare(strict_types=1);

/**
 * Public page bootstrap.
 * Starts the existing PHP session and exposes read-only auth helpers.
 * Does not modify authentication logic or session data.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function public_role(): ?string
{
    $role = $_SESSION['role'] ?? null;

    return in_array($role, ['talent', 'company'], true) ? (string) $role : null;
}

function public_is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && public_role() !== null;
}

function public_portal_url(): ?string
{
    if (!public_is_logged_in()) {
        return null;
    }

    if (public_role() === 'talent') {
        return 'user_portal-2/index2.php';
    }

    if (public_role() === 'company') {
        return 'production_portal-1/index1.php';
    }

    return null;
}

function public_project_visibility_sql(string $alias = 'o'): string
{
    return "{$alias}.status = 'open' AND {$alias}.published_at IS NOT NULL AND ({$alias}.closes_at IS NULL OR {$alias}.closes_at >= NOW())";
}

function public_talent_visibility_sql(string $alias = 'tp'): string
{
    return "{$alias}.status = 'active'";
}

/**
 * Bind parameters to a mysqli statement safely for dynamic queries.
 *
 * @param array<int, mixed> $params
 */
function public_stmt_bind(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types === '') {
        return;
    }

    $values = [];
    $values[] = &$types;

    foreach ($params as $index => $value) {
        $values[] = &$params[$index];
    }

    call_user_func_array([$stmt, 'bind_param'], $values);
}

function public_like_pattern(string $term): string
{
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

    return '%' . $escaped . '%';
}

function public_decode_skills($raw): array
{
    if (is_array($raw)) {
        $decoded = $raw;
    } else {
        $decoded = json_decode((string) ($raw ?? ''), true);
    }

    if (!is_array($decoded)) {
        return [];
    }

    $skills = [];

    foreach ($decoded as $skill) {
        if (!is_scalar($skill)) {
            continue;
        }

        $skill = trim((string) $skill);

        if ($skill !== '') {
            $skills[] = $skill;
        }
    }

    return array_values(array_unique($skills));
}

function public_safe_url($url): string
{
    $url = trim((string) ($url ?? ''));

    if ($url === '') {
        return '';
    }

    if (preg_match('~^(https?://|/|\./|\.\./)~i', $url)) {
        return $url;
    }

    if (preg_match('~^[a-zA-Z][a-zA-Z0-9+.-]*:~', $url)) {
        return '';
    }

    return $url;
}

function public_label(string $value): string
{
    $labels = [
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
    ];

    if (isset($labels[$value])) {
        return $labels[$value];
    }

    return ucwords(str_replace('_', ' ', $value));
}

function public_location($city, $country): string
{
    $parts = [];

    foreach ([$city, $country] as $part) {
        $part = trim((string) ($part ?? ''));

        if ($part !== '') {
            $parts[] = $part;
        }
    }

    return implode(', ', $parts);
}

function public_money($amount): string
{
    if ($amount === null || $amount === '') {
        return '';
    }

    $formatted = number_format((float) $amount, 2, '.', ',');

    return rtrim(rtrim($formatted, '0'), '.');
}

function public_budget($min, $max, $currency): string
{
    $minText = public_money($min);
    $maxText = public_money($max);

    if ($minText === '' && $maxText === '') {
        return '';
    }

    $prefix = trim((string) ($currency ?? '')) !== ''
        ? strtoupper(trim((string) $currency)) . ' '
        : '';

    if ($minText !== '' && $maxText !== '') {
        return $prefix . $minText . ' – ' . $maxText;
    }

    if ($minText !== '') {
        return $prefix . $minText . '+';
    }

    return 'Up to ' . $prefix . $maxText;
}

function public_excerpt($text, int $limit = 150): string
{
    $text = trim((string) preg_replace('/\s+/', ' ', (string) ($text ?? '')));

    if ($text === '') {
        return '';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text) > $limit) {
            return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
        }

        return $text;
    }

    if (strlen($text) > $limit) {
        return rtrim(substr($text, 0, $limit - 1)) . '...';
    }

    return $text;
}

function public_initials($firstName, $lastName, string $fallback = 'TS'): string
{
    $first = trim((string) ($firstName ?? ''));
    $last = trim((string) ($lastName ?? ''));

    $firstChar = $first !== '' ? mb_substr($first, 0, 1) : '';
    $lastChar = $last !== '' ? mb_substr($last, 0, 1) : '';

    $initials = trim($firstChar . $lastChar);

    return $initials !== '' ? strtoupper($initials) : $fallback;
}

function public_format_date($date, string $format = 'M j, Y'): string
{
    $date = trim((string) ($date ?? ''));

    if ($date === '') {
        return '';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false ? date($format, $timestamp) : $date;
}

function public_render_empty_state(string $icon, string $title, string $message, string $actionHtml = ''): void
{
    ?>
    <div class="public-empty-state bg-surface-container border rounded-3 text-center p-4 p-md-5">
        <span class="public-empty-icon d-inline-flex align-items-center justify-content-center rounded-3 mb-3" aria-hidden="true">
            <i data-lucide="<?= e($icon) ?>" width="26" height="26"></i>
        </span>
        <h2 class="fs-4 fw-semibold text-on-surface mb-2"><?= e($title) ?></h2>
        <p class="text-on-surface-variant mb-0 mx-auto public-empty-copy"><?= e($message) ?></p>
        <?php if ($actionHtml !== ''): ?>
            <div class="mt-4"><?= $actionHtml ?></div>
        <?php endif; ?>
    </div>
    <?php
}

function public_render_detail_tile(string $label, string $value): void
{
    ?>
    <div class="col-sm-6 col-lg-4">
        <div class="public-detail-tile bg-surface-container-low border rounded-3 p-3 h-100">
            <p class="small text-on-surface-variant mb-1"><?= e($label) ?></p>
            <p class="fw-semibold text-on-surface mb-0"><?= e($value !== '' ? $value : 'Not specified') ?></p>
        </div>
    </div>
    <?php
}

/**
 * @param array<string, mixed> $project
 */
function public_render_project_card(array $project, string $detailUrl): void
{
    $title = trim((string) ($project['title'] ?? '')) ?: 'Untitled project';
    $company = trim((string) ($project['company_name'] ?? ''));
    $category = trim((string) ($project['category'] ?? ''));
    $employment = public_label((string) ($project['employment_type'] ?? ''));
    $workMode = public_label((string) ($project['work_mode'] ?? ''));
    $location = public_location($project['location_city'] ?? '', $project['location_country'] ?? '');
    $description = public_excerpt($project['description'] ?? '', 150);
    $positions = (int) ($project['positions_available'] ?? 0);
    $budget = public_budget($project['budget_min'] ?? null, $project['budget_max'] ?? null, $project['currency'] ?? null);
    ?>
    <article class="card light-card public-card h-100 bg-surface-container border rounded-3">
        <div class="card-body d-flex flex-column gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if ($category !== ''): ?>
                    <span class="badge rounded-pill bg-surface-container-high text-on-surface fw-medium"><?= e($category) ?></span>
                <?php endif; ?>
                <span class="badge rounded-pill bg-success-container text-on-success-container fw-medium">Open</span>
            </div>

            <div>
                <h3 class="fs-5 fw-semibold text-on-surface mb-1"><?= e($title) ?></h3>
                <?php if ($company !== ''): ?>
                    <p class="small text-secondary fw-medium mb-0"><?= e($company) ?></p>
                <?php endif; ?>
            </div>

            <?php if ($description !== ''): ?>
                <p class="small text-on-surface-variant mb-0 public-card-desc"><?= e($description) ?></p>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-3 small text-on-surface-variant">
                <?php if ($employment !== ''): ?>
                    <span class="d-inline-flex align-items-center gap-1">
                        <i data-lucide="briefcase" width="14" height="14" aria-hidden="true"></i>
                        <?= e($employment) ?>
                    </span>
                <?php endif; ?>
                <?php if ($workMode !== ''): ?>
                    <span class="d-inline-flex align-items-center gap-1">
                        <i data-lucide="laptop" width="14" height="14" aria-hidden="true"></i>
                        <?= e($workMode) ?>
                    </span>
                <?php endif; ?>
                <?php if ($location !== ''): ?>
                    <span class="d-inline-flex align-items-center gap-1">
                        <i data-lucide="map-pin" width="14" height="14" aria-hidden="true"></i>
                        <?= e($location) ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($positions > 0 || $budget !== ''): ?>
                <div class="d-flex flex-wrap gap-2 mt-auto pt-1">
                    <?php if ($positions > 0): ?>
                        <span class="badge bg-surface-container-high border text-on-surface-variant fw-normal">
                            <?= $positions ?> <?= $positions === 1 ? 'position' : 'positions' ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($budget !== ''): ?>
                        <span class="badge bg-surface-container-high border text-on-surface-variant fw-normal">
                            <?= e($budget) ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card-footer bg-transparent border-top d-flex flex-column gap-2" data-action-scope>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e($detailUrl) ?>" class="btn btn-sm btn-surface fw-semibold">View details</a>
                <button type="button" class="btn btn-sm btn-violet fw-semibold" data-auth-required data-action="apply" data-action-label="Apply Now">
                    Apply Now
                </button>
                <button type="button" class="btn btn-sm btn-chip fw-semibold" data-auth-required data-action="save" data-action-label="Save">
                    Save
                </button>
            </div>
            <div class="public-action-notice" data-action-notice role="status" aria-live="polite" hidden></div>
        </div>
    </article>
    <?php
}

/**
 * @param array<string, mixed> $talent
 */
function public_render_talent_card(array $talent, string $detailUrl): void
{
    $firstName = trim((string) ($talent['first_name'] ?? ''));
    $lastName = trim((string) ($talent['last_name'] ?? ''));
    $name = trim($firstName . ' ' . $lastName) ?: 'Talent member';
    $headline = trim((string) ($talent['headline'] ?? ''));
    $category = trim((string) ($talent['category'] ?? ''));
    $location = public_location($talent['location_city'] ?? '', $talent['location_country'] ?? '');
    $experience = (int) ($talent['experience_years'] ?? 0);
    $availability = (string) ($talent['availability'] ?? '');
    $availabilityLabel = public_label($availability);
    $avatar = public_safe_url($talent['avatar_url'] ?? '');
    $skills = public_decode_skills($talent['skills'] ?? null);
    $description = public_excerpt($talent['bio'] ?? '', 140);

    $availabilityClass = 'bg-surface-container-high text-on-surface-variant';

    if ($availability === 'available') {
        $availabilityClass = 'bg-success-container text-on-success-container';
    } elseif ($availability === 'open_to_work') {
        $availabilityClass = 'bg-warning-container text-on-warning-container';
    }
    ?>
    <article class="card light-card public-card h-100 bg-surface-container border rounded-3">
        <div class="card-body d-flex flex-column gap-3">
            <div class="d-flex align-items-center gap-3">
                <?php if ($avatar !== ''): ?>
                    <img src="<?= e($avatar) ?>" alt="Profile photo of <?= e($name) ?>" class="public-avatar rounded-circle" loading="lazy">
                <?php else: ?>
                    <span class="public-avatar public-avatar-initials rounded-circle" aria-hidden="true"><?= e(public_initials($firstName, $lastName)) ?></span>
                <?php endif; ?>
                <div class="min-w-0">
                    <h3 class="fs-5 fw-semibold text-on-surface mb-1 text-truncate"><?= e($name) ?></h3>
                    <?php if ($headline !== ''): ?>
                        <p class="small text-on-surface-variant mb-0"><?= e($headline) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if ($category !== ''): ?>
                    <span class="badge rounded-pill bg-surface-container-high text-on-surface fw-medium"><?= e($category) ?></span>
                <?php endif; ?>
                <?php if ($availabilityLabel !== ''): ?>
                    <span class="badge rounded-pill <?= e($availabilityClass) ?> fw-medium"><?= e($availabilityLabel) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($description !== ''): ?>
                <p class="small text-on-surface-variant mb-0 public-card-desc"><?= e($description) ?></p>
            <?php endif; ?>

            <?php if ($skills): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach (array_slice($skills, 0, 4) as $skill): ?>
                        <span class="badge bg-surface-container-high border text-on-surface-variant fw-normal"><?= e($skill) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($skills) > 4): ?>
                        <span class="badge bg-surface-container-high border text-on-surface-variant fw-normal">+<?= count($skills) - 4 ?> more</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($location !== '' || $experience > 0): ?>
                <div class="d-flex flex-wrap gap-3 small text-on-surface-variant mt-auto pt-1">
                    <?php if ($location !== ''): ?>
                        <span class="d-inline-flex align-items-center gap-1">
                            <i data-lucide="map-pin" width="14" height="14" aria-hidden="true"></i>
                            <?= e($location) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($experience > 0): ?>
                        <span class="d-inline-flex align-items-center gap-1">
                            <i data-lucide="award" width="14" height="14" aria-hidden="true"></i>
                            <?= $experience ?> <?= $experience === 1 ? 'year' : 'years' ?> experience
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card-footer bg-transparent border-top d-flex flex-column gap-2" data-action-scope>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e($detailUrl) ?>" class="btn btn-sm btn-surface fw-semibold">View Profile</a>
                <button type="button" class="btn btn-sm btn-violet fw-semibold" data-auth-required data-action="hire" data-action-label="Hire Now">
                    Hire Now
                </button>
                <button type="button" class="btn btn-sm btn-chip fw-semibold" data-auth-required data-action="contact" data-action-label="Contact">
                    Contact
                </button>
            </div>
            <div class="public-action-notice" data-action-notice role="status" aria-live="polite" hidden></div>
        </div>
    </article>
    <?php
}
