<?php
/**
 * AgriAssist - Admin Dashboard (Live Database Integration)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/DashboardModel.php';

$authUser = requireRole('admin');

$adminBase = url('admin/dashboard.php');
ob_start();
require __DIR__ . '/includes/sidebar.php';
ob_end_clean();

$resolved = resolveDashboardSection($sidebarMenu, (string) ($_GET['section'] ?? 'dashboard'));
$activeSection = $resolved['slug'];
$pageTitle = $activeSection === 'dashboard' ? 'Admin Dashboard' : $resolved['title'];

$breadcrumbs = [['label' => 'Admin', 'href' => $adminBase]];
if ($resolved['parent'] !== null) {
    $breadcrumbs[] = ['label' => $resolved['parent'], 'href' => $adminBase];
}
$breadcrumbs[] = ['label' => $pageTitle, 'href' => null];

require __DIR__ . '/includes/header.php';
?>

<?php if ($activeSection === 'dashboard'): ?>
    <?php
    $dashModel = new DashboardModel();
    $adminData = $dashModel->getAdminDashboard();
    $st        = $adminData['stats'];

    $adminStats = [
        ['label' => 'Total Farmers', 'value' => (string) $st['farmers'], 'meta' => 'Registered farmers', 'icon' => 'bi-people', 'tone' => ''],
        ['label' => 'Total Experts', 'value' => (string) $st['experts'], 'meta' => 'Registered experts', 'icon' => 'bi-mortarboard', 'tone' => 'stat-icon-success'],
        ['label' => 'Equipment Owners', 'value' => (string) $st['owners'], 'meta' => 'Registered owners', 'icon' => 'bi-person-gear', 'tone' => ''],
        ['label' => 'Total Crop Cases', 'value' => (string) $st['crop_cases'], 'meta' => 'Submitted cases', 'icon' => 'bi-flower1', 'tone' => 'stat-icon-success'],
        ['label' => 'Total Equipment', 'value' => (string) $st['equipment'], 'meta' => 'Listed machinery', 'icon' => 'bi-truck-front', 'tone' => ''],
        ['label' => 'Total Bookings', 'value' => (string) $st['bookings'], 'meta' => 'All rental bookings', 'icon' => 'bi-calendar2-check', 'tone' => 'stat-icon-success'],
        ['label' => 'Pending Payments', 'value' => (string) $st['pending_payments'], 'meta' => 'Awaiting verification', 'icon' => 'bi-cash-coin', 'tone' => 'stat-icon-warning'],
        ['label' => 'Open Inquiries', 'value' => (string) $st['open_inquiries'], 'meta' => 'Active inquiries', 'icon' => 'bi-envelope-exclamation', 'tone' => 'stat-icon-danger'],
    ];
    ?>

    <!-- Statistic Cards -->
    <div class="row g-3 mb-4">
        <?php foreach ($adminStats as $stat): ?>
            <div class="col-sm-6 col-xl-3">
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

    <!-- Crop Case Status Breakdown -->
    <div class="agri-card mb-4">
        <div class="agri-card-header">
            <h2 class="h6 fw-bold mb-0">Crop Case Workflow Overview</h2>
            <a href="<?= e(url('admin/cases/index.php')) ?>" class="btn btn-sm btn-success">
                <i class="bi bi-flower1 me-1"></i>Manage Crop Cases
            </a>
        </div>
        <div class="agri-card-body">
            <div class="row g-3 text-center">
                <div class="col-6 col-md-3 col-xl">
                    <a href="<?= e(url('admin/cases/index.php?status=submitted')) ?>" class="d-block p-2 border rounded-3 text-decoration-none text-dark bg-light">
                        <div class="fs-5 fw-bold text-primary"><?= (int) ($st['new_cases'] ?? 0) ?></div>
                        <div class="small text-muted">New Cases</div>
                    </a>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <a href="<?= e(url('admin/cases/index.php?status=submitted')) ?>" class="d-block p-2 border rounded-3 text-decoration-none text-dark bg-light">
                        <div class="fs-5 fw-bold text-warning"><?= (int) ($st['unassigned_cases'] ?? 0) ?></div>
                        <div class="small text-muted">Unassigned</div>
                    </a>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <a href="<?= e(url('admin/cases/index.php?status=assigned')) ?>" class="d-block p-2 border rounded-3 text-decoration-none text-dark bg-light">
                        <div class="fs-5 fw-bold text-info"><?= (int) ($st['assigned_cases'] ?? 0) ?></div>
                        <div class="small text-muted">Assigned</div>
                    </a>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <a href="<?= e(url('admin/cases/index.php?status=in_progress')) ?>" class="d-block p-2 border rounded-3 text-decoration-none text-dark bg-light">
                        <div class="fs-5 fw-bold text-secondary"><?= (int) ($st['in_progress_cases'] ?? 0) ?></div>
                        <div class="small text-muted">In Progress</div>
                    </a>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <a href="<?= e(url('admin/cases/index.php?status=awaiting_farmer')) ?>" class="d-block p-2 border rounded-3 text-decoration-none text-dark bg-light">
                        <div class="fs-5 fw-bold text-warning"><?= (int) ($st['awaiting_farmer_cases'] ?? 0) ?></div>
                        <div class="small text-muted">Awaiting Farmer</div>
                    </a>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <a href="<?= e(url('admin/cases/index.php?status=resolved')) ?>" class="d-block p-2 border rounded-3 text-decoration-none text-dark bg-light">
                        <div class="fs-5 fw-bold text-success"><?= (int) ($st['resolved_cases'] ?? 0) ?></div>
                        <div class="small text-muted">Resolved</div>
                    </a>
                </div>
                <div class="col-6 col-md-3 col-xl">
                    <a href="<?= e(url('admin/cases/index.php?priority=urgent')) ?>" class="d-block p-2 border rounded-3 text-decoration-none text-dark bg-light">
                        <div class="fs-5 fw-bold text-danger"><?= (int) ($st['urgent_cases'] ?? 0) ?></div>
                        <div class="small text-muted">Urgent</div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Chart Containers -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Monthly User Registrations</h2>
                </div>
                <div class="agri-card-body">
                    <div class="chart-box">
                        <canvas id="chartUserRegistrations"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Crop Case Statistics</h2>
                </div>
                <div class="agri-card-body">
                    <div class="chart-box">
                        <canvas id="chartCropCases"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Equipment Bookings by Category</h2>
                </div>
                <div class="agri-card-body">
                    <div class="chart-box">
                        <canvas id="chartEquipmentBookings"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="agri-card h-100">
                <div class="agri-card-header">
                    <h2 class="h6 fw-bold mb-0">Verified Payments by Method</h2>
                </div>
                <div class="agri-card-body">
                    <div class="chart-box">
                        <canvas id="chartPaymentSummary"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.AGRI_ADMIN_CHARTS = <?= json_encode($adminData['charts'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
<?php else: ?>
    <?php
    $moduleTitle = $pageTitle;
    $roleDashboardUrl = $adminBase;
    require dirname(__DIR__) . '/includes/dashboard_coming_soon.php';
    ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
