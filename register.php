<?php
/**
 * ParkSense Register Page
 */
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = 'Please fill in all fields.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $result = registerUser([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'STAFF'
        ]);
        
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - ParkSense</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --bg-primary: #08090D;
            --bg-card: #11141B;
            --border-color: #242936;
            --accent: #06B6D4;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--bg-primary);
            color: #E2E8F0;
            min-height: 100vh;
        }
        
        .bg-card {
            background-color: var(--bg-card);
        }
        
        .border-custom {
            border-color: var(--border-color);
        }
        
        .text-accent {
            color: var(--accent);
        }
        
        .bg-accent {
            background-color: var(--accent);
        }
        
        .bg-accent-hover:hover {
            background-color: #0891B2;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-accent">ParkSense</h1>
            <p class="text-gray-500 mt-2">Intelligent Parking Management</p>
        </div>
        
        <!-- Register Card -->
        <div class="bg-card rounded-xl border border-custom p-8">
            <h2 class="text-2xl font-semibold text-white mb-6">Create Account</h2>
            
            <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="mb-6 p-4 rounded-lg bg-green-500/10 border border-green-500/20 text-green-400">
                <?php echo htmlspecialchars($success); ?>
                <div class="mt-4">
                    <a href="login.php" class="text-accent hover:underline">Go to Login</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
            <form method="POST" action="">
                <div class="mb-4">
                    <label for="name" class="block text-sm font-medium text-gray-400 mb-2">Full Name</label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        required
                        class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                        placeholder="Enter your full name"
                        value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                    >
                </div>
                
                <div class="mb-4">
                    <label for="email" class="block text-sm font-medium text-gray-400 mb-2">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required
                        class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                        placeholder="Enter your email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>
                
                <div class="mb-4">
                    <label for="password" class="block text-sm font-medium text-gray-400 mb-2">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        minlength="6"
                        class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                        placeholder="Create a password (min 6 characters)"
                    >
                </div>
                
                <div class="mb-6">
                    <label for="confirm_password" class="block text-sm font-medium text-gray-400 mb-2">Confirm Password</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        required
                        minlength="6"
                        class="w-full px-4 py-3 bg-[#08090D] border border-custom rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#06B6D4] transition-colors"
                        placeholder="Confirm your password"
                    >
                </div>
                
                <button 
                    type="submit" 
                    class="w-full py-3 bg-accent text-white font-semibold rounded-lg bg-accent-hover transition-colors"
                >
                    Create Account
                </button>
            </form>
            
            <div class="mt-6 text-center">
                <p class="text-gray-500">
                    Already have an account? 
                    <a href="login.php" class="text-accent hover:underline">Sign In</a>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
