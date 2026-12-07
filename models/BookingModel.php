<?php
/**
 * AgriAssist - Equipment Booking Model (Phase 8)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class BookingModel
{
    public const STATUSES = ['pending', 'confirmed', 'rejected', 'cancelled', 'completed'];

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
     * Validates booking dates and computes inclusive days & pricing snapshots.
     *
     * @return array{valid: bool, message: string, start_date?: string, end_date?: string, total_days?: int, rental_subtotal?: float, security_deposit?: float, total_amount?: float}
     */
    public static function calculatePricing(
        float $pricePerDay,
        float $securityDeposit,
        string $startDate,
        string $endDate
    ): array {
        $startDt = DateTimeImmutable::createFromFormat('!Y-m-d', trim($startDate));
        $endDt   = DateTimeImmutable::createFromFormat('!Y-m-d', trim($endDate));

        if (!$startDt || !$endDt || $startDt->format('Y-m-d') !== trim($startDate) || $endDt->format('Y-m-d') !== trim($endDate)) {
            return ['valid' => false, 'message' => 'Please select valid start and end dates.'];
        }

        $today = new DateTimeImmutable('today');
        if ($startDt < $today) {
            return ['valid' => false, 'message' => 'Booking start date cannot be in the past.'];
        }
        if ($endDt < $startDt) {
            return ['valid' => false, 'message' => 'End date must be on or after the start date.'];
        }

        $days = (int) $startDt->diff($endDt)->days + 1;
        if ($days > 90) {
            return ['valid' => false, 'message' => 'Single booking duration cannot exceed 90 days.'];
        }

        $rentalSubtotal = round($days * $pricePerDay, 2);
        $deposit        = round($securityDeposit, 2);
        $totalAmount    = round($rentalSubtotal + $deposit, 2);

        return [
            'valid'            => true,
            'message'          => '',
            'start_date'       => $startDt->format('Y-m-d'),
            'end_date'         => $endDt->format('Y-m-d'),
            'total_days'       => $days,
            'rental_subtotal'  => $rentalSubtotal,
            'security_deposit' => $deposit,
            'total_amount'     => $totalAmount,
        ];
    }

    /**
     * Checks server-side equipment eligibility, blocked dates, and confirmed booking overlaps.
     * Overlap condition: existing.start_date <= requested.end_date AND existing.end_date >= requested.start_date
     *
     * @return array{available: bool, message: string}
     */
    public function isDateRangeAvailable(
        int $equipmentId,
        string $startDate,
        string $endDate,
        ?int $excludeBookingId = null,
        bool $forUpdate = false
    ): array {
        $lock = $forUpdate ? ' FOR UPDATE' : '';

        $eqStmt = $this->pdo->prepare(
            "SELECT equipment_id, approval_status, availability_status
             FROM equipment
             WHERE equipment_id = :eid
             LIMIT 1{$lock}"
        );
        $eqStmt->execute([':eid' => $equipmentId]);
        $eq = $eqStmt->fetch();

        if (!$eq || $eq['approval_status'] !== 'approved' || $eq['availability_status'] !== 'available') {
            return ['available' => false, 'message' => 'This equipment is currently not available for booking.'];
        }

        // Check owner-defined unavailable/maintenance dates
        $blkStmt = $this->pdo->prepare(
            "SELECT availability_id
             FROM equipment_availability
             WHERE equipment_id = :eid
               AND unavailable_start_date <= :req_end
               AND unavailable_end_date >= :req_start
             LIMIT 1{$lock}"
        );
        $blkStmt->execute([
            ':eid'       => $equipmentId,
            ':req_end'   => $endDate,
            ':req_start' => $startDate,
        ]);
        if ($blkStmt->fetch()) {
            return ['available' => false, 'message' => 'Selected dates overlap with owner-blocked maintenance/unavailable dates.'];
        }

        // Only confirmed bookings block dates
        $sql = 'SELECT booking_id
                FROM equipment_bookings
                WHERE equipment_id = :eid
                  AND booking_status = "confirmed"
                  AND start_date <= :req_end
                  AND end_date >= :req_start';
        $params = [
            ':eid'       => $equipmentId,
            ':req_end'   => $endDate,
            ':req_start' => $startDate,
        ];
        if ($excludeBookingId !== null) {
            $sql .= ' AND booking_id <> :ex_id';
            $params[':ex_id'] = $excludeBookingId;
        }
        $sql .= ' LIMIT 1' . $lock;

        $ovStmt = $this->pdo->prepare($sql);
        $ovStmt->execute($params);
        if ($ovStmt->fetch()) {
            return ['available' => false, 'message' => 'Selected dates conflict with an already confirmed booking.'];
        }

        return ['available' => true, 'message' => 'Equipment is available for the selected dates.'];
    }

    /**
     * Farmer submits a booking request with transaction locking & price/deposit snapshots.
     *
     * @return array{success: bool, message: string, booking_id?: int}
     */
    public function createBooking(
        int $equipmentId,
        int $farmerId,
        string $startDate,
        string $endDate,
        string $farmerRemarks = ''
    ): array {
        try {
            $this->pdo->beginTransaction();

            $eqStmt = $this->pdo->prepare(
                'SELECT equipment_id, owner_id, equipment_name, rental_price_per_day, security_deposit,
                        approval_status, availability_status
                 FROM equipment
                 WHERE equipment_id = :eid
                 LIMIT 1 FOR UPDATE'
            );
            $eqStmt->execute([':eid' => $equipmentId]);
            $eq = $eqStmt->fetch();

            if (!$eq || $eq['approval_status'] !== 'approved' || $eq['availability_status'] !== 'available') {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'This equipment is not approved or available for booking.'];
            }

            if ((int) $eq['owner_id'] === $farmerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'You cannot book your own equipment.'];
            }

            $pricing = self::calculatePricing(
                (float) $eq['rental_price_per_day'],
                (float) $eq['security_deposit'],
                $startDate,
                $endDate
            );
            if (!$pricing['valid']) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => $pricing['message']];
            }

            $avail = $this->isDateRangeAvailable(
                $equipmentId,
                (string) $pricing['start_date'],
                (string) $pricing['end_date'],
                null,
                true
            );
            if (!$avail['available']) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => $avail['message']];
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO equipment_bookings (
                    equipment_id, farmer_id, start_date, end_date, total_rental_days,
                    rental_price_snapshot, security_deposit_snapshot, total_amount,
                    booking_status, farmer_remarks
                 ) VALUES (
                    :eid, :fid, :sdate, :edate, :days,
                    :price_snap, :dep_snap, :total,
                    "pending", :rem
                 )'
            );
            $ins->execute([
                ':eid'        => $equipmentId,
                ':fid'        => $farmerId,
                ':sdate'      => $pricing['start_date'],
                ':edate'      => $pricing['end_date'],
                ':days'       => $pricing['total_days'],
                ':price_snap' => round((float) $eq['rental_price_per_day'], 2),
                ':dep_snap'   => $pricing['security_deposit'],
                ':total'      => $pricing['total_amount'],
                ':rem'        => trim($farmerRemarks) !== '' ? trim($farmerRemarks) : null,
            ]);

            $bookingId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            $this->notifier->notifyUser(
                (int) $eq['owner_id'],
                'New Equipment Booking Request',
                "Booking #{$bookingId} requested for \"{$eq['equipment_name']}\" ({$pricing['start_date']} to {$pricing['end_date']}).",
                'booking',
                $bookingId
            );
            $this->notifier->notifyAdmins(
                'New Equipment Booking',
                "Booking #{$bookingId} submitted for \"{$eq['equipment_name']}\".",
                'booking',
                $bookingId
            );

            return [
                'success'    => true,
                'message'    => "Booking request #{$bookingId} submitted! Waiting for equipment owner confirmation.",
                'booking_id' => $bookingId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Create Booking Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to submit booking request. Please try again.'];
        }
    }

    /**
     * Owner approves (confirms) or rejects a pending booking request.
     * Re-checks overlap with FOR UPDATE lock before confirming.
     *
     * @return array{success: bool, message: string}
     */
    public function respondToBooking(int $bookingId, int $ownerId, string $decision, string $ownerRemarks = ''): array
    {
        if (!in_array($decision, ['confirmed', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Invalid booking decision.'];
        }
        $ownerRemarks = trim($ownerRemarks);
        if ($decision === 'rejected' && $ownerRemarks === '') {
            return ['success' => false, 'message' => 'Please provide a reason when rejecting a booking request.'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                'SELECT eb.*, e.owner_id, e.equipment_name
                 FROM equipment_bookings eb
                 JOIN equipment e ON eb.equipment_id = e.equipment_id
                 WHERE eb.booking_id = :bid
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':bid' => $bookingId]);
            $booking = $stmt->fetch();

            if (!$booking || (int) $booking['owner_id'] !== $ownerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Booking not found or access denied.'];
            }
            if ($booking['booking_status'] !== 'pending') {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Only pending booking requests can be approved or rejected.'];
            }

            if ($decision === 'confirmed') {
                $avail = $this->isDateRangeAvailable(
                    (int) $booking['equipment_id'],
                    (string) $booking['start_date'],
                    (string) $booking['end_date'],
                    $bookingId,
                    true
                );
                if (!$avail['available']) {
                    $this->pdo->rollBack();
                    return ['success' => false, 'message' => $avail['message']];
                }
            }

            $upd = $this->pdo->prepare(
                'UPDATE equipment_bookings
                 SET booking_status = :st,
                     owner_remarks = :rem
                 WHERE booking_id = :bid'
            );
            $upd->execute([
                ':st'  => $decision,
                ':rem' => $ownerRemarks !== '' ? $ownerRemarks : null,
                ':bid' => $bookingId,
            ]);

            $this->pdo->commit();

            $label = $decision === 'confirmed' ? 'Confirmed' : 'Rejected';
            $this->notifier->notifyUser(
                (int) $booking['farmer_id'],
                "Booking Request {$label}",
                "Your booking #{$bookingId} for \"{$booking['equipment_name']}\" ({$booking['start_date']} to {$booking['end_date']}) was {$label}.",
                'booking',
                $bookingId
            );

            return ['success' => true, 'message' => "Booking #{$bookingId} {$label} successfully."];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Respond Booking Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update booking status.'];
        }
    }

    /**
     * Farmer cancels own booking or Admin intervenes/cancels a booking.
     *
     * @return array{success: bool, message: string}
     */
    public function cancelBooking(int $bookingId, int $actorId, string $actorRole, string $reason = ''): array
    {
        if (!in_array($actorRole, ['farmer', 'admin'], true)) {
            return ['success' => false, 'message' => 'Unauthorized to cancel this booking.'];
        }
        $reason = trim($reason);
        if ($reason === '') {
            return ['success' => false, 'message' => 'Please provide a cancellation reason.'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                'SELECT eb.*, e.owner_id, e.equipment_name
                 FROM equipment_bookings eb
                 JOIN equipment e ON eb.equipment_id = e.equipment_id
                 WHERE eb.booking_id = :bid
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':bid' => $bookingId]);
            $booking = $stmt->fetch();

            if (!$booking) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Booking not found.'];
            }
            if ($actorRole === 'farmer' && (int) $booking['farmer_id'] !== $actorId) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Unauthorized to cancel this booking.'];
            }
            if (!in_array($booking['booking_status'], ['pending', 'confirmed'], true)) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Only pending or confirmed bookings can be cancelled.'];
            }

            $upd = $this->pdo->prepare(
                'UPDATE equipment_bookings
                 SET booking_status = "cancelled",
                     cancellation_reason = :reason
                 WHERE booking_id = :bid'
            );
            $upd->execute([':reason' => $reason, ':bid' => $bookingId]);
            $this->pdo->commit();

            if ($actorRole === 'farmer') {
                $this->notifier->notifyUser(
                    (int) $booking['owner_id'],
                    'Booking Cancelled by Farmer',
                    "Booking #{$bookingId} for \"{$booking['equipment_name']}\" was cancelled by the farmer. Reason: {$reason}",
                    'booking',
                    $bookingId
                );
            } else {
                $this->notifier->notifyUser(
                    (int) $booking['farmer_id'],
                    'Booking Cancelled by Admin',
                    "Booking #{$bookingId} for \"{$booking['equipment_name']}\" was cancelled by Admin. Reason: {$reason}",
                    'booking',
                    $bookingId
                );
                $this->notifier->notifyUser(
                    (int) $booking['owner_id'],
                    'Booking Cancelled by Admin',
                    "Booking #{$bookingId} for \"{$booking['equipment_name']}\" was cancelled by Admin. Reason: {$reason}",
                    'booking',
                    $bookingId
                );
            }

            return ['success' => true, 'message' => "Booking #{$bookingId} cancelled successfully."];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Cancel Booking Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to cancel booking.'];
        }
    }

    /**
     * Owner or Admin marks a confirmed booking as completed.
     *
     * @return array{success: bool, message: string}
     */
    public function completeBooking(int $bookingId, int $actorId, string $actorRole): array
    {
        if (!in_array($actorRole, ['owner', 'admin'], true)) {
            return ['success' => false, 'message' => 'Unauthorized action.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT eb.*, e.owner_id, e.equipment_name
             FROM equipment_bookings eb
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             WHERE eb.booking_id = :bid LIMIT 1'
        );
        $stmt->execute([':bid' => $bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            return ['success' => false, 'message' => 'Booking not found.'];
        }
        if ($actorRole === 'owner' && (int) $booking['owner_id'] !== $actorId) {
            return ['success' => false, 'message' => 'Access denied.'];
        }
        if ($booking['booking_status'] !== 'confirmed') {
            return ['success' => false, 'message' => 'Only confirmed bookings can be marked completed.'];
        }

        $this->pdo->prepare('UPDATE equipment_bookings SET booking_status = "completed" WHERE booking_id = :bid')
            ->execute([':bid' => $bookingId]);

        $this->notifier->notifyUser(
            (int) $booking['farmer_id'],
            'Booking Completed',
            "Your booking #{$bookingId} for \"{$booking['equipment_name']}\" has been marked completed.",
            'booking',
            $bookingId
        );

        return ['success' => true, 'message' => "Booking #{$bookingId} marked as completed."];
    }

    /**
     * Farmer: Lists own bookings.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listFarmerBookings(int $farmerId, string $status = ''): array
    {
        $sql = 'SELECT eb.*, e.equipment_name, e.district, e.state, ec.category_name,
                       u.full_name AS owner_name, u.phone AS owner_phone
                FROM equipment_bookings eb
                JOIN equipment e ON eb.equipment_id = e.equipment_id
                JOIN equipment_categories ec ON e.category_id = ec.category_id
                JOIN users u ON e.owner_id = u.user_id
                WHERE eb.farmer_id = :fid';
        $params = [':fid' => $farmerId];

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND eb.booking_status = :st';
            $params[':st'] = $status;
        }
        $sql .= ' ORDER BY eb.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Owner: Lists bookings for own equipment.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listOwnerBookings(int $ownerId, string $status = ''): array
    {
        $sql = 'SELECT eb.*, e.equipment_name, e.district, ec.category_name,
                       f.full_name AS farmer_name, f.phone AS farmer_phone, f.email AS farmer_email
                FROM equipment_bookings eb
                JOIN equipment e ON eb.equipment_id = e.equipment_id
                JOIN equipment_categories ec ON e.category_id = ec.category_id
                JOIN users f ON eb.farmer_id = f.user_id
                WHERE e.owner_id = :oid';
        $params = [':oid' => $ownerId];

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND eb.booking_status = :st';
            $params[':st'] = $status;
        }
        $sql .= ' ORDER BY FIELD(eb.booking_status, "pending", "confirmed", "completed", "cancelled", "rejected"), eb.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Admin: Monitors all platform bookings.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAdminBookings(array $filters = []): array
    {
        $sql = 'SELECT eb.*, e.equipment_name, e.district, ec.category_name,
                       f.full_name AS farmer_name, o.full_name AS owner_name
                FROM equipment_bookings eb
                JOIN equipment e ON eb.equipment_id = e.equipment_id
                JOIN equipment_categories ec ON e.category_id = ec.category_id
                JOIN users f ON eb.farmer_id = f.user_id
                JOIN users o ON e.owner_id = o.user_id
                WHERE 1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND eb.booking_status = :st';
            $params[':st'] = $status;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (e.equipment_name LIKE :q1 OR f.full_name LIKE :q2 OR o.full_name LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql .= ' ORDER BY eb.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Admin: Lists booking disputes with search, status/date filters, and pagination.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, total_pages: int}
     */
    public function listAdminDisputes(array $filters = [], int $page = 1, int $perPage = 10): array
    {
        $where  = '1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, ['open', 'under_review', 'resolved', 'rejected'], true)) {
            $where .= ' AND bd.status = :st';
            $params[':st'] = $status;
        }
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && DateTimeImmutable::createFromFormat('!Y-m-d', $dateFrom)) {
            $where .= ' AND bd.created_at >= :df';
            $params[':df'] = $dateFrom . ' 00:00:00';
        }
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '' && DateTimeImmutable::createFromFormat('!Y-m-d', $dateTo)) {
            $where .= ' AND bd.created_at <= :dt';
            $params[':dt'] = $dateTo . ' 23:59:59';
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where .= ' AND (CAST(bd.booking_id AS CHAR) = :q1 OR e.equipment_name LIKE :q2 OR f.full_name LIKE :q3 OR o.full_name LIKE :q4 OR bd.reason LIKE :q5)';
            $like = '%' . $search . '%';
            $params[':q1'] = $search;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $cntSql = "SELECT COUNT(*)
                   FROM booking_disputes bd
                   JOIN equipment_bookings eb ON bd.booking_id = eb.booking_id
                   JOIN equipment e ON eb.equipment_id = e.equipment_id
                   JOIN users f ON eb.farmer_id = f.user_id
                   JOIN users o ON e.owner_id = o.user_id
                   WHERE {$where}";
        $cntStmt = $this->pdo->prepare($cntSql);
        $cntStmt->execute($params);
        $total      = (int) $cntStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT bd.*, eb.start_date, eb.end_date, eb.total_amount, eb.booking_status,
                       e.equipment_name, f.full_name AS farmer_name, o.full_name AS owner_name,
                       r.full_name AS raised_by_name
                FROM booking_disputes bd
                JOIN equipment_bookings eb ON bd.booking_id = eb.booking_id
                JOIN equipment e ON eb.equipment_id = e.equipment_id
                JOIN users f ON eb.farmer_id = f.user_id
                JOIN users o ON e.owner_id = o.user_id
                JOIN users r ON bd.raised_by_user_id = r.user_id
                WHERE {$where}
                ORDER BY FIELD(bd.status, 'open', 'under_review', 'resolved', 'rejected'), bd.created_at DESC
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

    /**
     * Admin: Fetches full dispute details and status history.
     *
     * @return array<string, mixed>|null
     */
    public function getDisputeDetails(int $disputeId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT bd.*, eb.start_date, eb.end_date, eb.total_amount, eb.booking_status,
                    eb.farmer_id, e.owner_id, e.equipment_name,
                    f.full_name AS farmer_name, f.email AS farmer_email,
                    o.full_name AS owner_name, o.email AS owner_email,
                    r.full_name AS raised_by_name
             FROM booking_disputes bd
             JOIN equipment_bookings eb ON bd.booking_id = eb.booking_id
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             JOIN users f ON eb.farmer_id = f.user_id
             JOIN users o ON e.owner_id = o.user_id
             JOIN users r ON bd.raised_by_user_id = r.user_id
             WHERE bd.dispute_id = :did LIMIT 1'
        );
        $stmt->execute([':did' => $disputeId]);
        $disp = $stmt->fetch();
        if (!$disp) {
            return null;
        }

        $hStmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS changed_by_name
             FROM booking_dispute_history h
             JOIN users u ON h.changed_by = u.user_id
             WHERE h.dispute_id = :did
             ORDER BY h.created_at ASC'
        );
        $hStmt->execute([':did' => $disputeId]);
        $disp['history'] = $hStmt->fetchAll();

        return $disp;
    }

    /**
     * Admin: Updates dispute status, saves remarks, logs history, and notifies Farmer & Owner.
     *
     * @return array{success: bool, message: string}
     */
    public function updateDisputeStatus(int $disputeId, int $adminId, string $newStatus, string $remarks = ''): array
    {
        if (!in_array($newStatus, ['open', 'under_review', 'resolved', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Invalid dispute status.'];
        }
        $remarks = trim($remarks);
        if (in_array($newStatus, ['resolved', 'rejected'], true) && $remarks === '') {
            return ['success' => false, 'message' => 'Please provide admin remarks when resolving or rejecting a dispute.'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                'SELECT bd.*, eb.farmer_id, e.owner_id, e.equipment_name
                 FROM booking_disputes bd
                 JOIN equipment_bookings eb ON bd.booking_id = eb.booking_id
                 JOIN equipment e ON eb.equipment_id = e.equipment_id
                 WHERE bd.dispute_id = :did LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':did' => $disputeId]);
            $disp = $stmt->fetch();
            if (!$disp) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Dispute record not found.'];
            }

            $oldStatus  = (string) $disp['status'];
            $resolvedAt = in_array($newStatus, ['resolved', 'rejected'], true) ? date('Y-m-d H:i:s') : null;

            $this->pdo->prepare(
                'UPDATE booking_disputes
                 SET status = :st,
                     admin_remarks = COALESCE(NULLIF(:rem, ""), admin_remarks),
                     handled_by_admin_id = :aid,
                     resolved_at = COALESCE(:res_at, resolved_at)
                 WHERE dispute_id = :did'
            )->execute([
                ':st'     => $newStatus,
                ':rem'    => $remarks,
                ':aid'    => $adminId,
                ':res_at' => $resolvedAt,
                ':did'    => $disputeId,
            ]);

            $this->pdo->prepare(
                'INSERT INTO booking_dispute_history (dispute_id, old_status, new_status, changed_by, remarks)
                 VALUES (:did, :old, :new, :uid, :rem)'
            )->execute([
                ':did' => $disputeId,
                ':old' => $oldStatus,
                ':new' => $newStatus,
                ':uid' => $adminId,
                ':rem' => $remarks !== '' ? $remarks : "Status updated to {$newStatus}.",
            ]);

            $this->pdo->commit();

            $label = ucwords(str_replace('_', ' ', $newStatus));
            $msg   = "Booking #{$disp['booking_id']} dispute for \"{$disp['equipment_name']}\" is now {$label}.";
            $this->notifier->notifyUser((int) $disp['farmer_id'], "Dispute {$label}", $msg, 'booking', (int) $disp['booking_id']);
            $this->notifier->notifyUser((int) $disp['owner_id'], "Dispute {$label}", $msg, 'booking', (int) $disp['booking_id']);

            return ['success' => true, 'message' => "Dispute #{$disputeId} updated to {$label}."];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Dispute Update Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to update dispute status.'];
        }
    }
}
