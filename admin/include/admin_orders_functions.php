<?php
// ========================================
// ORDERS MANAGEMENT
// ========================================

/**
 * Get orders with filters and pagination
 */
function getOrders($pdo, $status = null, $search = null, $limit = 20, $offset = 0) {
    try {
        $limit = (int)$limit;
        $offset = (int)$offset;
        
        $sql = "
            SELECT o.*, COUNT(oi.id) as items_count
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE 1=1
        ";
        
        $params = [];
        
        if ($status && $status !== 'all') {
            $sql .= " AND o.status = ?";
            $params[] = $status;
        }
        
        if ($search) {
            $sql .= " AND (o.id = ? OR o.first_name LIKE ? OR o.last_name LIKE ? OR o.customer_phone LIKE ?)";
            $params[] = $search;
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        
        $sql .= " GROUP BY o.id ORDER BY o.created_at DESC LIMIT {$limit} OFFSET {$offset}";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Get orders error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get total orders count
 * not usable
 */ 
function getTotalOrdersCount($pdo, $status = null, $search = null) {
    try {
        $sql = "SELECT COUNT(*) FROM orders WHERE 1=1";
        $params = [];
        
        if ($status && $status !== 'all') {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        if ($search) {
            $sql .= " AND (id = ? OR first_name LIKE ? OR last_name LIKE ? OR customer_phone LIKE ?)";
            $params[] = $search;
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
        
    } catch (PDOException $e) {
        error_log("Get total orders count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get recent orders
 */
function getRecentOrders($pdo, $limit = 5) {
    try {
        $limit = (int)$limit;
        
        $stmt = $pdo->query("
            SELECT o.*, COUNT(oi.id) as items_count
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT {$limit}
        ");
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Recent orders error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get order details with items
 */
function getOrderDetails($pdo, $order_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            return null;
        }
        
        $stmt = $pdo->prepare("
            SELECT oi.*, p.product_name, p.image
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order_id]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $order;
        
    } catch (PDOException $e) {
        error_log("Order details error: " . $e->getMessage());
        return null;
    }
}

/**
 * Update order status
 */
function updateOrderStatus($pdo, $order_id, $status) {
    try {
        if (!isValidOrderStatus($status)) {
            return false;
        }
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $order_id]);
        
    } catch (PDOException $e) {
        error_log("Update order status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update order admin notes
 */
function updateOrderNotes($pdo, $order_id, $admin_notes) {
    try {
        $stmt = $pdo->prepare("UPDATE orders SET admin_notes = ? WHERE id = ?");
        return $stmt->execute([trim($admin_notes), $order_id]);
    } catch (PDOException $e) {
        error_log("Update order notes error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete order
 */
function deleteOrder($pdo, $order_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        return $stmt->execute([$order_id]);
    } catch (PDOException $e) {
        error_log("Delete order error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get orders statistics by status
 * not usable
 */
function getOrdersStatsByStatus($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT status, COUNT(*) as count, SUM(total_price) as total_amount
            FROM orders
            GROUP BY status
        ");
        
        $stats = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['status']] = [
                'count' => $row['count'],
                'total_amount' => $row['total_amount']
            ];
        }
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Get orders stats by status error: " . $e->getMessage());
        return [];
    }
}
?>