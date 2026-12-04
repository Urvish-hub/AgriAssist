<?php
/**
 * AgriAssist - Common Helper Functions
 *
 * Shared output escaping, URL generation, navigation, and security helpers.
 */

declare(strict_types=1);

// Prevent direct HTTP access to this include file
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

if (!defined('AGRIASSIST_INIT')) {
    require_once dirname(__DIR__) . '/config/constants.php';
}

/**
 * Escapes text for safe HTML output to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Builds an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return BASE_URL !== '' ? BASE_URL . '/' : '/';
    }
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $cleanPath;
}

/**
 * Builds a URL for static files inside the assets/ directory.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Formats the document <title> consistently across pages.
 */
function pageTitle(?string $title = null): string
{
    if ($title === null || trim($title) === '') {
        return APP_NAME . ' | ' . APP_TAGLINE;
    }
    return trim($title) . ' | ' . APP_NAME;
}

/**
 * Checks whether the current request matches a given relative path.
 */
function isCurrentPage(string $targetPath): bool
{
    $currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $targetUrl  = parse_url(url($targetPath), PHP_URL_PATH) ?: '/';

    return rtrim($currentUri, '/') === rtrim($targetUrl, '/');
}

/**
 * Redirects safely to an internal application path.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Validates an uploaded image file against allowed MIME types and size limits.
 *
 * @param array<string, mixed> $file Entry from $_FILES
 * @return array{valid: bool, error: ?string, extension: ?string}
 */
function validateImageUpload(array $file): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'error' => 'File upload failed.', 'extension' => null];
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_SIZE_BYTES) {
        return ['valid' => false, 'error' => 'File exceeds maximum allowed size of 5 MB.', 'extension' => null];
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file((string) ($file['tmp_name'] ?? ''));

    if ($mimeType === false || !isset($allowedMimeTypes[$mimeType])) {
        return ['valid' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.', 'extension' => null];
    }

    return [
        'valid'     => true,
        'error'     => null,
        'extension' => $allowedMimeTypes[$mimeType],
    ];
}

/**
 * Resolves a dashboard section slug against a role sidebar menu array.
 *
 * @param array<int, array<string, mixed>> $sidebarMenu
 * @return array{slug: string, title: string, parent: ?string}
 */
function resolveDashboardSection(array $sidebarMenu, string $requestedSlug): array
{
    $slug = trim($requestedSlug) !== '' ? trim($requestedSlug) : 'dashboard';

    foreach ($sidebarMenu as $item) {
        if (!empty($item['children'])) {
            foreach ($item['children'] as $child) {
                if (($child['slug'] ?? '') === $slug) {
                    return [
                        'slug'   => $slug,
                        'title'  => (string) ($child['label'] ?? 'Module'),
                        'parent' => (string) ($item['label'] ?? ''),
                    ];
                }
            }
        } elseif (($item['slug'] ?? '') === $slug) {
            return [
                'slug'   => $slug,
                'title'  => (string) ($item['label'] ?? 'Dashboard'),
                'parent' => null,
            ];
        }
    }

    return [
        'slug'   => 'dashboard',
        'title'  => 'Dashboard',
        'parent' => null,
    ];
}
