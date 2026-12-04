<?php
/**
 * AgriAssist - Dashboard Profile Completion Indicator
 *
 * Expected variables:
 * - int $userId
 * - string $profileUrl
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once dirname(__DIR__) . '/models/ProfileModel.php';

try {
    $pModel = new ProfileModel();
    $pRow   = $pModel->getFullProfile((int) $userId);
    $comp   = $pRow ? $pModel->calculateCompletion($pRow) : null;
} catch (Throwable $e) {
    $comp = null;
}

if ($comp !== null):
?>
<div class="agri-card p-3 p-md-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold" style="color: var(--brand-primary);">
                    <i class="bi bi-person-lines-fill me-2"></i>Profile Completion: <?= (int) $comp['percentage'] ?>%
                </span>
                <span class="small text-muted"><?= (int) $comp['filled'] ?>/<?= (int) $comp['total'] ?> required fields</span>
            </div>
            <div class="progress mb-2" style="height: 9px;">
                <div class="progress-bar" style="width: <?= (int) $comp['percentage'] ?>%; background-color: var(--brand-primary);"></div>
            </div>
            <?php if (!empty($comp['missing'])): ?>
                <div class="small text-muted">
                    Remaining: <?= e(implode(', ', array_slice($comp['missing'], 0, 4))) ?><?= count($comp['missing']) > 4 ? '...' : '' ?>
                </div>
            <?php else: ?>
                <div class="small fw-semibold" style="color: var(--brand-secondary);">Your profile is 100% complete.</div>
            <?php endif; ?>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="<?= e($profileUrl) ?>" class="btn btn-agri btn-sm px-3">
                <?= $comp['percentage'] < 100 ? 'Complete Profile' : 'View / Edit Profile' ?>
            </a>
        </div>
    </div>
</div>
<?php endif; ?>
