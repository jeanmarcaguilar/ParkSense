<?php
/**
 * ParkSense Parking Map
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Parking Map';

// Get filter parameters
$zoneFilter = (int)($_GET['zone'] ?? 0);
$statusFilter = sanitize($_GET['status'] ?? '');

// Build query
$query = "SELECT ps.*, pz.name as zone_name, pz.code as zone_code 
          FROM parking_spaces ps 
          LEFT JOIN parking_zones pz ON ps.parking_zone_id = pz.id 
          WHERE 1=1";
$params = [];

if ($zoneFilter > 0) {
    $query .= " AND ps.parking_zone_id = ?";
    $params[] = $zoneFilter;
}

if ($statusFilter) {
    $query .= " AND ps.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY pz.code, ps.space_number";

$spaces = fetchAll($query, $params);
$zones = fetchAll("SELECT * FROM parking_zones ORDER BY code");

// Group spaces by zone
$spacesByZone = [];
foreach ($spaces as $space) {
    $zoneId = $space['parking_zone_id'];
    if (!isset($spacesByZone[$zoneId])) {
        $spacesByZone[$zoneId] = [
            'zone_name' => $space['zone_name'],
            'zone_code' => $space['zone_code'],
            'spaces' => []
        ];
    }
    $spacesByZone[$zoneId]['spaces'][] = $space;
}

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Parking Map</h1>
        <p class="text-gray-500 text-sm mt-1">Visual overview of parking spaces</p>
    </div>
</div>

<!-- Filters -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <select name="zone" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Zones</option>
                <?php foreach ($zones as $zone): ?>
                    <option value="<?php echo $zone['id']; ?>" <?php echo $zoneFilter === $zone['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($zone['name']); ?> (<?php echo htmlspecialchars($zone['code']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="flex-1 min-w-[200px]">
            <select name="status" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Statuses</option>
                <option value="AVAILABLE" <?php echo $statusFilter === 'AVAILABLE' ? 'selected' : ''; ?>>Available</option>
                <option value="OCCUPIED" <?php echo $statusFilter === 'OCCUPIED' ? 'selected' : ''; ?>>Occupied</option>
                <option value="RESERVED" <?php echo $statusFilter === 'RESERVED' ? 'selected' : ''; ?>>Reserved</option>
                <option value="MAINTENANCE" <?php echo $statusFilter === 'MAINTENANCE' ? 'selected' : ''; ?>>Maintenance</option>
            </select>
        </div>
        
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            Filter
        </button>
        
        <?php if ($zoneFilter || $statusFilter): ?>
        <a href="map.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Legend -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <div class="flex flex-wrap gap-6">
        <div class="flex items-center">
            <div class="w-6 h-6 rounded bg-green-500/20 border-2 border-green-500/30 mr-2"></div>
            <span class="text-gray-400 text-sm">Available</span>
        </div>
        <div class="flex items-center">
            <div class="w-6 h-6 rounded bg-red-500/20 border-2 border-red-500/30 mr-2"></div>
            <span class="text-gray-400 text-sm">Occupied</span>
        </div>
        <div class="flex items-center">
            <div class="w-6 h-6 rounded bg-yellow-500/20 border-2 border-yellow-500/30 mr-2"></div>
            <span class="text-gray-400 text-sm">Reserved</span>
        </div>
        <div class="flex items-center">
            <div class="w-6 h-6 rounded bg-gray-500/20 border-2 border-gray-500/30 mr-2"></div>
            <span class="text-gray-400 text-sm">Maintenance</span>
        </div>
    </div>
</div>

<!-- Parking Map -->
<?php if ($spacesByZone): ?>
    <?php foreach ($spacesByZone as $zoneId => $zoneData): ?>
    <div class="bg-card rounded-xl border border-custom p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-white"><?php echo htmlspecialchars($zoneData['zone_name']); ?> (<?php echo htmlspecialchars($zoneData['zone_code']); ?>)</h2>
            <div class="flex gap-4 text-sm">
                <span class="text-green-400"><?php echo count(array_filter($zoneData['spaces'], fn($s) => $s['status'] === 'AVAILABLE')); ?> Available</span>
                <span class="text-red-400"><?php echo count(array_filter($zoneData['spaces'], fn($s) => $s['status'] === 'OCCUPIED')); ?> Occupied</span>
                <span class="text-yellow-400"><?php echo count(array_filter($zoneData['spaces'], fn($s) => $s['status'] === 'RESERVED')); ?> Reserved</span>
            </div>
        </div>
        
        <div class="grid grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-3">
            <?php foreach ($zoneData['spaces'] as $space): ?>
            <div 
                class="aspect-square rounded-lg border-2 flex flex-col items-center justify-center cursor-pointer transition-all hover:scale-105
                <?php 
                echo $space['status'] === 'AVAILABLE' ? 'bg-green-500/20 border-green-500/30 hover:bg-green-500/30' : 
                ($space['status'] === 'OCCUPIED' ? 'bg-red-500/20 border-red-500/30 hover:bg-red-500/30' : 
                ($space['status'] === 'RESERVED' ? 'bg-yellow-500/20 border-yellow-500/30 hover:bg-yellow-500/30' : 'bg-gray-500/20 border-gray-500/30 hover:bg-gray-500/30')); 
                ?>"
                onclick="showSpaceDetails(<?php echo htmlspecialchars(json_encode($space)); ?>)"
            >
                <span class="font-semibold text-sm
                    <?php 
                    echo $space['status'] === 'AVAILABLE' ? 'text-green-400' : 
                    ($space['status'] === 'OCCUPIED' ? 'text-red-400' : 
                    ($space['status'] === 'RESERVED' ? 'text-yellow-400' : 'text-gray-400')); 
                    ?>">
                    <?php echo htmlspecialchars($space['space_number']); ?>
                </span>
                <span class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($space['space_type']); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="bg-card rounded-xl border border-custom p-12 text-center text-gray-500">
        <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
        </svg>
        <p class="text-lg">No parking spaces found</p>
        <p class="text-sm mt-2">Try adjusting your filters</p>
    </div>
<?php endif; ?>

<!-- Space Details Modal -->
<div id="spaceModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeSpaceModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-card rounded-xl border border-custom w-full max-w-md relative">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-semibold text-white" id="modalSpaceNumber">-</h3>
                    <button onclick="closeSpaceModal()" class="text-gray-400 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                
                <div id="modalContent">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showSpaceDetails(space) {
    const modal = document.getElementById('spaceModal');
    const modalSpaceNumber = document.getElementById('modalSpaceNumber');
    const modalContent = document.getElementById('modalContent');
    
    modalSpaceNumber.textContent = space.space_number;
    
    let content = `
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-gray-500 text-sm">Zone</p>
                    <p class="text-white">${space.zone_name}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-sm">Status</p>
                    <p class="text-white">${space.status}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-sm">Type</p>
                    <p class="text-white">${space.space_type}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-sm">Space Number</p>
                    <p class="text-white">${space.space_number}</p>
                </div>
            </div>
    `;
    
    if (space.status === 'OCCUPIED') {
        // Fetch current vehicle info
        fetch(`../api/get_space_info.php?space_id=${space.id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.vehicle) {
                    content += `
                        <div class="border-t border-custom pt-4">
                            <h4 class="text-white font-medium mb-3">Current Vehicle</h4>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-gray-500 text-sm">Plate Number:</span>
                                    <span class="text-white text-sm">${data.vehicle.plate_number}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500 text-sm">Vehicle Type:</span>
                                    <span class="text-white text-sm">${data.vehicle.vehicle_type}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500 text-sm">Entry Time:</span>
                                    <span class="text-white text-sm">${data.vehicle.entry_time}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500 text-sm">Duration:</span>
                                    <span class="text-white text-sm">${data.vehicle.duration}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500 text-sm">Current Fee:</span>
                                    <span class="text-accent text-sm font-medium">${data.vehicle.current_fee}</span>
                                </div>
                            </div>
                            <a href="exit.php?ticket=${encodeURIComponent(data.vehicle.ticket_number)}" class="mt-4 block w-full py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors text-center">
                                Process Exit
                            </a>
                        </div>
                    `;
                } else {
                    content += `
                        <div class="border-t border-custom pt-4">
                            <p class="text-gray-500 text-sm">No vehicle information available</p>
                        </div>
                    `;
                }
                
                content += '</div>';
                modalContent.innerHTML = content;
            })
            .catch(error => {
                console.error('Error:', error);
                content += `
                    <div class="border-t border-custom pt-4">
                        <p class="text-gray-500 text-sm">Error loading vehicle information</p>
                    </div>
                </div>`;
                modalContent.innerHTML = content;
            });
    } else {
        content += `
            <div class="border-t border-custom pt-4">
                <p class="text-gray-500 text-sm">This space is currently ${space.status.toLowerCase()}</p>
            </div>
        </div>`;
        modalContent.innerHTML = content;
    }
    
    modal.classList.remove('hidden');
}

function closeSpaceModal() {
    document.getElementById('spaceModal').classList.add('hidden');
}
</script>

<?php require_once '../includes/footer.php'; ?>
