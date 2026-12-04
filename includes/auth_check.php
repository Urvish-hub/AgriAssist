<?php
/**
 * AgriAssist - Authentication Session Helpers
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

if (!defined('AGRIASSIST_INIT')) {
    require_once dirname(__DIR__) . '/config/constants.php';
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once dirname(__DIR__) . '/config/db.php';

/**
 * Returns the authenticated user array from session, or null.
 * Verifies live account status in DB once per request so blocked/rejected
 * users cannot continue accessing protected pages.
 *
 * @return array{user_id: int, full_name: string, email: string, role: string, profile_image?: ?string}|null
 */
function currentUser(): ?array
{
    static $verifiedInRequest = false;

    initSecureSession();

    if (
        empty($_SESSION['auth_user'])
        || !is_array($_SESSION['auth_user'])
        || empty($_SESSION['auth_user']['user_id'])
        || empty($_SESSION['auth_user']['role'])
    ) {
        return null;
    }

    if (!$verifiedInRequest) {
        $verifiedInRequest = true;
        $pdo = getDBConnection();
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare(
                'SELECT full_name, role, status, approval_status, email_verified_at, profile_image
                 FROM users WHERE user_id = :id LIMIT 1'
            );
            $stmt->execute([':id' => (int) $_SESSION['auth_user']['user_id']]);
            $row = $stmt->fetch();

            $isValid = $row
                && $row['status'] === 'active'
                && $row['email_verified_at'] !== null
                && (!in_array($row['role'], ['expert', 'owner'], true) || $row['approval_status'] === 'approved');

            if (!$isValid) {
                destroyAuthSession();
                return null;
            }

            $_SESSION['auth_user']['full_name']     = (string) $row['full_name'];
            $_SESSION['auth_user']['role']          = (string) $row['role'];
            $_SESSION['auth_user']['profile_image'] = $row['profile_image'] !== null ? (string) $row['profile_image'] : null;
        }
    }

    return $_SESSION['auth_user'];
}

/**
 * Checks whether a user is currently authenticated.
 */
function isLoggedIn(): bool
{
    return currentUser() !== null;
}

/**
 * Returns the dashboard path for a given user role.
 */
function roleDashboardPath(string $role): string
{
    return match ($role) {
        'admin'  => 'admin/dashboard.php',
        'farmer' => 'farmer/dashboard.php',
        'expert' => 'expert/dashboard.php',
        'owner'  => 'owner/dashboard.php',
        default  => 'auth/login.php',
    };
}

/**
 * Requires an authenticated session; otherwise redirects or returns 401 JSON.
 *
 * @return array{user_id: int, full_name: string, email: string, role: string}
 */
function requireLogin(bool $isAjax = false): array
{
    $user = currentUser();
    if ($user === null) {
        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => 'Authentication required.',
            ]);
            exit;
        }
        redirect('auth/login.php');
    }

    return $user;
}

/**
 * Destroys the current session and expires the session cookie.
 */
function destroyAuthSession(): void
{
    initSecureSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
