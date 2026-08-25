<?php
/**
 * ParkSense Analytics
 */
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdminAccess();

$pageTitle = 'Analytics';

// Get date range (default to last 30 days)
$days = (int)($_GET['days'] ?? 30);
$startDate = date('Y-m-d', strtotime("-$days days"));
$endDate = date('Y-m-d');

// Daily revenue data
$dailyRevenue = fetchAll(
    "SELECT DATE(paid_at) as date, SUM(amount) as total 
     FROM payments 
     WHERE payment_status = 'PAID' 
     AND DATE(paid_at) BETWEEN ? AND ?
     GROUP BY DATE(paid_at) 
     ORDER BY date ASC",
    [$startDate, $endDate]
);

// Vehicle type distribution
$vehicleDistribution = fetchAll(
    "SELECT v.vehicle_type, COUNT(*) as count 
     FROM vehicles v 
     GROUP BY v.vehicle_type 
     ORDER BY count DESC"
);

// Peak hours
$peakHours = fetchAll(
    "SELECT HOUR(entry_time) as hour, COUNT(*) as count 
     FROM parking_sessions 
     WHERE entry_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
     GROUP BY HOUR(entry_time) 
     ORDER BY count DESC 
     LIMIT 8"
);

// Average duration
$avgDuration = fetchOne(
    "SELECT AVG(duration_minutes) as avg_duration 
     FROM parking_sessions 
     WHERE status = 'COMPLETED' 
     AND exit_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
);

// Completed sessions by date
$sessionsByDate = fetchAll(
    "SELECT DATE(updated_at) as date, COUNT(*) as count 
     FROM parking_sessions 
     WHERE status = 'COMPLETED' 
     AND DATE(updated_at) BETWEEN ? AND ?
     GROUP BY DATE(updated_at) 
     ORDER BY date ASC",
    [$startDate, $endDate]
);

// Weekly revenue
$weeklyRevenue = fetchAll(
    "SELECT YEARWEEK(paid_at) as week, SUM(amount) as total 
     FROM payments 
     WHERE payment_status = 'PAID' 
     AND paid_at >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
     GROUP BY YEARWEEK(paid_at) 
     ORDER BY week ASC"
);

require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Analytics</h1>
        <p class="text-gray-500 text-sm mt-1">Parking statistics and insights</p>
    </div>
    <select id="daysSelect" onchange="changeDateRange()" class="px-4 py-2 bg-[#08090D] border border-custom rounded-lg text-white focus:outline-none focus:border-[#06B6D4] transition-colors">
        <option value="7" <?php echo $days === 7 ? 'selected' : ''; ?>>Last 7 Days</option>
        <option value="30" <?php echo $days === 30 ? 'selected' : ''; ?>>Last 30 Days</option>
        <option value="90" <?php echo $days === 90 ? 'selected' : ''; ?>>Last 90 Days</option>
    </select>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
    <div class="bg-card rounded-xl border border-custom p-6">
        <p class="text-gray-500 text-sm">Total Revenue</p>
        <p class="text-2xl font-bold text-white mt-2">
            <?php 
            $totalRevenue = array_sum(array_column($dailyRevenue, 'total'));
            echo formatCurrency($totalRevenue);
            ?>
        </p>
        <p class="text-gray-500 text-xs mt-1">Last <?php echo $days; ?> days</p>
    </div>
    
    <div class="bg-card rounded-xl border border-custom p-6">
        <p class="text-gray-500 text-sm">Completed Sessions</p>
        <p class="text-2xl font-bold text-white mt-2">
            <?php 
            $totalSessions = array_sum(array_column($sessionsByDate, 'count'));
            echo $totalSessions;
            ?>
        </p>
        <p class="text-gray-500 text-xs mt-1">Last <?php echo $days; ?> days</p>
    </div>
    
    <div class="bg-card rounded-xl border border-custom p-6">
        <p class="text-gray-500 text-sm">Average Duration</p>
        <p class="text-2xl font-bold text-white mt-2">
            <?php echo formatDuration(round($avgDuration['avg_duration'] ?? 0)); ?>
        </p>
        <p class="text-gray-500 text-xs mt-1">Per session</p>
    </div>
    
    <div class="bg-card rounded-xl border border-custom p-6">
        <p class="text-gray-500 text-sm">Total Vehicles</p>
        <p class="text-2xl font-bold text-white mt-2">
            <?php 
            $totalVehicles = array_sum(array_column($vehicleDistribution, 'count'));
            echo $totalVehicles;
            ?>
        </p>
        <p class="text-gray-500 text-xs mt-1">Registered</p>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Daily Revenue Chart -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Daily Revenue</h3>
        <canvas id="revenueChart" height="200"></canvas>
    </div>
    
    <!-- Sessions Chart -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Completed Sessions</h3>
        <canvas id="sessionsChart" height="200"></canvas>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Vehicle Distribution -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Vehicle Type Distribution</h3>
        <canvas id="vehicleChart" height="200"></canvas>
    </div>
    
    <!-- Peak Hours -->
    <div class="bg-card rounded-xl border border-custom p-6">
        <h3 class="text-lg font-semibold text-white mb-4">Peak Parking Hours</h3>
        <canvas id="peakHoursChart" height="200"></canvas>
    </div>
