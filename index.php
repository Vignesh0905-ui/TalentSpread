<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/public_bootstrap.php';
require_once __DIR__ . '/includes/public_showcase_data.php';

$pageTitle = 'TalentSpread — Discover Talent & Projects';
$pageDescription = 'Explore showcase projects and discover sample talent profiles on TalentSpread.';
$activeNav = 'home';

$isLoggedIn = public_is_logged_in();
$portalUrl = public_portal_url();

$allShowcaseProjects = public_showcase_projects();
$allShowcaseTalents = public_showcase_talents();
$openProjectCount = count($allShowcaseProjects);
$activeTalentCount = count($allShowcaseTalents);
$latestProjects = array_slice($allShowcaseProjects, 0, 3);
$latestTalents = array_slice($allShowcaseTalents, 0, 3);
$loadError = false;

require __DIR__ . '/includes/public_header.php';
?>

<div class="container-fluid px-3 px-md-4 px-xl-5 py-4 py-lg-5 public-page">

    <section class="public-hero" aria-labelledby="heroHeading">
        <p class="public-eyebrow mb-2">TalentSpread</p>
        <h1 id="heroHeading" class="display-5 fw-bold text-on-surface public-hero-title mb-3">
            Where production houses and creative talent find each other.
        </h1>
        <p class="public-hero-copy fs-5 mb-4">
            Explore open casting calls and projects from production houses, or discover publicly listed talent profiles — all in one place.
        </p>

        <div class="d-flex flex-wrap gap-2">
            <a href="projects.php" class="btn btn-violet fw-semibold d-inline-flex align-items-center justify-content-center gap-2 px-3"<?= !$isLoggedIn ? ' data-auth-required data-auth-navigate="1" data-action="explore_projects"' : '' ?>>
                <i data-lucide="clapperboard" width="17" height="17" aria-hidden="true"></i>
                Explore Projects
            </a>
            <a href="talents.php" class="btn btn-surface fw-semibold d-inline-flex align-items-center justify-content-center gap-2 px-3"<?= !$isLoggedIn ? ' data-auth-required data-auth-navigate="1" data-action="explore_talents"' : '' ?>>
                <i data-lucide="users" width="17" height="17" aria-hidden="true"></i>
                Explore Talents
            </a>

            <?php if ($isLoggedIn && $portalUrl !== null): ?>
                <a href="<?= e($portalUrl) ?>" class="btn btn-chip fw-semibold d-inline-flex align-items-center justify-content-center gap-2 px-3">
                    <i data-lucide="layout-dashboard" width="17" height="17" aria-hidden="true"></i>
                    My Portal
                </a>
                <a href="auth/logout.php" class="btn btn-chip fw-semibold px-3">Logout</a>
            <?php else: ?>
                <a href="auth/login.php" class="btn btn-chip fw-semibold d-inline-flex align-items-center justify-content-center gap-2 px-3">
                    <i data-lucide="log-in" width="17" height="17" aria-hidden="true"></i>
                    Login
                </a>
                <a href="auth/signup.php" class="btn btn-chip fw-semibold d-inline-flex align-items-center justify-content-center gap-2 px-3">
                    <i data-lucide="user-plus" width="17" height="17" aria-hidden="true"></i>
                    Sign Up
                </a>
            <?php endif; ?>
        </div>
    </section>

    <section class="public-section" aria-label="TalentSpread at a glance">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card light-card bg-surface-container border rounded-3 h-100">
                    <div class="card-body d-flex align-items-center justify-content-between gap-3 p-4">
                        <div>
                            <p class="small text-on-surface-variant mb-1">Open projects</p>
                            <p class="display-6 fw-semibold text-on-surface mb-0"><?= $openProjectCount ?></p>
                        </div>
                        <span class="public-stat-icon" aria-hidden="true">
                            <i data-lucide="clapperboard" width="22" height="22"></i>
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card light-card bg-surface-container border rounded-3 h-100">
                    <div class="card-body d-flex align-items-center justify-content-between gap-3 p-4">
                        <div>
                            <p class="small text-on-surface-variant mb-1">Active talent profiles</p>
                            <p class="display-6 fw-semibold text-on-surface mb-0"><?= $activeTalentCount ?></p>
                        </div>
                        <span class="public-stat-icon" aria-hidden="true">
                            <i data-lucide="users" width="22" height="22"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($loadError): ?>
        <section class="public-section" aria-label="Listing error">
            <div class="public-empty-state bg-surface-container border rounded-3 text-center p-4 p-md-5" role="alert">
                <h2 class="fs-4 fw-semibold text-on-surface mb-2">Listings are unavailable right now</h2>
                <p class="text-on-surface-variant mb-0">We couldn't load the latest projects and talent profiles. Please try again shortly.</p>
            </div>
        </section>
    <?php else: ?>
        <section class="public-section" aria-labelledby="latestProjectsHeading">
            <div class="public-section-head">
                <div>
                    <p class="public-eyebrow mb-1">Opportunities</p>
                    <h2 id="latestProjectsHeading" class="h3 fw-semibold text-on-surface mb-0">Latest Open Projects</h2>
                </div>
                <a href="projects.php" class="btn btn-sm btn-surface fw-semibold">View all projects</a>
            </div>

            <?php if (!$latestProjects): ?>
                <?php public_render_empty_state(
                    'clapperboard',
                    'No open projects yet',
                    'Published casting calls and projects from production houses will appear here.',
                    '<a href="projects.php" class="btn btn-surface fw-semibold">Explore Projects</a>'
                ); ?>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($latestProjects as $project): ?>
                        <div class="col-md-6 col-xl-4">
                            <?php public_render_project_card($project, 'project.php?id=' . (int) $project['id']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="public-section" aria-labelledby="latestTalentsHeading">
            <div class="public-section-head">
                <div>
                    <p class="public-eyebrow mb-1">Creators</p>
                    <h2 id="latestTalentsHeading" class="h3 fw-semibold text-on-surface mb-0">Featured Talent Profiles</h2>
                </div>
                <a href="talents.php" class="btn btn-sm btn-surface fw-semibold">View all talents</a>
            </div>

            <?php if (!$latestTalents): ?>
                <?php public_render_empty_state(
                    'users',
                    'No public talent profiles yet',
                    'Talent profiles will appear here once creators publish them.',
                    '<a href="talents.php" class="btn btn-surface fw-semibold">Explore Talents</a>'
                ); ?>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($latestTalents as $talent): ?>
                        <div class="col-md-6 col-xl-4">
                            <?php public_render_talent_card($talent, 'talent.php?id=' . (int) $talent['id']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="public-section" aria-labelledby="howItWorksHeading">
        <div class="public-section-head">
            <div>
                <p class="public-eyebrow mb-1">Getting started</p>
                <h2 id="howItWorksHeading" class="h3 fw-semibold text-on-surface mb-0">Explore first, sign in when you're ready</h2>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card light-card bg-surface-container border rounded-3 h-100">
                    <div class="card-body p-4 d-flex flex-column gap-2">
                        <span class="public-stat-icon mb-1" aria-hidden="true">
                            <i data-lucide="clapperboard" width="20" height="20"></i>
                        </span>
                        <h3 class="fs-5 fw-semibold text-on-surface mb-1">For talent</h3>
                        <p class="small text-on-surface-variant mb-3">
                            Browse open projects and review project details without signing in. Login is required when you apply to a project or save it.
                        </p>
                        <a href="projects.php" class="public-link small align-self-start">Explore Projects</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card light-card bg-surface-container border rounded-3 h-100">
                    <div class="card-body p-4 d-flex flex-column gap-2">
                        <span class="public-stat-icon mb-1" aria-hidden="true">
                            <i data-lucide="building-2" width="20" height="20"></i>
                        </span>
                        <h3 class="fs-5 fw-semibold text-on-surface mb-1">For production houses</h3>
                        <p class="small text-on-surface-variant mb-3">
                            Browse publicly listed talent profiles at any time. Login is required when you hire or contact a creator.
                        </p>
                        <a href="talents.php" class="public-link small align-self-start">Explore Talents</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
