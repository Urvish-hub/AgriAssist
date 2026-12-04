<?php
/**
 * AgriAssist - Admin Bookings Monitoring & Intervention (Phase 8)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/BookingModel.php';

$authUser = requireRole('admin');
$adminId  = (int) $authUser['user_id'];
$model    = new BookingModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    if (($_POST['action'] ?? '') === 'admin_cancel') {
        $res = $model->cancelBooking(
            (int) ($_POST['booking_id'] ?? 0),
            $adminId,
            'admin',
            (string) ($_POST['cancellation_reason'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$filters = [
    'status' => trim((string) ($_GET['status'] ?? '')),
    'search' => trim((string) ($_GET['search'] ?? '')),
];
$bookings = $model->listAdminBookings($filters);

$pageTitle     = 'All Equipment Bookings';
$activeSection = 'all-bookings';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'All Bookings', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Platform Equipment Bookings</h1>
        <p class="text-muted small mb-0">Monitor all farmer-owner rental bookings and intervene if disputes arise.</p>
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
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="Equipment, farmer, or owner...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Booking Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <?php foreach (BookingModel::STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Filter</button>
                <a href="<?= e(url('admin/bookings/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($bookings)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-calendar2-check"></i>
            <div class="fw-semibold text-dark">No bookings found.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipment</th>
                        <th>Farmer</th>
                        <th>Owner</th>
                        <th>Dates</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $bk): ?>
                        <?php
                        $badge = match ($bk['booking_status']) {
                            'confirmed', 'completed' => 'agri-badge-success',
                            'pending'                => 'agri-badge-warning',
                            'rejected', 'cancelled'  => 'agri-badge-danger',
                            default                  => 'agri-badge-neutral',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $bk['booking_id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $bk['equipment_name']) ?></div>
                                <div class="small text-muted"><?= e((string) $bk['district']) ?></div>
                            </td>
                            <td><?= e((string) $bk['farmer_name']) ?></td>
                            <td><?= e((string) $bk['owner_name']) ?></td>
                            <td>
                                <div><?= e((string) $bk['start_date']) ?> to <?= e((string) $bk['end_date']) ?></div>
                                <div class="small text-muted"><?= (int) $bk['total_rental_days'] ?> day(s)</div>
                            </td>
                            <td>&#8377;<?= e(number_format((float) $bk['total_amount'], 2)) ?></td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $bk['booking_status']) ?></span></td>
                            <td class="text-end">
                                <?php if (in_array($bk['booking_status'], ['pending', 'confirmed'], true)): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#admCancel<?= (int) $bk['booking_id'] ?>">
                                        Intervene / Cancel
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if (in_array($bk['booking_status'], ['pending', 'confirmed'], true)): ?>
                            <div class="modal fade" id="admCancel<?= (int) $bk['booking_id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" class="modal-content">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="admin_cancel">
                                        <input type="hidden" name="booking_id" value="<?= (int) $bk['booking_id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title h6 fw-bold">Admin Cancel Booking #<?= (int) $bk['booking_id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <label class="form-label small fw-semibold">Intervention Reason <span class="text-danger">*</span></label>
                                            <textarea name="cancellation_reason" class="form-control" rows="3" required placeholder="Document reason for admin cancellation..."></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-sm btn-danger">Cancel Booking</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
