<div id="loginRequiredModal" class="public-modal" hidden aria-hidden="true">
    <div class="public-modal-backdrop" data-modal-close></div>
    <div class="public-modal-dialog bg-surface-container border rounded-4 shadow-lg" role="dialog" aria-modal="true" aria-labelledby="loginRequiredTitle" aria-describedby="loginRequiredDesc" tabindex="-1">
        <button type="button" class="btn btn-sm btn-surface rounded-circle public-modal-close" data-modal-close aria-label="Close login required dialog">
            <i data-lucide="x" width="18" height="18" aria-hidden="true"></i>
        </button>

        <div class="public-modal-icon d-inline-flex align-items-center justify-content-center rounded-3 mb-3" aria-hidden="true">
            <i data-lucide="lock-keyhole" width="24" height="24"></i>
        </div>

        <h2 id="loginRequiredTitle" class="fs-4 fw-semibold text-on-surface mb-2">Login Required</h2>
        <p id="loginRequiredDesc" class="text-on-surface-variant mb-4">Please login or create an account to continue.</p>

        <div class="d-grid gap-2">
            <a href="auth/login.php" class="btn btn-violet fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
                <i data-lucide="log-in" width="16" height="16" aria-hidden="true"></i>
                Login
            </a>
            <a href="auth/signup.php" class="btn btn-surface fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
                <i data-lucide="user-plus" width="16" height="16" aria-hidden="true"></i>
                Sign Up
            </a>
            <button type="button" class="btn btn-chip fw-semibold" data-modal-close>Continue Exploring</button>
        </div>
    </div>
</div>
