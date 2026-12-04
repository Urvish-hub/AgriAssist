<?php
/**
 * AgriAssist - Admin User Management (All Registered Users)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/AdminUserModel.php';

$adminUser = requireRole('admin');
$model     = new AdminUserModel();

$filters = [
    'q'        => (string) ($_GET['q'] ?? ''),
    'role'     => (string) ($_GET['role'] ?? ''),
    'status'   => (string) ($_GET['status'] ?? ''),
    'verified' => (string) ($_GET['verified'] ?? ''),
    'approval' => (string) ($_GET['approval'] ?? ''),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$data = $model->listUsers($filters, $page, 12);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$activeSection = match ($filters['role']) {
    'farmer' => 'farmers',
    'expert' => 'experts',
    'owner'  => 'owners',
    default  => 'farmers',
};
$pageTitle = 'User Management';
$breadcrumbs = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'User Management', 'href' => null],
];

require_once dirname(__DIR__) . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
    <div class="alert agri-alert agri-alert-success mb-4"><?= e((string) $flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e((string) $flashError) ?></div>
<?php endif; ?>

<!-- Search & Filters -->
<div class="agri-card p-3 p-md-4 mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="filterQ" class="form-label small">Search Name, Email or Phone</label>
            <input type="text" class="form-control form-control-sm" id="filterQ" name="q"
                   value="<?= e($filters['q']) ?>" placeholder="Name, email or phone...">
        </div>
        <div class="col-md-2 col-6">
            <label for="filterRole" class="form-label small">Role</label>
            <select class="form-select form-select-sm" id="filterRole" name="role">
                <option value="">All Roles</option>
                <?php foreach (['farmer', 'expert', 'owner', 'admin'] as $r): ?>
                    <option value="<?= e($r) ?>" <?= $filters['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 col-6">
            <label for="filterStatus" class="form-label small">Status</label>
            <select class="form-select form-select-sm" id="filterStatus" name="status">
                <option value="">All Statuses</option>
                <?php foreach (['active', 'pending_verification', 'pending_approval', 'inactive', 'blocked'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($st))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 col-6">
            <label for="filterVer" class="form-label small">Email Verified</label>
            <select class="form-select form-select-sm" id="filterVer" name="verified">
                <option value="">All</option>
                <option value="verified" <?= $filters['verified'] === 'verified' ? 'selected' : '' ?>>Verified</option>
                <option value="unverified" <?= $filters['verified'] === 'unverified' ? 'selected' : '' ?>>Unverified</option>
            </select>
        </div>
        <div class="col-md-2 col-6">
            <label for="filterApp" class="form-label small">Approval</label>
            <select class="form-select form-select-sm" id="filterApp" name="approval">
                <option value="">All</option>
                <?php foreach (['not_required', 'pending', 'approved', 'rejected'] as $ap): ?>
                    <option value="<?= e($ap) ?>" <?= $filters['approval'] === $ap ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($ap))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-agri btn-sm">Filter</button>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="agri-card">
    <div class="agri-card-header">
        <h2 class="h6 fw-bold mb-0">Registered Users (<?= (int) $data['total'] ?>)</h2>
        <div class="d-flex gap-2">
            <a href="<?= e(url('admin/users/pending_approvals.php')) ?>" class="btn btn-agri-lime btn-sm">Pending Approvals</a>
            <a href="<?= e(url('admin/users/form.php')) ?>" class="btn btn-agri btn-sm">
                <i class="bi bi-person-plus me-1"></i>Add New User
            </a>
        </div>
    </div>

    <div class="agri-table-wrap">
        <table class="table agri-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Email</th>
                    <th>Approval</th>
                    <th>Registered</th>
                    <th>Last Login</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data['rows'])): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state py-4">
                                <i class="bi bi-people"></i>
                                <div class="fw-semibold text-dark">No users matched your filters.</div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($data['rows'] as $row): ?>
                        <?php
                        $avatar = !empty($row['profile_image'])
                            ? url((string) $row['profile_image'])
                            : asset('images/default-avatar.svg');
                        $statusBadge = match ((string) $row['status']) {
                            'active'  => 'agri-badge-success',
                            'blocked' => 'agri-badge-danger',
                            default   => 'agri-badge-warning',
                        };
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e($avatar) ?>" alt="" class="rounded-circle border" style="width: 34px; height: 34px; object-fit: cover;">
                                    <div>
                                        <div class="fw-semibold"><?= e((string) $row['full_name']) ?></div>
                                        <div class="small text-muted"><?= e((string) $row['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="agri-badge agri-badge-neutral text-capitalize"><?= e((string) $row['role']) ?></span></td>
                            <td><span class="agri-badge <?= e($statusBadge) ?> text-capitalize"><?= e(str_replace('_', ' ', (string) $row['status'])) ?></span></td>
                            <td>
                                <?php if ($row['email_verified_at'] !== null): ?>
                                    <span class="agri-badge agri-badge-success">Verified</span>
                                <?php else: ?>
                                    <span class="agri-badge agri-badge-warning">Unverified</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-capitalize"><?= e(str_replace('_', ' ', (string) $row['approval_status'])) ?></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime((string) $row['created_at']))) ?></td>
                            <td class="small text-muted">
                                <?= $row['last_login_at'] ? e(date('d M Y, H:i', strtotime((string) $row['last_login_at']))) : 'Never' ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('admin/users/view.php?id=' . (int) $row['user_id'])) ?>"
                                       class="btn btn-sm btn-agri-outline">View</a>
                                    <a href="<?= e(url('admin/users/form.php?id=' . (int) $row['user_id'])) ?>"
                                       class="btn btn-sm btn-outline-primary">Edit</a>
                                    <?php if ((int) $row['user_id'] !== (int) $adminUser['user_id'] && $row['role'] !== 'admin'): ?>
                                        <?php if ($row['status'] === 'active'): ?>
                                            <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST" onsubmit="return confirm('Deactivate this user account? They will no longer be able to log in.');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                                                <input type="hidden" name="action" value="deactivate">
                                                <input type="hidden" name="redirect_to" value="index">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Deactivate</button>
                                            </form>
                                        <?php elseif ($row['status'] === 'inactive' && $row['email_verified_at'] !== null): ?>
                                            <form action="<?= e(url('admin/users/user_action.php')) ?>" method="POST">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                                                <input type="hidden" name="action" value="activate">
                                                <input type="hidden" name="redirect_to" value="index">
                                                <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($data['total_pages'] > 1): ?>
        <div class="p-3 border-top d-flex justify-content-between align-items-center">
            <span class="small text-muted">Page <?= (int) $data['page'] ?> of <?= (int) $data['total_pages'] ?></span>
            <nav aria-label="Users pagination">
                <ul class="pagination pagination-sm agri-pagination mb-0">
                    <?php for ($p = 1; $p <= $data['total_pages']; $p++): ?>
                        <?php $qs = http_build_query(array_merge($filters, ['page' => $p])); ?>
                        <li class="page-item <?= $p === $data['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e($qs) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
