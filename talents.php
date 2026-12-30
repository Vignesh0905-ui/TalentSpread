<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/public_bootstrap.php';
require_once __DIR__ . '/includes/public_showcase_data.php';

$pageTitle = 'Explore Talents | TalentSpread';
$pageDescription = 'Browse sample talent profiles by skill, category and location on TalentSpread.';
$activeNav = 'talents';

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$skill = isset($_GET['skill']) && is_string($_GET['skill']) ? trim($_GET['skill']) : '';
$hasFilters = $q !== '' || $category !== '' || $skill !== '';

$allTalents = public_showcase_talents();
$categorySet = [];
$skillMap = [];
foreach ($allTalents as $row) {
    $c = trim((string) ($row['category'] ?? ''));
    if ($c !== '') {
        $categorySet[$c] = $c;
    }
    foreach (public_decode_skills($row['skills'] ?? null) as $skillName) {
        $skillMap[mb_strtolower($skillName)] = $skillName;
    }
}
ksort($categorySet, SORT_NATURAL | SORT_FLAG_CASE);
natcasesort($skillMap);
$categories = array_map(static fn(string $c): array => ['category' => $c], array_values($categorySet));
$skillOptions = array_values($skillMap);

$talents = array_values(array_filter($allTalents, static function (array $talent) use ($q, $category, $skill): bool {
    if ($category !== '' && (string) ($talent['category'] ?? '') !== $category) {
        return false;
    }
    $skills = public_decode_skills($talent['skills'] ?? null);
    if ($skill !== '') {
        $needle = mb_strtolower($skill);
        $hasSkill = false;
        foreach ($skills as $s) {
            if (mb_strtolower($s) === $needle) {
                $hasSkill = true;
                break;
            }
        }
        if (!$hasSkill) {
            return false;
        }
    }
    if ($q !== '') {
        $needle = mb_strtolower($q, 'UTF-8');
        $haystack = mb_strtolower(
            implode(' ', [
                (string) ($talent['first_name'] ?? ''),
                (string) ($talent['last_name'] ?? ''),
                (string) ($talent['headline'] ?? ''),
                (string) ($talent['bio'] ?? ''),
                (string) ($talent['category'] ?? ''),
                (string) ($talent['location_city'] ?? ''),
                (string) ($talent['location_country'] ?? ''),
                implode(' ', $skills),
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
            <h1 class="display-6 fw-bold text-on-surface mb-2">Explore Talents</h1>
            <p class="text-on-surface-variant mb-0">Browse publicly listed talent profiles by skill, category and location.</p>
        </div>
    </div>

    <form method="get" action="talents.php" class="public-filter-card mb-4" role="search" aria-label="Search and filter talents">
        <div class="row g-2 g-md-3 align-items-end">
            <div class="col-lg-5">
                <label for="talentSearch" class="form-label small fw-medium mb-1">Search talents</label>
                <div class="position-relative">
                    <span class="public-input-icon" aria-hidden="true">
                        <i data-lucide="search" width="16" height="16"></i>
                    </span>
                    <input
                        type="search"
                        id="talentSearch"
                        name="q"
                        value="<?= e($q) ?>"
                        class="form-control field rounded-2 ps-5"
                        placeholder="Search by name, headline, skill or location"
                    >
                </div>
            </div>

            <div class="col-sm-6 col-lg-2">
                <label for="talentCategory" class="form-label small fw-medium mb-1">Category</label>
                <select id="talentCategory" name="category" class="form-select field rounded-2">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catValue = (string) ($cat['category'] ?? ''); ?>
                        <?php if ($catValue !== ''): ?>
                            <option value="<?= e($catValue) ?>"<?= $category === $catValue ? ' selected' : '' ?>><?= e($catValue) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-sm-6 col-lg-2">
                <label for="talentSkill" class="form-label small fw-medium mb-1">Skill</label>
                <select id="talentSkill" name="skill" class="form-select field rounded-2">
                    <option value="">All skills</option>
                    <?php foreach ($skillOptions as $skillName): ?>
                        <option value="<?= e($skillName) ?>"<?= mb_strtolower($skill) === mb_strtolower($skillName) ? ' selected' : '' ?>><?= e($skillName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-violet fw-semibold flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2">
                    <i data-lucide="search" width="16" height="16" aria-hidden="true"></i>
                    Search
                </button>
                <?php if ($hasFilters): ?>
                    <a href="talents.php" class="btn btn-chip fw-semibold">Reset</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if ($loadError): ?>
        <div class="public-empty-state bg-surface-container border rounded-3 text-center p-4 p-md-5" role="alert">
            <h2 class="fs-4 fw-semibold text-on-surface mb-2">Talents are unavailable right now</h2>
            <p class="text-on-surface-variant mb-0">We couldn't load talent profiles. Please try again shortly.</p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <p class="small text-on-surface-variant mb-0" role="status">
                <?= count($talents) ?> <?= count($talents) === 1 ? 'talent profile' : 'talent profiles' ?> found
                <?php if ($category !== ''): ?>
                    in <span class="text-on-surface"><?= e($category) ?></span>
                <?php endif; ?>
                <?php if ($skill !== ''): ?>
                    with <span class="text-on-surface"><?= e($skill) ?></span>
                <?php endif; ?>
            </p>
        </div>

        <?php if (!$talents): ?>
            <?php if ($hasFilters): ?>
                <?php public_render_empty_state(
                    'search-x',
                    'No talents match your search',
                    'Try a different keyword, category or skill, or clear the filters to see all public talent profiles.',
                    '<a href="talents.php" class="btn btn-surface fw-semibold">Clear filters</a>'
                ); ?>
            <?php else: ?>
                <?php public_render_empty_state(
                    'users',
                    'No public talent profiles yet',
                    'Publicly listed talent profiles will appear here once creators publish them.',
                    '<a href="index.php" class="btn btn-surface fw-semibold">Back to Home</a>'
                ); ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($talents as $talent): ?>
                    <div class="col-md-6 col-xl-4">
                        <?php public_render_talent_card($talent, 'talent.php?id=' . (int) $talent['id']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
