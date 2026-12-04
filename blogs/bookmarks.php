<?php
/**
 * AgriAssist - My Bookmarked Blogs (Phase 12)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/BlogModel.php';

$authUser = requireLogin();
$userId   = (int) $authUser['user_id'];
$role     = (string) $authUser['role'];
$model    = new BlogModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    if (($_POST['action'] ?? '') === 'remove_bookmark') {
        $model->toggleBookmark((int) ($_POST['blog_id'] ?? 0), $userId);
    }
}

$bookmarks = $model->listUserBookmarks($userId);

$pageTitle     = 'Bookmarked Blogs';
$activeSection = 'bookmarks';
$breadcrumbs   = [
    ['label' => ucfirst($role), 'href' => url(roleDashboardPath($role))],
    ['label' => 'Bookmarked Blogs', 'href' => null],
];

require dirname(__DIR__) . '/' . $role . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Bookmarked Articles</h1>
        <p class="text-muted small mb-0">Saved agricultural guides and expert recommendations.</p>
    </div>
    <a href="<?= e(url('blogs/index.php')) ?>" class="btn btn-sm btn-agri">Browse Blogs</a>
</div>

<div class="agri-card">
    <?php if (empty($bookmarks)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-bookmark"></i>
            <div class="fw-semibold text-dark">No bookmarked blogs yet.</div>
            <a href="<?= e(url('blogs/index.php')) ?>" class="btn btn-sm btn-agri mt-2">Explore Agricultural Blogs</a>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Author</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookmarks as $bm): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('blogs/view.php?slug=' . urlencode((string) $bm['slug']))) ?>" class="fw-semibold text-decoration-none">
                                    <?= e((string) $bm['title']) ?>
                                </a>
                            </td>
                            <td><?= e((string) $bm['category_name']) ?></td>
                            <td><?= e((string) $bm['author_name']) ?></td>
                            <td class="text-end">
                                <form method="POST" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="remove_bookmark">
                                    <input type="hidden" name="blog_id" value="<?= (int) $bm['blog_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/' . $role . '/includes/footer.php'; ?>
