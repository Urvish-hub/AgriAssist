<?php
/**
 * AgriAssist - Admin Create / Edit User Form
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/AdminUserModel.php';
require_once dirname(__DIR__, 2) . '/models/ProfileModel.php';

$adminUser  = requireRole('admin');
$adminId    = (int) $adminUser['user_id'];
$adminModel = new AdminUserModel();
$profModel  = new ProfileModel();

$editId  = (int) ($_GET['id'] ?? 0);
$editing = $editId > 0 ? $profModel->getFullProfile($editId) : null;
if ($editId > 0 && !$editing) {
    $_SESSION['flash_error'] = 'User account not found.';
    redirect('admin/users/index.php');
}

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

    if ($editing) {
        $res = $adminModel->updateUser($adminId, $editId, $_POST, $ip);
        if ($res['success']) {
            $_SESSION['flash_success'] = $res['message'];
            redirect('admin/users/view.php?id=' . $editId);
        }
        $errorMsg = $res['message'];
        $editing  = array_merge($editing, $_POST);
    } else {
        $res = $adminModel->createUser($adminId, $_POST, $ip);
        if ($res['success']) {
            $_SESSION['flash_success'] = $res['message'];
            redirect('admin/users/view.php?id=' . (int) $res['user_id']);
        }
        $errorMsg = $res['message'];
    }
}

$form          = $editing ?? $_POST;
$isTargetAdmin = ($editing && ($editing['role'] ?? '') === 'admin');
$pageTitle     = $editing ? 'Edit User: ' . (string) $editing['full_name'] : 'Add New User';
$activeSection = match ((string) ($form['role'] ?? 'farmer')) {
    'expert' => 'experts',
    'owner'  => 'owners',
    default  => 'farmers',
};
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'User Management', 'href' => url('admin/users/index.php')],
    ['label' => $editing ? 'Edit User' : 'Add New User', 'href' => null],
];

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1"><?= e($pageTitle) ?></h1>
        <p class="text-muted small mb-0"><?= $editing ? 'Update account details, role, and status.' : 'Create a verified Farmer, Agricultural Expert, or Equipment Owner account.' ?></p>
    </div>
    <a href="<?= e(url('admin/users/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Users
    </a>
</div>

<?php if ($errorMsg !== ''): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e($errorMsg) ?></div>
<?php endif; ?>

<div class="agri-card p-4">
    <form method="POST" class="row g-3">
        <?= csrfField() ?>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="full_name" class="form-control" required minlength="2" maxlength="120"
                   value="<?= e((string) ($form['full_name'] ?? '')) ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" required maxlength="191"
                   value="<?= e((string) ($form['email'] ?? '')) ?>">
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Phone Number <span class="text-danger">*</span></label>
            <input type="text" name="phone" class="form-control" required pattern="[0-9]{10,15}" maxlength="15"
                   value="<?= e((string) ($form['phone'] ?? '')) ?>" placeholder="10-15 digits">
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Role <span class="text-danger">*</span></label>
            <?php if ($isTargetAdmin): ?>
                <input type="text" class="form-control" value="Admin (Protected)" disabled>
                <input type="hidden" name="role" value="admin">
            <?php else: ?>
                <select name="role" class="form-select" required>
                    <option value="">Select Role</option>
                    <option value="farmer" <?= ($form['role'] ?? '') === 'farmer' ? 'selected' : '' ?>>Farmer</option>
                    <option value="expert" <?= ($form['role'] ?? '') === 'expert' ? 'selected' : '' ?>>Agricultural Expert</option>
                    <option value="owner" <?= ($form['role'] ?? '') === 'owner' ? 'selected' : '' ?>>Equipment Owner</option>
                </select>
            <?php endif; ?>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Account Status</label>
            <select name="status" class="form-select" <?= $isTargetAdmin ? 'disabled' : '' ?>>
                <option value="active" <?= ($form['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($form['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="pending_approval" <?= ($form['status'] ?? '') === 'pending_approval' ? 'selected' : '' ?>>Pending Approval</option>
                <?php if ($editing): ?>
                    <option value="blocked" <?= ($form['status'] ?? '') === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                <?php endif; ?>
            </select>
            <?php if ($isTargetAdmin): ?><input type="hidden" name="status" value="<?= e((string) $form['status']) ?>"><?php endif; ?>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Approval Status</label>
            <select name="approval_status" class="form-select" <?= $isTargetAdmin ? 'disabled' : '' ?>>
                <option value="not_required" <?= ($form['approval_status'] ?? '') === 'not_required' ? 'selected' : '' ?>>Not Required (Farmer)</option>
                <option value="approved" <?= ($form['approval_status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="pending" <?= ($form['approval_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="rejected" <?= ($form['approval_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
            <?php if ($isTargetAdmin): ?><input type="hidden" name="approval_status" value="<?= e((string) $form['approval_status']) ?>"><?php endif; ?>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">District</label>
            <input type="text" name="district" class="form-control" maxlength="100"
                   value="<?= e((string) ($form['district'] ?? '')) ?>" placeholder="e.g. Anand">
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">State</label>
            <input type="text" name="state" class="form-control" maxlength="100"
                   value="<?= e((string) ($form['state'] ?? '')) ?>" placeholder="e.g. Gujarat">
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Address</label>
            <input type="text" name="address" class="form-control" maxlength="255"
                   value="<?= e((string) ($form['address'] ?? '')) ?>" placeholder="Street / Village / Taluka">
        </div>

        <?php if (!$editing): ?>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="8" placeholder="Min 8 chars (letter + number)">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" name="confirm_password" class="form-control" required minlength="8">
            </div>
        <?php endif; ?>

        <div class="col-12 pt-2">
            <button type="submit" class="btn btn-agri px-4">
                <i class="bi bi-check2-circle me-1"></i><?= $editing ? 'Save Changes' : 'Create User Account' ?>
            </button>
        </div>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
