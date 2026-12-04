<?php
/**
 * AgriAssist - Admin Equipment Management & Approval (Phase 7)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/EquipmentModel.php';

$authUser = requireRole('admin');
$adminId  = (int) $authUser['user_id'];
$model    = new EquipmentModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $eqId     = (int) ($_POST['equipment_id'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    $remarks  = (string) ($_POST['admin_remarks'] ?? '');

    $res = $model->moderateEquipment($eqId, $adminId, $decision, $remarks);
    $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$search       = trim((string) ($_GET['search'] ?? ''));
$items        = $model->listAdminEquipment($statusFilter, $search);

$pageTitle = 'Equipment Management';
$activeSection = $statusFilter === 'pending' ? 'pending-equipment' : 'all-equipment';
$breadcrumbs = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Equipment Management', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Equipment Listings &amp; Approvals</h1>
        <p class="text-muted small mb-0">Review owner equipment submissions, approve listings, or reject with remarks.</p>
    </div>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= e($flashSuccess) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($flashError) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Equipment, owner, district, category...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Approval Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Filter</button>
                <a href="<?= e(url('admin/equipment/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($items)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-truck-front"></i>
            <div class="fw-semibold text-dark">No equipment listings match the selected filter.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Owner</th>
                        <th>Location</th>
                        <th>Rate / Deposit</th>
                        <th>Approval</th>
                        <th>Availability</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $eq): ?>
                        <?php
                        $badge = match ($eq['approval_status']) {
                            'approved' => 'agri-badge-success',
                            'pending'  => 'agri-badge-warning',
                            'rejected' => 'agri-badge-danger',
                            default    => 'agri-badge-neutral',
                        };
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (!empty($eq['primary_image'])): ?>
                                        <img src="<?= e(url((string) $eq['primary_image'])) ?>" alt="" class="rounded" style="width:48px;height:38px;object-fit:cover;">
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-semibold"><?= e((string) $eq['equipment_name']) ?></div>
                                        <div class="small text-muted"><?= e((string) $eq['category_name']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $eq['owner_name']) ?></div>
                                <div class="small text-muted"><?= e((string) $eq['owner_email']) ?></div>
                            </td>
                            <td><?= e((string) $eq['district']) ?>, <?= e((string) $eq['state']) ?></td>
                            <td>
                                <div>&#8377;<?= e(number_format((float) $eq['rental_price_per_day'], 2)) ?>/day</div>
                                <div class="small text-muted">Dep: &#8377;<?= e(number_format((float) $eq['security_deposit'], 2)) ?></div>
                            </td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $eq['approval_status']) ?></span></td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $eq['availability_status']) ?></span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($eq['approval_status'] !== 'approved'): ?>
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="equipment_id" value="<?= (int) $eq['equipment_id'] ?>">
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($eq['approval_status'] !== 'rejected'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejModal<?= (int) $eq['equipment_id'] ?>">
                                            Reject
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="rejModal<?= (int) $eq['equipment_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <form method="POST" class="modal-content">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="equipment_id" value="<?= (int) $eq['equipment_id'] ?>">
                                    <input type="hidden" name="decision" value="rejected">
                                    <div class="modal-header">
                                        <h5 class="modal-title h6 fw-bold">Reject Equipment &mdash; <?= e((string) $eq['equipment_name']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <label class="form-label small fw-semibold">Rejection Remarks <span class="text-danger">*</span></label>
                                        <textarea name="admin_remarks" class="form-control" rows="3" required placeholder="Explain what the owner needs to correct..."></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-sm btn-danger">Confirm Reject</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
