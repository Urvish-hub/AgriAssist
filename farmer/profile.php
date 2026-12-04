<?php
/**
 * AgriAssist - Farmer Profile Management (Phase 5)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/ProfileModel.php';

$authUser = requireRole('farmer');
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
        $res = $model->updateFarmerProfile($userId, $_POST);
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
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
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
    </div>

    <div class="col-lg-8">
        <div class="agri-card p-4">
            <h2 class="h5 fw-bold mb-1">Farmer Profile Details</h2>
            <p class="small text-muted mb-4">Keep your farm location, land area, and crop details up to date.</p>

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
                        <label for="farm_name" class="form-label">Farm Name <span class="text-muted">(Optional)</span></label>
                        <input type="text" class="form-control" id="farm_name" name="farm_name"
                               value="<?= e((string) ($profile['farm_name'] ?? '')) ?>">
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Address *</label>
                        <input type="text" class="form-control" id="address" name="address"
                               value="<?= e((string) ($profile['address'] ?? '')) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="state" class="form-label">State *</label>
                        <input type="text" class="form-control" id="state" name="state"
                               value="<?= e((string) ($profile['state'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="district" class="form-label">District *</label>
                        <input type="text" class="form-control" id="district" name="district"
                               value="<?= e((string) ($profile['district'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="village" class="form-label">Village *</label>
                        <input type="text" class="form-control" id="village" name="village"
                               value="<?= e((string) ($profile['village'] ?? '')) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="farm_size" class="form-label">Total Land Area *</label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="farm_size" name="farm_size"
                               value="<?= e((string) ($profile['farm_size'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="farm_unit" class="form-label">Land Area Unit *</label>
                        <select class="form-select" id="farm_unit" name="farm_unit" required>
                            <option value="acre" <?= ($profile['farm_unit'] ?? 'acre') === 'acre' ? 'selected' : '' ?>>Acre</option>
                            <option value="hectare" <?= ($profile['farm_unit'] ?? '') === 'hectare' ? 'selected' : '' ?>>Hectare</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="farming_experience" class="form-label">Farming Experience (Years) *</label>
                        <input type="number" min="0" max="90" class="form-control" id="farming_experience" name="farming_experience"
                               value="<?= e((string) ($profile['farming_experience'] ?? '')) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="soil_type" class="form-label">Soil Type *</label>
                        <input type="text" class="form-control" id="soil_type" name="soil_type"
                               placeholder="e.g., Black Cotton, Alluvial, Loamy"
                               value="<?= e((string) ($profile['soil_type'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="primary_crops" class="form-label">Primary Crops *</label>
                        <input type="text" class="form-control" id="primary_crops" name="primary_crops"
                               placeholder="e.g., Wheat, Cotton, Groundnut"
                               value="<?= e((string) ($profile['primary_crops'] ?? '')) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="short_intro" class="form-label">Short Introduction *</label>
                        <textarea class="form-control" id="short_intro" name="short_intro" rows="3" required><?= e((string) ($profile['short_intro'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-agri px-4">Save Farmer Profile</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
