<?php
/**
 * AgriAssist - Farmer Equipment Ratings & Reviews (Phase 10)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/ReviewModel.php';

$authUser = requireRole('farmer');
$farmerId = (int) $authUser['user_id'];
$model    = new ReviewModel();

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $res = $model->submitReview(
        (int) ($_POST['booking_id'] ?? 0),
        $farmerId,
        (int) ($_POST['rating'] ?? 0),
        (string) ($_POST['review_title'] ?? ''),
        (string) ($_POST['review_text'] ?? '')
    );
    $res['success'] ? ($flashSuccess = $res['message']) : ($flashError = $res['message']);
}

$reviewable = $model->listCompletedReviewableBookings($farmerId);
$myReviews  = $model->listFarmerReviews($farmerId);

$pageTitle     = 'My Equipment Reviews';
$activeSection = 'my-reviews';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'My Reviews', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Ratings &amp; Reviews</h1>
    <p class="text-muted small mb-0">Rate completed equipment rentals and review your feedback history.</p>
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
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Write a Review (Completed Bookings)</h2>
    </div>
    <div class="agri-card-body">
        <?php if (empty($reviewable)): ?>
            <div class="text-muted small">No completed bookings are awaiting your review.</div>
        <?php else: ?>
            <form method="POST" class="row g-3">
                <?= csrfField() ?>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Completed Booking <span class="text-danger">*</span></label>
                    <select name="booking_id" class="form-select" required>
                        <option value="">Select completed booking...</option>
                        <?php foreach ($reviewable as $rb): ?>
                            <option value="<?= (int) $rb['booking_id'] ?>">
                                #<?= (int) $rb['booking_id'] ?> &mdash; <?= e((string) $rb['equipment_name']) ?> (<?= e((string) $rb['start_date']) ?> to <?= e((string) $rb['end_date']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Rating (1&ndash;5) <span class="text-danger">*</span></label>
                    <select name="rating" class="form-select" required>
                        <option value="5">5 &mdash; Excellent</option>
                        <option value="4">4 &mdash; Very Good</option>
                        <option value="3">3 &mdash; Good</option>
                        <option value="2">2 &mdash; Fair</option>
                        <option value="1">1 &mdash; Poor</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Review Title (Optional)</label>
                    <input type="text" name="review_title" class="form-control" maxlength="150" placeholder="Short summary">
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold">Your Review <span class="text-danger">*</span></label>
                    <textarea name="review_text" class="form-control" rows="3" required minlength="10" placeholder="Share equipment condition, performance, and owner support..."></textarea>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-agri">
                        <i class="bi bi-star-fill me-1"></i>Publish Review
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">My Submitted Reviews</h2>
    </div>
    <?php if (empty($myReviews)): ?>
        <div class="empty-state py-4">
            <i class="bi bi-star"></i>
            <div class="fw-semibold text-dark">No reviews yet.</div>
        </div>
    <?php else: ?>
        <div class="agri-table-wrap">
            <table class="table agri-table align-middle">
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myReviews as $rev): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e((string) $rev['equipment_name']) ?></div>
                                <div class="small text-muted">Booking #<?= (int) $rev['booking_id'] ?></div>
                            </td>
                            <td class="text-warning fw-bold"><?= (int) $rev['rating'] ?>/5 &#9733;</td>
                            <td>
                                <?php if (!empty($rev['review_title'])): ?>
                                    <div class="fw-semibold"><?= e((string) $rev['review_title']) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted"><?= e((string) $rev['review_text']) ?></div>
                            </td>
                            <td>
                                <span class="agri-badge <?= $rev['moderation_status'] === 'approved' ? 'agri-badge-success' : 'agri-badge-danger' ?> text-capitalize">
                                    <?= e($rev['moderation_status'] === 'approved' ? 'published' : (string) $rev['moderation_status']) ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= e((string) $rev['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
