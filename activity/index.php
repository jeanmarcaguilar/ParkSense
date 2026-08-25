<?php
/**
 * ParkSense Activity Logs
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Activity Logs';

// Get filter parameters
$actionFilter = sanitize($_GET['action'] ?? '');
$userFilter = (int)($_GET['user'] ?? 0);
$dateFrom = sanitize($_GET['date_from'] ?? '');
$dateTo = sanitize($_GET['date_to'] ?? '');

// Build query
$query = "SELECT al.*, u.name as user_name, u.role as user_role
          FROM activity_logs al
          LEFT JOIN users u ON al.user_id = u.id
          WHERE 1=1";
$params = [];

if ($actionFilter) {
    $query .= " AND al.action = ?";
    $params[] = $actionFilter;
}

if ($userFilter > 0) {
    $query .= " AND al.user_id = ?";
    $params[] = $userFilter;
}

if ($dateFrom) {
    $query .= " AND DATE(al.created_at) >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $query .= " AND DATE(al.created_at) <= ?";
    $params[] = $dateTo;
}

$query .= " ORDER BY al.created_at DESC LIMIT 100";

$activities = fetchAll($query, $params);

// Get users for filter
$users = fetchAll("SELECT id, name, role FROM users ORDER BY name");

// Get unique actions
$actions = fetchAll("SELECT DISTINCT action FROM activity_logs ORDER BY action");

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Activity Logs</h1>
        <p class="text-gray-500 text-sm mt-1">View system activity and user actions</p>
    </div>
</div>

<!-- Filters -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[150px]">
            <select name="action" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Actions</option>
                <?php foreach ($actions as $act): ?>
                    <option value="<?php echo htmlspecialchars($act['action']); ?>" <?php echo $actionFilter === $act['action'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($act['action']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="flex-1 min-w-[150px]">
            <select name="user" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Users</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>" <?php echo $userFilter === $user['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['role']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="flex-1 min-w-[150px]">
            <input type="date" name="date_from" 
                value="<?php echo htmlspecialchars($dateFrom); ?>"
                class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
        </div>
        
        <div class="flex-1 min-w-[150px]">
            <input type="date" name="date_to" 
                value="<?php echo htmlspecialchars($dateTo); ?>"
                class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
        </div>
        
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            Filter
        </button>
        
        <?php if ($actionFilter || $userFilter || $dateFrom || $dateTo): ?>
        <a href="index.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Activity Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">User</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Action</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Description</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Time</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($activities): ?>
                    <?php foreach ($activities as $activity): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full bg-accent/20 flex items-center justify-center text-accent text-xs font-semibold mr-3">
                                    <?php echo strtoupper(substr($activity['user_name'] ?? 'System', 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-white text-sm"><?php echo htmlspecialchars($activity['user_name'] ?? 'System'); ?></p>
                                    <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($activity['user_role'] ?? ''); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-accent/10 text-accent">
                                <?php echo htmlspecialchars($activity['action']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-400 text-sm max-w-md"><?php echo htmlspecialchars($activity['description'] ?? '-'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($activity['created_at'], 'M d, Y g:i A'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <p class="text-lg">No activity found</p>
                            <p class="text-sm mt-2">Try adjusting your filters</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
