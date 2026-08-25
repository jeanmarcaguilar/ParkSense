<?php
/**
 * ParkSense Parking Rates Management
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAccess();

$pageTitle = 'Parking Rates';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update') {
        $vehicleTypes = ['CAR', 'MOTORCYCLE', 'SUV', 'VAN', 'TRUCK'];
        $success = true;
        
        beginTransaction();
        
        foreach ($vehicleTypes as $type) {
            $baseRate = (float)($_POST["base_rate_$type"] ?? 0);
            $additionalHourRate = (float)($_POST["additional_hour_rate_$type"] ?? 0);
            $gracePeriod = (int)($_POST["grace_period_$type"] ?? 15);
            
            $result = execute(
                "UPDATE parking_rates SET base_rate = ?, additional_hour_rate = ?, grace_period_minutes = ? WHERE vehicle_type = ?",
                [$baseRate, $additionalHourRate, $gracePeriod, $type]
            );
            
            if (!$result) {
                $success = false;
                break;
            }
        }
        
        if ($success) {
            commit();
            logActivity($_SESSION['user_id'], 'RATES_UPDATED', 'Updated parking rates for all vehicle types');
            setFlash('success', 'Parking rates updated successfully.');
        } else {
            rollback();
            setFlash('error', 'Failed to update parking rates.');
        }
    }
    
    redirect('admin/rates.php');
}

// Get all rates
$rates = fetchAll("SELECT * FROM parking_rates ORDER BY vehicle_type");

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Parking Rates</h1>
        <p class="text-gray-500 text-sm mt-1">Configure parking fees for different vehicle types</p>
    </div>
</div>

<!-- Rates Information -->
<div class="bg-card rounded-xl border border-custom p-6 mb-6">
    <div class="flex items-start">
        <div class="w-10 h-10 rounded-full bg-blue-500/20 flex items-center justify-center text-blue-400 mr-4 flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>
        <div>
            <h3 class="text-white font-semibold mb-2">How Parking Fees are Calculated</h3>
            <p class="text-gray-400 text-sm">The parking fee is calculated based on the base rate plus additional hourly charges. Vehicles that exit within the grace period are not charged. The formula is:</p>
            <div class="mt-3 p-3 bg-[#08090D] rounded-lg">
                <code class="text-accent text-sm">Fee = Base Rate + (Additional Hours × Hourly Rate)</code>
            </div>
            <p class="text-gray-500 text-xs mt-2">Additional hours are calculated after the grace period expires.</p>
        </div>
    </div>
</div>

<!-- Rates Form -->
<div class="bg-card rounded-xl border border-custom p-6">
    <form method="POST" action="">
        <input type="hidden" name="action" value="update">
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#08090D]">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Vehicle Type</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Base Rate (₱)</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Additional Hour (₱)</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Grace Period (mins)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-custom">
                    <?php if ($rates): ?>
                        <?php foreach ($rates as $rate): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-white font-medium"><?php echo htmlspecialchars($rate['vehicle_type']); ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <input type="number" name="base_rate_<?php echo $rate['vehicle_type']; ?>" 
                                    value="<?php echo $rate['base_rate']; ?>" 
                                    min="0" step="0.01" required
                                    class="w-32 px-3 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <input type="number" name="additional_hour_rate_<?php echo $rate['vehicle_type']; ?>" 
                                    value="<?php echo $rate['additional_hour_rate']; ?>" 
                                    min="0" step="0.01" required
                                    class="w-32 px-3 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <input type="number" name="grace_period_<?php echo $rate['vehicle_type']; ?>" 
                                    value="<?php echo $rate['grace_period_minutes']; ?>" 
                                    min="0" step="1" required
                                    class="w-24 px-3 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                <p class="text-lg">No parking rates found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="mt-6 flex justify-end">
            <button type="submit" class="px-6 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                <span class="flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Update Rates
                </span>
            </button>
        </div>
    </form>
</div>

<!-- Example Calculations -->
<div class="mt-6 bg-card rounded-xl border border-custom p-6">
    <h3 class="text-lg font-semibold text-white mb-4">Example Calculations</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($rates as $rate): ?>
        <div class="bg-[#08090D] rounded-lg p-4">
            <h4 class="text-white font-medium mb-2"><?php echo htmlspecialchars($rate['vehicle_type']); ?></h4>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">1 hour:</span>
                    <span class="text-white"><?php echo formatCurrency($rate['base_rate'] + $rate['additional_hour_rate']); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">2 hours:</span>
                    <span class="text-white"><?php echo formatCurrency($rate['base_rate'] + ($rate['additional_hour_rate'] * 2)); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">3 hours:</span>
                    <span class="text-white"><?php echo formatCurrency($rate['base_rate'] + ($rate['additional_hour_rate'] * 3)); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Within grace:</span>
                    <span class="text-green-400">Free</span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
