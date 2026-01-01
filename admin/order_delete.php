<?php
// ====== BaseMood Admin - Delete Order ======
require_once 'include/auth.php';

// Check if order ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: orders.php?error=invalid_id");
    exit;
}

$order_id = (int)$_GET['id'];

// Delete the order
if (deleteOrder($pdo, $order_id)) {
    header("Location: orders.php?success=deleted");
    exit;
} else {
    header("Location: orders.php?error=delete_failed");
    exit;
}
?>