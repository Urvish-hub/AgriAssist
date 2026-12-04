<?php
/**
 * AgriAssist - Equipment Owner Dashboard (Live Database Integration)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/DashboardModel.php';

$authUser = requireRole('owner');
$ownerId  = (int) $authUser['user_id'];

$ownerBase = url('owner/dashboard.php');
ob_start();
require __DIR__ . '/includes/sidebar.php';
ob_end_clean();

$resolved = resolveDashboardSection($sidebarMenu, (string) ($_GET['section'] ?? 'dashboard'));
$activeSection = $resolved['slug'];
$pageTitle = $activeSection === 'dashboard' ? 'Owner Dashboard' : $resolved['title'];

$breadcrumbs = [['label' => 'Owner', 'href' => $ownerBase]];
if ($resolved['parent'] !== null) {
    $breadcrumbs[] = ['label' => $resolved['parent'], 'href' => $ownerBase];
}
$breadcrumbs[] = ['label' => $pageTitle, 'href' => null];

require __DIR__ . '/includes/header.php';
?>

<?php if ($activeSection === 'dashboard'): ?>
    <?php
    $userId     = $ownerId;
    $profileUrl = url('owner/profile.php');
    require dirname(__DIR__) . '/includes/profile_completion_banner.php';

    $dashModel = new DashboardModel();
    $ownerData = $dashModel->getOwnerDashboard($ownerId);
    $st        = $ownerData['stats'];

    $ownerStats = [
        ['label' => 'Total Equipment', 'value' => (string) $st['total_equipment'], 'meta' => 'Listed machinery', 'icon' => 'bi-truck-front', 'tone' => ''],
        ['label' => 'Approved Equipment', 'value' => (string) $st['approved_equipment'], 'meta' => 'Visible to farmers', 'icon' => 'bi-check2-circle', 'tone' => 'stat-icon-success'],
        ['label' => 'Pending Approval', 'value' => (string) $st['pending_equipment'], 'meta' => 'Under admin review', 'icon' => 'bi-hourglass-split', 'tone' => 'stat-icon-warning'],
        ['label' => 'New Booking Requests', 'value' => (string) $st['new_requests'], 'meta' => 'Action required', 'icon' => 'bi-calendar-plus', 'tone' => 'stat-icon-warning'],
        ['label' => 'Confirmed Bookings', 'value' => (string) $st['confirmed_bookings'], 'meta' => 'Scheduled rentals', 'icon' => 'bi-calendar2-check', 'tone' => 'stat-icon-success'],
        ['label' => 'Verified Rental Earnings', 'value' => '₹' . number_format($st['verified_earnings'], 2), 'meta' => 'Verified payments total', 'icon' => 'bi-cash-stack', 'tone' => ''],
    ];
    ?>

    <!-- Statistic Cards -->
    <div class="row g-3 mb-4">
        <?php foreach ($ownerStats as $stat): ?>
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
        <div class="col-lg-7">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Recent Booking Requests</h2>
                    <a href="<?= e(url('owner/bookings/index.php?status=pending')) ?>" class="small text-decoration-none fw-semibold">Manage Requests</a>
                </div>
                <?php if (empty($ownerData['recent_requests'])): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-calendar2-check"></i>
                        <div class="fw-semibold text-dark">No booking requests yet.</div>
                    </div>
                <?php else: ?>
                    <div class="agri-table-wrap">
                        <table class="table agri-table">
                            <thead>
                                <tr>
                                    <th>Equipment</th>
                                    <th>Dates</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ownerData['recent_requests'] as $req): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e((string) $req['equipment_name']) ?></td>
                                        <td><?= e((string) $req['start_date']) ?> &ndash; <?= e((string) $req['end_date']) ?></td>
                                        <td>&#8377;<?= e(number_format((float) $req['total_amount'], 2)) ?></td>
                                        <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $req['booking_status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">My Equipment Status</h2>
                    <a href="<?= e(url('owner/equipment/form.php')) ?>" class="btn btn-sm btn-agri">Add Equipment</a>
                </div>
                <div class="agri-card-body small">
                    <?php if (empty($ownerData['equipment_list'])): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-truck-front"></i>
                            <div class="fw-semibold text-dark">No equipment listed yet.</div>
                        </div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($ownerData['equipment_list'] as $eq): ?>
                                <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                    <div>
                                        <div class="fw-semibold"><?= e((string) $eq['equipment_name']) ?></div>
                                        <div class="text-muted">&#8377;<?= e(number_format((float) $eq['rental_price_per_day'], 2)) ?> / day &bull; <?= e((string) $eq['availability_status']) ?></div>
                                    </div>
                                    <span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $eq['approval_status']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-12">
            <div class="agri-card">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Recent Customer Reviews</h2>
                    <a href="<?= e($ownerBase . '?section=reviews') ?>" class="small text-decoration-none fw-semibold">All Reviews</a>
                </div>
                <div class="agri-card-body small">
                    <?php if (empty($ownerData['recent_reviews'])): ?>
                        <div class="text-muted py-2 text-center">No customer reviews yet.</div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($ownerData['recent_reviews'] as $rev): ?>
                                <div class="pb-2 border-bottom">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="fw-semibold"><?= e((string) $rev['equipment_name']) ?></span>
                                        <span class="fw-bold"><?= (int) $rev['rating'] ?> / 5</span>
                                    </div>
                                    <div class="text-muted"><?= e((string) ($rev['review_text'] ?? '')) ?></div>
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
    $roleDashboardUrl = $ownerBase;
    require dirname(__DIR__) . '/includes/dashboard_coming_soon.php';
    ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
