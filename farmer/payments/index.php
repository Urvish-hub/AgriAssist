<?php
/**
 * AgriAssist - Farmer Manual Payments & Refund Requests (Phase 9)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/PaymentModel.php';

$authUser = requireRole('farmer');
$farmerId = (int) $authUser['user_id'];
$model    = new PaymentModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'submit_payment') {
        $res = $model->submitPayment(
            (int) ($_POST['booking_id'] ?? 0),
            $farmerId,
            $_POST,
            $_FILES['proof_image'] ?? []
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'request_refund') {
        $res = $model->requestRefund(
            (int) ($_POST['payment_id'] ?? 0),
            $farmerId,
            (float) ($_POST['refund_amount'] ?? 0),
            (string) ($_POST['refund_reason'] ?? ''),
            (string) ($_POST['refund_method'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$payableBookings = $model->listFarmerPayableBookings($farmerId);
$payments        = $model->listFarmerPayments($farmerId);
$refunds         = $model->listFarmerRefunds($farmerId);

$pageTitle     = 'Payments & Refunds';
$activeSection = 'submit-payment';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'Payments & Refunds', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Manual Payments &amp; Refund Requests</h1>
        <p class="text-muted small mb-0">Submit manual payment records (Cash, UPI, Bank Transfer) for confirmed bookings and track admin verification.</p>
    </div>
    <a href="<?= e(url('farmer/bookings/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-calendar2-check me-1"></i>My Bookings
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

<!-- Submit Payment Form -->
<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Submit Manual Payment</h2>
    </div>
    <div class="agri-card-body">
        <?php if (empty($payableBookings)): ?>
            <div class="text-muted small">No confirmed or completed bookings are currently awaiting payment submission.</div>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data" class="row g-3" id="submitPaymentForm">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="submit_payment">

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Select Booking <span class="text-danger">*</span></label>
                    <select name="booking_id" id="payBookingSelect" class="form-select" required>
                        <option value="">Choose a confirmed booking...</option>
                        <?php foreach ($payableBookings as $pb): ?>
                            <option value="<?= (int) $pb['booking_id'] ?>" data-amount="<?= e(number_format((float) $pb['total_amount'], 2, '.', '')) ?>">
                                #<?= (int) $pb['booking_id'] ?> &mdash; <?= e((string) $pb['equipment_name']) ?> (<?= e((string) $pb['start_date']) ?> to <?= e((string) $pb['end_date']) ?>) &mdash; &#8377;<?= e(number_format((float) $pb['total_amount'], 2)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Amount (&#8377;) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="amount" id="payAmountInput" class="form-control" readonly required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Payment Date <span class="text-danger">*</span></label>
                    <input type="date" name="payment_date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Payment Method <span class="text-danger">*</span></label>
                    <select name="payment_method" id="payMethodSelect" class="form-select" required>
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="bank_transfer">Bank Transfer</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Transaction / Reference No.</label>
                    <input type="text" name="transaction_reference" id="payTxRef" class="form-control" maxlength="120" placeholder="Required for UPI / Bank Transfer">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Payment Proof (Optional JPG/PNG/WEBP, max 5 MB)</label>
                    <input type="file" name="proof_image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-agri">
                        <i class="bi bi-cash-coin me-1"></i>Submit Payment for Admin Verification
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Payment History -->
<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Payment History</h2>
    </div>
    <?php if (empty($payments)): ?>
        <div class="empty-state py-4">
            <i class="bi bi-cash-stack"></i>
            <div class="fw-semibold text-dark">No payment submissions yet.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Booking &amp; Equipment</th>
                        <th>Amount</th>
                        <th>Method &amp; Ref</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <?php
                        $badge = match ($p['payment_status']) {
                            'verified'  => 'agri-badge-success',
                            'submitted', 'pending' => 'agri-badge-warning',
                            'rejected'  => 'agri-badge-danger',
                            default     => 'agri-badge-neutral',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $p['payment_id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $p['equipment_name']) ?></div>
                                <div class="small text-muted">Booking #<?= (int) $p['booking_id'] ?> &bull; <?= e((string) $p['payment_date']) ?></div>
                            </td>
                            <td class="fw-semibold">&#8377;<?= e(number_format((float) $p['amount'], 2)) ?></td>
                            <td>
                                <div class="text-uppercase small fw-semibold"><?= e(str_replace('_', ' ', (string) $p['payment_method'])) ?></div>
                                <div class="small text-muted"><?= e((string) ($p['transaction_reference'] ?: 'N/A')) ?></div>
                            </td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $p['payment_status']) ?></span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('farmer/payments/view.php?id=' . (int) $p['payment_id'])) ?>" class="btn btn-sm btn-outline-secondary">Details</a>
                                    <?php if ($p['payment_status'] === 'verified' && empty($p['refund_status'])): ?>
                                        <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#refModal<?= (int) $p['payment_id'] ?>">
                                            Request Refund
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <?php if ($p['payment_status'] === 'verified' && empty($p['refund_status'])): ?>
                            <div class="modal fade" id="refModal<?= (int) $p['payment_id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" class="modal-content">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="request_refund">
                                        <input type="hidden" name="payment_id" value="<?= (int) $p['payment_id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title h6 fw-bold">Request Refund &mdash; Payment #<?= (int) $p['payment_id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Refund Amount (Max &#8377;<?= e(number_format((float) $p['amount'], 2)) ?>)</label>
                                                <input type="number" step="0.01" min="1" max="<?= e(number_format((float) $p['amount'], 2, '.', '')) ?>"
                                                       name="refund_amount" class="form-control" value="<?= e(number_format((float) $p['amount'], 2, '.', '')) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Preferred Refund Method</label>
                                                <select name="refund_method" class="form-select">
                                                    <option value="cash">Cash</option>
                                                    <option value="upi">UPI</option>
                                                    <option value="bank_transfer">Bank Transfer</option>
                                                </select>
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label small fw-semibold">Reason <span class="text-danger">*</span></label>
                                                <textarea name="refund_reason" class="form-control" rows="3" required minlength="5" placeholder="Explain why you are requesting a refund..."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-sm btn-warning">Submit Refund Request</button>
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

<!-- Refund Requests -->
<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">My Refund Requests</h2>
    </div>
    <?php if (empty($refunds)): ?>
        <div class="empty-state py-4">
            <i class="bi bi-arrow-counterclockwise"></i>
            <div class="fw-semibold text-dark">No refund requests submitted.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipment</th>
                        <th>Amount</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Admin Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($refunds as $r): ?>
                        <?php
                        $rBadge = match ($r['status']) {
                            'processed', 'verified', 'approved' => 'agri-badge-success',
                            'pending'                           => 'agri-badge-warning',
                            default                             => 'agri-badge-danger',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $r['refund_id'] ?></td>
                            <td><?= e((string) $r['equipment_name']) ?> (Booking #<?= (int) $r['booking_id'] ?>)</td>
                            <td class="fw-semibold">&#8377;<?= e(number_format((float) $r['amount'], 2)) ?></td>
                            <td class="small"><?= e((string) $r['refund_reason']) ?></td>
                            <td><span class="agri-badge <?= $rBadge ?> text-capitalize"><?= e((string) $r['status']) ?></span></td>
                            <td class="small text-muted"><?= e((string) ($r['admin_remarks'] ?: 'Pending review')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('payBookingSelect');
    const amt = document.getElementById('payAmountInput');
    const methodSel = document.getElementById('payMethodSelect');
    const txRef = document.getElementById('payTxRef');
    if (sel && amt) {
        sel.addEventListener('change', () => {
            const opt = sel.options[sel.selectedIndex];
            amt.value = opt ? (opt.getAttribute('data-amount') || '') : '';
        });
    }
    if (methodSel && txRef) {
        methodSel.addEventListener('change', () => {
            txRef.required = methodSel.value !== 'cash';
        });
    }
});
</script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
