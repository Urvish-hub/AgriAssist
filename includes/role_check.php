<?php
/**
 * AgriAssist - Role-Based Authorization Helpers
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/auth_check.php';

/**
 * Enforces that the authenticated user holds one of the allowed roles.
 *
 * @param string|array<int, string> $allowedRoles
 * @return array{user_id: int, full_name: string, email: string, role: string}
 */
function requireRole(string|array $allowedRoles, bool $isAjax = false): array
{
    $user = requireLogin($isAjax);
    $roles = (array) $allowedRoles;

    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => 'Access denied. You do not have permission for this resource.',
            ]);
            exit;
        }

        // Render clean 403 page without leaking sensitive data
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Access Denied | AgriAssist</title></head>';
        echo '<body style="font-family:Inter,Arial,sans-serif;background:#EDE9DC;color:#202A25;padding:48px 16px;text-align:center;">';
        echo '<div style="max-width:480px;margin:0 auto;background:#FFFFFF;border:1px solid #D8D9CD;border-radius:10px;padding:32px;">';
        echo '<h1 style="margin:0 0 12px;color:#172B27;">403 &mdash; Access Denied</h1>';
        echo '<p style="margin:0 0 24px;color:#66716A;">You do not have permission to access this page.</p>';
        echo '<a href="' . e(url(roleDashboardPath($user['role']))) . '" style="display:inline-block;background:#172B27;color:#FFFFFF;padding:10px 20px;border-radius:6px;text-decoration:none;font-weight:600;">Return to Your Dashboard</a>';
        echo '</div></body></html>';
        exit;
    }

    return $user;
}
