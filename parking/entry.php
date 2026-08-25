<?php
/**
 * ParkSense Parking Entry
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Vehicle Entry';

// Get pre-selected vehicle if provided
$preSelectedVehicle = (int)($_GET['vehicle'] ?? 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
    $spaceId = (int)($_POST['parking_space_id'] ?? 0);
    
    if (empty($vehicleId) || empty($spaceId)) {
        setFlash('error', 'Please select a vehicle and parking space.');
    } else {
        // Check if vehicle has active session
        $activeSession = fetchOne(
            "SELECT id FROM parking_sessions WHERE vehicle_id = ? AND status = 'ACTIVE'",
            [$vehicleId]
        );
        
        if ($activeSession) {
            setFlash('error', 'Vehicle already has an active parking session.');
        } else {
            // Check if space is available
            $space = fetchOne("SELECT * FROM parking_spaces WHERE id = ?", [$spaceId]);
            
            if (!$space || $space['status'] !== 'AVAILABLE') {
                setFlash('error', 'Selected parking space is not available.');
            } else {
                // Get vehicle info
                $vehicle = fetchOne("SELECT * FROM vehicles WHERE id = ?", [$vehicleId]);
                
                if (!$vehicle) {
                    setFlash('error', 'Vehicle not found.');
                } else {
                    // Generate ticket number
                    $ticketNumber = generateTicketNumber();
                    
                    // Create parking session
                    beginTransaction();
                    
                    $result = execute(
                        "INSERT INTO parking_sessions (ticket_number, vehicle_id, parking_space_id, entry_time, status, created_by) VALUES (?, ?, ?, NOW(), 'ACTIVE', ?)",
                        [$ticketNumber, $vehicleId, $spaceId, $_SESSION['user_id']]
                    );
                    
                    if ($result) {
                        $sessionId = lastInsertId();
                        
                        // Update space status
                        $updateSpace = execute(
                            "UPDATE parking_spaces SET status = 'OCCUPIED' WHERE id = ?",
                            [$spaceId]
                        );
                        
                        if ($updateSpace) {
                            commit();
                            logActivity($_SESSION['user_id'], 'PARKING_ENTRY', "Created parking session $ticketNumber for vehicle {$vehicle['plate_number']}");
                            setFlash('success', 'Vehicle entry recorded successfully.');
                            redirect('ticket.php?ticket=' . urlencode($ticketNumber));
                        } else {
                            rollback();
                            setFlash('error', 'Failed to update parking space status.');
                        }
                    } else {
                        rollback();
                        setFlash('error', 'Failed to create parking session.');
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
    <div>
        <h1 class="text-2xl font-bold text-white">Vehicle Entry</h1>
        <p class="text-gray-500 text-sm mt-1">Record vehicle entry and generate parking ticket</p>
    </div>
</div>

<!-- Entry Form -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-card rounded-xl border border-custom p-6">
        <h2 class="text-lg font-semibold text-white mb-4">Select Vehicle</h2>
        
        <form method="POST" action="" id="entryForm">
            <div class="mb-6">
                <label for="vehicleSearch" class="block text-sm font-medium text-gray-400 mb-2">Search Vehicle</label>
                <input 
                    type="text" 
                    id="vehicleSearch" 
                    placeholder="Search by plate number or owner name..."
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
            </div>
            
            <div class="mb-6">
                <label for="vehicle_id" class="block text-sm font-medium text-gray-400 mb-2">Select Vehicle *</label>
                <select 
                    id="vehicle_id" 
                    name="vehicle_id" 
                    required
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
                    <option value="">Select a vehicle</option>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <option value="<?php echo $vehicle['id']; ?>" 
                            data-plate="<?php echo htmlspecialchars($vehicle['plate_number']); ?>"
                            data-owner="<?php echo htmlspecialchars($vehicle['owner_name']); ?>"
                            data-type="<?php echo htmlspecialchars($vehicle['vehicle_type']); ?>"
                            <?php echo $preSelectedVehicle === $vehicle['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($vehicle['plate_number']); ?> - <?php echo htmlspecialchars($vehicle['owner_name']); ?> (<?php echo htmlspecialchars($vehicle['vehicle_type']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div id="vehicleInfo" class="hidden mb-6 p-4 bg-[#08090D] rounded-lg">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-gray-500 text-xs">Plate Number</p>
                        <p class="text-white text-sm" id="infoPlate">-</p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-xs">Vehicle Type</p>
                        <p class="text-white text-sm" id="infoType">-</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-gray-500 text-xs">Owner</p>
                        <p class="text-white text-sm" id="infoOwner">-</p>
                    </div>
                </div>
            </div>
            
            <div class="mb-6">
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
            
            <div class="mb-6">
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
            
            <button 
                type="submit" 
                id="submitBtn"
                disabled
                class="w-full py-3 bg-accent text-white font-semibold rounded-lg bg-accent-hover transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
                Generate Ticket
            </button>
        </form>
        
        <div class="mt-4 text-center">
            <a href="../vehicles/create.php" class="text-accent text-sm hover:underline">
                Register new vehicle
            </a>
        </div>
    </div>
    
    <!-- Available Spaces Preview -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h2 class="text-lg font-semibold text-white mb-4">Available Spaces</h2>
        <div id="spacesPreview" class="grid grid-cols-4 gap-3">
            <div class="col-span-4 text-center text-gray-500 py-8">
                <p>Select a zone to view available spaces</p>
            </div>
        </div>
    </div>
</div>

<script>
// Vehicle search
document.getElementById('vehicleSearch').addEventListener('input', function() {
    const search = this.value.toLowerCase();
    const select = document.getElementById('vehicle_id');
    const options = select.options;
    
    for (let i = 1; i < options.length; i++) {
        const text = options[i].text.toLowerCase();
        const plate = options[i].dataset.plate.toLowerCase();
        const owner = options[i].dataset.owner.toLowerCase();
        
        if (text.includes(search) || plate.includes(search) || owner.includes(search)) {
            options[i].style.display = '';
        } else {
            options[i].style.display = 'none';
        }
    }
});

// Vehicle selection
document.getElementById('vehicle_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const vehicleInfo = document.getElementById('vehicleInfo');
    
    if (this.value) {
        document.getElementById('infoPlate').textContent = selectedOption.dataset.plate;
        document.getElementById('infoType').textContent = selectedOption.dataset.type;
        document.getElementById('infoOwner').textContent = selectedOption.dataset.owner;
        vehicleInfo.classList.remove('hidden');
    } else {
        vehicleInfo.classList.add('hidden');
    }
    
    validateForm();
});

// Zone selection
document.getElementById('zoneSelect').addEventListener('change', function() {
    const zoneId = this.value;
    const spaceSelect = document.getElementById('parking_space_id');
    const spacesPreview = document.getElementById('spacesPreview');
    
    if (zoneId) {
        // Fetch available spaces for this zone
        fetch(`../api/get_available_spaces.php?zone_id=${zoneId}`)
            .then(response => response.json())
            .then(data => {
                spaceSelect.innerHTML = '<option value="">Select a space</option>';
                spacesPreview.innerHTML = '';
                
                if (data.spaces && data.spaces.length > 0) {
                    data.spaces.forEach(space => {
                        // Add to select
                        const option = document.createElement('option');
                        option.value = space.id;
                        option.textContent = `${space.space_number} (${space.space_type})`;
                        spaceSelect.appendChild(option);
                        
                        // Add to preview
                        const spaceDiv = document.createElement('div');
                        spaceDiv.className = 'aspect-square rounded-lg bg-green-500/20 border-2 border-green-500/30 flex items-center justify-center cursor-pointer hover:bg-green-500/30 transition-colors';
                        spaceDiv.innerHTML = `<span class="text-green-400 font-semibold text-sm">${space.space_number}</span>`;
                        spaceDiv.onclick = () => {
                            spaceSelect.value = space.id;
                            validateForm();
                        };
                        spacesPreview.appendChild(spaceDiv);
                    });
                    
                    spaceSelect.disabled = false;
                } else {
                    spaceSelect.innerHTML = '<option value="">No available spaces</option>';
                    spaceSelect.disabled = true;
                    spacesPreview.innerHTML = '<div class="col-span-4 text-center text-gray-500 py-8"><p>No available spaces in this zone</p></div>';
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
        spacesPreview.innerHTML = '<div class="col-span-4 text-center text-gray-500 py-8"><p>Select a zone to view available spaces</p></div>';
    }
    
    validateForm();
});

// Space selection
document.getElementById('parking_space_id').addEventListener('change', validateForm);

// Form validation
function validateForm() {
    const vehicleId = document.getElementById('vehicle_id').value;
    const spaceId = document.getElementById('parking_space_id').value;
    const submitBtn = document.getElementById('submitBtn');
    
    submitBtn.disabled = !(vehicleId && spaceId);
}

// Pre-select vehicle if provided
<?php if ($preSelectedVehicle > 0): ?>
document.getElementById('vehicle_id').value = <?php echo $preSelectedVehicle; ?>;
document.getElementById('vehicle_id').dispatchEvent(new Event('change'));
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
