<?php
/**
 * AgriAssist - FieldTech Editorial Navigation Bar
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}
?>
<header class="site-header sticky-top">
    <nav class="navbar navbar-expand-lg navbar-light ft-navbar" aria-label="Primary Navigation">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 py-0" href="<?= e(url()) ?>">
                <span class="ft-brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path d="M12 20V10"/><path d="M12 12c0-4 3-7 7-7 0 4-3 7-7 7Z"/><path d="M12 15c0-3.5-2.5-6-6-6 0 3.5 2.5 6 6 6Z"/>
                    </svg>
                </span>
                <span class="ft-wordmark">AgriAssist<span class="ft-wordmark-dot">.</span></span>
            </a>

            <button class="navbar-toggler shadow-none" type="button" data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar" aria-controls="mainNavbar"
                    aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav mx-auto mb-3 mb-lg-0 gap-lg-2 align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link <?= isCurrentPage('') || isCurrentPage('index.php') ? 'active' : '' ?>"
                           href="<?= e(url()) ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('index.php#platform')) ?>">Platform</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('index.php#equipment')) ?>">Equipment</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('index.php#knowledge')) ?>">Knowledge</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(url('index.php#about')) ?>">About</a>
                    </li>
                </ul>

                <div class="d-flex flex-column flex-lg-row gap-2 align-items-stretch align-items-lg-center">
                    <a href="<?= e(url('auth/login.php')) ?>" class="ft-login-link px-3 py-2 text-center">Login</a>
                    <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-agri-lime px-4 py-2">Get Started</a>
                </div>
            </div>
        </div>
    </nav>
</header>
