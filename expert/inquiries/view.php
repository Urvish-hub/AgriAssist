<?php
/**
 * AgriAssist - Expert Inquiry Detail & Response (Phase 13)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/InquiryModel.php';

$authUser  = requireRole('expert');
$expertId  = (int) $authUser['user_id'];
$inquiryId = (int) ($_GET['id'] ?? 0);
$model     = new InquiryModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'send_message') {
        $res = $model->addMessage($inquiryId, $expertId, 'expert', (string) ($_POST['message'] ?? ''), $_FILES['attachment'] ?? []);
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'update_status') {
        $res = $model->updateStatus($inquiryId, $expertId, 'expert', (string) ($_POST['status'] ?? ''), (string) ($_POST['remarks'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$inq = $model->getInquiryDetailsForUser($inquiryId, $expertId, 'expert');
if (!$inq) {
    http_response_code(403);
    exit('Access denied. This inquiry is not assigned to your account.');
}

$pageTitle     = (string) ($inq['inquiry_number'] ?: ('Inquiry #' . $inquiryId));
$activeSection = 'assigned-inquiries';
$breadcrumbs   = [
    ['label' => 'Expert', 'href' => url('expert/dashboard.php')],
    ['label' => 'Assigned Inquiries', 'href' => url('expert/inquiries/index.php')],
    ['label' => $pageTitle, 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0"><?= e((string) $inq['subject']) ?></h1>
        <div class="small text-muted"><?= e($pageTitle) ?> &bull; Farmer: <?= e((string) $inq['farmer_name']) ?> &bull; <?= e((string) $inq['category']) ?></div>
    </div>
    <a href="<?= e(url('expert/inquiries/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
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
                <h2 class="h6 fw-bold mb-0">Farmer's Inquiry</h2>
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
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Expert Response &amp; Conversation</h2></div>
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
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="send_message">
                        <textarea name="message" class="form-control mb-2" rows="3" required minlength="2" placeholder="Write your expert guidance or ask for more details..."></textarea>
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <input type="file" name="attachment" class="form-control form-control-sm" style="max-width: 280px;" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            <button type="submit" class="btn btn-sm btn-agri">Send Response</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="agri-card">
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Update Status</h2></div>
            <div class="agri-card-body">
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_status">
                    <select name="status" class="form-select form-select-sm mb-2">
                        <option value="in_progress" <?= $inq['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="awaiting_farmer" <?= $inq['status'] === 'awaiting_farmer' ? 'selected' : '' ?>>Awaiting Farmer Info</option>
                        <option value="answered" <?= $inq['status'] === 'answered' ? 'selected' : '' ?>>Answered</option>
                        <option value="resolved" <?= $inq['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                    </select>
                    <input type="text" name="remarks" class="form-control form-control-sm mb-2" placeholder="Resolution / status notes">
                    <button type="submit" class="btn btn-sm btn-agri w-100">Update Status</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
