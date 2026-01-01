<?php
// ====== BaseMood Admin Authentication Middleware ======

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../../include/connection.php';
require_once __DIR__ . '/admin_functions.php';
require_once __DIR__ . '/admin_products_functions.php';
require_once __DIR__ . '/admin_orders_functions.php';




// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Session timeout (30 minutes)
$timeout_duration = 1800; // 30 minutes in seconds

if (isset($_SESSION['admin_login_time'])) {
    $elapsed_time = time() - $_SESSION['admin_login_time'];
    
    if ($elapsed_time > $timeout_duration) {
        logoutAdmin();
        header('Location: login.php?timeout=1');
        exit;
    }
}

// Update last activity time
$_SESSION['admin_login_time'] = time();

// Regenerate session ID periodically for security
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} else if (time() - $_SESSION['last_regeneration'] > 300) { // Every 5 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}
?>