<?php
// ====== BaseMood - Product Functions (Organized & Optimized) ======

// ============================================
// BASIC PRODUCT QUERIES
// ============================================

/**
 * Get single product by ID
 */
function getProductById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get product with category details
 */
function getProductWithDetails($pdo, $id) {
    $sql = "SELECT p.*, c.category_name, c.category_description 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get all products with optional limit and offset
 */
function getAllProducts($pdo, $limit = null, $offset = 0) {
    $sql = "SELECT * FROM products ORDER BY created_at DESC";
    
    if ($limit !== null) {
        $sql .= " LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    } else {
        $stmt = $pdo->prepare($sql);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get products by multiple IDs (useful for cart)
 */
function getProductsByIds($pdo, $product_ids) {
    if (empty($product_ids)) {
        return [];
    }
    
    $ids = array_map('intval', $product_ids);
    $ids = array_filter($ids, function($id) { return $id > 0; });
    
    if (empty($ids)) {
        return [];
    }
    
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $sql = "SELECT * FROM products WHERE id IN ({$placeholders})";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// ADVANCED FILTERING & SEARCH
// ============================================

/**
 * Get products with advanced filters (Main filtering function)
 * Supports: category, season, sale, search, price range
 */
function getProductsWithFilters($pdo, $filters = [], $limit = null, $offset = 0, $orderBy = 'created_at DESC') {
    $where_conditions = ["1=1"];
    $params = [];
    
    // Category filter
    if (!empty($filters['category_id'])) {
        $where_conditions[] = "category_id = :category_id";
        $params[':category_id'] = (int)$filters['category_id'];
    }
    
    // Season filter
    if (!empty($filters['season'])) {
        $where_conditions[] = "season = :season";
        $params[':season'] = $filters['season'];
    }
    
    // Sale filter
    if (!empty($filters['on_sale'])) {
        $where_conditions[] = "(sale_price IS NOT NULL AND sale_price > 0 AND sale_price < original_price) OR is_on_sale = 1";
    }
    
    // Search filter
    if (!empty($filters['search'])) {
        $where_conditions[] = "(product_name LIKE :search OR description LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    
    // Price range filter
    if (!empty($filters['min_price'])) {
        $where_conditions[] = "COALESCE(sale_price, original_price) >= :min_price";
        $params[':min_price'] = (float)$filters['min_price'];
    }
    
    if (!empty($filters['max_price'])) {
        $where_conditions[] = "COALESCE(sale_price, original_price) <= :max_price";
        $params[':max_price'] = (float)$filters['max_price'];
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    $sql = "SELECT * FROM products WHERE {$where_clause} ORDER BY {$orderBy}";
    
    if ($limit !== null) {
        $sql .= " LIMIT :limit OFFSET :offset";
        $params[':limit'] = (int)$limit;
        $params[':offset'] = (int)$offset;
    }
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        if ($key === ':limit' || $key === ':offset') {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value);
        }
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Count products with filters (for pagination)
 */
function countProductsWithFilters($pdo, $filters = []) {
    $where_conditions = ["1=1"];
    $params = [];
    
    if (!empty($filters['category_id'])) {
        $where_conditions[] = "category_id = :category_id";
        $params[':category_id'] = (int)$filters['category_id'];
    }
    
    if (!empty($filters['season'])) {
        $where_conditions[] = "season = :season";
        $params[':season'] = $filters['season'];
    }
    
    if (!empty($filters['on_sale'])) {
        $where_conditions[] = "(sale_price IS NOT NULL AND sale_price > 0 AND sale_price < original_price) OR is_on_sale = 1";
    }
    
    if (!empty($filters['search'])) {
        $where_conditions[] = "(product_name LIKE :search OR description LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    
    if (!empty($filters['min_price'])) {
        $where_conditions[] = "COALESCE(sale_price, original_price) >= :min_price";
        $params[':min_price'] = (float)$filters['min_price'];
    }
    
    if (!empty($filters['max_price'])) {
        $where_conditions[] = "COALESCE(sale_price, original_price) <= :max_price";
        $params[':max_price'] = (float)$filters['max_price'];
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    $sql = "SELECT COUNT(*) FROM products WHERE {$where_clause}";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    return (int)$stmt->fetchColumn();
}

/**
 * Simple search by name or description
 */
function searchProducts($pdo, $query, $limit = null, $offset = 0) {
    $filters = ['search' => $query];
    return getProductsWithFilters($pdo, $filters, $limit, $offset, 
        "CASE WHEN product_name LIKE :search THEN 1 ELSE 2 END, created_at DESC");
}

// ============================================
// PRODUCT SIZES
// ============================================

/**
 * Get sizes for a product
 */
function getSizesForProduct($pdo, $product_id) {
    $stmt = $pdo->prepare("
        SELECT size, stock 
        FROM product_sizes 
        WHERE product_id = ? 
        ORDER BY 
            CASE size 
                WHEN 'xs' THEN 1 
                WHEN 's' THEN 2 
                WHEN 'm' THEN 3 
                WHEN 'l' THEN 4 
                WHEN 'xl' THEN 5 
                WHEN 'xxl' THEN 6 
                ELSE 7 
            END
    ");
    $stmt->execute([(int)$product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// RELATED & FEATURED PRODUCTS
// ============================================

/**
 * Get related products (same category, excluding current)
 */
function getRelatedProducts($pdo, $category_id, $exclude_id = null, $limit = 4) {
    $where = "category_id = :category_id";
    $params = [':category_id' => (int)$category_id];
    
    if ($exclude_id) {
        $where .= " AND id != :exclude_id";
        $params[':exclude_id'] = (int)$exclude_id;
    }
    
    $sql = "SELECT * FROM products WHERE {$where} ORDER BY created_at DESC LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get featured products (on sale or new)
 */
function getFeaturedProducts($pdo, $limit = 8) {
    $sql = "SELECT * FROM products 
            WHERE is_on_sale = 1 OR created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY is_on_sale DESC, created_at DESC 
            LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// DEPRECATED (kept for backward compatibility)
// Use getProductsWithFilters() instead
// ============================================

/**
 * @deprecated Use getProductsWithFilters() instead
 * Get products by custom condition
 */
function getProductsByCondition($pdo, $where = "1=1", $limit = null, $offset = 0) {
    $sql = "SELECT * FROM products WHERE {$where} ORDER BY created_at DESC";
    
    if ($limit !== null) {
        $sql .= " LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(":offset", (int)$offset, PDO::PARAM_INT);
    } else {
        $stmt = $pdo->prepare($sql);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>