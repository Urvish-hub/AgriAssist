<?php
/**
 * AgriAssist - Admin Analytics & Reports (Phase 14)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/AnalyticsModel.php';

requireRole('admin');

$preset      = (string) ($_GET['preset'] ?? 'all');
$customStart = (string) ($_GET['start'] ?? '');
$customEnd   = (string) ($_GET['end'] ?? '');
$range       = AnalyticsModel::resolveDateRange($preset, $customStart, $customEnd);

$model  = new AnalyticsModel();
$stats  = $model->getOverviewStats($range);
$charts = $model->getChartsData($range);

$pageTitle     = 'Analytics & Reports';
$activeSection = 'analytics';
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'Analytics & Reports', 'href' => null],
];

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Platform Analytics &amp; CSV Reports</h1>
        <p class="text-muted small mb-0">Live database aggregations &mdash; Range: <strong><?= e($range['label']) ?></strong></p>
    </div>
</div>

<!-- Date Filters -->
<div class="agri-card mb-4">
    <div class="agri-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Date Preset</label>
                <select name="preset" class="form-select form-select-sm">
                    <option value="all" <?= $range['preset'] === 'all' ? 'selected' : '' ?>>All Time</option>
                    <option value="7d" <?= $range['preset'] === '7d' ? 'selected' : '' ?>>Last 7 Days</option>
                    <option value="30d" <?= $range['preset'] === '30d' ? 'selected' : '' ?>>Last 30 Days</option>
                    <option value="90d" <?= $range['preset'] === '90d' ? 'selected' : '' ?>>Last 90 Days</option>
                    <option value="year" <?= $range['preset'] === 'year' ? 'selected' : '' ?>>This Year</option>
                    <option value="custom" <?= $range['preset'] === 'custom' ? 'selected' : '' ?>>Custom Range</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Start Date</label>
                <input type="date" name="start" class="form-control form-control-sm" value="<?= e($customStart) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">End Date</label>
                <input type="date" name="end" class="form-control form-control-sm" value="<?= e($customEnd) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-agri flex-grow-1">Apply Filter</button>
                <a href="<?= e(url('admin/analytics/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Overview Metrics -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total Users', $stats['total_users'], 'Active F:' . $stats['active_farmers'] . ' / E:' . $stats['active_experts'] . ' / O:' . $stats['active_owners']],
        ['Pending User Approvals', $stats['pending_approvals'], 'Experts & Owners awaiting review'],
        ['Crop Cases', $stats['total_cases'], 'Open: ' . $stats['open_cases'] . ' | Resolved: ' . $stats['resolved_cases']],
        ['Equipment Listings', $stats['total_equipment'], 'Pending approval: ' . $stats['pending_equipment']],
        ['Equipment Bookings', $stats['total_bookings'], 'Conf: ' . $stats['confirmed_bookings'] . ' | Comp: ' . $stats['completed_bookings']],
        ['Verified Payments', '₹' . number_format((float) $stats['verified_amount'], 2), $stats['verified_payments'] . ' verified | ' . $stats['pending_payments'] . ' pending'],
        ['Pending Refunds', $stats['pending_refunds'], 'Awaiting admin processing'],
        ['Community & Blogs', $stats['total_forum_posts'] . ' / ' . $stats['published_blogs'], 'Forum posts / Published blogs'],
        ['Support Inquiries', $stats['pending_inquiries'] + $stats['resolved_inquiries'], 'Open: ' . $stats['pending_inquiries'] . ' | Resolved: ' . $stats['resolved_inquiries']],
    ];
    foreach ($cards as [$lbl, $val, $meta]): ?>
        <div class="col-sm-6 col-xl-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label"><?= e($lbl) ?></div>
                    <div class="stat-value"><?= e((string) $val) ?></div>
                    <div class="stat-meta"><?= e($meta) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- CSV Exports -->
<div class="agri-card mb-4">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Downloadable CSV Reports (<?= e($range['label']) ?>)</h2>
    </div>
    <div class="agri-card-body d-flex flex-wrap gap-2">
        <?php
        $exportTypes = [
            'users'      => 'User Registrations',
            'crop_cases' => 'Crop Cases',
            'equipment'  => 'Equipment Listings',
            'bookings'   => 'Equipment Bookings',
            'payments'   => 'Payments',
            'refunds'    => 'Refunds',
            'inquiries'  => 'Inquiries',
        ];
        foreach ($exportTypes as $tKey => $tLabel):
            $q = http_build_query(['type' => $tKey, 'preset' => $range['preset'], 'start' => $customStart, 'end' => $customEnd]);
        ?>
            <a href="<?= e(url('admin/analytics/export.php?' . $q)) ?>" class="btn btn-sm btn-outline-success">
                <i class="bi bi-download me-1"></i><?= e($tLabel) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Live Aggregation Charts -->
<div class="row g-4">
    <?php
    $chartConfigs = [
        ['anChartReg', 'User Registration Trend', $charts['registrations']],
        ['anChartCases', 'Crop Cases by Status', $charts['crop_cases']],
        ['anChartBookings', 'Equipment Bookings Trend', $charts['bookings_trend']],
        ['anChartEqCat', 'Bookings by Equipment Category', $charts['equipment_categories']],
        ['anChartPayments', 'Payments by Status', $charts['payments']],
        ['anChartInq', 'Inquiries by Status', $charts['inquiries']],
    ];
    foreach ($chartConfigs as [$cid, $ctitle, $cdata]): ?>
        <div class="col-lg-6">
            <div class="agri-card h-100">
                <div class="agri-card-header"><h2 class="h6 fw-bold mb-0"><?= e($ctitle) ?></h2></div>
                <div class="agri-card-body">
                    <?php if (empty($cdata)): ?>
                        <div class="text-muted small py-4 text-center">No records available for the selected range.</div>
                    <?php else: ?>
                        <div class="chart-box"><canvas id="<?= e($cid) ?>"></canvas></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    const datasets = <?= json_encode([
        'anChartReg'      => $charts['registrations'],
        'anChartCases'    => $charts['crop_cases'],
        'anChartBookings' => $charts['bookings_trend'],
        'anChartEqCat'    => $charts['equipment_categories'],
        'anChartPayments' => $charts['payments'],
        'anChartInq'      => $charts['inquiries'],
    ]) ?>;

    Object.entries(datasets).forEach(([id, rows]) => {
        const el = document.getElementById(id);
        if (!el || !rows.length) return;
        new Chart(el, {
            type: 'bar',
            data: {
                labels: rows.map(r => r.label),
                datasets: [{
                    label: 'Count',
                    data: rows.map(r => Number(r.cnt)),
                    backgroundColor: '#28443A'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
