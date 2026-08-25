<?php
/**
 * ParkSense System Settings
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$pageTitle = 'System Settings';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parkingName = sanitize($_POST['parking_name'] ?? '');
    $contactNumber = sanitize($_POST['contact_number'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $currency = sanitize($_POST['currency'] ?? 'PHP');
    $gracePeriod = (int)($_POST['grace_period'] ?? 15);
    
    updateSetting('parking_name', $parkingName);
    updateSetting('contact_number', $contactNumber);
    updateSetting('address', $address);
    updateSetting('currency', $currency);
    updateSetting('grace_period', $gracePeriod);
    
    logActivity($_SESSION['user_id'], 'SETTINGS_UPDATED', 'Updated system settings');
    setFlash('success', 'Settings updated successfully.');
    
    redirect('admin/settings.php');
}

// Get current settings
$settings = [
    'parking_name' => getSetting('parking_name', 'ParkSense'),
    'contact_number' => getSetting('contact_number', ''),
    'address' => getSetting('address', ''),
    'currency' => getSetting('currency', 'PHP'),
    'grace_period' => getSetting('grace_period', '15')
];

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">System Settings</h1>
        <p class="text-gray-500 text-sm mt-1">Configure system-wide settings</p>
    </div>
</div>

<!-- Settings Form -->
<div class="bg-card rounded-xl border border-custom p-6 max-w-2xl">
    <form method="POST" action="">
        <div class="mb-6">
            <label for="parking_name" class="block text-sm font-medium text-gray-400 mb-2">Parking Name</label>
            <input 
                type="text" 
                id="parking_name" 
                name="parking_name" 
                value="<?php echo htmlspecialchars($settings['parking_name']); ?>"
                class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                placeholder="e.g., ParkSense - Central Mall Parking"
            >
        </div>
        
        <div class="mb-6">
            <label for="contact_number" class="block text-sm font-medium text-gray-400 mb-2">Contact Number</label>
            <input 
                type="text" 
                id="contact_number" 
                name="contact_number" 
                value="<?php echo htmlspecialchars($settings['contact_number']); ?>"
                class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                placeholder="e.g., +63 2 8123 4567"
            >
        </div>
        
        <div class="mb-6">
            <label for="address" class="block text-sm font-medium text-gray-400 mb-2">Address</label>
            <textarea 
                id="address" 
                name="address" 
                rows="3"
                class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors resize-none"
                placeholder="e.g., 123 Main Street, Metro Manila, Philippines"
            ><?php echo htmlspecialchars($settings['address']); ?></textarea>
        </div>
        
        <div class="grid grid-cols-2 gap-6 mb-6">
            <div>
                <label for="currency" class="block text-sm font-medium text-gray-400 mb-2">Currency</label>
                <select 
                    id="currency" 
                    name="currency"
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
                    <option value="PHP" <?php echo $settings['currency'] === 'PHP' ? 'selected' : ''; ?>>Philippine Peso (₱)</option>
                    <option value="USD" <?php echo $settings['currency'] === 'USD' ? 'selected' : ''; ?>>US Dollar ($)</option>
                    <option value="EUR" <?php echo $settings['currency'] === 'EUR' ? 'selected' : ''; ?>>Euro (€)</option>
                </select>
            </div>
            
            <div>
                <label for="grace_period" class="block text-sm font-medium text-gray-400 mb-2">Grace Period (minutes)</label>
                <input 
                    type="number" 
                    id="grace_period" 
                    name="grace_period" 
                    value="<?php echo $settings['grace_period']; ?>"
                    min="0"
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
                <p class="text-gray-500 text-xs mt-1">Vehicles that exit within this period are not charged</p>
            </div>
        </div>
        
        <div class="p-4 bg-[#08090D] rounded-lg mb-6">
            <h3 class="text-white font-medium mb-2">Settings Information</h3>
            <ul class="text-gray-500 text-xs space-y-1">
                <li>• Parking name appears on tickets and receipts</li>
                <li>• Contact number is displayed for customer inquiries</li>
                <li>• Address is shown on receipts and official documents</li>
                <li>• Currency symbol is used throughout the system</li>
                <li>• Grace period applies to all parking fee calculations</li>
            </ul>
        </div>
        
        <button type="submit" class="w-full py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
            <span class="flex items-center justify-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Save Settings
            </span>
        </button>
    </form>
</div>

<!-- System Information -->
<div class="mt-6 bg-card rounded-xl border border-custom p-6">
    <h3 class="text-lg font-semibold text-white mb-4">System Information</h3>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div>
            <p class="text-gray-500 text-xs">PHP Version</p>
            <p class="text-white text-sm"><?php echo phpversion(); ?></p>
        </div>
        <div>
            <p class="text-gray-500 text-xs">MySQL Server</p>
            <p class="text-white text-sm"><?php echo getDB()->getAttribute(PDO::ATTR_SERVER_VERSION); ?></p>
        </div>
        <div>
            <p class="text-gray-500 text-xs">Database</p>
            <p class="text-white text-sm">parksense</p>
        </div>
        <div>
            <p class="text-gray-500 text-xs">Timezone</p>
            <p class="text-white text-sm"><?php echo date_default_timezone_get(); ?></p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
