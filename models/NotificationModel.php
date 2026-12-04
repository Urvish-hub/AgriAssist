<?php
/**
 * AgriAssist - In-App Notification Service Model (Phase 6 & Phase 14)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/config/db.php';

class NotificationModel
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
     * Resolves a role-appropriate deep-link URL for a notification target.
     */
    public static function resolveActionUrl(?string $relatedType, ?int $relatedId, string $userRole = ''): ?string
    {
        if ($relatedType === null || $relatedId === null || $relatedId <= 0) {
            return null;
        }
        return match ($relatedType) {
            'crop_case' => match ($userRole) {
                'admin'  => 'admin/cases/view.php?id=' . $relatedId,
                'expert' => 'expert/view_case.php?id=' . $relatedId,
                default  => 'farmer/view_crop_case.php?id=' . $relatedId,
            },
            'inquiry' => match ($userRole) {
                'admin'  => 'admin/inquiries/view.php?id=' . $relatedId,
                'expert' => 'expert/inquiries/view.php?id=' . $relatedId,
                default  => 'farmer/inquiries/view.php?id=' . $relatedId,
            },
            'booking' => match ($userRole) {
                'admin' => 'admin/bookings/index.php',
                'owner' => 'owner/bookings/index.php',
                default => 'farmer/bookings/index.php',
            },
            'payment' => match ($userRole) {
                'admin' => 'admin/payments/index.php?tab=payments',
                'owner' => 'owner/payments/index.php',
                default => 'farmer/payments/view.php?id=' . $relatedId,
            },
            'refund' => match ($userRole) {
                'admin' => 'admin/payments/index.php?tab=refunds',
                'owner' => 'owner/payments/index.php',
                default => 'farmer/payments/index.php',
            },
            'equipment' => match ($userRole) {
                'admin' => 'admin/equipment/index.php',
                'owner' => 'owner/equipment/index.php',
                default => 'farmer/equipment/view.php?id=' . $relatedId,
            },
            'forum_post' => 'forum/view.php?id=' . $relatedId,
            'blog'       => 'blogs/view.php?id=' . $relatedId,
            'review'     => $userRole === 'owner' ? 'owner/reviews/index.php' : 'farmer/reviews/index.php',
            default      => null,
        };
    }

    /**
     * Sends a notification to a specific user, preventing duplicate unread alerts for the same event.
     */
    public function notifyUser(
        int $userId,
        string $title,
        string $message,
        string $type,
        ?int $relatedId = null,
        ?string $relatedType = 'crop_case',
        ?string $actionUrl = null
    ): void {
        if ($userId <= 0) {
            return;
        }

        // Prevent duplicate unread notification for the same event within 60 seconds
        $dup = $this->pdo->prepare(
            'SELECT notification_id
             FROM notifications
             WHERE user_id = :uid
               AND notification_type = :type
               AND title = :title
               AND related_id <=> :rid
               AND is_read = 0
               AND created_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
             LIMIT 1'
        );
        $dup->execute([
            ':uid'   => $userId,
            ':type'  => $type,
            ':title' => mb_substr($title, 0, 180),
            ':rid'   => $relatedId,
        ]);
        if ($dup->fetch()) {
            return;
        }

        if ($actionUrl === null && $relatedType !== null && $relatedId !== null) {
            $rStmt = $this->pdo->prepare('SELECT role FROM users WHERE user_id = :uid LIMIT 1');
            $rStmt->execute([':uid' => $userId]);
            $uRole = (string) ($rStmt->fetchColumn() ?: '');
            $actionUrl = self::resolveActionUrl($relatedType, $relatedId, $uRole);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, notification_type, related_id, related_type, action_url, is_read)
             VALUES (:uid, :title, :msg, :type, :rid, :rtype, :url, 0)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':title' => mb_substr($title, 0, 180),
            ':msg'   => $message,
            ':type'  => $type,
            ':rid'   => $relatedId,
            ':rtype' => $relatedType,
            ':url'   => $actionUrl,
        ]);
    }

    /**
     * Sends a notification to all active Administrators.
     */
    public function notifyAdmins(
        string $title,
        string $message,
        string $type,
        ?int $relatedId = null,
        ?string $relatedType = 'crop_case',
        ?string $actionUrl = null
    ): void {
        $admins = $this->pdo->query(
            'SELECT user_id FROM users WHERE role = "admin" AND status = "active"'
        )->fetchAll();

        foreach ($admins as $adm) {
            $url = $actionUrl ?? self::resolveActionUrl($relatedType, $relatedId, 'admin');
            $this->notifyUser((int) $adm['user_id'], $title, $message, $type, $relatedId, $relatedType, $url);
        }
    }

    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int, unread: int}
     */
    public function listForUser(int $userId, int $page = 1, int $perPage = 15, string $filter = 'all'): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset  = ($page - 1) * $perPage;

        $where = 'user_id = :uid';
        if ($filter === 'unread') {
            $where .= ' AND is_read = 0';
        }

        $cnt = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE {$where}");
        $cnt->execute([':uid' => $userId]);
        $total = (int) $cnt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $stmt = $this->pdo->prepare(
            "SELECT * FROM notifications WHERE {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute([':uid' => $userId]);

        return [
            'items'  => $stmt->fetchAll(),
            'total'  => $total,
            'pages'  => $pages,
            'page'   => $page,
            'unread' => $this->getUnreadCount($userId),
        ];
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = COALESCE(read_at, NOW())
             WHERE notification_id = :nid AND user_id = :uid'
        );
        $stmt->execute([':nid' => $notificationId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllAsRead(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = :uid AND is_read = 0'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->rowCount();
    }

    public function deleteNotification(int $notificationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM notifications WHERE notification_id = :nid AND user_id = :uid');
        $stmt->execute([':nid' => $notificationId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
