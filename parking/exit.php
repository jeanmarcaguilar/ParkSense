<?php
/**
 * ParkSense Parking Exit
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$pageTitle = 'Vehicle Exit';

// Get pre-filled ticket if provided
$preFilledTicket = sanitize($_GET['ticket'] ?? '');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticketNumber = sanitize($_POST['ticket_number'] ?? '');
    $paymentMethod = sanitize($_POST['payment_method'] ?? '');
    
    if (empty($ticketNumber) || empty($paymentMethod)) {
        setFlash('error', 'Please fill in all required fields.');
    } else {
        // Find active session
        $session = fetchOne(
            "SELECT ps.*, v.plate_number, v.vehicle_type, pks.space_number, pz.name as zone_name
             FROM parking_sessions ps
             LEFT JOIN vehicles v ON ps.vehicle_id = v.id
             LEFT JOIN parking_spaces pks ON ps.parking_space_id = pks.id
             LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
             WHERE ps.ticket_number = ? AND ps.status = 'ACTIVE'",
            [$ticketNumber]
        );
        
        if (!$session) {
            setFlash('error', 'Active session not found for this ticket number.');
        } else {
            // Calculate fee
            $exitTime = date('Y-m-d H:i:s');
            $fee = calculateParkingFee($session['entry_time'], $exitTime, $session['vehicle_type']);
            
            // Calculate duration
            $entry = new DateTime($session['entry_time']);
            $exit = new DateTime($exitTime);
            $interval = $entry->diff($exit);
            $durationMinutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;
            
            beginTransaction();
            
            // Update session
            $updateSession = execute(
                "UPDATE parking_sessions SET exit_time = ?, duration_minutes = ?, total_fee = ?, status = 'COMPLETED' WHERE id = ?",
                [$exitTime, $durationMinutes, $fee, $session['id']]
            );
            
            if ($updateSession) {
                // Create payment
                $createPayment = execute(
                    "INSERT INTO payments (parking_session_id, amount, payment_method, payment_status, paid_at) VALUES (?, ?, ?, 'PAID', NOW())",
                    [$session['id'], $fee, $paymentMethod]
                );
                
                if ($createPayment) {
                    // Update space status
                    $updateSpace = execute(
                        "UPDATE parking_spaces SET status = 'AVAILABLE' WHERE id = ?",
                        [$session['parking_space_id']]
                    );
                    
                    if ($updateSpace) {
                        commit();
                        logActivity($_SESSION['user_id'], 'PARKING_EXIT', "Completed parking session $ticketNumber. Fee: ₱$fee");
                        setFlash('success', 'Vehicle exit processed successfully.');
                        
                        // Redirect to receipt
                        redirect('receipt.php?ticket=' . urlencode($ticketNumber));
                    } else {
                        rollback();
                        setFlash('error', 'Failed to update parking space status.');
                    }
                } else {
                    rollback();
                    setFlash('error', 'Failed to create payment record.');
                }
            } else {
                rollback();
                setFlash('error', 'Failed to update parking session.');
            }
        }
    }
}

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Vehicle Exit</h1>
        <p class="text-gray-500 text-sm mt-1">Process vehicle exit and calculate parking fee</p>
    </div>
</div>

<!-- Exit Form -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-card rounded-xl border border-custom p-6">
        <h2 class="text-lg font-semibold text-white mb-4">Process Exit</h2>
        
        <form method="POST" action="" id="exitForm">
            <div class="mb-6">
                <label for="ticket_number" class="block text-sm font-medium text-gray-400 mb-2">Ticket Number *</label>
                <input 
                    type="text" 
                    id="ticket_number" 
                    name="ticket_number" 
                    required
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors uppercase"
                    placeholder="e.g., PS-2026-0001"
                    value="<?php echo htmlspecialchars($preFilledTicket); ?>"
                >
            </div>
            
            <button 
                type="button" 
                id="lookupBtn"
                onclick="lookupTicket()"
                class="w-full py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors mb-6"
            >
                <span class="flex items-center justify-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    Lookup Ticket
                </span>
            </button>
            
            <div id="sessionInfo" class="hidden mb-6 p-4 bg-[#08090D] rounded-lg">
                <h3 class="text-white font-medium mb-3">Session Details</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-gray-500 text-xs">Plate Number</p>
                        <p class="text-white text-sm" id="infoPlate">-</p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-xs">Vehicle Type</p>
                        <p class="text-white text-sm" id="infoType">-</p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-xs">Parking Space</p>
                        <p class="text-white text-sm" id="infoSpace">-</p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-xs">Zone</p>
                        <p class="text-white text-sm" id="infoZone">-</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-gray-500 text-xs">Entry Time</p>
                        <p class="text-white text-sm" id="infoEntry">-</p>
                    </div>
                </div>
            </div>
            
            <div id="feeInfo" class="hidden mb-6 p-4 bg-accent/10 rounded-lg border border-accent/20">
                <h3 class="text-white font-medium mb-3">Fee Calculation</h3>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-400 text-sm">Duration:</span>
                        <span class="text-white text-sm" id="infoDuration">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400 text-sm">Base Rate:</span>
                        <span class="text-white text-sm" id="infoBaseRate">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400 text-sm">Additional Hours:</span>
                        <span class="text-white text-sm" id="infoAdditionalHours">-</span>
                    </div>
                    <div class="border-t border-custom pt-2 mt-2">
                        <div class="flex justify-between">
                            <span class="text-white font-medium">Total Fee:</span>
                            <span class="text-accent font-bold text-xl" id="infoTotalFee">-</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div id="paymentSection" class="hidden mb-6">
                <label for="payment_method" class="block text-sm font-medium text-gray-400 mb-2">Payment Method *</label>
                <select 
                    id="payment_method" 
                    name="payment_method" 
                    required
                    class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors"
                >
                    <option value="">Select payment method</option>
                    <option value="CASH">Cash</option>
                    <option value="GCASH">GCash</option>
                    <option value="CARD">Card</option>
                </select>
            </div>
            
            <button 
                type="submit" 
                id="submitBtn"
                disabled
                class="w-full py-3 bg-accent text-white font-semibold rounded-lg bg-accent-hover transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
                Process Payment & Exit
            </button>
        </form>
    </div>
    
    <!-- Quick Help -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h2 class="text-lg font-semibold text-white mb-4">Quick Help</h2>
        
        <div class="space-y-4">
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-accent/20 flex items-center justify-center text-accent text-xs font-semibold mr-3 flex-shrink-0">1</div>
                <div>
                    <p class="text-white text-sm font-medium">Enter Ticket Number</p>
                    <p class="text-gray-500 text-xs">Enter the ticket number from the parking ticket</p>
                </div>
            </div>
            
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-accent/20 flex items-center justify-center text-accent text-xs font-semibold mr-3 flex-shrink-0">2</div>
                <div>
                    <p class="text-white text-sm font-medium">Lookup Session</p>
                    <p class="text-gray-500 text-xs">Click lookup to view session details and calculate fee</p>
                </div>
            </div>
            
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-accent/20 flex items-center justify-center text-accent text-xs font-semibold mr-3 flex-shrink-0">3</div>
                <div>
                    <p class="text-white text-sm font-medium">Select Payment</p>
                    <p class="text-gray-500 text-xs">Choose the payment method for the parking fee</p>
                </div>
            </div>
            
            <div class="flex items-start">
                <div class="w-8 h-8 rounded-full bg-accent/20 flex items-center justify-center text-accent text-xs font-semibold mr-3 flex-shrink-0">4</div>
                <div>
                    <p class="text-white text-sm font-medium">Complete Exit</p>
                    <p class="text-gray-500 text-xs">Process payment and generate receipt</p>
                </div>
            </div>
        </div>
        
        <div class="mt-6 p-4 bg-[#08090D] rounded-lg">
            <h3 class="text-white font-medium mb-2">Fee Calculation</h3>
            <p class="text-gray-500 text-xs">Vehicles that exit within the grace period are not charged. After the grace period, the base rate plus additional hourly charges apply.</p>
        </div>
    </div>
</div>

<script>
let currentSession = null;

function lookupTicket() {
    const ticketNumber = document.getElementById('ticket_number').value.trim();
    
    if (!ticketNumber) {
        alert('Please enter a ticket number');
        return;
    }
    
    // Show loading state
    document.getElementById('lookupBtn').disabled = true;
    document.getElementById('lookupBtn').innerHTML = '<span class="flex items-center justify-center">Loading...</span>';
    
    fetch(`../api/lookup_ticket.php?ticket=${encodeURIComponent(ticketNumber)}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('lookupBtn').disabled = false;
            document.getElementById('lookupBtn').innerHTML = '<span class="flex items-center justify-center"><svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>Lookup Ticket</span>';
            
            if (data.success) {
                currentSession = data.session;
                
                // Show session info
                document.getElementById('sessionInfo').classList.remove('hidden');
                document.getElementById('infoPlate').textContent = data.session.plate_number;
                document.getElementById('infoType').textContent = data.session.vehicle_type;
                document.getElementById('infoSpace').textContent = data.session.space_number;
                document.getElementById('infoZone').textContent = data.session.zone_name;
                document.getElementById('infoEntry').textContent = data.session.entry_time;
                
                // Show fee info
                document.getElementById('feeInfo').classList.remove('hidden');
                document.getElementById('infoDuration').textContent = data.fee.duration;
                document.getElementById('infoBaseRate').textContent = '₱' + data.fee.base_rate;
                document.getElementById('infoAdditionalHours').textContent = data.fee.additional_hours + 'h × ₱' + data.fee.hourly_rate;
                document.getElementById('infoTotalFee').textContent = '₱' + data.fee.total;
                
                // Show payment section
                document.getElementById('paymentSection').classList.remove('hidden');
                
                // Enable submit
                document.getElementById('submitBtn').disabled = false;
            } else {
                alert(data.message || 'Ticket not found');
                document.getElementById('sessionInfo').classList.add('hidden');
                document.getElementById('feeInfo').classList.add('hidden');
                document.getElementById('paymentSection').classList.add('hidden');
                document.getElementById('submitBtn').disabled = true;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('lookupBtn').disabled = false;
            document.getElementById('lookupBtn').innerHTML = '<span class="flex items-center justify-center"><svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>Lookup Ticket</span>';
            alert('Error looking up ticket');
        });
}

// Auto-lookup if ticket is pre-filled
<?php if ($preFilledTicket): ?>
document.addEventListener('DOMContentLoaded', function() {
    lookupTicket();
});
<?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>
