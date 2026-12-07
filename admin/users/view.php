<?php
/**
 * AgriAssist - Admin Detailed User View & Account Controls (Phase 5)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/ProfileModel.php';
require_once dirname(__DIR__, 2) . '/models/AdminUserModel.php';

$adminUser    = requireRole('admin');
$targetUserId = (int) ($_GET['id'] ?? 0);

$profileModel = new ProfileModel();
$adminModel   = new AdminUserModel();

$user = $targetUserId > 0 ? $profileModel->getFullProfile($targetUserId) : null;
if (!$user) {
    $_SESSION['flash_error'] = 'User account not found.';
    redirect('admin/users/index.php');
}

$completion = $profileModel->calculateCompletion($user);
$auditLogs  = $adminModel->getUserAuditLogs($targetUserId);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$avatarUrl = !empty($user['profile_image'])
    ? url((string) $user['profile_image'])
    : asset('images/default-avatar.svg');

$isSelf        = (int) $adminUser['user_id'] === $targetUserId;
$isEmailVer    = $user['email_verified_at'] !== null;
$role          = (string) $user['role'];
$status        = (string) $user['status'];
$approval      = (string) $user['approval_status'];

$activeSection = match ($role) {
    'expert' => 'experts',
    'owner'  => 'owners',
    default  => 'farmers',
};
$pageTitle     = 'User Detail: ' . (string) $user['full_name'];
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'User Management', 'href' => url('admin/users/index.php')],
    ['label' => (string) $user['full_name'], 'href' => null],
];

require_once dirname(__DIR__) . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
    <div class="alert agri-alert agri-alert-success mb-4"><?= e((string) $flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e((string) $flashError) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="agri-card p-4 mb-4 text-center">
            <img src="<?= e($avatarUrl) ?>" alt="" class="rounded-circle border mb-3" style="width: 100px; height: 100px; object-fit: cover;">
            <h2 class="h5 fw-bold mb-1"><?= e((string) $user['full_name']) ?></h2>
            <p class="small text-muted mb-2"><?= e((string) $user['email']) ?></p>
            <div class="d-flex justify-content-center gap-2 flex-wrap mb-3">
                <span class="agri-badge agri-badge-neutral text-capitalize"><?= e($role) ?></span>
                <span class="agri-badge <?= $status === 'active' ? 'agri-badge-success' : ($status === 'blocked' ? 'agri-badge-danger' : 'agri-badge-warning') ?> text-capitalize">
                    <?= e(str_replace('_', ' ', $status)) ?>
                </span>
            </div>
            <div class="small text-muted border-top pt-3 text-start d-grid gap-1">
                <div><strong>Phone:</strong> <?= e((string) ($user['phone'] ?? '—')) ?></div>
                <div><strong>Email Verified:</strong> <?= $isEmailVer ? e((string) $user['email_verified_at']) : 'No' ?></div>
                <div><strong>Approval:</strong> <?= e(str_replace('_', ' ', ucfirst($approval))) ?></div>
                <div><strong>Profile Completion:</strong> <?= (int) $completion['percentage'] ?>%</div>
                <div><strong>Registered:</strong> <?= e((string) $user['created_at']) ?></div>
                <div><strong>Last Login:</strong> <?= e((string) ($user['last_login_at'] ?? 'Never')) ?></div>
            </div>
        </div>

        <!-- Admin Actions -->
        <div class="agri-card p-4">
            <h3 class="h6 fw-bold mb-3">Administrative Controls</h3>

            <?php if ($isSelf): ?>
                <div class="agri-alert agri-alert-warning small mb-2">
                    Self-protection active: You cannot block, deactivate, or reject your own administrator account.
                </div>
                <a href="<?= e(url('admin/users/form.php?id=' . $targetUserId)) ?>" class="btn btn-outline-primary w-100">Edit Profile Details</a>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <a href="<?= e(url('admin/users/form.php?id=' . $targetUserId)) ?>" class="btn btn-outline-primary w-100">
                        <i class="bi bi-pencil me-1"></i>Edit User Details
                    </a>
                    <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST" onsubmit="return confirm('Generate a secure 1-hour password reset token for this user?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="user_id" value="<?= $targetUserId ?>">
                        <input type="hidden" name="action" value="trigger_reset">
                        <button type="submit" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-key me-1"></i>Trigger Password Reset
                        </button>
                    </form>
                    <?php if (in_array($role, ['expert', 'owner'], true)): ?>
                        <?php if ($approval !== 'approved'): ?>
                            <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="user_id" value="<?= $targetUserId ?>">
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="btn btn-agri-lime w-100" <?= !$isEmailVer ? 'disabled' : '' ?>>
                                    Approve <?= e(ucfirst($role)) ?>
                                </button>
                            </form>
                            <?php if (!$isEmailVer): ?>
                                <div class="small text-muted">Cannot approve until email is verified.</div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($approval !== 'rejected'): ?>
                            <button type="button" class="btn btn-agri-accent w-100" data-bs-toggle="modal" data-bs-target="#rejectUserModal">
                                Reject Application
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($status === 'blocked'): ?>
                        <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= $targetUserId ?>">
                            <input type="hidden" name="action" value="unblock">
                            <button type="submit" class="btn btn-agri w-100">Unblock Account</button>
                        </form>
                    <?php else: ?>
                        <?php if ($status === 'inactive' && $isEmailVer): ?>
                            <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="user_id" value="<?= $targetUserId ?>">
                                <input type="hidden" name="action" value="activate">
                                <button type="submit" class="btn btn-agri w-100">Activate Account</button>
                            </form>
                        <?php elseif ($status === 'active'): ?>
                            <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="user_id" value="<?= $targetUserId ?>">
                                <input type="hidden" name="action" value="deactivate">
                                <button type="submit" class="btn btn-agri-secondary w-100">Deactivate Account</button>
                            </form>
                        <?php endif; ?>

                        <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= $targetUserId ?>">
                            <input type="hidden" name="action" value="block">
                            <button type="submit" class="btn btn-outline-danger w-100">Block Account</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Role-Specific Profile Details -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h5 fw-bold mb-3">Role Profile Information</h3>
            <?php if ($role === 'farmer'): ?>
                <div class="row g-3 small">
                    <div class="col-sm-6"><strong>Address:</strong> <?= e((string) ($user['address'] ?? '—')) ?></div>
                    <div class="col-sm-6"><strong>Location:</strong> <?= e(trim(($user['village'] ?? '') . ', ' . ($user['district'] ?? '') . ', ' . ($user['state'] ?? ''), ', ')) ?: '—' ?></div>
                    <div class="col-sm-6"><strong>Farm Name:</strong> <?= e((string) ($user['farm_name'] ?? '—')) ?></div>
                    <div class="col-sm-6"><strong>Land Area:</strong> <?= !empty($user['farm_size']) ? e((string) $user['farm_size'] . ' ' . (string) ($user['farm_unit'] ?? 'acre')) : '—' ?></div>
                    <div class="col-sm-6"><strong>Soil Type:</strong> <?= e((string) ($user['soil_type'] ?? '—')) ?></div>
                    <div class="col-sm-6"><strong>Primary Crops:</strong> <?= e((string) ($user['primary_crops'] ?? '—')) ?></div>
                    <div class="col-sm-6"><strong>Experience:</strong> <?= isset($user['farming_experience']) ? e((string) $user['farming_experience'] . ' years') : '—' ?></div>
                    <div class="col-12"><strong>Introduction:</strong> <?= e((string) ($user['short_intro'] ?? '—')) ?></div>
                </div>
            <?php elseif ($role === 'expert'): ?>
                <div class="row g-3 small">
                    <div class="col-sm-6"><strong>Qualification:</strong> <?= e((string) ($user['qualification'] ?? '—')) ?></div>
                    <div class="col-sm-6"><strong>Specialization:</strong> <?= e((string) ($user['specialization'] ?? '—')) ?></div>
                    <div class="col-sm-6"><strong>Experience:</strong> <?= e((string) ($user['experience_years'] ?? '0')) ?> years</div>
                    <div class="col-sm-6"><strong>Institution:</strong> <?= e((string) ($user['institution'] ?? '—')) ?></div>
                    <div class="col-12"><strong>Address:</strong> <?= e((string) ($user['address'] ?? '—')) ?></div>
                    <div class="col-12"><strong>Expertise Description:</strong> <?= e((string) ($user['expertise_description'] ?? '—')) ?></div>
                    <div class="col-12"><strong>Certifications:</strong> <?= e((string) ($user['certifications'] ?? '—')) ?></div>
                </div>
            <?php elseif ($role === 'owner'): ?>
                <div class="row g-3 small">
                    <div class="col-sm-6"><strong>Business / Farm Name:</strong> <?= e((string) ($user['business_name'] ?? '—')) ?></div>
                    <div class="col-sm-6"><strong>Location:</strong> <?= e(trim(($user['village'] ?? '') . ', ' . ($user['district'] ?? '') . ', ' . ($user['state'] ?? ''), ', ')) ?: '—' ?></div>
                    <div class="col-12"><strong>Address:</strong> <?= e((string) ($user['address'] ?? '—')) ?></div>
                    <div class="col-12"><strong>Business Description:</strong> <?= e((string) ($user['business_description'] ?? '—')) ?></div>
                    <div class="col-12"><strong>Equipment Ownership:</strong> <?= e((string) ($user['equipment_ownership_details'] ?? '—')) ?></div>
                </div>
            <?php else: ?>
                <p class="small text-muted mb-0">Administrator account.</p>
            <?php endif; ?>
        </div>

        <!-- Audit Log History -->
        <div class="agri-card">
            <div class="agri-card-header">
                <h3 class="h6 fw-bold mb-0">Admin Action Audit Log</h3>
            </div>
            <div class="agri-table-wrap">
                <table class="table agri-table">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Change</th>
                            <th>By Admin</th>
                            <th>Remarks</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($auditLogs)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">No administrative actions recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($auditLogs as $log): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e((string) $log['action_type']) ?></td>
                                    <td class="small"><?= e((string) $log['old_value']) ?> &rarr; <?= e((string) $log['new_value']) ?></td>
                                    <td class="small"><?= e((string) $log['admin_name']) ?></td>
                                    <td class="small text-muted"><?= e((string) ($log['remarks'] ?? '—')) ?></td>
                                    <td class="small text-muted"><?= e((string) $log['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if (!$isSelf && in_array($role, ['expert', 'owner'], true) && $approval !== 'rejected'): ?>
    <div class="modal fade" id="rejectUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" action="<?= e(url('admin/users/user_action.php')) ?>" method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="user_id" value="<?= $targetUserId ?>">
                <input type="hidden" name="action" value="reject">
                <div class="modal-header">
                    <h3 class="modal-title h5 fw-bold">Reject Applicant</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="rejectRemarks" class="form-label">Rejection Remarks</label>
                    <textarea class="form-control" id="rejectRemarks" name="remarks" rows="3" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-agri-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-agri-accent">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
