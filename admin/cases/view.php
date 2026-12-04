<?php
/**
 * AgriAssist - Admin: Crop Case Detail, Expert Assignment & Priority Control
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/CropCaseModel.php';

$adminUser = requireRole('admin');
$adminId   = (int) $adminUser['user_id'];
$caseId    = (int) ($_GET['id'] ?? 0);
$caseModel = new CropCaseModel();

$case = $caseId > 0 ? $caseModel->getCaseDetailsForUser($caseId, $adminId, 'admin') : null;
if (!$case) {
    $_SESSION['flash_error'] = 'Crop case not found.';
    redirect('admin/cases/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'assign_expert') {
        $res = $caseModel->assignExpert($caseId, (int) ($_POST['expert_id'] ?? 0), $adminId, (string) ($_POST['assignment_remarks'] ?? ''));
    } elseif ($action === 'change_priority') {
        $res = $caseModel->changePriority($caseId, (string) ($_POST['priority'] ?? ''), $adminId, (string) ($_POST['reason'] ?? ''));
    } elseif ($action === 'resolve_case') {
        $res = $caseModel->resolveCase($caseId, $adminId, 'admin');
    } else {
        $res = ['success' => false, 'message' => 'Invalid action.'];
    }

    $_SESSION[$res['success'] ? 'flash_success' : 'flash_error'] = $res['message'];
    redirect('admin/cases/view.php?id=' . $caseId);
}

$eligibleExperts = $caseModel->getEligibleExperts();
$similarCases    = $caseModel->findSimilarCases($caseId, 4);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$activeSection = 'all-cases';
$pageTitle     = 'Manage Case: ' . (string) $case['case_number'];
$breadcrumbs   = [
    ['label' => 'Admin', 'href' => url('admin/dashboard.php')],
    ['label' => 'All Cases', 'href' => url('admin/cases/index.php')],
    ['label' => (string) $case['case_number'], 'href' => null],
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
    <div class="col-lg-8">
        <div class="agri-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="agri-badge agri-badge-neutral mb-2"><?= e((string) $case['case_number']) ?></span>
                    <h2 class="h4 fw-bold mb-1"><?= e((string) $case['problem_title']) ?></h2>
                    <div class="small text-muted">
                        Farmer: <strong><?= e((string) $case['farmer_name']) ?></strong> (<?= e((string) $case['farmer_email']) ?>)
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <span class="agri-badge agri-badge-warning text-capitalize"><?= e((string) $case['priority']) ?></span>
                    <span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $case['status'])) ?></span>
                </div>
            </div>

            <div class="row g-3 small border-top pt-3 mb-3">
                <div class="col-sm-4"><strong>Crop:</strong> <?= e((string) $case['crop_name']) ?></div>
                <div class="col-sm-4"><strong>Category:</strong> <?= e((string) $case['problem_category']) ?></div>
                <div class="col-sm-4"><strong>Growth Stage:</strong> <?= e(ucwords(str_replace('_', ' ', (string) $case['growth_stage']))) ?></div>
                <div class="col-sm-4"><strong>Area:</strong> <?= e((string) $case['affected_area']) ?> <?= e((string) $case['affected_area_unit']) ?></div>
                <div class="col-sm-4"><strong>Soil Type:</strong> <?= e((string) ($case['soil_type'] ?? '—')) ?></div>
                <div class="col-sm-4"><strong>Location:</strong> <?= e((string) $case['village']) ?>, <?= e((string) $case['district']) ?>, <?= e((string) $case['state']) ?></div>
            </div>

            <p class="mb-3"><?= nl2br(e((string) $case['problem_description'])) ?></p>

            <?php if (!empty($case['images'])): ?>
                <div class="row g-2 border-top pt-3">
                    <?php foreach ($case['images'] as $img): ?>
                        <div class="col-4 col-md-3">
                            <a href="<?= e(url((string) $img['image_path'])) ?>" target="_blank" rel="noopener">
                                <img src="<?= e(url((string) $img['image_path'])) ?>" alt="Crop photo"
                                     class="img-fluid rounded border" style="height: 100px; width: 100%; object-fit: cover;">
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Diagnosis & Communication Monitoring -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Expert Diagnoses (<?= count($case['diagnoses']) ?>)</h3>
            <?php if (empty($case['diagnoses'])): ?>
                <div class="small text-muted">No diagnosis submitted yet.</div>
            <?php else: ?>
                <?php foreach ($case['diagnoses'] as $d): ?>
                    <div class="p-3 border rounded bg-light mb-2 small">
                        <div class="fw-bold"><?= e((string) ($d['diagnosis_title'] ?? 'Diagnosis')) ?> &mdash; <?= e((string) $d['expert_name']) ?></div>
                        <div><?= nl2br(e((string) $d['diagnosis'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="agri-card p-4">
            <h3 class="h6 fw-bold mb-3">Farmer–Expert Conversation (Read-only Monitor)</h3>
            <?php if (empty($case['messages'])): ?>
                <div class="small text-muted">No messages yet.</div>
            <?php else: ?>
                <div class="d-grid gap-2 small">
                    <?php foreach ($case['messages'] as $msg): ?>
                        <div class="p-2 border rounded">
                            <strong><?= e((string) $msg['sender_name']) ?> (<?= e((string) $msg['sender_role']) ?>)</strong>
                            <span class="text-muted ms-2"><?= e((string) $msg['created_at']) ?></span>
                            <div><?= nl2br(e((string) $msg['message_text'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Assign / Reassign Expert -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Assign / Reassign Approved Expert</h3>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="assign_expert">
                <div class="mb-3">
                    <label for="expert_id" class="form-label small">Select Verified Expert</label>
                    <select class="form-select form-select-sm" id="expert_id" name="expert_id" required>
                        <option value="" disabled selected>Choose expert...</option>
                        <?php foreach ($eligibleExperts as $ex): ?>
                            <option value="<?= (int) $ex['user_id'] ?>">
                                <?= e((string) $ex['full_name']) ?> (<?= e((string) ($ex['specialization'] ?: 'General')) ?> &bull; <?= (int) $ex['active_cases'] ?> active)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="assignment_remarks" class="form-label small">Assignment Remarks</label>
                    <textarea class="form-control form-control-sm" id="assignment_remarks" name="assignment_remarks" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-agri btn-sm w-100">Assign Expert</button>
            </form>
        </div>

        <!-- Change Priority -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Update Case Priority</h3>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="change_priority">
                <div class="mb-2">
                    <select class="form-select form-select-sm" name="priority" required>
                        <?php foreach (['low', 'medium', 'high', 'urgent'] as $p): ?>
                            <option value="<?= e($p) ?>" <?= $case['priority'] === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <input type="text" class="form-control form-control-sm" name="reason" placeholder="Reason for change (optional)">
                </div>
                <button type="submit" class="btn btn-agri-outline btn-sm w-100">Update Priority</button>
            </form>
        </div>

        <!-- Potentially Similar Cases -->
        <div class="agri-card p-4">
            <h3 class="h6 fw-bold mb-2">Potentially Similar Cases</h3>
            <?php if (empty($similarCases)): ?>
                <div class="small text-muted">No similar cases found.</div>
            <?php else: ?>
                <div class="d-grid gap-2 small">
                    <?php foreach ($similarCases as $sim): ?>
                        <div class="p-2 border rounded bg-light">
                            <div class="fw-bold"><?= e((string) $sim['case_number']) ?> (<?= (int) $sim['similarity_score'] ?> pts)</div>
                            <div><?= e((string) $sim['crop_name']) ?> &bull; <?= e((string) $sim['problem_category']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
