<?php
// ====== BaseMood - products.php (Updated with Stock Support) ======
require_once 'include/connection.php';
require_once 'include/functions.php';
require_once 'include/products_functions.php';

try {
    $categories = getCategories($pdo);
} catch (Exception $e) {
    $categories = [];
}

$page_title = "All Products";
$filters = [];
$error_message = "";

// Process filters
if (!empty($_GET['category'])) {
    $category_id = (int)$_GET['category'];
    if ($category_id > 0) {
        $filters['category_id'] = $category_id;
        $category_info = getCategoryById($pdo, $category_id);
        if ($category_info) {
            $page_title = $category_info['category_name'] . " Products";
        }
    }
}

if (!empty($_GET['season']) && in_array($_GET['season'], ['summer', 'winter'])) {
    $filters['season'] = $_GET['season'];
    $page_title = ucfirst($_GET['season']) . " Collection";
}

if (isset($_GET['sale']) && $_GET['sale'] == '1') {
    $filters['on_sale'] = true;
    $page_title = "Sale Products";
}

if (!empty($_GET['search'])) {
    $search_term = trim($_GET['search']);
    if (strlen($search_term) > 0) {
        $filters['search'] = $search_term;
        $page_title = "Search Results for: " . htmlspecialchars($search_term);
    }
}

// Sorting
$sort_options = [
    'newest' => 'created_at DESC',
    'oldest' => 'created_at ASC',
    'price_low' => 'COALESCE(sale_price, original_price) ASC',
    'price_high' => 'COALESCE(sale_price, original_price) DESC',
    'name_asc' => 'product_name ASC',
    'name_desc' => 'product_name DESC'
];

$sort = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_options) 
        ? $_GET['sort'] : 'newest';
$order_by = $sort_options[$sort];

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$products_per_page = 12;
$offset = ($page - 1) * $products_per_page;

// Get products
try {
    $products = getProductsWithFilters($pdo, $filters, $products_per_page, $offset, $order_by);
    $total_products = countProductsWithFilters($pdo, $filters);
    $total_pages = ceil($total_products / $products_per_page);
} catch (Exception $e) {
    $products = [];
    $total_products = 0;
    $total_pages = 0;
    $error_message = "Error loading products. Please try again later.";
}

