<?php
/**
 * AgriAssist - Shared Dashboard Header & Topbar Shell
 *
 * Expected variables from role header:
 * - string $pageTitle
 * - string $roleBadgeLabel
 * - string $roleDisplayName
 * - string $roleUserLabel
 * - string $roleInitials
 * - string $roleDashboardUrl
 * - string $roleSidebarPath
 * - string $activeSection
 * - array  $breadcrumbs (optional)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

if (!defined('AGRIASSIST_INIT')) {
    require_once dirname(__DIR__) . '/config/constants.php';
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth_check.php';

$sessionUser = currentUser();
if ($sessionUser !== null) {
    $roleUserLabel = $sessionUser['full_name'];
    $parts = preg_split('/\s+/', trim($sessionUser['full_name'])) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $initials .= strtoupper(substr($p, 0, 1));
    }
    if ($initials !== '') {
        $roleInitials = $initials;
    }
}

$resolvedTitle = pageTitle($pageTitle ?? ($roleDisplayName ?? 'Dashboard'));
$activeSection = $activeSection ?? 'dashboard';
$breadcrumbs = $breadcrumbs ?? [
    ['label' => $roleDisplayName ?? 'Dashboard', 'href' => $roleDashboardUrl ?? url()],
    ['label' => $pageTitle ?? 'Overview', 'href' => null],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($resolvedTitle) ?></title>

    <!-- Google Fonts: Space Grotesk (Headings) & Inter (Body/UI) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- AgriAssist FieldTech Premium Dashboard Styles -->
    <link rel="stylesheet" href="<?= e(asset('css/design-system.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/design-system.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= e(asset('css/typography.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/typography.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/components.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/dashboard.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/responsive.css') ?: '1' ?>">
</head>
<body class="dashboard-body">
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="dashboard-wrapper">
    <?php
    if (!empty($roleSidebarPath) && is_file($roleSidebarPath)) {
        require $roleSidebarPath;
    }
    ?>

    <div class="dashboard-main">
        <!-- Top Navigation Bar -->
        <header class="dashboard-topbar">
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <button type="button" class="topbar-icon-btn" id="sidebarToggleBtn" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-sm-block">
                    <span class="fw-semibold small text-muted"><?= e($roleDisplayName ?? 'Portal') ?></span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-md-3">
                <a href="<?= e(url()) ?>" class="btn btn-sm btn-agri-outline d-none d-md-inline-flex align-items-center gap-1">
                    <i class="bi bi-globe2"></i>
                    <span>Public Site</span>
                </a>

                <!-- Notifications Dropdown -->
                <?php
                $topbarNotifs = [];
                $unreadNotifCount = 0;
                if ($sessionUser !== null) {
                    $pdoNotif = getDBConnection();
                    if ($pdoNotif instanceof PDO) {
                        $nStmt = $pdoNotif->prepare(
                            'SELECT notification_id, title, message, is_read, created_at FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 3'
                        );
                        $nStmt->execute([':uid' => (int) $sessionUser['user_id']]);
                        $topbarNotifs = $nStmt->fetchAll();

                        $uStmt = $pdoNotif->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
                        $uStmt->execute([':uid' => (int) $sessionUser['user_id']]);
                        $unreadNotifCount = (int) $uStmt->fetchColumn();
                    }
                }
                ?>
                <div class="dropdown">
                    <button class="topbar-icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        <?php if ($unreadNotifCount > 0): ?>
                            <span class="notification-dot"></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border p-0" style="width: 300px;">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-semibold small">Notifications</span>
                            <span class="agri-badge agri-badge-neutral"><?= $unreadNotifCount ?> unread</span>
                        </div>
                        <div class="p-3 small text-muted">
                            <?php if (empty($topbarNotifs)): ?>
                                <div class="mb-2">No notifications yet.</div>
                            <?php else: ?>
                                <?php foreach ($topbarNotifs as $tn): ?>
                                    <a href="<?= e(url('notifications/index.php?open=' . (int) $tn['notification_id'])) ?>" class="d-block mb-2 pb-2 border-bottom text-decoration-none text-muted">
                                        <div class="fw-semibold text-dark"><?= e((string) $tn['title']) ?></div>
                                        <div><?= e((string) $tn['message']) ?></div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <a href="<?= e(url('notifications/index.php')) ?>" class="text-decoration-none fw-semibold">
                                View all notifications
                            </a>
                        </div>
                    </div>
                </div>

                <!-- User Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light border d-flex align-items-center gap-2 py-1 px-2 rounded-3"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if (!empty($sessionUser['profile_image'])): ?>
                            <img src="<?= e(url((string) $sessionUser['profile_image'])) ?>" alt=""
                                 class="rounded-circle" style="width: 34px; height: 34px; object-fit: cover;">
                        <?php else: ?>
                            <span class="user-avatar-pill"><?= e($roleInitials ?? 'AA') ?></span>
                        <?php endif; ?>
                        <span class="d-none d-md-inline small fw-semibold text-dark"><?= e($roleUserLabel ?? 'User') ?></span>
                        <i class="bi bi-chevron-down small text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                        <?php
                        $profileLink = match ($sessionUser['role'] ?? '') {
                            'farmer' => url('farmer/profile.php'),
                            'expert' => url('expert/profile.php'),
                            'owner'  => url('owner/profile.php'),
                            'admin'  => url('admin/users/view.php?id=' . (int) ($sessionUser['user_id'] ?? 0)),
                            default  => ($roleDashboardUrl ?? '#'),
                        };
                        ?>
                        <li>
                            <a class="dropdown-item small" href="<?= e($profileLink) ?>">
                                <i class="bi bi-person me-2"></i>My Profile
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small" href="<?= e(($roleDashboardUrl ?? '#') . '?section=notifications') ?>">
                                <i class="bi bi-bell me-2"></i>Notifications
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= e(url('auth/logout.php')) ?>" method="POST" class="m-0">
                                <?= csrfField() ?>
                                <button type="submit" class="dropdown-item small text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="dashboard-content">
            <div class="page-header">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb agri-breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= e(url()) ?>">Home</a></li>
                            <?php foreach ($breadcrumbs as $crumb): ?>
                                <?php if (!empty($crumb['href'])): ?>
                                    <li class="breadcrumb-item"><a href="<?= e($crumb['href']) ?>"><?= e($crumb['label']) ?></a></li>
                                <?php else: ?>
                                    <li class="breadcrumb-item active" aria-current="page"><?= e($crumb['label']) ?></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                    <h1 class="page-header-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
                </div>
            </div>
