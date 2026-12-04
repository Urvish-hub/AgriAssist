<?php
/**
 * AgriAssist - Farmer: Crop Case Detail, Diagnosis, Similar Cases & Messaging
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/CropCaseModel.php';

$authUser  = requireRole('farmer');
$farmerId  = (int) $authUser['user_id'];
$caseId    = (int) ($_GET['id'] ?? 0);
$caseModel = new CropCaseModel();

$case = $caseId > 0 ? $caseModel->getCaseDetailsForUser($caseId, $farmerId, 'farmer') : null;
if (!$case) {
    $_SESSION['flash_error'] = 'Crop case not found or access denied.';
    redirect('farmer/my_crop_cases.php');
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'send_message') {
        $res = $caseModel->sendMessage($caseId, $farmerId, 'farmer', (string) ($_POST['message_text'] ?? ''), $_FILES['attachment'] ?? []);
    } elseif ($action === 'upload_more_images') {
        $res = $caseModel->addAdditionalFarmerImages($caseId, $farmerId, $_FILES['extra_images'] ?? []);
    } else {
        $res = ['success' => false, 'message' => 'Invalid action.'];
    }

    $_SESSION[$res['success'] ? 'flash_success' : 'flash_error'] = $res['message'];
    redirect('farmer/view_crop_case.php?id=' . $caseId);
}

$similarCases  = $caseModel->findSimilarCases($caseId, 4);
$activeAssign  = null;
foreach ($case['assignments'] as $a) {
    if ($a['assignment_status'] === 'active' || $a['assignment_status'] === 'completed') {
        $activeAssign = $a;
        break;
    }
}

$activeSection = 'my-cases';
$pageTitle     = 'Case ' . (string) $case['case_number'];
$breadcrumbs   = [
    ['label' => 'Farmer', 'href' => url('farmer/dashboard.php')],
    ['label' => 'My Crop Cases', 'href' => url('farmer/my_crop_cases.php')],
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
        <!-- Case Summary -->
        <div class="agri-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="agri-badge agri-badge-neutral mb-2"><?= e((string) $case['case_number']) ?></span>
                    <h2 class="h4 fw-bold mb-1"><?= e((string) $case['problem_title']) ?></h2>
                    <div class="small text-muted">
                        Submitted <?= e(date('d M Y, H:i', strtotime((string) $case['created_at']))) ?>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <span class="agri-badge agri-badge-warning text-capitalize"><?= e((string) $case['priority']) ?></span>
                    <span class="agri-badge agri-badge-success text-capitalize"><?= e(str_replace('_', ' ', (string) $case['status'])) ?></span>
                </div>
            </div>

            <div class="row g-3 small border-top pt-3 mb-3">
                <div class="col-sm-4"><strong>Crop:</strong> <?= e((string) $case['crop_name']) ?> <?= $case['crop_variety'] ? '(' . e((string) $case['crop_variety']) . ')' : '' ?></div>
                <div class="col-sm-4"><strong>Category:</strong> <?= e((string) $case['problem_category']) ?></div>
                <div class="col-sm-4"><strong>Growth Stage:</strong> <?= e(ucwords(str_replace('_', ' ', (string) $case['growth_stage']))) ?></div>
                <div class="col-sm-4"><strong>Started:</strong> <?= e((string) ($case['problem_started_date'] ?? '—')) ?></div>
                <div class="col-sm-4"><strong>Affected Area:</strong> <?= e((string) $case['affected_area']) ?> <?= e((string) $case['affected_area_unit']) ?></div>
                <div class="col-sm-4"><strong>Soil Type:</strong> <?= e((string) ($case['soil_type'] ?? '—')) ?></div>
                <div class="col-12"><strong>Location:</strong> <?= e((string) $case['village']) ?>, <?= e((string) $case['district']) ?>, <?= e((string) $case['state']) ?></div>
            </div>

            <div class="border-top pt-3">
                <div class="fw-bold small mb-1">Symptoms Description</div>
                <p class="mb-0"><?= nl2br(e((string) $case['problem_description'])) ?></p>
            </div>

            <?php if (!empty($case['images'])): ?>
                <div class="border-top pt-3 mt-3">
                    <div class="fw-bold small mb-2">Uploaded Photographs (<?= count($case['images']) ?>/5)</div>
                    <div class="row g-2">
                        <?php foreach ($case['images'] as $img): ?>
                            <div class="col-4 col-md-3">
                                <a href="<?= e(url((string) $img['image_path'])) ?>" target="_blank" rel="noopener">
                                    <img src="<?= e(url((string) $img['image_path'])) ?>" alt="Crop photo"
                                         class="img-fluid rounded border" style="height: 100px; width: 100%; object-fit: cover;">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (count($case['images']) < 5 && $case['status'] !== 'closed'): ?>
                <form method="POST" enctype="multipart/form-data" class="border-top pt-3 mt-3">
                    <?= csrfField() ?>
                    <input type="hidden" name="form_action" value="upload_more_images">
                    <label for="extra_images" class="form-label small fw-semibold">Upload Additional Photographs</label>
                    <div class="d-flex gap-2">
                        <input type="file" class="form-control form-control-sm" id="extra_images" name="extra_images[]"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple required>
                        <button type="submit" class="btn btn-agri btn-sm">Upload</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Official Expert Diagnosis -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h5 fw-bold mb-3">Expert Diagnosis &amp; Recommendations</h3>
            <?php if (empty($case['diagnoses'])): ?>
                <div class="text-muted small py-2">No official diagnosis submitted yet.</div>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($case['diagnoses'] as $diag): ?>
                        <div class="p-3 border rounded-3 bg-light">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h4 class="h6 fw-bold mb-0"><?= e((string) ($diag['diagnosis_title'] ?? 'Expert Advisory')) ?></h4>
                                <span class="small text-muted"><?= e((string) $diag['expert_name']) ?> &bull; <?= e(date('d M Y, H:i', strtotime((string) $diag['responded_at']))) ?></span>
                            </div>
                            <div class="small d-grid gap-2">
                                <?php if (!empty($diag['identified_problem'])): ?>
                                    <div><strong>Identified Problem:</strong> <?= e((string) $diag['identified_problem']) ?></div>
                                <?php endif; ?>
                                <div><strong>Explanation:</strong> <?= nl2br(e((string) $diag['diagnosis'])) ?></div>
                                <div><strong>Recommended Treatment:</strong> <?= nl2br(e((string) $diag['recommended_treatment'])) ?></div>
                                <?php if (!empty($diag['fertilizer_recommendations'])): ?>
                                    <div><strong>Fertilizer Recommendations:</strong> <?= nl2br(e((string) $diag['fertilizer_recommendations'])) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($diag['pesticide_recommendations'])): ?>
                                    <div><strong>Pesticide Recommendations:</strong> <?= nl2br(e((string) $diag['pesticide_recommendations'])) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($diag['application_instructions'])): ?>
                                    <div><strong>Application Instructions:</strong> <?= nl2br(e((string) $diag['application_instructions'])) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($diag['safety_precautions'])): ?>
                                    <div class="text-danger"><strong>Safety Precautions:</strong> <?= nl2br(e((string) $diag['safety_precautions'])) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Case Communication -->
        <div class="agri-card p-4">
            <h3 class="h5 fw-bold mb-3">Case Communication</h3>
            <div class="d-grid gap-3 mb-4">
                <?php if (empty($case['messages'])): ?>
                    <div class="small text-muted">No messages yet.</div>
                <?php else: ?>
                    <?php foreach ($case['messages'] as $msg): ?>
                        <div class="p-3 border rounded-3 <?= $msg['sender_role'] === 'farmer' ? 'bg-white' : 'bg-light' ?>">
                            <div class="d-flex justify-content-between small mb-1">
                                <strong><?= e((string) $msg['sender_name']) ?> (<?= e(ucfirst((string) $msg['sender_role'])) ?>)</strong>
                                <span class="text-muted"><?= e(date('d M Y, H:i', strtotime((string) $msg['created_at']))) ?></span>
                            </div>
                            <div class="small"><?= nl2br(e((string) $msg['message_text'])) ?></div>
                            <?php if (!empty($msg['attachment_path'])): ?>
                                <div class="mt-2">
                                    <a href="<?= e(url((string) $msg['attachment_path'])) ?>" target="_blank" rel="noopener" class="small fw-semibold">
                                        View Image Attachment
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($case['status'] !== 'closed'): ?>
                <form method="POST" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="form_action" value="send_message">
                    <div class="mb-2">
                        <label for="message_text" class="form-label small fw-semibold">Send Message / Reply</label>
                        <textarea class="form-control" id="message_text" name="message_text" rows="2" required></textarea>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <input type="file" class="form-control form-control-sm" style="max-width: 280px;"
                               name="attachment" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <button type="submit" class="btn btn-agri btn-sm px-4">Send Message</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Assigned Expert -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Assigned Expert</h3>
            <?php if ($activeAssign): ?>
                <div class="fw-bold"><?= e((string) $activeAssign['expert_name']) ?></div>
                <div class="small text-muted"><?= e((string) ($activeAssign['qualification'] ?? '')) ?></div>
                <div class="small text-muted mb-2"><?= e((string) ($activeAssign['specialization'] ?? '')) ?></div>
                <div class="small text-muted">Assigned: <?= e(date('d M Y', strtotime((string) $activeAssign['assigned_at']))) ?></div>
            <?php else: ?>
                <div class="small text-muted">Awaiting administrator assignment.</div>
            <?php endif; ?>
        </div>

        <!-- Potentially Similar Cases -->
        <div class="agri-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-1">Potentially Similar Cases</h3>
            <p class="small text-muted mb-3">Reference cases only. Only an approved expert provides an official diagnosis.</p>
            <?php if (empty($similarCases)): ?>
                <div class="small text-muted">No similar cases found.</div>
            <?php else: ?>
                <div class="d-grid gap-3 small">
                    <?php foreach ($similarCases as $sim): ?>
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between fw-bold">
                                <span><?= e((string) $sim['case_number']) ?></span>
                                <span class="agri-badge agri-badge-neutral"><?= (int) $sim['similarity_score'] ?> pts</span>
                            </div>
                            <div class="fw-semibold"><?= e((string) $sim['crop_name']) ?> &bull; <?= e((string) $sim['problem_category']) ?></div>
                            <div class="text-muted"><?= e(mb_substr((string) $sim['problem_description'], 0, 90)) ?>...</div>
                            <?php if (!empty($sim['latest_diagnosis'])): ?>
                                <div class="mt-1 pt-1 border-top">
                                    <strong>Previous Diagnosis:</strong> <?= e((string) $sim['latest_diagnosis']['identified_problem']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Status History -->
        <div class="agri-card p-4">
            <h3 class="h6 fw-bold mb-3">Status History</h3>
            <div class="d-grid gap-2 small">
                <?php foreach ($case['status_history'] as $h): ?>
                    <div class="pb-2 border-bottom">
                        <div class="fw-semibold text-capitalize"><?= e(str_replace('_', ' ', (string) $h['new_status'])) ?></div>
                        <div class="text-muted"><?= e((string) ($h['remarks'] ?? '')) ?> &bull; <?= e(date('d M, H:i', strtotime((string) $h['changed_at']))) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
