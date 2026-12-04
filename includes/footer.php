<?php
/**
 * AgriAssist - FieldTech Editorial Footer (Deep Ink Green)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}
?>
<footer class="ft-footer pt-5 pb-4 mt-auto">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-white border-opacity-25">
            <div class="col-lg-4 col-md-6">
                <a class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3" href="<?= e(url()) ?>">
                    <span class="ft-brand-mark" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                            <path d="M12 20V10"/><path d="M12 12c0-4 3-7 7-7 0 4-3 7-7 7Z"/><path d="M12 15c0-3.5-2.5-6-6-6 0 3.5 2.5 6 6 6Z"/>
                        </svg>
                    </span>
                    <span class="ft-wordmark">AgriAssist<span class="ft-wordmark-dot">.</span></span>
                </a>
                <p class="ft-footer-text mb-3">
                    Expert agricultural knowledge, shared farm machinery, and structured field support — unified in one modern platform.
                </p>
                <div class="d-grid gap-1 ft-footer-text">
                    <span><i class="bi bi-envelope me-2"></i>support@agriassist.local</span>
                    <span><i class="bi bi-telephone me-2"></i>+91 1800-000-000 (Support Placeholder)</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h2 class="mb-3 ft-footer-heading">Quick Links</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a class="ft-footer-link" href="<?= e(url()) ?>">Home</a></li>
                    <li><a class="ft-footer-link" href="<?= e(url('index.php#platform')) ?>">Platform</a></li>
                    <li><a class="ft-footer-link" href="<?= e(url('index.php#equipment')) ?>">Equipment</a></li>
                    <li><a class="ft-footer-link" href="<?= e(url('index.php#knowledge')) ?>">Knowledge</a></li>
                    <li><a class="ft-footer-link" href="<?= e(url('index.php#about')) ?>">About</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6 col-6">
                <h2 class="mb-3 ft-footer-heading">Role Portals</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a class="ft-footer-link" href="<?= e(url('farmer/dashboard.php')) ?>">Farmer Portal</a></li>
                    <li><a class="ft-footer-link" href="<?= e(url('expert/dashboard.php')) ?>">Agricultural Expert Portal</a></li>
                    <li><a class="ft-footer-link" href="<?= e(url('owner/dashboard.php')) ?>">Equipment Owner Portal</a></li>
                    <li><a class="ft-footer-link" href="<?= e(url('admin/dashboard.php')) ?>">Administrator Portal</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h2 class="mb-3 ft-footer-heading">Start With AgriAssist</h2>
                <p class="ft-footer-text mb-3">
                    Create your account to report crop cases, consult agronomists, or rent machinery.
                </p>
                <div class="d-flex gap-2">
                    <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-agri-lime btn-sm px-3">Get Started</a>
                    <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-light btn-sm px-3 fw-semibold">Login</a>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 gap-2 ft-footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
            <span>FieldTech Editorial Design System</span>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

<!-- AgriAssist Scripts -->
<script src="<?= e(asset('js/main.js')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/js/main.js') ?: '1' ?>"></script>
<script src="<?= e(asset('js/ajax.js')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/js/ajax.js') ?: '1' ?>"></script>
<?php if (!empty($isAuthPage)): ?>
    <script src="<?= e(asset('js/auth.js')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/js/auth.js') ?: '1' ?>"></script>
<?php endif; ?>
</body>
</html>
