<?php
/**
 * ParkSense Parking Sessions
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Parking Sessions';

// Get filter parameters
$statusFilter = sanitize($_GET['status'] ?? '');

// Build query
$query = "SELECT ps.*, v.plate_number, v.vehicle_type, pks.space_number, pz.name as zone_name
          FROM parking_sessions ps
          LEFT JOIN vehicles v ON ps.vehicle_id = v.id
          LEFT JOIN parking_spaces pks ON ps.parking_space_id = pks.id
          LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
          WHERE 1=1";
$params = [];

if ($statusFilter) {
    $query .= " AND ps.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY ps.created_at DESC LIMIT 50";

$sessions = fetchAll($query, $params);

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Parking Sessions</h1>
        <p class="text-gray-500 text-sm mt-1">View active and completed parking sessions</p>
    </div>
</div>

<!-- Filters -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <select name="status" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Statuses</option>
                <option value="ACTIVE" <?php echo $statusFilter === 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                <option value="COMPLETED" <?php echo $statusFilter === 'COMPLETED' ? 'selected' : ''; ?>>Completed</option>
                <option value="CANCELLED" <?php echo $statusFilter === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            Filter
        </button>
        
        <?php if ($statusFilter): ?>
        <a href="sessions.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Sessions Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Ticket</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Vehicle</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Space</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Zone</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Entry Time</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Exit Time</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Duration</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Fee</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($sessions): ?>
                    <?php foreach ($sessions as $session): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap text-white font-medium"><?php echo htmlspecialchars($session['ticket_number']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="text-white"><?php echo htmlspecialchars($session['plate_number']); ?></p>
                                <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($session['vehicle_type']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($session['space_number']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($session['zone_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($session['entry_time'], 'M d, Y g:i A'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo $session['exit_time'] ? formatDate($session['exit_time'], 'M d, Y g:i A') : '-'; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo $session['duration_minutes'] ? formatDuration($session['duration_minutes']) : '-'; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-white font-medium"><?php echo $session['total_fee'] ? formatCurrency($session['total_fee']) : '-'; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                <?php 
                                echo $session['status'] === 'ACTIVE' ? 'bg-green-500/20 text-green-400' : 
                                ($session['status'] === 'COMPLETED' ? 'bg-blue-500/20 text-blue-400' : 'bg-red-500/20 text-red-400'); 
                                ?>">
                                <?php echo htmlspecialchars($session['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            <p class="text-lg">No parking sessions found</p>
                            <p class="text-sm mt-2">Sessions will appear here after processing vehicle entries</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
