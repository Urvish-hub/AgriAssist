<?php
/**
 * AgriAssist - Admin Review Moderation (Phase 10)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/ReviewModel.php';

$authUser = requireRole('admin');
$adminId  = (int) $authUser['user_id'];
$model    = new ReviewModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $res = $model->moderateReview(
        (int) ($_POST['review_id'] ?? 0),
        $adminId,
        (string) ($_POST['decision'] ?? ''),
        (string) ($_POST['admin_remarks'] ?? '')
    );
    $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
}

$filters = [
    'status' => trim((string) ($_GET['status'] ?? '')),
    'search' => trim((string) ($_GET['search'] ?? '')),
];
$reviews = $model->listAdminReviews($filters);

$pageTitle     = 'Review Moderation';
$activeSection = 'reviews';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Reviews', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Ratings &amp; Reviews Moderation</h1>
    <p class="text-muted small mb-0">Hide inappropriate reviews or restore hidden reviews without permanently deleting records.</p>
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
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="Equipment, farmer, review text...">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Reviews</option>
                    <option value="approved" <?= $filters['status'] === 'approved' ? 'selected' : '' ?>>Published</option>
                    <option value="hidden" <?= $filters['status'] === 'hidden' ? 'selected' : '' ?>>Hidden</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Filter</button>
                <a href="<?= e(url('admin/reviews/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($reviews)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-star"></i>
            <div class="fw-semibold text-dark">No reviews found.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Equipment</th>
                        <th>Farmer</th>
                        <th>Rating &amp; Review</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $rev): ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $rev['review_id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $rev['equipment_name']) ?></div>
                                <div class="small text-muted">Owner: <?= e((string) $rev['owner_name']) ?></div>
                            </td>
                            <td><?= e((string) $rev['farmer_name']) ?></td>
                            <td class="small">
                                <div class="text-warning fw-bold"><?= (int) $rev['rating'] ?>/5 &#9733;</div>
                                <?php if (!empty($rev['review_title'])): ?>
                                    <div class="fw-semibold"><?= e((string) $rev['review_title']) ?></div>
                                <?php endif; ?>
                                <div><?= e((string) $rev['review_text']) ?></div>
                                <?php if (!empty($rev['admin_remarks'])): ?>
                                    <div class="text-muted mt-1"><strong>Admin:</strong> <?= e((string) $rev['admin_remarks']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="agri-badge <?= $rev['moderation_status'] === 'approved' ? 'agri-badge-success' : 'agri-badge-danger' ?> text-capitalize">
                                    <?= e($rev['moderation_status'] === 'approved' ? 'published' : (string) $rev['moderation_status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if ($rev['moderation_status'] === 'approved'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#hideRevModal<?= (int) $rev['review_id'] ?>">
                                        Hide
                                    </button>
                                <?php else: ?>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="review_id" value="<?= (int) $rev['review_id'] ?>">
                                        <input type="hidden" name="decision" value="approved">
                                        <input type="hidden" name="admin_remarks" value="Restored by Admin.">
                                        <button type="submit" class="btn btn-sm btn-success">Restore</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if ($rev['moderation_status'] === 'approved'): ?>
                            <div class="modal fade" id="hideRevModal<?= (int) $rev['review_id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" class="modal-content">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="review_id" value="<?= (int) $rev['review_id'] ?>">
                                        <input type="hidden" name="decision" value="hidden">
                                        <div class="modal-header">
                                            <h5 class="modal-title h6 fw-bold">Hide Review #<?= (int) $rev['review_id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <label class="form-label small fw-semibold">Moderation Remarks <span class="text-danger">*</span></label>
                                            <textarea name="admin_remarks" class="form-control" rows="3" required placeholder="Reason for hiding this review..."></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-sm btn-danger">Hide Review</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
