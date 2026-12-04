<?php
/**
 * AgriAssist - Farmer Equipment Details & Booking Request (Phase 7 + Phase 8)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/EquipmentModel.php';
require_once dirname(__DIR__, 2) . '/models/BookingModel.php';
require_once dirname(__DIR__, 2) . '/models/ReviewModel.php';

$authUser    = requireRole('farmer');
$farmerId    = (int) $authUser['user_id'];
$equipmentId = (int) ($_GET['id'] ?? 0);

$eqModel = new EquipmentModel();
$eq      = $eqModel->getEquipmentById($equipmentId);

if (!$eq || $eq['approval_status'] !== 'approved') {
    http_response_code(404);
    exit('Equipment not found or not currently approved.');
}

$bkModel  = new BookingModel();
$revModel = new ReviewModel();
$ratingSummary = $revModel->getEquipmentRatingSummary($equipmentId);
$publishedReviews = $revModel->listEquipmentPublishedReviews($equipmentId);
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);

    $res = $bkModel->createBooking(
        $equipmentId,
        $farmerId,
        (string) ($_POST['start_date'] ?? ''),
        (string) ($_POST['end_date'] ?? ''),
        (string) ($_POST['farmer_remarks'] ?? '')
    );

    if ($res['success']) {
        header('Location: ' . url('farmer/bookings/index.php?created=' . (int) $res['booking_id']));
        exit;
    }
    $errorMsg = $res['message'];
}

$pageTitle     = (string) $eq['equipment_name'];
$activeSection = 'browse-equipment';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'Browse Equipment', 'href' => url('farmer/equipment/index.php')],
    ['label' => (string) $eq['equipment_name'], 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <span class="agri-badge agri-badge-success mb-1"><?= e((string) $eq['category_name']) ?></span>
        <h1 class="h4 fw-bold mb-0"><?= e((string) $eq['equipment_name']) ?></h1>
    </div>
    <a href="<?= e(url('farmer/equipment/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Equipment
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="agri-card mb-4">
            <div class="agri-card-body">
                <?php if (!empty($eq['images'])): ?>
                    <div class="row g-2 mb-3">
                        <?php foreach ($eq['images'] as $idx => $img): ?>
                            <div class="<?= $idx === 0 ? 'col-12' : 'col-4' ?>">
                                <img src="<?= e(url((string) $img['image_path'])) ?>" alt="<?= e((string) $eq['equipment_name']) ?>"
                                     class="w-100 rounded" style="height: <?= $idx === 0 ? '300px' : '110px' ?>; object-fit: cover;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-light rounded d-flex align-items-center justify-content-center mb-3" style="height: 240px;">
                        <i class="bi bi-truck-front fs-1 text-muted"></i>
                    </div>
                <?php endif; ?>

                <h2 class="h6 fw-bold mb-2">Specifications &amp; Details</h2>
                <div class="row g-2 small mb-3">
                    <div class="col-sm-6"><strong>Brand:</strong> <?= e((string) ($eq['brand'] ?: 'N/A')) ?></div>
                    <div class="col-sm-6"><strong>Model:</strong> <?= e((string) ($eq['model'] ?: 'N/A')) ?></div>
                    <div class="col-sm-6"><strong>Year:</strong> <?= e((string) ($eq['manufacturing_year'] ?: 'N/A')) ?></div>
                    <div class="col-sm-6"><strong>Owner:</strong> <?= e((string) $eq['owner_name']) ?></div>
                    <div class="col-12">
                        <strong>Location:</strong>
                        <?= e(implode(', ', array_filter([$eq['village'], $eq['taluka'], $eq['district'], $eq['state']]))) ?>
                    </div>
                </div>
                <?php if (!empty($eq['description'])): ?>
                    <p class="small text-muted mb-0"><?= nl2br(e((string) $eq['description'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($eq['blocked_dates'])): ?>
            <div class="agri-card">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Owner Blocked / Maintenance Dates</h2>
                </div>
                <div class="agri-card-body small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($eq['blocked_dates'] as $blk): ?>
                            <li>
                                <?= e((string) $blk['unavailable_start_date']) ?> to <?= e((string) $blk['unavailable_end_date']) ?>
                                <?= !empty($blk['reason']) ? ' &mdash; ' . e((string) $blk['reason']) : '' ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <div class="agri-card">
            <div class="agri-card-header">
                <h2 class="h6 fw-bold mb-0">Request Equipment Booking</h2>
            </div>
            <div class="agri-card-body">
                <div class="d-flex justify-content-between py-2 border-bottom mb-3">
                    <div>
                        <div class="small text-muted">Daily Rental Rate</div>
                        <div class="fs-5 fw-bold text-dark">&#8377;<?= e(number_format((float) $eq['rental_price_per_day'], 2)) ?></div>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Security Deposit</div>
                        <div class="fs-5 fw-bold text-dark">&#8377;<?= e(number_format((float) $eq['security_deposit'], 2)) ?></div>
                    </div>
                </div>

                <?php if ($eq['availability_status'] !== 'available'): ?>
                    <div class="alert alert-warning mb-0">
                        This equipment is currently marked as <strong><?= e((string) $eq['availability_status']) ?></strong>.
                    </div>
                <?php else: ?>
                    <?php if ($errorMsg !== ''): ?>
                        <div class="alert alert-danger small" role="alert"><?= e($errorMsg) ?></div>
                    <?php endif; ?>

                    <form method="POST" id="bookingRequestForm">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" id="bkStartDate" class="form-control" min="<?= date('Y-m-d') ?>"
                                   value="<?= e((string) ($_POST['start_date'] ?? '')) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" id="bkEndDate" class="form-control" min="<?= date('Y-m-d') ?>"
                                   value="<?= e((string) ($_POST['end_date'] ?? '')) ?>" required>
                        </div>

                        <div id="availabilityBox" class="alert alert-light border small d-none mb-3"></div>

                        <div id="pricingSummary" class="p-3 bg-light border rounded mb-3 small d-none">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Rental Days:</span>
                                <strong id="sumDays">0</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Rental Subtotal:</span>
                                <strong id="sumSubtotal">&#8377;0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Security Deposit:</span>
                                <strong id="sumDeposit">&#8377;<?= e(number_format((float) $eq['security_deposit'], 2)) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2 fs-6">
                                <span class="fw-bold">Total Payable:</span>
                                <strong class="text-success" id="sumTotal">&#8377;0.00</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Notes for Owner (optional)</label>
                            <textarea name="farmer_remarks" class="form-control" rows="2" placeholder="Field location, crop work, pickup time..."><?= e((string) ($_POST['farmer_remarks'] ?? '')) ?></textarea>
                        </div>

                <div class="mb-3">
                    <button type="submit" id="submitBookingBtn" class="btn btn-agri w-100 py-2">
                        <i class="bi bi-calendar2-check me-1"></i>Submit Booking Request
                    </button>
                </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="agri-card mt-4">
            <div class="agri-card-header">
                <h2 class="h6 fw-bold mb-0">Farmer Reviews</h2>
                <span class="small">
                    <?php if ($ratingSummary['total_reviews'] > 0): ?>
                        <strong class="text-warning"><?= e((string) $ratingSummary['avg_rating']) ?>/5 &#9733;</strong>
                        <span class="text-muted">(<?= (int) $ratingSummary['total_reviews'] ?>)</span>
                    <?php else: ?>
                        <span class="text-muted">No reviews yet</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="agri-card-body small">
                <?php if (empty($publishedReviews)): ?>
                    <div class="text-muted">No reviews yet for this equipment.</div>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($publishedReviews as $rv): ?>
                            <div class="p-2 border rounded bg-light">
                                <div class="d-flex justify-content-between">
                                    <strong><?= e((string) $rv['farmer_name']) ?></strong>
                                    <span class="text-warning fw-bold"><?= (int) $rv['rating'] ?>/5 &#9733;</span>
                                </div>
                                <?php if (!empty($rv['review_title'])): ?>
                                    <div class="fw-semibold"><?= e((string) $rv['review_title']) ?></div>
                                <?php endif; ?>
                                <div class="text-muted"><?= e((string) $rv['review_text']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const startEl = document.getElementById('bkStartDate');
    const endEl   = document.getElementById('bkEndDate');
    const availBox = document.getElementById('availabilityBox');
    const sumBox   = document.getElementById('pricingSummary');
    const submitBtn = document.getElementById('submitBookingBtn');
    if (!startEl || !endEl) return;

    async function checkDates() {
        const s = startEl.value;
        const e = endEl.value;
        if (!s || !e) return;

        const url = `<?= e(url('ajax/equipment/check_availability.php')) ?>?equipment_id=<?= (int) $equipmentId ?>&start_date=${encodeURIComponent(s)}&end_date=${encodeURIComponent(e)}`;
        try {
            const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json();

            availBox.classList.remove('d-none', 'alert-success', 'alert-danger', 'alert-light');
            availBox.classList.add(data.available ? 'alert-success' : 'alert-danger');
            availBox.textContent = data.message || '';

            if (data.total_days) {
                sumBox.classList.remove('d-none');
                document.getElementById('sumDays').textContent = `${data.total_days} day(s)`;
                document.getElementById('sumSubtotal').textContent = `₹${Number(data.rental_subtotal).toFixed(2)}`;
                document.getElementById('sumDeposit').textContent = `₹${Number(data.security_deposit).toFixed(2)}`;
                document.getElementById('sumTotal').textContent = `₹${Number(data.total_amount).toFixed(2)}`;
            } else {
                sumBox.classList.add('d-none');
            }

            if (submitBtn) {
                submitBtn.disabled = !data.available;
            }
        } catch (err) {
            console.error(err);
        }
    }

    startEl.addEventListener('change', checkDates);
    endEl.addEventListener('change', checkDates);
});
</script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
