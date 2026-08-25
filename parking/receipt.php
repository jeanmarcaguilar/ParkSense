<?php
/**
 * ParkSense Parking Receipt
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$ticketNumber = sanitize($_GET['ticket'] ?? '');

if (empty($ticketNumber)) {
    setFlash('error', 'Invalid ticket number.');
    redirect('dashboard.php');
}

$session = fetchOne(
    "SELECT ps.*, v.plate_number, v.vehicle_type, v.brand, v.model, v.color, v.owner_name,
     pks.space_number, pz.name as zone_name, pz.code as zone_code,
     p.amount as payment_amount, p.payment_method, p.payment_status, p.paid_at
     FROM parking_sessions ps
     LEFT JOIN vehicles v ON ps.vehicle_id = v.id
     LEFT JOIN parking_spaces pks ON ps.parking_space_id = pks.id
     LEFT JOIN parking_zones pz ON pks.parking_zone_id = pz.id
     LEFT JOIN payments p ON ps.id = p.parking_session_id
     WHERE ps.ticket_number = ?",
    [$ticketNumber]
);

if (!$session) {
    setFlash('error', 'Receipt not found.');
    redirect('dashboard.php');
}

$pageTitle = 'Parking Receipt';

require_once '../includes/header.php';
?>

<!-- Receipt Page -->
<div class="flex items-center justify-center min-h-[calc(100vh-200px)]">
    <div class="bg-card rounded-xl border border-custom p-8 max-w-md w-full" id="receiptCard">
        <!-- Header -->
        <div class="text-center mb-6">
            <h1 class="text-3xl font-bold text-accent">ParkSense</h1>
            <p class="text-gray-500 text-sm mt-1">Parking Receipt</p>
        </div>
        
        <!-- Receipt Info -->
        <div class="border-t border-b border-custom py-6 mb-6">
            <div class="text-center mb-4">
                <p class="text-gray-500 text-xs uppercase tracking-wider">Ticket Number</p>
                <p class="text-2xl font-bold text-white mt-1"><?php echo htmlspecialchars($session['ticket_number']); ?></p>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-gray-500 text-xs">Plate Number</p>
                    <p class="text-white font-medium"><?php echo htmlspecialchars($session['plate_number']); ?></p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs">Vehicle Type</p>
                    <p class="text-white font-medium"><?php echo htmlspecialchars($session['vehicle_type']); ?></p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs">Parking Space</p>
                    <p class="text-white font-medium"><?php echo htmlspecialchars($session['space_number']); ?></p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs">Zone</p>
                    <p class="text-white font-medium"><?php echo htmlspecialchars($session['zone_name']); ?></p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs">Entry Time</p>
                    <p class="text-white text-sm"><?php echo formatDate($session['entry_time'], 'M d, Y g:i A'); ?></p>
                </div>
                <div>
                    <p class="text-gray-500 text-xs">Exit Time</p>
                    <p class="text-white text-sm"><?php echo formatDate($session['exit_time'], 'M d, Y g:i A'); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Fee Summary -->
        <div class="bg-[#08090D] rounded-lg p-4 mb-6">
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-400 text-sm">Duration:</span>
                    <span class="text-white text-sm"><?php echo formatDuration($session['duration_minutes'] ?? 0); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400 text-sm">Payment Method:</span>
                    <span class="text-white text-sm"><?php echo htmlspecialchars($session['payment_method']); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400 text-sm">Payment Status:</span>
                    <span class="text-green-400 text-sm font-medium"><?php echo htmlspecialchars($session['payment_status']); ?></span>
                </div>
                <div class="border-t border-custom pt-2 mt-2">
                    <div class="flex justify-between">
                        <span class="text-white font-medium">Total Paid:</span>
                        <span class="text-accent font-bold text-xl"><?php echo formatCurrency($session['payment_amount'] ?? 0); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Vehicle Info -->
        <div class="bg-[#08090D] rounded-lg p-4 mb-6">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-accent/20 flex items-center justify-center text-accent font-semibold mr-3">
                    <?php echo strtoupper(substr($session['plate_number'], 0, 1)); ?>
                </div>
                <div>
                    <p class="text-white font-medium"><?php echo htmlspecialchars($session['brand'] . ' ' . $session['model']); ?></p>
                    <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($session['color']); ?> • <?php echo htmlspecialchars($session['owner_name']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="flex space-x-3 no-print">
            <button onclick="window.print()" class="flex-1 py-3 bg-accent text-white rounded-lg bg-accent-hover transition-colors">
                <span class="flex items-center justify-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    Print Receipt
                </span>
            </button>
            <a href="exit.php" class="flex-1 py-3 bg-[#08090D] border border-custom text-white rounded-lg hover:bg-[#1A1E27] transition-colors text-center">
                New Exit
            </a>
        </div>
        
        <!-- Footer -->
        <div class="mt-6 text-center text-gray-500 text-xs no-print">
            <p>Paid at: <?php echo formatDate($session['paid_at'], 'M d, Y g:i A'); ?></p>
            <p class="mt-1">Thank you for parking with ParkSense</p>
        </div>
    </div>
</div>

<style>
@media print {
    body {
        background: white;
    }
    
    #receiptCard {
        border: 2px solid #000;
        box-shadow: none;
        max-width: 100%;
    }
    
    .text-accent {
        color: #000 !important;
    }
    
    .text-white {
        color: #000 !important;
    }
    
    .text-gray-500 {
        color: #666 !important;
    }
    
    .text-gray-400 {
        color: #888 !important;
    }
    
    .bg-card {
        background: white !important;
    }
    
    .bg-[#08090D] {
        background: #f5f5f5 !important;
    }
    
    .border-custom {
        border-color: #000 !important;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
