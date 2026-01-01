<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-header">
        <div class="brand">
            <i class="fas fa-shopping-bag"></i>
            <span>BaseMood</span>
        </div>
        <button class="sidebar-close" id="sidebar-close">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <a href="index.php" class="nav-item <?= $current_page === 'index' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>

        <div class="nav-divider">Orders</div>
        
        <a href="orders.php" class="nav-item <?= $current_page === 'orders' || $current_page === 'order_details' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>All Orders</span>
            <?php
            $pending = getDashboardStats($pdo)['pending_orders'] ?? 0;
            if ($pending > 0):
            ?>
            <span class="badge-count"><?= $pending ?></span>
            <?php endif; ?>
        </a>

        <div class="nav-divider">Products</div>

        <a href="products.php" class="nav-item <?= $current_page === 'products' ? 'active' : '' ?>">
            <i class="fas fa-box"></i>
            <span>All Products</span>
        </a>

        <a href="product_add.php" class="nav-item <?= $current_page === 'product_add' ? 'active' : '' ?>">
            <i class="fas fa-plus-circle"></i>
            <span>Add Product</span>
        </a>

        <a href="categories.php" class="nav-item <?= $current_page === 'categories' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i>
            <span>Categories</span>
        </a>

        <div class="nav-divider">Settings</div>

        <a href="settings.php" class="nav-item <?= $current_page === 'settings' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>

        <a href="../index.php" class="nav-item" target="_blank">
            <i class="fas fa-external-link-alt"></i>
            <span>View Website</span>
        </a>

        <a href="logout.php" class="nav-item nav-logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <p>v1.0.0</p>
    </div>
</aside>