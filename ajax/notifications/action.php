<?php
/**
 * AgriAssist - AJAX Notification Actions (Phase 14)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/NotificationModel.php';

header('Content-Type: application/json; charset=UTF-8');

$authUser = requireLogin(true);
$userId   = (int) $authUser['user_id'];
$model    = new NotificationModel();

$action = (string) ($_REQUEST['action'] ?? 'unread_count');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(true);

    if ($action === 'mark_read') {
        $nid = (int) ($_POST['notification_id'] ?? 0);
        $ok  = $model->markAsRead($nid, $userId);
        echo json_encode(['success' => $ok, 'unread_count' => $model->getUnreadCount($userId)]);
        exit;
    }
    if ($action === 'mark_all_read') {
        $model->markAllAsRead($userId);
        echo json_encode(['success' => true, 'unread_count' => 0]);
        exit;
    }
    if ($action === 'delete') {
        $nid = (int) ($_POST['notification_id'] ?? 0);
        $ok  = $model->deleteNotification($nid, $userId);
        echo json_encode(['success' => $ok, 'unread_count' => $model->getUnreadCount($userId)]);
        exit;
    }
}

echo json_encode([
    'success'      => true,
    'unread_count' => $model->getUnreadCount($userId),
]);
