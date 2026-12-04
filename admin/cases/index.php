<?php
/**
 * AgriAssist - Admin: Crop Case Management (Phase 6)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/CropCaseModel.php';

$adminUser = requireRole('admin');
$caseModel = new CropCaseModel();

$filters = [
    'q'        => (string) ($_GET['q'] ?? ''),
    'crop_id'  => (string) ($_GET['crop_id'] ?? ''),
    'category' => (string) ($_GET['category'] ?? ''),
    'district' => (string) ($_GET['district'] ?? ''),
    'priority' => (string) ($_GET['priority'] ?? ''),
    'status'   => (string) ($_GET['status'] ?? ''),
];

$cases = $caseModel->listAdminCases($filters);
$crops = $caseModel->getActiveCrops();

$activeSection = 'all-cases';
$pageTitle     = 'Crop Case Management';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Crop Assistance', 'href' => null],
    ['label' => 'All Cases', 'href' => null],
];

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="agri-card p-3 p-md-4 mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="q" class="form-label small">Case # or Farmer</label>
            <input type="text" class="form-control form-control-sm" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Case # or farmer name...">
        </div>
        <div class="col-md-2 col-6">
            <label for="crop_id" class="form-label small">Crop</label>
            <select class="form-select form-select-sm" id="crop_id" name="crop_id">
                <option value="">All Crops</option>
                <?php foreach ($crops as $c): ?>
                    <option value="<?= (int) $c['crop_id'] ?>" <?= $filters['crop_id'] == $c['crop_id'] ? 'selected' : '' ?>>
                        <?= e((string) $c['crop_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 col-6">
            <label for="category" class="form-label small">Category</label>
            <select class="form-select form-select-sm" id="category" name="category">
                <option value="">All</option>
                <?php foreach (CropCaseModel::PROBLEM_CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 col-6">
            <label for="priority" class="form-label small">Priority</label>
            <select class="form-select form-select-sm" id="priority" name="priority">
                <option value="">All</option>
                <?php foreach (['low', 'medium', 'high', 'urgent'] as $p): ?>
                    <option value="<?= e($p) ?>" <?= $filters['priority'] === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 col-6">
            <label for="status" class="form-label small">Status</label>
            <select class="form-select form-select-sm" id="status" name="status">
                <option value="">All</option>
                <?php foreach (CropCaseModel::STATUSES as $st): ?>
                    <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-agri btn-sm">Filter</button>
        </div>
    </form>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">All Crop Cases (<?= count($cases) ?>)</h2>
    </div>
    <div class="agri-table-wrap">
        <table class="table agri-table">
            <thead>
                <tr>
                    <th>Case #</th>
                    <th>Farmer</th>
                    <th>Problem &amp; Crop</th>
                    <th>District</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Assigned Expert</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cases)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No crop cases found.</td></tr>
                <?php else: ?>
                    <?php foreach ($cases as $row): ?>
                        <tr>
                            <td class="fw-bold">
                                <?= e((string) $row['case_number']) ?>
                                <?php if (!empty($row['is_flagged_delayed'])): ?>
                                    <span class="agri-badge agri-badge-danger ms-1">Delayed</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= e((string) $row['farmer_name']) ?></div>
                                <div class="text-muted"><?= e((string) $row['farmer_email']) ?></div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= e((string) $row['problem_title']) ?></div>
                                <div class="text-muted"><?= e((string) $row['crop_name']) ?> &bull; <?= e((string) $row['problem_category']) ?></div>
                            </td>
                            <td class="small"><?= e((string) $row['district']) ?></td>
                            <td><span class="agri-badge agri-badge-warning text-capitalize"><?= e((string) $row['priority']) ?></span></td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e(str_replace('_', ' ', (string) $row['status'])) ?></span></td>
                            <td class="small"><?= e((string) ($row['assigned_expert_name'] ?? 'Unassigned')) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/cases/view.php?id=' . (int) $row['case_id'])) ?>" class="btn btn-sm btn-agri-outline">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
