<?php
/**
 * ParkSense Helper Functions
 * Reusable functions for the application
 */

/**
 * Sanitize Input
 * @param string $data
 * @return string
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect
 * @param string $url
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Set Flash Message
 * @param string $type
 * @param string $message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get Flash Message
 * @return array|null
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Check if User is Logged In
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get Current User
 * @return array|null
 */
function getCurrentUser() {
    if (isLoggedIn()) {
        return fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
    }
    return null;
}

/**
 * Check User Role
 * @param string $role
 * @return bool
 */
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['role'] === $role;
}

/**
 * Check if User is Admin
 * @return bool
 */
function isAdmin() {
    return hasRole('ADMIN');
}

/**
 * Check if User is Manager
 * @return bool
 */
function isManager() {
    return hasRole('MANAGER');
}

/**
 * Check if User is Staff
 * @return bool
 */
function isStaff() {
    return hasRole('STAFF');
}

/**
 * Check if User has Access (Admin or Manager)
 * @return bool
 */
function hasAdminAccess() {
    return isAdmin() || isManager();
}

/**
 * Generate Ticket Number
 * @return string
 */
function generateTicketNumber() {
    $year = date('Y');
    $prefix = "PS-$year-";
    
    // Get last ticket number for this year
    $lastTicket = fetchOne(
        "SELECT ticket_number FROM parking_sessions WHERE ticket_number LIKE ? ORDER BY id DESC LIMIT 1",
        [$prefix . '%']
    );
    
    if ($lastTicket) {
        $lastNumber = (int) substr($lastTicket['ticket_number'], -4);
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1;
    }
    
    return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
}

/**
 * Calculate Parking Fee
 * @param string $entryTime
 * @param string $exitTime
 * @param string $vehicleType
 * @return float
 */
function calculateParkingFee($entryTime, $exitTime, $vehicleType) {
    // Get parking rate for vehicle type
    $rate = fetchOne(
        "SELECT * FROM parking_rates WHERE vehicle_type = ?",
        [$vehicleType]
    );
    
    if (!$rate) {
        return 0;
    }
    
    $entry = new DateTime($entryTime);
    $exit = new DateTime($exitTime);
    $interval = $entry->diff($exit);
    $totalMinutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;
    
    // Check grace period
    if ($totalMinutes <= $rate['grace_period_minutes']) {
        return 0;
    }
    
    // Calculate fee
    $additionalHours = ceil(($totalMinutes - $rate['grace_period_minutes']) / 60);
    $fee = $rate['base_rate'] + ($additionalHours * $rate['additional_hour_rate']);
    
    return round($fee, 2);
}

/**
 * Format Currency
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

/**
 * Format Date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y g:i A') {
    return date($format, strtotime($date));
}

/**
 * Format Duration
 * @param int $minutes
 * @return string
 */
function formatDuration($minutes) {
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($mins > 0) {
        return $hours . 'h ' . $mins . 'm';
    }
    
    return $hours . 'h';
}

/**
 * Log Activity
 * @param int $userId
 * @param string $action
 * @param string $description
 */
function logActivity($userId, $action, $description) {
    execute(
        "INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)",
        [$userId, $action, $description]
    );
}

/**
 * Create Notification
 * @param int|null $userId
 * @param string $title
 * @param string $message
 * @param string $type
 */
function createNotification($userId, $title, $message, $type = 'INFO') {
    execute(
        "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)",
        [$userId, $title, $message, $type]
    );
}

/**
 * Get Unread Notification Count
 * @param int $userId
 * @return int
 */
function getUnreadNotificationCount($userId) {
    $result = fetchOne(
        "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE",
        [$userId]
    );
    return $result ? (int) $result['count'] : 0;
}

/**
 * Get Dashboard Statistics
 * @return array
 */
