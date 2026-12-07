<?php
/**
 * AgriAssist - Authentication & Account Management Model
 *
 * Centralizes registration, OTP generation/verification, login rate limiting,
 * password resets, and admin account approvals using PDO prepared statements.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/mail_config.php';

class AuthModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? getDBConnection();
        if (!$conn instanceof PDO) {
            throw new RuntimeException('Database connection is unavailable.');
        }
        $this->pdo = $conn;
    }

    /**
     * Validates password strength: min 8 chars, at least 1 letter and 1 digit.
     */
    public static function validatePasswordPolicy(string $password): ?string
    {
        if (strlen($password) < 8) {
            return 'Password must be at least 8 characters long.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'Password must contain at least one letter and one number.';
        }
        return null;
    }

    /**
     * Registers a farmer, expert, or equipment owner and dispatches registration OTP.
     *
     * @return array{success: bool, message: string, email?: string, mail_status?: array}
     */
    public function registerUser(
        string $role,
        string $fullName,
        string $email,
        string $phone,
        string $password,
        string $confirmPassword,
        bool $termsAccepted
    ): array {
        $allowedRoles = ['farmer', 'expert', 'owner'];
        $role = strtolower(trim($role));
        $fullName = trim($fullName);
        $email = strtolower(trim($email));
        $phone = preg_replace('/\s+/', '', trim($phone)) ?? '';

        if (!in_array($role, $allowedRoles, true)) {
            return ['success' => false, 'message' => 'Please select a valid account role.'];
        }
        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            return ['success' => false, 'message' => 'Full name must be between 2 and 120 characters.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            return ['success' => false, 'message' => 'Please enter a valid email address.'];
        }
        if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
            return ['success' => false, 'message' => 'Phone number must be 10 to 15 digits.'];
        }
        if (!$termsAccepted) {
            return ['success' => false, 'message' => 'You must accept the Terms of Service and Privacy Policy.'];
        }
        $policyError = self::validatePasswordPolicy($password);
        if ($policyError !== null) {
            return ['success' => false, 'message' => $policyError];
        }
        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => 'Password and confirmation do not match.'];
        }

        // Duplicate email / phone check
        $dupStmt = $this->pdo->prepare(
            'SELECT email, phone FROM users WHERE email = :email OR phone = :phone LIMIT 1'
        );
        $dupStmt->execute([':email' => $email, ':phone' => $phone]);
        $existing = $dupStmt->fetch();
        if ($existing) {
            if (strtolower((string) $existing['email']) === $email) {
                return ['success' => false, 'message' => 'An account with this email address already exists.'];
            }
            return ['success' => false, 'message' => 'An account with this phone number already exists.'];
        }

        $approvalStatus = $role === 'farmer' ? 'not_required' : 'pending';
        $passwordHash   = password_hash($password, PASSWORD_DEFAULT);
        $otpCode        = (string) random_int(100000, 999999);

        try {
            $this->pdo->beginTransaction();

            $insertUser = $this->pdo->prepare(
                'INSERT INTO users (full_name, email, phone, password, role, status, approval_status)
                 VALUES (:full_name, :email, :phone, :password, :role, :status, :approval_status)'
            );
            $insertUser->execute([
                ':full_name'       => $fullName,
                ':email'           => $email,
                ':phone'           => $phone,
                ':password'        => $passwordHash,
                ':role'            => $role,
                ':status'          => 'pending_verification',
                ':approval_status' => $approvalStatus,
            ]);

            $userId = (int) $this->pdo->lastInsertId();

            // Create corresponding role-specific profile record
            if ($role === 'farmer') {
                $profStmt = $this->pdo->prepare(
                    'INSERT INTO farmer_profiles (farmer_id, district, state) VALUES (:id, "", "")'
                );
                $profStmt->execute([':id' => $userId]);
            } elseif ($role === 'expert') {
                $profStmt = $this->pdo->prepare(
                    'INSERT INTO expert_profiles (expert_id, qualification, specialization, district, verification_status)
                     VALUES (:id, "", "", "", "pending")'
                );
                $profStmt->execute([':id' => $userId]);
            } else {
                $profStmt = $this->pdo->prepare(
                    'INSERT INTO owner_profiles (owner_id, district, state) VALUES (:id, "", "")'
                );
                $profStmt->execute([':id' => $userId]);
            }

            $this->createOtpRecord($userId, 'registration', $otpCode);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Register Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }

        $mailStatus = sendOtpEmail($email, $fullName, $otpCode, 'registration');

        return [
            'success'     => true,
            'message'     => 'Registration successful. Please verify your email using the 6-digit OTP.',
            'email'       => $email,
            'mail_status' => $mailStatus,
        ];
    }

    /**
     * Invalidates prior unused OTPs for (user_id, purpose) and inserts a new hashed OTP.
     */
    private function createOtpRecord(int $userId, string $purpose, string $otpCode): void
    {
        $invStmt = $this->pdo->prepare(
            'UPDATE auth_otps
             SET invalidated_at = NOW()
             WHERE user_id = :user_id
               AND purpose = :purpose
               AND consumed_at IS NULL
               AND invalidated_at IS NULL'
        );
        $invStmt->execute([':user_id' => $userId, ':purpose' => $purpose]);

        $otpHash = password_hash($otpCode, PASSWORD_DEFAULT);
        $insStmt = $this->pdo->prepare(
            'INSERT INTO auth_otps (user_id, otp_hash, purpose, expires_at, attempts, max_attempts, sent_at, resend_after)
             VALUES (:user_id, :otp_hash, :purpose, DATE_ADD(NOW(), INTERVAL 5 MINUTE), 0, 5, NOW(), DATE_ADD(NOW(), INTERVAL 60 SECOND))'
        );
        $insStmt->execute([
            ':user_id'  => $userId,
            ':otp_hash' => $otpHash,
            ':purpose'  => $purpose,
        ]);
    }

    /**
     * Verifies a 6-digit OTP for registration or password_reset.
     *
     * @return array{success: bool, message: string, role?: string, user_id?: int, reset_token?: string}
     */
    public function verifyOtp(string $email, string $otpCode, string $purpose): array
    {
        $email   = strtolower(trim($email));
        $otpCode = trim($otpCode);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address.'];
        }
        if (!preg_match('/^[0-9]{6}$/', $otpCode)) {
            return ['success' => false, 'message' => 'Please enter a valid 6-digit numeric OTP.'];
        }
        if (!in_array($purpose, ['registration', 'password_reset'], true)) {
            return ['success' => false, 'message' => 'Invalid verification purpose.'];
        }

        $userStmt = $this->pdo->prepare(
            'SELECT user_id, role, status, approval_status, email_verified_at FROM users WHERE email = :email LIMIT 1'
        );
        $userStmt->execute([':email' => $email]);
        $user = $userStmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'Invalid or expired verification code.'];
        }

        $userId = (int) $user['user_id'];

        $otpStmt = $this->pdo->prepare(
            'SELECT otp_id, otp_hash, expires_at, attempts, max_attempts,
                    (expires_at < NOW()) AS is_expired
             FROM auth_otps
             WHERE user_id = :user_id
               AND purpose = :purpose
               AND consumed_at IS NULL
               AND invalidated_at IS NULL
             ORDER BY otp_id DESC
             LIMIT 1'
        );
        $otpStmt->execute([':user_id' => $userId, ':purpose' => $purpose]);
        $otpRow = $otpStmt->fetch();

        if (!$otpRow) {
            return ['success' => false, 'message' => 'No active verification code found. Please request a new OTP.'];
        }

        if ((int) $otpRow['attempts'] >= (int) $otpRow['max_attempts']) {
            return ['success' => false, 'message' => 'Maximum verification attempts exceeded. Please request a new OTP.'];
        }

        if ((int) $otpRow['is_expired'] === 1) {
            return ['success' => false, 'message' => 'Verification code has expired. Please request a new OTP.'];
        }

        if (!password_verify($otpCode, (string) $otpRow['otp_hash'])) {
            $incStmt = $this->pdo->prepare('UPDATE auth_otps SET attempts = attempts + 1 WHERE otp_id = :id');
            $incStmt->execute([':id' => (int) $otpRow['otp_id']]);

            $remaining = max(0, (int) $otpRow['max_attempts'] - ((int) $otpRow['attempts'] + 1));
            return [
                'success' => false,
                'message' => $remaining > 0
                    ? "Incorrect OTP. {$remaining} attempt(s) remaining."
                    : 'Maximum verification attempts exceeded. Please request a new OTP.',
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $consumeStmt = $this->pdo->prepare('UPDATE auth_otps SET consumed_at = NOW() WHERE otp_id = :id');
            $consumeStmt->execute([':id' => (int) $otpRow['otp_id']]);

            $result = ['success' => true, 'message' => 'Verification successful.'];

            if ($purpose === 'registration') {
                $newStatus = $user['role'] === 'farmer' ? 'active' : 'pending_approval';
                $updUser = $this->pdo->prepare(
                    'UPDATE users
                     SET email_verified_at = COALESCE(email_verified_at, NOW()),
                         status = :status
                     WHERE user_id = :id'
                );
                $updUser->execute([':status' => $newStatus, ':id' => $userId]);

                $result['role'] = (string) $user['role'];
                $result['message'] = $user['role'] === 'farmer'
                    ? 'Email verified! Your Farmer account is now active and you can log in.'
                    : 'Email verified! Your account is now pending administrator approval before login.';
            } else {
                // Issue short-lived one-time password reset token
                $rawToken  = bin2hex(random_bytes(32));
                $tokenHash = password_hash($rawToken, PASSWORD_DEFAULT);

                $invReset = $this->pdo->prepare(
                    'UPDATE password_resets SET used_at = NOW() WHERE user_id = :id AND used_at IS NULL'
                );
                $invReset->execute([':id' => $userId]);

                $insReset = $this->pdo->prepare(
                    'INSERT INTO password_resets (user_id, token_hash, expires_at)
                     VALUES (:id, :token_hash, DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
                );
                $insReset->execute([':id' => $userId, ':token_hash' => $tokenHash]);

                $result['user_id']     = $userId;
                $result['reset_token'] = $rawToken;
                $result['message']     = 'OTP verified. You may now set a new password.';
            }

            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Verify OTP Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Verification failed. Please try again.'];
        }
    }

    /**
     * Resends an OTP while enforcing 60-second cooldown and max 5 resends per hour.
     *
     * @return array{success: bool, message: string, mail_status?: array}
     */
    public function resendOtp(string $email, string $purpose): array
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($purpose, ['registration', 'password_reset'], true)) {
            return ['success' => false, 'message' => 'Invalid resend request.'];
        }

        $userStmt = $this->pdo->prepare(
            'SELECT user_id, full_name, status, email_verified_at FROM users WHERE email = :email LIMIT 1'
        );
        $userStmt->execute([':email' => $email]);
        $user = $userStmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'Unable to resend OTP for this request.'];
        }

        if ($purpose === 'registration' && $user['email_verified_at'] !== null) {
            return ['success' => false, 'message' => 'This email address is already verified.'];
        }

        $userId = (int) $user['user_id'];

        // Check 60s cooldown
        $coolStmt = $this->pdo->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, NOW(), resend_after) AS wait_seconds
             FROM auth_otps
             WHERE user_id = :user_id AND purpose = :purpose
             ORDER BY otp_id DESC LIMIT 1'
        );
        $coolStmt->execute([':user_id' => $userId, ':purpose' => $purpose]);
        $lastOtp = $coolStmt->fetch();
        if ($lastOtp && (int) $lastOtp['wait_seconds'] > 0) {
            $wait = (int) $lastOtp['wait_seconds'];
            return ['success' => false, 'message' => "Please wait {$wait} seconds before requesting another OTP."];
        }

        // Check max 5 OTPs per hour
        $rateStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM auth_otps
             WHERE user_id = :user_id AND purpose = :purpose AND sent_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );
        $rateStmt->execute([':user_id' => $userId, ':purpose' => $purpose]);
        if ((int) $rateStmt->fetchColumn() >= 5) {
            return ['success' => false, 'message' => 'Hourly OTP limit reached (5 per hour). Please try again later.'];
        }

        $otpCode = (string) random_int(100000, 999999);
        $this->createOtpRecord($userId, $purpose, $otpCode);
        $mailStatus = sendOtpEmail($email, (string) $user['full_name'], $otpCode, $purpose);

        return [
            'success'     => true,
            'message'     => 'A new 6-digit verification code has been issued.',
            'mail_status' => $mailStatus,
        ];
    }

    /**
     * Authenticates a user, enforces rate limiting, verification, and approval status.
     *
     * @return array{success: bool, message: string, user?: array}
     */
    public function loginUser(string $email, string $password, string $ipAddress): array
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        // Rate limit: max 5 failed attempts in 15 minutes by email or IP
        $rateStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE success = 0
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
               AND (email = :email OR ip_address = :ip)'
        );
        $rateStmt->execute([':email' => $email, ':ip' => $ipAddress]);
        if ((int) $rateStmt->fetchColumn() >= 5) {
            return ['success' => false, 'message' => 'Too many failed login attempts. Please try again in 15 minutes.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT user_id, full_name, email, password, role, status, email_verified_at, approval_status
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        $passwordValid = $user && password_verify($password, (string) $user['password']);

        $logStmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, success, attempted_at) VALUES (:email, :ip, :success, NOW())'
        );
        $logStmt->execute([
            ':email'   => $email,
            ':ip'      => $ipAddress,
            ':success' => $passwordValid ? 1 : 0,
        ]);

        if (!$passwordValid) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        if ($user['status'] === 'blocked' || $user['status'] === 'inactive') {
            return ['success' => false, 'message' => 'Your account is inactive or blocked. Please contact support.'];
        }

        if ($user['email_verified_at'] === null || $user['status'] === 'pending_verification') {
            return ['success' => false, 'message' => 'Please verify your email address before logging in.'];
        }

        if (in_array($user['role'], ['expert', 'owner'], true) && $user['approval_status'] !== 'approved') {
            return ['success' => false, 'message' => 'Your account is pending administrator approval.'];
        }

        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'Your account is not active.'];
        }

        $updLogin = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE user_id = :id');
        $updLogin->execute([':id' => (int) $user['user_id']]);

        return [
            'success' => true,
            'message' => 'Login successful.',
            'user'    => [
                'user_id'   => (int) $user['user_id'],
                'full_name' => (string) $user['full_name'],
                'email'     => (string) $user['email'],
                'role'      => (string) $user['role'],
            ],
        ];
    }

    /**
     * Initiates forgot-password OTP without revealing whether an email exists.
     *
     * @return array{success: bool, message: string, mail_status?: array}
     */
    public function requestPasswordReset(string $email): array
    {
        $email = strtolower(trim($email));
        $genericMsg = 'If an eligible account matches that email address, a 6-digit reset code has been sent.';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid email address.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT user_id, full_name, status, email_verified_at FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || $user['email_verified_at'] === null || in_array($user['status'], ['blocked', 'inactive'], true)) {
            return ['success' => true, 'message' => $genericMsg];
        }

        $userId = (int) $user['user_id'];

        // Respect hourly limit silently
        $rateStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM auth_otps
             WHERE user_id = :id AND purpose = "password_reset" AND sent_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );
        $rateStmt->execute([':id' => $userId]);
        if ((int) $rateStmt->fetchColumn() >= 5) {
            return ['success' => true, 'message' => $genericMsg];
        }

        $otpCode = (string) random_int(100000, 999999);
        $this->createOtpRecord($userId, 'password_reset', $otpCode);
        $mailStatus = sendOtpEmail($email, (string) $user['full_name'], $otpCode, 'password_reset');

        return [
            'success'     => true,
            'message'     => $genericMsg,
            'mail_status' => $mailStatus,
        ];
    }

    /**
     * Completes password reset using server-side session user_id + one-time token.
     *
     * @return array{success: bool, message: string}
     */
    public function completePasswordReset(
        int $sessionUserId,
        string $rawToken,
        string $newPassword,
        string $confirmPassword
    ): array {
        $policyError = self::validatePasswordPolicy($newPassword);
        if ($policyError !== null) {
            return ['success' => false, 'message' => $policyError];
        }
        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => 'Password and confirmation do not match.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT reset_id, token_hash
             FROM password_resets
             WHERE user_id = :id AND used_at IS NULL AND expires_at >= NOW()
             ORDER BY reset_id DESC LIMIT 1'
        );
        $stmt->execute([':id' => $sessionUserId]);
        $resetRow = $stmt->fetch();

        if (!$resetRow || !password_verify($rawToken, (string) $resetRow['token_hash'])) {
            return ['success' => false, 'message' => 'Password reset session is invalid or expired.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        try {
            $this->pdo->beginTransaction();

            $updUser = $this->pdo->prepare('UPDATE users SET password = :pw WHERE user_id = :id');
            $updUser->execute([':pw' => $newHash, ':id' => $sessionUserId]);

            $updReset = $this->pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE reset_id = :rid');
            $updReset->execute([':rid' => (int) $resetRow['reset_id']]);

            $invOtp = $this->pdo->prepare(
                'UPDATE auth_otps SET invalidated_at = NOW()
                 WHERE user_id = :id AND purpose = "password_reset" AND consumed_at IS NULL AND invalidated_at IS NULL'
            );
            $invOtp->execute([':id' => $sessionUserId]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Your password has been updated. Please log in with your new password.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Reset Password Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to reset password. Please try again.'];
        }
    }

    /**
     * Fetches expert & equipment owner accounts for admin approval management.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getApplicantAccounts(string $filter = 'pending'): array
    {
        $sql = 'SELECT u.user_id, u.full_name, u.email, u.phone, u.role, u.status,
                       u.email_verified_at, u.approval_status, u.approved_at, u.rejection_remarks, u.created_at,
                       adm.full_name AS approved_by_name
                FROM users u
                LEFT JOIN users adm ON u.approved_by = adm.user_id
                WHERE u.role IN ("expert", "owner")';

        if (in_array($filter, ['pending', 'approved', 'rejected'], true)) {
            $sql .= ' AND u.approval_status = :filter';
        }
        $sql .= ' ORDER BY u.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        if (in_array($filter, ['pending', 'approved', 'rejected'], true)) {
            $stmt->execute([':filter' => $filter]);
        } else {
            $stmt->execute();
        }

        return $stmt->fetchAll();
    }

    /**
     * Approves an expert or owner account.
     *
     * @return array{success: bool, message: string}
     */
    public function approveAccount(int $targetUserId, int $adminUserId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id, role, email_verified_at FROM users WHERE user_id = :id AND role IN ("expert", "owner") LIMIT 1'
        );
        $stmt->execute([':id' => $targetUserId]);
        $target = $stmt->fetch();

        if (!$target) {
            return ['success' => false, 'message' => 'Applicant account not found.'];
        }

        if ($target['email_verified_at'] === null) {
            return ['success' => false, 'message' => 'Cannot approve an unverified account. The user must verify their email first.'];
        }

        $newStatus = 'active';

        try {
            $this->pdo->beginTransaction();

            $upd = $this->pdo->prepare(
                'UPDATE users
                 SET approval_status = "approved",
                     status = :status,
                     approved_by = :admin_id,
                     approved_at = NOW(),
                     rejection_remarks = NULL
                 WHERE user_id = :id'
            );
            $upd->execute([
                ':status'   => $newStatus,
                ':admin_id' => $adminUserId,
                ':id'       => $targetUserId,
            ]);

            if ($target['role'] === 'expert') {
                $expUpd = $this->pdo->prepare(
                    'UPDATE expert_profiles SET verification_status = "verified" WHERE expert_id = :id'
                );
                $expUpd->execute([':id' => $targetUserId]);
            }

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Account approved successfully.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Approve Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to approve account.'];
        }
    }

    /**
     * Rejects an expert or owner account with optional remarks.
     *
     * @return array{success: bool, message: string}
     */
    public function rejectAccount(int $targetUserId, int $adminUserId, string $remarks): array
    {
        $remarks = trim($remarks);
        if ($remarks === '') {
            return ['success' => false, 'message' => 'Please provide rejection remarks.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT user_id, role FROM users WHERE user_id = :id AND role IN ("expert", "owner") LIMIT 1'
        );
        $stmt->execute([':id' => $targetUserId]);
        $target = $stmt->fetch();

        if (!$target) {
            return ['success' => false, 'message' => 'Applicant account not found.'];
        }

        try {
            $this->pdo->beginTransaction();

            $upd = $this->pdo->prepare(
                'UPDATE users
                 SET approval_status = "rejected",
                     status = "inactive",
                     approved_by = :admin_id,
                     approved_at = NOW(),
                     rejection_remarks = :remarks
                 WHERE user_id = :id'
            );
            $upd->execute([
                ':admin_id' => $adminUserId,
                ':remarks'  => $remarks,
                ':id'       => $targetUserId,
            ]);

            if ($target['role'] === 'expert') {
                $expUpd = $this->pdo->prepare(
                    'UPDATE expert_profiles SET verification_status = "rejected" WHERE expert_id = :id'
                );
                $expUpd->execute([':id' => $targetUserId]);
            }

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Account rejected.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Reject Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to reject account.'];
        }
    }

    /**
     * Checks whether any Super Admin account already exists in the database.
     */
    public function adminExists(): bool
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * One-time creation of the initial Super Admin account.
     * Refuses if any admin already exists or if the setup lock file is present.
     *
     * @return array{success: bool, message: string, user_id?: int}
     */
    public function createInitialSuperAdmin(
        string $fullName,
        string $email,
        string $password,
        string $confirmPassword
    ): array {
        $lockFile = dirname(__DIR__) . '/config/.admin_setup_locked';
        if ($this->adminExists()) {
            return [
                'success' => false,
                'message' => 'Initial Super Admin setup is disabled because an administrator account already exists.',
            ];
        }
        if (is_file($lockFile)) {
            return [
                'success' => false,
                'message' => 'Setup is currently locked by config/.admin_setup_locked even though no Admin account exists in the database. Unlock setup first.',
            ];
        }

        $fullName = trim($fullName);
        $email    = strtolower(trim($email));

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            return ['success' => false, 'message' => 'Full name must be between 2 and 120 characters.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            return ['success' => false, 'message' => 'Please enter a valid email address.'];
        }

        $policyError = self::validatePasswordPolicy($password);
        if ($policyError !== null) {
            return ['success' => false, 'message' => $policyError];
        }
        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => 'Password and confirmation do not match.'];
        }

        try {
            $this->pdo->beginTransaction();

            // Re-check inside transaction with row lock to prevent concurrent duplicate setup
            $admStmt = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' FOR UPDATE");
            if ((int) $admStmt->fetchColumn() > 0) {
                $this->pdo->rollBack();
                return [
                    'success' => false,
                    'message' => 'Initial Super Admin setup is disabled because an administrator account already exists.',
                ];
            }

            $dupStmt = $this->pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
            $dupStmt->execute([':email' => $email]);
            if ($dupStmt->fetch()) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'This email address is already registered.'];
            }

            // Generate a unique internal 10-digit phone placeholder for NOT NULL UNIQUE column
            $phone = '';
            $phoneCheck = $this->pdo->prepare('SELECT user_id FROM users WHERE phone = :phone LIMIT 1');
            for ($i = 0; $i < 10; $i++) {
                $candidate = '90000' . str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
                $phoneCheck->execute([':phone' => $candidate]);
                if (!$phoneCheck->fetch()) {
                    $phone = $candidate;
                    break;
                }
            }
            if ($phone === '') {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Unable to initialize administrator account.'];
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $ins = $this->pdo->prepare(
                'INSERT INTO users (
                    full_name, email, phone, password, role,
                    status, email_verified_at, approval_status
                 ) VALUES (
                    :full_name, :email, :phone, :password, "admin",
                    "active", NOW(), "not_required"
                 )'
            );
            $ins->execute([
                ':full_name' => $fullName,
                ':email'     => $email,
                ':phone'     => $phone,
                ':password'  => $passwordHash,
            ]);

            $adminId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            // Permanently lock setup endpoint after successful initial admin creation
            @file_put_contents($lockFile, 'Locked at ' . date('c') . PHP_EOL, LOCK_EX);

            return [
                'success' => true,
                'message' => 'Initial Super Admin account created successfully. Setup is now locked.',
                'user_id' => $adminId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Super Admin Setup Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to create Super Admin account. Please try again.'];
        }
    }
}
