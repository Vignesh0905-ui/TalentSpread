<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/public_bootstrap.php';
require_once __DIR__ . '/includes/public_showcase_data.php';

$activeNav = 'talents';
$talent = null;
$portfolio = [];
$notFound = false;
$loadError = false;

$rawId = $_GET['id'] ?? '';
$id = (is_string($rawId) || is_int($rawId)) && ctype_digit((string) $rawId) ? (int) $rawId : 0;

if ($id > 0) {
    $row = public_showcase_find_talent($id);
    if ($row !== null) {
        $talent = $row;
        $portfolio = is_array($row['portfolio'] ?? null) ? $row['portfolio'] : [];
    } else {
        $notFound = true;
    }
} else {
    $notFound = true;
}

if ($notFound) {
    http_response_code(404);
    $pageTitle = 'Talent Not Found | TalentSpread';
    $pageDescription = 'The requested talent profile could not be found on TalentSpread.';
} elseif ($loadError) {
    http_response_code(500);
    $pageTitle = 'Talent Unavailable | TalentSpread';
    $pageDescription = 'The requested talent profile is temporarily unavailable.';
} else {
    $displayName = trim((string) ($talent['first_name'] ?? '') . ' ' . (string) ($talent['last_name'] ?? ''));
    $pageTitle = ($displayName !== '' ? $displayName : 'Talent Profile') . ' | TalentSpread';
    $pageDescription = public_excerpt($talent['headline'] ?? ($talent['bio'] ?? ''), 155);
}

require __DIR__ . '/includes/public_header.php';

$mediaIcons = [
    'image' => 'image',
    'video' => 'video',
    'audio' => 'audio-lines',
    'document' => 'file-text',
    'link' => 'link',
];
?>

