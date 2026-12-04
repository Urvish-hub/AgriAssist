<?php
/**
 * AgriAssist - Admin Account Approvals (Experts & Equipment Owners)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/AuthModel.php';

$adminUser = requireRole('admin');

$filter = (string) ($_GET['filter'] ?? 'pending');
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

$model = new AuthModel();
$applicants = $model->getApplicantAccounts($filter);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$activeSection = 'approvals';
$pageTitle = 'Account Approvals';
$breadcrumbs = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'User Management', 'href' => url('admin/dashboard.php')],
    ['label' => 'Account Approvals', 'href' => null],
];

require_once dirname(__DIR__) . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
    <div class="alert agri-alert agri-alert-success mb-4"><?= e((string) $flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e((string) $flashError) ?></div>
<?php endif; ?>

<div class="agri-card mb-4">
    <div class="agri-card-header flex-wrap">
        <h2 class="h6 fw-bold mb-0">Expert &amp; Equipment Owner Applications</h2>
        <div class="btn-group btn-group-sm" role="group" aria-label="Filter applications">
            <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-agri' : 'btn-agri-outline' ?>">Pending</a>
            <a href="?filter=approved" class="btn <?= $filter === 'approved' ? 'btn-agri' : 'btn-agri-outline' ?>">Approved</a>
            <a href="?filter=rejected" class="btn <?= $filter === 'rejected' ? 'btn-agri' : 'btn-agri-outline' ?>">Rejected</a>
            <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-agri' : 'btn-agri-outline' ?>">All</a>
        </div>
    </div>

    <div class="agri-table-wrap">
        <table class="table agri-table">
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th>Email Status</th>
                    <th>Approval</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($applicants)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state py-4">
                                <i class="bi bi-person-check"></i>
                                <div class="fw-semibold text-dark">No <?= e($filter === 'all' ? '' : $filter . ' ') ?>applications found.</div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($applicants as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= e((string) $row['full_name']) ?></td>
                            <td>
                                <div><?= e((string) $row['email']) ?></div>
                                <div class="small text-muted"><?= e((string) $row['phone']) ?></div>
                            </td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $row['role']) ?></span></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime((string) $row['created_at']))) ?></td>
                            <td>
                                <?php if ($row['email_verified_at'] !== null): ?>
                                    <span class="agri-badge agri-badge-success">Verified</span>
                                <?php else: ?>
                                    <span class="agri-badge agri-badge-warning">Unverified</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $appStatus = (string) $row['approval_status'];
                                $badgeClass = match ($appStatus) {
                                    'approved' => 'agri-badge-success',
                                    'rejected' => 'agri-badge-danger',
                                    default    => 'agri-badge-warning',
                                };
                                ?>
                                <span class="agri-badge <?= e($badgeClass) ?> text-capitalize"><?= e($appStatus) ?></span>
                                <?php if (!empty($row['rejection_remarks'])): ?>
                                    <div class="small text-muted mt-1"><?= e((string) $row['rejection_remarks']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <?php if ($appStatus !== 'approved'): ?>
                                        <form action="<?= e(url('admin/users/approve_account.php')) ?>" method="POST" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-agri-lime">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($appStatus !== 'rejected'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-agri-accent"
                                                data-bs-toggle="modal"
                                                data-bs-target="#rejectModal<?= (int) $row['user_id'] ?>">
                                            Reject
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($applicants as $row): ?>
    <?php if ($row['approval_status'] !== 'rejected'): ?>
        <div class="modal fade" id="rejectModal<?= (int) $row['user_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content" action="<?= e(url('admin/users/reject_account.php')) ?>" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                    <div class="modal-header">
                        <h3 class="modal-title h5 fw-bold">Reject Applicant: <?= e((string) $row['full_name']) ?></h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label for="remarks<?= (int) $row['user_id'] ?>" class="form-label">Rejection Remarks</label>
                        <textarea class="form-control" id="remarks<?= (int) $row['user_id'] ?>" name="rejection_remarks"
                                  rows="3" placeholder="Explain why this application is rejected..." required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-agri-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-agri-accent">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
