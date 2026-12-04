<?php
/**
 * AgriAssist - Login Page (Phase 4 Functional Authentication)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

if (isLoggedIn()) {
    $u = currentUser();
    redirect(roleDashboardPath((string) $u['role']));
}

$pageTitle = 'Login';
$isAuthPage = true;
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="ft-auth-shell d-flex align-items-stretch">
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-6 ft-auth-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div class="my-auto py-4" style="max-width: 520px;">
                    <span class="ft-kicker">AgriAssist Portal</span>
                    <h1 class="display-5 fw-bold mb-3">Welcome back to the field.</h1>
                    <p class="ft-auth-copy mb-4">
                        Access your dedicated workspace for expert crop diagnostics, equipment scheduling, and community collaboration.
                    </p>
                    <ul class="list-unstyled ft-auth-benefits d-grid gap-3 mb-0">
                        <li><i class="bi bi-check-circle-fill"></i><span>Track crop problem cases and expert responses</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Manage equipment bookings and availability</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Review manual payments and community updates</span></li>
                    </ul>
                </div>

                <div class="pt-3 border-top border-white border-opacity-25 small" style="color: var(--brand-on-dark);">
                    <i class="bi bi-shield-check me-2" style="color: var(--brand-accent);"></i>
                    Role-based access for Farmers, Experts, Owners &amp; Administrators
                </div>
            </div>

            <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="ft-auth-surface p-4 p-md-5 w-100" style="max-width: 460px;">
                    <span class="ft-eyebrow">Sign In</span>
                    <h2 class="h3 fw-bold mb-1">Account Login</h2>
                    <p class="text-muted mb-4">Enter your registered email and password.</p>

                    <form class="ajax-auth-form" action="<?= e(url('ajax/auth/login_process.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="auth-feedback d-none" role="alert"></div>

                        <div class="mb-3">
                            <label for="loginEmail" class="form-label">Email Address</label>
                            <div class="input-group input-icon-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="loginEmail" name="email"
                                       placeholder="name@example.com" required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="loginPassword" class="form-label">Password</label>
                            <div class="input-group input-icon-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="loginPassword" name="password"
                                       placeholder="Enter your password" required>
                                <button class="btn btn-outline-secondary border password-toggle-btn"
                                        type="button" data-target="loginPassword" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <div class="invalid-feedback">Please enter your password.</div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <a href="<?= e(url('auth/verify_otp.php')) ?>" class="small fw-semibold text-decoration-none">Verify pending email</a>
                            <a href="<?= e(url('auth/forgot_password.php')) ?>" class="fw-semibold text-decoration-none">Forgot password?</a>
                        </div>

                        <button type="submit" class="btn btn-agri w-100 py-2 mb-3">
                            Login to Workspace
                        </button>

                        <p class="text-center text-muted mb-0">
                            New to AgriAssist?
                            <a href="<?= e(url('auth/register.php')) ?>" class="fw-bold text-decoration-none">Create an account</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
