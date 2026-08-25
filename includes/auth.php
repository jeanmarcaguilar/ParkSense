<?php
/**
 * ParkSense Authentication
 * Session management and access control
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require Login
 * Redirects to login page if user is not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', 'Please login to access this page.');
        redirect('login.php');
    }
}

/**
 * Require Admin
 * Redirects to dashboard if user is not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect('dashboard.php');
    }
}

/**
 * Require Admin or Manager
 * Redirects to dashboard if user is not admin or manager
 */
function requireAdminAccess() {
    requireLogin();
    if (!hasAdminAccess()) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect('dashboard.php');
    }
}

/**
 * Check Page Access
 * @param string $page
 * @return bool
 */
function canAccessPage($page) {
    if (!isLoggedIn()) {
        return in_array($page, ['login.php', 'register.php']);
    }
    
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }
    
    // Admin can access everything
    if ($user['role'] === 'ADMIN') {
        return true;
    }
    
    // Manager permissions
    if ($user['role'] === 'MANAGER') {
        $managerPages = [
            'dashboard.php',
            'parking/map.php',
            'parking/entry.php',
            'parking/exit.php',
            'parking/sessions.php',
            'vehicles/index.php',
            'vehicles/create.php',
            'vehicles/edit.php',
            'vehicles/view.php',
            'reservations/index.php',
            'reservations/create.php',
            'reservations/view.php',
            'payments/index.php',
            'analytics/index.php',
            'notifications/index.php',
            'activity/index.php',
            'admin/zones.php',
            'admin/spaces.php',
            'admin/rates.php'
        ];
        return in_array($page, $managerPages);
    }
    
    // Staff permissions
    if ($user['role'] === 'STAFF') {
        $staffPages = [
            'dashboard.php',
            'parking/map.php',
            'parking/entry.php',
            'parking/exit.php',
            'parking/sessions.php',
            'parking/ticket.php',
            'vehicles/index.php',
            'vehicles/create.php',
            'vehicles/view.php',
            'notifications/index.php',
            'activity/index.php'
        ];
        return in_array($page, $staffPages);
    }
    
    return false;
}

/**
 * Get User Role Badge
 * @param string $role
 * @return string
 */
function getRoleBadge($role) {
    $badges = [
        'ADMIN' => '<span class="px-2 py-1 text-xs font-semibold text-red-400 bg-red-400/10 rounded-full">ADMIN</span>',
        'MANAGER' => '<span class="px-2 py-1 text-xs font-semibold text-blue-400 bg-blue-400/10 rounded-full">MANAGER</span>',
        'STAFF' => '<span class="px-2 py-1 text-xs font-semibold text-green-400 bg-green-400/10 rounded-full">STAFF</span>'
    ];
    return $badges[$role] ?? $role;
}

/**
 * Get User Status Badge
 * @param string $status
 * @return string
 */
function getStatusBadge($status) {
    $badges = [
        'ACTIVE' => '<span class="px-2 py-1 text-xs font-semibold text-green-400 bg-green-400/10 rounded-full">ACTIVE</span>',
        'INACTIVE' => '<span class="px-2 py-1 text-xs font-semibold text-red-400 bg-red-400/10 rounded-full">INACTIVE</span>'
    ];
    return $badges[$status] ?? $status;
}

/**
 * Login User
 * @param string $email
 * @param string $password
 * @return array
 */
function loginUser($email, $password) {
    $user = fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
    
    if (!$user) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }
    
    if ($user['status'] === 'INACTIVE') {
        return ['success' => false, 'message' => 'Your account has been deactivated.'];
    }
    
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    
    // Log activity
    logActivity($user['id'], 'LOGIN', 'User logged in to the system');
    
    return ['success' => true, 'message' => 'Login successful!'];
}

/**
 * Register User
 * @param array $data
 * @return array
 */
function registerUser($data) {
    // Check if email already exists
    $existing = fetchOne("SELECT id FROM users WHERE email = ?", [$data['email']]);
    if ($existing) {
        return ['success' => false, 'message' => 'Email already exists.'];
    }
    
    // Hash password
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Insert user
    $result = execute(
        "INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)",
        [
            $data['name'],
            $data['email'],
            $hashedPassword,
            $data['role'] ?? 'STAFF',
            'ACTIVE'
        ]
    );
    
    if (!$result) {
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
    
    $userId = lastInsertId();
    
    // Log activity
    logActivity($userId, 'USER_CREATED', 'New user account created');
    
    return ['success' => true, 'message' => 'Registration successful!'];
}

/**
 * Logout User
 */
function logoutUser() {
    $user = getCurrentUser();
    if ($user) {
        logActivity($user['id'], 'LOGOUT', 'User logged out');
    }
    
    // Destroy session
    session_unset();
    session_destroy();
    
    redirect('login.php');
}
