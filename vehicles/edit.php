<?php
/**
 * ParkSense Vehicle Edit
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAccess();

$vehicleId = (int)($_GET['id'] ?? 0);

if ($vehicleId === 0) {
    setFlash('error', 'Invalid vehicle ID.');
    redirect('vehicles/index.php');
}

$vehicle = fetchOne("SELECT * FROM vehicles WHERE id = ?", [$vehicleId]);

if (!$vehicle) {
    setFlash('error', 'Vehicle not found.');
    redirect('vehicles/index.php');
}

$pageTitle = 'Edit Vehicle';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plateNumber = strtoupper(sanitize($_POST['plate_number'] ?? ''));
    $vehicleType = sanitize($_POST['vehicle_type'] ?? 'CAR');
    $brand = sanitize($_POST['brand'] ?? '');
    $model = sanitize($_POST['model'] ?? '');
    $color = sanitize($_POST['color'] ?? '');
    $ownerName = sanitize($_POST['owner_name'] ?? '');
    $ownerContact = sanitize($_POST['owner_contact'] ?? '');
    
    if (empty($plateNumber) || empty($vehicleType) || empty($ownerName)) {
        $error = 'Please fill in all required fields.';
    } elseif (!isValidPlateNumber($plateNumber)) {
        $error = 'Invalid plate number format. Use format: ABC-1234';
    } else {
        // Check if plate number already exists (excluding current vehicle)
        $existing = fetchOne("SELECT id FROM vehicles WHERE plate_number = ? AND id != ?", [$plateNumber, $vehicleId]);
        if ($existing) {
            $error = 'Vehicle with this plate number already exists.';
        } else {
            $result = execute(
                "UPDATE vehicles SET plate_number = ?, vehicle_type = ?, brand = ?, model = ?, color = ?, owner_name = ?, owner_contact = ? WHERE id = ?",
                [$plateNumber, $vehicleType, $brand, $model, $color, $ownerName, $ownerContact, $vehicleId]
            );
            
            if ($result) {
                logActivity($_SESSION['user_id'], 'VEHICLE_UPDATED', "Updated vehicle: $plateNumber");
                setFlash('success', 'Vehicle updated successfully.');
                redirect('vehicles/index.php');
            } else {
                $error = 'Failed to update vehicle.';
            }
        }
    }
}

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-6">
    <div class="flex items-center">
        <a href="index.php" class="text-gray-400 hover:text-white mr-4">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Edit Vehicle</h1>
            <p class="text-gray-500 text-sm mt-1">Update vehicle information</p>
        </div>
    </div>
</div>

<!-- Form -->
<div class="bg-card rounded-xl border border-custom p-6 max-w-2xl">
    <?php if ($error): ?>
    <div class="mb-6 p-4 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400">
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="md:col-span-2">
                <label for="plate_number" class="block text-sm font-medium text-gray-400 mb-2">Plate Number *</label>
                <input 
                    type="text" 
                    id="plate_number" 
                    name="plate_number" 
                    required
                    maxlength="10"
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors uppercase"
                    placeholder="e.g., ABC-1234"
                    value="<?php echo htmlspecialchars($vehicle['plate_number']); ?>"
                >
                <p class="text-gray-500 text-xs mt-1">Format: ABC-1234</p>
            </div>
            
            <div>
                <label for="vehicle_type" class="block text-sm font-medium text-gray-400 mb-2">Vehicle Type *</label>
                <select 
                    id="vehicle_type" 
                    name="vehicle_type" 
                    required
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
                    <option value="CAR" <?php echo $vehicle['vehicle_type'] === 'CAR' ? 'selected' : ''; ?>>Car</option>
                    <option value="MOTORCYCLE" <?php echo $vehicle['vehicle_type'] === 'MOTORCYCLE' ? 'selected' : ''; ?>>Motorcycle</option>
                    <option value="SUV" <?php echo $vehicle['vehicle_type'] === 'SUV' ? 'selected' : ''; ?>>SUV</option>
                    <option value="VAN" <?php echo $vehicle['vehicle_type'] === 'VAN' ? 'selected' : ''; ?>>Van</option>
                    <option value="TRUCK" <?php echo $vehicle['vehicle_type'] === 'TRUCK' ? 'selected' : ''; ?>>Truck</option>
                </select>
            </div>
            
            <div>
                <label for="color" class="block text-sm font-medium text-gray-400 mb-2">Color</label>
                <input 
                    type="text" 
                    id="color" 
                    name="color" 
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                    placeholder="e.g., Red, Black, White"
                    value="<?php echo htmlspecialchars($vehicle['color'] ?? ''); ?>"
                >
            </div>
            
            <div>
                <label for="brand" class="block text-sm font-medium text-gray-400 mb-2">Brand</label>
                <input 
                    type="text" 
                    id="brand" 
                    name="brand" 
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                    placeholder="e.g., Toyota, Honda"
                    value="<?php echo htmlspecialchars($vehicle['brand'] ?? ''); ?>"
                >
            </div>
            
            <div>
                <label for="model" class="block text-sm font-medium text-gray-400 mb-2">Model</label>
                <input 
                    type="text" 
                    id="model" 
                    name="model" 
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                    placeholder="e.g., Vios, Civic"
                    value="<?php echo htmlspecialchars($vehicle['model'] ?? ''); ?>"
                >
            </div>
            
            <div>
                <label for="owner_name" class="block text-sm font-medium text-gray-400 mb-2">Owner Name *</label>
                <input 
                    type="text" 
                    id="owner_name" 
                    name="owner_name" 
                    required
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                    placeholder="Full name of vehicle owner"
                    value="<?php echo htmlspecialchars($vehicle['owner_name']); ?>"
                >
            </div>
            
            <div>
                <label for="owner_contact" class="block text-sm font-medium text-gray-400 mb-2">Owner Contact</label>
                <input 
                    type="text" 
                    id="owner_contact" 
                    name="owner_contact" 
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                    placeholder="e.g., 09171234567"
                    value="<?php echo htmlspecialchars($vehicle['owner_contact'] ?? ''); ?>"
                >
                <p class="text-gray-500 text-xs mt-1">Format: 09XXXXXXXXX</p>
            </div>
        </div>
        
        <div class="mt-6 flex justify-end space-x-3">
            <a href="index.php" class="px-6 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                Update Vehicle
            </button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
