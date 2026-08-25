<?php
/**
 * ParkSense API - Get Space Info
 */
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$spaceId = (int)($_GET['space_id'] ?? 0);

if ($spaceId === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid space ID']);
    exit;
}

// Get active session for this space
$session = fetchOne(
    "SELECT ps.*, v.plate_number, v.vehicle_type 
     FROM parking_sessions ps
     LEFT JOIN vehicles v ON ps.vehicle_id = v.id
     WHERE ps.parking_space_id = ? AND ps.status = 'ACTIVE'",
    [$spaceId]
);

if (!$session) {
    echo json_encode(['success' => true, 'vehicle' => null]);
    exit;
}

// Calculate current fee
$exitTime = date('Y-m-d H:i:s');
$fee = calculateParkingFee($session['entry_time'], $exitTime, $session['vehicle_type']);

// Calculate duration
$entry = new DateTime($session['entry_time']);
$exit = new DateTime($exitTime);
$interval = $entry->diff($exit);
$durationMinutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;

echo json_encode([
    'success' => true,
    'vehicle' => [
        'plate_number' => $session['plate_number'],
        'vehicle_type' => $session['vehicle_type'],
        'entry_time' => formatDate($session['entry_time'], 'M d, Y g:i A'),
        'duration' => formatDuration($durationMinutes),
        'current_fee' => formatCurrency($fee),
        'ticket_number' => $session['ticket_number']
    ]
]);
