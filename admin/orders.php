<?php
// ====== BaseMood Admin - Orders Management ======
require_once './/include//auth.php';

$page_title = 'Orders Management';

// Get filters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get orders
$orders = getOrders($pdo, $status_filter, $search, $per_page, $offset);

// Count total orders for pagination
try {
    $count_sql = "SELECT COUNT(*) as total FROM orders WHERE 1=1";
    $count_params = [];
    
    if ($status_filter && $status_filter !== 'all') {
        $count_sql .= " AND status = ?";
        $count_params[] = $status_filter;
    }
    
    if ($search) {
        $count_sql .= " AND (id = ? OR first_name LIKE ? OR last_name LIKE ? OR customer_phone LIKE ?)";
        $count_params[] = $search;
        $count_params[] = "%{$search}%";
        $count_params[] = "%{$search}%";
        $count_params[] = "%{$search}%";
    }
    
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($count_params);
    $total_orders = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_orders / $per_page);
} catch (PDOException $e) {
    $total_orders = 0;
    $total_pages = 1;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    if (updateOrderStatus($pdo, $order_id, $new_status)) {
        $success_message = "Order status updated successfully";
        header("Location: orders.php?status={$status_filter}&success=updated");
        exit;
    } else {
        $error_message = "Failed to update order status";
    }
}

$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - BaseMood Admin</title>
    <!-- links -->
    <link rel="stylesheet" href="../assets/css/root.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/orders.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="admin-body">
    <?php include 'include/admin_nav.php'; ?>

    <div class="admin-main">
        <header class="admin-header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1>Orders Management</h1>
            </div>
            <div class="header-right">
                <div class="admin-user">
                    <i class="fas fa-user-circle"></i>
                    <span><?= htmlspecialchars($admin['full_name']) ?></span>
                </div>
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </header>

        <main class="admin-content">
            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php
                    if ($_GET['success'] === 'deleted') {
                        echo "Order deleted successfully";
                    } elseif ($_GET['success'] === 'updated') {
                        echo "Order status updated successfully";
                    } else {
                        echo "Operation completed successfully";
                    }
                    ?>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php
                    if ($_GET['error'] === 'delete_failed') {
                        echo "Failed to delete order";
                    } elseif ($_GET['error'] === 'invalid_id') {
                        echo "Invalid order ID";
                    } else {
                        echo "An error occurred";
                    }
                    ?>
            </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="filters-card">
                <form method="GET" class="filters-form">
                    <div class="filter-group">
                        <label>Status:</label>
                        <select name="status" onchange="this.form.submit()">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Orders</option>
                            <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending
                            </option>
                            <option value="Processing" <?= $status_filter === 'Processing' ? 'selected' : '' ?>>
                                Processing</option>
                            <option value="Shipped" <?= $status_filter === 'Shipped' ? 'selected' : '' ?>>Shipped
                            </option>
                            <option value="Delivered" <?= $status_filter === 'Delivered' ? 'selected' : '' ?>>Delivered
                            </option>
                            <option value="Cancelled" <?= $status_filter === 'Cancelled' ? 'selected' : '' ?>>Cancelled
                            </option>
                        </select>
                    </div>

                    <div class="filter-group search-group">
                        <input type="search" name="search" placeholder="Search by Order ID, Name, or Phone..."
                            value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn-search">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>

                    <?php if ($search || $status_filter !== 'all'): ?>
                    <a href="orders.php" class="btn-clear">
                        <i class="fas fa-times"></i> Clear
                    </a>
                    <?php endif; ?>
                </form>

                <div class="results-info">
                    Showing <?= count($orders) ?> of <?= number_format($total_orders) ?> orders
                </div>
            </div>

            <!-- Orders Table -->
            <div class="content-card">
                <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No orders found</h3>
                    <p>Try adjusting your filters</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table orders-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Phone</th>
                                <th>Region</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <a href="order_details.php?id=<?= $order['id'] ?>" class="order-id">
                                        #<?= $order['id'] ?>
                                    </a>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($order['customer_phone']) ?></td>
                                <td><?= htmlspecialchars($order['customer_region']) ?></td>
                                <td>
                                    <span class="items-badge"><?= $order['items_count'] ?></span>
                                </td>
                                <td>
                                    <strong><?= formatPrice($order['total_price']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge <?= getStatusBadgeClass($order['status']) ?>">
                                        <?= $order['status'] ?>
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="date-text"><?= date('M d, Y', strtotime($order['created_at'])) ?></span>
                                    <small><?= timeAgo($order['created_at']) ?></small>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="order_details.php?id=<?= $order['id'] ?>" class="btn-icon btn-primary"
                                            title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn-icon btn-danger"
                                            onclick="deleteOrderConfirm(<?= $order['id'] ?>)" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>"
                        class="page-btn">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                    <?php endif; ?>

                    <?php
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);
                            
                            for ($i = $start; $i <= $end; $i++):
                            ?>
                    <a href="?page=<?= $i ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>"
                        class="page-btn <?= $i === $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>"
                        class="page-btn">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Are you sure you want to delete this order? This action cannot be undone.</p>
            <div class="modal-actions">
                <button onclick="closeDeleteModal()" class="btn-secondary">Cancel</button>
                <button onclick="confirmDelete()" class="btn-danger">Delete Order</button>
            </div>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
    <script>
    let orderToDelete = null;

    function deleteOrderConfirm(orderId) {
        orderToDelete = orderId;
        document.getElementById('delete-modal').classList.add('active');
    }

    function closeDeleteModal() {
        document.getElementById('delete-modal').classList.remove('active');
        orderToDelete = null;
    }

    function confirmDelete() {
        if (orderToDelete) {
            window.location.href = `order_delete.php?id=${orderToDelete}`;
        }
    }

    // Close modal on outside click
    document.getElementById('delete-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeleteModal();
        }
    });

    // Auto-hide alerts after 3 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.3s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 3000);
    </script>
</body>

</html>