<?php
/**
 * ParkSense Vehicle View
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$vehicleId = (int)($_GET['id'] ?? 0);

if ($vehicleId === 0) {
    setFlash('error', 'Invalid vehicle ID.');
    redirect('vehicles/index.php');
}

$vehicle = fetchOne("SELECT * FROM vehicles WHERE id = ?", [$vehicleId]);

if (!$vehicle) {
    setFlash('error', 'Vehicle not found.');
    redirect('vehicles/index.php');
}

// Get active parking session
$activeSession = fetchOne(
    "SELECT ps.*, pks.space_number, pz.name as zone_name, pz.code as zone_code
     FROM parking_sessions ps
     LEFT JOIN parking_spaces pks ON ps.parking_space_id = pks.id
     LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
     WHERE ps.vehicle_id = ? AND ps.status = 'ACTIVE'",
    [$vehicleId]
);

// Get parking history
$parkingHistory = fetchAll(
    "SELECT ps.*, pks.space_number, pz.name as zone_name
     FROM parking_sessions ps
     LEFT JOIN parking_spaces pks ON ps.parking_space_id = pks.id
     LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
     WHERE ps.vehicle_id = ? AND ps.status != 'ACTIVE'
     ORDER BY ps.created_at DESC LIMIT 10",
    [$vehicleId]
);

$pageTitle = 'Vehicle Details';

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
            <h1 class="text-2xl font-bold text-white">Vehicle Details</h1>
            <p class="text-gray-500 text-sm mt-1">View vehicle information and history</p>
        </div>
    </div>
</div>

<!-- Vehicle Information -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-card rounded-xl border border-custom p-6">
        <div class="flex items-start justify-between mb-6">
            <div>
                <h2 class="text-xl font-semibold text-white"><?php echo htmlspecialchars($vehicle['plate_number']); ?></h2>
                <p class="text-gray-500 text-sm mt-1">Registered on <?php echo formatDate($vehicle['created_at'], 'F d, Y'); ?></p>
            </div>
            <?php if (hasAdminAccess()): ?>
            <a href="edit.php?id=<?php echo $vehicle['id']; ?>" class="px-4 py-2 bg-accent/10 text-accent rounded-lg hover:bg-accent/20 transition-colors">
                <span class="flex items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Edit
                </span>
            </a>
            <?php endif; ?>
        </div>
        
        <div class="grid grid-cols-2 gap-6">
            <div>
                <p class="text-gray-500 text-sm mb-1">Vehicle Type</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($vehicle['vehicle_type']); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Color</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($vehicle['color'] ?? '-'); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Brand</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($vehicle['brand'] ?? '-'); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Model</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($vehicle['model'] ?? '-'); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Owner Name</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
            </div>
            <div>
                <p class="text-gray-500 text-sm mb-1">Owner Contact</p>
                <p class="text-white font-medium"><?php echo htmlspecialchars($vehicle['owner_contact'] ?? '-'); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Current Status -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Current Status</h3>
        <?php if ($activeSession): ?>
            <div class="text-center mb-4">
                <div class="w-16 h-16 rounded-full bg-red-500/20 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-8 h-8 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-red-500/20 text-red-400">PARKED</span>
            </div>
            
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-500 text-sm">Ticket:</span>
                    <span class="text-white text-sm"><?php echo htmlspecialchars($activeSession['ticket_number']); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 text-sm">Space:</span>
                    <span class="text-white text-sm"><?php echo htmlspecialchars($activeSession['space_number']); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 text-sm">Zone:</span>
                    <span class="text-white text-sm"><?php echo htmlspecialchars($activeSession['zone_name']); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 text-sm">Entry Time:</span>
                    <span class="text-white text-sm"><?php echo formatDate($activeSession['entry_time'], 'M d, Y g:i A'); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 text-sm">Duration:</span>
                    <span class="text-white text-sm">
                        <?php 
                        $entry = new DateTime($activeSession['entry_time']);
                        $now = new DateTime();
                        $interval = $entry->diff($now);
                        $hours = $interval->h + ($interval->days * 24);
                        $mins = $interval->i;
                        echo $hours > 0 ? "$hours h $mins m" : "$mins m";
                        ?>
                    </span>
                </div>
            </div>
            
            <a href="../parking/exit.php?ticket=<?php echo htmlspecialchars($activeSession['ticket_number']); ?>" class="mt-4 block w-full py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors text-center">
                Process Exit
            </a>
        <?php else: ?>
            <div class="text-center mb-4">
                <div class="w-16 h-16 rounded-full bg-green-500/20 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-8 h-8 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <span class="px-3 py-1 rounded-full text-sm font-semibold bg-green-500/20 text-green-400">NOT PARKED</span>
            </div>
            
            <p class="text-gray-500 text-sm text-center mb-4">Vehicle is not currently parked</p>
            
            <a href="../parking/entry.php?vehicle=<?php echo $vehicle['id']; ?>" class="block w-full py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors text-center">
                Process Entry
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Parking History -->
<div class="bg-card rounded-xl border border-custom p-6">
    <h3 class="text-lg font-semibold text-white mb-4">Parking History</h3>
    
    <?php if ($parkingHistory): ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#08090D]">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Ticket</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Space</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Zone</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Entry</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Exit</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Duration</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Fee</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-custom">
                    <?php foreach ($parkingHistory as $session): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap text-white"><?php echo htmlspecialchars($session['ticket_number']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($session['space_number'] ?? '-'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($session['zone_name'] ?? '-'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($session['entry_time'], 'M d, Y g:i A'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($session['exit_time'], 'M d, Y g:i A'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo formatDuration($session['duration_minutes'] ?? 0); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-white font-medium"><?php echo formatCurrency($session['total_fee'] ?? 0); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="text-center py-8 text-gray-500">
            <p>No parking history available</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
