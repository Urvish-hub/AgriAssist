<?php
/**
 * AgriAssist - Expert: Assigned Crop Case Diagnosis, Communication & Resolution
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/CropCaseModel.php';

$authUser  = requireRole('expert');
$expertId  = (int) $authUser['user_id'];
$caseId    = (int) ($_GET['id'] ?? 0);
$caseModel = new CropCaseModel();

$case = $caseId > 0 ? $caseModel->getCaseDetailsForUser($caseId, $expertId, 'expert') : null;
if (!$case) {
    $_SESSION['flash_error'] = 'Case not found or not assigned to you.';
    redirect('expert/cases.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'submit_diagnosis') {
        $res = $caseModel->submitDiagnosis($caseId, $expertId, 'expert', $_POST);
    } elseif ($action === 'request_info') {
        $res = $caseModel->requestFarmerInfo($caseId, $expertId, (string) ($_POST['question'] ?? ''));
    } elseif ($action === 'send_message') {
        $res = $caseModel->sendMessage($caseId, $expertId, 'expert', (string) ($_POST['message_text'] ?? ''), $_FILES['attachment'] ?? []);
    } elseif ($action === 'resolve_case') {
        $res = $caseModel->resolveCase($caseId, $expertId, 'expert');
    } else {
        $res = ['success' => false, 'message' => 'Invalid action.'];
    }

    $_SESSION[$res['success'] ? 'flash_success' : 'flash_error'] = $res['message'];
    redirect('expert/view_case.php?id=' . $caseId);
}

$similarCases = $caseModel->findSimilarCases($caseId, 4);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$activeSection = 'assigned-cases';
$pageTitle     = 'Case ' . (string) $case['case_number'];
$breadcrumbs   = [
    ['label' => 'Expert', 'href' => url('expert/dashboard.php')],
    ['label' => 'Assigned Cases', 'href' => url('expert/cases.php')],
    ['label' => (string) $case['case_number'], 'href' => null],
];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
    <div class="alert agri-alert agri-alert-success mb-4"><?= e((string) $flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e((string) $flashError) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Farmer Submitted Case Details -->
        <div class="agri-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="agri-badge agri-badge-neutral mb-2"><?= e((string) $case['case_number']) ?></span>
                    <h2 class="h4 fw-bold mb-1"><?= e((string) $case['problem_title']) ?></h2>
                    <div class="small text-muted">
                        Farmer: <strong><?= e((string) $case['farmer_name']) ?></strong> &bull; <?= e((string) $case['village']) ?>, <?= e((string) $case['district']) ?>, <?= e((string) $case['state']) ?>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <span class="agri-badge agri-badge-warning text-capitalize"><?= e((string) $case['priority']) ?></span>
                    <span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $case['status'])) ?></span>
                </div>
            </div>

            <div class="row g-2 small border-top pt-3 mb-3">
                <div class="col-sm-4"><strong>Crop:</strong> <?= e((string) $case['crop_name']) ?></div>
                <div class="col-sm-4"><strong>Category:</strong> <?= e((string) $case['problem_category']) ?></div>
                <div class="col-sm-4"><strong>Stage:</strong> <?= e(ucwords(str_replace('_', ' ', (string) $case['growth_stage']))) ?></div>
                <div class="col-sm-4"><strong>Area:</strong> <?= e((string) $case['affected_area']) ?> <?= e((string) $case['affected_area_unit']) ?></div>
                <div class="col-sm-4"><strong>Soil:</strong> <?= e((string) ($case['soil_type'] ?? '—')) ?></div>
                <div class="col-sm-4"><strong>Started:</strong> <?= e((string) ($case['problem_started_date'] ?? '—')) ?></div>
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

        <!-- Official Diagnosis Form -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h5 fw-bold mb-3">Submit Official Diagnosis &amp; Recommendations</h3>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="submit_diagnosis">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="diagnosis_title" class="form-label small">Diagnosis Title *</label>
                        <input type="text" class="form-control" id="diagnosis_title" name="diagnosis_title" required>
                    </div>
                    <div class="col-md-6">
                        <label for="identified_problem" class="form-label small">Identified Problem *</label>
                        <input type="text" class="form-control" id="identified_problem" name="identified_problem" required>
                    </div>
                    <div class="col-12">
                        <label for="preliminary_observations" class="form-label small">Preliminary Observations <span class="text-muted">(Optional)</span></label>
                        <textarea class="form-control" id="preliminary_observations" name="preliminary_observations" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label for="diagnosis" class="form-label small">Detailed Explanation *</label>
                        <textarea class="form-control" id="diagnosis" name="diagnosis" rows="3" required></textarea>
                    </div>
                    <div class="col-12">
                        <label for="recommended_treatment" class="form-label small">Recommended Treatment *</label>
                        <textarea class="form-control" id="recommended_treatment" name="recommended_treatment" rows="3" required></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="fertilizer_recommendations" class="form-label small">Fertilizer Recommendations <span class="text-muted">(Optional)</span></label>
                        <textarea class="form-control" id="fertilizer_recommendations" name="fertilizer_recommendations" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="pesticide_recommendations" class="form-label small">Pesticide Recommendations <span class="text-muted">(Optional)</span></label>
                        <textarea class="form-control" id="pesticide_recommendations" name="pesticide_recommendations" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="application_instructions" class="form-label small">Application Instructions *</label>
                        <textarea class="form-control" id="application_instructions" name="application_instructions" rows="2" required></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="safety_precautions" class="form-label small">Safety Precautions *</label>
                        <textarea class="form-control" id="safety_precautions" name="safety_precautions" rows="2" required></textarea>
                    </div>
                    <div class="col-12">
                        <label for="additional_remarks" class="form-label small">Additional Notes <span class="text-muted">(Optional)</span></label>
                        <textarea class="form-control" id="additional_remarks" name="additional_remarks" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="mark_resolved" name="mark_resolved" value="1">
                            <label class="form-check-label small fw-semibold" for="mark_resolved">Mark case as Resolved after submitting diagnosis</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-agri px-4">Submit Diagnosis</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Case Communication -->
        <div class="agri-card p-4">
            <h3 class="h5 fw-bold mb-3">Farmer Communication</h3>
            <div class="d-grid gap-2 mb-3 small">
                <?php if (empty($case['messages'])): ?>
                    <div class="text-muted">No messages yet.</div>
                <?php else: ?>
                    <?php foreach ($case['messages'] as $msg): ?>
                        <div class="p-2 border rounded">
                            <strong><?= e((string) $msg['sender_name']) ?> (<?= e(ucfirst((string) $msg['sender_role'])) ?>)</strong>
                            <span class="text-muted ms-2"><?= e(date('d M Y, H:i', strtotime((string) $msg['created_at']))) ?></span>
                            <div><?= nl2br(e((string) $msg['message_text'])) ?></div>
                            <?php if (!empty($msg['attachment_path'])): ?>
                                <a href="<?= e(url((string) $msg['attachment_path'])) ?>" target="_blank" rel="noopener" class="small fw-semibold">View Attachment</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="send_message">
                <textarea class="form-control mb-2" name="message_text" rows="2" placeholder="Reply to farmer..." required></textarea>
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <input type="file" class="form-control form-control-sm" style="max-width: 260px;" name="attachment" accept=".jpg,.jpeg,.png,.webp">
                    <button type="submit" class="btn btn-agri-outline btn-sm px-3">Send Reply</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Quick Actions -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Case Actions</h3>
            <form method="POST" class="mb-3">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="request_info">
                <label for="question" class="form-label small">Request Info / Photos from Farmer</label>
                <textarea class="form-control form-control-sm mb-2" id="question" name="question" rows="2" required></textarea>
                <button type="submit" class="btn btn-agri-accent btn-sm w-100">Request Farmer Information</button>
            </form>

            <?php if ($case['status'] !== 'resolved'): ?>
                <form method="POST" class="border-top pt-3">
                    <?= csrfField() ?>
                    <input type="hidden" name="form_action" value="resolve_case">
                    <button type="submit" class="btn btn-agri-lime btn-sm w-100">Mark Case as Resolved</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Potentially Similar Cases -->
        <div class="agri-card p-4">
            <h3 class="h6 fw-bold mb-2">Potentially Similar Cases</h3>
            <p class="small text-muted mb-3">Advisory reference only.</p>
            <?php if (empty($similarCases)): ?>
                <div class="small text-muted">No similar cases found.</div>
            <?php else: ?>
                <div class="d-grid gap-2 small">
                    <?php foreach ($similarCases as $sim): ?>
                        <div class="p-2 border rounded bg-light">
                            <div class="fw-bold"><?= e((string) $sim['case_number']) ?> (<?= (int) $sim['similarity_score'] ?> pts)</div>
                            <div><?= e((string) $sim['crop_name']) ?> &bull; <?= e((string) $sim['problem_category']) ?></div>
                            <div class="text-muted"><?= e(mb_substr((string) $sim['problem_description'], 0, 80)) ?>...</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
