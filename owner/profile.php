<?php
/**
 * AgriAssist - Equipment Owner Profile Management (Phase 5)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/ProfileModel.php';

$authUser = requireRole('owner');
$userId   = (int) $authUser['user_id'];
$model    = new ProfileModel();

$flashSuccess = null;
$flashError   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['form_action'] ?? 'save_profile');

    if ($action === 'upload_photo') {
        $res = $model->uploadProfilePhoto($userId, $_FILES['profile_photo'] ?? []);
    } elseif ($action === 'remove_photo') {
        $res = $model->removeProfilePhoto($userId);
    } else {
        $res = $model->updateOwnerProfile($userId, $_POST);
    }

    if ($res['success']) {
        $flashSuccess = $res['message'];
    } else {
        $flashError = $res['message'];
    }
}

$profile    = $model->getFullProfile($userId) ?? [];
$completion = $model->calculateCompletion($profile);

$activeSection = 'profile';
$pageTitle     = 'My Profile';
$breadcrumbs   = [
    ['label' => 'Owner', 'href' => url('owner/dashboard.php')],
    ['label' => 'My Profile', 'href' => null],
];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
    <div class="alert agri-alert agri-alert-success mb-4"><?= e($flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e($flashError) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <?php require dirname(__DIR__) . '/includes/profile_photo_card.php'; ?>

        <div class="agri-card p-3">
            <div class="small fw-bold text-muted mb-1">Admin Approval Status</div>
            <span class="agri-badge agri-badge-success text-capitalize"><?= e((string) ($profile['approval_status'] ?? 'pending')) ?></span>
            <div class="small text-muted mt-2">Approval status is managed by platform administrators.</div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="agri-card p-4">
            <h2 class="h5 fw-bold mb-1">Equipment Owner Profile</h2>
            <p class="small text-muted mb-4">Manage your business details, location, and machinery ownership summary.</p>

            <form method="POST" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="save_profile">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="full_name" class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?= e((string) ($profile['full_name'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address (Read-only)</label>
                        <input type="email" class="form-control" id="email"
                               value="<?= e((string) ($profile['email'] ?? '')) ?>" readonly disabled>
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" id="phone" name="phone"
                               value="<?= e((string) ($profile['phone'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="business_name" class="form-label">Business / Farm Name *</label>
                        <input type="text" class="form-control" id="business_name" name="business_name"
                               value="<?= e((string) ($profile['business_name'] ?? '')) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Address *</label>
                        <input type="text" class="form-control" id="address" name="address"
                               value="<?= e((string) ($profile['address'] ?? '')) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="village" class="form-label">Village *</label>
                        <input type="text" class="form-control" id="village" name="village"
                               value="<?= e((string) ($profile['village'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="district" class="form-label">District *</label>
                        <input type="text" class="form-control" id="district" name="district"
                               value="<?= e((string) ($profile['district'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="state" class="form-label">State *</label>
                        <input type="text" class="form-control" id="state" name="state"
                               value="<?= e((string) ($profile['state'] ?? '')) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="business_description" class="form-label">Business Description *</label>
                        <textarea class="form-control" id="business_description" name="business_description" rows="3" required><?= e((string) ($profile['business_description'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label for="equipment_ownership_details" class="form-label">Equipment Ownership Details *</label>
                        <textarea class="form-control" id="equipment_ownership_details" name="equipment_ownership_details" rows="3"
                                  placeholder="Summarize owned tractors, harvesters, implements, and service radius" required><?= e((string) ($profile['equipment_ownership_details'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-agri px-4">Save Owner Profile</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
