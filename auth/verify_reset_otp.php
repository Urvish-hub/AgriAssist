<?php
/**
 * AgriAssist - Verify Password Reset OTP Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

initSecureSession();

$resetEmail = (string) ($_SESSION['reset_otp_email'] ?? '');
$pageTitle = 'Verify Reset Code';
$isAuthPage = true;
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="ft-auth-shell d-flex align-items-stretch">
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-5 ft-auth-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div class="my-auto py-4" style="max-width: 480px;">
                    <span class="ft-kicker">Account Recovery</span>
                    <h1 class="display-6 fw-bold mb-3">Verify reset code.</h1>
                    <p class="ft-auth-copy mb-0">
                        Enter the 6-digit password reset code sent to your email. Codes are valid for 5 minutes.
                    </p>
                </div>
                <div class="pt-3 border-top border-white border-opacity-25 small" style="color: var(--brand-on-dark);">
                    <a href="<?= e(url('auth/forgot_password.php')) ?>" class="fw-bold text-decoration-underline" style="color: var(--brand-accent);">Use a different email</a>
                </div>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="ft-auth-surface p-4 p-md-5 w-100" style="max-width: 460px;">
                    <span class="ft-eyebrow">Step 2 of 3</span>
                    <h2 class="h3 fw-bold mb-1">Verify Reset OTP</h2>
                    <p class="text-muted mb-4">
                        <?= $resetEmail !== '' ? 'Enter the code sent to <strong>' . e($resetEmail) . '</strong>.' : 'Enter your email and 6-digit reset code.' ?>
                    </p>

                    <form class="ajax-auth-form" action="<?= e(url('ajax/auth/verify_reset_otp_process.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="auth-feedback d-none" role="alert"></div>

                        <?php if ($resetEmail === ''): ?>
                            <div class="mb-3">
                                <label for="resetOtpEmail" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="resetOtpEmail" name="email" placeholder="name@example.com" required>
                            </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <label for="resetOtpCode" class="form-label">6-Digit Reset OTP</label>
                            <input type="text" class="form-control text-center fw-bold fs-4"
                                   id="resetOtpCode" name="otp" inputmode="numeric" maxlength="6"
                                   pattern="[0-9]{6}" placeholder="000000" style="letter-spacing: 0.45rem;" required>
                            <div class="invalid-feedback">Please enter the 6-digit numeric code.</div>
                        </div>

                        <button type="submit" class="btn btn-agri w-100 py-2 mb-3">
                            Verify Reset Code
                        </button>

                        <?php if ($resetEmail !== ''): ?>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <button type="button" id="resendOtpBtn"
                                        class="btn btn-link p-0 fw-semibold text-decoration-none"
                                        data-endpoint="<?= e(url('ajax/auth/resend_otp_process.php')) ?>"
                                        data-purpose="password_reset"
                                        data-csrf="<?= e(csrfToken()) ?>"
                                        data-cooldown="60">
                                    Resend Code
                                </button>
                                <span id="resendCountdown" class="small text-muted fw-semibold"></span>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
