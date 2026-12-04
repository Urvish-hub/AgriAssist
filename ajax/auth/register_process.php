<?php
/**
 * AgriAssist - AJAX Registration Endpoint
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

try {
    $model = new AuthModel();
    $result = $model->registerUser(
        (string) ($_POST['role'] ?? ''),
        (string) ($_POST['full_name'] ?? ''),
        (string) ($_POST['email'] ?? ''),
        (string) ($_POST['phone'] ?? ''),
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['confirm_password'] ?? ''),
        isset($_POST['terms']) && ($_POST['terms'] === '1' || $_POST['terms'] === 'on' || $_POST['terms'] === 'true')
    );

    if ($result['success']) {
        $_SESSION['pending_otp_email']   = $result['email'];
        $_SESSION['pending_otp_purpose'] = 'registration';

        if (!empty($result['mail_status']['sent'])) {
            echo json_encode([
                'success'  => true,
                'message'  => 'Account created! A 6-digit verification OTP has been sent to your email. Redirecting...',
                'redirect' => url('auth/verify_otp.php'),
            ]);
            exit;
        }

        // SMTP failed or unconfigured: keep account pending_verification, allow resend, do NOT show success
        $friendlyError = !empty($result['mail_status']['error'])
            ? (string) $result['mail_status']['error']
            : 'Account created as unverified, but we could not send the verification OTP email right now. Please retry on the verification page.';

        http_response_code(422);
        echo json_encode([
            'success'    => false,
            'message'    => $friendlyError,
            'verify_url' => url('auth/verify_otp.php'),
        ]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $result['message']]);
} catch (Throwable $e) {
    error_log('[AgriAssist AJAX Register Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred. Please try again.']);
}
