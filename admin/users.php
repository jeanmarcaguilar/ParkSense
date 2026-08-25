<?php
/**
 * ParkSense User Management
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$pageTitle = 'User Management';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitize($_POST['role'] ?? 'STAFF');
        
        if (empty($name) || empty($email) || empty($password)) {
            setFlash('error', 'Please fill in all required fields.');
        } elseif (!isValidEmail($email)) {
            setFlash('error', 'Please enter a valid email address.');
        } elseif (strlen($password) < 6) {
            setFlash('error', 'Password must be at least 6 characters.');
        } else {
            $result = registerUser([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => $role
            ]);
            
            if ($result['success']) {
                setFlash('success', $result['message']);
            } else {
                setFlash('error', $result['message']);
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id === 0) {
            setFlash('error', 'Invalid user ID.');
        } else {
            // Prevent deactivating yourself
            if ($id === $_SESSION['user_id']) {
                setFlash('error', 'You cannot deactivate your own account.');
            } else {
                $user = fetchOne("SELECT * FROM users WHERE id = ?", [$id]);
                $newStatus = $user['status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
                
                $result = execute("UPDATE users SET status = ? WHERE id = ?", [$newStatus, $id]);
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'USER_STATUS_CHANGED', "Changed user status to $newStatus for {$user['name']}");
                    setFlash('success', 'User status updated successfully.');
                } else {
                    setFlash('error', 'Failed to update user status.');
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id === 0) {
            setFlash('error', 'Invalid user ID.');
        } else {
            // Prevent deleting yourself
            if ($id === $_SESSION['user_id']) {
                setFlash('error', 'You cannot delete your own account.');
            } else {
                $user = fetchOne("SELECT * FROM users WHERE id = ?", [$id]);
                $result = execute("DELETE FROM users WHERE id = ?", [$id]);
                
                if ($result) {
                    logActivity($_SESSION['user_id'], 'USER_DELETED', "Deleted user: {$user['name']}");
                    setFlash('success', 'User deleted successfully.');
                } else {
                    setFlash('error', 'Failed to delete user.');
                }
            }
        }
    }
    
    redirect('admin/users.php');
}

// Get filter parameters
$roleFilter = sanitize($_GET['role'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($roleFilter) {
    $query .= " AND role = ?";
    $params[] = $roleFilter;
}

if ($statusFilter) {
    $query .= " AND status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY created_at DESC";

$users = fetchAll($query, $params);

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">User Management</h1>
        <p class="text-gray-500 text-sm mt-1">Manage system users and permissions</p>
    </div>
    <button onclick="openModal('createModal')" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
        <span class="flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Add User
        </span>
    </button>
</div>

<!-- Filters -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[200px]">
            <select name="role" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Roles</option>
                <option value="ADMIN" <?php echo $roleFilter === 'ADMIN' ? 'selected' : ''; ?>>Admin</option>
                <option value="MANAGER" <?php echo $roleFilter === 'MANAGER' ? 'selected' : ''; ?>>Manager</option>
                <option value="STAFF" <?php echo $roleFilter === 'STAFF' ? 'selected' : ''; ?>>Staff</option>
            </select>
        </div>
        
        <div class="flex-1 min-w-[200px]">
            <select name="status" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Statuses</option>
                <option value="ACTIVE" <?php echo $statusFilter === 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                <option value="INACTIVE" <?php echo $statusFilter === 'INACTIVE' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
        
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            Filter
        </button>
        
        <?php if ($roleFilter || $statusFilter): ?>
        <a href="users.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Users Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">User</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Role</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($users): ?>
                    <?php foreach ($users as $user): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full bg-accent/20 flex items-center justify-center text-accent font-semibold mr-3">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-white font-medium"><?php echo htmlspecialchars($user['name']); ?></p>
                                    <?php if ($user['id'] === $_SESSION['user_id']): ?>
                                    <span class="text-gray-500 text-xs">(You)</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-400"><?php echo htmlspecialchars($user['email']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo getRoleBadge($user['role']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo getStatusBadge($user['status']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($user['created_at'], 'M d, Y'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                            <form method="POST" action="" class="inline">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="text-accent hover:text-accent-hover mr-3" title="<?php echo $user['status'] === 'ACTIVE' ? 'Deactivate' : 'Activate'; ?>">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <?php if ($user['status'] === 'ACTIVE'): ?>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                        <?php else: ?>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 12.728M12 12V9m0 0l3-3m-3 3l3 3"></path>
                                        <?php endif; ?>
                                    </svg>
                                </button>
                            </form>
                            <form method="POST" action="" class="inline" onsubmit="return confirmDelete('<?php echo htmlspecialchars($user['name']); ?>')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="text-red-400 hover:text-red-500" title="Delete">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            <p class="text-lg">No users found</p>
                            <p class="text-sm mt-2">Create your first user to get started</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create User Modal -->
<div id="createModal" class="fixed inset-0 z-50 hidden">
    <div class="fixed inset-0 bg-black/50" onclick="closeModal('createModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-card rounded-xl border border-custom w-full max-w-md relative">
            <div class="p-6">
                <h3 class="text-xl font-semibold text-white mb-4">Add New User</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-4">
                        <label for="name" class="block text-sm font-medium text-gray-400 mb-2">Full Name *</label>
                        <input type="text" id="name" name="name" required
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                            placeholder="Enter full name">
                    </div>
                    
                    <div class="mb-4">
                        <label for="email" class="block text-sm font-medium text-gray-400 mb-2">Email Address *</label>
                        <input type="email" id="email" name="email" required
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                            placeholder="Enter email address">
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="block text-sm font-medium text-gray-400 mb-2">Password *</label>
                        <input type="password" id="password" name="password" required minlength="6"
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                            placeholder="Create password (min 6 characters)">
                    </div>
                    
                    <div class="mb-6">
                        <label for="role" class="block text-sm font-medium text-gray-400 mb-2">Role *</label>
                        <select id="role" name="role" required
                            class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            <option value="STAFF">Staff</option>
                            <option value="MANAGER">Manager</option>
                            <option value="ADMIN">Admin</option>
                        </select>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal('createModal')" class="flex-1 px-4 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 px-4 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                            Create User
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

function confirmDelete(name) {
    return confirm(`Are you sure you want to delete ${name}? This action cannot be undone.`);
}
</script>

<?php require_once '../includes/footer.php'; ?>
