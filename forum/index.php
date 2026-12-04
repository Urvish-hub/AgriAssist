<?php
/**
 * AgriAssist - Community Forum (Phase 11 - All Authenticated Roles)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/ForumModel.php';

$authUser = requireLogin();
$userId   = (int) $authUser['user_id'];
$role     = (string) $authUser['role'];
$model    = new ForumModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_post') {
        $res = $model->createPost($userId, $_POST, $_FILES['image'] ?? []);
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'toggle_like') {
        $model->toggleLike((int) ($_POST['post_id'] ?? 0), $userId);
    }
}

$categories = $model->getActiveCategories();
$filters = [
    'search'      => trim((string) ($_GET['search'] ?? '')),
    'category_id' => (int) ($_GET['category_id'] ?? 0),
    'mine'        => !empty($_GET['mine']),
    'sort'        => (string) ($_GET['sort'] ?? 'latest_activity'),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $model->listPosts($filters, $page, 8, $userId, $role);

$pageTitle     = 'Community Forum';
$activeSection = $filters['mine'] ? 'my-posts' : 'forum-home';
$breadcrumbs   = [
    ['label' => ucfirst($role), 'href' => url(roleDashboardPath($role))],
    ['label' => 'Community Forum', 'href' => null],
];

require dirname(__DIR__) . '/' . $role . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">AgriAssist Community Forum</h1>
        <p class="text-muted small mb-0">Ask questions, share field insights, and collaborate with farmers, experts, and equipment owners.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('forum/index.php?mine=1')) ?>" class="btn btn-sm <?= $filters['mine'] ? 'btn-agri' : 'btn-outline-secondary' ?>">My Posts</a>
        <?php if ($role === 'admin'): ?>
            <a href="<?= e(url('admin/forum/index.php')) ?>" class="btn btn-sm btn-outline-danger">Moderation Queue</a>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-agri" data-bs-toggle="modal" data-bs-target="#newPostModal">
            <i class="bi bi-plus-circle me-1"></i>New Post
        </button>
    </div>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= e($flashSuccess) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($flashError) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <?php if ($filters['mine']): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Search Discussions</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="Search title, description, or author...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['category_id'] ?>" <?= $filters['category_id'] === (int) $c['category_id'] ? 'selected' : '' ?>>
                            <?= e((string) $c['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Sort</label>
                <select name="sort" class="form-select form-select-sm">
                    <option value="latest_activity" <?= $filters['sort'] === 'latest_activity' ? 'selected' : '' ?>>Latest Activity</option>
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest Posts</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Apply</button>
                <a href="<?= e(url('forum/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if (empty($data['items'])): ?>
    <div class="agri-card">
        <div class="empty-state py-5">
            <i class="bi bi-chat-dots"></i>
            <div class="fw-semibold text-dark">No forum discussions found.</div>
            <button type="button" class="btn btn-sm btn-agri mt-2" data-bs-toggle="modal" data-bs-target="#newPostModal">Start a Discussion</button>
        </div>
    </div>
<?php else: ?>
    <div class="d-grid gap-3 mb-4">
        <?php foreach ($data['items'] as $post): ?>
            <div class="agri-card">
                <div class="agri-card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1 small">
                                <span class="agri-badge agri-badge-success"><?= e((string) $post['category_name']) ?></span>
                                <span class="text-muted">By <strong><?= e((string) $post['author_name']) ?></strong> (<?= e(ucfirst((string) $post['author_role'])) ?>)</span>
                                <span class="text-muted">&bull; <?= e((string) $post['created_at']) ?></span>
                                <?php if ($post['moderation_status'] === 'hidden'): ?>
                                    <span class="agri-badge agri-badge-danger">Hidden</span>
                                <?php endif; ?>
                            </div>
                            <h2 class="h6 fw-bold mb-1">
                                <a href="<?= e(url('forum/view.php?id=' . (int) $post['post_id'])) ?>" class="text-decoration-none text-dark">
                                    <?= e((string) $post['title']) ?>
                                </a>
                            </h2>
                            <p class="small text-muted mb-2"><?= e(mb_strimwidth((string) $post['content'], 0, 220, '...')) ?></p>
                            <div class="d-flex align-items-center gap-3 small text-muted">
                                <span><i class="bi bi-hand-thumbs-up me-1"></i><?= (int) $post['like_count'] ?> likes</span>
                                <span><i class="bi bi-chat me-1"></i><?= (int) $post['comment_count'] ?> comments</span>
                                <a href="<?= e(url('forum/view.php?id=' . (int) $post['post_id'])) ?>" class="fw-semibold text-decoration-none">Read &amp; Reply &rarr;</a>
                            </div>
                        </div>
                        <?php if (!empty($post['image_path'])): ?>
                            <img src="<?= e(url((string) $post['image_path'])) ?>" alt="" class="rounded" style="width: 96px; height: 76px; object-fit: cover;">
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($data['pages'] > 1): ?>
        <nav aria-label="Forum pagination">
            <ul class="pagination pagination-sm justify-content-center">
                <?php for ($p = 1; $p <= $data['pages']; $p++): ?>
                    <li class="page-item <?= $p === $data['page'] ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e(url('forum/index.php?' . http_build_query(array_merge($_GET, ['page' => $p])))) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<!-- New Post Modal -->
<div class="modal fade" id="newPostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_post">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Create Forum Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-7">
                    <label class="form-label small fw-semibold">Post Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" required minlength="5" maxlength="200" placeholder="Enter a clear discussion title">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['category_id'] ?>"><?= e((string) $c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Description <span class="text-danger">*</span></label>
                    <textarea name="content" class="form-control" rows="4" required minlength="10" placeholder="Share details, questions, or tips..."></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Optional Image (JPG/PNG/WEBP, max 5 MB)</label>
                    <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-agri">Publish Post</button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/' . $role . '/includes/footer.php'; ?>
