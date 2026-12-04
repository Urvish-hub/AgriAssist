<?php
/**
 * AgriAssist - Admin User Management & Audit Log Model (Phase 5)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/AuthModel.php';

class AdminUserModel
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
     * Lists users with search, role/status/verification/approval filters, and pagination.
     *
     * @param array<string, string> $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function listUsers(array $filters, int $page = 1, int $perPage = 12): array
    {
        $where  = ['1=1'];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(u.full_name LIKE :q1 OR u.email LIKE :q2 OR u.phone LIKE :q3)';
            $params[':q1'] = '%' . $search . '%';
            $params[':q2'] = '%' . $search . '%';
            $params[':q3'] = '%' . $search . '%';
        }

        $role = (string) ($filters['role'] ?? '');
        if (in_array($role, ['admin', 'farmer', 'expert', 'owner'], true)) {
            $where[] = 'u.role = :role';
            $params[':role'] = $role;
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['pending_verification', 'pending_approval', 'active', 'inactive', 'blocked'], true)) {
            $where[] = 'u.status = :status';
            $params[':status'] = $status;
        }

        $verified = (string) ($filters['verified'] ?? '');
        if ($verified === 'verified') {
            $where[] = 'u.email_verified_at IS NOT NULL';
        } elseif ($verified === 'unverified') {
            $where[] = 'u.email_verified_at IS NULL';
        }

        $approval = (string) ($filters['approval'] ?? '');
        if (in_array($approval, ['not_required', 'pending', 'approved', 'rejected'], true)) {
            $where[] = 'u.approval_status = :approval';
            $params[':approval'] = $approval;
        }

        $whereSql = implode(' AND ', $where);

        $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users u WHERE {$whereSql}");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT u.user_id, u.full_name, u.email, u.phone, u.role, u.status,
                       u.email_verified_at, u.approval_status, u.profile_image,
                       u.last_login_at, u.created_at
                FROM users u
                WHERE {$whereSql}
                ORDER BY u.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'        => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Fetches recent audit logs for a given target user.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUserAuditLogs(int $targetUserId, int $limit = 15): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.*, a.full_name AS admin_name
             FROM admin_audit_logs l
             JOIN users a ON l.admin_id = a.user_id
             WHERE l.target_user_id = :id
             ORDER BY l.created_at DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':id', $targetUserId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Executes an admin user management action inside a transaction with audit logging.
     *
     * @return array{success: bool, message: string}
     */
    public function performUserAction(
        int $adminId,
        int $targetUserId,
        string $action,
        string $remarks = '',
        string $ipAddress = '0.0.0.0'
    ): array {
        $allowedActions = ['approve', 'reject', 'activate', 'deactivate', 'block', 'unblock'];
        if (!in_array($action, $allowedActions, true)) {
            return ['success' => false, 'message' => 'Invalid administrative action.'];
        }

        if ($adminId === $targetUserId && in_array($action, ['block', 'deactivate', 'reject'], true)) {
            return ['success' => false, 'message' => 'You cannot block, deactivate, or reject your own administrator account.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT user_id, role, status, approval_status, email_verified_at FROM users WHERE user_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $targetUserId]);
        $target = $stmt->fetch();

        if (!$target) {
            return ['success' => false, 'message' => 'User account not found.'];
        }

        $role           = (string) $target['role'];
        if ($role === 'admin' && in_array($action, ['block', 'deactivate'], true)) {
            $otherAdm = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE role = "admin" AND status = "active" AND user_id <> :id');
            $otherAdm->execute([':id' => $targetUserId]);
            if ((int) $otherAdm->fetchColumn() === 0) {
                return ['success' => false, 'message' => 'Cannot deactivate or block the last active Super Admin account.'];
            }
        }
        $oldStatus      = (string) $target['status'];
        $oldApproval    = (string) $target['approval_status'];
        $isEmailVer     = $target['email_verified_at'] !== null;
        $remarks        = trim($remarks);

        if ($action === 'approve') {
            if (!in_array($role, ['expert', 'owner'], true)) {
                return ['success' => false, 'message' => 'Only Experts and Equipment Owners require approval.'];
            }
            if (!$isEmailVer) {
                return ['success' => false, 'message' => 'Cannot approve an unverified account. Email verification is required first.'];
            }
        } elseif ($action === 'reject') {
            if (!in_array($role, ['expert', 'owner'], true)) {
                return ['success' => false, 'message' => 'Only Experts and Equipment Owners can be rejected via approval workflow.'];
            }
            if ($remarks === '') {
                return ['success' => false, 'message' => 'Please provide rejection remarks.'];
            }
        } elseif ($action === 'activate') {
            if (!$isEmailVer) {
                return ['success' => false, 'message' => 'Cannot activate an account whose email is not verified.'];
            }
            if (in_array($role, ['expert', 'owner'], true) && $oldApproval !== 'approved') {
                return ['success' => false, 'message' => 'Approve this account before activating it.'];
            }
        }

        try {
            $this->pdo->beginTransaction();

            $newStatus   = $oldStatus;
            $newApproval = $oldApproval;

            if ($action === 'approve') {
                $newApproval = 'approved';
                $newStatus   = 'active';
                $upd = $this->pdo->prepare(
                    'UPDATE users SET approval_status = "approved", status = "active",
                     approved_by = :adm, approved_at = NOW(), rejection_remarks = NULL WHERE user_id = :id'
                );
                $upd->execute([':adm' => $adminId, ':id' => $targetUserId]);
                if ($role === 'expert') {
                    $this->pdo->prepare('UPDATE expert_profiles SET verification_status = "verified" WHERE expert_id = :id')
                        ->execute([':id' => $targetUserId]);
                }
            } elseif ($action === 'reject') {
                $newApproval = 'rejected';
                $newStatus   = 'inactive';
                $upd = $this->pdo->prepare(
                    'UPDATE users SET approval_status = "rejected", status = "inactive",
                     approved_by = :adm, approved_at = NOW(), rejection_remarks = :rem WHERE user_id = :id'
                );
                $upd->execute([':adm' => $adminId, ':rem' => $remarks, ':id' => $targetUserId]);
                if ($role === 'expert') {
                    $this->pdo->prepare('UPDATE expert_profiles SET verification_status = "rejected" WHERE expert_id = :id')
                        ->execute([':id' => $targetUserId]);
                }
            } elseif ($action === 'activate') {
                $newStatus = 'active';
                $this->pdo->prepare('UPDATE users SET status = "active" WHERE user_id = :id')
                    ->execute([':id' => $targetUserId]);
            } elseif ($action === 'deactivate') {
                $newStatus = 'inactive';
                $this->pdo->prepare('UPDATE users SET status = "inactive" WHERE user_id = :id')
                    ->execute([':id' => $targetUserId]);
            } elseif ($action === 'block') {
                $newStatus = 'blocked';
                $this->pdo->prepare('UPDATE users SET status = "blocked" WHERE user_id = :id')
                    ->execute([':id' => $targetUserId]);
            } elseif ($action === 'unblock') {
                if (!$isEmailVer) {
                    $newStatus = 'pending_verification';
                } elseif (in_array($role, ['expert', 'owner'], true) && $oldApproval !== 'approved') {
                    $newStatus = 'pending_approval';
                } else {
                    $newStatus = 'active';
                }
                $this->pdo->prepare('UPDATE users SET status = :st WHERE user_id = :id')
                    ->execute([':st' => $newStatus, ':id' => $targetUserId]);
            }

            $audit = $this->pdo->prepare(
                'INSERT INTO admin_audit_logs (admin_id, target_user_id, action_type, old_value, new_value, remarks, ip_address)
                 VALUES (:adm, :target, :act, :old_v, :new_v, :rem, :ip)'
            );
            $audit->execute([
                ':adm'    => $adminId,
                ':target' => $targetUserId,
                ':act'    => 'user_' . $action,
                ':old_v'  => "{$oldStatus}/{$oldApproval}",
                ':new_v'  => "{$newStatus}/{$newApproval}",
                ':rem'    => $remarks !== '' ? $remarks : null,
                ':ip'     => $ipAddress,
            ]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'User account updated (' . ucfirst($action) . ').'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Admin User Action Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to complete action. Please try again.'];
        }
    }

    /**
     * Admin creates a new Farmer, Agricultural Expert, or Equipment Owner account.
     * Never allows creating 'admin' accounts.
     *
     * @return array{success: bool, message: string, user_id?: int}
     */
    public function createUser(int $adminId, array $data, string $ipAddress = '0.0.0.0'): array
    {
        $role            = strtolower(trim((string) ($data['role'] ?? '')));
        $fullName        = trim((string) ($data['full_name'] ?? ''));
        $email           = strtolower(trim((string) ($data['email'] ?? '')));
        $phone           = preg_replace('/\s+/', '', trim((string) ($data['phone'] ?? ''))) ?? '';
        $password        = (string) ($data['password'] ?? '');
        $confirmPassword = (string) ($data['confirm_password'] ?? '');
        $address         = trim((string) ($data['address'] ?? ''));
        $district        = trim((string) ($data['district'] ?? ''));
        $state           = trim((string) ($data['state'] ?? ''));
        $status          = trim((string) ($data['status'] ?? 'active'));
        $approvalStatus  = trim((string) ($data['approval_status'] ?? ''));

        if (!in_array($role, ['farmer', 'expert', 'owner'], true)) {
            return ['success' => false, 'message' => 'Role must be Farmer, Expert, or Equipment Owner.'];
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
        $policyErr = AuthModel::validatePasswordPolicy($password);
        if ($policyErr !== null) {
            return ['success' => false, 'message' => $policyErr];
        }
        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => 'Password and confirmation do not match.'];
        }

        if (!in_array($status, ['active', 'inactive', 'pending_approval'], true)) {
            $status = 'active';
        }
        if ($role === 'farmer') {
            $approvalStatus = 'not_required';
        } else {
            if (!in_array($approvalStatus, ['pending', 'approved', 'rejected'], true)) {
                $approvalStatus = $status === 'active' ? 'approved' : 'pending';
            }
            if ($approvalStatus === 'pending' && $status === 'active') {
                $status = 'pending_approval';
            }
        }

        $dup = $this->pdo->prepare('SELECT email, phone FROM users WHERE email = :email OR phone = :phone LIMIT 1');
        $dup->execute([':email' => $email, ':phone' => $phone]);
        if ($row = $dup->fetch()) {
            return [
                'success' => false,
                'message' => strtolower((string) $row['email']) === $email
                    ? 'An account with this email address already exists.'
                    : 'An account with this phone number already exists.',
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $this->pdo->prepare(
                'INSERT INTO users (
                    full_name, email, phone, password, role, status,
                    email_verified_at, approval_status, approved_by, approved_at
                 ) VALUES (
                    :name, :email, :phone, :pass, :role, :status,
                    NOW(), :approval, :app_by, :app_at
                 )'
            );
            $isApproved = $approvalStatus === 'approved';
            $ins->execute([
                ':name'     => $fullName,
                ':email'    => $email,
                ':phone'    => $phone,
                ':pass'     => $hash,
                ':role'     => $role,
                ':status'   => $status,
                ':approval' => $approvalStatus,
                ':app_by'   => $isApproved ? $adminId : null,
                ':app_at'   => $isApproved ? date('Y-m-d H:i:s') : null,
            ]);
            $newUserId = (int) $this->pdo->lastInsertId();

            $distVal = $district !== '' ? $district : 'Anand';
            $stVal   = $state !== '' ? $state : 'Gujarat';
            if ($role === 'farmer') {
                $this->pdo->prepare(
                    'INSERT INTO farmer_profiles (farmer_id, address, district, state) VALUES (:id, :addr, :dist, :st)'
                )->execute([':id' => $newUserId, ':addr' => $address ?: null, ':dist' => $distVal, ':st' => $stVal]);
            } elseif ($role === 'expert') {
                $ver = $approvalStatus === 'approved' ? 'verified' : 'pending';
                $this->pdo->prepare(
                    'INSERT INTO expert_profiles (expert_id, qualification, specialization, experience_years, district, address, verification_status)
                     VALUES (:id, "B.Sc. Agriculture", "General Agronomy", 1, :dist, :addr, :ver)'
                )->execute([':id' => $newUserId, ':dist' => $distVal, ':addr' => $address ?: null, ':ver' => $ver]);
            } elseif ($role === 'owner') {
                $this->pdo->prepare(
                    'INSERT INTO owner_profiles (owner_id, address, district, state) VALUES (:id, :addr, :dist, :st)'
                )->execute([':id' => $newUserId, ':addr' => $address ?: null, ':dist' => $distVal, ':st' => $stVal]);
            }

            $this->pdo->prepare(
                'INSERT INTO admin_audit_logs (admin_id, target_user_id, action_type, old_value, new_value, remarks, ip_address)
                 VALUES (:adm, :target, "user_create", NULL, :new_v, :rem, :ip)'
            )->execute([
                ':adm'    => $adminId,
                ':target' => $newUserId,
                ':new_v'  => "{$role}/{$status}/{$approvalStatus}",
                ':rem'    => 'Created by Administrator.',
                ':ip'     => $ipAddress,
            ]);

            $this->pdo->commit();
            return ['success' => true, 'message' => ucfirst($role) . ' account created successfully.', 'user_id' => $newUserId];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Admin Create User Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to create user account.'];
        }
    }

    /**
     * Admin updates an existing user's profile, contact, role (non-admin), and status.
     *
     * @return array{success: bool, message: string}
     */
    public function updateUser(int $adminId, int $targetUserId, array $data, string $ipAddress = '0.0.0.0'): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute([':id' => $targetUserId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            return ['success' => false, 'message' => 'User account not found.'];
        }

        $isTargetAdmin = $existing['role'] === 'admin';
        $fullName      = trim((string) ($data['full_name'] ?? ''));
        $email         = strtolower(trim((string) ($data['email'] ?? '')));
        $phone         = preg_replace('/\s+/', '', trim((string) ($data['phone'] ?? ''))) ?? '';
        $role          = strtolower(trim((string) ($data['role'] ?? $existing['role'])));
        $status        = trim((string) ($data['status'] ?? $existing['status']));
        $approval      = trim((string) ($data['approval_status'] ?? $existing['approval_status']));
        $address       = trim((string) ($data['address'] ?? ''));
        $district      = trim((string) ($data['district'] ?? ''));
        $state         = trim((string) ($data['state'] ?? ''));

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            return ['success' => false, 'message' => 'Full name must be between 2 and 120 characters.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            return ['success' => false, 'message' => 'Please enter a valid email address.'];
        }
        if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
            return ['success' => false, 'message' => 'Phone number must be 10 to 15 digits.'];
        }

        // Prevent role escalation to admin or altering another admin's role/status
        if ($isTargetAdmin) {
            if ($role !== 'admin') {
                return ['success' => false, 'message' => 'Administrator role cannot be changed here.'];
            }
            if ($targetUserId !== $adminId && $status !== $existing['status']) {
                return ['success' => false, 'message' => 'Protected Administrator status cannot be altered via edit.'];
            }
            if ($targetUserId === $adminId && $status !== 'active') {
                return ['success' => false, 'message' => 'You cannot deactivate your own Administrator account.'];
            }
        } elseif (!in_array($role, ['farmer', 'expert', 'owner'], true)) {
            return ['success' => false, 'message' => 'Role escalation to Admin is not permitted.'];
        }

        if (!in_array($status, ['active', 'inactive', 'blocked', 'pending_approval', 'pending_verification'], true)) {
            $status = (string) $existing['status'];
        }
        if (!in_array($approval, ['not_required', 'pending', 'approved', 'rejected'], true)) {
            $approval = (string) $existing['approval_status'];
        }

        $dup = $this->pdo->prepare('SELECT user_id, email, phone FROM users WHERE (email = :email OR phone = :phone) AND user_id <> :id LIMIT 1');
        $dup->execute([':email' => $email, ':phone' => $phone, ':id' => $targetUserId]);
        if ($row = $dup->fetch()) {
            return [
                'success' => false,
                'message' => strtolower((string) $row['email']) === $email
                    ? 'Another account already uses this email address.'
                    : 'Another account already uses this phone number.',
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $this->pdo->prepare(
                'UPDATE users SET full_name = :name, email = :email, phone = :phone, role = :role, status = :st, approval_status = :app
                 WHERE user_id = :id'
            )->execute([
                ':name'  => $fullName,
                ':email' => $email,
                ':phone' => $phone,
                ':role'  => $role,
                ':st'    => $status,
                ':app'   => $approval,
                ':id'    => $targetUserId,
            ]);

            if ($role === 'farmer') {
                $this->pdo->prepare(
                    'INSERT INTO farmer_profiles (farmer_id, address, district, state) VALUES (:id, :addr, :dist, :st)
                     ON DUPLICATE KEY UPDATE address = COALESCE(NULLIF(:addr2, ""), address), district = COALESCE(NULLIF(:dist2, ""), district), state = COALESCE(NULLIF(:st2, ""), state)'
                )->execute([
                    ':id' => $targetUserId, ':addr' => $address ?: null, ':dist' => $district ?: null, ':st' => $state ?: null,
                    ':addr2' => $address, ':dist2' => $district, ':st2' => $state,
                ]);
            } elseif ($role === 'expert') {
                $this->pdo->prepare(
                    'INSERT INTO expert_profiles (expert_id, qualification, specialization, experience_years, district, address)
                     VALUES (:id, "B.Sc. Agriculture", "General Agronomy", 1, :dist, :addr)
                     ON DUPLICATE KEY UPDATE address = COALESCE(NULLIF(:addr2, ""), address), district = COALESCE(NULLIF(:dist2, ""), district)'
                )->execute([
                    ':id' => $targetUserId, ':dist' => $district ?: 'Anand', ':addr' => $address ?: null,
                    ':addr2' => $address, ':dist2' => $district,
                ]);
            } elseif ($role === 'owner') {
                $this->pdo->prepare(
                    'INSERT INTO owner_profiles (owner_id, address, district, state) VALUES (:id, :addr, :dist, :st)
                     ON DUPLICATE KEY UPDATE address = COALESCE(NULLIF(:addr2, ""), address), district = COALESCE(NULLIF(:dist2, ""), district), state = COALESCE(NULLIF(:st2, ""), state)'
                )->execute([
                    ':id' => $targetUserId, ':addr' => $address ?: null, ':dist' => $district ?: null, ':st' => $state ?: null,
                    ':addr2' => $address, ':dist2' => $district, ':st2' => $state,
                ]);
            }

            $this->pdo->prepare(
                'INSERT INTO admin_audit_logs (admin_id, target_user_id, action_type, old_value, new_value, remarks, ip_address)
                 VALUES (:adm, :target, "user_update", :old_v, :new_v, :rem, :ip)'
            )->execute([
                ':adm'    => $adminId,
                ':target' => $targetUserId,
                ':old_v'  => "{$existing['role']}/{$existing['status']}/{$existing['approval_status']}",
                ':new_v'  => "{$role}/{$status}/{$approval}",
                ':rem'    => 'User details updated by Administrator.',
                ':ip'     => $ipAddress,
            ]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'User account updated successfully.'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Admin Update User Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update user account.'];
        }
    }

    /**
     * Admin triggers a secure password reset token (stored hashed in password_resets).
     * Never exposes or stores plaintext passwords.
     *
     * @return array{success: bool, message: string}
     */
    public function triggerPasswordReset(int $adminId, int $targetUserId, string $ipAddress = '0.0.0.0'): array
    {
        $stmt = $this->pdo->prepare('SELECT user_id, email, full_name FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute([':id' => $targetUserId]);
        $user = $stmt->fetch();
        if (!$user) {
            return ['success' => false, 'message' => 'User account not found.'];
        }

        try {
            $this->pdo->beginTransaction();

            $this->pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :id AND used_at IS NULL')
                ->execute([':id' => $targetUserId]);

            $rawToken  = bin2hex(random_bytes(32));
            $tokenHash = password_hash($rawToken, PASSWORD_DEFAULT);

            $this->pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at)
                 VALUES (:id, :hash, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
            )->execute([':id' => $targetUserId, ':hash' => $tokenHash]);

            $this->pdo->prepare(
                'INSERT INTO admin_audit_logs (admin_id, target_user_id, action_type, old_value, new_value, remarks, ip_address)
                 VALUES (:adm, :target, "user_password_reset", NULL, "token_issued", "Admin triggered secure password reset token.", :ip)'
            )->execute([':adm' => $adminId, ':target' => $targetUserId, ':ip' => $ipAddress]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Secure password reset token generated for ' . (string) $user['email'] . ' (valid 1 hour).'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Trigger Reset Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to trigger password reset.'];
        }
    }
}
