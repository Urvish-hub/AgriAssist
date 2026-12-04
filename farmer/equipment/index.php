<?php
/**
 * AgriAssist - Farmer Browse Equipment (Phase 7)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/EquipmentModel.php';

$authUser   = requireRole('farmer');
$model      = new EquipmentModel();
$categories = $model->getActiveCategories();

$filters = [
    'search'      => trim((string) ($_GET['search'] ?? '')),
    'category_id' => (int) ($_GET['category_id'] ?? 0),
    'district'    => trim((string) ($_GET['district'] ?? '')),
    'max_price'   => trim((string) ($_GET['max_price'] ?? '')),
];
$items = $model->browseApprovedEquipment($filters);

$pageTitle     = 'Browse Equipment';
$activeSection = 'browse-equipment';
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'Browse Equipment', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Browse Approved Farm Equipment</h1>
        <p class="text-muted small mb-0">Find verified tractors, harvesters, sprayers, and tools available near your district.</p>
    </div>
    <a href="<?= e(url('farmer/bookings/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-calendar2-check me-1"></i>My Bookings
    </a>
</div>

<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= e($filters['search']) ?>" placeholder="Tractor, Rotavator, Brand...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['category_id'] ?>" <?= $filters['category_id'] === (int) $cat['category_id'] ? 'selected' : '' ?>>
                            <?= e((string) $cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">District</label>
                <input type="text" name="district" class="form-control form-control-sm" value="<?= e($filters['district']) ?>" placeholder="e.g. Anand">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Max Price/Day (&#8377;)</label>
                <input type="number" name="max_price" class="form-control form-control-sm" min="1" value="<?= e($filters['max_price']) ?>" placeholder="e.g. 2000">
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-sm btn-agri">Go</button>
            </div>
        </form>
    </div>
</div>

<?php if (empty($items)): ?>
    <div class="agri-card">
        <div class="empty-state py-5">
            <i class="bi bi-truck-front"></i>
            <div class="fw-semibold text-dark">No approved equipment available right now.</div>
            <div class="small text-muted">Try adjusting your search filters or check back soon.</div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($items as $eq): ?>
            <div class="col-md-6 col-xl-4">
                <div class="agri-card h-100 d-flex flex-column">
                    <div class="bg-light" style="height: 185px; overflow: hidden; border-radius: 10px 10px 0 0;">
                        <?php if (!empty($eq['primary_image'])): ?>
                            <img src="<?= e(url((string) $eq['primary_image'])) ?>" alt="<?= e((string) $eq['equipment_name']) ?>"
                                 class="w-100 h-100" style="object-fit: cover;">
                        <?php else: ?>
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                <i class="bi bi-truck-front fs-1"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="agri-card-body d-flex flex-column flex-grow-1">
                        <div class="small text-muted mb-1"><?= e((string) $eq['category_name']) ?> &bull; <?= e((string) $eq['district']) ?>, <?= e((string) $eq['state']) ?></div>
                        <h2 class="h6 fw-bold mb-1"><?= e((string) $eq['equipment_name']) ?></h2>
                        <div class="small text-muted mb-1">Owner: <?= e((string) $eq['owner_name']) ?></div>
                        <div class="small mb-2">
                            <?php if ((int) ($eq['review_count'] ?? 0) > 0): ?>
                                <span class="text-warning fw-semibold"><?= e((string) $eq['avg_rating']) ?>/5 &#9733;</span>
                                <span class="text-muted">(<?= (int) $eq['review_count'] ?> review<?= (int) $eq['review_count'] === 1 ? '' : 's' ?>)</span>
                            <?php else: ?>
                                <span class="text-muted">No reviews yet</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-2 border-top border-bottom my-2 small">
                            <div>
                                <span class="text-muted">Rental:</span>
                                <strong>&#8377;<?= e(number_format((float) $eq['rental_price_per_day'], 2)) ?>/day</strong>
                            </div>
                            <div>
                                <span class="text-muted">Deposit:</span>
                                <strong>&#8377;<?= e(number_format((float) $eq['security_deposit'], 2)) ?></strong>
                            </div>
                        </div>
                        <a href="<?= e(url('farmer/equipment/view.php?id=' . (int) $eq['equipment_id'])) ?>" class="btn btn-agri btn-sm mt-auto">
                            <i class="bi bi-calendar-plus me-1"></i>View Details &amp; Book
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
