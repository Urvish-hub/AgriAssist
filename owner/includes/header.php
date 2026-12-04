<?php
/**
 * AgriAssist - Equipment Owner Dashboard Header Wrapper
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$roleBadgeLabel   = 'Owner';
$roleDisplayName  = 'Equipment Owner Portal';
$roleUserLabel    = 'Owner User (Demo)';
$roleInitials     = 'OW';
$roleDashboardUrl = url('owner/dashboard.php');
$roleSidebarPath  = __DIR__ . '/sidebar.php';

require dirname(__DIR__, 2) . '/includes/dashboard_header.php';
