<?php
/**
 * AgriAssist - Forgot Password Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

if (isLoggedIn()) {
    $u = currentUser();
    redirect(roleDashboardPath((string) $u['role']));
}

$pageTitle = 'Forgot Password';
$isAuthPage = true;
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="ft-auth-shell d-flex align-items-stretch">
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-5 ft-auth-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div class="my-auto py-4" style="max-width: 480px;">
                    <span class="ft-kicker">Account Recovery</span>
                    <h1 class="display-6 fw-bold mb-3">Reset your password securely.</h1>
                    <p class="ft-auth-copy mb-0">
                        Enter your verified email address. If an eligible account exists, we will send a 6-digit password reset code.
                    </p>
                </div>
                <div class="pt-3 border-top border-white border-opacity-25 small" style="color: var(--brand-on-dark);">
                    Remembered your password?
                    <a href="<?= e(url('auth/login.php')) ?>" class="fw-bold text-decoration-underline ms-1" style="color: var(--brand-accent);">Back to Login</a>
                </div>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="ft-auth-surface p-4 p-md-5 w-100" style="max-width: 460px;">
                    <span class="ft-eyebrow">Step 1 of 3</span>
                    <h2 class="h3 fw-bold mb-1">Forgot Password</h2>
                    <p class="text-muted mb-4">We will send a 6-digit OTP to your registered email.</p>

                    <form class="ajax-auth-form" action="<?= e(url('ajax/auth/forgot_password_process.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="auth-feedback d-none" role="alert"></div>

                        <div class="mb-4">
                            <label for="forgotEmail" class="form-label">Registered Email Address</label>
                            <div class="input-group input-icon-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="forgotEmail" name="email"
                                       placeholder="name@example.com" required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-agri w-100 py-2 mb-3">
                            Send Reset Code
                        </button>

                        <p class="text-center text-muted mb-0">
                            <a href="<?= e(url('auth/login.php')) ?>" class="fw-bold text-decoration-none">&larr; Back to Login</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
