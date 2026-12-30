<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/public_bootstrap.php';
require_once __DIR__ . '/includes/public_showcase_data.php';

$pageTitle = 'Explore Projects | TalentSpread';
$pageDescription = 'Browse showcase casting calls and sample projects on TalentSpread.';
$activeNav = 'projects';

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$hasFilters = $q !== '' || $category !== '';

$allProjects = public_showcase_projects();
$categorySet = [];
foreach ($allProjects as $item) {
    $c = trim((string) ($item['category'] ?? ''));
    if ($c !== '') {
        $categorySet[$c] = $c;
    }
}
ksort($categorySet, SORT_NATURAL | SORT_FLAG_CASE);
$categories = array_map(static fn(string $c): array => ['category' => $c], array_values($categorySet));

$projects = array_values(array_filter($allProjects, static function (array $item) use ($q, $category): bool {
    if ($category !== '' && (string) ($item['category'] ?? '') !== $category) {
        return false;
    }
    if ($q !== '') {
        $needle = mb_strtolower($q, 'UTF-8');
        $haystack = mb_strtolower(
            implode(' ', [
                (string) ($item['title'] ?? ''),
                (string) ($item['description'] ?? ''),
                (string) ($item['category'] ?? ''),
                (string) ($item['location_city'] ?? ''),
                (string) ($item['location_country'] ?? ''),
                (string) ($item['company_name'] ?? ''),
            ]),
            'UTF-8'
        );
        if (!str_contains($haystack, $needle)) {
            return false;
        }
    }
    return true;
}));
$loadError = false;

require __DIR__ . '/includes/public_header.php';
?>

<div class="container-fluid px-3 px-md-4 px-xl-5 py-4 py-lg-5 public-page">

    <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="public-eyebrow mb-2">Discover</p>
            <h1 class="display-6 fw-bold text-on-surface mb-2">Explore Projects</h1>
            <p class="text-on-surface-variant mb-0">Browse open casting calls and projects published by production houses.</p>
        </div>
    </div>

    <form method="get" action="projects.php" class="public-filter-card mb-4" role="search" aria-label="Search and filter projects">
        <div class="row g-2 g-md-3 align-items-end">
            <div class="col-lg-6">
                <label for="projectSearch" class="form-label small fw-medium mb-1">Search projects</label>
                <div class="position-relative">
                    <span class="public-input-icon" aria-hidden="true">
                        <i data-lucide="search" width="16" height="16"></i>
                    </span>
                    <input
                        type="search"
                        id="projectSearch"
                        name="q"
                        value="<?= e($q) ?>"
                        class="form-control field rounded-2 ps-5"
                        placeholder="Search by title, production house or location"
                    >
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <label for="projectCategory" class="form-label small fw-medium mb-1">Category</label>
                <select id="projectCategory" name="category" class="form-select field rounded-2">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catValue = (string) ($cat['category'] ?? ''); ?>
                        <?php if ($catValue !== ''): ?>
                            <option value="<?= e($catValue) ?>"<?= $category === $catValue ? ' selected' : '' ?>><?= e($catValue) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-sm-6 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-violet fw-semibold flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2">
                    <i data-lucide="search" width="16" height="16" aria-hidden="true"></i>
                    Search
                </button>
                <?php if ($hasFilters): ?>
                    <a href="projects.php" class="btn btn-chip fw-semibold">Reset</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if ($loadError): ?>
        <div class="public-empty-state bg-surface-container border rounded-3 text-center p-4 p-md-5" role="alert">
            <h2 class="fs-4 fw-semibold text-on-surface mb-2">Projects are unavailable right now</h2>
            <p class="text-on-surface-variant mb-0">We couldn't load projects. Please try again shortly.</p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <p class="small text-on-surface-variant mb-0" role="status">
                <?= count($projects) ?> <?= count($projects) === 1 ? 'project' : 'projects' ?> found
                <?php if ($category !== ''): ?>
                    in <span class="text-on-surface"><?= e($category) ?></span>
                <?php endif; ?>
            </p>
        </div>

        <?php if (!$projects): ?>
            <?php if ($hasFilters): ?>
                <?php public_render_empty_state(
                    'search-x',
                    'No projects match your search',
                    'Try a different keyword or clear the selected category to see all open projects.',
                    '<a href="projects.php" class="btn btn-surface fw-semibold">Clear filters</a>'
                ); ?>
            <?php else: ?>
                <?php public_render_empty_state(
                    'clapperboard',
                    'No open projects yet',
                    'Published casting calls and projects from production houses will appear here once they are open.',
                    '<a href="index.php" class="btn btn-surface fw-semibold">Back to Home</a>'
                ); ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($projects as $project): ?>
                    <div class="col-md-6 col-xl-4">
                        <?php public_render_project_card($project, 'project.php?id=' . (int) $project['id']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
