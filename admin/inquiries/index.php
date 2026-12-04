<?php
/**
 * AgriAssist - Admin All Inquiries Management (Phase 13)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/InquiryModel.php';

$authUser = requireRole('admin');
$model    = new InquiryModel();

$filters = [
    'search'   => trim((string) ($_GET['search'] ?? '')),
    'status'   => trim((string) ($_GET['status'] ?? '')),
    'priority' => trim((string) ($_GET['priority'] ?? '')),
    'category' => trim((string) ($_GET['category'] ?? '')),
];
$inquiries = $model->listAdminInquiries($filters);

$pageTitle     = 'All Inquiries';
$activeSection = $filters['status'] === 'open' ? 'inquiry-assignments' : 'all-inquiries';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Inquiries', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Inquiry Management &amp; Escalations</h1>
    <p class="text-muted small mb-0">Monitor farmer inquiries, assign active approved experts, and handle overdue or escalated requests.</p>
</div>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="INQ #, farmer, subject...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (InquiryModel::STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Priority</label>
                <select name="priority" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (InquiryModel::PRIORITIES as $pr): ?>
                        <option value="<?= e($pr) ?>" <?= $filters['priority'] === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (InquiryModel::CATEGORIES as $c): ?>
                        <option value="<?= e($c) ?>" <?= $filters['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Filter</button>
                <a href="<?= e(url('admin/inquiries/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($inquiries)): ?>
        <div class="empty-state py-5"><i class="bi bi-envelope-open"></i><div class="fw-semibold text-dark">No inquiries found.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Inquiry #</th>
                        <th>Subject &amp; Farmer</th>
                        <th>Assigned Expert</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inquiries as $iq): ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= e((string) ($iq['inquiry_number'] ?: ('#' . $iq['inquiry_id']))) ?>
                                <?php if (!empty($iq['is_escalated'])): ?>
                                    <div><span class="badge bg-danger">Escalated</span></div>
                                <?php endif; ?>
                                <?php if (!empty($iq['is_overdue'])): ?>
                                    <div><span class="badge bg-warning text-dark">Overdue 48h+</span></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $iq['subject']) ?></div>
                                <div class="small text-muted"><?= e((string) $iq['farmer_name']) ?> &bull; <?= e((string) $iq['category']) ?></div>
                            </td>
                            <td><?= e((string) ($iq['expert_name'] ?: 'Unassigned')) ?></td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $iq['priority']) ?></span></td>
                            <td><span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $iq['status'])) ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/inquiries/view.php?id=' . (int) $iq['inquiry_id'])) ?>" class="btn btn-sm btn-agri">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
