<?php
/**
 * ParkSense API - Get Available Spaces
 */
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$zoneId = (int)($_GET['zone_id'] ?? 0);

if ($zoneId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid zone ID']);
    exit;
}

$spaces = fetchAll(
    "SELECT id, space_number, space_type FROM parking_spaces WHERE parking_zone_id = ? AND status = 'AVAILABLE' ORDER BY space_number",
    [$zoneId]
);

echo json_encode(['success' => true, 'spaces' => $spaces]);
