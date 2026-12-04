<?php
/**
 * AgriAssist - Public Agricultural Blogs Listing (Phase 12)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/models/BlogModel.php';

initSecureSession();
$user     = currentUser();
$viewerId = $user ? (int) $user['user_id'] : 0;
$model    = new BlogModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $viewerId > 0) {
    requireValidCsrf(false);
    if (($_POST['action'] ?? '') === 'toggle_bookmark') {
        $model->toggleBookmark((int) ($_POST['blog_id'] ?? 0), $viewerId);
    }
}

$categories = $model->getActiveCategories();
$filters = [
    'search'      => trim((string) ($_GET['search'] ?? '')),
    'category_id' => (int) ($_GET['category_id'] ?? 0),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $model->listPublicBlogs($filters, $page, 9, $viewerId);

$pageTitle = 'Agricultural Blogs';
require dirname(__DIR__) . '/includes/header.php';
?>

<main class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <span class="ft-eyebrow">Knowledge Base</span>
                <h1 class="h2 fw-bold mb-1">Agricultural Blogs &amp; Field Guides</h1>
                <p class="text-muted mb-0">Verified articles on crop protection, sustainable soil care, and farm mechanization.</p>
            </div>
            <?php if ($viewerId > 0): ?>
                <a href="<?= e(url('blogs/bookmarks.php')) ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-bookmark-fill me-1"></i>My Bookmarks
                </a>
            <?php endif; ?>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Search Articles</label>
                        <input type="text" name="search" class="form-control" value="<?= e($filters['search']) ?>" placeholder="Search title, tags, or topic...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['category_id'] ?>" <?= $filters['category_id'] === (int) $c['category_id'] ? 'selected' : '' ?>>
                                    <?= e((string) $c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-agri flex-grow-1">Search</button>
                        <a href="<?= e(url('blogs/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($data['items'])): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <i class="bi bi-journal-richtext fs-1 text-muted mb-2"></i>
                <h2 class="h5 fw-bold">No published articles match your filter.</h2>
                <p class="text-muted small mb-0">Try another keyword or category.</p>
            </div>
        <?php else: ?>
            <div class="row g-4 mb-4">
                <?php foreach ($data['items'] as $b): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="card border-0 shadow-sm h-100 d-flex flex-column">
                            <?php if (!empty($b['featured_image_path'])): ?>
                                <img src="<?= e(url((string) $b['featured_image_path'])) ?>" alt="<?= e((string) $b['title']) ?>"
                                     class="card-img-top" style="height: 190px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center" style="height: 190px;">
                                    <i class="bi bi-journal-richtext fs-1 text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2 small">
                                    <span class="badge bg-success-subtle text-success"><?= e((string) $b['category_name']) ?></span>
                                    <span class="text-muted"><i class="bi bi-eye me-1"></i><?= (int) $b['view_count'] ?></span>
                                </div>
                                <h2 class="h5 fw-bold mb-2">
                                    <a href="<?= e(url('blogs/view.php?slug=' . urlencode((string) $b['slug']))) ?>" class="text-decoration-none text-dark">
                                        <?= e((string) $b['title']) ?>
                                    </a>
                                </h2>
                                <p class="small text-muted flex-grow-1">
                                    <?= e(mb_strimwidth((string) ($b['summary'] ?: $b['content']), 0, 140, '...')) ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top small text-muted">
                                    <span>By <?= e((string) $b['author_name']) ?></span>
                                    <?php if ($viewerId > 0): ?>
                                        <form method="POST" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_bookmark">
                                            <input type="hidden" name="blog_id" value="<?= (int) $b['blog_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none" title="Bookmark">
                                                <i class="bi <?= !empty($b['is_bookmarked']) ? 'bi-bookmark-fill text-success' : 'bi-bookmark text-muted' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($data['pages'] > 1): ?>
                <nav aria-label="Blog pagination">
                    <ul class="pagination pagination-sm justify-content-center">
                        <?php for ($p = 1; $p <= $data['pages']; $p++): ?>
                            <li class="page-item <?= $p === $data['page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(url('blogs/index.php?' . http_build_query(array_merge($_GET, ['page' => $p])))) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
