<?php
/**
 * ParkSense Parking Zones Management
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAccess();

$pageTitle = 'Parking Zones';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = sanitize($_POST['name'] ?? '');
        $code = strtoupper(sanitize($_POST['code'] ?? ''));
        $description = sanitize($_POST['description'] ?? '');
        
        if (empty($name) || empty($code)) {
            setFlash('error', 'Please fill in all required fields.');
        } else {
            // Check if code already exists
            $existing = fetchOne("SELECT id FROM parking_zones WHERE code = ?", [$code]);
            if ($existing) {
                setFlash('error', 'Zone code already exists.');
            } else {
                $result = execute(
                    "INSERT INTO parking_zones (name, code, description) VALUES (?, ?, ?)",
                    [$name, $code, $description]
                );
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'ZONE_CREATED', "Created parking zone: $name ($code)");
                    setFlash('success', 'Parking zone created successfully.');
                } else {
                    setFlash('error', 'Failed to create parking zone.');
                }
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $code = strtoupper(sanitize($_POST['code'] ?? ''));
        $description = sanitize($_POST['description'] ?? '');
        
        if (empty($name) || empty($code) || $id === 0) {
            setFlash('error', 'Please fill in all required fields.');
        } else {
            // Check if code already exists (excluding current zone)
            $existing = fetchOne("SELECT id FROM parking_zones WHERE code = ? AND id != ?", [$code, $id]);
            if ($existing) {
                setFlash('error', 'Zone code already exists.');
            } else {
                $result = execute(
                    "UPDATE parking_zones SET name = ?, code = ?, description = ? WHERE id = ?",
                    [$name, $code, $description, $id]
                );
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'ZONE_UPDATED', "Updated parking zone: $name ($code)");
                    setFlash('success', 'Parking zone updated successfully.');
                } else {
                    setFlash('error', 'Failed to update parking zone.');
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id === 0) {
            setFlash('error', 'Invalid zone ID.');
        } else {
            // Check if zone has parking spaces
            $hasSpaces = fetchOne("SELECT COUNT(*) as count FROM parking_spaces WHERE parking_zone_id = ?", [$id]);
            if ($hasSpaces && $hasSpaces['count'] > 0) {
                setFlash('error', 'Cannot delete zone with existing parking spaces.');
            } else {
                $zone = fetchOne("SELECT * FROM parking_zones WHERE id = ?", [$id]);
                $result = execute("DELETE FROM parking_zones WHERE id = ?", [$id]);
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'ZONE_DELETED', "Deleted parking zone: {$zone['name']} ({$zone['code']})");
                    setFlash('success', 'Parking zone deleted successfully.');
                } else {
                    setFlash('error', 'Failed to delete parking zone.');
                }
            }
        }
    }
    
    redirect('admin/zones.php');
}

// Get all zones
$zones = fetchAll("SELECT * FROM parking_zones ORDER BY code");

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Parking Zones</h1>
        <p class="text-gray-500 text-sm mt-1">Manage parking zones in the system</p>
    </div>
    <button onclick="openModal('createModal')" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
        <span class="flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Add Zone
        </span>
    </button>
</div>

<!-- Zones Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Description</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Spaces</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($zones): ?>
                    <?php foreach ($zones as $zone): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold text-accent bg-accent/10 rounded"><?php echo htmlspecialchars($zone['code']); ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-white"><?php echo htmlspecialchars($zone['name']); ?></td>
                        <td class="px-6 py-4 text-gray-400 max-w-xs truncate"><?php echo htmlspecialchars($zone['description'] ?? '-'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-white">
                            <?php 
                            $spaceCount = fetchOne("SELECT COUNT(*) as count FROM parking_spaces WHERE parking_zone_id = ?", [$zone['id']]);
                            echo $spaceCount ? $spaceCount['count'] : 0;
                            ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($zone['created_at'], 'M d, Y'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <button onclick="openEditModal(<?php echo $zone['id']; ?>, '<?php echo htmlspecialchars($zone['name']); ?>', '<?php echo htmlspecialchars($zone['code']); ?>', '<?php echo htmlspecialchars($zone['description'] ?? ''); ?>')" class="text-accent hover:text-accent-hover mr-3" title="Edit">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </button>
                            <button onclick="confirmDelete(<?php echo $zone['id']; ?>, '<?php echo htmlspecialchars($zone['name']); ?>')" class="text-red-400 hover:text-red-500" title="Delete">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <p class="text-lg">No parking zones found</p>
                            <p class="text-sm mt-2">Create your first parking zone to get started</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Modal -->
<div id="createModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeModal('createModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-card rounded-xl border border-custom w-full max-w-md relative">
            <div class="p-6">
                <h3 class="text-xl font-semibold text-white mb-4">Add Parking Zone</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-4">
                        <label for="name" class="block text-sm font-medium text-gray-400 mb-2">Zone Name *</label>
                        <input type="text" id="name" name="name" required
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                            placeholder="e.g., Zone A">
                    </div>
                    
                    <div class="mb-4">
                        <label for="code" class="block text-sm font-medium text-gray-400 mb-2">Zone Code *</label>
                        <input type="text" id="code" name="code" required maxlength="10"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors uppercase"
                            placeholder="e.g., ZONE_A">
                    </div>
                    
                    <div class="mb-6">
                        <label for="description" class="block text-sm font-medium text-gray-400 mb-2">Description</label>
                        <textarea id="description" name="description" rows="3"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors resize-none"
                            placeholder="Brief description of the zone"></textarea>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal('createModal')" class="flex-1 px-4 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 px-4 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                            Create Zone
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
                <h3 class="text-xl font-semibold text-white mb-4">Edit Parking Zone</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="editId">
                    
                    <div class="mb-4">
                        <label for="editName" class="block text-sm font-medium text-gray-400 mb-2">Zone Name *</label>
                        <input type="text" id="editName" name="name" required
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors">
                    </div>
                    
                    <div class="mb-4">
                        <label for="editCode" class="block text-sm font-medium text-gray-400 mb-2">Zone Code *</label>
                        <input type="text" id="editCode" name="code" required maxlength="10"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors uppercase">
                    </div>
                    
                    <div class="mb-6">
                        <label for="editDescription" class="block text-sm font-medium text-gray-400 mb-2">Description</label>
                        <textarea id="editDescription" name="description" rows="3"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors resize-none"></textarea>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal('editModal')" class="flex-1 px-4 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 px-4 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                            Update Zone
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
                    <h3 class="text-xl font-semibold text-white mb-2">Delete Zone</h3>
                    <p class="text-gray-400">Are you sure you want to delete <span id="deleteZoneName" class="text-white font-medium"></span>?</p>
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

function openEditModal(id, name, code, description) {
    document.getElementById('editId').value = id;
    document.getElementById('editName').value = name;
    document.getElementById('editCode').value = code;
    document.getElementById('editDescription').value = description;
    openModal('editModal');
}

function confirmDelete(id, name) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteZoneName').textContent = name;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
