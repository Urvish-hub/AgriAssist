<?php
/**
 * AgriAssist - AJAX Registration OTP Verification Endpoint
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

$email = (string) ($_SESSION['pending_otp_email'] ?? ($_POST['email'] ?? ''));
$otp   = (string) ($_POST['otp'] ?? '');

try {
    $model  = new AuthModel();
    $result = $model->verifyOtp($email, $otp, 'registration');

    if ($result['success']) {
        unset($_SESSION['pending_otp_email'], $_SESSION['pending_otp_purpose']);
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
    error_log('[AgriAssist AJAX Verify OTP Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Verification failed. Please try again.']);
}
