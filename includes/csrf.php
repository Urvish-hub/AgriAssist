<?php
/**
 * AgriAssist - Secure Session Initialization & CSRF Protection
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

/**
 * Starts a PHP session with hardened cookie parameters.
 */
function initSecureSession(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Returns the active CSRF token, generating one if needed.
 */
function csrfToken(): string
{
    initSecureSession();

    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/**
 * Outputs a hidden CSRF token input field.
 */
function csrfField(): string
{
    $token = htmlspecialchars(csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Verifies a submitted CSRF token in constant time.
 */
function verifyCsrfToken(?string $submittedToken): bool
{
    initSecureSession();

    if (empty($_SESSION['_csrf_token']) || !is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    return hash_equals($_SESSION['_csrf_token'], $submittedToken);
}

/**
 * Enforces CSRF validation for state-changing POST requests.
 */
function requireValidCsrf(bool $isAjax = false): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!verifyCsrfToken(is_string($token) ? $token : null)) {
        http_response_code(403);
        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => 'Invalid or expired security token. Please refresh and try again.',
            ]);
            exit;
        }
        exit('Invalid or expired security token.');
    }
}
