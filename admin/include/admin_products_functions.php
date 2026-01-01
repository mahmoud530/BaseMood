<?php
// ========================================
// PRODUCTS MANAGEMENT
// ========================================

/**
 * Get products with filters and pagination
 */
function getProducts($pdo, $category_id = null, $search = null, $filters = [], $limit = 20, $offset = 0) {
    try {
        $limit = (int)$limit;
        $offset = (int)$offset;
        
        $sql = "
            SELECT p.*, 
                   c.category_name,
                   (SELECT SUM(stock) FROM product_sizes WHERE product_id = p.id) as total_stock,
                   (SELECT COUNT(*) FROM order_items WHERE product_id = p.id) as total_sales
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if ($category_id && $category_id !== 'all') {
            $sql .= " AND p.category_id = ?";
            $params[] = $category_id;
        }
        
        if ($search) {
            $sql .= " AND (p.product_name LIKE ? OR p.id = ?)";
            $params[] = "%{$search}%";
            $params[] = $search;
        }
        
        if (!empty($filters['is_on_sale'])) {
            $sql .= " AND p.is_on_sale = 1";
        }
        
        if (!empty($filters['is_featured'])) {
            $sql .= " AND p.is_featured = 1";
        }
        
        if (!empty($filters['low_stock'])) {
            $sql .= " HAVING total_stock > 0 AND total_stock <= 5";
        }
        
        if (!empty($filters['out_of_stock'])) {
            $sql .= " HAVING total_stock = 0";
        }
        
        $sql .= " ORDER BY p.created_at DESC LIMIT {$limit} OFFSET {$offset}";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Get products error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get total products count
 */
function getTotalProductsCount($pdo, $category_id = null, $search = null, $filters = []) {
    try {
        $sql = "SELECT COUNT(*) FROM products WHERE 1=1";
        $params = [];
        
        if ($category_id && $category_id !== 'all') {
            $sql .= " AND category_id = ?";
            $params[] = $category_id;
        }
        
        if ($search) {
            $sql .= " AND (product_name LIKE ? OR id = ?)";
            $params[] = "%{$search}%";
            $params[] = $search;
        }
        
        if (!empty($filters['is_on_sale'])) {
            $sql .= " AND is_on_sale = 1";
        }
        
        if (!empty($filters['is_featured'])) {
            $sql .= " AND is_featured = 1";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
        
    } catch (PDOException $e) {
        error_log("Get total products count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get product by ID with all details
 */
function getProductById($pdo, $product_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            return null;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ? ORDER BY size");
        $stmt->execute([$product_id]);
        $product['sizes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $product;
        
    } catch (PDOException $e) {
        error_log("Get product by ID error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get all categories
 */
function getAllCategories($pdo) {
    try {
        return $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get all categories error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get products statistics
 */
function getProductsStats($pdo) {
    try {
        // Single optimized query
        $stmt = $pdo->query("
            SELECT 
                (SELECT COUNT(*) FROM products) as total,
                (SELECT COUNT(*) FROM products WHERE is_on_sale = 1) as on_sale,
                (SELECT COUNT(*) FROM products WHERE is_featured = 1) as featured,
                (SELECT COUNT(DISTINCT product_id) FROM product_sizes WHERE stock > 0 AND stock <= 5) as low_stock,
                (SELECT COUNT(DISTINCT product_id) FROM product_sizes WHERE stock = 0) as out_of_stock,
                (SELECT COUNT(*) FROM categories) as total_categories
        ");
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Get products stats error: " . $e->getMessage());
        return [];
    }
}

/**
 * Delete product
 */
function deleteProduct($pdo, $product_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$product_id]);
    } catch (PDOException $e) {
        error_log("Delete product error: " . $e->getMessage());
        return false;
    }
}

/**
 * Toggle product featured status
 */
function toggleProductFeatured($pdo, $product_id) {
    try {
        $stmt = $pdo->prepare("UPDATE products SET is_featured = NOT is_featured WHERE id = ?");
        return $stmt->execute([$product_id]);
    } catch (PDOException $e) {
        error_log("Toggle product featured error: " . $e->getMessage());
        return false;
    }
}

/**
 * Toggle product sale status
 */
function toggleProductSale($pdo, $product_id) {
    try {
        $stmt = $pdo->prepare("UPDATE products SET is_on_sale = NOT is_on_sale WHERE id = ?");
        return $stmt->execute([$product_id]);
    } catch (PDOException $e) {
        error_log("Toggle product sale error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get low stock products (for dashboard)
 */
function getLowStockProducts($pdo, $limit = 10) {
    try {
        $limit = (int)$limit;
        
        $stmt = $pdo->query("
            SELECT p.id, p.product_name, p.image, ps.size, ps.stock
            FROM product_sizes ps
            JOIN products p ON ps.product_id = p.id
            WHERE ps.stock > 0 AND ps.stock <= 5
            ORDER BY ps.stock ASC
            LIMIT {$limit}
        ");
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Low stock products error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get out of stock products (for dashboard)
 */
function getOutOfStockProducts($pdo, $limit = 10) {
    try {
        $limit = (int)$limit;
        
        $stmt = $pdo->query("
            SELECT p.id, p.product_name, p.image, ps.size, ps.stock
            FROM product_sizes ps
            JOIN products p ON ps.product_id = p.id
            WHERE ps.stock = 0
            ORDER BY p.product_name ASC
            LIMIT {$limit}
        ");
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Out of stock products error: " . $e->getMessage());
        return [];
    }
}
?>