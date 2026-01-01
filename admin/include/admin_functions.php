<?php
// ====== BaseMood Admin Functions - Optimized ======

// ========================================
// AUTHENTICATION FUNCTIONS
// ========================================

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id'], $_SESSION['admin_username']);
}

/**
 * Get current admin info
 */
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'],
        'full_name' => $_SESSION['admin_full_name'] ?? '',
        'role' => $_SESSION['admin_role'] ?? 'admin'
    ];
}

/**
 * Login admin
 */
function loginAdmin($pdo, $username, $password) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, username, password, full_name, role, is_active 
            FROM admins 
            WHERE username = ? OR email = ?
        ");
        $stmt->execute([$username, $username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admin) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        if (!$admin['is_active']) {
            return ['success' => false, 'message' => 'Account is disabled'];
        }
        
        if (!password_verify($password, $admin['password'])) {
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        // Update last login & set session
        $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);
        
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_full_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];
        $_SESSION['admin_login_time'] = time();
        
        return ['success' => true, 'message' => 'Login successful'];
        
    } catch (PDOException $e) {
        error_log("Admin login error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error'];
    }
}

/**
 * Logout admin
 */
function logoutAdmin() {
    $_SESSION = [];
    session_destroy();
}

// ========================================
// DASHBOARD STATISTICS
// ========================================

/**
 * Get dashboard statistics (optimized - 3 queries only)
 */
function getDashboardStats($pdo) {
    try {
        // Query 1: All orders stats in one go
        $stmt = $pdo->query("
            SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END) as processing_orders,
                SUM(CASE WHEN status = 'Shipped' THEN 1 ELSE 0 END) as shipped_orders,
                SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(CASE WHEN status = 'Delivered' THEN total_price ELSE 0 END) as total_revenue,
                SUM(CASE WHEN status IN ('Pending', 'Processing', 'Shipped') THEN total_price ELSE 0 END) as pending_revenue,
                SUM(CASE WHEN status = 'Cancelled' THEN total_price ELSE 0 END) as lost_revenue,
                SUM(CASE WHEN status = 'Delivered' AND DATE(created_at) = CURDATE() THEN total_price ELSE 0 END) as today_revenue,
                SUM(CASE WHEN status = 'Delivered' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) THEN total_price ELSE 0 END) as month_revenue,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_orders
            FROM orders
        ");
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Query 2: Products count
        $stats['total_products'] = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        
        // Query 3: Stock info
        $stmt = $pdo->query("
            SELECT 
                COUNT(DISTINCT CASE WHEN stock > 0 AND stock <= 5 THEN product_id END) as low_stock,
                COUNT(DISTINCT CASE WHEN stock = 0 THEN product_id END) as out_of_stock
            FROM product_sizes
        ");
        $stats = array_merge($stats, $stmt->fetch(PDO::FETCH_ASSOC));
        
        // Calculate rates
        $stats['avg_order_value'] = $stats['delivered_orders'] > 0 ? $stats['total_revenue'] / $stats['delivered_orders'] : 0;
        $stats['conversion_rate'] = $stats['total_orders'] > 0 ? ($stats['delivered_orders'] / $stats['total_orders']) * 100 : 0;
        $stats['cancellation_rate'] = $stats['total_orders'] > 0 ? ($stats['cancelled_orders'] / $stats['total_orders']) * 100 : 0;
        
        return $stats;
        
    } catch (PDOException $e) {
        error_log("Dashboard stats error: " . $e->getMessage());
        return [];
    }
}
// ========================================
// UTILITY FUNCTIONS
// ========================================

/**
 * Format price
 */
function formatPrice($price) {
    return number_format((float)$price, 2) . ' EGP';
}

/**
 * Get status badge class
 */
function getStatusBadgeClass($status) {
    $classes = [
        'Pending' => 'badge-warning',
        'Processing' => 'badge-info',
        'Shipped' => 'badge-primary',
        'Delivered' => 'badge-success',
        'Cancelled' => 'badge-danger'
    ];
    
    return $classes[$status] ?? 'badge-secondary';
}

/**
 * Time ago helper
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $difference = time() - $timestamp;
    
    $periods = [
        31536000 => 'year',
        2592000 => 'month',
        604800 => 'week',
        86400 => 'day',
        3600 => 'hour',
        60 => 'minute',
        1 => 'second'
    ];
    
    foreach ($periods as $seconds => $label) {
        if ($difference >= $seconds) {
            $time = floor($difference / $seconds);
            return $time . ' ' . $label . ($time > 1 ? 's' : '') . ' ago';
        }
    }
    
    return 'Just now';
}

/**
 * Sanitize input
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate order status
 */
function isValidOrderStatus($status) {
    return in_array($status, ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled']);
}
?>