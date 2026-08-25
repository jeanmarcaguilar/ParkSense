<?php
/**
 * ParkSense Reservations Management
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Reservations';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'confirm') {
        $id = (int)($_POST['id'] ?? 0);
        $result = execute(
            "UPDATE reservations SET status = 'CONFIRMED' WHERE id = ? AND status = 'PENDING'",
            [$id]
        );
        
        if ($result) {
            $reservation = fetchOne("SELECT * FROM reservations WHERE id = ?", [$id]);
            $space = fetchOne("SELECT * FROM parking_spaces WHERE id = ?", [$reservation['parking_space_id']]);
            execute("UPDATE parking_spaces SET status = 'RESERVED' WHERE id = ?", [$reservation['parking_space_id']]);
            logActivity($_SESSION['user_id'], 'RESERVATION_CONFIRMED', "Confirmed reservation ID $id");
            setFlash('success', 'Reservation confirmed successfully.');
        } else {
            setFlash('error', 'Failed to confirm reservation.');
        }
    } elseif ($action === 'cancel') {
        $id = (int)($_POST['id'] ?? 0);
        $reservation = fetchOne("SELECT * FROM reservations WHERE id = ?", [$id]);
        
        if ($reservation) {
            beginTransaction();
            
            $result = execute("UPDATE reservations SET status = 'CANCELLED' WHERE id = ?", [$id]);
            
            if ($result && $reservation['status'] === 'CONFIRMED') {
                // Release the space
                execute("UPDATE parking_spaces SET status = 'AVAILABLE' WHERE id = ?", [$reservation['parking_space_id']]);
            }
            
            if ($result) {
                commit();
                logActivity($_SESSION['user_id'], 'RESERVATION_CANCELLED', "Cancelled reservation ID $id");
                setFlash('success', 'Reservation cancelled successfully.');
            } else {
                rollback();
                setFlash('error', 'Failed to cancel reservation.');
            }
        } else {
            setFlash('error', 'Reservation not found.');
        }
    }
    
    redirect('reservations/index.php');
}

// Get filter parameters
$statusFilter = sanitize($_GET['status'] ?? '');

// Build query
$query = "SELECT r.*, v.plate_number, v.vehicle_type, pks.space_number, pz.name as zone_name, u.name as created_by_name
          FROM reservations r
          LEFT JOIN vehicles v ON r.vehicle_id = v.id
          LEFT JOIN parking_spaces pks ON r.parking_space_id = pks.id
          LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
          LEFT JOIN users u ON r.created_by = u.id
          WHERE 1=1";
$params = [];

if ($statusFilter) {
    $query .= " AND r.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY r.created_at DESC";

$reservations = fetchAll($query, $params);

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Reservations</h1>
        <p class="text-gray-500 text-sm mt-1">Manage parking space reservations</p>
    </div>
    <a href="create.php" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
        <span class="flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            New Reservation
        </span>
    </a>
</div>

<!-- Filters -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <select name="status" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Statuses</option>
                <option value="PENDING" <?php echo $statusFilter === 'PENDING' ? 'selected' : ''; ?>>Pending</option>
                <option value="CONFIRMED" <?php echo $statusFilter === 'CONFIRMED' ? 'selected' : ''; ?>>Confirmed</option>
                <option value="COMPLETED" <?php echo $statusFilter === 'COMPLETED' ? 'selected' : ''; ?>>Completed</option>
                <option value="CANCELLED" <?php echo $statusFilter === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            Filter
        </button>
        
        <?php if ($statusFilter): ?>
        <a href="index.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Reservations Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Vehicle</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Space</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Zone</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Start Time</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">End Time</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($reservations): ?>
                    <?php foreach ($reservations as $reservation): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="text-white font-medium"><?php echo htmlspecialchars($reservation['plate_number']); ?></p>
                                <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($reservation['vehicle_type']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-white"><?php echo htmlspecialchars($reservation['space_number']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($reservation['zone_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($reservation['start_time'], 'M d, Y g:i A'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($reservation['end_time'], 'M d, Y g:i A'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                <?php 
                                echo $reservation['status'] === 'CONFIRMED' ? 'bg-green-500/20 text-green-400' : 
                                ($reservation['status'] === 'PENDING' ? 'bg-yellow-500/20 text-yellow-400' : 
                                ($reservation['status'] === 'COMPLETED' ? 'bg-blue-500/20 text-blue-400' : 'bg-red-500/20 text-red-400')); 
                                ?>">
                                <?php echo htmlspecialchars($reservation['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($reservation['created_at'], 'M d, Y'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <?php if ($reservation['status'] === 'PENDING'): ?>
                            <form method="POST" action="" class="inline">
                                <input type="hidden" name="action" value="confirm">
                                <input type="hidden" name="id" value="<?php echo $reservation['id']; ?>">
                                <button type="submit" class="text-green-400 hover:text-green-500 mr-3" title="Confirm">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <?php if (in_array($reservation['status'], ['PENDING', 'CONFIRMED'])): ?>
                            <form method="POST" action="" class="inline">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="id" value="<?php echo $reservation['id']; ?>">
                                <button type="submit" class="text-red-400 hover:text-red-500" title="Cancel">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <p class="text-lg">No reservations found</p>
                            <p class="text-sm mt-2">Create your first reservation to get started</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
