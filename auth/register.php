<?php
/**
 * AgriAssist - Registration Page (Phase 4 Functional Registration)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

if (isLoggedIn()) {
    $u = currentUser();
    redirect(roleDashboardPath((string) $u['role']));
}

$pageTitle = 'Register';
$isAuthPage = true;
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="ft-auth-shell d-flex align-items-stretch">
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-5 ft-auth-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div class="my-auto py-4" style="max-width: 480px;">
                    <span class="ft-kicker">Create Account</span>
                    <h1 class="display-6 fw-bold mb-3">Join the next generation of connected farming.</h1>
                    <p class="ft-auth-copy mb-4">
                        Register as a Farmer, Agricultural Expert, or Equipment Owner to collaborate on crop health and shared machinery.
                    </p>
                    <ul class="list-unstyled ft-auth-benefits d-grid gap-3 mb-0">
                        <li><i class="bi bi-check-circle-fill"></i><span>Submit crop cases &amp; attach field photos</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Rent or list agricultural equipment</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Learn from verified agricultural guides</span></li>
                    </ul>
                </div>

                <div class="pt-3 border-top border-white border-opacity-25 small" style="color: var(--brand-on-dark);">
                    Already have an account?
                    <a href="<?= e(url('auth/login.php')) ?>" class="fw-bold text-decoration-underline ms-1" style="color: var(--brand-accent);">Login here</a>
                </div>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="ft-auth-surface p-4 p-md-5 w-100" style="max-width: 620px;">
                    <span class="ft-eyebrow">Registration</span>
                    <h2 class="h3 fw-bold mb-1">Create Your Account</h2>
                    <p class="text-muted mb-4">Select your role and complete your registration details.</p>

                    <form class="ajax-auth-form" action="<?= e(url('ajax/auth/register_process.php')) ?>" method="POST" novalidate>
                        <?= csrfField() ?>

                        <div class="auth-feedback d-none" role="alert"></div>

                        <div class="mb-3">
                            <label for="regRole" class="form-label">Account Role</label>
                            <div class="input-group input-icon-group">
                                <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                <select class="form-select" id="regRole" name="role" required>
                                    <option value="" selected disabled>Select your role...</option>
                                    <option value="farmer">Farmer</option>
                                    <option value="expert">Agricultural Expert (Requires Admin Approval)</option>
                                    <option value="owner">Equipment Owner (Requires Admin Approval)</option>
                                </select>
                                <div class="invalid-feedback">Please select an account role.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="regName" class="form-label">Full Name</label>
                            <div class="input-group input-icon-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="regName" name="full_name"
                                       placeholder="Enter your full name" minlength="2" maxlength="120" required>
                                <div class="invalid-feedback">Please enter your full name.</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="regEmail" class="form-label">Email Address</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="regEmail" name="email"
                                           placeholder="name@example.com" required>
                                    <div class="invalid-feedback">Valid email is required.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="regPhone" class="form-label">Phone Number</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" class="form-control" id="regPhone" name="phone"
                                           placeholder="10-digit mobile number" pattern="[0-9]{10,15}" required>
                                    <div class="invalid-feedback">Enter a valid 10–15 digit phone number.</div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="regPassword" class="form-label">Password</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="regPassword" name="password"
                                           placeholder="Min 8 chars (letter + number)" minlength="8" required>
                                    <button class="btn btn-outline-secondary border password-toggle-btn"
                                            type="button" data-target="regPassword" aria-label="Toggle password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <div class="invalid-feedback">Minimum 8 characters with letters and numbers.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="regConfirmPassword" class="form-label">Confirm Password</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="regConfirmPassword" name="confirm_password"
                                           placeholder="Repeat your password" minlength="8" required>
                                    <button class="btn btn-outline-secondary border password-toggle-btn"
                                            type="button" data-target="regConfirmPassword" aria-label="Toggle confirm password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <div class="invalid-feedback">Passwords must match.</div>
                                </div>
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="regTerms" name="terms" value="1" required>
                            <label class="form-check-label" for="regTerms">
                                I accept the AgriAssist Terms of Service and Privacy Policy.
                            </label>
                            <div class="invalid-feedback">You must accept the terms before registering.</div>
                        </div>

                        <button type="submit" class="btn btn-agri-accent w-100 py-2 mb-3">
                            Create Account
                        </button>

                        <p class="text-center text-muted mb-0">
                            Already registered?
                            <a href="<?= e(url('auth/login.php')) ?>" class="fw-bold text-decoration-none">Login here</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
