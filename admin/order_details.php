<?php
// ====== BaseMood Admin - Order Details ======
require_once 'include/auth.php';

// Get order ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: orders.php?error=invalid_id");
    exit;
}

$order_id = (int)$_GET['id'];

// Handle status update BEFORE getting order details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    
    if (updateOrderStatus($pdo, $order_id, $new_status)) {
        // Redirect to GET request to prevent resubmission
        header("Location: order_details.php?id={$order_id}&success=status_updated");
        exit;
    } else {
        // Redirect with error
        header("Location: order_details.php?id={$order_id}&error=status_update_failed");
        exit;
    }
}

// Handle admin notes update BEFORE getting order details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notes'])) {
    $admin_notes = trim($_POST['admin_notes']);
    
    if (updateOrderNotes($pdo, $order_id, $admin_notes)) {
        // Redirect to GET request to prevent resubmission
        header("Location: order_details.php?id={$order_id}&success=notes_updated");
        exit;
    } else {
        // Redirect with error
        header("Location: order_details.php?id={$order_id}&error=notes_update_failed");
        exit;
    }
}

// Get order details AFTER handling POST requests
$order = getOrderDetails($pdo, $order_id);

if (!$order) {
    header("Location: orders.php?error=order_not_found");
    exit;
}

$page_title = "Order #" . $order_id;
$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - BaseMood Admin</title>
    <link rel="stylesheet" href="../assets/css/root.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/order_details.css">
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
                <h1>Order Details</h1>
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
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="index.php"><i class="fas fa-home"></i> Dashboard</a>
                <i class="fas fa-chevron-right"></i>
                <a href="orders.php">Orders</a>
                <i class="fas fa-chevron-right"></i>
                <span>Order #<?= $order_id ?></span>
            </div>

            <!-- Success Alerts -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php
                    switch ($_GET['success']) {
                        case 'status_updated':
                            echo "Order status updated successfully";
                            break;
                        case 'notes_updated':
                            echo "Admin notes updated successfully";
                            break;
                        default:
                            echo "Operation completed successfully";
                    }
                    ?>
                </div>
            <?php endif; ?>

            <!-- Error Alerts -->
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php
                    switch ($_GET['error']) {
                        case 'status_update_failed':
                            echo "Failed to update order status";
                            break;
                        case 'notes_update_failed':
                            echo "Failed to update admin notes";
                            break;
                        default:
                            echo "An error occurred";
                    }
                    ?>
                </div>
            <?php endif; ?>

            <!-- Order Header -->
            <div class="order-header-card">
                <div class="order-header-left">
                    <h2>Order #<?= $order_id ?></h2>
                    <span class="badge <?= getStatusBadgeClass($order['status']) ?>">
                        <?= $order['status'] ?>
                    </span>
                </div>
                <div class="order-header-right">
                    <button onclick="window.print()" class="btn-action btn-secondary">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <a href="orders.php" class="btn-action btn-primary">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                </div>
            </div>

            <!-- Main Grid -->
            <div class="order-details-grid">
                <!-- Left Column -->
                <div class="order-details-left">
                    <!-- Customer Information -->
                    <div class="content-card">
                        <div class="card-header">
                            <h3><i class="fas fa-user"></i> Customer Information</h3>
                        </div>
                        <div class="card-body">
                            <div class="info-group">
                                <label>Name:</label>
                                <span><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></span>
                            </div>
                            <div class="info-group">
                                <label>Phone:</label>
                                <span>
                                    <i class="fas fa-phone"></i>
                                    <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>">
                                        <?= htmlspecialchars($order['customer_phone']) ?>
                                    </a>
                                </span>
                            </div>
                            <div class="info-group">
                                <label>Region:</label>
                                <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($order['customer_region']) ?></span>
                            </div>
                            <div class="info-group">
                                <label>Address:</label>
                                <span><?= nl2br(htmlspecialchars($order['customer_address'])) ?></span>
                            </div>
                            <?php if (!empty($order['order_notes'])): ?>
                                <div class="info-group">
                                    <label>Customer Notes:</label>
                                    <span><?= nl2br(htmlspecialchars($order['order_notes'])) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="content-card">
                        <div class="card-header">
                            <h3><i class="fas fa-box"></i> Order Items</h3>
                            <span class="badge badge-secondary"><?= count($order['items']) ?> items</span>
                        </div>
                        <div class="card-body">
                            <div class="order-items-list">
                                <?php foreach ($order['items'] as $item): ?>
                                    <div class="order-item">
                                        <div class="item-image">
                                            <img src="../assets/images/products/<?= htmlspecialchars($item['image']) ?>"
                                                alt="<?= htmlspecialchars($item['product_name']) ?>"
                                                onerror="this.src='../assets/images/default.png'">
                                        </div>
                                        <div class="item-details">
                                            <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                                            <div class="item-meta">
                                                <span class="item-size">Size: <?= strtoupper($item['size']) ?></span>
                                                <span class="item-quantity">Qty: <?= $item['quantity'] ?></span>
                                            </div>
                                        </div>
                                        <div class="item-price">
                                            <span class="price-label">Price:</span>
                                            <span class="price-value"><?= formatPrice($item['price']) ?></span>
                                            <span class="price-total">
                                                Total: <?= formatPrice($item['price'] * $item['quantity']) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Order Total -->
                            <div class="order-total">
                                <div class="total-row">
                                    <span>Subtotal:</span>
                                    <span><?= formatPrice($order['total_price']) ?></span>
                                </div>
                                <div class="total-row total-final">
                                    <span>Total:</span>
                                    <span><?= formatPrice($order['total_price']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="order-details-right">
                    <!-- Order Status -->
                    <div class="content-card">
                        <div class="card-header">
                            <h3><i class="fas fa-tasks"></i> Order Status</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" class="status-form" id="statusForm">
                                <div class="form-group">
                                    <label>Current Status:</label>
                                    <select name="status" class="form-control" id="statusSelect" onchange="showStatusModal(this)">
                                        <option value="Pending" <?= $order['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="Processing" <?= $order['status'] === 'Processing' ? 'selected' : '' ?>>Processing</option>
                                        <option value="Shipped" <?= $order['status'] === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                                        <option value="Delivered" <?= $order['status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                        <option value="Cancelled" <?= $order['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                </div>
                                <input type="hidden" name="update_status" value="1">
                            </form>

                            <!-- Status Timeline -->
                            <div class="status-timeline">
                                <div class="timeline-item <?= in_array($order['status'], ['Pending', 'Processing', 'Shipped', 'Delivered']) ? 'active' : '' ?>">
                                    <div class="timeline-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <strong>Pending</strong>
                                        <small>Order received</small>
                                    </div>
                                </div>

                                <div class="timeline-item <?= in_array($order['status'], ['Processing', 'Shipped', 'Delivered']) ? 'active' : '' ?>">
                                    <div class="timeline-icon">
                                        <i class="fas fa-cog"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <strong>Processing</strong>
                                        <small>Order is being prepared</small>
                                    </div>
                                </div>

                                <div class="timeline-item <?= in_array($order['status'], ['Shipped', 'Delivered']) ? 'active' : '' ?>">
                                    <div class="timeline-icon">
                                        <i class="fas fa-truck"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <strong>Shipped</strong>
                                        <small>Order is on the way</small>
                                    </div>
                                </div>

                                <div class="timeline-item <?= $order['status'] === 'Delivered' ? 'active' : '' ?>">
                                    <div class="timeline-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <strong>Delivered</strong>
                                        <small>Order completed</small>
                                    </div>
                                </div>

                                <?php if ($order['status'] === 'Cancelled'): ?>
                                    <div class="timeline-item cancelled active">
                                        <div class="timeline-icon">
                                            <i class="fas fa-times-circle"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <strong>Cancelled</strong>
                                            <small>Order was cancelled</small>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Order Information -->
                    <div class="content-card">
                        <div class="card-header">
                            <h3><i class="fas fa-info-circle"></i> Order Information</h3>
                        </div>
                        <div class="card-body">
                            <div class="info-group">
                                <label>Order ID:</label>
                                <span>#<?= $order['id'] ?></span>
                            </div>
                            <div class="info-group">
                                <label>Order Date:</label>
                                <span><?= date('M d, Y - h:i A', strtotime($order['created_at'])) ?></span>
                            </div>
                            <div class="info-group">
                                <label>Time Ago:</label>
                                <span><?= timeAgo($order['created_at']) ?></span>
                            </div>
                            <div class="info-group">
                                <label>Items Count:</label>
                                <span><?= count($order['items']) ?> items</span>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Notes -->
                    <div class="content-card">
                        <div class="card-header">
                            <h3><i class="fas fa-sticky-note"></i> Admin Notes</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="notesForm">
                                <div class="form-group">
                                    <textarea name="admin_notes" class="form-control" rows="5"
                                        placeholder="Add internal notes about this order..."><?= htmlspecialchars($order['admin_notes'] ?? '') ?></textarea>
                                </div>
                                <button type="submit" name="update_notes" class="btn-primary btn-block">
                                    <i class="fas fa-save"></i> Save Notes
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="content-card">
                        <div class="card-header">
                            <h3><i class="fas fa-tools"></i> Actions</h3>
                        </div>
                        <div class="card-body">
                            <button onclick="window.print()" class="btn-action btn-secondary btn-block">
                                <i class="fas fa-print"></i> Print Order
                            </button>
                            <button onclick="deleteOrderConfirm(<?= $order_id ?>)" class="btn-action btn-danger btn-block">
                                <i class="fas fa-trash"></i> Delete Order
                            </button>
                        </div>
                    </div>
                </div>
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

    <!-- Status Change Confirmation Modal -->
    <div id="status-modal" class="modal">
        <div class="modal-content">
            <h3>Confirm Status Change</h3>
            <p id="status-message">Are you sure you want to change the order status?</p>
            <div class="status-change-info">
                <div class="status-from-to">
                    <span class="status-label">From:</span>
                    <span class="badge <?= getStatusBadgeClass($order['status']) ?>" id="oldStatusBadge">
                        <?= $order['status'] ?>
                    </span>
                </div>
                <div class="status-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>
                <div class="status-from-to">
                    <span class="status-label">To:</span>
                    <span class="badge" id="newStatusBadge"></span>
                </div>
            </div>
            <div class="modal-actions">
                <button onclick="closeStatusModal()" class="btn-secondary">Cancel</button>
                <button onclick="confirmStatusChange()" class="btn-primary">Confirm Change</button>
            </div>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
    <script>
             let orderToDelete = null;
     let originalStatus = '<?= $order['status'] ?>';
     let newStatusToSet = null;
     // Status change functions
     function showStatusModal(selectElement) {
         const newStatus = selectElement.value;
         
         if (newStatus === originalStatus) {
             return; // No change
         }
         newStatusToSet = newStatus;
         // Update modal content
         document.getElementById('status-message').textContent = 
             `Change order status from "${originalStatus}" to "${newStatus}"?`;
         
         // Update the new status badge
         const newStatusBadge = document.getElementById('newStatusBadge');
         newStatusBadge.textContent = newStatus;
         newStatusBadge.className = 'badge ' + getStatusBadgeClass(newStatus);
         // Show modal
         document.getElementById('status-modal').classList.add('active');
     }
     function confirmStatusChange() {
         if (newStatusToSet) {
             document.getElementById('statusForm').submit();
         }
     }
     function closeStatusModal() {
         document.getElementById('status-modal').classList.remove('active');
         // Reset select to original value
         document.getElementById('statusSelect').value = originalStatus;
         newStatusToSet = null;
     }
     // Helper function to get badge class
     function getStatusBadgeClass(status) {
         const classes = {
             'Pending': 'badge-warning',
             'Processing': 'badge-info',
             'Shipped': 'badge-primary',
             'Delivered': 'badge-success',
             'Cancelled': 'badge-danger'
         };
         return classes[status] || 'badge-secondary';
     }
     // Delete order functions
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
     // Close modals on outside click
     document.getElementById('delete-modal').addEventListener('click', function(e) {
         if (e.target === this) {
             closeDeleteModal();
         }
     });
     document.getElementById('status-modal').addEventListener('click', function(e) {
         if (e.target === this) {
             closeStatusModal();
         }
     });
     // Close modals on ESC key
     document.addEventListener('keydown', function(e) {
         if (e.key === 'Escape') {
             closeDeleteModal();
             closeStatusModal();
         }
     });
     // Prevent form resubmission on page refresh
     if (window.history.replaceState) {
         window.history.replaceState(null, null, window.location.href);
     }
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