function buildUrl($new_params = []) {
    $params = $_GET;
    foreach ($new_params as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    return 'products.php' . (empty($params) ? '' : '?' . http_build_query($params));
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <?php 
    $canonical_url = "https://yourdomain.com/products.php";
    if (!empty($_SERVER['QUERY_STRING'])) {
        $canonical_url .= '?' . htmlspecialchars($_SERVER['QUERY_STRING']);
    }
    $page_description = $page_title . " - Shop premium streetwear at BaseMood.";
    //m7tag a8iero b3d el domain
    $og_image = "https://yourdomain.com/assets/images/og-default.jpg"; 
    ?>

    <title>BaseMood | <?= htmlspecialchars($page_title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($page_description) ?>">

    <link rel="canonical" href="<?= $canonical_url ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= $canonical_url ?>">
    <meta property="og:title" content="<?= htmlspecialchars($page_title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($page_description) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($og_image) ?>">
    <meta property="og:site_name" content="BaseMood">
    <!-- links -->
    <link rel="stylesheet" href="assets/css/root.css">
    <link rel="stylesheet" href="assets/css/nav.css">
    <link rel="stylesheet" href="assets/css/product-card.css">
    <link rel="stylesheet" href="assets/css/products.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <?php include 'include/nav.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1><?= htmlspecialchars($page_title) ?></h1>
            <div class="results-info">
                <?php if ($error_message): ?>
                    <p class="error-message"><?= htmlspecialchars($error_message) ?></p>
                <?php else: ?>
                    <p>Showing <?= count($products) ?> of <?= $total_products ?> products</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Filters Section -->
    <section class="filters-section">
        <div class="container">
            <div class="filters-wrapper">
                <!-- Category Filter -->
                <div class="filter-group">
                    <label>Category:</label>
                    <select name="category" onchange="applyFilter(this)">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>"
                                <?= (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Season Filter -->
                <div class="filter-group">
                    <label>Season:</label>
                    <select name="season" onchange="applyFilter(this)">
                        <option value="">All Seasons</option>
                        <option value="summer" <?= (isset($_GET['season']) && $_GET['season'] == 'summer') ? 'selected' : '' ?>>Summer</option>
                        <option value="winter" <?= (isset($_GET['season']) && $_GET['season'] == 'winter') ? 'selected' : '' ?>>Winter</option>
                    </select>
                </div>

                <!-- Sale Filter -->
                <div class="filter-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="sale" value="1" onchange="applyFilter(this)"
                            <?= (isset($_GET['sale']) && $_GET['sale'] == '1') ? 'checked' : '' ?>>
                        <span>Sale Items Only</span>
                    </label>
                </div>

                <!-- Sort Options -->
                <div class="filter-group">
                    <label>Sort by:</label>
                    <select name="sort" onchange="applyFilter(this)">
                        <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                        <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                        <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Name: Z to A</option>
                    </select>
                </div>

                <a href="products.php" class="clear-filters-btn">
                    <i class="fas fa-times"></i> Clear All
                </a>
            </div>
        </div>
    </section>

    <!-- Products Grid -->
    <section class="products-section">
        <div class="container">
            <?php if (!empty($products)): ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <?= renderProductCard($product, $pdo) ?>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?= buildUrl(['page' => $page - 1]) ?>" class="page-btn prev-btn">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>

                        <div class="page-numbers">
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            if ($start_page == 1) {
                                $end_page = min($total_pages, 5);
                            }
                            
                            if ($end_page == $total_pages) {
                                $start_page = max(1, $total_pages - 4);
                            }
                            
                            if ($start_page > 1): ?>
                                <a href="<?= buildUrl(['page' => 1]) ?>" class="page-btn">1</a>
                                <?php if ($start_page > 2): ?>
                                    <span class="page-dots">...</span>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                <a href="<?= buildUrl(['page' => $i]) ?>" 
                                   class="page-btn <?= ($i == $page) ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($end_page < $total_pages): ?>
                                <?php if ($end_page < $total_pages - 1): ?>
                                    <span class="page-dots">...</span>
                                <?php endif; ?>
                                <a href="<?= buildUrl(['page' => $total_pages]) ?>" class="page-btn"><?= $total_pages ?></a>
                            <?php endif; ?>
                        </div>

                        <?php if ($page < $total_pages): ?>
                            <a href="<?= buildUrl(['page' => $page + 1]) ?>" class="page-btn next-btn">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-products">
                    <div class="no-products-content">
                        <i class="fas fa-box-open"></i>
                        <h3>No products found</h3>
                        <?php if (!empty($filters)): ?>
                            <p>No products match your current filters.</p>
                            <a href="products.php" class="cta-btn">View All Products</a>
                        <?php else: ?>
                            <p>We're working on adding new products. Check back soon!</p>
                            <a href="index.php" class="cta-btn">Return to Home</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        function applyFilter(element) {
            const urlParams = new URLSearchParams(window.location.search);

            if (element.type === 'checkbox') {
                if (element.checked) {
                    urlParams.set(element.name, element.value);
                } else {
                    urlParams.delete(element.name);
                }
            } else {
                if (element.value) {
                    urlParams.set(element.name, element.value);
                } else {
                    urlParams.delete(element.name);
                }
            }

            urlParams.delete('page');
            const newUrl = 'products.php' + (urlParams.toString() ? '?' + urlParams.toString() : '');
            window.location.href = newUrl;
        }
    </script>

    <script src="assets/js/store.js"></script>
</body>
</html>