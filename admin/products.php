<?php
// ====== BaseMood Admin - Products Management ======
require_once 'include/auth.php';


$page_title = 'Products Management';

// Get filters from URL
$category_filter = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';
$view_mode = $_GET['view'] ?? 'grid'; // grid or table
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Build filters array
$filters = [];
if (isset($_GET['on_sale'])) {
    $filters['is_on_sale'] = true;
}
if (isset($_GET['featured'])) {
    $filters['is_featured'] = true;
}
if (isset($_GET['low_stock'])) {
    $filters['low_stock'] = true;
}
if (isset($_GET['out_stock'])) {
    $filters['out_of_stock'] = true;
}

// Get data using functions
$products = getProducts($pdo, $category_filter, $search, $filters, $per_page, $offset);
$total_products = getTotalProductsCount($pdo, $category_filter, $search, $filters);
$total_pages = ceil($total_products / $per_page);
$categories = getAllCategories($pdo);
$stats = getProductsStats($pdo);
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
    <link rel="stylesheet" href="assets/css/products.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="admin-body">
    <?php include 'include/admin_nav.php'; ?>

    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1>Products Management</h1>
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
            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php
                    switch ($_GET['success']) {
                        case 'added': echo "Product added successfully"; break;
                        case 'updated': echo "Product updated successfully"; break;
                        case 'deleted': echo "Product deleted successfully"; break;
                        default: echo "Operation completed successfully";
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php
                    switch ($_GET['error']) {
                        case 'delete_failed': echo "Failed to delete product"; break;
                        case 'not_found': echo "Product not found"; break;
                        default: echo "An error occurred";
                    }
                    ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <a href="?<?= http_build_query(array_merge($_GET, ['category' => 'all'])) ?>" class="stat-card stat-primary">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['total']) ?></h3>
                        <p>Total Products</p>
                    </div>
                </a>

                <a href="?<?= http_build_query(array_merge($_GET, ['on_sale' => '1'])) ?>" class="stat-card stat-success">
                    <div class="stat-icon">
                        <i class="fas fa-tag"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['on_sale']) ?></h3>
                        <p>On Sale</p>
                    </div>
                </a>

                <a href="?<?= http_build_query(array_merge($_GET, ['featured' => '1'])) ?>" class="stat-card stat-warning">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['featured']) ?></h3>
                        <p>Featured</p>
                    </div>
                </a>

                <a href="?<?= http_build_query(array_merge($_GET, ['low_stock' => '1'])) ?>" class="stat-card stat-danger">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= number_format($stats['low_stock']) ?></h3>
                        <p>Low Stock</p>
                    </div>
                </a>
                    
            </div>

            <!-- Filters & Actions Bar -->
            <div class="products-toolbar">
                <div class="toolbar-left">
                    <form method="GET" class="filters-form" id="filtersForm">
                        <!-- Category Filter -->
                        <div class="filter-group">
                            <select name="category" onchange="this.form.submit()">
                                <option value="all">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Search -->
                        <div class="search-group">
                            <input type="search" 
                                   name="search" 
                                   placeholder="Search products..." 
                                   value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn-search">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>

                        <!-- Keep existing filters -->
                        <?php if (isset($_GET['on_sale'])): ?>
                            <input type="hidden" name="on_sale" value="1">
                        <?php endif; ?>
                        <?php if (isset($_GET['featured'])): ?>
                            <input type="hidden" name="featured" value="1">
                        <?php endif; ?>
                        <?php if (isset($_GET['low_stock'])): ?>
                            <input type="hidden" name="low_stock" value="1">
                        <?php endif; ?>
                        <?php if (isset($_GET['out_stock'])): ?>
                            <input type="hidden" name="out_stock" value="1">
                        <?php endif; ?>
                    </form>

                    <!-- Active Filters -->
                    <?php if (!empty($filters) || $category_filter !== 'all' || $search): ?>
                        <div class="active-filters">
                            <?php if (isset($filters['is_on_sale'])): ?>
                                <span class="filter-tag">On Sale <a href="?<?= http_build_query(array_diff_key($_GET, ['on_sale' => ''])) ?>">×</a></span>
                            <?php endif; ?>
                            <?php if (isset($filters['is_featured'])): ?>
                                <span class="filter-tag">Featured <a href="?<?= http_build_query(array_diff_key($_GET, ['featured' => ''])) ?>">×</a></span>
                            <?php endif; ?>
                            <?php if (isset($filters['low_stock'])): ?>
                                <span class="filter-tag">Low Stock <a href="?<?= http_build_query(array_diff_key($_GET, ['low_stock' => ''])) ?>">×</a></span>
                            <?php endif; ?>
                            <?php if ($search): ?>
                                <span class="filter-tag">Search: "<?= htmlspecialchars($search) ?>" <a href="?<?= http_build_query(array_diff_key($_GET, ['search' => ''])) ?>">×</a></span>
                            <?php endif; ?>
                            <a href="products.php" class="clear-all-filters">Clear All</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="toolbar-right">
                    <!-- View Toggle -->
                    <div class="view-toggle">
                        <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'grid'])) ?>" 
                           class="view-btn <?= $view_mode === 'grid' ? 'active' : '' ?>">
                            <i class="fas fa-th-large"></i>
                        </a>
                        <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'table'])) ?>" 
                           class="view-btn <?= $view_mode === 'table' ? 'active' : '' ?>">
                            <i class="fas fa-list"></i>
                        </a>
                    </div>

                    <!-- Add Product Button -->
                    <a href="product_add.php" class="btn-add-product">
                        <i class="fas fa-plus"></i> Add Product
                    </a>
                </div>
            </div>

            <!-- Products Content -->
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-box"></i> Products</h3>
                    <span class="results-count">
                        <?= number_format($total_products) ?> product<?= $total_products != 1 ? 's' : '' ?> found
                    </span>
                </div>

                <div class="card-body">
                    <?php if (empty($products)): ?>
                        <!-- Empty State -->
                        <div class="empty-state">
                            <i class="fas fa-box-open"></i>
                            <h3>No products found</h3>
                            <p>Try adjusting your filters or add a new product</p>
                            <a href="product_add.php" class="btn-primary">
                                <i class="fas fa-plus"></i> Add Your First Product
                            </a>
                        </div>
                    <?php else: ?>
                        <?php if ($view_mode === 'grid'): ?>
                            <!-- Grid View -->
                            <div class="products-grid">
                                <?php foreach ($products as $product): 
                                    $stock = (int)$product['total_stock'];
                                    $stock_class = $stock == 0 ? 'out' : ($stock <= 5 ? 'low' : 'good');
                                ?>
                                    <div class="product-card">
                                        <div class="product-image-wrapper">
                                            <img src="../assets/images/products/<?= htmlspecialchars($product['image']) ?>" 
                                                 alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                 onerror="this.src='../assets/images/default.png'">
                                            
                                            <div class="product-badges">
                                                <?php if ($product['is_on_sale']): ?>
                                                    <span class="badge badge-success">Sale</span>
                                                <?php endif; ?>
                                                <?php if ($product['is_featured']): ?>
                                                    <span class="badge badge-warning">★ Featured</span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="product-overlay">
                                                <a href="product_edit.php?id=<?= $product['id'] ?>" class="overlay-btn">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button onclick="deleteProduct(<?= $product['id'] ?>)" class="overlay-btn">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="product-details">
                                            <h4 class="product-title"><?= htmlspecialchars($product['product_name']) ?></h4>
                                            
                                            <div class="product-meta">
                                                <span class="product-cat">
                                                    <i class="fas fa-tag"></i>
                                                    <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?>
                                                </span>
                                                <span class="product-id">#<?= $product['id'] ?></span>
                                            </div>

                                            <div class="product-price">
                                                <?php if ($product['is_on_sale'] && $product['sale_price']): ?>
                                                    <span class="price-old"><?= formatPrice($product['original_price']) ?></span>
                                                    <span class="price-sale"><?= formatPrice($product['sale_price']) ?></span>
                                                <?php else: ?>
                                                    <span class="price-current"><?= formatPrice($product['original_price']) ?></span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="product-footer">
                                                <span class="stock-badge stock-<?= $stock_class ?>">
                                                    <i class="fas fa-box"></i>
                                                    <?php if ($stock == 0): ?>
                                                        Out of Stock
                                                    <?php else: ?>
                                                        <?= $stock ?> in stock
                                                    <?php endif; ?>
                                                </span>
                                                <a href="product_edit.php?id=<?= $product['id'] ?>" class="btn-edit-small">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <!-- Table View -->
                            <div class="table-responsive">
                                <table class="data-table products-table">
                                    <thead>
                                        <tr>
                                            <th width="80">Image</th>
                                            <th>Product Name</th>
                                            <th>Category</th>
                                            <th>Price</th>
                                            <th>Stock</th>
                                            <th>Status</th>
                                            <th width="120">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($products as $product): 
                                            $stock = (int)$product['total_stock'];
                                        ?>
                                            <tr>
                                                <td>
                                                    <img src="../assets/images/products/<?= htmlspecialchars($product['image']) ?>" 
                                                         alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                         class="table-product-img"
                                                         onerror="this.src='../assets/images/default.png'">
                                                </td>
                                                <td>
                                                    <strong><?= htmlspecialchars($product['product_name']) ?></strong>
                                                    <br><small class="text-muted">ID: #<?= $product['id'] ?></small>
                                                </td>
                                                <td><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></td>
                                                <td>
                                                    <?php if ($product['is_on_sale'] && $product['sale_price']): ?>
                                                        <span class="price-old"><?= formatPrice($product['original_price']) ?></span><br>
                                                        <span class="price-sale"><?= formatPrice($product['sale_price']) ?></span>
                                                    <?php else: ?>
                                                        <?= formatPrice($product['original_price']) ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    if ($stock == 0) {
                                                        echo '<span class="badge badge-danger">Out</span>';
                                                    } elseif ($stock <= 5) {
                                                        echo '<span class="badge badge-warning">' . $stock . '</span>';
                                                    } else {
                                                        echo '<span class="badge badge-success">' . $stock . '</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php if ($product['is_on_sale']): ?>
                                                        <span class="badge badge-success">Sale</span>
                                                    <?php endif; ?>
                                                    <?php if ($product['is_featured']): ?>
                                                        <span class="badge badge-warning">★</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="product_edit.php?id=<?= $product['id'] ?>" 
                                                           class="btn-icon btn-primary" 
                                                           title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button onclick="deleteProduct(<?= $product['id'] ?>)" 
                                                                class="btn-icon btn-danger" 
                                                                title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-btn">
                                        <i class="fas fa-chevron-left"></i> Previous
                                    </a>
                                <?php endif; ?>

                                <?php
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $page + 2);
                                
                                for ($i = $start; $i <= $end; $i++):
                                ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                       class="page-btn <?= $i === $page ? 'active' : '' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-btn">
                                        Next <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Are you sure you want to delete this product? This action cannot be undone.</p>
            <div class="modal-actions">
                <button onclick="closeModal()" class="btn-secondary">Cancel</button>
                <button onclick="confirmDelete()" class="btn-danger">Delete Product</button>
            </div>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
    <script>
        let productToDelete = null;

        function deleteProduct(id) {
            productToDelete = id;
            document.getElementById('deleteModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('deleteModal').classList.remove('active');
            productToDelete = null;
        }

        function confirmDelete() {
            if (productToDelete) {
                window.location.href = `product_delete.php?id=${productToDelete}`;
            }
        }

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });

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