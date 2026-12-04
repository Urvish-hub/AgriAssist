<?php
/**
 * AgriAssist - Farmer: My Crop Cases (Phase 6)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/CropCaseModel.php';

$authUser  = requireRole('farmer');
$farmerId  = (int) $authUser['user_id'];
$caseModel = new CropCaseModel();

$search = (string) ($_GET['q'] ?? '');
$status = (string) ($_GET['status'] ?? '');
$cases  = $caseModel->listFarmerCases($farmerId, $search, $status);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$activeSection = 'my-cases';
$pageTitle     = 'My Crop Cases';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'My Crop Cases', 'href' => null],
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
            <label for="caseSearch" class="form-label small">Search by Case Number or Title</label>
            <input type="text" class="form-control form-control-sm" id="caseSearch" name="q"
                   value="<?= e($search) ?>" placeholder="e.g., AG-2026-00001">
        </div>
        <div class="col-md-4">
            <label for="caseStatus" class="form-label small">Status</label>
            <select class="form-select form-select-sm" id="caseStatus" name="status">
                <option value="">All Statuses</option>
                <?php foreach (CropCaseModel::STATUSES as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>>
                        <?= e(ucwords(str_replace('_', ' ', $st))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-agri btn-sm flex-grow-1">Filter</button>
            <a href="<?= e(url('farmer/submit_crop_case.php')) ?>" class="btn btn-agri-lime btn-sm">+ New Case</a>
        </div>
    </form>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Submitted Crop Cases (<?= count($cases) ?>)</h2>
    </div>
    <div class="agri-table-wrap">
        <table class="table agri-table">
            <thead>
                <tr>
                    <th>Case #</th>
                    <th>Problem Title</th>
                    <th>Crop &amp; Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Assigned Expert</th>
                    <th>Submitted</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cases)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state py-4">
                                <i class="bi bi-flower1"></i>
                                <div class="fw-semibold text-dark mb-1">No crop cases found.</div>
                                <a href="<?= e(url('farmer/submit_crop_case.php')) ?>" class="btn btn-agri btn-sm mt-2">Submit Crop Problem</a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($cases as $row): ?>
                        <?php
                        $prioBadge = match ((string) $row['priority']) {
                            'urgent' => 'agri-badge-danger',
                            'high'   => 'agri-badge-warning',
                            default  => 'agri-badge-neutral',
                        };
                        $stBadge = match ((string) $row['status']) {
                            'resolved', 'closed' => 'agri-badge-success',
                            'awaiting_farmer', 'escalated' => 'agri-badge-warning',
                            default => 'agri-badge-neutral',
                        };
                        ?>
                        <tr>
                            <td class="fw-bold"><?= e((string) $row['case_number']) ?></td>
                            <td class="fw-semibold"><?= e((string) $row['problem_title']) ?></td>
                            <td class="small">
                                <div><?= e((string) $row['crop_name']) ?></div>
                                <div class="text-muted"><?= e((string) $row['problem_category']) ?></div>
                            </td>
                            <td><span class="agri-badge <?= e($prioBadge) ?> text-capitalize"><?= e((string) $row['priority']) ?></span></td>
                            <td><span class="agri-badge <?= e($stBadge) ?> text-capitalize"><?= e(str_replace('_', ' ', (string) $row['status'])) ?></span></td>
                            <td class="small"><?= e((string) ($row['assigned_expert_name'] ?? 'Pending Assignment')) ?></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime((string) $row['created_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('farmer/view_crop_case.php?id=' . (int) $row['case_id'])) ?>"
                                   class="btn btn-sm btn-agri-outline">Track Case</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
