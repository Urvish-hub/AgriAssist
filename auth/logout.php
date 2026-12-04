<?php
/**
 * AgriAssist - Secure Logout Handler
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

initSecureSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
}

destroyAuthSession();
redirect('auth/login.php');
