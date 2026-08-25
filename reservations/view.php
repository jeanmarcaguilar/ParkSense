<?php
/**
 * ParkSense Reservation View
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$reservationId = (int)($_GET['id'] ?? 0);

if ($reservationId === 0) {
    setFlash('error', 'Invalid reservation ID.');
    redirect('reservations/index.php');
}

$reservation = fetchOne(
    "SELECT r.*, v.plate_number, v.vehicle_type, v.brand, v.model, v.color, v.owner_name,
     pks.space_number, pks.space_type, pz.name as zone_name, pz.code as zone_code, u.name as created_by_name
     FROM reservations r
     LEFT JOIN vehicles v ON r.vehicle_id = v.id
     LEFT JOIN parking_spaces pks ON r.parking_space_id = pks.id
     LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
     LEFT JOIN users u ON r.created_by = u.id
     WHERE r.id = ?",
    [$reservationId]
);

if (!$reservation) {
    setFlash('error', 'Reservation not found.');
    redirect('reservations/index.php');
}

$pageTitle = 'Reservation Details';

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-6">
    <div class="flex items-center">
        <a href="index.php" class="text-gray-400 hover:text-white mr-4">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Reservation Details</h1>
            <p class="text-gray-500 text-sm mt-1">View reservation information</p>
        </div>
    </div>
</div>

<!-- Reservation Information -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-card rounded-xl border border-custom p-6">
        <div class="flex items-start justify-between mb-6">
            <div>
                <h2 class="text-xl font-semibold text-white">Reservation #<?php echo $reservation['id']; ?></h2>
                <p class="text-gray-500 text-sm mt-1">Created on <?php echo formatDate($reservation['created_at'], 'F d, Y g:i A'); ?></p>
            </div>
            <span class="px-3 py-1 rounded-full text-sm font-semibold 
                <?php 
                echo $reservation['status'] === 'CONFIRMED' ? 'bg-green-500/20 text-green-400' : 
                ($reservation['status'] === 'PENDING' ? 'bg-yellow-500/20 text-yellow-400' : 
                ($reservation['status'] === 'COMPLETED' ? 'bg-blue-500/20 text-blue-400' : 'bg-red-500/20 text-red-400')); 
                ?>">
                <?php echo htmlspecialchars($reservation['status']); ?>
            </span>
        </div>
        
        <div class="grid grid-cols-2 gap-6">
            <div>
                <p class="text-gray-500 text-sm mb-1">Vehicle</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($reservation['plate_number']); ?></p>
                <p class="text-gray-400 text-xs"><?php echo htmlspecialchars($reservation['vehicle_type']); ?> • <?php echo htmlspecialchars($reservation['brand'] . ' ' . $reservation['model']); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Owner</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($reservation['owner_name']); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Parking Space</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($reservation['space_number']); ?> (<?php echo htmlspecialchars($reservation['space_type']); ?>)</p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Zone</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($reservation['zone_name']); ?> (<?php echo htmlspecialchars($reservation['zone_code']); ?>)</p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Start Time</p>
                <p class="text-white font-medium"><?php echo formatDate($reservation['start_time'], 'F d, Y g:i A'); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">End Time</p>
                <p class="text-white font-medium"><?php echo formatDate($reservation['end_time'], 'F d, Y g:i A'); ?></p>
            </div>
        </div>
        
        <div class="mt-6 p-4 bg-[#08090D] rounded-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-xs">Duration</p>
                    <p class="text-white text-sm">
                        <?php 
                        $start = new DateTime($reservation['start_time']);
                        $end = new DateTime($reservation['end_time']);
                        $interval = $start->diff($end);
                        $hours = $interval->h + ($interval->days * 24);
                        $mins = $interval->i;
                        echo $hours > 0 ? "$hours h $mins m" : "$mins m";
                        ?>
                    </p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs">Created By</p>
                    <p class="text-white text-sm"><?php echo htmlspecialchars($reservation['created_by_name'] ?? 'System'); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Actions -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Actions</h3>
        
        <div class="space-y-3">
            <?php if ($reservation['status'] === 'PENDING'): ?>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="confirm">
                <input type="hidden" name="id" value="<?php echo $reservation['id']; ?>">
                <button type="submit" class="w-full py-3 bg-green-500/10 text-green-400 rounded-lg hover:bg-green-500/20 transition-colors">
                    <span class="flex items-center justify-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Confirm Reservation
                    </span>
                </button>
            </form>
            <?php endif; ?>
            
            <?php if (in_array($reservation['status'], ['PENDING', 'CONFIRMED'])): ?>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="id" value="<?php echo $reservation['id']; ?>">
                <button type="submit" class="w-full py-3 bg-red-500/10 text-red-400 rounded-lg hover:bg-red-500/20 transition-colors">
                    <span class="flex items-center justify-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Cancel Reservation
                    </span>
                </button>
            </form>
            <?php endif; ?>
            
            <a href="../parking/entry.php?vehicle=<?php echo $reservation['vehicle_id']; ?>" class="block w-full py-3 bg-accent/10 text-accent rounded-lg hover:bg-accent/20 transition-colors text-center">
                <span class="flex items-center justify-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                    </svg>
                    Process Entry
                </span>
            </a>
        </div>
        
        <div class="mt-6 p-4 bg-[#08090D] rounded-lg">
            <h4 class="text-white font-medium mb-2">Status Information</h4>
            <p class="text-gray-500 text-xs">
                <?php 
                if ($reservation['status'] === 'PENDING') {
                    echo 'This reservation is awaiting confirmation. Once confirmed, the parking space will be reserved.';
                } elseif ($reservation['status'] === 'CONFIRMED') {
                    echo 'This reservation is confirmed. The parking space is reserved for the specified time period.';
                } elseif ($reservation['status'] === 'COMPLETED') {
                    echo 'This reservation has been completed.';
                } else {
                    echo 'This reservation has been cancelled.';
                }
                ?>
            </p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
