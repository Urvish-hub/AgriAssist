<?php
/**
 * AgriAssist - Real Database Dashboard Queries (Phase 5.1)
 *
 * Replaces all Phase 3 hardcoded demonstration numbers with live PDO
 * queries scoped strictly to the authenticated user's ID and role.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';

class DashboardModel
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
     * Fetches real dashboard data scoped strictly to $farmerId.
     *
     * @return array<string, mixed>
     */
    public function getFarmerDashboard(int $farmerId): array
    {
        $caseStatsStmt = $this->pdo->prepare(
            'SELECT
                COUNT(*) AS total_cases,
                COALESCE(SUM(CASE WHEN status IN ("submitted", "assigned", "awaiting_farmer") THEN 1 ELSE 0 END), 0) AS pending_cases,
                COALESCE(SUM(CASE WHEN status IN ("in_progress", "escalated") THEN 1 ELSE 0 END), 0) AS in_progress_cases,
                COALESCE(SUM(CASE WHEN status IN ("resolved", "closed") THEN 1 ELSE 0 END), 0) AS resolved_cases
             FROM crop_cases
             WHERE farmer_id = :fid'
        );
        $caseStatsStmt->execute([':fid' => $farmerId]);
        $caseStats = $caseStatsStmt->fetch() ?: [];

        $bookingCnt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM equipment_bookings WHERE farmer_id = :fid AND booking_status IN ("pending", "confirmed")'
        );
        $bookingCnt->execute([':fid' => $farmerId]);

        $paymentCnt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM payments WHERE farmer_id = :fid AND payment_status IN ("pending", "submitted")'
        );
        $paymentCnt->execute([':fid' => $farmerId]);

        $inquiryCnt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM inquiries WHERE farmer_id = :fid AND status IN ("open", "assigned", "in_progress")'
        );
        $inquiryCnt->execute([':fid' => $farmerId]);

        $recentCases = $this->pdo->prepare(
            'SELECT cc.case_id, cc.problem_title, cc.priority, cc.status, cc.created_at, c.crop_name
             FROM crop_cases cc
             JOIN crops c ON cc.crop_id = c.crop_id
             WHERE cc.farmer_id = :fid
             ORDER BY cc.created_at DESC
             LIMIT 5'
        );
        $recentCases->execute([':fid' => $farmerId]);

        $bookings = $this->pdo->prepare(
            'SELECT b.booking_id, b.start_date, b.end_date, b.total_rental_days, b.total_amount, b.booking_status,
                    e.equipment_name
             FROM equipment_bookings b
             JOIN equipment e ON b.equipment_id = e.equipment_id
             WHERE b.farmer_id = :fid
             ORDER BY b.start_date DESC
             LIMIT 5'
        );
        $bookings->execute([':fid' => $farmerId]);

        $responses = $this->pdo->prepare(
            'SELECT r.response_id, r.diagnosis, r.recommended_treatment, r.responded_at,
                    cc.problem_title, u.full_name AS expert_name
             FROM case_responses r
             JOIN crop_cases cc ON r.case_id = cc.case_id
             JOIN users u ON r.expert_id = u.user_id
             WHERE cc.farmer_id = :fid
             ORDER BY r.responded_at DESC
             LIMIT 5'
        );
        $responses->execute([':fid' => $farmerId]);

        $notifs = $this->pdo->prepare(
            'SELECT notification_id, title, message, is_read, created_at
             FROM notifications
             WHERE user_id = :uid
             ORDER BY created_at DESC
             LIMIT 5'
        );
        $notifs->execute([':uid' => $farmerId]);

        $recEquip = $this->pdo->query(
            'SELECT e.equipment_id, e.equipment_name, e.rental_price_per_day, e.district, ec.category_name
             FROM equipment e
             JOIN equipment_categories ec ON e.category_id = ec.category_id
             WHERE e.approval_status = "approved" AND e.availability_status = "available"
             ORDER BY e.created_at DESC
             LIMIT 4'
        );

        return [
            'stats' => [
                'total_cases'       => (int) ($caseStats['total_cases'] ?? 0),
                'pending_cases'     => (int) ($caseStats['pending_cases'] ?? 0),
                'in_progress_cases' => (int) ($caseStats['in_progress_cases'] ?? 0),
                'resolved_cases'    => (int) ($caseStats['resolved_cases'] ?? 0),
                'active_bookings'   => (int) $bookingCnt->fetchColumn(),
                'pending_payments'  => (int) $paymentCnt->fetchColumn(),
                'open_inquiries'    => (int) $inquiryCnt->fetchColumn(),
            ],
            'recent_cases'          => $recentCases->fetchAll(),
            'upcoming_bookings'     => $bookings->fetchAll(),
            'expert_responses'      => $responses->fetchAll(),
            'notifications'         => $notifs->fetchAll(),
            'recommended_equipment' => $recEquip ? $recEquip->fetchAll() : [],
        ];
    }

    /**
     * Fetches real dashboard data scoped strictly to $expertId.
     *
     * @return array<string, mixed>
     */
    public function getExpertDashboard(int $expertId): array
    {
        $assignedCases = $this->pdo->prepare(
            'SELECT COUNT(*) FROM case_assignments WHERE expert_id = :eid AND assignment_status = "active"'
        );
        $assignedCases->execute([':eid' => $expertId]);

        $pendingCases = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM case_assignments ca
             JOIN crop_cases cc ON ca.case_id = cc.case_id
             WHERE ca.expert_id = :eid AND ca.assignment_status = "active"
               AND cc.status IN ("assigned", "in_progress", "awaiting_farmer")'
        );
        $pendingCases->execute([':eid' => $expertId]);

        $resolvedCases = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM case_assignments ca
             JOIN crop_cases cc ON ca.case_id = cc.case_id
             WHERE ca.expert_id = :eid AND cc.status IN ("resolved", "closed")'
        );
        $resolvedCases->execute([':eid' => $expertId]);

        $assignedInq = $this->pdo->prepare(
            'SELECT COUNT(*) FROM inquiry_assignments WHERE expert_id = :eid AND assignment_status = "active"'
        );
        $assignedInq->execute([':eid' => $expertId]);

        $pendingBlogs = $this->pdo->prepare(
            'SELECT COUNT(*) FROM blogs WHERE author_id = :eid AND status = "pending"'
        );
        $pendingBlogs->execute([':eid' => $expertId]);

        $responsesCount = $this->pdo->prepare(
            'SELECT COUNT(*) FROM case_responses WHERE expert_id = :eid'
        );
        $responsesCount->execute([':eid' => $expertId]);

        $recentCases = $this->pdo->prepare(
            'SELECT cc.case_id, cc.case_number, cc.problem_title, cc.district, cc.priority, cc.status, c.crop_name
             FROM case_assignments ca
             JOIN crop_cases cc ON ca.case_id = cc.case_id
             JOIN crops c ON cc.crop_id = c.crop_id
             WHERE ca.expert_id = :eid AND ca.assignment_status = "active"
             ORDER BY ca.assigned_at DESC
             LIMIT 5'
        );
        $recentCases->execute([':eid' => $expertId]);

        $expertCaseBreakdown = $this->pdo->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN cc.status = "assigned" THEN 1 ELSE 0 END), 0) AS new_assignments,
                COALESCE(SUM(CASE WHEN cc.status = "awaiting_farmer" THEN 1 ELSE 0 END), 0) AS awaiting_farmer,
                COALESCE(SUM(CASE WHEN cc.priority = "urgent" AND cc.status NOT IN ("resolved","closed") THEN 1 ELSE 0 END), 0) AS urgent_cases
             FROM case_assignments ca
             JOIN crop_cases cc ON ca.case_id = cc.case_id
             WHERE ca.expert_id = :eid AND ca.assignment_status = "active"'
        );
        $expertCaseBreakdown->execute([':eid' => $expertId]);
        $ecb = $expertCaseBreakdown->fetch() ?: [];

        $recentInq = $this->pdo->prepare(
            'SELECT i.inquiry_id, i.subject, i.priority, i.status, i.created_at
             FROM inquiry_assignments ia
             JOIN inquiries i ON ia.inquiry_id = i.inquiry_id
             WHERE ia.expert_id = :eid AND ia.assignment_status = "active"
             ORDER BY ia.assigned_at DESC
             LIMIT 5'
        );
        $recentInq->execute([':eid' => $expertId]);

        $recentBlogs = $this->pdo->prepare(
            'SELECT blog_id, title, status, created_at FROM blogs WHERE author_id = :eid ORDER BY created_at DESC LIMIT 5'
        );
        $recentBlogs->execute([':eid' => $expertId]);

        return [
            'stats' => [
                'assigned_cases'     => (int) $assignedCases->fetchColumn(),
                'new_assignments'    => (int) ($ecb['new_assignments'] ?? 0),
                'pending_cases'      => (int) $pendingCases->fetchColumn(),
                'awaiting_farmer'    => (int) ($ecb['awaiting_farmer'] ?? 0),
                'resolved_cases'     => (int) $resolvedCases->fetchColumn(),
                'urgent_cases'       => (int) ($ecb['urgent_cases'] ?? 0),
                'assigned_inquiries' => (int) $assignedInq->fetchColumn(),
                'pending_blogs'      => (int) $pendingBlogs->fetchColumn(),
                'total_responses'    => (int) $responsesCount->fetchColumn(),
            ],
            'recent_cases'     => $recentCases->fetchAll(),
            'recent_inquiries' => $recentInq->fetchAll(),
            'recent_blogs'     => $recentBlogs->fetchAll(),
        ];
    }

    /**
     * Fetches real dashboard data scoped strictly to $ownerId.
     *
     * @return array<string, mixed>
     */
    public function getOwnerDashboard(int $ownerId): array
    {
        $eqStatsStmt = $this->pdo->prepare(
            'SELECT
                COUNT(*) AS total_equipment,
                COALESCE(SUM(CASE WHEN approval_status = "approved" THEN 1 ELSE 0 END), 0) AS approved_equipment,
                COALESCE(SUM(CASE WHEN approval_status = "pending" THEN 1 ELSE 0 END), 0) AS pending_equipment
             FROM equipment WHERE owner_id = :oid'
        );
        $eqStatsStmt->execute([':oid' => $ownerId]);
        $eqStats = $eqStatsStmt->fetch() ?: [];

        $bkStatsStmt = $this->pdo->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN b.booking_status = "pending" THEN 1 ELSE 0 END), 0) AS new_requests,
                COALESCE(SUM(CASE WHEN b.booking_status = "confirmed" THEN 1 ELSE 0 END), 0) AS confirmed_bookings
             FROM equipment_bookings b
             JOIN equipment e ON b.equipment_id = e.equipment_id
             WHERE e.owner_id = :oid'
        );
        $bkStatsStmt->execute([':oid' => $ownerId]);
        $bkStats = $bkStatsStmt->fetch() ?: [];

        $earningsStmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(p.amount), 0)
             FROM payments p
             JOIN equipment_bookings b ON p.booking_id = b.booking_id
             JOIN equipment e ON b.equipment_id = e.equipment_id
             WHERE e.owner_id = :oid AND p.payment_status = "verified"'
        );
        $earningsStmt->execute([':oid' => $ownerId]);

        $recentRequests = $this->pdo->prepare(
            'SELECT b.booking_id, b.start_date, b.end_date, b.total_amount, b.booking_status, e.equipment_name
             FROM equipment_bookings b
             JOIN equipment e ON b.equipment_id = e.equipment_id
             WHERE e.owner_id = :oid
             ORDER BY b.created_at DESC
             LIMIT 5'
        );
        $recentRequests->execute([':oid' => $ownerId]);

        $equipList = $this->pdo->prepare(
            'SELECT equipment_id, equipment_name, rental_price_per_day, approval_status, availability_status
             FROM equipment WHERE owner_id = :oid ORDER BY created_at DESC LIMIT 5'
        );
        $equipList->execute([':oid' => $ownerId]);

        $reviewsStmt = $this->pdo->prepare(
            'SELECT r.rating, r.review_text, r.created_at, e.equipment_name
             FROM reviews r
             JOIN equipment e ON r.equipment_id = e.equipment_id
             WHERE r.owner_id = :oid AND r.moderation_status = "approved"
             ORDER BY r.created_at DESC
             LIMIT 5'
        );
        $reviewsStmt->execute([':oid' => $ownerId]);

        return [
            'stats' => [
                'total_equipment'    => (int) ($eqStats['total_equipment'] ?? 0),
                'approved_equipment' => (int) ($eqStats['approved_equipment'] ?? 0),
                'pending_equipment'  => (int) ($eqStats['pending_equipment'] ?? 0),
                'new_requests'       => (int) ($bkStats['new_requests'] ?? 0),
                'confirmed_bookings' => (int) ($bkStats['confirmed_bookings'] ?? 0),
                'verified_earnings'  => (float) $earningsStmt->fetchColumn(),
            ],
            'recent_requests' => $recentRequests->fetchAll(),
            'equipment_list'  => $equipList->fetchAll(),
            'recent_reviews'  => $reviewsStmt->fetchAll(),
        ];
    }

    /**
     * Fetches real platform-wide counts and chart datasets for Admin Dashboard.
     *
     * @return array<string, mixed>
     */
    public function getAdminDashboard(): array
    {
        $userCounts = $this->pdo->query(
            'SELECT
                COALESCE(SUM(CASE WHEN role = "farmer" THEN 1 ELSE 0 END), 0) AS farmers,
                COALESCE(SUM(CASE WHEN role = "expert" THEN 1 ELSE 0 END), 0) AS experts,
                COALESCE(SUM(CASE WHEN role = "owner" THEN 1 ELSE 0 END), 0) AS owners
             FROM users'
        )->fetch() ?: [];

        $totalCases = (int) $this->pdo->query('SELECT COUNT(*) FROM crop_cases')->fetchColumn();
        $caseBreakdown = $this->pdo->query(
            'SELECT
                COALESCE(SUM(CASE WHEN cc.status = "submitted" THEN 1 ELSE 0 END), 0) AS new_cases,
                COALESCE(SUM(CASE WHEN cc.status = "submitted" OR NOT EXISTS (SELECT 1 FROM case_assignments ca WHERE ca.case_id = cc.case_id AND ca.assignment_status = "active") THEN 1 ELSE 0 END), 0) AS unassigned_cases,
                COALESCE(SUM(CASE WHEN cc.status = "assigned" THEN 1 ELSE 0 END), 0) AS assigned_cases,
                COALESCE(SUM(CASE WHEN cc.status = "in_progress" THEN 1 ELSE 0 END), 0) AS in_progress_cases,
                COALESCE(SUM(CASE WHEN cc.status = "awaiting_farmer" THEN 1 ELSE 0 END), 0) AS awaiting_farmer_cases,
                COALESCE(SUM(CASE WHEN cc.status IN ("resolved", "closed") THEN 1 ELSE 0 END), 0) AS resolved_cases,
                COALESCE(SUM(CASE WHEN cc.priority = "urgent" AND cc.status NOT IN ("resolved", "closed") THEN 1 ELSE 0 END), 0) AS urgent_cases
             FROM crop_cases cc'
        )->fetch() ?: [];
        $totalEquip = (int) $this->pdo->query('SELECT COUNT(*) FROM equipment')->fetchColumn();
        $totalBooks = (int) $this->pdo->query('SELECT COUNT(*) FROM equipment_bookings')->fetchColumn();
        $pendPay    = (int) $this->pdo->query('SELECT COUNT(*) FROM payments WHERE payment_status IN ("pending","submitted")')->fetchColumn();
        $openInq    = (int) $this->pdo->query('SELECT COUNT(*) FROM inquiries WHERE status IN ("open","assigned","in_progress")')->fetchColumn();

        $monthlyReg = $this->pdo->query(
            'SELECT DATE_FORMAT(created_at, "%b %Y") AS ym, COUNT(*) AS cnt
             FROM users
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
             GROUP BY DATE_FORMAT(created_at, "%Y-%m"), ym
             ORDER BY DATE_FORMAT(created_at, "%Y-%m") ASC'
        )->fetchAll();

        $caseDist = $this->pdo->query(
            'SELECT status, COUNT(*) AS cnt FROM crop_cases GROUP BY status'
        )->fetchAll();

        $bookingCat = $this->pdo->query(
            'SELECT ec.category_name, COUNT(b.booking_id) AS cnt
             FROM equipment_categories ec
             LEFT JOIN equipment e ON ec.category_id = e.category_id
             LEFT JOIN equipment_bookings b ON e.equipment_id = b.equipment_id
             GROUP BY ec.category_id, ec.category_name'
        )->fetchAll();

        $paySummary = $this->pdo->query(
            'SELECT payment_method, COUNT(*) AS cnt FROM payments WHERE payment_status = "verified" GROUP BY payment_method'
        )->fetchAll();

        return [
            'stats' => [
                'farmers'          => (int) ($userCounts['farmers'] ?? 0),
                'experts'          => (int) ($userCounts['experts'] ?? 0),
                'owners'           => (int) ($userCounts['owners'] ?? 0),
                'crop_cases'            => $totalCases,
                'new_cases'             => (int) ($caseBreakdown['new_cases'] ?? 0),
                'unassigned_cases'      => (int) ($caseBreakdown['unassigned_cases'] ?? 0),
                'assigned_cases'        => (int) ($caseBreakdown['assigned_cases'] ?? 0),
                'in_progress_cases'     => (int) ($caseBreakdown['in_progress_cases'] ?? 0),
                'awaiting_farmer_cases' => (int) ($caseBreakdown['awaiting_farmer_cases'] ?? 0),
                'resolved_cases'        => (int) ($caseBreakdown['resolved_cases'] ?? 0),
                'urgent_cases'          => (int) ($caseBreakdown['urgent_cases'] ?? 0),
                'equipment'             => $totalEquip,
                'bookings'         => $totalBooks,
                'pending_payments' => $pendPay,
                'open_inquiries'   => $openInq,
            ],
            'charts' => [
                'registrations' => $monthlyReg,
                'cases'         => $caseDist,
                'bookings'      => $bookingCat,
                'payments'      => $paySummary,
            ],
        ];
    }
}
