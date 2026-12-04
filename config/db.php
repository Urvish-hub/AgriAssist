<?php
/**
 * AgriAssist - PDO Database Connection
 *
 * Provides a reusable, UTF-8 (utf8mb4) PDO connection with exception mode
 * enabled and safe error handling that never leaks credentials to visitors.
 */

declare(strict_types=1);

// Prevent direct HTTP access to this configuration file
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/constants.php';

/**
 * Returns a shared PDO database connection instance, or null on failure.
 *
 * Connection errors are logged server-side and never exposed to public output.
 */
function getDBConnection(): ?PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Log technical details server-side only; never print credentials or stack traces
        error_log('[AgriAssist DB Error] Connection failed: ' . $e->getMessage());
        return null;
    }
}