<div class="container-fluid px-3 px-md-4 px-xl-5 py-4 py-lg-5 public-page">

    <a href="talents.php" class="public-link small fw-medium d-inline-flex align-items-center gap-1 mb-3">
        <i data-lucide="arrow-left" width="16" height="16" aria-hidden="true"></i>
        Back to Explore Talents
    </a>

    <?php if ($notFound): ?>
        <?php public_render_empty_state(
            'user-x',
            'Talent profile not found',
            'This talent profile may be hidden or no longer available, or the link is invalid.',
            '<a href="talents.php" class="btn btn-violet fw-semibold">Explore Talents</a>'
        ); ?>
    <?php elseif ($loadError || !$talent): ?>
        <?php public_render_empty_state(
            'triangle-alert',
            'Talent profile is unavailable right now',
            'We could not load this profile. Please try again shortly.',
            '<a href="talents.php" class="btn btn-surface fw-semibold">Back to Explore Talents</a>'
        ); ?>
    <?php else: ?>
        <?php
        $firstName = trim((string) ($talent['first_name'] ?? ''));
        $lastName = trim((string) ($talent['last_name'] ?? ''));
        $displayName = trim($firstName . ' ' . $lastName) ?: 'Talent member';
        $headline = trim((string) ($talent['headline'] ?? ''));
        $category = trim((string) ($talent['category'] ?? ''));
        $location = public_location($talent['location_city'] ?? '', $talent['location_country'] ?? '');
        $experience = (int) ($talent['experience_years'] ?? 0);
        $availability = (string) ($talent['availability'] ?? '');
        $availabilityLabel = public_label($availability);
        $avatar = public_safe_url($talent['avatar_url'] ?? '');
        $showreel = public_safe_url($talent['showreel_url'] ?? '');
        $skills = public_decode_skills($talent['skills'] ?? null);

        $availabilityClass = 'bg-surface-container-high text-on-surface-variant';

        if ($availability === 'available') {
            $availabilityClass = 'bg-success-container text-on-success-container';
        } elseif ($availability === 'open_to_work') {
            $availabilityClass = 'bg-warning-container text-on-warning-container';
        }
        ?>
        <article class="card light-card bg-surface-container border rounded-3 overflow-hidden mb-4">
            <div class="card-body p-4 p-lg-5 d-flex flex-column gap-4">

                <header class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                    <?php if ($avatar !== ''): ?>
                        <img src="<?= e($avatar) ?>" alt="Profile photo of <?= e($displayName) ?>" class="public-avatar public-avatar-lg rounded-circle">
                    <?php else: ?>
                        <span class="public-avatar public-avatar-lg public-avatar-initials rounded-circle" aria-hidden="true"><?= e(public_initials($firstName, $lastName)) ?></span>
                    <?php endif; ?>

                    <div class="d-flex flex-column gap-2">
                        <div>
                            <h1 class="display-6 fw-bold text-on-surface mb-1"><?= e($displayName) ?></h1>
                            <?php if ($headline !== ''): ?>
                                <p class="fs-5 text-on-surface-variant mb-0"><?= e($headline) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <?php if ($category !== ''): ?>
                                <span class="badge rounded-pill bg-surface-container-high text-on-surface fw-medium"><?= e($category) ?></span>
                            <?php endif; ?>
                            <?php if ($availabilityLabel !== ''): ?>
                                <span class="badge rounded-pill <?= e($availabilityClass) ?> fw-medium"><?= e($availabilityLabel) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </header>

                <div class="d-flex flex-wrap gap-3 small text-on-surface-variant">
                    <?php if ($location !== ''): ?>
                        <span class="d-inline-flex align-items-center gap-1">
                            <i data-lucide="map-pin" width="15" height="15" aria-hidden="true"></i>
                            <?= e($location) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($experience > 0): ?>
                        <span class="d-inline-flex align-items-center gap-1">
                            <i data-lucide="award" width="15" height="15" aria-hidden="true"></i>
                            <?= $experience ?> <?= $experience === 1 ? 'year' : 'years' ?> experience
                        </span>
                    <?php endif; ?>
                </div>

                <hr class="public-divider my-0">

                <section aria-labelledby="talentAboutHeading">
                    <h2 id="talentAboutHeading" class="fs-5 fw-semibold text-on-surface mb-2">About</h2>
                    <?php if (trim((string) ($talent['bio'] ?? '')) !== ''): ?>
                        <div class="text-on-surface-variant public-preline"><?= nl2br(e($talent['bio'])) ?></div>
                    <?php else: ?>
                        <p class="text-on-surface-variant mb-0">This talent member has not added a bio yet.</p>
                    <?php endif; ?>
                </section>

                <?php if ($skills): ?>
                    <section aria-labelledby="talentSkillsHeading">
                        <h2 id="talentSkillsHeading" class="fs-5 fw-semibold text-on-surface mb-2">Skills</h2>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($skills as $skillName): ?>
                                <span class="badge rounded-pill bg-surface-container-high border text-on-surface fw-normal px-3 py-2"><?= e($skillName) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($showreel !== ''): ?>
                    <section aria-labelledby="talentShowreelHeading">
                        <h2 id="talentShowreelHeading" class="fs-5 fw-semibold text-on-surface mb-2">Showreel</h2>
                        <a href="<?= e($showreel) ?>" target="_blank" rel="noopener noreferrer" class="public-media-item">
                            <span class="public-media-icon" aria-hidden="true">
                                <i data-lucide="play-circle" width="20" height="20"></i>
                            </span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-block fw-semibold text-on-surface">View showreel</span>
                                <span class="d-block small text-on-surface-variant">Opens in a new tab</span>
                            </span>
                            <i data-lucide="external-link" width="16" height="16" aria-hidden="true"></i>
                        </a>
                    </section>
                <?php endif; ?>

                <hr class="public-divider my-0">

                <section class="d-flex flex-column gap-2" data-action-scope aria-label="Talent actions">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-violet fw-semibold d-inline-flex align-items-center gap-2 px-3" data-auth-required data-action="hire" data-action-label="Hire Now">
                            <i data-lucide="handshake" width="16" height="16" aria-hidden="true"></i>
                            Hire Now
                        </button>
                        <button type="button" class="btn btn-chip fw-semibold d-inline-flex align-items-center gap-2 px-3" data-auth-required data-action="contact" data-action-label="Contact">
                            <i data-lucide="mail" width="16" height="16" aria-hidden="true"></i>
                            Contact
                        </button>
                    </div>
                    <div class="public-action-notice" data-action-notice role="status" aria-live="polite" hidden></div>
                </section>

            </div>
        </article>

        <section aria-labelledby="portfolioHeading">
            <div class="public-section-head">
                <div>
                    <p class="public-eyebrow mb-1">Work</p>
                    <h2 id="portfolioHeading" class="h3 fw-semibold text-on-surface mb-0">Portfolio</h2>
                </div>
            </div>

            <?php if (!$portfolio): ?>
                <div class="bg-surface-container border rounded-3 p-4 text-center text-on-surface-variant small">
                    No portfolio items have been published yet.
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($portfolio as $item): ?>
                        <?php
                        $mediaType = (string) ($item['media_type'] ?? '');
                        $itemUrl = public_safe_url($item['url'] ?? '');
                        $thumbUrl = public_safe_url($item['thumbnail_url'] ?? '');
                        if ($thumbUrl === '' && $mediaType === 'image') {
                            $thumbUrl = $itemUrl;
                        }
                        $iconName = $mediaIcons[$mediaType] ?? 'file';
                        $itemTitle = trim((string) ($item['title'] ?? '')) ?: public_label($mediaType ?: 'media');
                        $itemDescription = trim((string) ($item['description'] ?? ''));
                        ?>
                        <div class="col-md-6">
                            <?php if ($itemUrl !== ''): ?>
                                <a href="<?= e($itemUrl) ?>" target="_blank" rel="noopener noreferrer" class="public-media-item h-100">
                            <?php else: ?>
                                <div class="public-media-item h-100">
                            <?php endif; ?>
                                <?php if ($thumbUrl !== ''): ?>
                                    <img src="<?= e($thumbUrl) ?>" alt="" class="public-media-thumb" loading="lazy">
                                <?php else: ?>
                                    <span class="public-media-icon" aria-hidden="true">
                                        <i data-lucide="<?= e($iconName) ?>" width="20" height="20"></i>
                                    </span>
                                <?php endif; ?>
                                <span class="flex-grow-1 min-w-0">
                                    <span class="d-block fw-semibold text-on-surface"><?= e($itemTitle) ?></span>
                                    <span class="d-block small text-on-surface-variant">
                                        <?= e(public_label($mediaType)) ?><?= $itemDescription !== '' ? ' · ' . e(public_excerpt($itemDescription, 80)) : '' ?>
                                    </span>
                                </span>
                                <?php if ($itemUrl !== ''): ?>
                                    <i data-lucide="external-link" width="16" height="16" aria-hidden="true"></i>
                                <?php endif; ?>
                            <?php if ($itemUrl !== ''): ?>
                                </a>
                            <?php else: ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
