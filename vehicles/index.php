<?php
/**
 * ParkSense Vehicle Management
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Vehicles';

// Handle search
$search = sanitize($_GET['search'] ?? '');
$typeFilter = sanitize($_GET['type'] ?? '');

// Build query
$query = "SELECT v.*, 
          (SELECT COUNT(*) FROM parking_sessions ps WHERE ps.vehicle_id = v.id AND ps.status = 'ACTIVE') as is_parked
          FROM vehicles v WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (v.plate_number LIKE ? OR v.owner_name LIKE ? OR v.brand LIKE ? OR v.model LIKE ?)";
    $searchParam = "%$search%";
    $params = array_fill(0, 4, $searchParam);
}

if ($typeFilter) {
    $query .= " AND v.vehicle_type = ?";
    $params[] = $typeFilter;
}

$query .= " ORDER BY v.created_at DESC";

$vehicles = fetchAll($query, $params);

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Vehicles</h1>
        <p class="text-gray-500 text-sm mt-1">Manage registered vehicles in the system</p>
    </div>
    <a href="create.php" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
        <span class="flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Add Vehicle
        </span>
    </a>
</div>

<!-- Search & Filter -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" 
                value="<?php echo htmlspecialchars($search); ?>"
                placeholder="Search by plate, owner, brand, or model..."
                class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors">
        </div>
        
        <div class="flex-1 min-w-[200px]">
            <select name="type" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Types</option>
                <option value="CAR" <?php echo $typeFilter === 'CAR' ? 'selected' : ''; ?>>Car</option>
                <option value="MOTORCYCLE" <?php echo $typeFilter === 'MOTORCYCLE' ? 'selected' : ''; ?>>Motorcycle</option>
                <option value="SUV" <?php echo $typeFilter === 'SUV' ? 'selected' : ''; ?>>SUV</option>
                <option value="VAN" <?php echo $typeFilter === 'VAN' ? 'selected' : ''; ?>>Van</option>
                <option value="TRUCK" <?php echo $typeFilter === 'TRUCK' ? 'selected' : ''; ?>>Truck</option>
            </select>
        </div>
        
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            Search
        </button>
        
        <?php if ($search || $typeFilter): ?>
        <a href="index.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Vehicles Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Plate Number</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Vehicle</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Owner</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Contact</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Registered</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($vehicles): ?>
                    <?php foreach ($vehicles as $vehicle): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-white font-medium"><?php echo htmlspecialchars($vehicle['plate_number']); ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="text-white"><?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?></p>
                                <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($vehicle['vehicle_type']); ?> • <?php echo htmlspecialchars($vehicle['color']); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-white"><?php echo htmlspecialchars($vehicle['owner_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($vehicle['owner_contact'] ?? '-'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($vehicle['is_parked'] > 0): ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-500/20 text-red-400">PARKED</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-500/20 text-green-400">NOT PARKED</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($vehicle['created_at'], 'M d, Y'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <a href="view.php?id=<?php echo $vehicle['id']; ?>" class="text-accent hover:text-accent-hover mr-3" title="View">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </a>
                            <?php if (hasAdminAccess()): ?>
                            <a href="edit.php?id=<?php echo $vehicle['id']; ?>" class="text-accent hover:text-accent-hover mr-3" title="Edit">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                            </svg>
                            <p class="text-lg">No vehicles found</p>
                            <p class="text-sm mt-2">Register your first vehicle to get started</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
