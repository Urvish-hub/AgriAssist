<?php
/**
 * AgriAssist - Admin Payment Verification & Refund Management (Phase 9)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/PaymentModel.php';

$authUser = requireRole('admin');
$adminId  = (int) $authUser['user_id'];
$model    = new PaymentModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'verify_payment' || $action === 'reject_payment') {
        $decision = $action === 'verify_payment' ? 'verified' : 'rejected';
        $res = $model->moderatePayment(
            (int) ($_POST['payment_id'] ?? 0),
            $adminId,
            $decision,
            (string) ($_POST['verification_remarks'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'moderate_refund') {
        $res = $model->moderateRefund(
            (int) ($_POST['refund_id'] ?? 0),
            $adminId,
            (string) ($_POST['refund_action'] ?? ''),
            (string) ($_POST['admin_remarks'] ?? ''),
            (string) ($_POST['transaction_reference'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$tab = (string) ($_GET['tab'] ?? 'payments');
$filters = [
    'status' => trim((string) ($_GET['status'] ?? '')),
    'method' => trim((string) ($_GET['method'] ?? '')),
    'search' => trim((string) ($_GET['search'] ?? '')),
];
$payments = $model->listAdminPayments($filters);
$refunds  = $model->listAdminRefunds(trim((string) ($_GET['refund_status'] ?? '')));

$pageTitle     = $tab === 'refunds' ? 'Refund Management' : 'Payment Verification';
$activeSection = $tab === 'refunds' ? 'refunds' : 'payment-verification';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => $pageTitle, 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Manual Payment &amp; Refund Management</h1>
        <p class="text-muted small mb-0">Verify manual payment proofs and process farmer refund requests.</p>
    </div>
    <div class="btn-group">
        <a href="<?= e(url('admin/payments/index.php?tab=payments')) ?>" class="btn btn-sm <?= $tab !== 'refunds' ? 'btn-agri' : 'btn-outline-secondary' ?>">Payments</a>
        <a href="<?= e(url('admin/payments/index.php?tab=refunds')) ?>" class="btn btn-sm <?= $tab === 'refunds' ? 'btn-agri' : 'btn-outline-secondary' ?>">Refunds</a>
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

<?php if ($tab !== 'refunds'): ?>
    <div class="agri-card mb-4">
        <div class="agri-card-body">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="tab" value="payments">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="Booking ID, farmer, owner, reference...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <?php foreach (PaymentModel::PAYMENT_STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Method</label>
                    <select name="method" class="form-select form-select-sm">
                        <option value="">All Methods</option>
                        <?php foreach (PaymentModel::METHODS as $m): ?>
                            <option value="<?= e($m) ?>" <?= $filters['method'] === $m ? 'selected' : '' ?>><?= e(strtoupper(str_replace('_', ' ', $m))) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-agri">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="agri-card">
        <?php if (empty($payments)): ?>
            <div class="empty-state py-5">
                <i class="bi bi-cash-stack"></i>
                <div class="fw-semibold text-dark">No payments found.</div>
            </div>
        <?php else: ?>
            <div class="agri-table-wrap">
                <table class="table agri-table align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Booking &amp; Equipment</th>
                            <th>Farmer / Owner</th>
                            <th>Amount</th>
                            <th>Method &amp; Ref</th>
                            <th>Proof</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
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
                                    <div class="small text-muted">Booking #<?= (int) $p['booking_id'] ?> &bull; <?= e((string) $p['payment_date']) ?></div>
                                </td>
                                <td class="small">
                                    <div><strong>F:</strong> <?= e((string) $p['farmer_name']) ?></div>
                                    <div><strong>O:</strong> <?= e((string) $p['owner_name']) ?></div>
                                </td>
                                <td class="fw-semibold">&#8377;<?= e(number_format((float) $p['amount'], 2)) ?></td>
                                <td class="small">
                                    <div class="text-uppercase fw-semibold"><?= e(str_replace('_', ' ', (string) $p['payment_method'])) ?></div>
                                    <div class="text-muted"><?= e((string) ($p['transaction_reference'] ?: 'N/A')) ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($p['proof_image_path'])): ?>
                                        <a href="<?= e(url((string) $p['proof_image_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View</a>
                                    <?php else: ?>
                                        <span class="small text-muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $p['payment_status']) ?></span></td>
                                <td class="text-end">
                                    <?php if (in_array($p['payment_status'], ['pending', 'submitted'], true)): ?>
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="verify_payment">
                                                <input type="hidden" name="payment_id" value="<?= (int) $p['payment_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-success">Verify</button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejPayModal<?= (int) $p['payment_id'] ?>">Reject</button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <?php if (in_array($p['payment_status'], ['pending', 'submitted'], true)): ?>
                                <div class="modal fade" id="rejPayModal<?= (int) $p['payment_id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" class="modal-content">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="reject_payment">
                                            <input type="hidden" name="payment_id" value="<?= (int) $p['payment_id'] ?>">
                                            <div class="modal-header">
                                                <h5 class="modal-title h6 fw-bold">Reject Payment #<?= (int) $p['payment_id'] ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <label class="form-label small fw-semibold">Rejection Remarks <span class="text-danger">*</span></label>
                                                <textarea name="verification_remarks" class="form-control" rows="3" required placeholder="Explain why this payment is rejected..."></textarea>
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
<?php else: ?>
    <div class="agri-card">
        <?php if (empty($refunds)): ?>
            <div class="empty-state py-5">
                <i class="bi bi-arrow-counterclockwise"></i>
                <div class="fw-semibold text-dark">No refund requests found.</div>
            </div>
        <?php else: ?>
            <div class="agri-table-wrap">
                <table class="table agri-table align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Booking &amp; Equipment</th>
                            <th>Farmer</th>
                            <th>Amount</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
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
                                <td>
                                    <div class="fw-semibold"><?= e((string) $r['equipment_name']) ?></div>
                                    <div class="small text-muted">Booking #<?= (int) $r['booking_id'] ?></div>
                                </td>
                                <td><?= e((string) $r['farmer_name']) ?></td>
                                <td class="fw-semibold">&#8377;<?= e(number_format((float) $r['amount'], 2)) ?></td>
                                <td class="small"><?= e((string) $r['refund_reason']) ?></td>
                                <td><span class="agri-badge <?= $rBadge ?> text-capitalize"><?= e((string) $r['status']) ?></span></td>
                                <td class="text-end">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="moderate_refund">
                                                <input type="hidden" name="refund_id" value="<?= (int) $r['refund_id'] ?>">
                                                <input type="hidden" name="refund_action" value="approved">
                                                <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejRefModal<?= (int) $r['refund_id'] ?>">Reject</button>
                                        </div>
                                    <?php elseif ($r['status'] === 'approved'): ?>
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="moderate_refund">
                                            <input type="hidden" name="refund_id" value="<?= (int) $r['refund_id'] ?>">
                                            <input type="hidden" name="refund_action" value="processed">
                                            <button type="submit" class="btn btn-sm btn-agri">Mark Manually Processed</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <?php if ($r['status'] === 'pending'): ?>
                                <div class="modal fade" id="rejRefModal<?= (int) $r['refund_id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" class="modal-content">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="moderate_refund">
                                            <input type="hidden" name="refund_id" value="<?= (int) $r['refund_id'] ?>">
                                            <input type="hidden" name="refund_action" value="rejected">
                                            <div class="modal-header">
                                                <h5 class="modal-title h6 fw-bold">Reject Refund #<?= (int) $r['refund_id'] ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <label class="form-label small fw-semibold">Rejection Remarks <span class="text-danger">*</span></label>
                                                <textarea name="admin_remarks" class="form-control" rows="3" required placeholder="Explain why this refund request is rejected..."></textarea>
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
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
