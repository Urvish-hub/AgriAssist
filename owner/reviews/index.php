<?php
/**
 * AgriAssist - Owner Equipment Reviews (Read-Only) (Phase 10)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/ReviewModel.php';

$authUser = requireRole('owner');
$ownerId  = (int) $authUser['user_id'];
$model    = new ReviewModel();

$reviews = $model->listOwnerReviews($ownerId);
$count   = count($reviews);
$avg     = $count > 0 ? round(array_sum(array_column($reviews, 'rating')) / $count, 1) : null;

$pageTitle     = 'Equipment Reviews';
$activeSection = 'reviews';
$breadcrumbs   = [
    ['label' => 'Owner', 'href' => url('owner/dashboard.php')],
    ['label' => 'Reviews', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Equipment Ratings &amp; Reviews</h1>
        <p class="text-muted small mb-0">Published farmer feedback for your equipment listings.</p>
    </div>
    <div class="agri-card px-3 py-2">
        <span class="small text-muted me-2">Overall Rating:</span>
        <?php if ($avg !== null): ?>
            <strong class="text-warning"><?= e((string) $avg) ?>/5 &#9733;</strong>
            <span class="small text-muted">(<?= $count ?> review<?= $count === 1 ? '' : 's' ?>)</span>
        <?php else: ?>
            <span class="small text-muted">No reviews yet</span>
        <?php endif; ?>
    </div>
</div>

<div class="agri-card">
    <?php if (empty($reviews)): ?>
        <div class="empty-state py-5">
            <i class="bi bi-star"></i>
            <div class="fw-semibold text-dark">No reviews yet.</div>
            <div class="small text-muted">Reviews from farmers appear here after bookings are completed.</div>
        </div>
    <?php else: ?>
        <div class="agri-card-body d-grid gap-3">
            <?php foreach ($reviews as $rev): ?>
                <div class="p-3 border rounded bg-light">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <div class="fw-bold"><?= e((string) $rev['equipment_name']) ?></div>
                            <div class="small text-muted">By <?= e((string) $rev['farmer_name']) ?> &bull; <?= e((string) $rev['created_at']) ?></div>
                        </div>
                        <span class="agri-badge agri-badge-success"><?= (int) $rev['rating'] ?>/5 &#9733;</span>
                    </div>
                    <?php if (!empty($rev['review_title'])): ?>
                        <div class="fw-semibold small mt-2"><?= e((string) $rev['review_title']) ?></div>
                    <?php endif; ?>
                    <p class="small mb-0 mt-1"><?= e((string) $rev['review_text']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
