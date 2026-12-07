<?php
/**
 * AgriAssist - One-Time Initial Super Admin Setup (Localhost Only)
 *
 * Automatically disables itself once an Admin account exists or the lock file is created.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/models/AuthModel.php';

initSecureSession();

// Restrict web setup strictly to local loopback requests
$remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$isLocalhost = in_array($remoteAddr, ['127.0.0.1', '::1'], true);
if (!$isLocalhost) {
    http_response_code(403);
    exit('403 Forbidden: Initial Super Admin setup is restricted to localhost only.');
}

$lockFile    = dirname(__DIR__) . '/config/.admin_setup_locked';
$authModel   = new AuthModel();
$adminExists = $authModel->adminExists();
$hasLockFile = is_file($lockFile);
$isLocked    = $adminExists || $hasLockFile;

$errorMessage   = '';
$successMessage = '';
$fullNameVal    = '';
$emailVal       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);

    if (($_POST['action'] ?? '') === 'unlock_stale_lock') {
        if ($adminExists) {
            http_response_code(403);
            $errorMessage = 'Initial Super Admin setup is disabled because an administrator account already exists.';
        } elseif ($hasLockFile) {
            @unlink($lockFile);
            $hasLockFile = is_file($lockFile);
            $isLocked    = $adminExists || $hasLockFile;
        }
    } elseif ($isLocked) {
        http_response_code(403);
        $errorMessage = $adminExists
            ? 'Initial Super Admin setup is disabled because an administrator account already exists.'
            : 'Setup is currently locked by config/.admin_setup_locked. Use the Unlock Setup button below to proceed.';
    } else {
        $fullNameVal     = trim((string) ($_POST['full_name'] ?? ''));
        $emailVal        = trim((string) ($_POST['email'] ?? ''));
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $result = $authModel->createInitialSuperAdmin($fullNameVal, $emailVal, $password, $confirmPassword);
        if ($result['success']) {
            $successMessage = $result['message'];
            $adminExists    = true;
            $hasLockFile    = true;
            $isLocked       = true;
            $fullNameVal    = '';
            $emailVal       = '';
        } else {
            $errorMessage = $result['message'];
        }
    }
} elseif ($adminExists) {
    http_response_code(403);
}

$pageTitle = 'Initial Super Admin Setup';
$isAuthPage = true;
require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="ft-auth-shell d-flex align-items-stretch">
    <div class="container-fluid px-0">
        <div class="row g-0 min-vh-100">
            <div class="col-lg-6 ft-auth-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div class="my-auto py-4" style="max-width: 520px;">
                    <span class="ft-kicker">AgriAssist System Initialization</span>
                    <h1 class="display-5 fw-bold mb-3">Initial Super Admin Setup.</h1>
                    <p class="ft-auth-copy mb-4">
                        Create the first platform Administrator account. This one-time setup page is restricted to localhost and locks automatically after creation.
                    </p>
                    <ul class="list-unstyled ft-auth-benefits d-grid gap-3 mb-0">
                        <li><i class="bi bi-shield-lock-fill"></i><span>Localhost-only &amp; CSRF-protected initialization</span></li>
                        <li><i class="bi bi-key-fill"></i><span>Password hashed with PHP PASSWORD_DEFAULT</span></li>
                        <li><i class="bi bi-lock-fill"></i><span>Automatically disabled after the first Admin is created</span></li>
                    </ul>
                </div>

                <div class="pt-3 border-top border-white border-opacity-25 small" style="color: var(--brand-on-dark);">
                    <i class="bi bi-shield-check me-2" style="color: var(--brand-accent);"></i>
                    AgriAssist One-Time Super Admin Provisioning
                </div>
            </div>

            <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5">
                <div class="ft-auth-surface p-4 p-md-5 w-100" style="max-width: 480px;">
                    <span class="ft-eyebrow">One-Time Setup</span>
                    <h2 class="h3 fw-bold mb-1">Create Super Admin</h2>
                    <p class="text-muted mb-4">Configure the initial administrator credentials.</p>

                    <?php if ($successMessage !== ''): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i><?= e($successMessage) ?>
                        </div>
                        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-agri w-100 py-2">
                            Proceed to Admin Login
                        </a>
                    <?php elseif ($adminExists): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="bi bi-lock-fill me-2"></i>
                            Initial Super Admin setup is disabled because an administrator account already exists.
                        </div>
                        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-agri w-100 py-2">
                            Go to Login
                        </a>
                    <?php elseif ($hasLockFile): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            Setup is currently locked by <code>config/.admin_setup_locked</code>, even though <strong>0 Admin accounts</strong> exist in the <code><?= e(DB_NAME) ?></code> database.
                        </div>
                        <form method="POST" action="<?= e(url('auth/setup_admin.php')) ?>" class="mb-2">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="unlock_stale_lock">
                            <button type="submit" class="btn btn-agri w-100 py-2">
                                Unlock Setup (Verified: 0 Admins in Database)
                            </button>
                        </form>
                        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-secondary w-100 py-2">
                            Go to Login
                        </a>
                    <?php else: ?>
                        <?php if ($errorMessage !== ''): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($errorMessage) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="<?= e(url('auth/setup_admin.php')) ?>" class="needs-validation" novalidate>
                            <?= csrfField() ?>

                            <div class="mb-3">
                                <label for="adminFullName" class="form-label">Admin Full Name</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="adminFullName" name="full_name"
                                           value="<?= e($fullNameVal) ?>" placeholder="Enter full name" required minlength="2" maxlength="120">
                                    <div class="invalid-feedback">Please enter the administrator's full name.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="adminEmail" class="form-label">Admin Email Address</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="adminEmail" name="email"
                                           value="<?= e($emailVal) ?>" placeholder="admin@example.com" required maxlength="191">
                                    <div class="invalid-feedback">Please enter a valid email address.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="adminPassword" class="form-label">Admin Password</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="adminPassword" name="password"
                                           placeholder="Minimum 8 chars (letter + number)" required minlength="8">
                                    <button class="btn btn-outline-secondary border password-toggle-btn"
                                            type="button" data-target="adminPassword" aria-label="Toggle password visibility">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <div class="invalid-feedback">Password must be at least 8 characters with a letter and a number.</div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="adminConfirmPassword" class="form-label">Confirm Password</label>
                                <div class="input-group input-icon-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="adminConfirmPassword" name="confirm_password"
                                           placeholder="Re-enter password" required minlength="8">
                                    <button class="btn btn-outline-secondary border password-toggle-btn"
                                            type="button" data-target="adminConfirmPassword" aria-label="Toggle password visibility">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <div class="invalid-feedback">Please confirm your password.</div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-agri w-100 py-2">
                                Create Super Admin Account
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
