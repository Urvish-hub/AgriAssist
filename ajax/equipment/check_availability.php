<?php
/**
 * AgriAssist - AJAX Equipment Availability & Pricing Check (Phase 8)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/constants.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/role_check.php';
require_once dirname(__DIR__, 2) . '/models/EquipmentModel.php';
require_once dirname(__DIR__, 2) . '/models/BookingModel.php';

header('Content-Type: application/json; charset=UTF-8');

requireRole('farmer', true);

$equipmentId = (int) ($_REQUEST['equipment_id'] ?? 0);
$startDate   = trim((string) ($_REQUEST['start_date'] ?? ''));
$endDate     = trim((string) ($_REQUEST['end_date'] ?? ''));

$eqModel = new EquipmentModel();
$eq      = $eqModel->getEquipmentById($equipmentId);

if (!$eq || $eq['approval_status'] !== 'approved' || $eq['availability_status'] !== 'available') {
    echo json_encode(['available' => false, 'message' => 'Equipment is not available for booking.']);
    exit;
}

$pricing = BookingModel::calculatePricing(
    (float) $eq['rental_price_per_day'],
    (float) $eq['security_deposit'],
    $startDate,
    $endDate
);
if (!$pricing['valid']) {
    echo json_encode(['available' => false, 'message' => $pricing['message']]);
    exit;
}

$bkModel = new BookingModel();
$avail   = $bkModel->isDateRangeAvailable($equipmentId, (string) $pricing['start_date'], (string) $pricing['end_date']);

echo json_encode([
    'available'        => $avail['available'],
    'message'          => $avail['message'],
    'total_days'       => $pricing['total_days'],
    'rental_subtotal'  => $pricing['rental_subtotal'],
    'security_deposit' => $pricing['security_deposit'],
    'total_amount'     => $pricing['total_amount'],
]);
