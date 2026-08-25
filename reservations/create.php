<?php
/**
 * ParkSense Reservation Creation
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'New Reservation';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
    $spaceId = (int)($_POST['parking_space_id'] ?? 0);
    $startTime = sanitize($_POST['start_time'] ?? '');
    $endTime = sanitize($_POST['end_time'] ?? '');
    
    if (empty($vehicleId) || empty($spaceId) || empty($startTime) || empty($endTime)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Validate dates
        $start = new DateTime($startTime);
        $end = new DateTime($endTime);
        $now = new DateTime();
        
        if ($start < $now) {
            $error = 'Start time must be in the future.';
        } elseif ($end <= $start) {
            $error = 'End time must be after start time.';
        } else {
            // Check for overlapping reservations
            if (hasOverlappingReservation($spaceId, $startTime, $endTime)) {
                $error = 'This space is already reserved for the selected time period.';
            } else {
                // Check if space is available
                $space = fetchOne("SELECT * FROM parking_spaces WHERE id = ?", [$spaceId]);
                
                if (!$space || $space['status'] === 'MAINTENANCE') {
                    $error = 'Selected parking space is not available.';
                } else {
                    $result = execute(
                        "INSERT INTO reservations (vehicle_id, parking_space_id, start_time, end_time, status, created_by) VALUES (?, ?, ?, ?, 'PENDING', ?)",
                        [$vehicleId, $spaceId, $startTime, $endTime, $_SESSION['user_id']]
                    );
                    
                    if ($result) {
                        logActivity($_SESSION['user_id'], 'RESERVATION_CREATED', "Created reservation for space ID $spaceId");
                        setFlash('success', 'Reservation created successfully.');
                        redirect('reservations/index.php');
                    } else {
                        $error = 'Failed to create reservation.';
                    }
                }
            }
        }
    }
}

// Get all vehicles
$vehicles = fetchAll("SELECT * FROM vehicles ORDER BY plate_number");

// Get all zones
$zones = fetchAll("SELECT * FROM parking_zones ORDER BY code");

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
            <h1 class="text-2xl font-bold text-white">New Reservation</h1>
            <p class="text-gray-500 text-sm mt-1">Reserve a parking space for a specific time</p>
        </div>
    </div>
</div>

<!-- Form -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-card rounded-xl border border-custom p-6">
        <?php if ($error): ?>
        <div class="mb-6 p-4 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-4">
                <label for="vehicle_id" class="block text-sm font-medium text-gray-400 mb-2">Select Vehicle *</label>
                <select 
                    id="vehicle_id" 
                    name="vehicle_id" 
                    required
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
                    <option value="">Select a vehicle</option>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <option value="<?php echo $vehicle['id']; ?>">
                            <?php echo htmlspecialchars($vehicle['plate_number']); ?> - <?php echo htmlspecialchars($vehicle['owner_name']); ?> (<?php echo htmlspecialchars($vehicle['vehicle_type']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-4">
                <label for="zoneSelect" class="block text-sm font-medium text-gray-400 mb-2">Select Zone</label>
                <select 
                    id="zoneSelect" 
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
                    <option value="">Select a zone</option>
                    <?php foreach ($zones as $zone): ?>
                        <option value="<?php echo $zone['id']; ?>"><?php echo htmlspecialchars($zone['name']); ?> (<?php echo htmlspecialchars($zone['code']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-4">
                <label for="parking_space_id" class="block text-sm font-medium text-gray-400 mb-2">Select Parking Space *</label>
                <select 
                    id="parking_space_id" 
                    name="parking_space_id" 
                    required
                    disabled
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors disabled:opacity-50"
                >
                    <option value="">Select a zone first</option>
                </select>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="start_time" class="block text-sm font-medium text-gray-400 mb-2">Start Time *</label>
                    <input 
                        type="datetime-local" 
                        id="start_time" 
                        name="start_time" 
                        required
                        min="<?php echo date('Y-m-d\TH:i'); ?>"
                        class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                    >
                </div>
                <div>
                    <label for="end_time" class="block text-sm font-medium text-gray-400 mb-2">End Time *</label>
                    <input 
                        type="datetime-local" 
                        id="end_time" 
                        name="end_time" 
                        required
                        min="<?php echo date('Y-m-d\TH:i'); ?>"
                        class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                    >
                </div>
            </div>
            
            <div class="flex space-x-3">
                <a href="index.php" class="flex-1 px-4 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors text-center">
                    Cancel
                </a>
                <button type="submit" class="flex-1 px-4 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                    Create Reservation
                </button>
            </div>
        </form>
        
        <div class="mt-4 text-center">
            <a href="../vehicles/create.php" class="text-accent text-sm hover:underline">
                Register new vehicle
            </a>
        </div>
    </div>
    
    <!-- Information -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h2 class="text-lg font-semibold text-white mb-4">Reservation Information</h2>
        
        <div class="space-y-4">
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-blue-500/20 flex items-center justify-center text-blue-400 text-xs font-semibold mr-3 flex-shrink-0">1</div>
                <div>
                    <p class="text-white text-sm font-medium">Select Vehicle</p>
                    <p class="text-gray-500 text-xs">Choose the vehicle for the reservation</p>
                </div>
            </div>
            
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-blue-500/20 flex items-center justify-center text-blue-400 text-xs font-semibold mr-3 flex-shrink-0">2</div>
                <div>
                    <p class="text-white text-sm font-medium">Select Zone & Space</p>
                    <p class="text-gray-500 text-xs">Choose the parking zone and specific space</p>
                </div>
            </div>
            
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-blue-500/20 flex items-center justify-center text-blue-400 text-xs font-semibold mr-3 flex-shrink-0">3</div>
                <div>
                    <p class="text-white text-sm font-medium">Set Time Period</p>
                    <p class="text-gray-500 text-xs">Specify the start and end time for the reservation</p>
                </div>
            </div>
            
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-blue-500/20 flex items-center justify-center text-blue-400 text-xs font-semibold mr-3 flex-shrink-0">4</div>
                <div>
                    <p class="text-white text-sm font-medium">Confirm Reservation</p>
                    <p class="text-gray-500 text-xs">Review and submit the reservation request</p>
                </div>
            </div>
        </div>
        
        <div class="mt-6 p-4 bg-[#08090D] rounded-lg">
            <h3 class="text-white font-medium mb-2">Important Notes</h3>
            <ul class="text-gray-500 text-xs space-y-1">
                <li>• Reservations must be made in advance</li>
                <li>• The space will be reserved for the specified time period</li>
                <li>• Overlapping reservations are not allowed</li>
                <li>• Pending reservations need to be confirmed by staff</li>
                <li>• Cancel reservations if plans change</li>
            </ul>
        </div>
    </div>
</div>

<script>
// Zone selection
document.getElementById('zoneSelect').addEventListener('change', function() {
    const zoneId = this.value;
    const spaceSelect = document.getElementById('parking_space_id');
    
    if (zoneId) {
        // Fetch available spaces for this zone
        fetch(`../api/get_available_spaces.php?zone_id=${zoneId}`)
            .then(response => response.json())
            .then(data => {
                spaceSelect.innerHTML = '<option value="">Select a space</option>';
                
                if (data.spaces && data.spaces.length > 0) {
                    data.spaces.forEach(space => {
                        const option = document.createElement('option');
                        option.value = space.id;
                        option.textContent = `${space.space_number} (${space.space_type})`;
                        spaceSelect.appendChild(option);
                    });
                    
                    spaceSelect.disabled = false;
                } else {
                    spaceSelect.innerHTML = '<option value="">No available spaces</option>';
                    spaceSelect.disabled = true;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                spaceSelect.innerHTML = '<option value="">Error loading spaces</option>';
                spaceSelect.disabled = true;
            });
    } else {
        spaceSelect.innerHTML = '<option value="">Select a zone first</option>';
        spaceSelect.disabled = true;
    }
});

// Set minimum end time based on start time
document.getElementById('start_time').addEventListener('change', function() {
    document.getElementById('end_time').min = this.value;
});
</script>

<?php require_once '../includes/footer.php'; ?>