function getDashboardStats() {
    $stats = [];
    
    // Total spaces
    $stats['total_spaces'] = fetchOne("SELECT COUNT(*) as count FROM parking_spaces")['count'];
    
    // Available spaces
    $stats['available_spaces'] = fetchOne("SELECT COUNT(*) as count FROM parking_spaces WHERE status = 'AVAILABLE'")['count'];
    
    // Occupied spaces
    $stats['occupied_spaces'] = fetchOne("SELECT COUNT(*) as count FROM parking_spaces WHERE status = 'OCCUPIED'")['count'];
    
    // Reserved spaces
    $stats['reserved_spaces'] = fetchOne("SELECT COUNT(*) as count FROM parking_spaces WHERE status = 'RESERVED'")['count'];
    
    // Maintenance spaces
    $stats['maintenance_spaces'] = fetchOne("SELECT COUNT(*) as count FROM parking_spaces WHERE status = 'MAINTENANCE'")['count'];
    
    // Occupancy percentage
    if ($stats['total_spaces'] > 0) {
        $stats['occupancy_percentage'] = round(($stats['occupied_spaces'] / $stats['total_spaces']) * 100, 2);
    } else {
        $stats['occupancy_percentage'] = 0;
    }
    
    // Today's revenue
    $stats['today_revenue'] = fetchOne(
        "SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE payment_status = 'PAID' AND DATE(paid_at) = CURDATE()"
    )['total'];
    
    // Active sessions
    $stats['active_sessions'] = fetchOne("SELECT COUNT(*) as count FROM parking_sessions WHERE status = 'ACTIVE'")['count'];
    
    // Today's completed sessions
    $stats['today_completed'] = fetchOne(
        "SELECT COUNT(*) as count FROM parking_sessions WHERE status = 'COMPLETED' AND DATE(updated_at) = CURDATE()"
    )['count'];
    
    // Total vehicles
    $stats['total_vehicles'] = fetchOne("SELECT COUNT(*) as count FROM vehicles")['count'];
    
    return $stats;
}

/**
 * Get Parking Demand Level
 * @param float $occupancy
 * @return array
 */
function getParkingDemand($occupancy) {
    if ($occupancy < 40) {
        return ['level' => 'LOW', 'color' => 'green'];
    } elseif ($occupancy < 70) {
        return ['level' => 'MODERATE', 'color' => 'yellow'];
    } elseif ($occupancy < 85) {
        return ['level' => 'HIGH', 'color' => 'orange'];
    } else {
        return ['level' => 'VERY HIGH', 'color' => 'red'];
    }
}

/**
 * Validate Plate Number
 * @param string $plateNumber
 * @return bool
 */
function isValidPlateNumber($plateNumber) {
    return preg_match('/^[A-Z]{3}-\d{4}$/', strtoupper($plateNumber));
}

/**
 * Validate Email
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate Phone
 * @param string $phone
 * @return bool
 */
function isValidPhone($phone) {
    return preg_match('/^09\d{9}$/', $phone);
}

/**
 * Generate QR Code Data URL
 * @param string $data
 * @return string
 */
function generateQRCode($data) {
    // Using Google Charts API for QR code generation
    // In production, consider using a local library
    $encodedData = urlencode($data);
    return "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=$encodedData";
}

/**
 * Check for Overlapping Reservations
 * @param int $spaceId
 * @param string $startTime
 * @param string $endTime
 * @param int|null $excludeId
 * @return bool
 */
function hasOverlappingReservation($spaceId, $startTime, $endTime, $excludeId = null) {
    $query = "
        SELECT COUNT(*) as count 
        FROM reservations 
        WHERE parking_space_id = ? 
        AND status IN ('PENDING', 'CONFIRMED')
        AND (
            (start_time <= ? AND end_time >= ?) OR
            (start_time <= ? AND end_time >= ?) OR
            (start_time >= ? AND end_time <= ?)
        )
    ";
    
    $params = [$spaceId, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime];
    
    if ($excludeId) {
        $query .= " AND id != ?";
        $params[] = $excludeId;
    }
    
    $result = fetchOne($query, $params);
    return $result && $result['count'] > 0;
}

/**
 * Get Setting Value
 * @param string $key
 * @param string $default
 * @return string
 */
function getSetting($key, $default = '') {
    $result = fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
    return $result ? $result['setting_value'] : $default;
}

/**
 * Update Setting
 * @param string $key
 * @param string $value
 */
function updateSetting($key, $value) {
    execute(
        "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
         ON DUPLICATE KEY UPDATE setting_value = ?",
        [$key, $value, $value]
    );
}

/**
 * Paginate Results
 * @param string $query
 * @param array $params
 * @param int $page
 * @param int $perPage
 * @return array
 */
function paginate($query, $params = [], $page = 1, $perPage = 10) {
    $offset = ($page - 1) * $perPage;
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM ($query) as subquery";
    $totalResult = fetchOne($countQuery, $params);
    $total = $totalResult ? (int) $totalResult['total'] : 0;
    
    // Get paginated results
    $paginatedQuery = $query . " LIMIT $perPage OFFSET $offset";
    $results = fetchAll($paginatedQuery, $params);
    
    return [
        'data' => $results,
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'last_page' => ceil($total / $perPage)
    ];
}
