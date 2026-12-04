<?php
/**
 * AgriAssist - Owner Add / Edit Equipment Form (Phase 7)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/EquipmentModel.php';

$authUser = requireRole('owner');
$ownerId  = (int) $authUser['user_id'];
$model    = new EquipmentModel();

$editId   = (int) ($_GET['id'] ?? 0);
$editing  = $editId > 0 ? $model->getEquipmentForOwner($editId, $ownerId) : null;
if ($editId > 0 && !$editing) {
    http_response_code(404);
    exit('Equipment not found or access denied.');
}

$categories = $model->getActiveCategories();
$errorMsg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);

    if ($editing) {
        $delIds = isset($_POST['delete_images']) && is_array($_POST['delete_images']) ? $_POST['delete_images'] : [];
        $res = $model->updateEquipment($editId, $ownerId, $_POST, $_FILES['images'] ?? [], $delIds);
        if ($res['success']) {
            header('Location: ' . url('owner/equipment/index.php'));
            exit;
        }
        $errorMsg = $res['message'];
        $editing = $model->getEquipmentForOwner($editId, $ownerId);
    } else {
        $res = $model->createEquipment($ownerId, $_POST, $_FILES['images'] ?? []);
        if ($res['success']) {
            header('Location: ' . url('owner/equipment/index.php'));
            exit;
        }
        $errorMsg = $res['message'];
    }
}

$form = $editing ?? $_POST;
$pageTitle = $editing ? 'Edit Equipment' : 'Add Equipment';
$activeSection = $editing ? 'all-equipment' : 'add-equipment';
$breadcrumbs = [
    ['label' => 'Owner', 'href' => url('owner/dashboard.php')],
    ['label' => 'Equipment Management', 'href' => url('owner/equipment/index.php')],
    ['label' => $pageTitle, 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1"><?= e($pageTitle) ?></h1>
        <p class="text-muted small mb-0">Provide accurate specifications, daily rental rate, security deposit, and photos.</p>
    </div>
    <a href="<?= e(url('owner/equipment/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Equipment
    </a>
</div>

<?php if ($errorMsg !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($errorMsg) ?></div>
<?php endif; ?>

<div class="agri-card">
    <div class="agri-card-body">
        <form method="POST" enctype="multipart/form-data" class="row g-3">
            <?= csrfField() ?>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Equipment Name <span class="text-danger">*</span></label>
                <input type="text" name="equipment_name" class="form-control" required maxlength="150"
                       value="<?= e((string) ($form['equipment_name'] ?? '')) ?>" placeholder="e.g. Mahindra 575 DI Tractor">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['category_id'] ?>"
                            <?= (int) ($form['category_id'] ?? 0) === (int) $cat['category_id'] ? 'selected' : '' ?>>
                            <?= e((string) $cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Brand</label>
                <input type="text" name="brand" class="form-control" maxlength="100"
                       value="<?= e((string) ($form['brand'] ?? '')) ?>" placeholder="e.g. Mahindra">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Model</label>
                <input type="text" name="model" class="form-control" maxlength="100"
                       value="<?= e((string) ($form['model'] ?? '')) ?>" placeholder="e.g. 575 DI XP Plus">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Manufacturing Year</label>
                <input type="number" name="manufacturing_year" class="form-control" min="1970" max="<?= (int) date('Y') + 1 ?>"
                       value="<?= e((string) ($form['manufacturing_year'] ?? '')) ?>" placeholder="e.g. 2022">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Rental Price Per Day (&#8377;) <span class="text-danger">*</span></label>
                <input type="number" name="rental_price_per_day" class="form-control" step="0.01" min="1" required
                       value="<?= e((string) ($form['rental_price_per_day'] ?? '')) ?>" placeholder="e.g. 1500.00">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Security Deposit (&#8377;)</label>
                <input type="number" name="security_deposit" class="form-control" step="0.01" min="0"
                       value="<?= e((string) ($form['security_deposit'] ?? '0')) ?>" placeholder="e.g. 2000.00">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Village</label>
                <input type="text" name="village" class="form-control" maxlength="100"
                       value="<?= e((string) ($form['village'] ?? '')) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Taluka</label>
                <input type="text" name="taluka" class="form-control" maxlength="100"
                       value="<?= e((string) ($form['taluka'] ?? '')) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">District <span class="text-danger">*</span></label>
                <input type="text" name="district" class="form-control" required maxlength="100"
                       value="<?= e((string) ($form['district'] ?? '')) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">State <span class="text-danger">*</span></label>
                <input type="text" name="state" class="form-control" required maxlength="100"
                       value="<?= e((string) ($form['state'] ?? '')) ?>">
            </div>

            <?php if ($editing): ?>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Availability Status</label>
                    <select name="availability_status" class="form-select">
                        <option value="available" <?= ($form['availability_status'] ?? '') === 'available' ? 'selected' : '' ?>>Available</option>
                        <option value="unavailable" <?= ($form['availability_status'] ?? '') === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                        <option value="maintenance" <?= ($form['availability_status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label class="form-label fw-semibold">Description &amp; Usage Notes</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Condition, attachments included, fuel policy, operator availability..."><?= e((string) ($form['description'] ?? '')) ?></textarea>
            </div>

            <?php if ($editing && !empty($editing['images'])): ?>
                <div class="col-12">
                    <label class="form-label fw-semibold">Existing Photos (check to remove)</label>
                    <div class="d-flex flex-wrap gap-3">
                        <?php foreach ($editing['images'] as $img): ?>
                            <label class="border rounded p-2 text-center bg-light" style="cursor:pointer;">
                                <img src="<?= e(url((string) $img['image_path'])) ?>" alt="Equipment" style="width: 110px; height: 80px; object-fit: cover; display:block;" class="rounded mb-1">
                                <input type="checkbox" name="delete_images[]" value="<?= (int) $img['image_id'] ?>">
                                <span class="small text-danger">Remove</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label class="form-label fw-semibold">Upload Equipment Images (up to 5 total, JPG/PNG/WEBP, max 5 MB each)</label>
                <input type="file" name="images[]" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
            </div>

            <div class="col-12 pt-2">
                <button type="submit" class="btn btn-agri px-4">
                    <i class="bi bi-check2-circle me-1"></i><?= $editing ? 'Save Changes' : 'Submit Equipment for Approval' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
