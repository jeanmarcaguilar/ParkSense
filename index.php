<?php
/**
 * ParkSense Index Page
 * Redirects to login or dashboard
 */
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
