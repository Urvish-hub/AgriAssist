<?php
/**
 * AgriAssist - Agricultural Expert Dashboard (Live Database Integration)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/DashboardModel.php';

$authUser = requireRole('expert');
$expertId = (int) $authUser['user_id'];

$expertBase = url('expert/dashboard.php');
ob_start();
require __DIR__ . '/includes/sidebar.php';
ob_end_clean();

$resolved = resolveDashboardSection($sidebarMenu, (string) ($_GET['section'] ?? 'dashboard'));
$activeSection = $resolved['slug'];
$pageTitle = $activeSection === 'dashboard' ? 'Expert Dashboard' : $resolved['title'];

$breadcrumbs = [['label' => 'Expert', 'href' => $expertBase]];
if ($resolved['parent'] !== null) {
    $breadcrumbs[] = ['label' => $resolved['parent'], 'href' => $expertBase];
}
$breadcrumbs[] = ['label' => $pageTitle, 'href' => null];

require __DIR__ . '/includes/header.php';
?>

<?php if ($activeSection === 'dashboard'): ?>
    <?php
    $userId     = $expertId;
    $profileUrl = url('expert/profile.php');
    require dirname(__DIR__) . '/includes/profile_completion_banner.php';

    $dashModel  = new DashboardModel();
    $expertData = $dashModel->getExpertDashboard($expertId);
    $st         = $expertData['stats'];

    $expertStats = [
        ['label' => 'Assigned Cases', 'value' => (string) $st['assigned_cases'], 'meta' => (int) ($st['new_assignments'] ?? 0) . ' new assignments', 'icon' => 'bi-clipboard2-pulse', 'tone' => ''],
        ['label' => 'Pending Cases', 'value' => (string) $st['pending_cases'], 'meta' => (int) ($st['awaiting_farmer'] ?? 0) . ' awaiting farmer info', 'icon' => 'bi-hourglass-split', 'tone' => 'stat-icon-warning'],
        ['label' => 'Urgent Cases', 'value' => (string) ($st['urgent_cases'] ?? 0), 'meta' => 'High-priority active cases', 'icon' => 'bi-exclamation-triangle', 'tone' => 'stat-icon-danger'],
        ['label' => 'Resolved Cases', 'value' => (string) $st['resolved_cases'], 'meta' => 'Completed advisories', 'icon' => 'bi-check2-circle', 'tone' => 'stat-icon-success'],
        ['label' => 'Total Responses', 'value' => (string) $st['total_responses'], 'meta' => 'Submitted advisories', 'icon' => 'bi-chat-square-text', 'tone' => 'stat-icon-success'],
        ['label' => 'Assigned Inquiries', 'value' => (string) $st['assigned_inquiries'], 'meta' => 'Private farmer queries', 'icon' => 'bi-envelope-open', 'tone' => ''],
    ];
    ?>

    <!-- Statistic Cards -->
    <div class="row g-3 mb-4">
        <?php foreach ($expertStats as $stat): ?>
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
                    <h2 class="h6 fw-bold mb-0">Assigned Crop Cases</h2>
                    <a href="<?= e(url('expert/cases.php')) ?>" class="small text-decoration-none fw-semibold">View All</a>
                </div>
                <?php if (empty($expertData['recent_cases'])): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-clipboard2-pulse"></i>
                        <div class="fw-semibold text-dark">No crop cases assigned yet.</div>
                    </div>
                <?php else: ?>
                    <div class="agri-table-wrap">
                        <table class="table agri-table">
                            <thead>
                                <tr>
                                    <th>Case</th>
                                    <th>Crop</th>
                                    <th>District</th>
                                    <th>Priority</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expertData['recent_cases'] as $c): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <a href="<?= e(url('expert/view_case.php?id=' . (int) $c['case_id'])) ?>" class="text-decoration-none text-dark">
                                                <?= e((string) $c['problem_title']) ?>
                                            </a>
                                        </td>
                                        <td><?= e((string) $c['crop_name']) ?></td>
                                        <td><?= e((string) $c['district']) ?></td>
                                        <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $c['priority']) ?></span></td>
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
                    <h2 class="h6 fw-bold mb-0">Assigned Farmer Inquiries</h2>
                    <a href="<?= e($expertBase . '?section=assigned-inquiries') ?>" class="small text-decoration-none fw-semibold">View All</a>
                </div>
                <div class="agri-card-body small">
                    <?php if (empty($expertData['recent_inquiries'])): ?>
                        <div class="empty-state py-4">
                            <i class="bi bi-envelope-open"></i>
                            <div class="fw-semibold text-dark">No inquiries assigned yet.</div>
                        </div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($expertData['recent_inquiries'] as $iq): ?>
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="fw-semibold"><?= e((string) $iq['subject']) ?></span>
                                        <span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $iq['status']) ?></span>
                                    </div>
                                    <div class="text-muted">Priority: <?= e((string) $iq['priority']) ?></div>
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
                    <h2 class="h6 fw-bold mb-0">My Agricultural Blogs</h2>
                    <a href="<?= e($expertBase . '?section=create-blog') ?>" class="btn btn-sm btn-agri">Create Blog</a>
                </div>
                <div class="agri-card-body small">
                    <?php if (empty($expertData['recent_blogs'])): ?>
                        <div class="text-muted py-2 text-center">No blogs authored yet.</div>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <?php foreach ($expertData['recent_blogs'] as $b): ?>
                                <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                    <span class="fw-semibold"><?= e((string) $b['title']) ?></span>
                                    <span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $b['status']) ?></span>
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
    $roleDashboardUrl = $expertBase;
    require dirname(__DIR__) . '/includes/dashboard_coming_soon.php';
    ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
