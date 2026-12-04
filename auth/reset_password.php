<?php
/**
 * AgriAssist - Reset Password Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

initSecureSession();

if (empty($_SESSION['password_reset_auth']['user_id']) || empty($_SESSION['password_reset_auth']['token'])) {
    redirect('auth/forgot_password.php');
}

$pageTitle = 'Set New Password';
$isAuthPage = true;
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="ft-auth-shell d-flex align-items-stretch">
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-5 ft-auth-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div class="my-auto py-4" style="max-width: 480px;">
                    <span class="ft-kicker">Account Recovery</span>
                    <h1 class="display-6 fw-bold mb-3">Create a new password.</h1>
                    <p class="ft-auth-copy mb-0">
                        Choose a strong password with at least 8 characters including letters and numbers. After updating, you will be redirected to log in.
                    </p>
                </div>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="ft-auth-surface p-4 p-md-5 w-100" style="max-width: 460px;">
                    <span class="ft-eyebrow">Step 3 of 3</span>
                    <h2 class="h3 fw-bold mb-1">Reset Password</h2>
                    <p class="text-muted mb-4">Enter and confirm your new password.</p>

                    <form class="ajax-auth-form" action="<?= e(url('ajax/auth/reset_password_process.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="auth-feedback d-none" role="alert"></div>

                        <div class="mb-3">
                            <label for="newPassword" class="form-label">New Password</label>
                            <div class="input-group input-icon-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="newPassword" name="password"
                                       placeholder="Min 8 chars (letter + number)" minlength="8" required>
                                <button class="btn btn-outline-secondary border password-toggle-btn"
                                        type="button" data-target="newPassword" aria-label="Toggle password">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <div class="invalid-feedback">Minimum 8 characters with letters and numbers.</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="confirmNewPassword" class="form-label">Confirm New Password</label>
                            <div class="input-group input-icon-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" class="form-control" id="confirmNewPassword" name="confirm_password"
                                       placeholder="Repeat new password" minlength="8" required>
                                <button class="btn btn-outline-secondary border password-toggle-btn"
                                        type="button" data-target="confirmNewPassword" aria-label="Toggle confirm password">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <div class="invalid-feedback">Passwords must match.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-agri w-100 py-2">
                            Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
