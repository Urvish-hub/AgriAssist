<?php
/**
 * AgriAssist - Admin Blog Management & Moderation (Phase 12)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/BlogModel.php';

$authUser = requireRole('admin');
$adminId  = (int) $authUser['user_id'];
$model    = new BlogModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_blog') {
        $res = $model->saveBlog($adminId, 'admin', $_POST, $_FILES['featured_image'] ?? []);
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'moderate_blog') {
        $res = $model->moderateBlog(
            (int) ($_POST['blog_id'] ?? 0),
            $adminId,
            (string) ($_POST['decision'] ?? ''),
            (string) ($_POST['admin_remarks'] ?? '')
        );
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$categories = $model->getActiveCategories();
$filters = [
    'status' => trim((string) ($_GET['status'] ?? '')),
    'search' => trim((string) ($_GET['search'] ?? '')),
];
$blogs = $model->listAdminBlogs($filters);

$pageTitle     = 'Blog Management';
$activeSection = $filters['status'] === 'pending' ? 'pending-blogs' : 'all-blogs';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Agricultural Blogs', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Agricultural Blogs Management</h1>
        <p class="text-muted small mb-0">Publish official articles and approve or reject expert blog submissions.</p>
    </div>
    <a href="<?= e(url('blogs/index.php')) ?>" class="btn btn-sm btn-outline-secondary">View Public Blogs</a>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Create &amp; Publish Blog</h2>
    </div>
    <div class="agri-card-body">
        <form method="POST" enctype="multipart/form-data" class="row g-3">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_blog">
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
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="published">Publish Immediately</option>
                    <option value="draft">Save as Draft</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Summary</label>
                <input type="text" name="summary" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tags</label>
                <input type="text" name="tags" class="form-control" placeholder="soil, organic">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Featured Image</label>
                <input type="file" name="featured_image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Content <span class="text-danger">*</span></label>
                <textarea name="content" class="form-control" rows="4" required minlength="20"></textarea>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-agri">Save Blog</button>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">All Blogs &amp; Submissions</h2>
    </div>
    <?php if (empty($blogs)): ?>
        <div class="empty-state py-4"><div class="text-muted small">No blogs found.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Views</th>
                        <th class="text-end">Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($blogs as $b): ?>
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
                            <td class="small"><?= e((string) $b['author_name']) ?> (<?= e(ucfirst((string) $b['author_role'])) ?>)</td>
                            <td><?= e((string) $b['category_name']) ?></td>
                            <td><span class="agri-badge <?= $badge ?> text-capitalize"><?= e((string) $b['status']) ?></span></td>
                            <td><?= (int) $b['view_count'] ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($b['status'] !== 'published'): ?>
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="moderate_blog">
                                            <input type="hidden" name="blog_id" value="<?= (int) $b['blog_id'] ?>">
                                            <input type="hidden" name="decision" value="published">
                                            <button type="submit" class="btn btn-sm btn-success">Approve &amp; Publish</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($b['status'] !== 'rejected'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejBlogModal<?= (int) $b['blog_id'] ?>">Reject</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="rejBlogModal<?= (int) $b['blog_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <form method="POST" class="modal-content">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="moderate_blog">
                                    <input type="hidden" name="blog_id" value="<?= (int) $b['blog_id'] ?>">
                                    <input type="hidden" name="decision" value="rejected">
                                    <div class="modal-header">
                                        <h5 class="modal-title h6 fw-bold">Reject Blog &mdash; <?= e((string) $b['title']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <label class="form-label small fw-semibold">Rejection Remarks <span class="text-danger">*</span></label>
                                        <textarea name="admin_remarks" class="form-control" rows="3" required placeholder="Explain what needs revision..."></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-sm btn-danger">Confirm Reject</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
