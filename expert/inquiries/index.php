<?php
/**
 * AgriAssist - Expert Assigned Inquiries (Phase 13)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/InquiryModel.php';

$authUser = requireRole('expert');
$expertId = (int) $authUser['user_id'];
$model    = new InquiryModel();

$status    = trim((string) ($_GET['status'] ?? ''));
$search    = trim((string) ($_GET['search'] ?? ''));
$inquiries = $model->listExpertInquiries($expertId, $status, $search);

$pageTitle = 'Assigned Inquiries';
$activeSection = match ($status) {
    'in_progress' => 'in-progress-inquiries',
    'resolved'    => 'resolved-inquiries',
    default       => 'assigned-inquiries',
};
$breadcrumbs = [
    ['label' => 'Expert', 'href' => url('expert/dashboard.php')],
    ['label' => 'Assigned Inquiries', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Assigned Farmer Inquiries</h1>
    <p class="text-muted small mb-0">Respond to inquiries assigned to your account and track resolution status.</p>
</div>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="INQ #, subject, or farmer...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Assigned</option>
                    <option value="assigned" <?= $status === 'assigned' ? 'selected' : '' ?>>Pending Response (Assigned)</option>
                    <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="awaiting_farmer" <?= $status === 'awaiting_farmer' ? 'selected' : '' ?>>Awaiting Farmer</option>
                    <option value="answered" <?= $status === 'answered' ? 'selected' : '' ?>>Answered</option>
                    <option value="resolved" <?= $status === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Filter</button>
                <a href="<?= e(url('expert/inquiries/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($inquiries)): ?>
        <div class="empty-state py-5"><i class="bi bi-envelope-open"></i><div class="fw-semibold text-dark">No inquiries assigned.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Inquiry #</th>
                        <th>Subject &amp; Farmer</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inquiries as $iq): ?>
                        <tr>
                            <td class="fw-semibold"><?= e((string) ($iq['inquiry_number'] ?: ('#' . $iq['inquiry_id']))) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $iq['subject']) ?></div>
                                <div class="small text-muted"><?= e((string) $iq['farmer_name']) ?> &bull; <?= e((string) $iq['category']) ?></div>
                            </td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $iq['priority']) ?></span></td>
                            <td><span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $iq['status'])) ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(url('expert/inquiries/view.php?id=' . (int) $iq['inquiry_id'])) ?>" class="btn btn-sm btn-agri">Respond</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
