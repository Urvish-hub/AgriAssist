<?php
/**
 * AgriAssist - Farmer Inquiry Detail & Conversation (Phase 13)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/InquiryModel.php';

$authUser  = requireRole('farmer');
$farmerId  = (int) $authUser['user_id'];
$inquiryId = (int) ($_GET['id'] ?? 0);
$model     = new InquiryModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'send_message') {
        $res = $model->addMessage($inquiryId, $farmerId, 'farmer', (string) ($_POST['message'] ?? ''), $_FILES['attachment'] ?? []);
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'close_inquiry') {
        $res = $model->updateStatus($inquiryId, $farmerId, 'farmer', 'closed', 'Closed by farmer.');
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$inq = $model->getInquiryDetailsForUser($inquiryId, $farmerId, 'farmer');
if (!$inq) {
    http_response_code(404);
    exit('Inquiry not found or access denied.');
}

$pageTitle     = (string) ($inq['inquiry_number'] ?: ('Inquiry #' . $inquiryId));
$activeSection = 'my-inquiries';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'My Inquiries', 'href' => url('farmer/inquiries/index.php')],
    ['label' => $pageTitle, 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <span class="agri-badge agri-badge-success mb-1 text-capitalize"><?= e(str_replace('_', ' ', (string) $inq['status'])) ?></span>
        <h1 class="h4 fw-bold mb-0"><?= e((string) $inq['subject']) ?></h1>
        <div class="small text-muted"><?= e($pageTitle) ?> &bull; <?= e((string) $inq['category']) ?> &bull; Priority: <strong class="text-capitalize"><?= e((string) $inq['priority']) ?></strong></div>
    </div>
    <div class="d-flex gap-2">
        <?php if (in_array($inq['status'], ['answered', 'resolved'], true)): ?>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="close_inquiry">
                <button type="submit" class="btn btn-sm btn-outline-success">Close Inquiry</button>
            </form>
        <?php endif; ?>
        <a href="<?= e(url('farmer/inquiries/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>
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
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Original Inquiry</h2></div>
            <div class="agri-card-body">
                <p class="mb-2"><?= nl2br(e((string) $inq['message'])) ?></p>
                <?php if (!empty($inq['attachment_path'])): ?>
                    <a href="<?= e(url((string) $inq['attachment_path'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View Attachment</a>
                <?php endif; ?>
                <?php if (!empty($inq['admin_remarks'])): ?>
                    <div class="alert alert-info small mt-3 mb-0"><strong>Admin Remarks:</strong> <?= e((string) $inq['admin_remarks']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="agri-card">
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Conversation</h2></div>
            <div class="agri-card-body">
                <?php if (empty($inq['messages'])): ?>
                    <div class="text-muted small mb-3">No replies yet.</div>
                <?php else: ?>
                    <div class="d-grid gap-2 mb-3">
                        <?php foreach ($inq['messages'] as $m): ?>
                            <div class="p-3 border rounded bg-light small">
                                <div class="d-flex justify-content-between mb-1">
                                    <strong><?= e((string) $m['sender_name']) ?> (<?= e(ucfirst((string) $m['sender_role'])) ?>)</strong>
                                    <span class="text-muted"><?= e((string) $m['created_at']) ?></span>
                                </div>
                                <div><?= nl2br(e((string) $m['reply_message'])) ?></div>
                                <?php if (!empty($m['attachment_path'])): ?>
                                    <a href="<?= e(url((string) $m['attachment_path'])) ?>" target="_blank" class="small text-decoration-none">View Attachment</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($inq['status'] !== 'closed'): ?>
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="send_message">
                        <textarea name="message" class="form-control mb-2" rows="3" required minlength="2" placeholder="Write a reply..."></textarea>
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <input type="file" name="attachment" class="form-control form-control-sm" style="max-width: 280px;" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            <button type="submit" class="btn btn-sm btn-agri">Send Reply</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="agri-card mb-4">
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Assigned Expert</h2></div>
            <div class="agri-card-body small">
                <?php if (!empty($inq['expert_name'])): ?>
                    <div class="fw-bold"><?= e((string) $inq['expert_name']) ?></div>
                    <div class="text-muted"><?= e((string) $inq['expert_email']) ?></div>
                    <div class="text-muted mt-1">Assigned: <?= e((string) $inq['assigned_at']) ?></div>
                <?php else: ?>
                    <div class="text-muted">Not assigned yet. An administrator will assign an expert shortly.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="agri-card">
            <div class="agri-card-header"><h2 class="h6 fw-bold mb-0">Status History</h2></div>
            <div class="agri-card-body small d-grid gap-2">
                <?php foreach ($inq['history'] as $h): ?>
                    <div class="p-2 border rounded bg-light">
                        <div class="d-flex justify-content-between">
                            <strong class="text-capitalize"><?= e(str_replace('_', ' ', (string) $h['new_status'])) ?></strong>
                            <span class="text-muted"><?= e((string) $h['changed_at']) ?></span>
                        </div>
                        <div class="text-muted">By <?= e((string) $h['changed_by_name']) ?></div>
                        <?php if (!empty($h['remarks'])): ?><div><?= e((string) $h['remarks']) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
