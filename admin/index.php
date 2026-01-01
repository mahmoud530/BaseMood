<?php
// ====== BaseMood Admin Dashboard ======
require_once __DIR__ . '/include/auth.php';
$page_title = 'Dashboard';

// Get statistics
$stats = getDashboardStats($pdo);
$recent_orders = getRecentOrders($pdo, 5);
$low_stock = getLowStockProducts($pdo, 5);
$out_of_stock = getOutOfStockProducts($pdo, 5);

// Get current admin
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="admin-body">
    <?php include 'include/admin_nav.php'; ?>

    <div class="admin-main">
        <!-- Top Header -->
        <header class="admin-header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1>Dashboard</h1>
            </div>
            <div class="header-right">
                <div class="admin-user">
                    <i class="fas fa-user-circle"></i>
                    <span><?= htmlspecialchars($admin['full_name']) ?></span>
                </div>
                <a href="logout.php" class="btn-logout" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </header>

        <!-- Main Content -->
        <main class="admin-content">
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['total_orders']) ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>

                <div class="stat-card stat-warning">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['pending_orders']) ?></h3>
                        <p>Pending Orders</p>
                    </div>
                </div>

                <div class="stat-card stat-info">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['total_products']) ?></h3>
                        <p>Total Products</p>
                    </div>
                </div>

                <!-- Delivered Revenue -->
                <div class="stat-card stat-success">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= formatPrice($stats['total_revenue']) ?></h3>
                        <p>Total Revenue (Delivered)</p>
                    </div>
                </div>

                <!-- Pending Revenue -->
                <div class="stat-card stat-warning">
                    <div class="stat-icon">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= formatPrice($stats['pending_revenue']) ?></h3>
                        <p>Pending Revenue</p>
                    </div>
                </div>

                <!-- Lost Revenue -->
                <div class="stat-card stat-danger">
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= formatPrice($stats['lost_revenue']) ?></h3>
                        <p>Lost Revenue (Cancelled)</p>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Row -->
            <div class="quick-stats">
                <div class="quick-stat-item">
                    <i class="fas fa-calendar-day"></i>
                    <div>
                        <strong><?= number_format($stats['today_orders']) ?></strong>
                        <span>Today's Orders</span>
                    </div>
                </div>
                <div class="quick-stat-item">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong><?= number_format($stats['low_stock']) ?></strong>
                        <span>Low Stock Items</span>
                    </div>
                </div>
                <div class="quick-stat-item">
                    <i class="fas fa-ban"></i>
                    <div>
                        <strong><?= number_format($stats['out_of_stock']) ?></strong>
                        <span>Out of Stock Items</span>
                    </div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Orders -->
                <div class="content-card">
                    <div class="card-header">
                        <h2><i class="fas fa-shopping-bag"></i> Recent Orders</h2>
                        <a href="orders.php" class="btn-link">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_orders)): ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p>No orders yet</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Customer</th>
                                            <th>Items</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td>
                                                    <a href="order_details.php?id=<?= $order['id'] ?>" class="order-link">
                                                        #<?= $order['id'] ?>
                                                    </a>
                                                </td>
                                                <td><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></td>
                                                <td><?= $order['items_count'] ?> items</td>
                                                <td><?= formatPrice($order['total_price']) ?></td>
                                                <td>
                                                    <span class="badge <?= getStatusBadgeClass($order['status']) ?>">
                                                        <?= $order['status'] ?>
                                                    </span>
                                                </td>
                                                <td><?= timeAgo($order['created_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Low Stock Products -->
                <div class="content-card">
                    <div class="card-header">
                        <h2><i class="fas fa-exclamation-circle"></i> Low Stock Alert</h2>
                        <a href="products.php" class="btn-link">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($low_stock)): ?>
                            <div class="empty-state">
                                <i class="fas fa-check-circle"></i>
                                <p>All products are well stocked</p>
                            </div>
                        <?php else: ?>
                            <div class="low-stock-list">
                                <?php foreach ($low_stock as $item): ?>
                                    <div class="low-stock-item">
                                        <img src="../assets/images/products/<?= htmlspecialchars($item['image']) ?>"
                                            alt="<?= htmlspecialchars($item['product_name']) ?>"
                                            onerror="this.src='../assets/images/default.png'">
                                        <div class="item-info">
                                            <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                            <span>Size: <?= strtoupper($item['size']) ?></span>
                                        </div>
                                        <div class="stock-badge stock-low">
                                            <?= $item['stock'] ?> left
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Out of Stock Products -->
                <div class="content-card">
                    <div class="card-header">
                        <h2><i class="fas fa-exclamation-triangle"></i> Out of Stock Products</h2>
                        <a href="products.php" class="btn-link">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($out_of_stock)): ?>
                            <div class="empty-state">
                                <i class="fas fa-check-circle"></i>
                                <p>No out of stock products</p>
                            </div>
                        <?php else: ?>
                            <div class="low-stock-list">
                                <?php foreach ($out_of_stock as $item): ?>
                                    <div class="low-stock-item">
                                        <img src="../assets/images/products/<?= htmlspecialchars($item['image']) ?>"
                                            alt="<?= htmlspecialchars($item['product_name']) ?>"
                                            onerror="this.src='../assets/images/default.png'">
                                        <div class="item-info">
                                            <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                            <span>Size: <?= strtoupper($item['size']) ?></span>
                                        </div>
                                        <div class="stock-badge stock-out">
                                            Out of Stock
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div> <!-- END content-grid -->

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="actions-grid">
                    <a href="product_add.php" class="action-btn action-primary">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Product</span>
                    </a>
                    <a href="orders.php?status=Pending" class="action-btn action-warning">
                        <i class="fas fa-clock"></i>
                        <span>Pending Orders</span>
                    </a>
                    <a href="products.php" class="action-btn action-info">
                        <i class="fas fa-box"></i>
                        <span>Manage Products</span>
                    </a>
                    <a href="categories.php" class="action-btn action-secondary">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/admin.js"></script>
</body>

</html>