<?php
/**
 * AgriAssist - Farmer Dashboard (Live Database Integration)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/DashboardModel.php';

$authUser = requireRole('farmer');
$farmerId = (int) $authUser['user_id'];

$farmerBase = url('farmer/dashboard.php');
ob_start();
require __DIR__ . '/includes/sidebar.php';
ob_end_clean();

$resolved = resolveDashboardSection($sidebarMenu, (string) ($_GET['section'] ?? 'dashboard'));
$activeSection = $resolved['slug'];
$pageTitle = $activeSection === 'dashboard' ? 'Farmer Dashboard' : $resolved['title'];

$breadcrumbs = [['label' => 'Farmer', 'href' => $farmerBase]];
if ($resolved['parent'] !== null) {
    $breadcrumbs[] = ['label' => $resolved['parent'], 'href' => $farmerBase];
}
$breadcrumbs[] = ['label' => $pageTitle, 'href' => null];

require __DIR__ . '/includes/header.php';
?>

<?php if ($activeSection === 'dashboard'): ?>
    <?php
    $userId     = $farmerId;
    $profileUrl = url('farmer/profile.php');
    require dirname(__DIR__) . '/includes/profile_completion_banner.php';

    $dashModel  = new DashboardModel();
    $farmerData = $dashModel->getFarmerDashboard($farmerId);
    $st         = $farmerData['stats'];

    $farmerStats = [
        ['label' => 'My Crop Cases', 'value' => (string) $st['total_cases'], 'meta' => 'Total submitted', 'icon' => 'bi-flower1', 'tone' => ''],
        ['label' => 'Pending Cases', 'value' => (string) $st['pending_cases'], 'meta' => $st['in_progress_cases'] . ' in progress', 'icon' => 'bi-hourglass-split', 'tone' => 'stat-icon-warning'],
        ['label' => 'Resolved Cases', 'value' => (string) $st['resolved_cases'], 'meta' => 'Completed guidance', 'icon' => 'bi-check2-circle', 'tone' => 'stat-icon-success'],
        ['label' => 'Active Bookings', 'value' => (string) $st['active_bookings'], 'meta' => 'Pending & confirmed', 'icon' => 'bi-calendar2-check', 'tone' => ''],
        ['label' => 'Pending Payments', 'value' => (string) $st['pending_payments'], 'meta' => 'Awaiting verification', 'icon' => 'bi-cash-coin', 'tone' => 'stat-icon-warning'],
        ['label' => 'Open Inquiries', 'value' => (string) $st['open_inquiries'], 'meta' => 'Active support queries', 'icon' => 'bi-envelope-open', 'tone' => ''],
    ];
    ?>

    <!-- Statistic Cards -->
    <div class="row g-3 mb-4">
        <?php foreach ($farmerStats as $stat): ?>
            <div class="col-sm-6 col-xl-4">
                <div class="stat-card">
                    <div>
                        <div class="stat-label"><?= e($stat['label']) ?></div>
                        <div class="stat-value"><?= e($stat['value']) ?></div>
                        <div class="stat-meta"><?= e($stat['meta']) ?></div>
                    </div>
                    <div class="stat-icon-wrap <?= e($stat['tone']) ?>">
                        <i class="bi <?= e($stat['icon']) ?>"></i>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4 mb-4">
        <!-- Recent Crop Cases -->
        <div class="col-lg-7">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Recent Crop Cases</h2>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= e(url('farmer/submit_crop_case.php')) ?>" class="btn btn-sm btn-success">
                            <i class="bi bi-plus-circle me-1"></i>Submit Crop Problem
                        </a>
                        <a href="<?= e(url('farmer/my_crop_cases.php')) ?>" class="small text-decoration-none fw-semibold">View All</a>
                    </div>
                </div>
                <?php if (empty($farmerData['recent_cases'])): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-flower1"></i>
                        <div class="fw-semibold text-dark">No crop cases submitted yet.</div>
                        <div class="small text-muted mb-3">Report crop symptoms and attach photos to get expert guidance.</div>
                        <a href="<?= e(url('farmer/submit_crop_case.php')) ?>" class="btn btn-sm btn-success">
                            <i class="bi bi-plus-circle me-1"></i>Submit Crop Problem
                        </a>
                    </div>
                <?php else: ?>
                    <div class="agri-table-wrap">
                        <table class="table agri-table">
                            <thead>
                                <tr>
                                    <th>Case Title</th>
                                    <th>Crop</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($farmerData['recent_cases'] as $c): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <a href="<?= e(url('farmer/view_crop_case.php?id=' . (int) $c['case_id'])) ?>" class="text-decoration-none text-dark">
                                                <?= e((string) $c['problem_title']) ?>
                                            </a>
                                        </td>
                                        <td><?= e((string) $c['crop_name']) ?></td>
                                        <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $c['priority']) ?></span></td>
                                        <td><span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $c['status'])) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upcoming Equipment Bookings -->
        <div class="col-lg-5">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Equipment Bookings</h2>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= e(url('farmer/equipment/index.php')) ?>" class="btn btn-sm btn-outline-success">Browse</a>
                        <a href="<?= e(url('farmer/bookings/index.php')) ?>" class="small text-decoration-none fw-semibold">View All</a>
                    </div>
                </div>
                <div class="agri-card-body">
                    <?php if (empty($farmerData['upcoming_bookings'])): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-calendar2-check"></i>
                            <div class="fw-semibold text-dark">No equipment bookings yet.</div>
                            <div class="small text-muted mb-3">Browse approved machinery and request rental dates.</div>
                            <a href="<?= e(url('farmer/equipment/index.php')) ?>" class="btn btn-sm btn-success">Browse Equipment</a>
                        </div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($farmerData['upcoming_bookings'] as $b): ?>
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <span class="fw-semibold"><?= e((string) $b['equipment_name']) ?></span>
                                        <span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $b['booking_status']) ?></span>
                                    </div>
                                    <div class="small text-muted">
                                        <?= e((string) $b['start_date']) ?> &ndash; <?= e((string) $b['end_date']) ?>
                                        (<?= (int) $b['total_rental_days'] ?> days) &bull; &#8377;<?= e(number_format((float) $b['total_amount'], 2)) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Latest Expert Responses -->
        <div class="col-lg-4">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Latest Expert Responses</h2>
                </div>
                <div class="agri-card-body small">
                    <?php if (empty($farmerData['expert_responses'])): ?>
                        <div class="text-muted py-3 text-center">No expert responses yet.</div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($farmerData['expert_responses'] as $r): ?>
                                <div class="pb-2 border-bottom">
                                    <div class="fw-semibold text-dark"><?= e((string) $r['problem_title']) ?></div>
                                    <div class="text-muted"><?= e((string) $r['expert_name']) ?>: <?= e((string) $r['diagnosis']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Notifications -->
        <div class="col-lg-4">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Recent Notifications</h2>
                </div>
                <div class="agri-card-body small">
                    <?php if (empty($farmerData['notifications'])): ?>
                        <div class="text-muted py-3 text-center">No notifications yet.</div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($farmerData['notifications'] as $n): ?>
                                <div class="pb-2 border-bottom">
                                    <div class="fw-semibold text-dark"><?= e((string) $n['title']) ?></div>
                                    <div class="text-muted"><?= e((string) $n['message']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Available Equipment -->
        <div class="col-lg-4">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Available Equipment</h2>
                </div>
                <div class="agri-card-body small">
                    <?php if (empty($farmerData['recommended_equipment'])): ?>
                        <div class="text-muted py-3 text-center">No approved equipment listed yet.</div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($farmerData['recommended_equipment'] as $eq): ?>
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                    <div>
                                        <div class="fw-semibold"><?= e((string) $eq['equipment_name']) ?></div>
                                        <div class="text-muted"><?= e((string) $eq['category_name']) ?> &bull; &#8377;<?= e(number_format((float) $eq['rental_price_per_day'], 2)) ?>/day</div>
                                    </div>
                                    <a href="<?= e($farmerBase . '?section=browse-equipment') ?>" class="btn btn-sm btn-agri-outline">View</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php
    $moduleTitle = $pageTitle;
    $roleDashboardUrl = $farmerBase;
    require dirname(__DIR__) . '/includes/dashboard_coming_soon.php';
    ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
