<?php
// ====== BaseMood - Core Helper Functions ======

// ============================================
// CATEGORY FUNCTIONS
// ============================================

/**
 * Get all categories ordered by name
 */
function getCategories($pdo) {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get category by ID
 */
function getCategoryById($pdo, $category_id) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([(int)$category_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get products by category ID
 */
function getProductsByCategory($pdo, $cat_id, $limit = null, $offset = 0) {
    $sql = "SELECT * FROM products WHERE category_id = ? ORDER BY created_at DESC";
    
    if ($limit !== null) {
        $sql .= " LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([(int)$cat_id, (int)$limit, (int)$offset]);
    } else {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([(int)$cat_id]);
    }
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// STOCK & AVAILABILITY FUNCTIONS
// ============================================

/**
 * Get product stock for a specific size or total stock
 */
function getProductStock($pdo, $product_id, $size = null) {
    if ($size) {
        $stmt = $pdo->prepare("SELECT stock FROM product_sizes WHERE product_id = ? AND size = ?");
        $stmt->execute([(int)$product_id, $size]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? (int)$result['stock'] : 0;
    }
    
    // Return total stock for all sizes
    $stmt = $pdo->prepare("SELECT SUM(stock) as total_stock FROM product_sizes WHERE product_id = ?");
    $stmt->execute([(int)$product_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? (int)$result['total_stock'] : 0;
}

/**
 * Check if product is in stock
 */
function isProductInStock($pdo, $product_id, $size = null, $quantity = 1) {
    $stock = getProductStock($pdo, $product_id, $size);
    return $stock >= $quantity;
}

/**
 * Check if product exists and is available
 */
function isProductAvailable($pdo, $product_id, $size = null, $quantity = 1) {
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
    $stmt->execute([(int)$product_id]);
    
    if (!$stmt->fetch()) {
        return false;
    }
    
    return isProductInStock($pdo, $product_id, $size, $quantity);
}

// ============================================
// ORDER FUNCTIONS
// ============================================

/**
 * Create a new order with updated database structure
 */
function createOrder($pdo, $first_name, $last_name, $customer_phone, $customer_region, $customer_address, $order_notes, $total_price) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO orders 
            (first_name, last_name, customer_phone, customer_region, customer_address, order_notes, total_price, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
        ");
        
        $result = $stmt->execute([
            $first_name,
            $last_name,
            $customer_phone,
            $customer_region,
            $customer_address,
            $order_notes,
            $total_price
        ]);
        
        if ($result) {
            return $pdo->lastInsertId();
        }
        
        return false;
        
    } catch (PDOException $e) {
        error_log("Create order error: " . $e->getMessage());
        return false;
    }
}

/**
 * Add item to order
 */
function addOrderItem($pdo, $order_id, $product_id, $size, $quantity, $unit_price) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, size, quantity, price) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $order_id,
            $product_id,
            $size ?: null, // Use null if size is empty
            $quantity,
            $unit_price
        ]);
        
    } catch (PDOException $e) {
        error_log("Add order item error: " . $e->getMessage());
        return false;
    }
}

// updatestock
function updateStock($pdo, $product_id, $size, $quantity) {
    // Reduce stock for the specific product and size
    $stmt = $pdo->prepare("UPDATE product_sizes SET stock = stock - ? WHERE product_id = ? AND size = ? AND stock >= ?");
    return $stmt->execute([(int)$quantity, (int)$product_id, $size, (int)$quantity]);
}

// ===========================================
// REVIEW FUNCTIONS
// ============================================

/**
 * Save contact review
 */
function saveContactReview($pdo, $name, $email, $message, $rating = null) {
    $stmt = $pdo->prepare("INSERT INTO contact_reviews (customer_name, customer_email, message, rating) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$name, $email, $message, $rating]);
}

// ============================================
// IMAGE HELPER FUNCTIONS
// ============================================

/**
 * Get product image URL with fallback
 */
function productImageUrl($image) {
    $default = 'assets/images/default.png';
    
    if (empty($image)) {
        return $default;
    }

    // Full URL (http/https)
    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }

    // Partial path with upload/ or assets/
    if (preg_match('#^(upload/|assets/images/)#i', $image)) {
        $path = __DIR__ . '/../' . $image;
        if (is_file($path)) {
            return $image;
        }
    }

    // Normal case: just filename
    $image = basename($image);
    $localPath = __DIR__ . '/../upload/' . $image;
    if (is_file($localPath)) {
        return 'upload/' . rawurlencode($image);
    }

    return $default;
}

/**
 * Get category image URL with fallback
 */
function categoryImageUrl($image) {
    $default = 'assets/images/default.png';
    
    if (empty($image)) {
        return $default;
    }

    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }

    $localPath = __DIR__ . '/../upload/' . $image;
    if (is_file($localPath)) {
        return 'upload/' . rawurlencode($image);
    }
    
    $assetsPath = __DIR__ . '/../assets/images/' . $image;
    if (is_file($assetsPath)) {
        return 'assets/images/' . rawurlencode($image);
    }
    
    return $default;
}

