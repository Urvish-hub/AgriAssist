<?php
/**
 * AgriAssist - Shared Dashboard Sidebar Renderer
 *
 * Expects:
 * - array $sidebarMenu
 * - string $roleBadgeLabel
 * - string $roleDashboardUrl
 * - string $activeSection
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}
?>
<aside class="dashboard-sidebar" id="dashboardSidebar" aria-label="Role Navigation">
    <div class="sidebar-brand">
        <a class="d-flex align-items-center gap-2 text-decoration-none" href="<?= e(url()) ?>">
            <span class="brand-logo-icon" aria-hidden="true">
                <i class="bi bi-flower1"></i>
            </span>
            <span class="brand-text sidebar-text">Agri<span class="brand-accent">Assist</span></span>
        </a>
        <span class="sidebar-role-tag"><?= e($roleBadgeLabel ?? 'Portal') ?></span>
        <button type="button" class="btn btn-sm btn-light d-lg-none" id="sidebarCloseBtn" aria-label="Close sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-scroll">
        <?php foreach ($sidebarMenu as $index => $item): ?>
            <?php if (!empty($item['section_label'])): ?>
                <div class="sidebar-section-label"><?= e($item['section_label']) ?></div>
            <?php endif; ?>

            <?php if (!empty($item['children'])): ?>
                <?php
                $childActive = false;
                foreach ($item['children'] as $child) {
                    if (($child['slug'] ?? '') === ($activeSection ?? '')) {
                        $childActive = true;
                        break;
                    }
                }
                $collapseId = 'sidebarSubmenu_' . $index;
                ?>
                <a class="sidebar-link <?= $childActive ? 'active' : '' ?>"
                   data-bs-toggle="collapse"
                   href="#<?= e($collapseId) ?>"
                   role="button"
                   aria-expanded="<?= $childActive ? 'true' : 'false' ?>"
                   aria-controls="<?= e($collapseId) ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span class="sidebar-text"><?= e($item['label']) ?></span>
                    <i class="bi bi-chevron-down sidebar-chevron"></i>
                </a>
                <div class="collapse <?= $childActive ? 'show' : '' ?> sidebar-submenu" id="<?= e($collapseId) ?>">
                    <?php foreach ($item['children'] as $child): ?>
                        <?php $isSubActive = ($child['slug'] ?? '') === ($activeSection ?? ''); ?>
                        <a class="sidebar-sublink <?= $isSubActive ? 'active' : '' ?>"
                           href="<?= e($child['href']) ?>">
                            <?= e($child['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <?php $isItemActive = ($item['slug'] ?? '') === ($activeSection ?? ''); ?>
                <a class="sidebar-link <?= $isItemActive ? 'active' : '' ?>"
                   href="<?= e($item['href']) ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span class="sidebar-text"><?= e($item['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</aside>
