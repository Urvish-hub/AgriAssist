<?php
/**
 * AgriAssist - In-App Notification Center (Phase 14 - All Roles)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/NotificationModel.php';

$authUser = requireLogin();
$userId   = (int) $authUser['user_id'];
$role     = (string) $authUser['role'];
$model    = new NotificationModel();

// Handle open-and-mark-read redirect safely (IDOR-checked)
if (!empty($_GET['open'])) {
    $nid = (int) $_GET['open'];
    $model->markAsRead($nid, $userId);
    $pdo  = getDBConnection();
    $stmt = $pdo->prepare('SELECT action_url, related_type, related_id FROM notifications WHERE notification_id = :nid AND user_id = :uid LIMIT 1');
    $stmt->execute([':nid' => $nid, ':uid' => $userId]);
    $row = $stmt->fetch();
    if ($row) {
        $target = $row['action_url'] ?: NotificationModel::resolveActionUrl($row['related_type'], $row['related_id'] ? (int) $row['related_id'] : null, $role);
        if ($target) {
            header('Location: ' . url($target));
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'mark_read') {
        $model->markAsRead((int) ($_POST['notification_id'] ?? 0), $userId);
    } elseif ($action === 'mark_all_read') {
        $model->markAllAsRead($userId);
    } elseif ($action === 'delete') {
        $model->deleteNotification((int) ($_POST['notification_id'] ?? 0), $userId);
    }
}

$filter = (string) ($_GET['filter'] ?? 'all');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$data   = $model->listForUser($userId, $page, 15, $filter);

$pageTitle     = 'Notifications';
$activeSection = 'notifications';
$breadcrumbs   = [
    ['label' => ucfirst($role), 'href' => url(roleDashboardPath($role))],
    ['label' => 'Notifications', 'href' => null],
];

require dirname(__DIR__) . '/' . $role . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Notifications (<?= (int) $data['unread'] ?> unread)</h1>
        <p class="text-muted small mb-0">Stay updated on inquiries, crop cases, equipment bookings, payments, forum replies, and blogs.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('notifications/index.php?filter=all')) ?>" class="btn btn-sm <?= $filter !== 'unread' ? 'btn-agri' : 'btn-outline-secondary' ?>">All</a>
        <a href="<?= e(url('notifications/index.php?filter=unread')) ?>" class="btn btn-sm <?= $filter === 'unread' ? 'btn-agri' : 'btn-outline-secondary' ?>">Unread</a>
        <?php if ($data['unread'] > 0): ?>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-sm btn-outline-success">Mark All Read</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($data['items'])): ?>
        <div class="empty-state py-5">
            <i class="bi bi-bell"></i>
            <div class="fw-semibold text-dark">No notifications found.</div>
        </div>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($data['items'] as $n): ?>
                <div class="list-group-item d-flex justify-content-between align-items-start gap-3 <?= empty($n['is_read']) ? 'bg-light' : '' ?>">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <?php if (empty($n['is_read'])): ?>
                                <span class="badge bg-success">New</span>
                            <?php endif; ?>
                            <a href="<?= e(url('notifications/index.php?open=' . (int) $n['notification_id'])) ?>" class="fw-bold text-decoration-none text-dark">
                                <?= e((string) $n['title']) ?>
                            </a>
                        </div>
                        <div class="small text-muted mb-1"><?= e((string) $n['message']) ?></div>
                        <div class="small text-muted" style="font-size: 0.78rem;"><?= e((string) $n['created_at']) ?></div>
                    </div>
                    <div class="d-flex gap-1">
                        <?php if (empty($n['is_read'])): ?>
                            <form method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="notification_id" value="<?= (int) $n['notification_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mark Read"><i class="bi bi-check2"></i></button>
                            </form>
                        <?php endif; ?>
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="notification_id" value="<?= (int) $n['notification_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($data['pages'] > 1): ?>
    <nav class="mt-3" aria-label="Notification pagination">
        <ul class="pagination pagination-sm justify-content-center">
            <?php for ($p = 1; $p <= $data['pages']; $p++): ?>
                <li class="page-item <?= $p === $data['page'] ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e(url('notifications/index.php?filter=' . urlencode($filter) . '&page=' . $p)) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php require dirname(__DIR__) . '/' . $role . '/includes/footer.php'; ?>
