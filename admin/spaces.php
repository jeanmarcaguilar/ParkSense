<?php
/**
 * ParkSense Parking Spaces Management
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAccess();

$pageTitle = 'Parking Spaces';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $zoneId = (int)($_POST['parking_zone_id'] ?? 0);
        $spaceNumber = strtoupper(sanitize($_POST['space_number'] ?? ''));
        $spaceType = sanitize($_POST['space_type'] ?? 'REGULAR');
        $status = sanitize($_POST['status'] ?? 'AVAILABLE');
        
        if (empty($zoneId) || empty($spaceNumber)) {
            setFlash('error', 'Please fill in all required fields.');
        } else {
            // Check if space number already exists in zone
            $existing = fetchOne(
                "SELECT id FROM parking_spaces WHERE parking_zone_id = ? AND space_number = ?",
                [$zoneId, $spaceNumber]
            );
            if ($existing) {
                setFlash('error', 'Space number already exists in this zone.');
            } else {
                $result = execute(
                    "INSERT INTO parking_spaces (parking_zone_id, space_number, space_type, status) VALUES (?, ?, ?, ?)",
                    [$zoneId, $spaceNumber, $spaceType, $status]
                );
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'SPACE_CREATED', "Created parking space: $spaceNumber");
                    setFlash('success', 'Parking space created successfully.');
                } else {
                    setFlash('error', 'Failed to create parking space.');
                }
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $zoneId = (int)($_POST['parking_zone_id'] ?? 0);
        $spaceNumber = strtoupper(sanitize($_POST['space_number'] ?? ''));
        $spaceType = sanitize($_POST['space_type'] ?? 'REGULAR');
        $status = sanitize($_POST['status'] ?? 'AVAILABLE');
        
        if (empty($zoneId) || empty($spaceNumber) || $id === 0) {
            setFlash('error', 'Please fill in all required fields.');
        } else {
            // Check if space number already exists in zone (excluding current space)
            $existing = fetchOne(
                "SELECT id FROM parking_spaces WHERE parking_zone_id = ? AND space_number = ? AND id != ?",
                [$zoneId, $spaceNumber, $id]
            );
            if ($existing) {
                setFlash('error', 'Space number already exists in this zone.');
            } else {
                $result = execute(
                    "UPDATE parking_spaces SET parking_zone_id = ?, space_number = ?, space_type = ?, status = ? WHERE id = ?",
                    [$zoneId, $spaceNumber, $spaceType, $status, $id]
                );
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'SPACE_UPDATED', "Updated parking space: $spaceNumber");
                    setFlash('success', 'Parking space updated successfully.');
                } else {
                    setFlash('error', 'Failed to update parking space.');
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id === 0) {
            setFlash('error', 'Invalid space ID.');
        } else {
            // Check if space has active session
            $hasSession = fetchOne("SELECT COUNT(*) as count FROM parking_sessions WHERE parking_space_id = ? AND status = 'ACTIVE'", [$id]);
            if ($hasSession && $hasSession['count'] > 0) {
                setFlash('error', 'Cannot delete space with active parking session.');
            } else {
                $space = fetchOne("SELECT * FROM parking_spaces WHERE id = ?", [$id]);
                $result = execute("DELETE FROM parking_spaces WHERE id = ?", [$id]);
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'SPACE_DELETED', "Deleted parking space: {$space['space_number']}");
                    setFlash('success', 'Parking space deleted successfully.');
                } else {
                    setFlash('error', 'Failed to delete parking space.');
                }
            }
        }
    } elseif ($action === 'bulk_status') {
        $ids = $_POST['ids'] ?? [];
        $status = sanitize($_POST['status'] ?? 'AVAILABLE');
        
        if (empty($ids) || empty($status)) {
            setFlash('error', 'Please select spaces and choose a status.');
        } else {
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            $result = execute(
                "UPDATE parking_spaces SET status = ? WHERE id IN ($placeholders)",
                array_merge([$status], $ids)
            );
            
            if ($result) {
                logActivity($_SESSION['user_id'], 'SPACE_BULK_UPDATE', "Updated status for " . count($ids) . " parking spaces to $status");
                setFlash('success', 'Parking spaces updated successfully.');
            } else {
                setFlash('error', 'Failed to update parking spaces.');
            }
        }
    }
    
    redirect('admin/spaces.php');
}

// Get filter parameters
$zoneFilter = (int)($_GET['zone'] ?? 0);
$statusFilter = sanitize($_GET['status'] ?? '');
$typeFilter = sanitize($_GET['type'] ?? '');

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

if ($typeFilter) {
    $query .= " AND ps.space_type = ?";
    $params[] = $typeFilter;
}

$query .= " ORDER BY pz.code, ps.space_number";

$spaces = fetchAll($query, $params);
$zones = fetchAll("SELECT * FROM parking_zones ORDER BY code");

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Parking Spaces</h1>
        <p class="text-gray-500 text-sm mt-1">Manage parking spaces in the system</p>
    </div>
    <button onclick="openModal('createModal')" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
        <span class="flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Add Space
        </span>
    </button>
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
        
        <div class="flex-1 min-w-[200px]">
            <select name="type" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Types</option>
                <option value="REGULAR" <?php echo $typeFilter === 'REGULAR' ? 'selected' : ''; ?>>Regular</option>
                <option value="VIP" <?php echo $typeFilter === 'VIP' ? 'selected' : ''; ?>>VIP</option>
                <option value="MOTORCYCLE" <?php echo $typeFilter === 'MOTORCYCLE' ? 'selected' : ''; ?>>Motorcycle</option>
                <option value="EV" <?php echo $typeFilter === 'EV' ? 'selected' : ''; ?>>EV</option>
                <option value="PWD" <?php echo $typeFilter === 'PWD' ? 'selected' : ''; ?>>PWD</option>
            </select>
        </div>
        
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            Filter
        </button>
        
        <?php if ($zoneFilter || $statusFilter || $typeFilter): ?>
        <a href="spaces.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Spaces Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-4 py-4 text-left">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                    </th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Space</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Zone</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Type</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($spaces): ?>
                    <?php foreach ($spaces as $space): ?>
                    <tr class="bg-hover">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <input type="checkbox" class="space-checkbox" value="<?php echo $space['id']; ?>">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-white font-medium"><?php echo htmlspecialchars($space['space_number']); ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($space['zone_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                <?php 
                                echo $space['space_type'] === 'VIP' ? 'bg-purple-500/20 text-purple-400' : 
                                ($space['space_type'] === 'MOTORCYCLE' ? 'bg-blue-500/20 text-blue-400' : 
                                ($space['space_type'] === 'EV' ? 'bg-green-500/20 text-green-400' : 
                                ($space['space_type'] === 'PWD' ? 'bg-orange-500/20 text-orange-400' : 'bg-gray-500/20 text-gray-400'))); 
                                ?>">
                                <?php echo htmlspecialchars($space['space_type']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                <?php 
                                echo $space['status'] === 'AVAILABLE' ? 'bg-green-500/20 text-green-400' : 
                                ($space['status'] === 'OCCUPIED' ? 'bg-red-500/20 text-red-400' : 
                                ($space['status'] === 'RESERVED' ? 'bg-yellow-500/20 text-yellow-400' : 'bg-gray-500/20 text-gray-400')); 
                                ?>">
                                <?php echo htmlspecialchars($space['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($space['created_at'], 'M d, Y'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <button onclick="openEditModal(<?php echo $space['id']; ?>, <?php echo $space['parking_zone_id']; ?>, '<?php echo htmlspecialchars($space['space_number']); ?>', '<?php echo htmlspecialchars($space['space_type']); ?>', '<?php echo htmlspecialchars($space['status']); ?>')" class="text-accent hover:text-accent-hover mr-3" title="Edit">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </button>
                            <button onclick="confirmDelete(<?php echo $space['id']; ?>, '<?php echo htmlspecialchars($space['space_number']); ?>')" class="text-red-400 hover:text-red-500" title="Delete">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
                            </svg>
                            <p class="text-lg">No parking spaces found</p>
                            <p class="text-sm mt-2">Create your first parking space to get started</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Bulk Actions -->
    <div id="bulkActions" class="hidden border-t border-custom p-4 bg-[#08090D]">
        <form method="POST" action="" class="flex items-center gap-4">
            <input type="hidden" name="action" value="bulk_status">
            <span class="text-gray-400 text-sm">Selected: <span id="selectedCount">0</span> spaces</span>
            <select name="status" class="px-4 py-2 bg-[#11141B] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">Set Status...</option>
                <option value="AVAILABLE">Available</option>
                <option value="OCCUPIED">Occupied</option>
                <option value="RESERVED">Reserved</option>
                <option value="MAINTENANCE">Maintenance</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                Apply
            </button>
        </form>
    </div>
</div>

<!-- Create Modal -->
<div id="createModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeModal('createModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-card rounded-xl border border-custom w-full max-w-md relative">
            <div class="p-6">
                <h3 class="text-xl font-semibold text-white mb-4">Add Parking Space</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-4">
                        <label for="parking_zone_id" class="block text-sm font-medium text-gray-400 mb-2">Zone *</label>
                        <select id="parking_zone_id" name="parking_zone_id" required
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            <option value="">Select Zone</option>
                            <?php foreach ($zones as $zone): ?>
                                <option value="<?php echo $zone['id']; ?>"><?php echo htmlspecialchars($zone['name']); ?> (<?php echo htmlspecialchars($zone['code']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="space_number" class="block text-sm font-medium text-gray-400 mb-2">Space Number *</label>
                        <input type="text" id="space_number" name="space_number" required maxlength="10"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors uppercase"
                            placeholder="e.g., A01">
                    </div>
                    
                    <div class="mb-4">
                        <label for="space_type" class="block text-sm font-medium text-gray-400 mb-2">Space Type</label>
                        <select id="space_type" name="space_type"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            <option value="REGULAR">Regular</option>
                            <option value="VIP">VIP</option>
                            <option value="MOTORCYCLE">Motorcycle</option>
                            <option value="EV">EV</option>
                            <option value="PWD">PWD</option>
                        </select>
                    </div>
                    
                    <div class="mb-6">
                        <label for="status" class="block text-sm font-medium text-gray-400 mb-2">Status</label>
                        <select id="status" name="status"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            <option value="AVAILABLE">Available</option>
                            <option value="OCCUPIED">Occupied</option>
                            <option value="RESERVED">Reserved</option>
                            <option value="MAINTENANCE">Maintenance</option>
                        </select>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal('createModal')" class="flex-1 px-4 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 px-4 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                            Create Space
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeModal('editModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-card rounded-xl border border-custom w-full max-w-md relative">
            <div class="p-6">
                <h3 class="text-xl font-semibold text-white mb-4">Edit Parking Space</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="editId">
                    
                    <div class="mb-4">
                        <label for="editParkingZoneId" class="block text-sm font-medium text-gray-400 mb-2">Zone *</label>
                        <select id="editParkingZoneId" name="parking_zone_id" required
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            <?php foreach ($zones as $zone): ?>
                                <option value="<?php echo $zone['id']; ?>"><?php echo htmlspecialchars($zone['name']); ?> (<?php echo htmlspecialchars($zone['code']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="editSpaceNumber" class="block text-sm font-medium text-gray-400 mb-2">Space Number *</label>
                        <input type="text" id="editSpaceNumber" name="space_number" required maxlength="10"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors uppercase">
                    </div>
                    
                    <div class="mb-4">
                        <label for="editSpaceType" class="block text-sm font-medium text-gray-400 mb-2">Space Type</label>
                        <select id="editSpaceType" name="space_type"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            <option value="REGULAR">Regular</option>
                            <option value="VIP">VIP</option>
                            <option value="MOTORCYCLE">Motorcycle</option>
                            <option value="EV">EV</option>
                            <option value="PWD">PWD</option>
                        </select>
                    </div>
                    
                    <div class="mb-6">
                        <label for="editStatus" class="block text-sm font-medium text-gray-400 mb-2">Status</label>
                        <select id="editStatus" name="status"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            <option value="AVAILABLE">Available</option>
                            <option value="OCCUPIED">Occupied</option>
                            <option value="RESERVED">Reserved</option>
                            <option value="MAINTENANCE">Maintenance</option>
                        </select>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal('editModal')" class="flex-1 px-4 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 px-4 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                            Update Space
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeModal('deleteModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-card rounded-xl border border-custom w-full max-w-sm relative">
            <div class="p-6">
                <div class="text-center mb-6">
                    <div class="w-12 h-12 rounded-full bg-red-500/20 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-white mb-2">Delete Space</h3>
                    <p class="text-gray-400">Are you sure you want to delete <span id="deleteSpaceName" class="text-white font-medium"></span>?</p>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="deleteId">
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal('deleteModal')" class="flex-1 px-4 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 px-4 py-3 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                            Delete
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

function openEditModal(id, zoneId, spaceNumber, spaceType, status) {
    document.getElementById('editId').value = id;
    document.getElementById('editParkingZoneId').value = zoneId;
    document.getElementById('editSpaceNumber').value = spaceNumber;
    document.getElementById('editSpaceType').value = spaceType;
    document.getElementById('editStatus').value = status;
    openModal('editModal');
}

function confirmDelete(id, spaceNumber) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteSpaceName').textContent = spaceNumber;
    openModal('deleteModal');
}

function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.space-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
    updateBulkActions();
}

function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.space-checkbox:checked');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');
    
    if (checkboxes.length > 0) {
        bulkActions.classList.remove('hidden');
        selectedCount.textContent = checkboxes.length;
    } else {
        bulkActions.classList.add('hidden');
    }
}

document.querySelectorAll('.space-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkActions);
});
</script>

<?php require_once '../includes/footer.php'; ?>
