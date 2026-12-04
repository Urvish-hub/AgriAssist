<?php
/**
 * AgriAssist - Agricultural Expert Dashboard Footer Wrapper
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require dirname(__DIR__, 2) . '/includes/dashboard_footer.php';
