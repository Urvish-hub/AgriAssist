<?php
/**
 * AgriAssist - Admin User Management POST Action Handler (CSRF Protected)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/AdminUserModel.php';

$adminUser = requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users/index.php');
}

requireValidCsrf(false);

$targetUserId = (int) ($_POST['user_id'] ?? 0);
$action       = (string) ($_POST['action'] ?? '');
$remarks      = (string) ($_POST['remarks'] ?? '');
$ipAddress    = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

$model  = new AdminUserModel();
if ($action === 'trigger_reset') {
    $result = $model->triggerPasswordReset((int) $adminUser['user_id'], $targetUserId, $ipAddress);
} else {
    $result = $model->performUserAction((int) $adminUser['user_id'], $targetUserId, $action, $remarks, $ipAddress);
}

$_SESSION[$result['success'] ? 'flash_success' : 'flash_error'] = $result['message'];
$redirectTo = ($_POST['redirect_to'] ?? '') === 'index' ? 'admin/users/index.php' : ('admin/users/view.php?id=' . $targetUserId);
redirect($redirectTo);
