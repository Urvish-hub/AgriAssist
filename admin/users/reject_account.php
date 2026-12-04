<?php
/**
 * AgriAssist - Admin Reject Account Handler (POST + CSRF)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/AdminUserModel.php';

$adminUser = requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users/pending_approvals.php');
}

requireValidCsrf(false);

$targetUserId = (int) ($_POST['user_id'] ?? 0);
$remarks      = (string) ($_POST['rejection_remarks'] ?? '');
$model        = new AdminUserModel();
$result       = $model->performUserAction((int) $adminUser['user_id'], $targetUserId, 'reject', $remarks, (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));

$_SESSION[$result['success'] ? 'flash_success' : 'flash_error'] = $result['message'];
redirect('admin/users/pending_approvals.php');
