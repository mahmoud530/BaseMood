<?php
// ====== BaseMood Admin - Delete Product ======
require_once 'include/auth.php';

// Check if product ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php?error=invalid_id");
    exit;
}

$product_id = (int)$_GET['id'];

try {
    // Delete the product (product_sizes will be deleted automatically due to CASCADE)
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    
    if ($stmt->execute([$product_id])) {
        header("Location: products.php?success=deleted");
        exit;
    } else {
        header("Location: products.php?error=delete_failed");
        exit;
    }
} catch (PDOException $e) {
    error_log("Delete product error: " . $e->getMessage());
    header("Location: products.php?error=delete_failed");
    exit;
}
?>