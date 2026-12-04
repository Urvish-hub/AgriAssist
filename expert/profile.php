<?php
/**
 * AgriAssist - Agricultural Expert Profile Management (Phase 5)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/constants.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/role_check.php';
require_once dirname(__DIR__) . '/models/ProfileModel.php';

$authUser = requireRole('expert');
$userId   = (int) $authUser['user_id'];
$model    = new ProfileModel();

$flashSuccess = null;
$flashError   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf(false);
    $action = (string) ($_POST['form_action'] ?? 'save_profile');

    if ($action === 'upload_photo') {
        $res = $model->uploadProfilePhoto($userId, $_FILES['profile_photo'] ?? []);
    } elseif ($action === 'remove_photo') {
        $res = $model->removeProfilePhoto($userId);
    } else {
        $res = $model->updateExpertProfile($userId, $_POST);
    }

    if ($res['success']) {
        $flashSuccess = $res['message'];
    } else {
        $flashError = $res['message'];
    }
}

$profile    = $model->getFullProfile($userId) ?? [];
$completion = $model->calculateCompletion($profile);

$activeSection = 'profile';
$pageTitle     = 'My Profile';
$breadcrumbs   = [
    ['label' => 'Expert', 'href' => url('expert/dashboard.php')],
    ['label' => 'My Profile', 'href' => null],
];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flashSuccess): ?>
    <div class="alert agri-alert agri-alert-success mb-4"><?= e($flashSuccess) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="alert agri-alert agri-alert-danger mb-4"><?= e($flashError) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <?php require dirname(__DIR__) . '/includes/profile_photo_card.php'; ?>

        <div class="agri-card p-3">
            <div class="small fw-bold text-muted mb-1">Admin Approval Status</div>
            <span class="agri-badge agri-badge-success text-capitalize"><?= e((string) ($profile['approval_status'] ?? 'pending')) ?></span>
            <div class="small text-muted mt-2">Approval status is managed by platform administrators.</div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="agri-card p-4">
            <h2 class="h5 fw-bold mb-1">Agricultural Expert Profile</h2>
            <p class="small text-muted mb-4">Manage your credentials, specialization, and institutional details.</p>

            <form method="POST" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="save_profile">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="full_name" class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                               value="<?= e((string) ($profile['full_name'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address (Read-only)</label>
                        <input type="email" class="form-control" id="email"
                               value="<?= e((string) ($profile['email'] ?? '')) ?>" readonly disabled>
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" id="phone" name="phone"
                               value="<?= e((string) ($profile['phone'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="experience_years" class="form-label">Years of Experience *</label>
                        <input type="number" min="0" max="80" class="form-control" id="experience_years" name="experience_years"
                               value="<?= e((string) ($profile['experience_years'] ?? '0')) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Address *</label>
                        <input type="text" class="form-control" id="address" name="address"
                               value="<?= e((string) ($profile['address'] ?? '')) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="qualification" class="form-label">Qualification *</label>
                        <input type="text" class="form-control" id="qualification" name="qualification"
                               placeholder="e.g., M.Sc. Agronomy, Ph.D. Plant Pathology"
                               value="<?= e((string) ($profile['qualification'] ?? '')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="specialization" class="form-label">Specialization *</label>
                        <input type="text" class="form-control" id="specialization" name="specialization"
                               placeholder="e.g., Pest Management, Soil Fertility"
                               value="<?= e((string) ($profile['specialization'] ?? '')) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="institution" class="form-label">Institution / Organization *</label>
                        <input type="text" class="form-control" id="institution" name="institution"
                               value="<?= e((string) ($profile['institution'] ?? '')) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="expertise_description" class="form-label">Expertise Description *</label>
                        <textarea class="form-control" id="expertise_description" name="expertise_description" rows="3" required><?= e((string) ($profile['expertise_description'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label for="certifications" class="form-label">Relevant Certifications <span class="text-muted">(Optional)</span></label>
                        <textarea class="form-control" id="certifications" name="certifications" rows="2"><?= e((string) ($profile['certifications'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-agri px-4">Save Expert Profile</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
