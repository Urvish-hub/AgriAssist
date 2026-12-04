<?php
/**
 * AgriAssist - Forum Post Detail, Comments & Replies (Phase 11)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/ForumModel.php';

$authUser = requireLogin();
$userId   = (int) $authUser['user_id'];
$role     = (string) $authUser['role'];
$postId   = (int) ($_GET['id'] ?? 0);
$model    = new ForumModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'toggle_like') {
        $model->toggleLike($postId, $userId);
    } elseif ($action === 'add_comment') {
        $parentId = !empty($_POST['parent_comment_id']) ? (int) $_POST['parent_comment_id'] : null;
        $res = $model->addComment($postId, $userId, (string) ($_POST['comment_text'] ?? ''), $parentId);
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'edit_post') {
        $res = $model->updatePost($postId, $userId, $_POST);
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'delete_post') {
        $res = $model->deletePost($postId, $userId, $role);
        if ($res['success']) {
            header('Location: ' . url('forum/index.php'));
            exit;
        }
        $flashError = $res['message'];
    } elseif ($action === 'report_post') {
        $res = $model->reportPost($postId, $userId, (string) ($_POST['reason'] ?? ''));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$post = $model->getPostById($postId, $userId, $role);
if (!$post) {
    http_response_code(404);
    exit('Forum post not found or hidden.');
}
$categories = $model->getActiveCategories();

// Group comments by parent_comment_id
$topComments = [];
$repliesMap  = [];
foreach ($post['comments'] as $c) {
    if (empty($c['parent_comment_id'])) {
        $topComments[] = $c;
    } else {
        $repliesMap[(int) $c['parent_comment_id']][] = $c;
    }
}

$pageTitle     = (string) $post['title'];
$activeSection = 'forum-home';
$breadcrumbs   = [
    ['label' => ucfirst($role), 'href' => url(roleDashboardPath($role))],
    ['label' => 'Community Forum', 'href' => url('forum/index.php')],
    ['label' => 'Post #' . $postId, 'href' => null],
];

require dirname(__DIR__) . '/' . $role . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= e(url('forum/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Forum
    </a>
    <div class="d-flex gap-2">
        <?php if ((int) $post['user_id'] === $userId): ?>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPostModal">Edit</button>
        <?php endif; ?>
        <?php if ((int) $post['user_id'] === $userId || $role === 'admin'): ?>
            <form method="POST" onsubmit="return confirm('Delete this forum post?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_post">
                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
        <?php endif; ?>
        <?php if ((int) $post['user_id'] !== $userId): ?>
            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#reportPostModal">Report</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center mb-2 small">
            <span class="agri-badge agri-badge-success"><?= e((string) $post['category_name']) ?></span>
            <span class="text-muted">Posted by <strong><?= e((string) $post['author_name']) ?></strong> (<?= e(ucfirst((string) $post['author_role'])) ?>) on <?= e((string) $post['created_at']) ?></span>
        </div>
        <h1 class="h4 fw-bold mb-3"><?= e((string) $post['title']) ?></h1>
        <p class="mb-3"><?= nl2br(e((string) $post['content'])) ?></p>

        <?php if (!empty($post['images'])): ?>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php foreach ($post['images'] as $img): ?>
                    <img src="<?= e(url((string) $img['image_path'])) ?>" alt="Post attachment" class="rounded border" style="max-height: 320px;">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="d-inline">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="toggle_like">
            <button type="submit" class="btn btn-sm <?= $post['liked_by_me'] ? 'btn-agri' : 'btn-outline-secondary' ?>">
                <i class="bi bi-hand-thumbs-up-fill me-1"></i>
                <?= $post['liked_by_me'] ? 'Liked' : 'Like' ?> (<?= (int) $post['like_count'] ?>)
            </button>
        </form>
    </div>
</div>

<!-- Comments & Replies -->
<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Comments &amp; Replies (<?= count($post['comments']) ?>)</h2>
    </div>
    <div class="agri-card-body">
        <form method="POST" class="mb-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_comment">
            <textarea name="comment_text" class="form-control mb-2" rows="3" required minlength="2" placeholder="Write a comment or answer..."></textarea>
            <button type="submit" class="btn btn-sm btn-agri">Post Comment</button>
        </form>

        <?php if (empty($topComments)): ?>
            <div class="text-muted small">No comments yet. Be the first to reply!</div>
        <?php else: ?>
            <div class="d-grid gap-3">
                <?php foreach ($topComments as $c): ?>
                    <div class="p-3 border rounded bg-light">
                        <div class="d-flex justify-content-between small mb-1">
                            <strong><?= e((string) $c['author_name']) ?> <span class="text-muted fw-normal">(<?= e(ucfirst((string) $c['author_role'])) ?>)</span></strong>
                            <span class="text-muted"><?= e((string) $c['created_at']) ?></span>
                        </div>
                        <div class="small mb-2"><?= nl2br(e((string) $c['comment_text'])) ?></div>

                        <?php if (!empty($repliesMap[(int) $c['comment_id']])): ?>
                            <div class="ps-3 border-start ms-2 d-grid gap-2 mb-2">
                                <?php foreach ($repliesMap[(int) $c['comment_id']] as $rep): ?>
                                    <div class="p-2 bg-white border rounded small">
                                        <div class="d-flex justify-content-between mb-1">
                                            <strong><?= e((string) $rep['author_name']) ?></strong>
                                            <span class="text-muted"><?= e((string) $rep['created_at']) ?></span>
                                        </div>
                                        <div><?= nl2br(e((string) $rep['comment_text'])) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="d-flex gap-2 mt-2">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="add_comment">
                            <input type="hidden" name="parent_comment_id" value="<?= (int) $c['comment_id'] ?>">
                            <input type="text" name="comment_text" class="form-control form-control-sm" required placeholder="Write a reply...">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Reply</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ((int) $post['user_id'] === $userId): ?>
    <div class="modal fade" id="editPostModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="edit_post">
                <div class="modal-header">
                    <h5 class="modal-title h6 fw-bold">Edit Forum Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Title</label>
                        <input type="text" name="title" class="form-control" value="<?= e((string) $post['title']) ?>" required minlength="5" maxlength="200">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['category_id'] ?>" <?= (int) $post['category_id'] === (int) $cat['category_id'] ? 'selected' : '' ?>>
                                    <?= e((string) $cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="content" class="form-control" rows="4" required minlength="10"><?= e((string) $post['content']) ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-agri">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ((int) $post['user_id'] !== $userId): ?>
    <div class="modal fade" id="reportPostModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="report_post">
                <div class="modal-header">
                    <h5 class="modal-title h6 fw-bold">Report Forum Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-semibold">Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" class="form-control" rows="3" required minlength="5" placeholder="Describe spam, abuse, or misinformation..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-warning">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/' . $role . '/includes/footer.php'; ?>