</div>

<!-- Weekly Revenue -->
<div class="bg-card rounded-xl border border-custom p-6">
    <h3 class="text-lg font-semibold text-white mb-4">Weekly Revenue Trend</h3>
    <canvas id="weeklyChart" height="150"></canvas>
</div>

<script>
// Daily Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueData = <?php echo json_encode(array_column($dailyRevenue, 'total')); ?>;
const revenueLabels = <?php echo json_encode(array_column($dailyRevenue, 'date')); ?>;

new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: revenueLabels,
        datasets: [{
            label: 'Revenue (₱)',
            data: revenueData,
            borderColor: '#06B6D4',
            backgroundColor: 'rgba(6, 182, 212, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            },
            x: {
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            }
        }
    }
});

// Sessions Chart
const sessionsCtx = document.getElementById('sessionsChart').getContext('2d');
const sessionsData = <?php echo json_encode(array_column($sessionsByDate, 'count')); ?>;
const sessionsLabels = <?php echo json_encode(array_column($sessionsByDate, 'date')); ?>;

new Chart(sessionsCtx, {
    type: 'bar',
    data: {
        labels: sessionsLabels,
        datasets: [{
            label: 'Sessions',
            data: sessionsData,
            backgroundColor: '#06B6D4'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            },
            x: {
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            }
        }
    }
});

// Vehicle Distribution Chart
const vehicleCtx = document.getElementById('vehicleChart').getContext('2d');
const vehicleData = <?php echo json_encode(array_column($vehicleDistribution, 'count')); ?>;
const vehicleLabels = <?php echo json_encode(array_column($vehicleDistribution, 'vehicle_type')); ?>;

new Chart(vehicleCtx, {
    type: 'doughnut',
    data: {
        labels: vehicleLabels,
        datasets: [{
            data: vehicleData,
            backgroundColor: [
                '#06B6D4',
                '#10B981',
                '#F59E0B',
                '#EF4444',
                '#8B5CF6'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: '#94A3B8'
                }
            }
        }
    }
});

// Peak Hours Chart
const peakCtx = document.getElementById('peakHoursChart').getContext('2d');
const peakData = <?php echo json_encode(array_column($peakHours, 'count')); ?>;
const peakLabels = <?php echo json_encode(array_map(function($h) { return $h . ':00'; }, array_column($peakHours, 'hour'))); ?>;

new Chart(peakCtx, {
    type: 'bar',
    data: {
        labels: peakLabels,
        datasets: [{
            label: 'Entries',
            data: peakData,
            backgroundColor: '#10B981'
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            },
            y: {
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            }
        }
    }
});

// Weekly Revenue Chart
const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
const weeklyData = <?php echo json_encode(array_column($weeklyRevenue, 'total')); ?>;
const weeklyLabels = <?php echo json_encode(array_map(function($w) { return 'Week ' . substr($w, -2); }, array_column($weeklyRevenue, 'week'))); ?>;

new Chart(weeklyCtx, {
    type: 'line',
    data: {
        labels: weeklyLabels,
        datasets: [{
            label: 'Weekly Revenue (₱)',
            data: weeklyData,
            borderColor: '#F59E0B',
            backgroundColor: 'rgba(245, 158, 11, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            },
            x: {
                ticks: {
                    color: '#94A3B8'
                },
                grid: {
                    color: '#242936'
                }
            }
        }
    }
});

function changeDateRange() {
    const days = document.getElementById('daysSelect').value;
    window.location.href = `index.php?days=${days}`;
}
</script>

<?php require_once '../includes/footer.php'; ?>
