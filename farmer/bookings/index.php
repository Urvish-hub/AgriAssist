<?php
/**
 * AgriAssist - Farmer Equipment Bookings & History (Phase 8)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/BookingModel.php';

$authUser = requireRole('farmer');
$farmerId = (int) $authUser['user_id'];
$model    = new BookingModel();

$flashSuccess = !empty($_GET['created']) ? 'Booking request #' . (int) $_GET['created'] . ' submitted! Waiting for equipment owner confirmation.' : '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    if (($_POST['action'] ?? '') === 'cancel') {
        $res = $model->cancelBooking(
            (int) ($_POST['booking_id'] ?? 0),
            $farmerId,
            'farmer',
            (string) ($_POST['cancellation_reason'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$bookings     = $model->listFarmerBookings($farmerId, $statusFilter);

$pageTitle     = 'My Equipment Bookings';
$activeSection = 'my-bookings';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'My Bookings', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">My Equipment Bookings</h1>
        <p class="text-muted small mb-0">Track booking requests, confirmed rentals, pricing snapshots, and cancellations.</p>
    </div>
    <a href="<?= e(url('farmer/equipment/index.php')) ?>" class="btn btn-agri btn-sm">
        <i class="bi bi-search me-1"></i>Browse Equipment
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
            <?php foreach (['' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $val => $lbl): ?>
                <a href="<?= e($val === '' ? url('farmer/bookings/index.php') : url('farmer/bookings/index.php?status=' . urlencode($val))) ?>"
                   class="btn btn-sm <?= $statusFilter === $val ? 'btn-agri' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($bookings)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-calendar2-check"></i>
            <div class="fw-semibold text-dark">No equipment bookings found.</div>
            <a href="<?= e(url('farmer/equipment/index.php')) ?>" class="btn btn-agri btn-sm mt-2">Browse Equipment</a>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipment &amp; Owner</th>
                        <th>Dates</th>
                        <th>Amount Breakdown</th>
                        <th>Status</th>
                        <th>Remarks</th>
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
                                <div class="small text-muted"><?= e((string) $bk['category_name']) ?> &bull; Owner: <?= e((string) $bk['owner_name']) ?></div>
                            </td>
                            <td>
                                <div><?= e((string) $bk['start_date']) ?> to <?= e((string) $bk['end_date']) ?></div>
                                <div class="small text-muted"><?= (int) $bk['total_rental_days'] ?> day(s)</div>
                            </td>
                            <td>
                                <div class="fw-semibold">&#8377;<?= e(number_format((float) $bk['total_amount'], 2)) ?></div>
                                <div class="small text-muted">
                                    &#8377;<?= e(number_format((float) $bk['rental_price_snapshot'], 2)) ?>/day + &#8377;<?= e(number_format((float) $bk['security_deposit_snapshot'], 2)) ?> dep
                                </div>
                            </td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $bk['booking_status']) ?></span></td>
                            <td class="small">
                                <?php if (!empty($bk['owner_remarks'])): ?>
                                    <div><strong>Owner:</strong> <?= e((string) $bk['owner_remarks']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($bk['cancellation_reason'])): ?>
                                    <div class="text-danger"><strong>Cancelled:</strong> <?= e((string) $bk['cancellation_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (in_array($bk['booking_status'], ['pending', 'confirmed'], true)): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal<?= (int) $bk['booking_id'] ?>">
                                        Cancel
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if (in_array($bk['booking_status'], ['pending', 'confirmed'], true)): ?>
                            <div class="modal fade" id="cancelModal<?= (int) $bk['booking_id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" class="modal-content">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="booking_id" value="<?= (int) $bk['booking_id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title h6 fw-bold">Cancel Booking #<?= (int) $bk['booking_id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <label class="form-label small fw-semibold">Cancellation Reason <span class="text-danger">*</span></label>
                                            <textarea name="cancellation_reason" class="form-control" rows="3" required placeholder="Why are you cancelling this booking?"></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-sm btn-danger">Confirm Cancellation</button>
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
