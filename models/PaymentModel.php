<?php
/**
 * AgriAssist - Manual Payment & Refund Management Model (Phase 9)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class PaymentModel
{
    public const METHODS          = ['cash', 'upi', 'bank_transfer'];
    public const PAYMENT_STATUSES = ['pending', 'submitted', 'verified', 'rejected', 'refunded'];
    public const REFUND_STATUSES  = ['pending', 'approved', 'rejected', 'processed', 'verified'];
    public const MAX_PROOF_BYTES  = 5 * 1024 * 1024; // 5 MB

    private PDO $pdo;
    private NotificationModel $notifier;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? getDBConnection();
        if (!$conn instanceof PDO) {
            throw new RuntimeException('Database connection unavailable.');
        }
        $this->pdo      = $conn;
        $this->notifier = new NotificationModel($this->pdo);
    }

    /**
     * Validates optional payment proof image (JPG/PNG/WEBP <= 5 MB).
     *
     * @return array{valid: bool, message: string, tmp_name?: string, ext?: string}
     */
    private function validateProofUpload(array $file): array
    {
        if (empty($file['name']) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['valid' => true, 'message' => ''];
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'message' => 'Payment proof image upload failed.'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_PROOF_BYTES) {
            return ['valid' => false, 'message' => 'Payment proof image must be 5 MB or smaller.'];
        }
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['valid' => false, 'message' => 'Invalid uploaded proof file.'];
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = (string) $finfo->file($tmpPath);
        if (!isset($allowed[$mime])) {
            return ['valid' => false, 'message' => 'Payment proof must be a JPG, PNG, or WEBP image.'];
        }

        return ['valid' => true, 'message' => '', 'tmp_name' => $tmpPath, 'ext' => $allowed[$mime]];
    }

    /**
     * Farmer submits a manual payment for their own confirmed/completed booking.
     * Enforces server-side booking total_amount and prevents duplicate active payments.
     *
     * @return array{success: bool, message: string, payment_id?: int}
     */
    public function submitPayment(int $bookingId, int $farmerId, array $data, array $proofFile = []): array
    {
        $method   = trim((string) ($data['payment_method'] ?? ''));
        $txRef    = trim((string) ($data['transaction_reference'] ?? ''));
        $payDate  = trim((string) ($data['payment_date'] ?? date('Y-m-d')));
        $clientAmtRaw = trim((string) ($data['amount'] ?? ''));

        if (!in_array($method, self::METHODS, true)) {
            return ['success' => false, 'message' => 'Please select a valid payment method (Cash, UPI, or Bank Transfer).'];
        }
        if (in_array($method, ['upi', 'bank_transfer'], true) && $txRef === '') {
            return ['success' => false, 'message' => 'Transaction reference number is required for UPI and Bank Transfer payments.'];
        }
        $dateDt = DateTimeImmutable::createFromFormat('!Y-m-d', $payDate);
        if (!$dateDt || $dateDt->format('Y-m-d') !== $payDate || $dateDt > new DateTimeImmutable('today')) {
            return ['success' => false, 'message' => 'Please enter a valid payment date (not in the future).'];
        }

        $proofVal = $this->validateProofUpload($proofFile);
        if (!$proofVal['valid']) {
            return ['success' => false, 'message' => $proofVal['message']];
        }

        $savedAbs = null;
        try {
            $this->pdo->beginTransaction();

            $bkStmt = $this->pdo->prepare(
                'SELECT eb.*, e.owner_id, e.equipment_name
                 FROM equipment_bookings eb
                 JOIN equipment e ON eb.equipment_id = e.equipment_id
                 WHERE eb.booking_id = :bid
                 LIMIT 1 FOR UPDATE'
            );
            $bkStmt->execute([':bid' => $bookingId]);
            $booking = $bkStmt->fetch();

            if (!$booking || (int) $booking['farmer_id'] !== $farmerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Booking not found or access denied.'];
            }
            if (!in_array($booking['booking_status'], ['confirmed', 'completed'], true)) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Payments can only be submitted for confirmed or completed bookings.'];
            }

            $expectedAmount = round((float) $booking['total_amount'], 2);
            if ($clientAmtRaw !== '' && (!is_numeric($clientAmtRaw) || abs((float) $clientAmtRaw - $expectedAmount) > 0.01)) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Payment amount must match the exact booking total (₹' . number_format($expectedAmount, 2) . ').'];
            }

            // Prevent duplicate submissions (only rejected payments allow re-submission)
            $dupStmt = $this->pdo->prepare(
                'SELECT payment_id
                 FROM payments
                 WHERE booking_id = :bid
                   AND payment_status IN ("pending", "submitted", "verified", "refunded")
                 LIMIT 1 FOR UPDATE'
            );
            $dupStmt->execute([':bid' => $bookingId]);
            if ($dupStmt->fetch()) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'A payment has already been submitted or verified for this booking.'];
            }

            $proofRel = null;
            if (!empty($proofVal['tmp_name'])) {
                if (!is_dir(UPLOAD_PAYMENTS_PATH)) {
                    @mkdir(UPLOAD_PAYMENTS_PATH, 0755, true);
                }
                $fname    = sprintf('pay_%d_%s_%s.%s', $bookingId, date('YmdHis'), bin2hex(random_bytes(4)), $proofVal['ext']);
                $savedAbs = UPLOAD_PAYMENTS_PATH . DIRECTORY_SEPARATOR . $fname;
                $proofRel = 'uploads/payments/' . $fname;
                if (!move_uploaded_file($proofVal['tmp_name'], $savedAbs)) {
                    throw new RuntimeException('Failed to save payment proof image.');
                }
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO payments (
                    booking_id, farmer_id, amount, payment_method, transaction_reference,
                    proof_image_path, payment_date, payment_status, submitted_at
                 ) VALUES (
                    :bid, :fid, :amt, :method, :ref,
                    :proof, :pdate, "submitted", NOW()
                 )'
            );
            $ins->execute([
                ':bid'    => $bookingId,
                ':fid'    => $farmerId,
                ':amt'    => $expectedAmount,
                ':method' => $method,
                ':ref'    => $txRef !== '' ? $txRef : null,
                ':proof'  => $proofRel,
                ':pdate'  => $payDate,
            ]);
            $paymentId = (int) $this->pdo->lastInsertId();

            $this->recordHistory($paymentId, null, 'submitted', $farmerId, 'Manual payment submitted by farmer.');
            $this->pdo->commit();

            $this->notifier->notifyAdmins(
                'New Payment Submitted',
                "Payment #{$paymentId} (₹" . number_format($expectedAmount, 2) . ") submitted for Booking #{$bookingId}.",
                'payment',
                $paymentId
            );
            $this->notifier->notifyUser(
                (int) $booking['owner_id'],
                'Payment Submitted for Booking',
                "Farmer submitted payment #{$paymentId} for \"{$booking['equipment_name']}\" (awaiting admin verification).",
                'payment',
                $paymentId
            );

            return [
                'success'    => true,
                'message'    => "Payment #{$paymentId} submitted successfully and is awaiting administrator verification.",
                'payment_id' => $paymentId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($savedAbs !== null && is_file($savedAbs)) {
                @unlink($savedAbs);
            }
            error_log('[AgriAssist Payment Submit Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to submit payment. Please try again.'];
        }
    }

    /**
     * Admin-only: Verifies or rejects a submitted payment.
     *
     * @return array{success: bool, message: string}
     */
    public function moderatePayment(int $paymentId, int $adminId, string $decision, string $remarks = ''): array
    {
        if (!in_array($decision, ['verified', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Invalid payment verification action.'];
        }
        $remarks = trim($remarks);
        if ($decision === 'rejected' && $remarks === '') {
            return ['success' => false, 'message' => 'Please provide rejection remarks.'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                'SELECT p.*, e.owner_id, e.equipment_name
                 FROM payments p
                 JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
                 JOIN equipment e ON eb.equipment_id = e.equipment_id
                 WHERE p.payment_id = :pid
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':pid' => $paymentId]);
            $pay = $stmt->fetch();

            if (!$pay) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Payment record not found.'];
            }
            if (!in_array($pay['payment_status'], ['pending', 'submitted'], true)) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Only pending or submitted payments can be verified or rejected.'];
            }

            $upd = $this->pdo->prepare(
                'UPDATE payments
                 SET payment_status = :st,
                     verified_by_admin_id = :aid,
                     verification_remarks = :rem,
                     verified_at = NOW()
                 WHERE payment_id = :pid'
            );
            $upd->execute([
                ':st'  => $decision,
                ':aid' => $adminId,
                ':rem' => $remarks !== '' ? $remarks : null,
                ':pid' => $paymentId,
            ]);

            $this->recordHistory($paymentId, (string) $pay['payment_status'], $decision, $adminId, $remarks !== '' ? $remarks : "Payment {$decision} by Admin.");
            $this->pdo->commit();

            $label = $decision === 'verified' ? 'Verified' : 'Rejected';
            $this->notifier->notifyUser(
                (int) $pay['farmer_id'],
                "Payment {$label}",
                "Your payment #{$paymentId} for Booking #{$pay['booking_id']} has been {$label} by Admin.",
                'payment',
                $paymentId
            );
            $this->notifier->notifyUser(
                (int) $pay['owner_id'],
                "Booking Payment {$label}",
                "Payment #{$paymentId} for \"{$pay['equipment_name']}\" has been {$label} by Admin.",
                'payment',
                $paymentId
            );

            return ['success' => true, 'message' => "Payment #{$paymentId} {$label} successfully."];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Moderate Payment Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update payment status.'];
        }
    }

    /**
     * Farmer requests a refund for a verified payment.
     *
     * @return array{success: bool, message: string, refund_id?: int}
     */
    public function requestRefund(int $paymentId, int $farmerId, float $amount, string $reason, string $refundMethod = ''): array
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) < 5) {
            return ['success' => false, 'message' => 'Please provide a clear refund reason (at least 5 characters).'];
        }
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Refund amount must be greater than 0.'];
        }

        try {
            $this->pdo->beginTransaction();

            $pStmt = $this->pdo->prepare(
                'SELECT p.*, e.owner_id, e.equipment_name
                 FROM payments p
                 JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
                 JOIN equipment e ON eb.equipment_id = e.equipment_id
                 WHERE p.payment_id = :pid
                 LIMIT 1 FOR UPDATE'
            );
            $pStmt->execute([':pid' => $paymentId]);
            $pay = $pStmt->fetch();

            if (!$pay || (int) $pay['farmer_id'] !== $farmerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Payment not found or access denied.'];
            }
            if ($pay['payment_status'] !== 'verified') {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Refunds can only be requested for verified payments.'];
            }

            $paidAmount = round((float) $pay['amount'], 2);
            $reqAmount  = round($amount, 2);
            if ($reqAmount > $paidAmount) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Refund amount cannot exceed the verified paid amount (₹' . number_format($paidAmount, 2) . ').'];
            }

            $dupStmt = $this->pdo->prepare(
                'SELECT refund_id FROM refunds
                 WHERE payment_id = :pid AND status IN ("pending", "approved", "processed", "verified")
                 LIMIT 1 FOR UPDATE'
            );
            $dupStmt->execute([':pid' => $paymentId]);
            if ($dupStmt->fetch()) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'A refund request already exists for this payment.'];
            }

            $method = in_array($refundMethod, self::METHODS, true) ? $refundMethod : (string) $pay['payment_method'];

            $ins = $this->pdo->prepare(
                'INSERT INTO refunds (
                    booking_id, payment_id, farmer_id, amount, refund_reason, refund_method, status
                 ) VALUES (
                    :bid, :pid, :fid, :amt, :reason, :method, "pending"
                 )'
            );
            $ins->execute([
                ':bid'    => (int) $pay['booking_id'],
                ':pid'    => $paymentId,
                ':fid'    => $farmerId,
                ':amt'    => $reqAmount,
                ':reason' => $reason,
                ':method' => $method,
            ]);
            $refundId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            $this->notifier->notifyAdmins(
                'New Refund Request',
                "Refund #{$refundId} (₹" . number_format($reqAmount, 2) . ") requested for Payment #{$paymentId}.",
                'refund',
                $refundId
            );
            $this->notifier->notifyUser(
                (int) $pay['owner_id'],
                'Refund Requested',
                "Farmer requested a refund for \"{$pay['equipment_name']}\" (Booking #{$pay['booking_id']}).",
                'refund',
                $refundId
            );

            return ['success' => true, 'message' => "Refund request #{$refundId} submitted.", 'refund_id' => $refundId];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Refund Request Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to submit refund request.'];
        }
    }

    /**
     * Admin-only: Approves, rejects, or marks an approved refund as manually processed.
     *
     * @return array{success: bool, message: string}
     */
    public function moderateRefund(int $refundId, int $adminId, string $action, string $remarks = '', string $txRef = ''): array
    {
        if (!in_array($action, ['approved', 'rejected', 'processed'], true)) {
            return ['success' => false, 'message' => 'Invalid refund moderation action.'];
        }
        $remarks = trim($remarks);
        $txRef   = trim($txRef);
        if ($action === 'rejected' && $remarks === '') {
            return ['success' => false, 'message' => 'Please provide rejection remarks for the refund request.'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                'SELECT r.*, e.owner_id, e.equipment_name
                 FROM refunds r
                 JOIN equipment_bookings eb ON r.booking_id = eb.booking_id
                 JOIN equipment e ON eb.equipment_id = e.equipment_id
                 WHERE r.refund_id = :rid
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':rid' => $refundId]);
            $ref = $stmt->fetch();

            if (!$ref) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Refund record not found.'];
            }

            if (in_array($action, ['approved', 'rejected'], true) && $ref['status'] !== 'pending') {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Only pending refund requests can be approved or rejected.'];
            }
            if ($action === 'processed' && $ref['status'] !== 'approved') {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'A refund must be approved before it can be marked as manually processed.'];
            }

            $upd = $this->pdo->prepare(
                'UPDATE refunds
                 SET status = :st,
                     admin_remarks = COALESCE(NULLIF(:rem, ""), admin_remarks),
                     transaction_reference = COALESCE(NULLIF(:tx, ""), transaction_reference),
                     verified_by_admin_id = :aid,
                     verified_at = NOW()
                 WHERE refund_id = :rid'
            );
            $upd->execute([
                ':st'  => $action,
                ':rem' => $remarks,
                ':tx'  => $txRef,
                ':aid' => $adminId,
                ':rid' => $refundId,
            ]);

            if ($action === 'processed' && !empty($ref['payment_id'])) {
                $pid = (int) $ref['payment_id'];
                $this->pdo->prepare('UPDATE payments SET payment_status = "refunded" WHERE payment_id = :pid')
                    ->execute([':pid' => $pid]);
                $this->recordHistory($pid, 'verified', 'refunded', $adminId, 'Manual refund #' . $refundId . ' marked processed.');
            }

            $this->pdo->commit();

            $label = ucfirst($action);
            $this->notifier->notifyUser(
                (int) $ref['farmer_id'],
                "Refund Request {$label}",
                "Your refund request #{$refundId} (₹" . number_format((float) $ref['amount'], 2) . ") is now {$action}.",
                'refund',
                $refundId
            );

            return ['success' => true, 'message' => "Refund #{$refundId} marked as {$action}."];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Moderate Refund Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update refund status.'];
        }
    }

    private function recordHistory(int $paymentId, ?string $oldStatus, string $newStatus, int $userId, string $remarks): void
    {
        $ins = $this->pdo->prepare(
            'INSERT INTO payment_status_history (payment_id, old_status, new_status, changed_by, remarks)
             VALUES (:pid, :old, :new, :uid, :rem)'
        );
        $ins->execute([
            ':pid' => $paymentId,
            ':old' => $oldStatus,
            ':new' => $newStatus,
            ':uid' => $userId,
            ':rem' => $remarks,
        ]);
    }

    /**
     * Bookings by $farmerId eligible for payment submission (confirmed/completed without active/verified payment).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listFarmerPayableBookings(int $farmerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT eb.*, e.equipment_name, u.full_name AS owner_name
             FROM equipment_bookings eb
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             JOIN users u ON e.owner_id = u.user_id
             WHERE eb.farmer_id = :fid
               AND eb.booking_status IN ("confirmed", "completed")
               AND NOT EXISTS (
                   SELECT 1 FROM payments p
                   WHERE p.booking_id = eb.booking_id
                     AND p.payment_status IN ("pending", "submitted", "verified", "refunded")
               )
             ORDER BY eb.created_at DESC'
        );
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listFarmerPayments(int $farmerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, eb.start_date, eb.end_date, eb.booking_status,
                    e.equipment_name, u.full_name AS owner_name,
                    (SELECT r.status FROM refunds r WHERE r.payment_id = p.payment_id ORDER BY r.refund_id DESC LIMIT 1) AS refund_status
             FROM payments p
             JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             JOIN users u ON e.owner_id = u.user_id
             WHERE p.farmer_id = :fid
             ORDER BY p.created_at DESC'
        );
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listOwnerPayments(int $ownerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, eb.start_date, eb.end_date, eb.booking_status,
                    e.equipment_name, f.full_name AS farmer_name
             FROM payments p
             JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             JOIN users f ON p.farmer_id = f.user_id
             WHERE e.owner_id = :oid
             ORDER BY p.created_at DESC'
        );
        $stmt->execute([':oid' => $ownerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAdminPayments(array $filters = []): array
    {
        $sql = 'SELECT p.*, eb.start_date, eb.end_date, eb.booking_status,
                       e.equipment_name, f.full_name AS farmer_name, o.full_name AS owner_name
                FROM payments p
                JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
                JOIN equipment e ON eb.equipment_id = e.equipment_id
                JOIN users f ON p.farmer_id = f.user_id
                JOIN users o ON e.owner_id = o.user_id
                WHERE 1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::PAYMENT_STATUSES, true)) {
            $sql .= ' AND p.payment_status = :st';
            $params[':st'] = $status;
        }
        $method = trim((string) ($filters['method'] ?? ''));
        if ($method !== '' && in_array($method, self::METHODS, true)) {
            $sql .= ' AND p.payment_method = :m';
            $params[':m'] = $method;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (e.equipment_name LIKE :q1 OR f.full_name LIKE :q2 OR o.full_name LIKE :q3 OR p.transaction_reference LIKE :q4 OR CAST(p.booking_id AS CHAR) = :q5)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $search;
        }

        $sql .= ' ORDER BY FIELD(p.payment_status, "submitted", "pending", "verified", "rejected", "refunded"), p.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * IDOR-safe payment details + status history.
     *
     * @return array<string, mixed>|null
     */
    public function getPaymentDetailsForUser(int $paymentId, int $userId, string $role): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, eb.start_date, eb.end_date, eb.booking_status, eb.total_amount AS booking_total,
                    e.equipment_id, e.equipment_name, e.owner_id,
                    f.full_name AS farmer_name, o.full_name AS owner_name,
                    adm.full_name AS verified_by_name
             FROM payments p
             JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             JOIN users f ON p.farmer_id = f.user_id
             JOIN users o ON e.owner_id = o.user_id
             LEFT JOIN users adm ON p.verified_by_admin_id = adm.user_id
             WHERE p.payment_id = :pid
             LIMIT 1'
        );
        $stmt->execute([':pid' => $paymentId]);
        $pay = $stmt->fetch();
        if (!$pay) {
            return null;
        }

        if ($role === 'farmer' && (int) $pay['farmer_id'] !== $userId) {
            return null;
        }
        if ($role === 'owner' && (int) $pay['owner_id'] !== $userId) {
            return null;
        }
        if (!in_array($role, ['farmer', 'owner', 'admin'], true)) {
            return null;
        }

        $histStmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS changed_by_name
             FROM payment_status_history h
             JOIN users u ON h.changed_by = u.user_id
             WHERE h.payment_id = :pid
             ORDER BY h.changed_at ASC'
        );
        $histStmt->execute([':pid' => $paymentId]);
        $pay['history'] = $histStmt->fetchAll();

        return $pay;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listFarmerRefunds(int $farmerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, e.equipment_name, p.amount AS paid_amount
             FROM refunds r
             JOIN equipment_bookings eb ON r.booking_id = eb.booking_id
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             LEFT JOIN payments p ON r.payment_id = p.payment_id
             WHERE r.farmer_id = :fid
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listOwnerRefunds(int $ownerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, e.equipment_name, f.full_name AS farmer_name
             FROM refunds r
             JOIN equipment_bookings eb ON r.booking_id = eb.booking_id
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             JOIN users f ON r.farmer_id = f.user_id
             WHERE e.owner_id = :oid
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':oid' => $ownerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAdminRefunds(string $status = ''): array
    {
        $sql = 'SELECT r.*, e.equipment_name, f.full_name AS farmer_name, o.full_name AS owner_name, p.amount AS paid_amount
                FROM refunds r
                JOIN equipment_bookings eb ON r.booking_id = eb.booking_id
                JOIN equipment e ON eb.equipment_id = e.equipment_id
                JOIN users f ON r.farmer_id = f.user_id
                JOIN users o ON e.owner_id = o.user_id
                LEFT JOIN payments p ON r.payment_id = p.payment_id
                WHERE 1=1';
        $params = [];

        if ($status !== '' && in_array($status, self::REFUND_STATUSES, true)) {
            $sql .= ' AND r.status = :st';
            $params[':st'] = $status;
        }
        $sql .= ' ORDER BY FIELD(r.status, "pending", "approved", "processed", "verified", "rejected"), r.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Admin: Paginated read-only Payment History with search, status/method/date-range filters.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, total_pages: int}
     */
    public function listAdminPaymentHistory(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $where  = '1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::PAYMENT_STATUSES, true)) {
            $where .= ' AND p.payment_status = :st';
            $params[':st'] = $status;
        }
        $method = trim((string) ($filters['method'] ?? ''));
        if ($method !== '' && in_array($method, self::METHODS, true)) {
            $where .= ' AND p.payment_method = :m';
            $params[':m'] = $method;
        }
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && DateTimeImmutable::createFromFormat('!Y-m-d', $dateFrom)) {
            $where .= ' AND p.payment_date >= :df';
            $params[':df'] = $dateFrom;
        }
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '' && DateTimeImmutable::createFromFormat('!Y-m-d', $dateTo)) {
            $where .= ' AND p.payment_date <= :dt';
            $params[':dt'] = $dateTo;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where .= ' AND (p.transaction_reference LIKE :q1 OR f.full_name LIKE :q2 OR f.email LIKE :q3 OR e.equipment_name LIKE :q4 OR CAST(p.booking_id AS CHAR) = :q5)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $search;
        }

        $cntSql = "SELECT COUNT(*)
                   FROM payments p
                   JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
                   JOIN equipment e ON eb.equipment_id = e.equipment_id
                   JOIN users f ON p.farmer_id = f.user_id
                   WHERE {$where}";
        $cntStmt = $this->pdo->prepare($cntSql);
        $cntStmt->execute($params);
        $total      = (int) $cntStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT p.*, eb.start_date, eb.end_date, eb.booking_status,
                       e.equipment_name, f.full_name AS farmer_name, f.email AS farmer_email,
                       o.full_name AS owner_name, adm.full_name AS verified_by_name
                FROM payments p
                JOIN equipment_bookings eb ON p.booking_id = eb.booking_id
                JOIN equipment e ON eb.equipment_id = e.equipment_id
                JOIN users f ON p.farmer_id = f.user_id
                JOIN users o ON e.owner_id = o.user_id
                LEFT JOIN users adm ON p.verified_by_admin_id = adm.user_id
                WHERE {$where}
                ORDER BY p.created_at DESC
                LIMIT :lim OFFSET :off";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'        => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
        ];
    }
}
