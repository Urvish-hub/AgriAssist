<?php
/**
 * AgriAssist - Agricultural Blog Detail Page (Phase 12)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/models/BlogModel.php';

initSecureSession();
$user       = currentUser();
$viewerId   = $user ? (int) $user['user_id'] : 0;
$viewerRole = $user ? (string) $user['role'] : '';
$model      = new BlogModel();

$key  = $_GET['slug'] ?? ($_GET['id'] ?? '');
$blog = $key !== '' ? $model->getBlog($key, $viewerId, $viewerRole) : null;

if (!$blog) {
    http_response_code(404);
    exit('Blog article not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $viewerId > 0) {
    requireValidCsrf(false);
    if (($_POST['action'] ?? '') === 'toggle_bookmark') {
        $model->toggleBookmark((int) $blog['blog_id'], $viewerId);
        $blog = $model->getBlog((int) $blog['blog_id'], $viewerId, $viewerRole);
    }
}

if ($blog['status'] === 'published') {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $model->recordUniqueView((int) $blog['blog_id'], $viewerId > 0 ? $viewerId : null, $ip);
    $blog = $model->getBlog((int) $blog['blog_id'], $viewerId, $viewerRole);
}

$pageTitle = (string) $blog['title'];
require dirname(__DIR__) . '/includes/header.php';
?>

<main class="py-5">
    <div class="container" style="max-width: 860px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="<?= e(url('blogs/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>All Blogs
            </a>
            <?php if ($viewerId > 0 && $blog['status'] === 'published'): ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="toggle_bookmark">
                    <button type="submit" class="btn btn-sm <?= !empty($blog['is_bookmarked']) ? 'btn-agri' : 'btn-outline-secondary' ?>">
                        <i class="bi <?= !empty($blog['is_bookmarked']) ? 'bi-bookmark-fill' : 'bi-bookmark' ?> me-1"></i>
                        <?= !empty($blog['is_bookmarked']) ? 'Bookmarked' : 'Bookmark' ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <article class="card border-0 shadow-sm">
            <?php if (!empty($blog['featured_image_path'])): ?>
                <img src="<?= e(url((string) $blog['featured_image_path'])) ?>" alt="<?= e((string) $blog['title']) ?>"
                     class="card-img-top" style="max-height: 380px; object-fit: cover;">
            <?php endif; ?>
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2 small text-muted">
                    <span class="badge bg-success-subtle text-success"><?= e((string) $blog['category_name']) ?></span>
                    <span>By <strong><?= e((string) $blog['author_name']) ?></strong> (<?= e(ucfirst((string) $blog['author_role'])) ?>)</span>
                    <span>&bull; <?= e((string) ($blog['published_at'] ?: $blog['created_at'])) ?></span>
                    <span>&bull; <i class="bi bi-eye me-1"></i><?= (int) $blog['view_count'] ?> views</span>
                </div>

                <h1 class="h2 fw-bold mb-3"><?= e((string) $blog['title']) ?></h1>

                <?php if (!empty($blog['summary'])): ?>
                    <p class="lead fs-6 text-muted mb-4"><?= e((string) $blog['summary']) ?></p>
                <?php endif; ?>

                <div class="lh-lg mb-4"><?= nl2br(e((string) $blog['content'])) ?></div>

                <?php if (!empty($blog['tags'])): ?>
                    <div class="pt-3 border-top small">
                        <strong>Tags:</strong>
                        <?php foreach (array_filter(array_map('trim', explode(',', (string) $blog['tags']))) as $tag): ?>
                            <span class="badge bg-light text-dark border me-1"><?= e($tag) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
