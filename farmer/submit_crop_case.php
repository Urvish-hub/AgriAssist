<?php
/**
 * AgriAssist - Farmer: Submit Crop Problem (Phase 6)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/CropCaseModel.php';
require_once dirname(__DIR__) . '/models/ProfileModel.php';

$authUser  = requireRole('farmer');
$farmerId  = (int) $authUser['user_id'];
$caseModel = new CropCaseModel();
$profModel = new ProfileModel();

$farmerProfile = $profModel->getFullProfile($farmerId) ?? [];
$cropsCatalog  = $caseModel->getActiveCrops();

$flashError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $res = $caseModel->createCase($farmerId, $_POST, $_FILES['crop_images'] ?? []);

    if ($res['success']) {
        $_SESSION['flash_success'] = $res['message'];
        redirect('farmer/my_crop_cases.php');
    } else {
        $flashError = $res['message'];
    }
}

$activeSection = 'submit-case';
$pageTitle     = 'Submit Crop Problem';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'Crop Assistance', 'href' => url('farmer/my_crop_cases.php')],
    ['label' => 'Submit Crop Problem', 'href' => null],
];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e($flashError) ?></div>
<?php endif; ?>

<div class="agri-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Report a Crop Problem</h2>
            <p class="small text-muted mb-0">Provide accurate crop, symptom, and field details for expert diagnosis.</p>
        </div>
        <a href="<?= e(url('farmer/my_crop_cases.php')) ?>" class="btn btn-agri-outline btn-sm">My Crop Cases</a>
    </div>

    <form method="POST" enctype="multipart/form-data" novalidate>
        <?= csrfField() ?>

        <div class="row g-3">
            <div class="col-md-8">
                <label for="problem_title" class="form-label">Problem Title *</label>
                <input type="text" class="form-control" id="problem_title" name="problem_title"
                       placeholder="e.g., Yellowing and spots on lower wheat leaves"
                       value="<?= e((string) ($_POST['problem_title'] ?? '')) ?>" required>
            </div>
            <div class="col-md-4">
                <label for="problem_category" class="form-label">Problem Category *</label>
                <select class="form-select" id="problem_category" name="problem_category" required>
                    <option value="" disabled <?= empty($_POST['problem_category']) ? 'selected' : '' ?>>Select category...</option>
                    <?php foreach (CropCaseModel::PROBLEM_CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= ($_POST['problem_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="crop_name" class="form-label">Crop Name *</label>
                <input type="text" class="form-control" id="crop_name" name="crop_name" list="cropsDatalist"
                       placeholder="Select or type crop name"
                       value="<?= e((string) ($_POST['crop_name'] ?? '')) ?>" required>
                <datalist id="cropsDatalist">
                    <?php foreach ($cropsCatalog as $c): ?>
                        <option value="<?= e((string) $c['crop_name']) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="col-md-4">
                <label for="crop_variety" class="form-label">Crop Variety <span class="text-muted">(Optional)</span></label>
                <input type="text" class="form-control" id="crop_variety" name="crop_variety"
                       value="<?= e((string) ($_POST['crop_variety'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
                <label for="growth_stage" class="form-label">Crop Growth Stage *</label>
                <select class="form-select" id="growth_stage" name="growth_stage" required>
                    <?php foreach (CropCaseModel::GROWTH_STAGES as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($_POST['growth_stage'] ?? 'vegetative') === $st ? 'selected' : '' ?>>
                            <?= e(ucwords(str_replace('_', ' ', $st))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <label for="problem_description" class="form-label">Detailed Symptoms Description *</label>
                <textarea class="form-control" id="problem_description" name="problem_description" rows="4"
                          placeholder="Describe leaf color changes, spots, pests seen, wilting, and spread pattern..." required><?= e((string) ($_POST['problem_description'] ?? '')) ?></textarea>
            </div>

            <div class="col-md-3">
                <label for="problem_started_date" class="form-label">Problem Started Date *</label>
                <input type="date" class="form-control" id="problem_started_date" name="problem_started_date"
                       max="<?= date('Y-m-d') ?>"
                       value="<?= e((string) ($_POST['problem_started_date'] ?? date('Y-m-d'))) ?>" required>
            </div>
            <div class="col-md-3">
                <label for="affected_area" class="form-label">Affected Land Area *</label>
                <input type="number" step="0.01" min="0.01" class="form-control" id="affected_area" name="affected_area"
                       value="<?= e((string) ($_POST['affected_area'] ?? '')) ?>" required>
            </div>
            <div class="col-md-3">
                <label for="affected_area_unit" class="form-label">Area Unit *</label>
                <select class="form-select" id="affected_area_unit" name="affected_area_unit" required>
                    <option value="acre" <?= ($_POST['affected_area_unit'] ?? 'acre') === 'acre' ? 'selected' : '' ?>>Acre</option>
                    <option value="hectare" <?= ($_POST['affected_area_unit'] ?? '') === 'hectare' ? 'selected' : '' ?>>Hectare</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="soil_type" class="form-label">Soil Type *</label>
                <input type="text" class="form-control" id="soil_type" name="soil_type"
                       value="<?= e((string) ($_POST['soil_type'] ?? ($farmerProfile['soil_type'] ?? ''))) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="state" class="form-label">State *</label>
                <input type="text" class="form-control" id="state" name="state"
                       value="<?= e((string) ($_POST['state'] ?? ($farmerProfile['state'] ?? ''))) ?>" required>
            </div>
            <div class="col-md-4">
                <label for="district" class="form-label">District *</label>
                <input type="text" class="form-control" id="district" name="district"
                       value="<?= e((string) ($_POST['district'] ?? ($farmerProfile['district'] ?? ''))) ?>" required>
            </div>
            <div class="col-md-4">
                <label for="village" class="form-label">Village *</label>
                <input type="text" class="form-control" id="village" name="village"
                       value="<?= e((string) ($_POST['village'] ?? ($farmerProfile['village'] ?? ''))) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="irrigation_details" class="form-label">Irrigation Details <span class="text-muted">(Optional)</span></label>
                <input type="text" class="form-control" id="irrigation_details" name="irrigation_details"
                       placeholder="e.g., Drip, Canal, Rainfed"
                       value="<?= e((string) ($_POST['irrigation_details'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
                <label for="fertilizer_history" class="form-label">Fertilizer History <span class="text-muted">(Optional)</span></label>
                <input type="text" class="form-control" id="fertilizer_history" name="fertilizer_history"
                       value="<?= e((string) ($_POST['fertilizer_history'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
                <label for="pesticide_history" class="form-label">Pesticide History <span class="text-muted">(Optional)</span></label>
                <input type="text" class="form-control" id="pesticide_history" name="pesticide_history"
                       value="<?= e((string) ($_POST['pesticide_history'] ?? '')) ?>">
            </div>

            <div class="col-12">
                <label for="crop_images" class="form-label">Crop Photographs <span class="text-muted">(Max 5 images, 3 MB each — JPG, PNG, WEBP)</span></label>
                <input type="file" class="form-control" id="crop_images" name="crop_images[]"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
            </div>

            <div class="col-12 pt-2">
                <button type="submit" class="btn btn-agri px-4">Submit Crop Problem</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
