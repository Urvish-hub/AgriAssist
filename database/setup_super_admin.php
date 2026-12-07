<?php
/**
 * AgriAssist - CLI One-Time Initial Super Admin Setup Script
 *
 * Usage (from CLI only):
 *   php database/setup_super_admin.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('403 Forbidden: CLI access only.');
}

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/models/AuthModel.php';

$lockFile    = dirname(__DIR__) . '/config/.admin_setup_locked';
$authModel   = new AuthModel();
$adminExists = $authModel->adminExists();
$hasLockFile = is_file($lockFile);

if ($adminExists) {
    fwrite(STDERR, "ERROR: Initial Super Admin setup is disabled because an administrator account already exists.\n");
    exit(1);
}
if ($hasLockFile) {
    if (in_array('--unlock', $argv ?? [], true)) {
        @unlink($lockFile);
        echo "Removed stale config/.admin_setup_locked (verified 0 Admin accounts in database).\n";
    } else {
        fwrite(STDERR, "ERROR: Setup is locked by config/.admin_setup_locked even though 0 Admin accounts exist in the database.\n");
        fwrite(STDERR, "Run: php database/setup_super_admin.php --unlock\n");
        exit(1);
    }
}

echo "=== AgriAssist Initial Super Admin Setup (CLI) ===\n";
echo "Admin Full Name: ";
$fullName = trim((string) fgets(STDIN));

echo "Admin Email Address: ";
$email = trim((string) fgets(STDIN));

echo "Admin Password (min 8 chars, letter + number): ";
$password = trim((string) fgets(STDIN));

echo "Confirm Password: ";
$confirm = trim((string) fgets(STDIN));

$result = $authModel->createInitialSuperAdmin($fullName, $email, $password, $confirm);

if ($result['success']) {
    echo "\n[SUCCESS] {$result['message']}\n";
    echo "You can now log in at /AgriAssist/auth/login.php\n";
    exit(0);
}

fwrite(STDERR, "\n[ERROR] {$result['message']}\n");
exit(1);
