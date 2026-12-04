<?php
/**
 * AgriAssist - Reusable Module Coming Soon Placeholder
 *
 * Expected variables:
 * - string $moduleTitle
 * - string $roleDashboardUrl
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}
?>
<div class="agri-card p-4 p-md-5">
    <div class="empty-state">
        <i class="bi bi-kanban"></i>
        <h2 class="h4 fw-bold text-dark mb-2"><?= e($moduleTitle ?? 'Module') ?> — Coming Soon</h2>
        <p class="text-muted mx-auto mb-4" style="max-width: 520px;">
            This module is scheduled for an upcoming development phase. Full database operations and workflows will be available here once implemented.
        </p>
        <a href="<?= e($roleDashboardUrl ?? url()) ?>" class="btn btn-agri px-4">
            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard Overview
        </a>
    </div>
</div>
