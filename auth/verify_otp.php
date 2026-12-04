<?php
/**
 * AgriAssist - Email OTP Verification Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

initSecureSession();

if (isLoggedIn()) {
    $u = currentUser();
    redirect(roleDashboardPath((string) $u['role']));
}

$pendingEmail = (string) ($_SESSION['pending_otp_email'] ?? '');
$pageTitle = 'Verify Email OTP';
$isAuthPage = true;
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="ft-auth-shell d-flex align-items-stretch">
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-5 ft-auth-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div class="my-auto py-4" style="max-width: 480px;">
                    <span class="ft-kicker">Email Verification</span>
                    <h1 class="display-6 fw-bold mb-3">Verify your email address.</h1>
                    <p class="ft-auth-copy mb-4">
                        Enter the 6-digit one-time verification code sent to your registered email. Codes expire after 5 minutes.
                    </p>
                    <ul class="list-unstyled ft-auth-benefits d-grid gap-3 mb-0">
                        <li><i class="bi bi-check-circle-fill"></i><span>6-digit single-use security code</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>5-minute expiry protection</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Up to 5 verification attempts per code</span></li>
                    </ul>
                </div>
                <div class="pt-3 border-top border-white border-opacity-25 small" style="color: var(--brand-on-dark);">
                    Need a different email?
                    <a href="<?= e(url('auth/register.php')) ?>" class="fw-bold text-decoration-underline ms-1" style="color: var(--brand-accent);">Register again</a>
                </div>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="ft-auth-surface p-4 p-md-5 w-100" style="max-width: 480px;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="ft-brand-mark" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                <path d="M12 20V10"/><path d="M12 12c0-4 3-7 7-7 0 4-3 7-7 7Z"/><path d="M12 15c0-3.5-2.5-6-6-6 0 3.5 2.5 6 6 6Z"/>
                            </svg>
                        </span>
                        <span class="fw-bold fs-5" style="color: var(--brand-primary);">AgriAssist<span style="color: var(--brand-orange);">.</span></span>
                    </div>
                    <span class="ft-eyebrow">Email Verification</span>
                    <h2 class="h3 fw-bold mb-1">Verify Your Email</h2>
                    <p class="text-muted mb-4">
                        <?php if ($pendingEmail !== ''): ?>
                            Verifying for <strong><?= e($pendingEmail) ?></strong>
                        <?php else: ?>
                            Enter your registered email and 6-digit verification code.
                        <?php endif; ?>
                    </p>

                    <form class="ajax-auth-form" action="<?= e(url('ajax/auth/verify_otp_process.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="auth-feedback d-none" role="alert"></div>

                        <?php if ($pendingEmail === ''): ?>
                            <div class="mb-3">
                                <label for="otpEmail" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="otpEmail" name="email" placeholder="name@example.com" required>
                                <div class="invalid-feedback">Please enter your registered email.</div>
                            </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <label for="otpCode" class="form-label">6-Digit OTP Code</label>
                            <input type="text" class="form-control text-center fw-bold fs-4"
                                   id="otpCode" name="otp" inputmode="numeric" maxlength="6"
                                   pattern="[0-9]{6}" placeholder="000000" style="letter-spacing: 0.45rem;" required>
                            <div class="invalid-feedback">Please enter the 6-digit numeric code.</div>
                        </div>

                        <button type="submit" class="btn btn-agri w-100 py-2 mb-3">
                            Verify Account
                        </button>

                        <?php if ($pendingEmail !== ''): ?>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <button type="button" id="resendOtpBtn"
                                        class="btn btn-link p-0 fw-semibold text-decoration-none"
                                        data-endpoint="<?= e(url('ajax/auth/resend_otp_process.php')) ?>"
                                        data-purpose="registration"
                                        data-csrf="<?= e(csrfToken()) ?>"
                                        data-cooldown="60">
                                    Resend OTP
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
