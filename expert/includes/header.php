<?php
/**
 * AgriAssist - Agricultural Expert Dashboard Header Wrapper
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$roleBadgeLabel   = 'Expert';
$roleDisplayName  = 'Agricultural Expert Portal';
$roleUserLabel    = 'Dr. Expert (Demo)';
$roleInitials     = 'EX';
$roleDashboardUrl = url('expert/dashboard.php');
$roleSidebarPath  = __DIR__ . '/sidebar.php';

require dirname(__DIR__, 2) . '/includes/dashboard_header.php';
