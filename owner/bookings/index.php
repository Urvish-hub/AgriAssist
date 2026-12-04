<?php
/**
 * AgriAssist - Owner Booking Requests & History (Phase 8)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/BookingModel.php';

$authUser = requireRole('owner');
$ownerId  = (int) $authUser['user_id'];
$model    = new BookingModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');
    $bkId   = (int) ($_POST['booking_id'] ?? 0);

    if ($action === 'approve' || $action === 'reject') {
        $decision = $action === 'approve' ? 'confirmed' : 'rejected';
        $res = $model->respondToBooking($bkId, $ownerId, $decision, (string) ($_POST['owner_remarks'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'complete') {
        $res = $model->completeBooking($bkId, $ownerId, 'owner');
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$bookings     = $model->listOwnerBookings($ownerId, $statusFilter);

$pageTitle = 'Booking Management';
$activeSection = match ($statusFilter) {
    'pending'   => 'new-requests',
    'confirmed' => 'confirmed-bookings',
    default     => 'booking-history',
};
$breadcrumbs = [
    ['label' => 'Owner', 'href' => url('owner/dashboard.php')],
    ['label' => 'Booking Management', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Equipment Booking Requests &amp; History</h1>
        <p class="text-muted small mb-0">Approve or reject farmer rental requests and track active bookings.</p>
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
    <div class="agri-card-body py-3">
        <div class="d-flex flex-wrap gap-2">
            <?php foreach (['' => 'All Bookings', 'pending' => 'New Requests', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $val => $lbl): ?>
                <a href="<?= e($val === '' ? url('owner/bookings/index.php') : url('owner/bookings/index.php?status=' . urlencode($val))) ?>"
                   class="btn btn-sm <?= $statusFilter === $val ? 'btn-agri' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($bookings)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-calendar2-check"></i>
            <div class="fw-semibold text-dark">No booking requests found.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipment</th>
                        <th>Farmer</th>
                        <th>Dates</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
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
                                <div class="small text-muted"><?= e((string) $bk['category_name']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $bk['farmer_name']) ?></div>
                                <div class="small text-muted"><?= e((string) $bk['farmer_phone']) ?></div>
                            </td>
                            <td>
                                <div><?= e((string) $bk['start_date']) ?> to <?= e((string) $bk['end_date']) ?></div>
                                <div class="small text-muted"><?= (int) $bk['total_rental_days'] ?> day(s)</div>
                            </td>
                            <td>
                                <div class="fw-semibold">&#8377;<?= e(number_format((float) $bk['total_amount'], 2)) ?></div>
                                <div class="small text-muted">Dep: &#8377;<?= e(number_format((float) $bk['security_deposit_snapshot'], 2)) ?></div>
                            </td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $bk['booking_status']) ?></span></td>
                            <td class="text-end">
                                <?php if ($bk['booking_status'] === 'pending'): ?>
                                    <div class="d-inline-flex gap-1">
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="booking_id" value="<?= (int) $bk['booking_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejBkModal<?= (int) $bk['booking_id'] ?>">
                                            Reject
                                        </button>
                                    </div>
                                <?php elseif ($bk['booking_status'] === 'confirmed'): ?>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="complete">
                                        <input type="hidden" name="booking_id" value="<?= (int) $bk['booking_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success">Mark Completed</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if ($bk['booking_status'] === 'pending'): ?>
                            <div class="modal fade" id="rejBkModal<?= (int) $bk['booking_id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" class="modal-content">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="booking_id" value="<?= (int) $bk['booking_id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title h6 fw-bold">Reject Booking #<?= (int) $bk['booking_id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <label class="form-label small fw-semibold">Reason for Rejection <span class="text-danger">*</span></label>
                                            <textarea name="owner_remarks" class="form-control" rows="3" required placeholder="Explain why the booking cannot be accepted..."></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-sm btn-danger">Confirm Reject</button>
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
