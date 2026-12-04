<?php
/**
 * AgriAssist - AJAX Reset Password Endpoint
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/models/AuthModel.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

initSecureSession();
requireValidCsrf(true);

$resetAuth = $_SESSION['password_reset_auth'] ?? null;
if (!is_array($resetAuth) || empty($resetAuth['user_id']) || empty($resetAuth['token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Password reset session expired. Please request a new OTP.']);
    exit;
}

try {
    $model  = new AuthModel();
    $result = $model->completePasswordReset(
        (int) $resetAuth['user_id'],
        (string) $resetAuth['token'],
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['confirm_password'] ?? '')
    );

    if ($result['success']) {
        unset($_SESSION['password_reset_auth']);
        echo json_encode([
            'success'  => true,
            'message'  => $result['message'],
            'redirect' => url('auth/login.php'),
        ]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $result['message']]);
} catch (Throwable $e) {
    error_log('[AgriAssist AJAX Reset Password Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to reset password.']);
}
