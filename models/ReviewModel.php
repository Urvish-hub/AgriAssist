<?php
/**
 * AgriAssist - Equipment Ratings & Reviews Model (Phase 10)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/NotificationModel.php';

class ReviewModel
{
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
     * Farmer submits a 1-5 rating & review for their own COMPLETED booking (one review per booking).
     *
     * @return array{success: bool, message: string, review_id?: int}
     */
    public function submitReview(int $bookingId, int $farmerId, int $rating, string $title, string $text): array
    {
        $title = trim($title);
        $text  = trim($text);

        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'message' => 'Rating must be an integer between 1 and 5.'];
        }
        if ($text === '' || mb_strlen($text) < 10) {
            return ['success' => false, 'message' => 'Please write at least 10 characters in your review.'];
        }
        if ($title !== '' && mb_strlen($title) > 150) {
            return ['success' => false, 'message' => 'Review title must be 150 characters or fewer.'];
        }

        try {
            $this->pdo->beginTransaction();

            $bkStmt = $this->pdo->prepare(
                'SELECT eb.booking_id, eb.farmer_id, eb.equipment_id, eb.booking_status, e.owner_id, e.equipment_name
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
            if ($booking['booking_status'] !== 'completed') {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Only completed bookings can be reviewed.'];
            }

            $dupStmt = $this->pdo->prepare('SELECT review_id FROM reviews WHERE booking_id = :bid LIMIT 1');
            $dupStmt->execute([':bid' => $bookingId]);
            if ($dupStmt->fetch()) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'You have already submitted a review for this booking.'];
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO reviews (
                    booking_id, farmer_id, equipment_id, owner_id, rating,
                    review_title, review_text, moderation_status
                 ) VALUES (
                    :bid, :fid, :eid, :oid, :rating,
                    :title, :text, "approved"
                 )'
            );
            $ins->execute([
                ':bid'    => $bookingId,
                ':fid'    => $farmerId,
                ':eid'    => (int) $booking['equipment_id'],
                ':oid'    => (int) $booking['owner_id'],
                ':rating' => $rating,
                ':title'  => $title !== '' ? $title : null,
                ':text'   => $text,
            ]);
            $reviewId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            $this->notifier->notifyUser(
                (int) $booking['owner_id'],
                'New Equipment Review',
                "Your equipment \"{$booking['equipment_name']}\" received a {$rating}-star review.",
                'review',
                $reviewId
            );

            return ['success' => true, 'message' => 'Thank you! Your review has been published.', 'review_id' => $reviewId];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AgriAssist Review Submit Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Unable to submit review.'];
        }
    }

    /**
     * Completed bookings by $farmerId that have not yet been reviewed.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listCompletedReviewableBookings(int $farmerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT eb.booking_id, eb.start_date, eb.end_date, e.equipment_name, e.equipment_id
             FROM equipment_bookings eb
             JOIN equipment e ON eb.equipment_id = e.equipment_id
             WHERE eb.farmer_id = :fid
               AND eb.booking_status = "completed"
               AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.booking_id = eb.booking_id)
             ORDER BY eb.end_date DESC'
        );
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listFarmerReviews(int $farmerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, e.equipment_name, eb.start_date, eb.end_date
             FROM reviews r
             JOIN equipment e ON r.equipment_id = e.equipment_id
             JOIN equipment_bookings eb ON r.booking_id = eb.booking_id
             WHERE r.farmer_id = :fid
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listOwnerReviews(int $ownerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, e.equipment_name, f.full_name AS farmer_name
             FROM reviews r
             JOIN equipment e ON r.equipment_id = e.equipment_id
             JOIN users f ON r.farmer_id = f.user_id
             WHERE r.owner_id = :oid AND r.moderation_status = "approved"
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':oid' => $ownerId]);
        return $stmt->fetchAll();
    }

    /**
     * Returns published (approved) average rating and count for an equipment item.
     *
     * @return array{avg_rating: ?float, total_reviews: int}
     */
    public function getEquipmentRatingSummary(int $equipmentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS cnt, AVG(rating) AS avg_r
             FROM reviews
             WHERE equipment_id = :eid AND moderation_status = "approved"'
        );
        $stmt->execute([':eid' => $equipmentId]);
        $row = $stmt->fetch();
        $cnt = (int) ($row['cnt'] ?? 0);
        return [
            'avg_rating'    => $cnt > 0 ? round((float) $row['avg_r'], 1) : null,
            'total_reviews' => $cnt,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listEquipmentPublishedReviews(int $equipmentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, f.full_name AS farmer_name
             FROM reviews r
             JOIN users f ON r.farmer_id = f.user_id
             WHERE r.equipment_id = :eid AND r.moderation_status = "approved"
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([':eid' => $equipmentId]);
        return $stmt->fetchAll();
    }

    /**
     * Admin: Lists all reviews with search & moderation status filter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAdminReviews(array $filters = []): array
    {
        $sql = 'SELECT r.*, e.equipment_name, f.full_name AS farmer_name, o.full_name AS owner_name,
                       adm.full_name AS moderated_by_name
                FROM reviews r
                JOIN equipment e ON r.equipment_id = e.equipment_id
                JOIN users f ON r.farmer_id = f.user_id
                JOIN users o ON r.owner_id = o.user_id
                LEFT JOIN users adm ON r.moderated_by = adm.user_id
                WHERE 1=1';
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, ['approved', 'hidden', 'pending', 'rejected'], true)) {
            $sql .= ' AND r.moderation_status = :st';
            $params[':st'] = $status;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (e.equipment_name LIKE :q1 OR f.full_name LIKE :q2 OR r.review_text LIKE :q3 OR r.review_title LIKE :q4)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= ' ORDER BY r.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Admin-only: Hides or restores a review without permanently deleting it.
     *
     * @return array{success: bool, message: string}
     */
    public function moderateReview(int $reviewId, int $adminId, string $decision, string $remarks = ''): array
    {
        if (!in_array($decision, ['approved', 'hidden'], true)) {
            return ['success' => false, 'message' => 'Invalid review moderation decision.'];
        }
        $remarks = trim($remarks);
        if ($decision === 'hidden' && $remarks === '') {
            return ['success' => false, 'message' => 'Please provide moderation remarks when hiding a review.'];
        }

        $chk = $this->pdo->prepare('SELECT review_id FROM reviews WHERE review_id = :rid LIMIT 1');
        $chk->execute([':rid' => $reviewId]);
        if (!$chk->fetch()) {
            return ['success' => false, 'message' => 'Review not found.'];
        }

        $upd = $this->pdo->prepare(
            'UPDATE reviews
             SET moderation_status = :st,
                 admin_remarks = :rem,
                 moderated_by = :aid,
                 moderated_at = NOW()
             WHERE review_id = :rid'
        );
        $upd->execute([
            ':st'  => $decision,
            ':rem' => $remarks !== '' ? $remarks : null,
            ':aid' => $adminId,
            ':rid' => $reviewId,
        ]);

        $label = $decision === 'hidden' ? 'hidden' : 'restored';
        return ['success' => true, 'message' => "Review #{$reviewId} {$label} successfully."];
    }
}
