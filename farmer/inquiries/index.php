<?php
/**
 * AgriAssist - Farmer Submit & List Inquiries (Phase 13)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/InquiryModel.php';

$authUser = requireRole('farmer');
$farmerId = (int) $authUser['user_id'];
$model    = new InquiryModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $res = $model->createInquiry($farmerId, $_POST, $_FILES['attachment'] ?? []);
    if ($res['success']) {
        $flashSuccess = $res['message'];
    } else {
        $flashError = $res['message'];
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$inquiries    = $model->listFarmerInquiries($farmerId, $statusFilter);

$pageTitle     = 'My Inquiries';
$activeSection = 'my-inquiries';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'My Inquiries', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Farmer Support Inquiries</h1>
    <p class="text-muted small mb-0">Submit agricultural or platform inquiries and track responses from assigned experts.</p>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Submit New Inquiry</h2>
    </div>
    <div class="agri-card-body">
        <form method="POST" enctype="multipart/form-data" class="row g-3">
            <?= csrfField() ?>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" class="form-control" required minlength="5" maxlength="200" placeholder="Short summary of your question">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                    <option value="">Select Category</option>
                    <?php foreach (InquiryModel::CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Priority</label>
                <select name="priority" class="form-select">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Detailed Description <span class="text-danger">*</span></label>
                <textarea name="message" class="form-control" rows="3" required minlength="15" placeholder="Provide complete details so an expert can help..."></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Optional Attachment (JPG/PNG/WEBP/PDF, max 5 MB)</label>
                <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
            </div>
            <div class="col-md-6 d-flex align-items-end justify-content-md-end">
                <button type="submit" class="btn btn-agri">
                    <i class="bi bi-send me-1"></i>Submit Inquiry
                </button>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">My Inquiries</h2>
        <div class="d-flex gap-1">
            <?php foreach (['' => 'All', 'open' => 'Open', 'assigned' => 'Assigned', 'answered' => 'Answered', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $v => $l): ?>
                <a href="<?= e($v === '' ? url('farmer/inquiries/index.php') : url('farmer/inquiries/index.php?status=' . urlencode($v))) ?>"
                   class="btn btn-sm <?= $statusFilter === $v ? 'btn-agri' : 'btn-outline-secondary' ?>"><?= e($l) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if (empty($inquiries)): ?>
        <div class="empty-state py-4"><i class="bi bi-envelope-open"></i><div class="fw-semibold text-dark">No inquiries found.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Inquiry #</th>
                        <th>Subject &amp; Category</th>
                        <th>Assigned Expert</th>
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
                                <div class="small text-muted"><?= e((string) $iq['category']) ?></div>
                            </td>
                            <td><?= e((string) ($iq['expert_name'] ?: 'Awaiting assignment')) ?></td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $iq['priority']) ?></span></td>
                            <td><span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $iq['status'])) ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(url('farmer/inquiries/view.php?id=' . (int) $iq['inquiry_id'])) ?>" class="btn btn-sm btn-outline-primary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
