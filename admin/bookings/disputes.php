<?php
/**
 * AgriAssist - Admin Booking Disputes Management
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
    if (($_POST['action'] ?? '') === 'update_dispute') {
        $res = $model->updateDisputeStatus(
            (int) ($_POST['dispute_id'] ?? 0),
            $adminId,
            (string) ($_POST['status'] ?? ''),
            (string) ($_POST['admin_remarks'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$filters = [
    'search'    => trim((string) ($_GET['search'] ?? '')),
    'status'    => trim((string) ($_GET['status'] ?? '')),
    'date_from' => trim((string) ($_GET['date_from'] ?? '')),
    'date_to'   => trim((string) ($_GET['date_to'] ?? '')),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $model->listAdminDisputes($filters, $page, 10);

$viewId     = (int) ($_GET['view'] ?? 0);
$viewDetail = $viewId > 0 ? $model->getDisputeDetails($viewId) : null;

$pageTitle     = 'Booking Disputes';
$activeSection = 'disputes';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Bookings', 'href' => url('admin/bookings/index.php')],
    ['label' => 'Disputes', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Booking Disputes Management</h1>
        <p class="text-muted small mb-0">Review farmer and owner booking disputes, record remarks, and track resolution history.</p>
    </div>
    <a href="<?= e(url('admin/bookings/index.php')) ?>" class="btn btn-sm btn-outline-secondary">All Bookings</a>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if ($viewDetail): ?>
    <div class="agri-card mb-4 border-primary">
        <div class="agri-card-header">
            <h2 class="h6 fw-bold mb-0">Dispute #<?= (int) $viewDetail['dispute_id'] ?> &mdash; Booking #<?= (int) $viewDetail['booking_id'] ?></h2>
            <a href="<?= e(url('admin/bookings/disputes.php')) ?>" class="btn btn-sm btn-outline-secondary">Close Details</a>
        </div>
        <div class="agri-card-body">
            <div class="row g-3 small mb-3">
                <div class="col-md-4"><strong>Equipment:</strong> <?= e((string) $viewDetail['equipment_name']) ?></div>
                <div class="col-md-4"><strong>Farmer:</strong> <?= e((string) $viewDetail['farmer_name']) ?></div>
                <div class="col-md-4"><strong>Owner:</strong> <?= e((string) $viewDetail['owner_name']) ?></div>
                <div class="col-md-4"><strong>Raised By:</strong> <?= e((string) $viewDetail['raised_by_name']) ?></div>
                <div class="col-md-4"><strong>Booking Dates:</strong> <?= e((string) $viewDetail['start_date']) ?> to <?= e((string) $viewDetail['end_date']) ?></div>
                <div class="col-md-4"><strong>Status:</strong> <span class="text-capitalize fw-bold"><?= e(str_replace('_', ' ', (string) $viewDetail['status'])) ?></span></div>
                <div class="col-12"><strong>Reason:</strong> <?= e((string) $viewDetail['reason']) ?></div>
                <div class="col-12"><strong>Description:</strong> <?= nl2br(e((string) $viewDetail['description'])) ?></div>
            </div>

            <form method="POST" class="row g-2 align-items-end border-top pt-3 mb-3">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_dispute">
                <input type="hidden" name="dispute_id" value="<?= (int) $viewDetail['dispute_id'] ?>">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Update Status</label>
                    <select name="status" class="form-select form-select-sm" required>
                        <?php foreach (['open' => 'Open', 'under_review' => 'Under Review', 'resolved' => 'Resolved', 'rejected' => 'Rejected'] as $sv => $sl): ?>
                            <option value="<?= e($sv) ?>" <?= $viewDetail['status'] === $sv ? 'selected' : '' ?>><?= e($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label small fw-semibold">Admin Remarks</label>
                    <input type="text" name="admin_remarks" class="form-control form-control-sm" value="<?= e((string) ($viewDetail['admin_remarks'] ?? '')) ?>" placeholder="Required when resolving or rejecting...">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-agri">Save Decision</button>
                </div>
            </form>

            <h3 class="h6 fw-bold mb-2">Status History</h3>
            <?php if (empty($viewDetail['history'])): ?>
                <div class="small text-muted">No status updates recorded yet.</div>
            <?php else: ?>
                <div class="d-grid gap-2 small">
                    <?php foreach ($viewDetail['history'] as $h): ?>
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between">
                                <strong class="text-capitalize"><?= e(str_replace('_', ' ', (string) $h['new_status'])) ?></strong>
                                <span class="text-muted"><?= e((string) $h['created_at']) ?></span>
                            </div>
                            <div class="text-muted">By <?= e((string) $h['changed_by_name']) ?></div>
                            <?php if (!empty($h['remarks'])): ?><div><?= e((string) $h['remarks']) ?></div><?php endif; ?>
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
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="Booking #, farmer, owner, equipment, reason...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="open" <?= $filters['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                    <option value="under_review" <?= $filters['status'] === 'under_review' ? 'selected' : '' ?>>Under Review</option>
                    <option value="resolved" <?= $filters['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                    <option value="rejected" <?= $filters['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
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
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Filter</button>
                <a href="<?= e(url('admin/bookings/disputes.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Submitted Disputes (<?= (int) $data['total'] ?>)</h2>
    </div>
    <?php if (empty($data['rows'])): ?>
        <div class="empty-state py-5">
            <i class="bi bi-shield-check"></i>
            <div class="fw-semibold text-dark">No booking disputes found.</div>
            <div class="small text-muted">Submitted farmer or owner disputes will appear here for Admin review.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Booking #</th>
                        <th>Equipment</th>
                        <th>Farmer / Owner</th>
                        <th>Dispute Reason</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['rows'] as $d): ?>
                        <?php
                        $badge = match ($d['status']) {
                            'resolved'     => 'agri-badge-success',
                            'under_review' => 'agri-badge-warning',
                            'rejected'     => 'agri-badge-danger',
                            default        => 'agri-badge-neutral',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $d['booking_id'] ?></td>
                            <td><?= e((string) $d['equipment_name']) ?></td>
                            <td class="small">
                                <div><strong>F:</strong> <?= e((string) $d['farmer_name']) ?></div>
                                <div><strong>O:</strong> <?= e((string) $d['owner_name']) ?></div>
                            </td>
                            <td class="small"><?= e((string) $d['reason']) ?></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime((string) $d['created_at']))) ?></td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e(str_replace('_', ' ', (string) $d['status'])) ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/bookings/disputes.php?view=' . (int) $d['dispute_id'])) ?>" class="btn btn-sm btn-agri-outline">Review</a>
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
