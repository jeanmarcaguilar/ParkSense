<?php
/**
 * ParkSense Payments Management
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Payments';

// Get filter parameters
$statusFilter = sanitize($_GET['status'] ?? '');
$methodFilter = sanitize($_GET['method'] ?? '');
$dateFrom = sanitize($_GET['date_from'] ?? '');
$dateTo = sanitize($_GET['date_to'] ?? '');

// Build query
$query = "SELECT p.*, ps.ticket_number, v.plate_number, v.vehicle_type
          FROM payments p
          LEFT JOIN parking_sessions ps ON p.parking_session_id = ps.id
          LEFT JOIN vehicles v ON ps.vehicle_id = v.id
          WHERE 1=1";
$params = [];

if ($statusFilter) {
    $query .= " AND p.payment_status = ?";
    $params[] = $statusFilter;
}

if ($methodFilter) {
    $query .= " AND p.payment_method = ?";
    $params[] = $methodFilter;
}

if ($dateFrom) {
    $query .= " AND DATE(p.paid_at) >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $query .= " AND DATE(p.paid_at) <= ?";
    $params[] = $dateTo;
}

$query .= " ORDER BY p.paid_at DESC";

$payments = fetchAll($query, $params);

// Calculate totals
$totalRevenue = 0;
foreach ($payments as $payment) {
    if ($payment['payment_status'] === 'PAID') {
        $totalRevenue += $payment['amount'];
    }
}

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Payments</h1>
        <p class="text-gray-500 text-sm mt-1">View and manage payment records</p>
    </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-card rounded-xl border border-custom p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm">Total Revenue</p>
                <p class="text-3xl font-bold text-white mt-2"><?php echo formatCurrency($totalRevenue); ?></p>
            </div>
            <div class="w-12 h-12 rounded-full bg-green-500/20 flex items-center justify-center">
                <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="bg-card rounded-xl border border-custom p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm">Total Transactions</p>
                <p class="text-3xl font-bold text-white mt-2"><?php echo count($payments); ?></p>
            </div>
            <div class="w-12 h-12 rounded-full bg-blue-500/20 flex items-center justify-center">
                <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="bg-card rounded-xl border border-custom p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm">Paid Today</p>
                <?php 
                $todayRevenue = 0;
                foreach ($payments as $payment) {
                    if ($payment['payment_status'] === 'PAID' && date('Y-m-d', strtotime($payment['paid_at'])) === date('Y-m-d')) {
                        $todayRevenue += $payment['amount'];
                    }
                }
                ?>
                <p class="text-3xl font-bold text-white mt-2"><?php echo formatCurrency($todayRevenue); ?></p>
            </div>
            <div class="w-12 h-12 rounded-full bg-accent/20 flex items-center justify-center">
                <svg class="w-6 h-6 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="bg-card rounded-xl border border-custom p-4 mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-[150px]">
            <select name="status" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Statuses</option>
                <option value="PAID" <?php echo $statusFilter === 'PAID' ? 'selected' : ''; ?>>Paid</option>
                <option value="PENDING" <?php echo $statusFilter === 'PENDING' ? 'selected' : ''; ?>>Pending</option>
                <option value="CANCELLED" <?php echo $statusFilter === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        
        <div class="flex-1 min-w-[150px]">
            <select name="method" class="w-full px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                <option value="">All Methods</option>
                <option value="CASH" <?php echo $methodFilter === 'CASH' ? 'selected' : ''; ?>>Cash</option>
                <option value="GCASH" <?php echo $methodFilter === 'GCASH' ? 'selected' : ''; ?>>GCash</option>
                <option value="CARD" <?php echo $methodFilter === 'CARD' ? 'selected' : ''; ?>>Card</option>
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
        
        <?php if ($statusFilter || $methodFilter || $dateFrom || $dateTo): ?>
        <a href="index.php" class="px-4 py-2 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Payments Table -->
<div class="bg-card rounded-xl border border-custom overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#08090D]">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Ticket</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Vehicle</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Method</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Paid At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-custom">
                <?php if ($payments): ?>
                    <?php foreach ($payments as $payment): ?>
                    <tr class="bg-hover">
                        <td class="px-6 py-4 whitespace-nowrap text-white"><?php echo htmlspecialchars($payment['ticket_number'] ?? '-'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="text-white"><?php echo htmlspecialchars($payment['plate_number'] ?? '-'); ?></p>
                                <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($payment['vehicle_type'] ?? '-'); ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-white font-medium"><?php echo formatCurrency($payment['amount']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                <?php 
                                echo $payment['payment_method'] === 'CASH' ? 'bg-green-500/20 text-green-400' : 
                                ($payment['payment_method'] === 'GCASH' ? 'bg-blue-500/20 text-blue-400' : 'bg-purple-500/20 text-purple-400'); 
                                ?>">
                                <?php echo htmlspecialchars($payment['payment_method']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                <?php 
                                echo $payment['payment_status'] === 'PAID' ? 'bg-green-500/20 text-green-400' : 
                                ($payment['payment_status'] === 'PENDING' ? 'bg-yellow-500/20 text-yellow-400' : 'bg-red-500/20 text-red-400'); 
                                ?>">
                                <?php echo htmlspecialchars($payment['payment_status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 text-sm"><?php echo formatDate($payment['paid_at'], 'M d, Y g:i A'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto mb-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            <p class="text-lg">No payments found</p>
                            <p class="text-sm mt-2">Payments will appear here after processing vehicle exits</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
