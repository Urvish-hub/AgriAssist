<?php
/**
 * AgriAssist - Expert: Assigned Crop Cases (Phase 6)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/CropCaseModel.php';

$authUser  = requireRole('expert');
$expertId  = (int) $authUser['user_id'];
$caseModel = new CropCaseModel();

$status   = (string) ($_GET['status'] ?? '');
$category = (string) ($_GET['category'] ?? '');
$cases    = $caseModel->listExpertCases($expertId, $status, $category);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$activeSection = 'assigned-cases';
$pageTitle     = 'Assigned Crop Cases';
$breadcrumbs   = [
    ['label' => 'Expert', 'href' => url('expert/dashboard.php')],
    ['label' => 'Assigned Crop Cases', 'href' => null],
];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
    <div class="alert agri-alert agri-alert-success mb-4"><?= e((string) $flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e((string) $flashError) ?></div>
<?php endif; ?>

<div class="agri-card p-3 p-md-4 mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="status" class="form-label small">Case Status</label>
            <select class="form-select form-select-sm" id="status" name="status">
                <option value="">All Statuses</option>
                <?php foreach (CropCaseModel::STATUSES as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5">
            <label for="category" class="form-label small">Problem Category</label>
            <select class="form-select form-select-sm" id="category" name="category">
                <option value="">All Categories</option>
                <?php foreach (CropCaseModel::PROBLEM_CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-agri btn-sm">Filter</button>
        </div>
    </form>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">My Assigned Cases (<?= count($cases) ?>)</h2>
    </div>
    <div class="agri-table-wrap">
        <table class="table agri-table">
            <thead>
                <tr>
                    <th>Case #</th>
                    <th>Farmer &amp; Location</th>
                    <th>Problem &amp; Crop</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Assigned</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cases)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No assigned crop cases found.</td></tr>
                <?php else: ?>
                    <?php foreach ($cases as $row): ?>
                        <tr>
                            <td class="fw-bold"><?= e((string) $row['case_number']) ?></td>
                            <td class="small">
                                <div class="fw-semibold"><?= e((string) $row['farmer_name']) ?></div>
                                <div class="text-muted"><?= e((string) $row['district']) ?></div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= e((string) $row['problem_title']) ?></div>
                                <div class="text-muted"><?= e((string) $row['crop_name']) ?> &bull; <?= e((string) $row['problem_category']) ?></div>
                            </td>
                            <td><span class="agri-badge agri-badge-warning text-capitalize"><?= e((string) $row['priority']) ?></span></td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e(str_replace('_', ' ', (string) $row['status'])) ?></span></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime((string) $row['assigned_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('expert/view_case.php?id=' . (int) $row['case_id'])) ?>" class="btn btn-sm btn-agri">Diagnose / View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
