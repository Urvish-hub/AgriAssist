<?php
/**
 * AgriAssist - Production Gmail SMTP Configuration & OTP Mailer
 *
 * Reads SMTP credentials from .env / environment variables.
 * Never hardcodes real App Passwords or logs OTP codes.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

if (!defined('AGRIASSIST_INIT')) {
    require_once __DIR__ . '/constants.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

// Gmail SMTP Settings (STARTTLS on port 587)
define('SMTP_HOST', getenv('AGRIASSIST_SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', (int) (getenv('AGRIASSIST_SMTP_PORT') ?: 587));
define('SMTP_USERNAME', getenv('AGRIASSIST_SMTP_USER') ?: 'urvishsatapara@gmail.com');
define('SMTP_PASSWORD', getenv('AGRIASSIST_SMTP_PASS') ?: '');
define('SMTP_ENCRYPTION', getenv('AGRIASSIST_SMTP_ENCRYPTION') ?: 'tls');
define('MAIL_FROM_EMAIL', getenv('AGRIASSIST_MAIL_FROM_EMAIL') ?: SMTP_USERNAME);
define('MAIL_FROM_NAME', getenv('AGRIASSIST_MAIL_FROM_NAME') ?: 'AgriAssist');

/**
 * Checks whether Gmail SMTP credentials are configured with a real App Password.
 */
function isSmtpConfigured(): bool
{
    return SMTP_HOST !== ''
        && SMTP_USERNAME !== ''
        && SMTP_PASSWORD !== ''
        && SMTP_PASSWORD !== 'PASTE_YOUR_16_CHAR_GOOGLE_APP_PASSWORD_HERE';
}

/**
 * Renders the responsive AgriAssist-branded HTML email template for OTP delivery.
 */
function buildOtpEmailHtml(string $recipientName, string $otpCode, string $purpose): string
{
    $safeName = htmlspecialchars($recipientName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeOtp  = htmlspecialchars($otpCode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $heading = $purpose === 'password_reset'
        ? 'Reset Your AgriAssist Password'
        : 'Verify your AgriAssist account';

    $intro = $purpose === 'password_reset'
        ? 'We received a request to reset the password for your AgriAssist account. Use the verification code below to continue.'
        : 'Thank you for registering with AgriAssist. Enter the six-digit verification code below to verify your email address.';

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$heading}</title>
</head>
<body style="margin:0;padding:0;background-color:#EDE9DC;font-family:Inter,Arial,sans-serif;color:#202A25;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#EDE9DC;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#FFFFFF;border:1px solid #D8D9CD;border-radius:10px;overflow:hidden;">
          <tr>
            <td style="background-color:#172B27;padding:24px 28px;">
              <span style="font-size:20px;font-weight:700;color:#FFFFFF;letter-spacing:-0.02em;">
                AgriAssist<span style="color:#B9E769;">.</span>
              </span>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <h1 style="margin:0 0 12px;font-size:22px;color:#172B27;">{$heading}</h1>
              <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#202A25;">Hello {$safeName},</p>
              <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#202A25;">{$intro}</p>
              <div style="background-color:#EDE9DC;border:1px solid #D8D9CD;border-radius:8px;padding:18px;text-align:center;margin:0 0 22px;">
                <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#28443A;margin-bottom:6px;">
                  One-Time Verification Code
                </div>
                <div style="font-size:32px;font-weight:700;letter-spacing:8px;color:#172B27;">
                  {$safeOtp}
                </div>
              </div>
              <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#202A25;">
                <strong>Expiry Notice:</strong> This OTP expires in <strong>5 minutes</strong> and can only be used once.
              </p>
              <p style="margin:0;font-size:13px;line-height:1.6;color:#66716A;">
                <strong>Security Warning:</strong> Never share this OTP with anyone. AgriAssist will never ask you for this code. If you did not request this, you may safely ignore this email.
              </p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#F6F4EC;padding:16px 28px;border-top:1px solid #D8D9CD;font-size:12px;color:#66716A;">
              &copy; AgriAssist &mdash; Agricultural Assistance &amp; Equipment Rental Management System
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

/**
 * Sends an OTP email via Gmail SMTP using PHPMailer with STARTTLS verification.
 *
 * @return array{sent: bool, error: ?string}
 */
function sendOtpEmail(string $toEmail, string $toName, string $otpCode, string $purpose): array
{
    if (!isSmtpConfigured()) {
        error_log('[AgriAssist Mail Error] Gmail SMTP App Password is not configured in .env.');
        return [
            'sent'  => false,
            'error' => 'Email service is not configured yet. Please set your Gmail App Password in .env.',
        ];
    }

    $autoloadPath = BASE_PATH . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (!is_file($autoloadPath)) {
        error_log('[AgriAssist Mail Error] vendor/autoload.php missing.');
        return [
            'sent'  => false,
            'error' => 'PHPMailer dependency is missing. Run "composer install".',
        ];
    }

    require_once $autoloadPath;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $purpose === 'password_reset'
            ? 'AgriAssist Password Reset Verification Code'
            : 'Verify your AgriAssist account';
        $mail->Body    = buildOtpEmailHtml($toName, $otpCode, $purpose);
        $mail->AltBody = sprintf(
            "Hello %s,\n\nYour AgriAssist %s verification OTP is: %s\nThis OTP expires in 5 minutes. Never share this code with anyone.",
            $toName,
            $purpose === 'password_reset' ? 'password reset' : 'account activation',
            $otpCode
        );

        $mail->send();
        return ['sent' => true, 'error' => null];
    } catch (PHPMailerException $e) {
        error_log('[AgriAssist Mail Error] SMTP delivery failed: ' . $e->getMessage());
        return [
            'sent'  => false,
            'error' => 'Unable to send verification email right now. Please try again later.',
        ];
    }
}
