<?php
/**
 * AgriAssist - AJAX Forgot Password Endpoint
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

$email = strtolower(trim((string) ($_POST['email'] ?? '')));

try {
    $model  = new AuthModel();
    $result = $model->requestPasswordReset($email);

    if ($result['success']) {
        $_SESSION['reset_otp_email'] = $email;
        echo json_encode([
            'success'  => true,
            'message'  => $result['message'],
            'redirect' => url('auth/verify_reset_otp.php'),
        ]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $result['message']]);
} catch (Throwable $e) {
    error_log('[AgriAssist AJAX Forgot Password Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to process request right now.']);
}
