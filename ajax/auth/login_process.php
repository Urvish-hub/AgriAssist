<?php
/**
 * AgriAssist - AJAX Login Endpoint
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/models/AuthModel.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

initSecureSession();
requireValidCsrf(true);

$email     = (string) ($_POST['email'] ?? '');
$password  = (string) ($_POST['password'] ?? '');
$ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

try {
    $model  = new AuthModel();
    $result = $model->loginUser($email, $password, $ipAddress);

    if ($result['success'] && !empty($result['user'])) {
        session_regenerate_id(true);
        $_SESSION['auth_user'] = $result['user'];

        echo json_encode([
            'success'  => true,
            'message'  => 'Login successful. Redirecting to your dashboard...',
            'redirect' => url(roleDashboardPath($result['user']['role'])),
        ]);
        exit;
    }

    http_response_code(401);
    echo json_encode(['success' => false, 'message' => $result['message']]);
} catch (Throwable $e) {
    error_log('[AgriAssist AJAX Login Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Login failed. Please try again.']);
}
