<?php
/**
 * AgriAssist - AJAX Resend OTP Endpoint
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

$purpose = (string) ($_POST['purpose'] ?? ($_SESSION['pending_otp_purpose'] ?? 'registration'));
$email   = $purpose === 'password_reset'
    ? (string) ($_SESSION['reset_otp_email'] ?? ($_POST['email'] ?? ''))
    : (string) ($_SESSION['pending_otp_email'] ?? ($_POST['email'] ?? ''));

try {
    $model  = new AuthModel();
    $result = $model->resendOtp($email, $purpose);

    if ($result['success'] && !empty($result['mail_status']['sent'])) {
        echo json_encode([
            'success' => true,
            'message' => 'A new 6-digit verification OTP has been sent to your email.',
        ]);
        exit;
    }

    $errorMsg = $result['success']
        ? ((string) ($result['mail_status']['error'] ?? 'Unable to send verification email right now.'))
        : $result['message'];

    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $errorMsg]);
} catch (Throwable $e) {
    error_log('[AgriAssist AJAX Resend OTP Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to resend OTP right now.']);
}
