<?php
/**
 * AgriAssist - Admin Inquiry Detail, Assignment & Escalation (Phase 13)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/InquiryModel.php';

$authUser  = requireRole('admin');
$adminId   = (int) $authUser['user_id'];
$inquiryId = (int) ($_GET['id'] ?? 0);
$model     = new InquiryModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'assign_expert') {
        $res = $model->assignExpert($inquiryId, (int) ($_POST['expert_id'] ?? 0), $adminId, (string) ($_POST['remarks'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'escalate') {
        $res = $model->escalateInquiry($inquiryId, $adminId, (string) ($_POST['priority'] ?? 'urgent'), (string) ($_POST['admin_remarks'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'update_status') {
        $res = $model->updateStatus($inquiryId, $adminId, 'admin', (string) ($_POST['status'] ?? ''), (string) ($_POST['admin_remarks'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'send_message') {
        $res = $model->addMessage($inquiryId, $adminId, 'admin', (string) ($_POST['message'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$inq     = $model->getInquiryDetailsForUser($inquiryId, $adminId, 'admin');
$experts = $model->getEligibleExperts();
if (!$inq) {
    http_response_code(404);
    exit('Inquiry not found.');
}

$pageTitle     = (string) ($inq['inquiry_number'] ?: ('Inquiry #' . $inquiryId));
$activeSection = 'all-inquiries';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Inquiries', 'href' => url('admin/inquiries/index.php')],
    ['label' => $pageTitle, 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0"><?= e((string) $inq['subject']) ?></h1>
        <div class="small text-muted"><?= e($pageTitle) ?> &bull; Farmer: <?= e((string) $inq['farmer_name']) ?> &bull; <?= e((string) $inq['category']) ?></div>
    </div>
    <a href="<?= e(url('admin/inquiries/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="agri-card mb-4">
            <div class="agri-card-header">
                <h2 class="h6 fw-bold mb-0">Inquiry Details</h2>
                <span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $inq['status'])) ?></span>
            </div>
            <div class="agri-card-body">
                <p class="mb-2"><?= nl2br(e((string) $inq['message'])) ?></p>
                <?php if (!empty($inq['attachment_path'])): ?>
                    <a href="<?= e(url((string) $inq['attachment_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View Attachment</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="agri-card">
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Conversation History</h2></div>
            <div class="agri-card-body">
                <div class="d-grid gap-2 mb-3">
                    <?php foreach ($inq['messages'] as $m): ?>
                        <div class="p-3 border rounded bg-light small">
                            <div class="d-flex justify-content-between mb-1">
                                <strong><?= e((string) $m['sender_name']) ?> (<?= e(ucfirst((string) $m['sender_role'])) ?>)</strong>
                                <span class="text-muted"><?= e((string) $m['created_at']) ?></span>
                            </div>
                            <div><?= nl2br(e((string) $m['reply_message'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($inq['status'] !== 'closed'): ?>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="send_message">
                        <textarea name="message" class="form-control mb-2" rows="2" required placeholder="Post an admin note or message..."></textarea>
                        <button type="submit" class="btn btn-sm btn-agri">Send Message</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-grid gap-4 align-content-start">
        <div class="agri-card">
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Assign / Reassign Expert</h2></div>
            <div class="agri-card-body">
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="assign_expert">
                    <div class="mb-2">
                        <select name="expert_id" class="form-select form-select-sm" required>
                            <option value="">Select Approved Expert...</option>
                            <?php foreach ($experts as $ex): ?>
                                <option value="<?= (int) $ex['user_id'] ?>" <?= (int) ($inq['assigned_expert_id'] ?? 0) === (int) $ex['user_id'] ? 'selected' : '' ?>>
                                    <?= e((string) $ex['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Assignment remarks (optional)">
                    </div>
                    <button type="submit" class="btn btn-sm btn-agri w-100">Assign Expert</button>
                </form>
            </div>
        </div>

        <div class="agri-card">
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Priority &amp; Status</h2></div>
            <div class="agri-card-body">
                <form method="POST" class="mb-3">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="escalate">
                    <label class="form-label small fw-semibold">Escalate Priority</label>
                    <select name="priority" class="form-select form-select-sm mb-2">
                        <?php foreach (InquiryModel::PRIORITIES as $pr): ?>
                            <option value="<?= e($pr) ?>" <?= $inq['priority'] === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="admin_remarks" class="form-control form-control-sm mb-2" value="<?= e((string) ($inq['admin_remarks'] ?? '')) ?>" placeholder="Internal admin remarks">
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100">Escalate / Save Remarks</button>
                </form>

                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_status">
                    <label class="form-label small fw-semibold">Change Status</label>
                    <select name="status" class="form-select form-select-sm mb-2">
                        <?php foreach (InquiryModel::STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $inq['status'] === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-secondary w-100">Update Status</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
