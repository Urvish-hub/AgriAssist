<?php
/**
 * AgriAssist - Admin Forum Moderation & Reports (Phase 11)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/ForumModel.php';

$authUser = requireRole('admin');
$adminId  = (int) $authUser['user_id'];
$model    = new ForumModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $res = $model->moderatePost(
        (int) ($_POST['post_id'] ?? 0),
        $adminId,
        (string) ($_POST['decision'] ?? ''),
        !empty($_POST['report_id']) ? (int) $_POST['report_id'] : null
    );
    $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
}

$reports = $model->listAdminReports();
$posts   = $model->listPosts([], 1, 25, $adminId, 'admin')['items'];

$pageTitle     = 'Forum Moderation';
$activeSection = 'forum-reports';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Forum Moderation', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Community Forum Moderation</h1>
        <p class="text-muted small mb-0">Review reported posts and hide, restore, or remove inappropriate content.</p>
    </div>
    <a href="<?= e(url('forum/index.php')) ?>" class="btn btn-sm btn-agri">Open Forum</a>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Reported Posts</h2>
    </div>
    <?php if (empty($reports)): ?>
        <div class="empty-state py-4">
            <i class="bi bi-flag"></i>
            <div class="fw-semibold text-dark">No forum reports submitted.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Post</th>
                        <th>Reporter &amp; Reason</th>
                        <th>Report Status</th>
                        <th class="text-end">Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $r): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('forum/view.php?id=' . (int) $r['post_id'])) ?>" class="fw-semibold text-decoration-none">
                                    <?= e((string) $r['post_title']) ?>
                                </a>
                                <div class="small text-muted">Post status: <?= e((string) $r['post_status']) ?></div>
                            </td>
                            <td class="small">
                                <div><strong><?= e((string) $r['reporter_name']) ?></strong></div>
                                <div class="text-muted"><?= e((string) $r['reason']) ?></div>
                            </td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e(str_replace('_', ' ', (string) $r['status'])) ?></span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="post_id" value="<?= (int) $r['post_id'] ?>">
                                        <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                                        <input type="hidden" name="decision" value="hidden">
                                        <button type="submit" class="btn btn-sm btn-outline-warning">Hide</button>
                                    </form>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="post_id" value="<?= (int) $r['post_id'] ?>">
                                        <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                                        <input type="hidden" name="decision" value="active">
                                        <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                    </form>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="post_id" value="<?= (int) $r['post_id'] ?>">
                                        <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                                        <input type="hidden" name="decision" value="deleted">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Recent Forum Posts</h2>
    </div>
    <?php if (empty($posts)): ?>
        <div class="empty-state py-4"><div class="text-muted small">No posts yet.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td><a href="<?= e(url('forum/view.php?id=' . (int) $p['post_id'])) ?>" class="fw-semibold text-decoration-none"><?= e((string) $p['title']) ?></a></td>
                            <td class="small"><?= e((string) $p['author_name']) ?></td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $p['moderation_status']) ?></span></td>
                            <td class="text-end">
                                <form method="POST" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="post_id" value="<?= (int) $p['post_id'] ?>">
                                    <input type="hidden" name="decision" value="<?= $p['moderation_status'] === 'hidden' ? 'active' : 'hidden' ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <?= $p['moderation_status'] === 'hidden' ? 'Restore' : 'Hide' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
