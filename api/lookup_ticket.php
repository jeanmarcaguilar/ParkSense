<?php
/**
 * ParkSense API - Lookup Ticket
 */
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$ticketNumber = sanitize($_GET['ticket'] ?? '');

if (empty($ticketNumber)) {
    echo json_encode(['success' => false, 'message' => 'Ticket number is required']);
    exit;
}

$session = fetchOne(
    "SELECT ps.*, v.plate_number, v.vehicle_type, pks.space_number, pz.name as zone_name
     FROM parking_sessions ps
     LEFT JOIN vehicles v ON ps.vehicle_id = v.id
     LEFT JOIN parking_spaces pks ON ps.parking_space_id = pks.id
     LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
     WHERE ps.ticket_number = ? AND ps.status = 'ACTIVE'",
    [$ticketNumber]
);

if (!$session) {
    echo json_encode(['success' => false, 'message' => 'Active session not found for this ticket']);
    exit;
}

// Calculate fee
$exitTime = date('Y-m-d H:i:s');
$fee = calculateParkingFee($session['entry_time'], $exitTime, $session['vehicle_type']);

// Get parking rate
$rate = fetchOne("SELECT * FROM parking_rates WHERE vehicle_type = ?", [$session['vehicle_type']]);

// Calculate duration
$entry = new DateTime($session['entry_time']);
$exit = new DateTime($exitTime);
$interval = $entry->diff($exit);
$durationMinutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;

// Calculate additional hours
$additionalHours = 0;
if ($durationMinutes > $rate['grace_period_minutes']) {
    $additionalHours = ceil(($durationMinutes - $rate['grace_period_minutes']) / 60);
}

echo json_encode([
    'success' => true,
    'session' => [
        'ticket_number' => $session['ticket_number'],
        'plate_number' => $session['plate_number'],
        'vehicle_type' => $session['vehicle_type'],
        'space_number' => $session['space_number'],
        'zone_name' => $session['zone_name'],
        'entry_time' => formatDate($session['entry_time'], 'F d, Y g:i A')
    ],
    'fee' => [
        'duration' => formatDuration($durationMinutes),
        'base_rate' => $rate['base_rate'],
        'hourly_rate' => $rate['additional_hour_rate'],
        'additional_hours' => $additionalHours,
        'total' => $fee
    ]
]);
