<?php
/**
 * AgriAssist - Owner Equipment Management (Phase 7)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/EquipmentModel.php';

$authUser = requireRole('owner');
$ownerId  = (int) $authUser['user_id'];
$model    = new EquipmentModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');
    $eqId   = (int) ($_POST['equipment_id'] ?? 0);

    if ($action === 'toggle_availability') {
        $res = $model->setAvailabilityStatus($eqId, $ownerId, (string) ($_POST['availability_status'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'delete_equipment') {
        $res = $model->deleteEquipment($eqId, $ownerId);
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'block_dates') {
        $res = $model->addBlockedDates(
            $eqId,
            $ownerId,
            (string) ($_POST['start_date'] ?? ''),
            (string) ($_POST['end_date'] ?? ''),
            (string) ($_POST['reason'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$equipmentList = $model->listOwnerEquipment($ownerId, $statusFilter);

$pageTitle = 'My Equipment';
$activeSection = match ($statusFilter) {
    'approved' => 'approved-equipment',
    'pending'  => 'pending-equipment',
    'rejected' => 'rejected-equipment',
    default    => 'all-equipment',
};
$breadcrumbs = [
    ['label' => 'Owner', 'href' => url('owner/dashboard.php')],
    ['label' => 'Equipment Management', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">My Equipment Listings</h1>
        <p class="text-muted small mb-0">Manage your machinery, pricing, availability, and approval status.</p>
    </div>
    <a href="<?= e(url('owner/equipment/form.php')) ?>" class="btn btn-agri">
        <i class="bi bi-plus-circle me-1"></i>Add Equipment
    </a>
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
    <div class="agri-card-body py-3">
        <div class="d-flex flex-wrap gap-2">
            <?php
            $tabs = [
                ''         => 'All Equipment',
                'approved' => 'Approved',
                'pending'  => 'Pending',
                'rejected' => 'Rejected',
                'inactive' => 'Inactive',
            ];
            foreach ($tabs as $val => $label):
                $active = $statusFilter === $val ? 'btn-agri' : 'btn-outline-secondary';
                $href = $val === '' ? url('owner/equipment/index.php') : url('owner/equipment/index.php?status=' . urlencode($val));
            ?>
                <a href="<?= e($href) ?>" class="btn btn-sm <?= $active ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if (empty($equipmentList)): ?>
    <div class="agri-card">
        <div class="empty-state py-5">
            <i class="bi bi-truck-front"></i>
            <div class="fw-semibold text-dark">No equipment listings found.</div>
            <div class="small text-muted mb-3">Add your tractors, harvesters, or sprayers so farmers can book them.</div>
            <a href="<?= e(url('owner/equipment/form.php')) ?>" class="btn btn-agri btn-sm">Add First Equipment</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($equipmentList as $eq): ?>
            <?php
            $apprBadge = match ($eq['approval_status']) {
                'approved' => 'agri-badge-success',
                'pending'  => 'agri-badge-warning',
                'rejected' => 'agri-badge-danger',
                default    => 'agri-badge-neutral',
            };
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="agri-card h-100 d-flex flex-column">
                    <div class="position-relative bg-light" style="height: 185px; overflow: hidden; border-radius: 10px 10px 0 0;">
                        <?php if (!empty($eq['primary_image'])): ?>
                            <img src="<?= e(url((string) $eq['primary_image'])) ?>" alt="<?= e((string) $eq['equipment_name']) ?>"
                                 class="w-100 h-100" style="object-fit: cover;">
                        <?php else: ?>
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                <i class="bi bi-truck-front fs-1"></i>
                            </div>
                        <?php endif; ?>
                        <span class="agri-badge <?= $apprBadge ?> position-absolute top-0 end-0 m-2 text-capitalize">
                            <?= e((string) $eq['approval_status']) ?>
                        </span>
                    </div>

                    <div class="agri-card-body flex-grow-1 d-flex flex-column">
                        <div class="small text-muted mb-1"><?= e((string) $eq['category_name']) ?> &bull; <?= e((string) $eq['district']) ?>, <?= e((string) $eq['state']) ?></div>
                        <h2 class="h6 fw-bold mb-1"><?= e((string) $eq['equipment_name']) ?></h2>
                        <?php if (!empty($eq['brand']) || !empty($eq['model'])): ?>
                            <div class="small text-muted mb-1"><?= e(trim((string) ($eq['brand'] . ' ' . $eq['model']))) ?></div>
                        <?php endif; ?>
                        <div class="small mb-2">
                            <?php if ((int) ($eq['review_count'] ?? 0) > 0): ?>
                                <span class="text-warning fw-semibold"><?= e((string) $eq['avg_rating']) ?>/5 &#9733;</span>
                                <span class="text-muted">(<?= (int) $eq['review_count'] ?> review<?= (int) $eq['review_count'] === 1 ? '' : 's' ?>)</span>
                            <?php else: ?>
                                <span class="text-muted">No reviews yet</span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center py-2 border-top border-bottom my-2 small">
                            <div>
                                <span class="text-muted">Rate/day:</span>
                                <strong class="text-dark">&#8377;<?= e(number_format((float) $eq['rental_price_per_day'], 2)) ?></strong>
                            </div>
                            <div>
                                <span class="text-muted">Deposit:</span>
                                <strong class="text-dark">&#8377;<?= e(number_format((float) $eq['security_deposit'], 2)) ?></strong>
                            </div>
                        </div>

                        <?php if (!empty($eq['admin_remarks']) && $eq['approval_status'] === 'rejected'): ?>
                            <div class="alert alert-danger py-2 px-2 small mb-2">
                                <strong>Admin Remarks:</strong> <?= e((string) $eq['admin_remarks']) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="d-flex gap-2 align-items-center mb-3 mt-auto">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_availability">
                            <input type="hidden" name="equipment_id" value="<?= (int) $eq['equipment_id'] ?>">
                            <select name="availability_status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="available" <?= $eq['availability_status'] === 'available' ? 'selected' : '' ?>>Available</option>
                                <option value="unavailable" <?= $eq['availability_status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                                <option value="maintenance" <?= $eq['availability_status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            </select>
                        </form>

                        <div class="d-flex gap-2">
                            <a href="<?= e(url('owner/equipment/form.php?id=' . (int) $eq['equipment_id'])) ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                                <i class="bi bi-pencil me-1"></i>Edit
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#blockModal<?= (int) $eq['equipment_id'] ?>" title="Block Dates">
                                <i class="bi bi-calendar-x"></i>
                            </button>
                            <form method="POST" onsubmit="return confirm('Delete this equipment listing?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_equipment">
                                <input type="hidden" name="equipment_id" value="<?= (int) $eq['equipment_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Block Dates Modal -->
            <div class="modal fade" id="blockModal<?= (int) $eq['equipment_id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="block_dates">
                        <input type="hidden" name="equipment_id" value="<?= (int) $eq['equipment_id'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title h6 fw-bold">Block Unavailable Dates &mdash; <?= e((string) $eq['equipment_name']) ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Start Date</label>
                                <input type="date" name="start_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">End Date</label>
                                <input type="date" name="end_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Reason (optional)</label>
                                <input type="text" name="reason" class="form-control" placeholder="e.g. Scheduled servicing">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-sm btn-agri">Save Blocked Dates</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
