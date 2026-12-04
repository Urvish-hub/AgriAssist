<?php
/**
 * AgriAssist - Admin CSV Report Download Endpoint (Phase 14)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/AnalyticsModel.php';

requireRole('admin');

$type  = (string) ($_GET['type'] ?? 'users');
$range = AnalyticsModel::resolveDateRange(
    (string) ($_GET['preset'] ?? 'all'),
    (string) ($_GET['start'] ?? ''),
    (string) ($_GET['end'] ?? '')
);

$model = new AnalyticsModel();
try {
    $report = $model->getCsvReport($type, $range);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    exit('Invalid report type.');
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $report['filename'] . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
fputcsv($out, $report['headers']);
foreach ($report['rows'] as $row) {
    fputcsv($out, $row);
}
fclose($out);
exit;
