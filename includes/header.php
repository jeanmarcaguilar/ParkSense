<?php
/**
 * ParkSense Header Component
 */
if (!isLoggedIn()) {
    return;
}

$user = getCurrentUser();
$unreadCount = getUnreadNotificationCount($user['id']);
$parkingName = getSetting('parking_name', 'ParkSense');

// Determine base path for navigation
$basePath = '';
$currentDir = dirname($_SERVER['PHP_SELF']);
if (strpos($currentDir, '/parking') !== false || strpos($currentDir, '\\parking') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/admin') !== false || strpos($currentDir, '\\admin') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/vehicles') !== false || strpos($currentDir, '\\vehicles') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/analytics') !== false || strpos($currentDir, '\\analytics') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/reservations') !== false || strpos($currentDir, '\\reservations') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/payments') !== false || strpos($currentDir, '\\payments') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/notifications') !== false || strpos($currentDir, '\\notifications') !== false) {
    $basePath = '../';
} elseif (strpos($currentDir, '/activity') !== false || strpos($currentDir, '\\activity') !== false) {
    $basePath = '../';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo htmlspecialchars($parkingName); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-primary: #08090D;
            --bg-card: #11141B;
            --bg-hover: #1A1E27;
            --border-color: #15171e;
            --text-primary: #E2E8F0;
            --text-secondary: #94A3B8;
            --accent: #06B6D4;
            --accent-hover: #0891B2;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
        }
        
        .bg-card {
            background-color: var(--bg-card);
        }
        
        .bg-hover:hover {
            background-color: var(--bg-hover);
        }
        
        .border-custom {
            border-color: var(--border-color);
        }
        
        .border-subtle {
            border-color: #1a1d26;
        }
        
        .text-accent {
            color: var(--accent);
        }
        
        .bg-accent {
            background-color: var(--accent);
        }
        
        .bg-accent-hover:hover {
            background-color: var(--accent-hover);
        }
        
        .scrollbar-thin::-webkit-scrollbar {
            width: 6px;
        }
        
        .scrollbar-thin::-webkit-scrollbar-track {
            background: var(--bg-primary);
        }
        
        .scrollbar-thin::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 3px;
        }
        
        .scrollbar-thin::-webkit-scrollbar-thumb:hover {
            background: var(--accent);
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
        }
        
        /* Enhanced animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 0 5px rgba(6, 182, 212, 0.2); }
            50% { box-shadow: 0 0 20px rgba(6, 182, 212, 0.4); }
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        
        .animate-pulse-glow {
            animation: pulse-glow 2s ease-in-out infinite;
        }
        
        .animate-slide-in {
            animation: slideIn 0.3s ease-out forwards;
        }
        
        /* Enhanced hover effects */
        .hover-lift {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
        }
        
        /* Gradient backgrounds */
        .gradient-border {
            position: relative;
            background: linear-gradient(135deg, var(--bg-card), var(--bg-hover));
        }
        
        .gradient-border::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1px;
            background: linear-gradient(135deg, var(--border-color), var(--accent), var(--border-color));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0.5;
            transition: opacity 0.3s ease;
        }
        
        .gradient-border:hover::before {
            opacity: 1;
        }
        
        /* Glassmorphism effect */
        .glass-effect {
            background: rgba(17, 20, 27, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        
        /* Smooth animations */
        * {
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }
        
        /* Enhanced card styling */
        .card-enhanced {
            background: linear-gradient(135deg, var(--bg-card) 0%, var(--bg-hover) 100%);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }
        
        /* Custom scrollbar for cards */
        .custom-scroll::-webkit-scrollbar {
            width: 4px;
        }
        
        .custom-scroll::-webkit-scrollbar-track {
            background: var(--bg-primary);
            border-radius: 2px;
        }
        
        .custom-scroll::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 2px;
        }
        
        .custom-scroll::-webkit-scrollbar-thumb:hover {
            background: var(--accent);
        }
    </style>
</head>
<body class="flex">
    <!-- Sidebar -->
    <aside class="no-print fixed left-0 top-0 h-full w-64 bg-gradient-to-b from-[#11141B] via-[#0e1015] to-[#0d0f14] border-r border-[#1a1d26] flex flex-col z-50 transition-transform duration-300" id="sidebar">
        <!-- Logo -->
        <div class="p-6 border-b border-[#1a1d26] relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-accent/15 to-transparent rounded-full -mr-16 -mt-16"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-br from-purple-500/10 to-transparent rounded-full -ml-12 -mb-12"></div>
            <div class="relative">
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-accent to-accent/60 flex items-center justify-center mr-3 shadow-lg shadow-accent/20 animate-pulse-glow">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-white">ParkSense</h1>
                        <p class="text-xs text-gray-500 mt-0.5">Intelligent Parking</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto scrollbar-thin p-4">
            <ul class="space-y-1">
                <li>
                    <a href="<?php echo $basePath; ?>dashboard.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Dashboard</span>
                        <?php if (basename($_SERVER['PHP_SELF']) == 'dashboard.php'): ?>
                        <div class="ml-auto w-1.5 h-1.5 rounded-full bg-accent animate-pulse"></div>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>parking/map.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'parking/') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'parking/') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Parking</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>vehicles/index.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'vehicles/') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'vehicles/') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Vehicles</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>parking/sessions.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo basename($_SERVER['PHP_SELF']) == 'sessions.php' ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo basename($_SERVER['PHP_SELF']) == 'sessions.php' ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Sessions</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>reservations/index.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'reservations/') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'reservations/') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Reservations</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>payments/index.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'payments/') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'payments/') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Payments</span>
                    </a>
                </li>
                
                <?php if (hasAdminAccess()): ?>
                <li class="pt-4 pb-2">
                    <span class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Analytics</span>
                </li>
                <li>
                    <a href="<?php echo $basePath; ?>analytics/index.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'analytics/') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'analytics/') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Analytics</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (isAdmin()): ?>
                <li class="pt-4 pb-2">
                    <span class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Administration</span>
                </li>
                <li>
                    <a href="<?php echo $basePath; ?>admin/users.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'admin/users.php') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/users.php') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Users</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (hasAdminAccess()): ?>
                <li>
                    <a href="<?php echo $basePath; ?>admin/zones.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'admin/zones.php') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/zones.php') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Zones</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>admin/spaces.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'admin/spaces.php') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/spaces.php') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Spaces</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>admin/rates.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'admin/rates.php') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/rates.php') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Rates</span>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>admin/settings.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'admin/settings.php') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/settings.php') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Settings</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="pt-4 pb-2">
                    <span class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">System</span>
                </li>
                <li>
                    <a href="<?php echo $basePath; ?>notifications/index.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'notifications/') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'notifications/') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Notifications</span>
                        <?php if ($unreadCount > 0): ?>
                        <span class="ml-auto bg-gradient-to-r from-red-500 to-red-600 text-white text-xs px-2 py-0.5 rounded-full font-semibold shadow-lg shadow-red-500/30"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li>
                    <a href="<?php echo $basePath; ?>activity/index.php" class="flex items-center px-4 py-3 rounded-xl transition-all duration-300 group <?php echo strpos($_SERVER['PHP_SELF'], 'activity/') !== false ? 'bg-gradient-to-r from-accent/15 to-accent/5 text-accent border-l-2 border-accent shadow-lg shadow-accent/10' : 'text-gray-400 hover:bg-gradient-to-r hover:from-gray-500/5 hover:to-transparent hover:text-white'; ?>">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3 <?php echo strpos($_SERVER['PHP_SELF'], 'activity/') !== false ? 'bg-accent/20' : 'bg-gray-500/10 group-hover:bg-gray-500/20'; ?> transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <span class="font-medium">Activity</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <!-- User Info -->
        <div class="p-4 border-t border-[#1a1d26]">
            <div class="bg-gradient-to-r from-accent/10 to-purple-500/10 rounded-xl p-4 border border-[#1a1d26]">
                <div class="flex items-center">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-accent to-accent/60 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-accent/20">
                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                    <div class="ml-3 flex-1">
                        <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($user['name']); ?></p>
                        <p class="text-xs text-gray-400 mt-0.5"><?php echo htmlspecialchars($user['role']); ?></p>
                    </div>
                    <a href="<?php echo $basePath; ?>logout.php" class="w-10 h-10 rounded-xl bg-red-500/20 flex items-center justify-center text-red-400 hover:bg-red-500/30 hover:text-red-300 transition-all duration-300 group" title="Logout">
                        <svg class="w-5 h-5 group-hover:rotate-180 transition-transform duration-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </aside>
    
    <!-- Main Content -->
    <div class="flex-1 ml-64">
        <!-- Top Navigation -->
        <header class="no-print sticky top-0 z-40 bg-gradient-to-r from-[#11141B] to-[#0d0f14] border-b border-[#1a1d26] backdrop-blur-xl bg-opacity-90">
            <div class="flex items-center justify-between px-6 py-4">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="lg:hidden text-gray-400 hover:text-white transition-colors p-2 rounded-lg hover:bg-gray-500/20">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <div class="flex items-center ml-4">
                        <div class="w-1 h-8 bg-gradient-to-b from-accent to-purple-500 rounded-full mr-3"></div>
                        <div>
                            <h2 class="text-xl font-bold text-white"><?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?></h2>
                            <p class="text-xs text-gray-500">Last updated: <?php echo date('g:i A'); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <!-- Quick Search -->
                    <div class="hidden md:flex items-center bg-[#08090D] rounded-xl px-4 py-2.5 border border-[#1a1d26]/50 focus-within:border-accent/50 focus-within:ring-2 focus-within:ring-accent/20 transition-all duration-300">
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" placeholder="Search anything..." class="bg-transparent border-none outline-none text-sm text-gray-300 ml-2 w-48 placeholder-gray-600">
                        <kbd class="hidden sm:inline-block px-2 py-0.5 text-xs text-gray-600 bg-[#11141B] rounded border border-[#1a1d26]/30">⌘K</kbd>
                    </div>
                    
                    <!-- Quick Actions Dropdown -->
                    <div class="relative group">
                        <button class="w-10 h-10 rounded-xl bg-gradient-to-br from-accent/20 to-accent/10 flex items-center justify-center text-accent border border-[#1a1d26]/30 hover:from-accent/30 hover:to-accent/20 transition-all duration-300">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Notifications -->
                    <a href="<?php echo $basePath; ?>notifications/index.php" class="relative w-10 h-10 rounded-xl bg-gradient-to-br from-purple-500/20 to-purple-600/10 flex items-center justify-center text-purple-400 border border-[#1a1d26]/30 hover:from-purple-500/30 hover:to-purple-600/20 transition-all duration-300 group">
                        <svg class="w-5 h-5 group-hover:animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                        <?php if ($unreadCount > 0): ?>
                        <span class="absolute -top-1 -right-1 w-5 h-5 bg-gradient-to-r from-red-500 to-red-600 rounded-full text-xs text-white flex items-center justify-center font-semibold shadow-lg shadow-red-500/30 animate-bounce"><?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <!-- Profile -->
                    <div class="relative group">
                        <button class="flex items-center space-x-3 bg-gradient-to-r from-accent/10 to-purple-500/10 rounded-xl px-3 py-2 border border-[#1a1d26]/30 hover:from-accent/20 hover:to-purple-500/20 transition-all duration-300">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-accent to-accent/60 flex items-center justify-center text-white font-bold text-sm shadow-lg shadow-accent/20">
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            </div>
                            <div class="hidden md:block text-left">
                                <p class="text-sm font-medium text-white"><?php echo htmlspecialchars($user['name']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($user['role']); ?></p>
                            </div>
                            <svg class="w-4 h-4 text-gray-500 group-hover:text-accent transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Page Content -->
        <main class="p-6">
            <?php
            $flash = getFlash();
            if ($flash):
            ?>
            <div class="mb-6 p-4 rounded-lg <?php echo $flash['type'] === 'success' ? 'bg-green-500/10 border border-green-500/20 text-green-400' : ($flash['type'] === 'error' ? 'bg-red-500/10 border border-red-500/20 text-red-400' : 'bg-blue-500/10 border border-blue-500/20 text-blue-400'); ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
            <?php endif; ?>
