<?php
/**
 * AgriAssist - Reusable HTML Header Component
 *
 * Expected optional variables before include:
 * - string|null $pageTitle
 * - string|null $pageDescription
 * - string|null $bodyClass
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

if (!defined('AGRIASSIST_INIT')) {
    require_once dirname(__DIR__) . '/config/constants.php';
}
require_once __DIR__ . '/functions.php';

$resolvedTitle = pageTitle($pageTitle ?? null);
$resolvedDescription = $pageDescription ?? 'Connect with agricultural experts, find farming solutions, and access agricultural equipment when you need it.';
$resolvedBodyClass = trim((string) ($bodyClass ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($resolvedDescription) ?>">
    <title><?= e($resolvedTitle) ?></title>

    <!-- Google Fonts: Space Grotesk (Headings) & Inter (Body/UI) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- AgriAssist FieldTech Premium Design System -->
    <link rel="stylesheet" href="<?= e(asset('css/design-system.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/design-system.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= e(asset('css/typography.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/typography.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/components.css') ?: '1' ?>">
    <link rel="stylesheet" href="<?= e(asset('css/public.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/public.css') ?: '1' ?>">
    <?php if (!empty($isAuthPage)): ?>
        <link rel="stylesheet" href="<?= e(asset('css/auth.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/auth.css') ?: '1' ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/css/responsive.css') ?: '1' ?>">
</head>
<body class="<?= e($resolvedBodyClass) ?>">
<?php require_once __DIR__ . '/navbar.php'; ?>
