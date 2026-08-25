<?php
/**
 * ParkSense Notifications
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Notifications';

// Handle marking as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'mark_read') {
        $id = (int)($_POST['id'] ?? 0);
        $result = execute("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?", [$id, $_SESSION['user_id']]);
        
        if ($result) {
            setFlash('success', 'Notification marked as read.');
        } else {
            setFlash('error', 'Failed to mark notification as read.');
        }
    } elseif ($action === 'mark_all_read') {
        $result = execute("UPDATE notifications SET is_read = TRUE WHERE user_id = ?", [$_SESSION['user_id']]);
        
        if ($result) {
            setFlash('success', 'All notifications marked as read.');
        } else {
            setFlash('error', 'Failed to mark notifications as read.');
        }
    }
    
    redirect('notifications/index.php');
}

// Get notifications for current user and global notifications
$notifications = fetchAll(
    "SELECT * FROM notifications WHERE user_id = ? OR user_id IS NULL ORDER BY created_at DESC LIMIT 50",
    [$_SESSION['user_id']]
);

// Count unread
$unreadCount = 0;
foreach ($notifications as $notification) {
    if (!$notification['is_read']) {
        $unreadCount++;
    }
}

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Notifications</h1>
        <p class="text-gray-500 text-sm mt-1">View system notifications and alerts</p>
    </div>
    <?php if ($unreadCount > 0): ?>
    <form method="POST" action="">
        <input type="hidden" name="action" value="mark_all_read">
        <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            <span class="flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Mark All as Read
            </span>
        </button>
    </form>
    <?php endif; ?>
</div>

<!-- Notifications List -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <?php if ($notifications): ?>
        <div class="divide-y divide-custom">
            <?php foreach ($notifications as $notification): ?>
            <div class="p-6 <?php echo $notification['is_read'] ? 'opacity-60' : 'bg-accent/5'; ?>">
                <div class="flex items-start">
                    <div class="w-10 h-10 rounded-full 
                        <?php 
                        echo $notification['type'] === 'SUCCESS' ? 'bg-green-500/20 text-green-400' : 
                        ($notification['type'] === 'WARNING' ? 'bg-yellow-500/20 text-yellow-400' : 
                        ($notification['type'] === 'ERROR' ? 'bg-red-500/20 text-red-400' : 'bg-blue-500/20 text-blue-400')); 
                        ?> flex items-center justify-center text-xs font-semibold mr-4 flex-shrink-0">
                        <?php 
                        echo $notification['type'] === 'SUCCESS' ? '✓' : 
                        ($notification['type'] === 'WARNING' ? '!' : 
                        ($notification['type'] === 'ERROR' ? '✕' : 'i')); 
                        ?>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <h3 class="text-white font-medium <?php echo $notification['is_read'] ? '' : 'font-semibold'; ?>"><?php echo htmlspecialchars($notification['title']); ?></h3>
                                <p class="text-gray-400 text-sm mt-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <p class="text-gray-500 text-xs mt-2"><?php echo formatDate($notification['created_at'], 'F d, Y g:i A'); ?></p>
                            </div>
                            <?php if (!$notification['is_read']): ?>
                            <form method="POST" action="" class="ml-4">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id" value="<?php echo $notification['id']; ?>">
                                <button type="submit" class="text-gray-400 hover:text-white transition-colors" title="Mark as read">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="p-12 text-center text-gray-500">
            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
            </svg>
            <p class="text-lg">No notifications</p>
            <p class="text-sm mt-2">You're all caught up!</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
