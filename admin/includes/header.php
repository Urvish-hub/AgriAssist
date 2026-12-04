<?php
/**
 * AgriAssist - Admin Dashboard Header Wrapper
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$roleBadgeLabel   = 'Admin';
$roleDisplayName  = 'Administrator Portal';
$roleUserLabel    = 'Admin User (Demo)';
$roleInitials     = 'AD';
$roleDashboardUrl = url('admin/dashboard.php');
$roleSidebarPath  = __DIR__ . '/sidebar.php';

require dirname(__DIR__, 2) . '/includes/dashboard_header.php';
