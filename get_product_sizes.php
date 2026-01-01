<?php
// ====== BaseMood - get_product_sizes.php (API) ======
header('Content-Type: application/json');

require_once 'include/connection.php';
require_once 'include/products_functions.php';

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    echo json_encode([]);
    exit;
}

try {
    $sizes = getSizesForProduct($pdo, $product_id);
    echo json_encode($sizes);
} catch (Exception $e) {
    error_log("Get Sizes Error: " . $e->getMessage());
    echo json_encode([]);
}
?>