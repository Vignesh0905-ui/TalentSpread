<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/public_bootstrap.php';
require_once __DIR__ . '/includes/public_showcase_data.php';

$activeNav = 'projects';
$project = null;
$notFound = false;
$loadError = false;

$rawId = $_GET['id'] ?? '';
$id = (is_string($rawId) || is_int($rawId)) && ctype_digit((string) $rawId) ? (int) $rawId : 0;

if ($id > 0) {
    $project = public_showcase_find_project($id);
    if ($project === null) {
        $notFound = true;
    }
} else {
    $notFound = true;
}

if ($notFound) {
    http_response_code(404);
    $pageTitle = 'Project Not Found | TalentSpread';
    $pageDescription = 'The requested project could not be found on TalentSpread.';
} elseif ($loadError) {
    http_response_code(500);
    $pageTitle = 'Project Unavailable | TalentSpread';
    $pageDescription = 'The requested project is temporarily unavailable.';
} else {
    $pageTitle = (string) $project['title'] . ' | TalentSpread';
    $pageDescription = public_excerpt($project['description'] ?? '', 155);
}

require __DIR__ . '/includes/public_header.php';
?>

<div class="container-fluid px-3 px-md-4 px-xl-5 py-4 py-lg-5 public-page">

    <a href="projects.php" class="public-link small fw-medium d-inline-flex align-items-center gap-1 mb-3">
        <i data-lucide="arrow-left" width="16" height="16" aria-hidden="true"></i>
        Back to Explore Projects
    </a>

    <?php if ($notFound): ?>
        <?php public_render_empty_state(
            'file-question',
            'Project not found',
            'This project may have been closed or removed, or the link is invalid.',
            '<a href="projects.php" class="btn btn-violet fw-semibold">Explore Projects</a>'
        ); ?>
    <?php elseif ($loadError || !$project): ?>
        <?php public_render_empty_state(
            'triangle-alert',
            'Project is unavailable right now',
            'We could not load this project. Please try again shortly.',
            '<a href="projects.php" class="btn btn-surface fw-semibold">Back to Explore Projects</a>'
        ); ?>
    <?php else: ?>
        <?php
        $company = trim((string) ($project['company_name'] ?? ''));
        $category = trim((string) ($project['category'] ?? ''));
        $location = public_location($project['location_city'] ?? '', $project['location_country'] ?? '');
        $positions = (int) ($project['positions_available'] ?? 0);
        $budget = public_budget($project['budget_min'] ?? null, $project['budget_max'] ?? null, $project['currency'] ?? null);
        $published = public_format_date($project['published_at'] ?? '');
        $closes = public_format_date($project['closes_at'] ?? '');
        ?>
        <article class="card light-card bg-surface-container border rounded-3 overflow-hidden">
            <div class="card-body p-4 p-lg-5 d-flex flex-column gap-4">

                <header class="d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <?php if ($category !== ''): ?>
                            <span class="badge rounded-pill bg-surface-container-high text-on-surface fw-medium"><?= e($category) ?></span>
                        <?php endif; ?>
                        <span class="badge rounded-pill bg-success-container text-on-success-container fw-medium">Open</span>
                    </div>

                    <div>
                        <h1 class="display-6 fw-bold text-on-surface mb-2"><?= e($project['title']) ?></h1>
                        <div class="d-flex flex-wrap align-items-center gap-3 small text-on-surface-variant">
                            <?php if ($company !== ''): ?>
                                <span class="d-inline-flex align-items-center gap-1 text-secondary fw-medium">
                                    <i data-lucide="building-2" width="15" height="15" aria-hidden="true"></i>
                                    <?= e($company) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($location !== ''): ?>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <i data-lucide="map-pin" width="15" height="15" aria-hidden="true"></i>
                                    <?= e($location) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </header>

                <hr class="public-divider my-0">

                <section aria-labelledby="projectAboutHeading">
                    <h2 id="projectAboutHeading" class="fs-5 fw-semibold text-on-surface mb-2">About this project</h2>
                    <div class="text-on-surface-variant public-preline"><?= nl2br(e($project['description'])) ?></div>
                </section>

                <section aria-labelledby="projectDetailsHeading">
                    <h2 id="projectDetailsHeading" class="fs-5 fw-semibold text-on-surface mb-3">Project details</h2>
                    <div class="row g-3">
                        <?php public_render_detail_tile('Production house', $company); ?>
                        <?php public_render_detail_tile('Category', $category); ?>
                        <?php public_render_detail_tile('Employment type', public_label((string) ($project['employment_type'] ?? ''))); ?>
                        <?php public_render_detail_tile('Work mode', public_label((string) ($project['work_mode'] ?? ''))); ?>
                        <?php public_render_detail_tile('Location', $location); ?>
                        <?php public_render_detail_tile('Positions available', $positions > 0 ? (string) $positions : ''); ?>
                        <?php public_render_detail_tile('Budget', $budget); ?>
                        <?php public_render_detail_tile('Published', $published); ?>
                        <?php if ($closes !== ''): ?>
                            <?php public_render_detail_tile('Closes', $closes); ?>
                        <?php endif; ?>
                    </div>
                </section>

                <hr class="public-divider my-0">

                <section class="d-flex flex-column gap-2" data-action-scope aria-label="Project actions">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-violet fw-semibold d-inline-flex align-items-center gap-2 px-3" data-auth-required data-action="apply" data-action-label="Apply Now">
                            <i data-lucide="send" width="16" height="16" aria-hidden="true"></i>
                            Apply Now
                        </button>
                        <button type="button" class="btn btn-chip fw-semibold d-inline-flex align-items-center gap-2 px-3" data-auth-required data-action="save" data-action-label="Save">
                            <i data-lucide="bookmark" width="16" height="16" aria-hidden="true"></i>
                            Save
                        </button>
                    </div>
                    <div class="public-action-notice" data-action-notice role="status" aria-live="polite" hidden></div>
                </section>

            </div>
        </article>
    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
