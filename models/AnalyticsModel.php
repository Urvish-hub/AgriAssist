<?php
/**
 * AgriAssist - Admin Analytics & Safe CSV Reports Model (Phase 14)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';

class AnalyticsModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $conn = $pdo ?? getDBConnection();
        if (!$conn instanceof PDO) {
            throw new RuntimeException('Database connection unavailable.');
        }
        $this->pdo = $conn;
    }

    /**
     * Validates and resolves date range filters server-side.
     *
     * @return array{preset: string, start: ?string, end: ?string, label: string}
     */
    public static function resolveDateRange(string $preset = 'all', string $customStart = '', string $customEnd = ''): array
    {
        $today = date('Y-m-d');
        return match ($preset) {
            '7d'     => ['preset' => '7d', 'start' => date('Y-m-d', strtotime('-6 days')), 'end' => $today, 'label' => 'Last 7 Days'],
            '30d'    => ['preset' => '30d', 'start' => date('Y-m-d', strtotime('-29 days')), 'end' => $today, 'label' => 'Last 30 Days'],
            '90d'    => ['preset' => '90d', 'start' => date('Y-m-d', strtotime('-89 days')), 'end' => $today, 'label' => 'Last 90 Days'],
            'year'   => ['preset' => 'year', 'start' => date('Y-01-01'), 'end' => $today, 'label' => 'This Year'],
            'custom' => self::validateCustomRange($customStart, $customEnd),
            default  => ['preset' => 'all', 'start' => null, 'end' => null, 'label' => 'All Time'],
        };
    }

    private static function validateCustomRange(string $start, string $end): array
    {
        $s = DateTimeImmutable::createFromFormat('!Y-m-d', trim($start));
        $e = DateTimeImmutable::createFromFormat('!Y-m-d', trim($end));
        if (!$s || !$e || $e < $s) {
            return ['preset' => 'all', 'start' => null, 'end' => null, 'label' => 'All Time'];
        }
        return [
            'preset' => 'custom',
            'start'  => $s->format('Y-m-d'),
            'end'    => $e->format('Y-m-d'),
            'label'  => $s->format('Y-m-d') . ' to ' . $e->format('Y-m-d'),
        ];
    }

    private function dateWhere(string $column, array $range, array &$params, string $prefix = 'dt'): string
    {
        if (empty($range['start']) || empty($range['end'])) {
            return '';
        }
        $k1 = ':' . $prefix . '_s';
        $k2 = ':' . $prefix . '_e';
        $params[$k1] = $range['start'] . ' 00:00:00';
        $params[$k2] = $range['end'] . ' 23:59:59';
        return " AND {$column} BETWEEN {$k1} AND {$k2}";
    }

    private function countQuery(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Real database overview totals for Admin Analytics.
     *
     * @return array<string, int|float>
     */
    public function getOverviewStats(array $range): array
    {
        $pU = []; $wU = $this->dateWhere('created_at', $range, $pU, 'u');
        $pC = []; $wC = $this->dateWhere('created_at', $range, $pC, 'c');
        $pE = []; $wE = $this->dateWhere('created_at', $range, $pE, 'e');
        $pB = []; $wB = $this->dateWhere('created_at', $range, $pB, 'b');
        $pP = []; $wP = $this->dateWhere('created_at', $range, $pP, 'p');
        $pR = []; $wR = $this->dateWhere('created_at', $range, $pR, 'r');
        $pF = []; $wF = $this->dateWhere('created_at', $range, $pF, 'f');
        $pBl = []; $wBl = $this->dateWhere('created_at', $range, $pBl, 'bl');
        $pI = []; $wI = $this->dateWhere('created_at', $range, $pI, 'i');

        $payTotalStmt = $this->pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'verified' {$wP}");
        $payTotalStmt->execute($pP);
        $verifiedAmount = (float) $payTotalStmt->fetchColumn();

        return [
            'total_users'         => $this->countQuery("SELECT COUNT(*) FROM users WHERE 1=1 {$wU}", $pU),
            'active_farmers'      => $this->countQuery("SELECT COUNT(*) FROM users WHERE role='farmer' AND status='active' {$wU}", $pU),
            'active_experts'      => $this->countQuery("SELECT COUNT(*) FROM users WHERE role='expert' AND status='active' {$wU}", $pU),
            'active_owners'       => $this->countQuery("SELECT COUNT(*) FROM users WHERE role='owner' AND status='active' {$wU}", $pU),
            'pending_approvals'   => $this->countQuery("SELECT COUNT(*) FROM users WHERE approval_status='pending' {$wU}", $pU),
            'total_cases'         => $this->countQuery("SELECT COUNT(*) FROM crop_cases WHERE 1=1 {$wC}", $pC),
            'open_cases'          => $this->countQuery("SELECT COUNT(*) FROM crop_cases WHERE status NOT IN ('resolved','closed') {$wC}", $pC),
            'resolved_cases'      => $this->countQuery("SELECT COUNT(*) FROM crop_cases WHERE status IN ('resolved','closed') {$wC}", $pC),
            'total_equipment'     => $this->countQuery("SELECT COUNT(*) FROM equipment WHERE 1=1 {$wE}", $pE),
            'pending_equipment'   => $this->countQuery("SELECT COUNT(*) FROM equipment WHERE approval_status='pending' {$wE}", $pE),
            'total_bookings'      => $this->countQuery("SELECT COUNT(*) FROM equipment_bookings WHERE 1=1 {$wB}", $pB),
            'confirmed_bookings'  => $this->countQuery("SELECT COUNT(*) FROM equipment_bookings WHERE booking_status='confirmed' {$wB}", $pB),
            'completed_bookings'  => $this->countQuery("SELECT COUNT(*) FROM equipment_bookings WHERE booking_status='completed' {$wB}", $pB),
            'cancelled_bookings'  => $this->countQuery("SELECT COUNT(*) FROM equipment_bookings WHERE booking_status='cancelled' {$wB}", $pB),
            'verified_payments'   => $this->countQuery("SELECT COUNT(*) FROM payments WHERE payment_status='verified' {$wP}", $pP),
            'verified_amount'     => $verifiedAmount,
            'pending_payments'    => $this->countQuery("SELECT COUNT(*) FROM payments WHERE payment_status IN ('pending','submitted') {$wP}", $pP),
            'pending_refunds'     => $this->countQuery("SELECT COUNT(*) FROM refunds WHERE status='pending' {$wR}", $pR),
            'total_forum_posts'   => $this->countQuery("SELECT COUNT(*) FROM forum_posts WHERE moderation_status<>'deleted' {$wF}", $pF),
            'published_blogs'     => $this->countQuery("SELECT COUNT(*) FROM blogs WHERE status='published' {$wBl}", $pBl),
            'pending_inquiries'   => $this->countQuery("SELECT COUNT(*) FROM inquiries WHERE status IN ('open','assigned','in_progress','awaiting_farmer') {$wI}", $pI),
            'resolved_inquiries'  => $this->countQuery("SELECT COUNT(*) FROM inquiries WHERE status IN ('resolved','closed') {$wI}", $pI),
        ];
    }

    /**
     * Real SQL aggregations for all 7 analytics charts.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getChartsData(array $range): array
    {
        $fetchAll = function (string $sql, array $params = []): array {
            $st = $this->pdo->prepare($sql);
            $st->execute($params);
            return $st->fetchAll();
        };

        $p1 = []; $w1 = $this->dateWhere('created_at', $range, $p1, 'c1');
        $p2 = []; $w2 = $this->dateWhere('created_at', $range, $p2, 'c2');
        $p3 = []; $w3 = $this->dateWhere('created_at', $range, $p3, 'c3');
        $p4 = []; $w4 = $this->dateWhere('b.created_at', $range, $p4, 'c4');
        $p5 = []; $w5 = $this->dateWhere('created_at', $range, $p5, 'c5');
        $p6 = []; $w6 = $this->dateWhere('created_at', $range, $p6, 'c6');

        return [
            'registrations' => $fetchAll(
                "SELECT DATE_FORMAT(created_at, '%Y-%m') AS label, COUNT(*) AS cnt
                 FROM users WHERE 1=1 {$w1}
                 GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                 ORDER BY label ASC",
                $p1
            ),
            'crop_cases' => $fetchAll(
                "SELECT status AS label, COUNT(*) AS cnt FROM crop_cases WHERE 1=1 {$w2} GROUP BY status",
                $p2
            ),
            'bookings_trend' => $fetchAll(
                "SELECT DATE_FORMAT(created_at, '%Y-%m') AS label, COUNT(*) AS cnt
                 FROM equipment_bookings WHERE 1=1 {$w3}
                 GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                 ORDER BY label ASC",
                $p3
            ),
            'equipment_categories' => $fetchAll(
                "SELECT ec.category_name AS label, COUNT(b.booking_id) AS cnt
                 FROM equipment_categories ec
                 LEFT JOIN equipment e ON ec.category_id = e.category_id
                 LEFT JOIN equipment_bookings b ON e.equipment_id = b.equipment_id {$w4}
                 GROUP BY ec.category_id, ec.category_name",
                $p4
            ),
            'payments' => $fetchAll(
                "SELECT payment_status AS label, COUNT(*) AS cnt FROM payments WHERE 1=1 {$w5} GROUP BY payment_status",
                $p5
            ),
            'inquiries' => $fetchAll(
                "SELECT status AS label, COUNT(*) AS cnt FROM inquiries WHERE 1=1 {$w6} GROUP BY status",
                $p6
            ),
        ];
    }

    /**
     * Neutralizes spreadsheet formula injection (=, +, -, @, tab, CR).
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            $str = "'" . $str;
        }
        return $str;
    }

    /**
     * Builds headers + sanitized rows for downloadable Admin CSV reports.
     * Never exports passwords, OTPs, or private tokens.
     *
     * @return array{filename: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    public function getCsvReport(string $type, array $range): array
    {
        $params = [];
        switch ($type) {
            case 'users':
                $w = $this->dateWhere('created_at', $range, $params, 'r');
                $sql = "SELECT user_id, full_name, email, phone, role, status, approval_status, created_at FROM users WHERE 1=1 {$w} ORDER BY created_at DESC";
                $headers = ['User ID', 'Full Name', 'Email', 'Phone', 'Role', 'Status', 'Approval', 'Created At'];
                break;
            case 'crop_cases':
                $w = $this->dateWhere('cc.created_at', $range, $params, 'r');
                $sql = "SELECT cc.case_id, cc.case_number, cc.problem_title, c.crop_name, cc.priority, cc.status, u.full_name AS farmer, cc.created_at
                        FROM crop_cases cc JOIN crops c ON cc.crop_id = c.crop_id JOIN users u ON cc.farmer_id = u.user_id
                        WHERE 1=1 {$w} ORDER BY cc.created_at DESC";
                $headers = ['Case ID', 'Case Number', 'Title', 'Crop', 'Priority', 'Status', 'Farmer', 'Created At'];
                break;
            case 'equipment':
                $w = $this->dateWhere('e.created_at', $range, $params, 'r');
                $sql = "SELECT e.equipment_id, e.equipment_name, ec.category_name, e.rental_price_per_day, e.district, e.approval_status, e.availability_status, u.full_name AS owner, e.created_at
                        FROM equipment e JOIN equipment_categories ec ON e.category_id = ec.category_id JOIN users u ON e.owner_id = u.user_id
                        WHERE 1=1 {$w} ORDER BY e.created_at DESC";
                $headers = ['Equipment ID', 'Name', 'Category', 'Rate/Day', 'District', 'Approval', 'Availability', 'Owner', 'Created At'];
                break;
            case 'bookings':
                $w = $this->dateWhere('eb.created_at', $range, $params, 'r');
                $sql = "SELECT eb.booking_id, e.equipment_name, f.full_name AS farmer, eb.start_date, eb.end_date, eb.total_amount, eb.booking_status, eb.created_at
                        FROM equipment_bookings eb JOIN equipment e ON eb.equipment_id = e.equipment_id JOIN users f ON eb.farmer_id = f.user_id
                        WHERE 1=1 {$w} ORDER BY eb.created_at DESC";
                $headers = ['Booking ID', 'Equipment', 'Farmer', 'Start Date', 'End Date', 'Total Amount', 'Status', 'Created At'];
                break;
            case 'payments':
                $w = $this->dateWhere('p.created_at', $range, $params, 'r');
                $sql = "SELECT p.payment_id, p.booking_id, f.full_name AS farmer, p.amount, p.payment_method, p.transaction_reference, p.payment_status, p.payment_date
                        FROM payments p JOIN users f ON p.farmer_id = f.user_id
                        WHERE 1=1 {$w} ORDER BY p.created_at DESC";
                $headers = ['Payment ID', 'Booking ID', 'Farmer', 'Amount', 'Method', 'Reference', 'Status', 'Payment Date'];
                break;
            case 'refunds':
                $w = $this->dateWhere('r.created_at', $range, $params, 'r');
                $sql = "SELECT r.refund_id, r.booking_id, f.full_name AS farmer, r.amount, r.refund_method, r.status, r.refund_reason, r.created_at
                        FROM refunds r JOIN users f ON r.farmer_id = f.user_id
                        WHERE 1=1 {$w} ORDER BY r.created_at DESC";
                $headers = ['Refund ID', 'Booking ID', 'Farmer', 'Amount', 'Method', 'Status', 'Reason', 'Created At'];
                break;
            case 'inquiries':
                $w = $this->dateWhere('i.created_at', $range, $params, 'r');
                $sql = "SELECT i.inquiry_id, i.inquiry_number, f.full_name AS farmer, i.category, i.subject, i.priority, i.status, i.created_at
                        FROM inquiries i JOIN users f ON i.farmer_id = f.user_id
                        WHERE 1=1 {$w} ORDER BY i.created_at DESC";
                $headers = ['Inquiry ID', 'Inquiry Number', 'Farmer', 'Category', 'Subject', 'Priority', 'Status', 'Created At'];
                break;
            default:
                throw new InvalidArgumentException('Invalid report type.');
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rawRows = $stmt->fetchAll(PDO::FETCH_NUM);

        $rows = [];
        foreach ($rawRows as $r) {
            $rows[] = array_map([self::class, 'sanitizeCsvCell'], $r);
        }

        return [
            'filename' => "agriassist_{$type}_" . date('Ymd_His') . '.csv',
            'headers'  => $headers,
            'rows'     => $rows,
        ];
    }
}
