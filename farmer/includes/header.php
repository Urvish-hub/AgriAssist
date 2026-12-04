<?php
/**
 * AgriAssist - Farmer Dashboard Header Wrapper
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$roleBadgeLabel   = 'Farmer';
$roleDisplayName  = 'Farmer Portal';
$roleUserLabel    = 'Farmer User (Demo)';
$roleInitials     = 'FM';
$roleDashboardUrl = url('farmer/dashboard.php');
$roleSidebarPath  = __DIR__ . '/sidebar.php';

require dirname(__DIR__, 2) . '/includes/dashboard_header.php';
