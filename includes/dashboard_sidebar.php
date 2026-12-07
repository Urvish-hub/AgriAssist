<?php
/**
 * AgriAssist - Shared Dashboard Sidebar Renderer
 *
 * Centralized URI-based active-navigation resolver:
 * Matches $_SERVER['REQUEST_URI'] (path + query params + optional match_paths)
 * so every top-level link, submenu item, nested detail/edit/create page, and
 * parent collapse dropdown highlights and expands accurately on every load.
 *
 * Expects:
 * - array  $sidebarMenu
 * - string $roleBadgeLabel
 * - string $roleDashboardUrl
 * - string $activeSection (optional fallback)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$requestUri   = (string) ($_SERVER['REQUEST_URI'] ?? '');
$currentPath  = rtrim((string) (parse_url($requestUri, PHP_URL_PATH) ?? ''), '/');
$currentQuery = [];
parse_str((string) (parse_url($requestUri, PHP_URL_QUERY) ?? ''), $currentQuery);
$fallbackSlug = (string) ($activeSection ?? '');

$scoreMenuCandidate = static function (array $candidate) use ($currentPath, $currentQuery, $fallbackSlug): int {
    $href      = (string) ($candidate['href'] ?? '');
    $itemPath  = rtrim((string) (parse_url($href, PHP_URL_PATH) ?? ''), '/');
    $itemQuery = [];
    parse_str((string) (parse_url($href, PHP_URL_QUERY) ?? ''), $itemQuery);

    if ($currentPath !== '' && $itemPath !== '' && $currentPath === $itemPath) {
        if (!empty($itemQuery)) {
            foreach ($itemQuery as $k => $v) {
                if (!isset($currentQuery[$k]) || (string) $currentQuery[$k] !== (string) $v) {
                    return 0;
                }
            }
            return 100 + (count($itemQuery) * 10);
        }
        return empty($currentQuery) ? 95 : 80;
    }

    if ($currentPath !== '' && !empty($candidate['match_paths']) && is_array($candidate['match_paths'])) {
        foreach ($candidate['match_paths'] as $mp) {
            $normMp = rtrim((string) (parse_url(url((string) $mp), PHP_URL_PATH) ?? ''), '/');
            if ($normMp !== '' && $currentPath === $normMp) {
                $bonus = ($fallbackSlug !== '' && ($candidate['slug'] ?? '') === $fallbackSlug) ? 5 : 0;
                return 70 + $bonus;
            }
        }
    }

    if ($fallbackSlug !== '' && ($candidate['slug'] ?? '') === $fallbackSlug) {
        return 10;
    }

    return 0;
};

// Pick the single highest-scoring navigation item across the entire sidebar
$bestScore      = 0;
$bestParentIdx  = null;
$bestChildIdx   = null;

foreach ($sidebarMenu as $idx => $item) {
    if (!empty($item['children']) && is_array($item['children'])) {
        foreach ($item['children'] as $cIdx => $child) {
            $sc = $scoreMenuCandidate($child);
            if ($sc > $bestScore) {
                $bestScore     = $sc;
                $bestParentIdx = $idx;
                $bestChildIdx  = $cIdx;
            }
        }
    } else {
        $sc = $scoreMenuCandidate($item);
        if ($sc > $bestScore) {
            $bestScore     = $sc;
            $bestParentIdx = $idx;
            $bestChildIdx  = null;
        }
    }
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
                $childActive = ($bestParentIdx === $index && $bestChildIdx !== null);
                $collapseId  = 'sidebarSubmenu_' . $index;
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
                    <?php foreach ($item['children'] as $cIdx => $child): ?>
                        <?php $isSubActive = ($bestParentIdx === $index && $bestChildIdx === $cIdx); ?>
                        <a class="sidebar-sublink <?= $isSubActive ? 'active' : '' ?>"
                           href="<?= e($child['href']) ?>"
                           <?= $isSubActive ? 'aria-current="page"' : '' ?>>
                            <?= e($child['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <?php $isItemActive = ($bestParentIdx === $index && $bestChildIdx === null); ?>
                <a class="sidebar-link <?= $isItemActive ? 'active' : '' ?>"
                   href="<?= e($item['href']) ?>"
                   <?= $isItemActive ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span class="sidebar-text"><?= e($item['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</aside>
