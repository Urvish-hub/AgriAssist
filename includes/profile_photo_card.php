<?php
/**
 * AgriAssist - Reusable Profile Photo & Completion Card
 *
 * Expected variables:
 * - array $profile
 * - array $completion
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$avatarUrl = !empty($profile['profile_image'])
    ? url((string) $profile['profile_image'])
    : asset('images/default-avatar.svg');
?>
<div class="agri-card p-4 mb-4">
    <div class="text-center mb-3">
        <img src="<?= e($avatarUrl) ?>" alt="Profile photo of <?= e((string) ($profile['full_name'] ?? 'User')) ?>"
             class="rounded-circle border mb-3" style="width: 108px; height: 108px; object-fit: cover;">
        <h2 class="h5 fw-bold mb-1"><?= e((string) ($profile['full_name'] ?? '')) ?></h2>
        <p class="small text-muted mb-2"><?= e((string) ($profile['email'] ?? '')) ?></p>
        <span class="agri-badge agri-badge-success text-capitalize"><?= e((string) ($profile['role'] ?? '')) ?></span>
    </div>

    <div class="border-top pt-3 mb-3">
        <div class="d-flex justify-content-between align-items-center small fw-semibold mb-1">
            <span>Profile Completion</span>
            <span><?= (int) $completion['percentage'] ?>%</span>
        </div>
        <div class="progress" style="height: 8px;" role="progressbar"
             aria-valuenow="<?= (int) $completion['percentage'] ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar"
                 style="width: <?= (int) $completion['percentage'] ?>%; background-color: var(--brand-primary);"></div>
        </div>
        <div class="small text-muted mt-1">
            <?= (int) $completion['filled'] ?> of <?= (int) $completion['total'] ?> required fields completed
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" class="border-top pt-3">
        <?= csrfField() ?>
        <input type="hidden" name="form_action" value="upload_photo">
        <label for="profilePhotoInput" class="form-label small fw-semibold">Update Profile Photo</label>
        <input type="file" class="form-control form-control-sm mb-2" id="profilePhotoInput"
               name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
        <div class="form-text small mb-2">JPG, JPEG, PNG, or WEBP. Max 2 MB.</div>
        <button type="submit" class="btn btn-agri btn-sm w-100">Upload Photo</button>
    </form>

    <?php if (!empty($profile['profile_image'])): ?>
        <form method="POST" class="mt-2">
            <?= csrfField() ?>
            <input type="hidden" name="form_action" value="remove_photo">
            <button type="submit" class="btn btn-agri-secondary btn-sm w-100">Remove Photo</button>
        </form>
    <?php endif; ?>
</div>
