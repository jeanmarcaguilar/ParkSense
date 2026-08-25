<?php
/**
 * ParkSense Dashboard
 */
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

requireLogin();

$pageTitle = 'Dashboard';
$stats = getDashboardStats();
$demand = getParkingDemand($stats['occupancy_percentage']);

// Get recent activity
$recentActivity = fetchAll(
    "SELECT al.*, u.name as user_name FROM activity_logs al 
     LEFT JOIN users u ON al.user_id = u.id 
     ORDER BY al.created_at DESC LIMIT 10"
);

// Get recent notifications
$user = getCurrentUser();
$recentNotifications = fetchAll(
    "SELECT * FROM notifications WHERE user_id = ? OR user_id IS NULL 
     ORDER BY created_at DESC LIMIT 5",
    [$user['id']]
);

// Get zone occupancy
$zoneOccupancy = fetchAll("SELECT * FROM parking_occupancy ORDER BY zone_code");

require_once 'includes/header.php';
?>

<!-- Welcome Header -->
<div class="mb-8 animate-fade-in">
    <div class="bg-gradient-to-r from-accent/10 via-purple-500/10 to-accent/10 rounded-2xl border border-[#1a1d26]/30 p-8 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-accent/20 to-transparent rounded-full -mr-32 -mt-32"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-gradient-to-br from-purple-500/20 to-transparent rounded-full -ml-24 -mb-24"></div>
        <div class="relative">
            <?php $currentUser = getCurrentUser(); ?>
            <h1 class="text-3xl font-bold text-white mb-2">Welcome back, <?php echo htmlspecialchars($currentUser['name']); ?>! 👋</h1>
            <p class="text-gray-400">Here's what's happening with your parking today.</p>
            <div class="flex items-center mt-4 space-x-4">
                <div class="flex items-center text-sm">
                    <span class="w-2 h-2 rounded-full bg-green-400 mr-2 animate-pulse"></span>
                    <span class="text-gray-400">System operational</span>
                </div>
                <div class="flex items-center text-sm">
                    <svg class="w-4 h-4 text-accent mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-gray-400"><?php echo date('l, F j, Y'); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Stats -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 animate-fade-in" style="animation-delay: 0.1s;">
    <!-- Available Spaces -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden group hover:border-green-500/30 transition-all duration-300 hover:shadow-lg hover:shadow-green-500/10 hover-lift">
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-green-500/5 to-transparent rounded-full -mr-16 -mt-16 transition-all duration-500 group-hover:bg-green-500/10"></div>
        <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-br from-green-500/3 to-transparent rounded-full -ml-12 -mb-12"></div>
        <div class="relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Available Spaces</p>
                    <p class="text-3xl font-bold text-white mt-2 tracking-tight"><?php echo $stats['available_spaces']; ?></p>
                    <div class="flex items-center mt-2">
                        <span class="text-green-400 text-xs font-semibold bg-green-500/10 px-2 py-1 rounded-full border border-green-500/20">Live</span>
                    </div>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-green-500/20 to-green-600/10 flex items-center justify-center border border-green-500/20 shadow-lg shadow-green-500/10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-7 h-7 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Occupied Spaces -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden group hover:border-red-500/30 transition-all duration-300 hover:shadow-lg hover:shadow-red-500/10 hover-lift">
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-red-500/5 to-transparent rounded-full -mr-16 -mt-16 transition-all duration-500 group-hover:bg-red-500/10"></div>
        <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-br from-red-500/3 to-transparent rounded-full -ml-12 -mb-12"></div>
        <div class="relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Occupied Spaces</p>
                    <p class="text-3xl font-bold text-white mt-2 tracking-tight"><?php echo $stats['occupied_spaces']; ?></p>
                    <div class="flex items-center mt-2">
                        <span class="text-red-400 text-xs font-semibold bg-red-500/10 px-2 py-1 rounded-full border border-red-500/20">Active</span>
                    </div>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-red-500/20 to-red-600/10 flex items-center justify-center border border-red-500/20 shadow-lg shadow-red-500/10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-7 h-7 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Reserved Spaces -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden group hover:border-yellow-500/30 transition-all duration-300 hover:shadow-lg hover:shadow-yellow-500/10 hover-lift">
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-yellow-500/5 to-transparent rounded-full -mr-16 -mt-16 transition-all duration-500 group-hover:bg-yellow-500/10"></div>
        <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-br from-yellow-500/3 to-transparent rounded-full -ml-12 -mb-12"></div>
        <div class="relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Reserved Spaces</p>
                    <p class="text-3xl font-bold text-white mt-2 tracking-tight"><?php echo $stats['reserved_spaces']; ?></p>
                    <div class="flex items-center mt-2">
                        <span class="text-yellow-400 text-xs font-semibold bg-yellow-500/10 px-2 py-1 rounded-full border border-yellow-500/20">Booked</span>
                    </div>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-yellow-500/20 to-yellow-600/10 flex items-center justify-center border border-yellow-500/20 shadow-lg shadow-yellow-500/10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-7 h-7 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Maintenance Spaces -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden group hover:border-gray-500/30 transition-all duration-300 hover:shadow-lg hover:shadow-gray-500/10 hover-lift">
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-gray-500/5 to-transparent rounded-full -mr-16 -mt-16 transition-all duration-500 group-hover:bg-gray-500/10"></div>
        <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-br from-gray-500/3 to-transparent rounded-full -ml-12 -mb-12"></div>
        <div class="relative">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Maintenance</p>
                    <p class="text-3xl font-bold text-white mt-2 tracking-tight"><?php echo $stats['maintenance_spaces']; ?></p>
                    <div class="flex items-center mt-2">
                        <span class="text-gray-400 text-xs font-semibold bg-gray-500/10 px-2 py-1 rounded-full border border-gray-500/20">Offline</span>
                    </div>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-gray-500/20 to-gray-600/10 flex items-center justify-center border border-gray-500/20 shadow-lg shadow-gray-500/10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Parking Demand & Revenue -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8 animate-fade-in" style="animation-delay: 0.2s;">
    <!-- Parking Demand -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden hover-lift">
        <div class="absolute top-0 right-0 w-40 h-40 bg-gradient-to-br from-accent/5 to-transparent rounded-full -mr-20 -mt-20"></div>
        <div class="relative">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <svg class="w-5 h-5 text-accent mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Parking Demand
                </h3>
                <div class="relative">
                    <span class="px-4 py-2 rounded-full text-sm font-semibold 
                        <?php 
                        echo $demand['color'] === 'green' ? 'bg-green-500/20 text-green-400 border border-green-500/30' : 
                        ($demand['color'] === 'yellow' ? 'bg-yellow-500/20 text-yellow-400 border border-yellow-500/30' : 
                        ($demand['color'] === 'orange' ? 'bg-orange-500/20 text-orange-400 border border-orange-500/30' : 'bg-red-500/20 text-red-400 border border-red-500/30')); 
                        ?>">
                        <?php echo $demand['level']; ?>
                    </span>
                </div>
            </div>
            
            <div class="flex items-center justify-between mb-6">
                <div>
                    <p class="text-5xl font-bold text-white tracking-tight"><?php echo $stats['occupancy_percentage']; ?>%</p>
                    <p class="text-gray-500 text-sm mt-2">Current Occupancy Rate</p>
                </div>
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-accent/20 to-accent/10 flex items-center justify-center border border-accent/20 shadow-lg shadow-accent/10">
                    <svg class="w-8 h-8 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
            
            <div class="relative">
                <div class="w-full bg-[#08090D] rounded-full h-4 overflow-hidden border border-[#1a1d26]/30/50">
                    <div class="h-4 rounded-full transition-all duration-700 ease-out relative overflow-hidden
                        <?php 
                        echo $demand['color'] === 'green' ? 'bg-gradient-to-r from-green-600 to-green-400' : 
                        ($demand['color'] === 'yellow' ? 'bg-gradient-to-r from-yellow-600 to-yellow-400' : 
                        ($demand['color'] === 'orange' ? 'bg-gradient-to-r from-orange-600 to-orange-400' : 'bg-gradient-to-r from-red-600 to-red-400')); 
                        ?>" 
                        style="width: <?php echo $stats['occupancy_percentage']; ?>%">
                        <div class="absolute inset-0 bg-white/20 animate-pulse"></div>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-3 gap-4 mt-8">
                <div class="bg-gradient-to-br from-[#08090D] to-[#0a0b10] rounded-xl p-4 border border-[#1a1d26]/50 hover:border-green-500/30 transition-all duration-300 group">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl font-bold text-green-400"><?php echo $stats['available_spaces']; ?></p>
                            <p class="text-gray-500 text-xs mt-1">Available</p>
                        </div>
                        <div class="w-8 h-8 rounded-lg bg-green-500/20 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-[#08090D] to-[#0a0b10] rounded-xl p-4 border border-[#1a1d26]/50 hover:border-red-500/30 transition-all duration-300 group">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl font-bold text-red-400"><?php echo $stats['occupied_spaces']; ?></p>
                            <p class="text-gray-500 text-xs mt-1">Occupied</p>
                        </div>
                        <div class="w-8 h-8 rounded-lg bg-red-500/20 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-[#08090D] to-[#0a0b10] rounded-xl p-4 border border-[#1a1d26]/50 hover:border-accent/30 transition-all duration-300 group">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl font-bold text-accent"><?php echo $stats['total_spaces']; ?></p>
                            <p class="text-gray-500 text-xs mt-1">Total</p>
                        </div>
                        <div class="w-8 h-8 rounded-lg bg-accent/20 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Today's Revenue -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden hover-lift">
        <div class="absolute top-0 right-0 w-40 h-40 bg-gradient-to-br from-green-500/5 to-transparent rounded-full -mr-20 -mt-20"></div>
        <div class="relative">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <svg class="w-5 h-5 text-green-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Today's Revenue
                </h3>
                <span class="text-xs text-gray-500 bg-[#08090D] px-3 py-1 rounded-full border border-[#1a1d26]/30/50">Real-time</span>
            </div>
            
            <div class="flex items-center justify-between mb-6">
                <div>
                    <p class="text-5xl font-bold text-white tracking-tight"><?php echo formatCurrency($stats['today_revenue']); ?></p>
                    <p class="text-gray-500 text-sm mt-2">Total Collections Today</p>
                </div>
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-green-500/20 to-green-600/10 flex items-center justify-center border border-green-500/20 shadow-lg shadow-green-500/10">
                    <svg class="w-8 h-8 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-gradient-to-br from-[#08090D] to-[#0a0b10] rounded-xl p-5 border border-[#1a1d26]/30/50 hover:border-accent/30 transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-xl bg-accent/20 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        <span class="text-xs text-green-400 font-semibold">+12.5%</span>
                    </div>
                    <p class="text-3xl font-bold text-white"><?php echo $stats['active_sessions']; ?></p>
                    <p class="text-gray-500 text-xs mt-1">Active Sessions</p>
                </div>
                <div class="bg-gradient-to-br from-[#08090D] to-[#0a0b10] rounded-xl p-5 border border-[#1a1d26]/30/50 hover:border-green-500/30 transition-all duration-300 group">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-xl bg-green-500/20 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <span class="text-xs text-green-400 font-semibold">+8.3%</span>
                    </div>
                    <p class="text-3xl font-bold text-white"><?php echo $stats['today_completed']; ?></p>
                    <p class="text-gray-500 text-xs mt-1">Completed Today</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Zone Occupancy & Quick Actions -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8 animate-fade-in" style="animation-delay: 0.3s;">
    <!-- Zone Occupancy -->
    <div class="lg:col-span-2 bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden hover-lift">
        <div class="absolute top-0 right-0 w-40 h-40 bg-gradient-to-br from-purple-500/5 to-transparent rounded-full -mr-20 -mt-20"></div>
        <div class="relative">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <svg class="w-5 h-5 text-purple-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Zone Occupancy
                </h3>
                <a href="admin/zones.php" class="text-accent text-sm hover:underline flex items-center">
                    Manage Zones
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            <div class="space-y-5">
                <?php foreach ($zoneOccupancy as $zone): ?>
                <div class="group">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-lg 
                                <?php 
                                echo $zone['occupancy_percentage'] < 40 ? 'bg-green-500/20' : 
                                ($zone['occupancy_percentage'] < 70 ? 'bg-yellow-500/20' : 
                                ($zone['occupancy_percentage'] < 85 ? 'bg-orange-500/20' : 'bg-red-500/20')); 
                                ?> flex items-center justify-center mr-3">
                                <span class="text-xs font-bold
                                    <?php 
                                    echo $zone['occupancy_percentage'] < 40 ? 'text-green-400' : 
                                    ($zone['occupancy_percentage'] < 70 ? 'text-yellow-400' : 
                                    ($zone['occupancy_percentage'] < 85 ? 'text-orange-400' : 'text-red-400')); 
                                    ?>">
                                    <?php echo strtoupper(substr($zone['zone_code'], 0, 1)); ?>
                                </span>
                            </div>
                            <span class="text-white font-medium group-hover:text-accent transition-colors"><?php echo htmlspecialchars($zone['zone_name']); ?></span>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-gray-500 text-sm"><?php echo $zone['occupied_spaces']; ?>/<?php echo $zone['total_spaces']; ?> spaces</span>
                            <span class="text-white font-semibold bg-[#08090D] px-3 py-1 rounded-lg border border-[#1a1d26]/30/50"><?php echo $zone['occupancy_percentage']; ?>%</span>
                        </div>
                    </div>
                    <div class="relative">
                        <div class="w-full bg-[#08090D] rounded-full h-3 overflow-hidden border border-[#1a1d26]/30/30">
                            <div class="h-3 rounded-full transition-all duration-700 ease-out relative overflow-hidden
                                <?php 
                                echo $zone['occupancy_percentage'] < 40 ? 'bg-gradient-to-r from-green-600 to-green-400' : 
                                ($zone['occupancy_percentage'] < 70 ? 'bg-gradient-to-r from-yellow-600 to-yellow-400' : 
                                ($zone['occupancy_percentage'] < 85 ? 'bg-gradient-to-r from-orange-600 to-orange-400' : 'bg-gradient-to-r from-red-600 to-red-400')); 
                                ?>" 
                                style="width: <?php echo $zone['occupancy_percentage']; ?>%">
                                <div class="absolute inset-0 bg-white/10 animate-pulse"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden hover-lift">
        <div class="absolute top-0 right-0 w-40 h-40 bg-gradient-to-br from-accent/5 to-transparent rounded-full -mr-20 -mt-20"></div>
        <div class="relative">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <svg class="w-5 h-5 text-accent mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Quick Actions
                </h3>
            </div>
            
            <div class="space-y-3">
                <a href="parking/entry.php" class="flex items-center px-4 py-4 bg-gradient-to-r from-accent/10 to-accent/5 hover:from-accent/20 hover:to-accent/10 rounded-xl border border-[#1a1d26]/30 hover:border-accent/40 transition-all duration-300 group">
                    <div class="w-10 h-10 rounded-xl bg-accent/20 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <span class="text-white font-medium group-hover:text-accent transition-colors">Vehicle Entry</span>
                        <p class="text-gray-500 text-xs mt-1">Register new vehicle entry</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 group-hover:text-accent group-hover:translate-x-1 transition-all duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
                
                <a href="parking/exit.php" class="flex items-center px-4 py-4 bg-gradient-to-r from-green-500/10 to-green-500/5 hover:from-green-500/20 hover:to-green-500/10 rounded-xl border border-[#1a1d26]/30 hover:border-green-500/40 transition-all duration-300 group">
                    <div class="w-10 h-10 rounded-xl bg-green-500/20 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <span class="text-white font-medium group-hover:text-green-400 transition-colors">Vehicle Exit</span>
                        <p class="text-gray-500 text-xs mt-1">Process vehicle exit & payment</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 group-hover:text-green-400 group-hover:translate-x-1 transition-all duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
                
                <a href="vehicles/create.php" class="flex items-center px-4 py-4 bg-gradient-to-r from-blue-500/10 to-blue-500/5 hover:from-blue-500/20 hover:to-blue-500/10 rounded-xl border border-[#1a1d26]/30 hover:border-blue-500/40 transition-all duration-300 group">
                    <div class="w-10 h-10 rounded-xl bg-blue-500/20 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <span class="text-white font-medium group-hover:text-blue-400 transition-colors">Register Vehicle</span>
                        <p class="text-gray-500 text-xs mt-1">Add new vehicle to system</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 group-hover:text-blue-400 group-hover:translate-x-1 transition-all duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
                
                <a href="reservations/create.php" class="flex items-center px-4 py-4 bg-gradient-to-r from-yellow-500/10 to-yellow-500/5 hover:from-yellow-500/20 hover:to-yellow-500/10 rounded-xl border border-[#1a1d26]/30 hover:border-yellow-500/40 transition-all duration-300 group">
                    <div class="w-10 h-10 rounded-xl bg-yellow-500/20 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-5 h-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <span class="text-white font-medium group-hover:text-yellow-400 transition-colors">Make Reservation</span>
                        <p class="text-gray-500 text-xs mt-1">Book parking space in advance</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 group-hover:text-yellow-400 group-hover:translate-x-1 transition-all duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
                
                <a href="parking/map.php" class="flex items-center px-4 py-4 bg-gradient-to-r from-purple-500/10 to-purple-500/5 hover:from-purple-500/20 hover:to-purple-500/10 rounded-xl border border-[#1a1d26]/30 hover:border-purple-500/40 transition-all duration-300 group">
                    <div class="w-10 h-10 rounded-xl bg-purple-500/20 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <span class="text-white font-medium group-hover:text-purple-400 transition-colors">View Parking Map</span>
                        <p class="text-gray-500 text-xs mt-1">Visual parking space overview</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 group-hover:text-purple-400 group-hover:translate-x-1 transition-all duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity & Notifications -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 animate-fade-in" style="animation-delay: 0.4s;">
    <!-- Recent Activity -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden hover-lift">
        <div class="absolute top-0 right-0 w-40 h-40 bg-gradient-to-br from-blue-500/5 to-transparent rounded-full -mr-20 -mt-20"></div>
        <div class="relative">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <svg class="w-5 h-5 text-blue-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Recent Activity
                </h3>
                <a href="activity/index.php" class="text-accent text-sm hover:underline flex items-center group">
                    View All
                    <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            <div class="space-y-4">
                <?php if ($recentActivity): ?>
                    <?php foreach ($recentActivity as $activity): ?>
                    <div class="flex items-start p-3 rounded-xl bg-gradient-to-br from-[#08090D]/50 to-[#0a0b10]/50 border border-[#1a1d26]/30 hover:border-accent/30 transition-all duration-300 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-accent/20 to-accent/10 flex items-center justify-center text-accent text-sm font-semibold mr-4 border border-accent/20 group-hover:scale-110 transition-transform duration-300">
                            <?php echo strtoupper(substr($activity['user_name'] ?? 'System', 0, 1)); ?>
                        </div>
                        <div class="flex-1">
                            <p class="text-white text-sm font-medium group-hover:text-accent transition-colors"><?php echo htmlspecialchars($activity['description']); ?></p>
                            <p class="text-gray-500 text-xs mt-1 flex items-center">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <?php echo formatDate($activity['created_at'], 'M d, Y g:i A'); ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-8">
                        <div class="w-12 h-12 rounded-full bg-gray-500/20 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <p class="text-gray-500 text-sm">No recent activity</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Notifications -->
    <div class="bg-card rounded-xl border border-[#1a1d26]/30 p-6 relative overflow-hidden hover-lift">
        <div class="absolute top-0 right-0 w-40 h-40 bg-gradient-to-br from-yellow-500/5 to-transparent rounded-full -mr-20 -mt-20"></div>
        <div class="relative">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <svg class="w-5 h-5 text-yellow-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    Notifications
                </h3>
                <a href="notifications/index.php" class="text-accent text-sm hover:underline flex items-center group">
                    View All
                    <svg class="w-4 h-4 ml-1 group-hover:translate-x-1 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            <div class="space-y-4">
                <?php if ($recentNotifications): ?>
                    <?php foreach ($recentNotifications as $notification): ?>
                    <div class="flex items-start p-3 rounded-xl bg-gradient-to-br from-[#08090D]/50 to-[#0a0b10]/50 border border-[#1a1d26]/30 hover:border-accent/30 transition-all duration-300 group <?php echo $notification['is_read'] ? 'opacity-60' : ''; ?>">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-semibold mr-4 border group-hover:scale-110 transition-transform duration-300
                            <?php 
                            echo $notification['type'] === 'SUCCESS' ? 'bg-gradient-to-br from-green-500/20 to-green-600/10 text-green-400 border-green-500/20' : 
                            ($notification['type'] === 'WARNING' ? 'bg-gradient-to-br from-yellow-500/20 to-yellow-600/10 text-yellow-400 border-yellow-500/20' : 
                            ($notification['type'] === 'ERROR' ? 'bg-gradient-to-br from-red-500/20 to-red-600/10 text-red-400 border-red-500/20' : 'bg-gradient-to-br from-blue-500/20 to-blue-600/10 text-blue-400 border-blue-500/20')); 
                            ?>">
                            <?php 
                            echo $notification['type'] === 'SUCCESS' ? '✓' : 
                            ($notification['type'] === 'WARNING' ? '!' : 
                            ($notification['type'] === 'ERROR' ? '✕' : 'i')); 
                            ?>
                        </div>
                        <div class="flex-1">
                            <p class="text-white text-sm font-medium group-hover:text-accent transition-colors"><?php echo htmlspecialchars($notification['title']); ?></p>
                            <p class="text-gray-500 text-xs mt-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <p class="text-gray-600 text-xs mt-1 flex items-center">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <?php echo formatDate($notification['created_at'], 'M d, Y g:i A'); ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-8">
                        <div class="w-12 h-12 rounded-full bg-gray-500/20 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                        </div>
                        <p class="text-gray-500 text-sm">No notifications</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
