<?php
/**
 * AgriAssist - Admin Forum Categories Management
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/ForumModel.php';

$authUser = requireRole('admin');
$model    = new ForumModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $res = $model->saveCategory($_POST, (int) ($_POST['category_id'] ?? 0));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'toggle') {
        $res = $model->toggleCategoryStatus((int) ($_POST['category_id'] ?? 0));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    } elseif ($action === 'delete') {
        $res = $model->deleteCategory((int) ($_POST['category_id'] ?? 0));
        $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));
$data   = $model->listAdminCategories($search, $page, 10);

$pageTitle     = 'Forum Categories';
$activeSection = 'forum-categories';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Farmer Forum', 'href' => url('forum/index.php')],
    ['label' => 'Categories', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Forum Categories Management</h1>
        <p class="text-muted small mb-0">Organize community discussion topics and manage active categories.</p>
    </div>
    <button type="button" class="btn btn-agri btn-sm" data-bs-toggle="modal" data-bs-target="#addForumCatModal">
        <i class="bi bi-plus-circle me-1"></i>Add Category
    </button>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($flashError !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Search Forum Categories</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Category name or description...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Search</button>
                <a href="<?= e(url('admin/forum/categories.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Forum Categories (<?= (int) $data['total'] ?>)</h2>
    </div>
    <?php if (empty($data['rows'])): ?>
        <div class="empty-state py-5"><i class="bi bi-chat-dots"></i><div class="fw-semibold text-dark">No forum categories found.</div></div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Posts</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['rows'] as $cat): ?>
                        <tr>
                            <td class="fw-semibold"><?= e((string) $cat['category_name']) ?></td>
                            <td class="small text-muted"><?= e((string) ($cat['description'] ?: '—')) ?></td>
                            <td><span class="agri-badge agri-badge-neutral"><?= (int) $cat['post_count'] ?> posts</span></td>
                            <td>
                                <span class="agri-badge <?= (int) $cat['is_active'] === 1 ? 'agri-badge-success' : 'agri-badge-warning' ?>">
                                    <?= (int) $cat['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editForumCatModal<?= (int) $cat['category_id'] ?>">Edit</button>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            <?= (int) $cat['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Delete this forum category?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" <?= (int) $cat['post_count'] > 0 ? 'disabled title="Category contains posts"' : '' ?>>Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="editForumCatModal<?= (int) $cat['category_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <form method="POST" class="modal-content">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="save">
                                    <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title h6 fw-bold">Edit Forum Category</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                                            <input type="text" name="category_name" class="form-control" required maxlength="100" value="<?= e((string) $cat['category_name']) ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Description</label>
                                            <textarea name="description" class="form-control" rows="3"><?= e((string) ($cat['description'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="fActEdit<?= (int) $cat['category_id'] ?>" <?= (int) $cat['is_active'] === 1 ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="fActEdit<?= (int) $cat['category_id'] ?>">Active</label>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-sm btn-agri">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($data['total_pages'] > 1): ?>
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <span class="small text-muted">Page <?= (int) $data['page'] ?> of <?= (int) $data['total_pages'] ?></span>
                <ul class="pagination pagination-sm agri-pagination mb-0">
                    <?php for ($p = 1; $p <= $data['total_pages']; $p++): ?>
                        <li class="page-item <?= $p === $data['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(http_build_query(['search' => $search, 'page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="modal fade" id="addForumCatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Add Forum Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                    <input type="text" name="category_name" class="form-control" required maxlength="100" placeholder="e.g. Organic Farming & Composting">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Describe topics covered in this category..."></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="fActNewCat" checked>
                    <label class="form-check-label small" for="fActNewCat">Active</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-agri">Create Category</button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
