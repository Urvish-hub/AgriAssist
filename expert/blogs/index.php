<?php
/**
 * AgriAssist - Expert Blog Authoring & Submissions (Phase 12)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/BlogModel.php';

$authUser = requireRole('expert');
$expertId = (int) $authUser['user_id'];
$model    = new BlogModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $res = $model->saveBlog(
        $expertId,
        'expert',
        $_POST,
        $_FILES['featured_image'] ?? [],
        (int) ($_POST['blog_id'] ?? 0)
    );
    $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
}

$categories = $model->getActiveCategories();
$myBlogs    = $model->listAuthorBlogs($expertId);

$pageTitle     = 'My Agricultural Blogs';
$activeSection = 'create-blog';
$breadcrumbs   = [
    ['label' => 'Expert', 'href' => url('expert/dashboard.php')],
    ['label' => 'Agricultural Blogs', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Expert Agricultural Blogs</h1>
        <p class="text-muted small mb-0">Write technical articles as drafts or submit them for Administrator approval before public release.</p>
    </div>
    <a href="<?= e(url('blogs/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Public Blog Page</a>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Write New Blog Article</h2>
    </div>
    <div class="agri-card-body">
        <form method="POST" enctype="multipart/form-data" class="row g-3">
            <?= csrfField() ?>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" required minlength="5" maxlength="220">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['category_id'] ?>"><?= e((string) $c['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Submission Action</label>
                <select name="status" class="form-select">
                    <option value="pending">Submit for Admin Approval</option>
                    <option value="draft">Save as Draft</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Short Summary</label>
                <input type="text" name="summary" class="form-control" placeholder="Brief overview of the article">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tags (comma-separated)</label>
                <input type="text" name="tags" class="form-control" placeholder="wheat, rust, irrigation">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Featured Image</label>
                <input type="file" name="featured_image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Article Content <span class="text-danger">*</span></label>
                <textarea name="content" class="form-control" rows="5" required minlength="20" placeholder="Write detailed agricultural guidance..."></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-agri">Save / Submit Blog</button>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">My Submitted Blogs</h2>
    </div>
    <?php if (empty($myBlogs)): ?>
        <div class="empty-state py-4"><i class="bi bi-journal-richtext"></i><div class="text-dark fw-semibold">No blogs authored yet.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Views</th>
                        <th>Admin Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myBlogs as $b): ?>
                        <?php
                        $badge = match ($b['status']) {
                            'published' => 'agri-badge-success',
                            'pending'   => 'agri-badge-warning',
                            'rejected'  => 'agri-badge-danger',
                            default     => 'agri-badge-neutral',
                        };
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('blogs/view.php?id=' . (int) $b['blog_id'])) ?>" class="fw-semibold text-decoration-none">
                                    <?= e((string) $b['title']) ?>
                                </a>
                            </td>
                            <td><?= e((string) $b['category_name']) ?></td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $b['status']) ?></span></td>
                            <td><?= (int) $b['view_count'] ?></td>
                            <td class="small text-muted"><?= e((string) ($b['admin_remarks'] ?: '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
