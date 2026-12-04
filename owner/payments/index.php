<?php
/**
 * AgriAssist - Owner Booking Payments & Refund Status (Read-Only) (Phase 9)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/PaymentModel.php';

$authUser = requireRole('owner');
$ownerId  = (int) $authUser['user_id'];
$model    = new PaymentModel();

$payments = $model->listOwnerPayments($ownerId);
$refunds  = $model->listOwnerRefunds($ownerId);

$pageTitle     = 'Booking Payments';
$activeSection = 'payment-status';
$breadcrumbs   = [
    ['label' => 'Owner', 'href' => url('owner/dashboard.php')],
    ['label' => 'Payments', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Booking Payments &amp; Refund Status</h1>
    <p class="text-muted small mb-0">View farmer payment submissions and admin verification statuses for your equipment bookings.</p>
</div>

<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Payments for My Equipment</h2>
    </div>
    <?php if (empty($payments)): ?>
        <div class="empty-state py-4">
            <i class="bi bi-cash-stack"></i>
            <div class="fw-semibold text-dark">No payment records found yet.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipment &amp; Booking</th>
                        <th>Farmer</th>
                        <th>Amount</th>
                        <th>Method &amp; Ref</th>
                        <th>Verification Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <?php
                        $badge = match ($p['payment_status']) {
                            'verified'             => 'agri-badge-success',
                            'submitted', 'pending' => 'agri-badge-warning',
                            'rejected'             => 'agri-badge-danger',
                            default                => 'agri-badge-neutral',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $p['payment_id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $p['equipment_name']) ?></div>
                                <div class="small text-muted">Booking #<?= (int) $p['booking_id'] ?> (<?= e((string) $p['start_date']) ?> &ndash; <?= e((string) $p['end_date']) ?>)</div>
                            </td>
                            <td><?= e((string) $p['farmer_name']) ?></td>
                            <td class="fw-semibold">&#8377;<?= e(number_format((float) $p['amount'], 2)) ?></td>
                            <td>
                                <div class="text-uppercase small fw-semibold"><?= e(str_replace('_', ' ', (string) $p['payment_method'])) ?></div>
                                <div class="small text-muted"><?= e((string) ($p['transaction_reference'] ?: 'N/A')) ?></div>
                            </td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $p['payment_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Relevant Refund Statuses</h2>
    </div>
    <?php if (empty($refunds)): ?>
        <div class="empty-state py-4">
            <i class="bi bi-arrow-counterclockwise"></i>
            <div class="fw-semibold text-dark">No refund requests for your bookings.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipment</th>
                        <th>Farmer</th>
                        <th>Amount</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($refunds as $r): ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $r['refund_id'] ?></td>
                            <td><?= e((string) $r['equipment_name']) ?> (Booking #<?= (int) $r['booking_id'] ?>)</td>
                            <td><?= e((string) $r['farmer_name']) ?></td>
                            <td class="fw-semibold">&#8377;<?= e(number_format((float) $r['amount'], 2)) ?></td>
                            <td class="small"><?= e((string) $r['refund_reason']) ?></td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $r['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
