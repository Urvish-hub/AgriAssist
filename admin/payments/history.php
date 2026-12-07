<?php
/**
 * AgriAssist - Admin Read-Only Payment History
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/PaymentModel.php';

$authUser = requireRole('admin');
$adminId  = (int) $authUser['user_id'];
$model    = new PaymentModel();

$filters = [
    'search'    => trim((string) ($_GET['search'] ?? '')),
    'status'    => trim((string) ($_GET['status'] ?? '')),
    'method'    => trim((string) ($_GET['method'] ?? '')),
    'date_from' => trim((string) ($_GET['date_from'] ?? '')),
    'date_to'   => trim((string) ($_GET['date_to'] ?? '')),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $model->listAdminPaymentHistory($filters, $page, 15);

$detailId  = (int) ($_GET['view'] ?? 0);
$payDetail = $detailId > 0 ? $model->getPaymentDetailsForUser($detailId, $adminId, 'admin') : null;

$pageTitle     = 'Payment History';
$activeSection = 'payment-history';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Payments', 'href' => url('admin/payments/index.php?tab=payments')],
    ['label' => 'Payment History', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Payment History (Read-Only Audit)</h1>
        <p class="text-muted small mb-0">Monitor all manual Cash, UPI, and Bank Transfer payment records, verification dates, and remarks.</p>
    </div>
    <a href="<?= e(url('admin/payments/index.php?tab=payments')) ?>" class="btn btn-sm btn-agri">Go to Payment Verification</a>
</div>

<?php if ($payDetail): ?>
    <div class="agri-card mb-4 border-success">
        <div class="agri-card-header">
            <h2 class="h6 fw-bold mb-0">Payment #<?= (int) $payDetail['payment_id'] ?> &mdash; Full Details</h2>
            <a href="<?= e(url('admin/payments/history.php')) ?>" class="btn btn-sm btn-outline-secondary">Close Details</a>
        </div>
        <div class="agri-card-body">
            <div class="row g-3 small mb-3">
                <div class="col-md-4"><strong>Booking:</strong> #<?= (int) $payDetail['booking_id'] ?> (<?= e((string) $payDetail['equipment_name']) ?>)</div>
                <div class="col-md-4"><strong>Farmer:</strong> <?= e((string) $payDetail['farmer_name']) ?></div>
                <div class="col-md-4"><strong>Owner:</strong> <?= e((string) $payDetail['owner_name']) ?></div>
                <div class="col-md-4"><strong>Amount:</strong> &#8377;<?= e(number_format((float) $payDetail['amount'], 2)) ?></div>
                <div class="col-md-4"><strong>Method:</strong> <?= e(strtoupper(str_replace('_', ' ', (string) $payDetail['payment_method']))) ?></div>
                <div class="col-md-4"><strong>Reference:</strong> <?= e((string) ($payDetail['transaction_reference'] ?: 'N/A')) ?></div>
                <div class="col-md-4"><strong>Payment Date:</strong> <?= e((string) $payDetail['payment_date']) ?></div>
                <div class="col-md-4"><strong>Submitted At:</strong> <?= e((string) ($payDetail['submitted_at'] ?: $payDetail['created_at'])) ?></div>
                <div class="col-md-4"><strong>Verified At:</strong> <?= e((string) ($payDetail['verified_at'] ?: 'Not verified')) ?></div>
                <div class="col-md-4"><strong>Status:</strong> <span class="text-capitalize fw-bold"><?= e((string) $payDetail['payment_status']) ?></span></div>
                <div class="col-md-8"><strong>Admin Remarks:</strong> <?= e((string) ($payDetail['verification_remarks'] ?: '—')) ?></div>
            </div>
            <?php if (!empty($payDetail['proof_image_path'])): ?>
                <div class="mb-3">
                    <a href="<?= e(url((string) $payDetail['proof_image_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View Payment Proof</a>
                </div>
            <?php endif; ?>
            <?php if (!empty($payDetail['history'])): ?>
                <h3 class="h6 fw-bold mb-2">Status History</h3>
                <div class="d-grid gap-2 small">
                    <?php foreach ($payDetail['history'] as $h): ?>
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between">
                                <strong class="text-capitalize"><?= e((string) $h['new_status']) ?></strong>
                                <span class="text-muted"><?= e((string) $h['changed_at']) ?></span>
                            </div>
                            <div class="text-muted">By <?= e((string) $h['changed_by_name']) ?><?= !empty($h['remarks']) ? ' &mdash; ' . e((string) $h['remarks']) : '' ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="Ref #, farmer, booking #...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <?php foreach (PaymentModel::PAYMENT_STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Method</label>
                <select name="method" class="form-select form-select-sm">
                    <option value="">All Methods</option>
                    <?php foreach (PaymentModel::METHODS as $m): ?>
                        <option value="<?= e($m) ?>" <?= $filters['method'] === $m ? 'selected' : '' ?>><?= e(strtoupper(str_replace('_', ' ', $m))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-sm btn-agri">Go</button>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Payment Records (<?= (int) $data['total'] ?>)</h2>
    </div>
    <?php if (empty($data['rows'])): ?>
        <div class="empty-state py-5"><i class="bi bi-cash-stack"></i><div class="fw-semibold text-dark">No payment history records found.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Booking &amp; Farmer</th>
                        <th>Method &amp; Ref</th>
                        <th>Amount</th>
                        <th>Submitted</th>
                        <th>Verified</th>
                        <th>Status</th>
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['rows'] as $p): ?>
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
                            <td class="small">
                                <div class="fw-semibold">Booking #<?= (int) $p['booking_id'] ?> &mdash; <?= e((string) $p['equipment_name']) ?></div>
                                <div class="text-muted"><?= e((string) $p['farmer_name']) ?></div>
                            </td>
                            <td class="small">
                                <div class="text-uppercase fw-semibold"><?= e(str_replace('_', ' ', (string) $p['payment_method'])) ?></div>
                                <div class="text-muted"><?= e((string) ($p['transaction_reference'] ?: 'N/A')) ?></div>
                            </td>
                            <td class="fw-semibold">&#8377;<?= e(number_format((float) $p['amount'], 2)) ?></td>
                            <td class="small text-muted"><?= e((string) ($p['submitted_at'] ?: $p['payment_date'])) ?></td>
                            <td class="small text-muted"><?= e((string) ($p['verified_at'] ?: '—')) ?></td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $p['payment_status']) ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/payments/history.php?' . http_build_query(array_merge($filters, ['page' => $page, 'view' => (int) $p['payment_id']])))) ?>" class="btn btn-sm btn-agri-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($data['total_pages'] > 1): ?>
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <span class="small text-muted">Page <?= (int) $data['page'] ?> of <?= (int) $data['total_pages'] ?></span>
                <ul class="pagination pagination-sm agri-pagination mb-0">
                    <?php for ($p = 1; $p <= $data['total_pages']; $p++): ?>
                        <li class="page-item <?= $p === $data['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(http_build_query(array_merge($filters, ['page' => $p]))) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