// ============================================
// PRICE & DISCOUNT HELPERS
// ============================================

/**
 * Calculate discount percentage
 */
function calculateDiscount($original_price, $sale_price) {
    if (!$original_price || !$sale_price || $sale_price >= $original_price) {
        return 0;
    }
    return round((($original_price - $sale_price) / $original_price) * 100);
}

/**
 * Format price with currency
 */
function formatPrice($price, $currency = 'EGP') {
    return number_format((float)$price, 2) . ' ' . $currency;
}

// ============================================
// PRODUCT CARD RENDERER
// ============================================

/**
 * Render product card HTML
 * Includes out of stock handling
 */
function renderProductCard(array $product, $pdo = null) {
    $id = isset($product['id']) ? (int)$product['id'] : 0;
    $name = htmlspecialchars($product['product_name'] ?? 'Product', ENT_QUOTES);
    $imageUrl = productImageUrl($product['image'] ?? '');
    
    $original = isset($product['original_price']) ? (float)$product['original_price'] : null;
    $sale = isset($product['sale_price']) && $product['sale_price'] !== null ? (float)$product['sale_price'] : null;

    // Check stock if PDO provided
    $inStock = true;
    $totalStock = 0;
    if ($pdo !== null) {
        $totalStock = getProductStock($pdo, $id);
        $inStock = $totalStock > 0;
    }

    // Check if on sale
    $isOnSale = (!empty($product['is_on_sale']) && $product['is_on_sale'] == 1) ||
                ($original !== null && $sale !== null && $sale > 0 && $sale < $original);

    // Price HTML
    if ($isOnSale && $sale !== null && $sale > 0) {
        $priceHtml = "<span class='old-price'>" . ($original !== null ? number_format($original, 2) . " EGP" : "") . "</span>
                      <span class='new-price'>" . number_format($sale, 2) . " EGP</span>";
    } elseif ($original !== null) {
        $priceHtml = "<span class='price'>" . number_format($original, 2) . " EGP</span>";
    } else {
        $priceHtml = "<span class='price'>Contact</span>";
    }

    // Badges
    $badges = '';
    if (!$inStock) {
        $badges .= "<div class='out-of-stock-badge' aria-hidden='true'>Out of Stock</div>";
    } elseif ($isOnSale) {
        $badges .= "<div class='sale-badge' aria-hidden='true'>Sale</div>";
    }

    $productUrl = "product.php?id=" . $id;
    $orderUrl = "order.php?product_id=" . $id;

    // Disable actions if out of stock
    $disabledClass = !$inStock ? 'disabled' : '';
    $disabledAttr = !$inStock ? 'disabled' : '';

    $html = "<div class='product-card {$disabledClass}' 
                data-product-id='{$id}' 
                data-product-name='{$name}' 
                data-product-price='" . ($sale ?? $original ?? 0) . "' 
                data-product-image='" . htmlspecialchars($imageUrl, ENT_QUOTES) . "'
                data-in-stock='" . ($inStock ? '1' : '0') . "'>
                
                {$badges}
                <a class='product-thumb-link' href='" . htmlspecialchars($productUrl, ENT_QUOTES) . "'>
                  <img src='" . htmlspecialchars($imageUrl, ENT_QUOTES) . "' alt='{$name}' loading='lazy'>
                  " . (!$inStock ? "<div class='out-of-stock-overlay'><span>Out of Stock</span></div>" : "") . "
                </a>
                <h3 class='product-title'>{$name}</h3>
                <div class='product-price'>{$priceHtml}</div>
                <div class='product-actions'>
                  <button class='btn-addcart' data-action='cart' aria-label='Add to cart' {$disabledAttr}>
                    <i class='fa-solid fa-cart-shopping'></i>
                  </button>
                  <button class='btn-wishlist' data-action='wishlist' aria-label='Add to wishlist' {$disabledAttr}>
                    <i class='fa-solid fa-heart'></i>
                  </button>
                  <a class='order-now-btn {$disabledClass}' href='" . (!$inStock ? '#' : htmlspecialchars($orderUrl, ENT_QUOTES)) . "'>
                    " . (!$inStock ? 'Out of Stock' : 'Order Now') . "
                  </a>
                </div>
             </div>";

    return $html;
}
?>