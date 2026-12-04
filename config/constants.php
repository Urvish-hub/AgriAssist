<?php
/**
 * AgriAssist - Application Constants & Environment Configuration
 *
 * Centralizes application-wide paths, URLs, database settings, and
 * upload directory constants. Environment variables can override defaults.
 */

declare(strict_types=1);

// Prevent direct HTTP access to this configuration file
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

// Never expose raw PHP errors or stack traces to public visitors
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (!defined('AGRIASSIST_INIT')) {
    define('AGRIASSIST_INIT', true);
}

// Filesystem base path
define('BASE_PATH', dirname(__DIR__));

// Load local .env file if present (without overriding existing OS environment variables)
$envFile = BASE_PATH . DIRECTORY_SEPARATOR . '.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $trimmed, 2);
        $k = trim($k);
        $v = trim($v);
        if (
            (str_starts_with($v, '"') && str_ends_with($v, '"'))
            || (str_starts_with($v, "'") && str_ends_with($v, "'"))
        ) {
            $v = substr($v, 1, -1);
        }
        if ($k !== '' && getenv($k) === false) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $v;
        }
    }
}

// Application metadata
define('APP_NAME', 'AgriAssist');
define('APP_FULL_NAME', 'AgriAssist – Agricultural Assistance and Equipment Rental Management System');
define('APP_TAGLINE', 'Smart Agricultural Assistance for Every Farmer');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: (getenv('AGRIASSIST_ENV') ?: 'production'));

// Auto-detect base URL relative to web server document root (supports localhost/AgriAssist and virtual hosts)
if (!defined('BASE_URL')) {
    $envBaseUrl = getenv('AGRIASSIST_BASE_URL');
    if ($envBaseUrl !== false) {
        define('BASE_URL', rtrim($envBaseUrl, '/'));
    } elseif (PHP_SAPI === 'cli') {
        define('BASE_URL', '');
    } else {
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $appRoot = realpath(BASE_PATH);
        $detectedBase = '';

        if ($docRoot !== false && $appRoot !== false) {
            $normalizedDoc = str_replace('\\', '/', $docRoot);
            $normalizedApp = str_replace('\\', '/', $appRoot);
            if (stripos($normalizedApp, $normalizedDoc) === 0) {
                $detectedBase = rtrim(substr($normalizedApp, strlen($normalizedDoc)), '/');
            }
        }
        define('BASE_URL', $detectedBase);
    }
}

// Database configuration (Laragon defaults; override via environment variables in production)
define('DB_HOST', getenv('AGRIASSIST_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('AGRIASSIST_DB_NAME') ?: 'agriassist');
define('DB_USER', getenv('AGRIASSIST_DB_USER') ?: 'root');
define('DB_PASS', getenv('AGRIASSIST_DB_PASS') !== false ? (string) getenv('AGRIASSIST_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Upload directories & limits
define('UPLOAD_BASE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('UPLOAD_PROFILES_PATH', UPLOAD_BASE_PATH . DIRECTORY_SEPARATOR . 'profiles');
define('UPLOAD_CROPS_PATH', UPLOAD_BASE_PATH . DIRECTORY_SEPARATOR . 'crops');
define('UPLOAD_EQUIPMENT_PATH', UPLOAD_BASE_PATH . DIRECTORY_SEPARATOR . 'equipment');
define('UPLOAD_PAYMENTS_PATH', UPLOAD_BASE_PATH . DIRECTORY_SEPARATOR . 'payments');
define('UPLOAD_BLOGS_PATH', UPLOAD_BASE_PATH . DIRECTORY_SEPARATOR . 'blogs');
define('UPLOAD_INQUIRIES_PATH', UPLOAD_BASE_PATH . DIRECTORY_SEPARATOR . 'inquiries');

define('MAX_UPLOAD_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB
