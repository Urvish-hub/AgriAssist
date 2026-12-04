<?php
/**
 * AgriAssist - Farmer Payment Details & Status History (Phase 9)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/PaymentModel.php';

$authUser  = requireRole('farmer');
$farmerId  = (int) $authUser['user_id'];
$paymentId = (int) ($_GET['id'] ?? 0);

$model = new PaymentModel();
$pay   = $model->getPaymentDetailsForUser($paymentId, $farmerId, 'farmer');

if (!$pay) {
    http_response_code(404);
    exit('Payment record not found or access denied.');
}

$pageTitle     = 'Payment #' . $paymentId;
$activeSection = 'payment-history';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'Payments', 'href' => url('farmer/payments/index.php')],
    ['label' => 'Payment #' . $paymentId, 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Payment #<?= (int) $pay['payment_id'] ?></h1>
        <p class="text-muted small mb-0">Equipment: <?= e((string) $pay['equipment_name']) ?> &bull; Booking #<?= (int) $pay['booking_id'] ?></p>
    </div>
    <a href="<?= e(url('farmer/payments/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Payments
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="agri-card h-100">
            <div class="agri-card-header">
                <h2 class="h6 fw-bold mb-0">Payment Summary</h2>
                <span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $pay['payment_status']) ?></span>
            </div>
            <div class="agri-card-body">
                <div class="row g-3 small">
                    <div class="col-sm-6"><strong>Amount Paid:</strong> &#8377;<?= e(number_format((float) $pay['amount'], 2)) ?></div>
                    <div class="col-sm-6"><strong>Method:</strong> <?= e(strtoupper(str_replace('_', ' ', (string) $pay['payment_method']))) ?></div>
                    <div class="col-sm-6"><strong>Reference No:</strong> <?= e((string) ($pay['transaction_reference'] ?: 'N/A')) ?></div>
                    <div class="col-sm-6"><strong>Payment Date:</strong> <?= e((string) $pay['payment_date']) ?></div>
                    <div class="col-sm-6"><strong>Equipment Owner:</strong> <?= e((string) $pay['owner_name']) ?></div>
                    <div class="col-sm-6"><strong>Booking Dates:</strong> <?= e((string) $pay['start_date']) ?> to <?= e((string) $pay['end_date']) ?></div>
                    <?php if (!empty($pay['verification_remarks'])): ?>
                        <div class="col-12"><strong>Admin Remarks:</strong> <?= e((string) $pay['verification_remarks']) ?></div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($pay['proof_image_path'])): ?>
                    <hr>
                    <h3 class="h6 fw-bold mb-2">Uploaded Payment Proof</h3>
                    <img src="<?= e(url((string) $pay['proof_image_path'])) ?>" alt="Payment Proof" class="img-fluid rounded border" style="max-height: 360px;">
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="agri-card h-100">
            <div class="agri-card-header">
                <h2 class="h6 fw-bold mb-0">Verification History</h2>
            </div>
            <div class="agri-card-body small">
                <?php if (empty($pay['history'])): ?>
                    <div class="text-muted">No status updates recorded.</div>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($pay['history'] as $h): ?>
                            <div class="p-2 border rounded bg-light">
                                <div class="d-flex justify-content-between">
                                    <strong class="text-capitalize"><?= e((string) $h['new_status']) ?></strong>
                                    <span class="text-muted"><?= e((string) $h['changed_at']) ?></span>
                                </div>
                                <div class="text-muted">By <?= e((string) $h['changed_by_name']) ?></div>
                                <?php if (!empty($h['remarks'])): ?>
                                    <div><?= e((string) $h['remarks']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
