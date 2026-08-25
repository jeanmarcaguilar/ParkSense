<?php
/**
 * ParkSense Login Page - Modern Cinematic Futuristic Interface
 */
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $result = loginUser($email, $password);
        if ($result['success']) {
            redirect('dashboard.php');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkSense - Intelligent Parking Management Login</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        cyanAccent: '#00CFE8',
                        cyanHover: '#00B8D0',
                        darkBg: '#06080B',
                        cardBg: 'rgba(13, 17, 23, 0.75)',
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --accent-cyan: #00CFE8;
            --accent-glow: rgba(0, 207, 232, 0.35);
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #06080B;
            color: #F1F5F9;
            overflow-x: hidden;
        }

        /* Cinematic Full-Bleed Lighter Background */
        .garage-bg-layer {
            background-image: 
                linear-gradient(180deg, rgba(6, 8, 11, 0.25) 0%, rgba(6, 8, 11, 0.45) 100%),
                url('assets/images/underground_parking_bg.jpg');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        .glass-card {
            background: rgba(13, 17, 23, 0.72);
            backdrop-filter: blur(24px) saturate(180%);
            -webkit-backdrop-filter: blur(24px) saturate(180%);
            border: 1px solid rgba(0, 207, 232, 0.18);
            box-shadow: 
                0 25px 50px -12px rgba(0, 0, 0, 0.75),
                0 0 35px rgba(0, 207, 232, 0.06),
                inset 0 1px 0 rgba(255, 255, 255, 0.12);
            border-radius: 22px;
        }

        .glass-panel-subtle {
            background: rgba(10, 14, 20, 0.68);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            border-radius: 16px;
        }

        /* Gradient Button */
        .btn-cyan-gradient {
            background: linear-gradient(135deg, #00CFE8 0%, #0096B0 100%);
            box-shadow: 0 4px 20px rgba(0, 207, 232, 0.35);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-cyan-gradient:hover {
            background: linear-gradient(135deg, #1AD6EC 0%, #00A3BF 100%);
            box-shadow: 0 6px 28px rgba(0, 207, 232, 0.55);
            transform: translateY(-1px);
        }

        .btn-cyan-gradient:hover .btn-arrow {
            transform: translateX(4px);
        }

        .btn-arrow {
            transition: transform 0.25s ease;
        }

        /* Custom Input Styling */
        .custom-input {
            background-color: rgba(6, 10, 16, 0.75);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.2s ease-in-out;
        }

        .custom-input:focus {
            outline: none;
            border-color: #00CFE8;
            box-shadow: 0 0 0 3px rgba(0, 207, 232, 0.2);
            background-color: rgba(6, 10, 16, 0.95);
        }

        /* Demo row click highlight animation */
        .demo-row {
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .demo-row:hover {
            background-color: rgba(0, 207, 232, 0.08);
            border-color: rgba(0, 207, 232, 0.25);
        }
        .demo-row:active {
            transform: scale(0.98);
        }

        /* Glow effects */
        .cyan-glow-box {
            box-shadow: 0 0 20px rgba(0, 207, 232, 0.3);
        }
        .cyan-glow-text {
            text-shadow: 0 0 15px rgba(0, 207, 232, 0.4);
        }

        /* Pulse Dot */
        .pulse-dot {
            box-shadow: 0 0 8px #00CFE8;
        }
    </style>
</head>
<body class="min-h-screen garage-bg-layer flex flex-col justify-between relative selection:bg-[#00CFE8] selection:text-black">

    <!-- Soft Ambient Accent Glow -->
    <div class="fixed inset-0 bg-gradient-to-t from-[#06080B]/60 via-transparent to-[#06080B]/20 pointer-events-none z-0"></div>

    <!-- Main Container -->
    <main class="relative z-10 min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-12">
        <div class="w-full max-w-7xl grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            
            <!-- LEFT BRANDING SECTION -->
            <div class="lg:col-span-6 xl:col-span-7 flex flex-col justify-center space-y-6 text-left py-6 lg:py-0">
                
                <!-- Status Badge -->
                <div class="inline-flex items-center space-x-2.5 px-3.5 py-1.5 rounded-full bg-[#090F17]/80 border border-[#00CFE8]/30 backdrop-blur-md w-fit shadow-lg">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#00CFE8] pulse-dot animate-pulse"></span>
                    <span class="text-xs font-semibold tracking-wider text-[#00CFE8] uppercase">System Operational • Zone B2</span>
                </div>

                <!-- Brand Header -->
                <div class="space-y-4">
                    <div class="flex items-center space-x-4">
                        <!-- Custom Modern Parking Icon -->
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-[#091522] to-[#04080E] border border-[#00CFE8]/50 flex items-center justify-center cyan-glow-box shrink-0">
                            <svg class="w-8 h-8 sm:w-9 sm:h-9 text-[#00CFE8]" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <!-- Letter P Path -->
                                <path d="M9 7H19.5C22.5376 7 25 9.46243 25 12.5C25 15.5376 22.5376 18 19.5 18H14V29H9V7Z" fill="currentColor" fill-opacity="0.25" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                                <!-- Inner P Loop Accent -->
                                <path d="M14 11H19.5C20.3284 11 21 11.6716 21 12.5C21 13.3284 20.3284 14 19.5 14H14V11Z" fill="currentColor"/>
                                <!-- Small Car Silhouette inside Icon -->
                                <path d="M16 23.5C16 22.6716 16.6716 22 17.5 22H26.5C27.3284 22 28 22.6716 28 23.5L29 26V28.5C29 28.7761 28.7761 29 28.5 29H27.5C27.2239 29 27 28.7761 27 28.5V28H17V28.5C17 28.7761 16.7761 29 16.5 29H15.5C15.2239 29 15 28.7761 15 28.5V26L16 23.5Z" fill="currentColor"/>
                                <circle cx="18.5" cy="26.5" r="1" fill="#06080B"/>
                                <circle cx="25.5" cy="26.5" r="1" fill="#06080B"/>
                            </svg>
                        </div>

                        <div>
                            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-white leading-none">
                                Park<span class="text-[#00CFE8] cyan-glow-text">Sense</span>
                            </h1>
                            <p class="text-base sm:text-lg font-medium text-slate-400 tracking-wide mt-1">
                                Intelligent Parking Management
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Description & System Highlights -->
                <p class="text-slate-300 text-sm sm:text-base max-w-xl leading-relaxed font-normal">
                    Next-generation automated spatial recognition, real-time bay analytics, and high-security access monitoring for modern commercial facilities.
                </p>

                <!-- Features Micro Grid -->
                <div class="grid grid-cols-3 gap-3 pt-2 max-w-lg">
                    <div class="glass-panel-subtle p-3 text-center border-l-2 border-l-[#00CFE8]">
                        <span class="block text-xs font-semibold text-slate-400 uppercase tracking-wider">Occupancy</span>
                        <span class="text-sm sm:text-base font-bold text-white mt-0.5 block">Real-time</span>
                    </div>
                    <div class="glass-panel-subtle p-3 text-center border-l-2 border-l-[#00CFE8]/60">
                        <span class="block text-xs font-semibold text-slate-400 uppercase tracking-wider">ANPR AI</span>
                        <span class="text-sm sm:text-base font-bold text-white mt-0.5 block">Active</span>
                    </div>
                    <div class="glass-panel-subtle p-3 text-center border-l-2 border-l-[#00CFE8]/30">
                        <span class="block text-xs font-semibold text-slate-400 uppercase tracking-wider">Security</span>
                        <span class="text-sm sm:text-base font-bold text-white mt-0.5 block">Encrypted</span>
                    </div>
                </div>

            </div>

            <!-- RIGHT LOGIN PANEL & DEMO CREDENTIALS -->
            <div class="lg:col-span-6 xl:col-span-5 w-full flex flex-col space-y-5">
                
                <!-- Main Glass Login Card -->
                <div class="glass-card p-7 sm:p-9 relative overflow-hidden">
                    <!-- Top Subtle Cyan Glow Light Effect -->
                    <div class="absolute -top-24 -left-24 w-48 h-48 bg-[#00CFE8]/15 rounded-full blur-3xl pointer-events-none"></div>

                    <!-- Header Inside Card -->
                    <div class="mb-7 flex items-start space-x-4">
                        <!-- Security Shield Icon -->
                        <div class="w-11 h-11 rounded-xl bg-[#00CFE8]/10 border border-[#00CFE8]/30 flex items-center justify-center text-[#00CFE8] shrink-0 mt-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">Welcome Back</h2>
                            <p class="text-sm text-slate-400 mt-1">Sign in to access your ParkSense dashboard</p>
                        </div>
                    </div>

                    <!-- Error Alert -->
                    <?php if ($error): ?>
                    <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-sm flex items-center space-x-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                    <?php endif; ?>

                    <!-- Login Form -->
                    <form method="POST" action="" class="space-y-5">
                        
                        <!-- Email Input Field -->
                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                                Email Address
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path>
                                    </svg>
                                </div>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    required
                                    class="custom-input w-full pl-11 pr-4 py-3.5 rounded-xl text-white text-sm placeholder-slate-500 focus:text-white"
                                    placeholder="Enter your email"
                                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                >
                            </div>
                        </div>

                        <!-- Password Input Field -->
                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                                Password
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                    </svg>
                                </div>
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    required
                                    class="custom-input w-full pl-11 pr-11 py-3.5 rounded-xl text-white text-sm placeholder-slate-500 focus:text-white"
                                    placeholder="Enter your password"
                                >
                                <!-- Eye Visibility Icon -->
                                <button 
                                    type="button" 
                                    id="togglePassword" 
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-[#00CFE8] transition-colors focus:outline-none"
                                    title="Toggle password visibility"
                                >
                                    <!-- Eye Icon (Default) -->
                                    <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <!-- Eye Off Icon (Hidden state) -->
                                    <svg id="eyeOffIcon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.025 10.025 0 015.702-1.063c4.478 0 8.268 2.943 9.542 7a9.98 9.98 0 01-4.103 5.378m-2.18 2.18L3 3l18 18"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button 
                            type="submit" 
                            class="btn-cyan-gradient w-full py-4 px-6 rounded-xl text-white font-bold text-base tracking-wide flex items-center justify-center space-x-2 group cursor-pointer"
                        >
                            <span>Sign In</span>
                            <svg class="w-5 h-5 btn-arrow text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                        </button>
                    </form>

                    <!-- Registration Link -->
                    <div class="mt-6 text-center text-sm text-slate-400">
                        Don't have an account? 
                        <a href="register.php" class="text-[#00CFE8] font-semibold hover:underline hover:text-white transition-colors">
                            Register
                        </a>
                    </div>
                </div>

                </div>

            </div>

        </div>
    </main>

    <!-- Footer Copyright -->
    <footer class="relative z-10 text-center py-4 text-xs text-slate-500">
        &copy; <?php echo date('Y'); ?> ParkSense Intelligent Systems. All rights reserved.
    </footer>

    <!-- Interactive JavaScript -->
    <script>
        // Password Visibility Toggle
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        const eyeOffIcon = document.getElementById('eyeOffIcon');

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', function () {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                if (type === 'text') {
                    eyeIcon.classList.add('hidden');
                    eyeOffIcon.classList.remove('hidden');
                } else {
                    eyeIcon.classList.remove('hidden');
                    eyeOffIcon.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>
