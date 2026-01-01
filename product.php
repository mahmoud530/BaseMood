<?php
// ====== BaseMood - product.php (Fixed & Optimized) ======
session_start();

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'include/connection.php';
require_once 'include/functions.php';
require_once 'include/products_functions.php';

// Get and validate product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    header('Location: products.php');
    exit;
}

// Get product details with error handling
try {
    $product = getProductWithDetails($pdo, $product_id);
    
    if (!$product) {
        http_response_code(404);
        header('Location: products.php?error=not_found');
        exit;
    }
    
    // Get sizes and related products
    $sizes = getSizesForProduct($pdo, $product_id);
    $related_products = getRelatedProducts($pdo, $product['category_id'], $product_id, 4);
    
    // Check total stock
    $total_stock = getProductStock($pdo, $product_id);
    $has_stock = $total_stock > 0;
    
    // Check if sizes are required (if there are sizes with stock)
    $sizes_required = !empty($sizes);
    
} catch (Exception $e) {
    error_log("Product Details Error: " . $e->getMessage());
    http_response_code(500);
    header('Location: products.php?error=server_error');
    exit;
}

// Price calculations
$original_price = (float)$product['original_price'];
$sale_price = !empty($product['sale_price']) ? (float)$product['sale_price'] : null;
$final_price = $sale_price ?? $original_price;
$is_on_sale = $sale_price && $sale_price > 0 && $sale_price < $original_price;
$discount_percent = $is_on_sale ? calculateDiscount($original_price, $sale_price) : 0;

// Handle multiple images
$product_images = [];
if (!empty($product['image'])) {
    $images_string = trim($product['image']);
    $product_images = array_filter(array_map('trim', explode(',', $images_string)));
}
if (empty($product_images)) {
    $product_images = ['default.png'];
}

// Page meta and SEO
$page_title = htmlspecialchars($product['product_name']) . ' - BaseMood';
$page_description = !empty($product['description']) ? 
    htmlspecialchars(substr(strip_tags($product['description']), 0, 160)) : 
    'Shop ' . htmlspecialchars($product['product_name']) . ' at BaseMood. Quality fashion with competitive prices.';

// Canonical URL
$canonical_url = "https://" . $_SERVER['HTTP_HOST'] . "/product.php?id=" . $product_id;
$og_image = productImageUrl($product_images[0]);
if (!filter_var($og_image, FILTER_VALIDATE_URL)) {
    $og_image = "https://" . $_SERVER['HTTP_HOST'] . "/" . $og_image;
}

// Schema markup data
$schema_data = [
    "@context" => "https://schema.org/",
    "@type" => "Product",
    "name" => $product['product_name'],
    "description" => $product['description'] ?? '',
    "image" => array_map(function($img) { 
        return productImageUrl($img); 
    }, $product_images),
    "brand" => [
        "@type" => "Brand",
        "name" => "BaseMood"
    ],
    "sku" => "BM" . str_pad($product_id, 4, '0', STR_PAD_LEFT),
    "offers" => [
        "@type" => "Offer",
        "price" => $final_price,
        "priceCurrency" => "EGP",
        "availability" => $has_stock ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
        "url" => $canonical_url,
        "seller" => [
            "@type" => "Organization",
            "name" => "BaseMood"
        ]
    ]
];

if (!empty($product['category_name'])) {
    $schema_data["category"] = $product['category_name'];
}

if ($is_on_sale) {
    $schema_data["offers"]["priceValidUntil"] = date('Y-m-d', strtotime('+30 days'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Primary Meta Tags -->
    <title><?= $page_title ?></title>
    <meta name="description" content="<?= $page_description ?>">
    <meta name="keywords" content="<?= htmlspecialchars($product['product_name']) ?>, <?= htmlspecialchars($product['category_name'] ?? 'fashion') ?>, BaseMood, streetwear, clothing">
    <link rel="canonical" href="<?= $canonical_url ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="product">
    <meta property="og:url" content="<?= $canonical_url ?>">
    <meta property="og:title" content="<?= $page_title ?>">
    <meta property="og:description" content="<?= $page_description ?>">
    <meta property="og:image" content="<?= htmlspecialchars($og_image) ?>">
    <meta property="og:image:width" content="800">
    <meta property="og:image:height" content="600">
    <meta property="og:site_name" content="BaseMood">
    
    <!-- Schema.org JSON-LD -->
    <script type="application/ld+json">
    <?= json_encode($schema_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
    </script>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="assets/css/root.css">
    <link rel="stylesheet" href="assets/css/nav.css">
    <link rel="stylesheet" href="assets/css/product-card.css">
    <link rel="stylesheet" href="assets/css/product-details.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Performance optimizations -->
    <link rel="preload" href="assets/css/root.css" as="style">
    <link rel="preload" href="<?= productImageUrl($product_images[0]) ?>" as="image">
</head>
<body>
    <!-- Navigation -->
    <?php include 'include/nav.php'; ?>

    <!-- Main Product Section -->
    <main class="product-details-page">
        <div class="container">
            <!-- Breadcrumb -->
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="index.php">Home</a>
                <span>/</span>
                <a href="products.php">Products</a>
                <?php if (!empty($product['category_name'])): ?>
                    <span>/</span>
                    <a href="products.php?category=<?= $product['category_id'] ?>">
                        <?= htmlspecialchars($product['category_name']) ?>
                    </a>
                <?php endif; ?>
                <span>/</span>
                <span aria-current="page"><?= htmlspecialchars($product['product_name']) ?></span>
            </nav>

            <!-- Product Details Grid -->
            <div class="product-details-container">
                
                <!-- Product Images Section -->
                <div class="product-images-section">
                    <div class="main-image-wrapper">
                        <?php if ($is_on_sale && $discount_percent > 0): ?>
                            <div class="discount-badge" aria-label="<?= $discount_percent ?>% discount">-<?= $discount_percent ?>%</div>
                        <?php endif; ?>
                        
                        <?php if (!$has_stock): ?>
                            <div class="stock-badge out-of-stock" aria-label="Product out of stock">Out of Stock</div>
                        <?php endif; ?>
                        
                        <img src="<?= productImageUrl($product_images[0]) ?>" 
                             alt="<?= htmlspecialchars($product['product_name']) ?>" 
                             id="mainProductImage"
                             class="main-product-image"
                             loading="eager"
                             width="500"
                             height="500">
                    </div>
                    
                    <!-- Image Thumbnails -->
                    <?php if (count($product_images) > 1): ?>
                        <div class="image-thumbnails" role="tablist" aria-label="Product images">
                            <?php foreach ($product_images as $index => $image): ?>
                                <button type="button" 
                                        class="thumbnail-btn <?= $index === 0 ? 'active' : '' ?>" 
                                        onclick="changeImage('<?= productImageUrl($image) ?>', this)"
                                        role="tab"
                                        aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"
                                        aria-controls="mainProductImage"
                                        aria-label="View image <?= $index + 1 ?> of <?= count($product_images) ?>">
                                    <img src="<?= productImageUrl($image) ?>" 
                                         alt="<?= htmlspecialchars($product['product_name']) ?> view <?= $index + 1 ?>"
                                         loading="lazy"
                                         width="80"
                                         height="80">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Product Info Section -->
                <div class="product-info-section">
                    
                    <!-- Hidden product card for store.js integration -->
                    <div class="product-card" 
                         data-product-id="<?= $product_id ?>"
                         data-product-name="<?= htmlspecialchars($product['product_name']) ?>"
                         data-product-price="<?= $final_price ?>"
                         data-product-image="<?= productImageUrl($product_images[0]) ?>"
                         data-in-stock="<?= $has_stock ? '1' : '0' ?>"
                         style="display: none;">
                    </div>
                    
                    <!-- Product Title -->
                    <h1 class="product-title"><?= htmlspecialchars($product['product_name']) ?></h1>
                    
                    <!-- Category Link -->
                    <?php if (!empty($product['category_name'])): ?>
                        <div class="product-category">
                            <a href="products.php?category=<?= $product['category_id'] ?>" aria-label="View all <?= htmlspecialchars($product['category_name']) ?> products">
                                <?= htmlspecialchars($product['category_name']) ?>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Price Section -->
                    <div class="price-section" aria-label="Product pricing">
                        <?php if ($is_on_sale): ?>
                            <span class="original-price" aria-label="Original price"><?= formatPrice($original_price) ?></span>
                            <span class="sale-price" aria-label="Sale price"><?= formatPrice($sale_price) ?></span>
                            <span class="savings" aria-label="Amount saved">You save <?= formatPrice($original_price - $sale_price) ?></span>
                        <?php else: ?>
                            <span class="current-price" aria-label="Current price"><?= formatPrice($original_price) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Stock Status -->
                    <div class="stock-status" role="status" aria-live="polite">
                        <?php if ($has_stock): ?>
                            <?php if ($total_stock <= 5): ?>
                                <span class="low-stock" aria-label="Low stock warning">Only <?= $total_stock ?> left in stock</span>
                            <?php else: ?>
                                <span class="in-stock" aria-label="Product availability">In Stock</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="out-of-stock" aria-label="Product availability">Out of Stock</span>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <?php if (!empty($product['description'])): ?>
                        <div class="product-description">
                            <h3>Description</h3>
                            <div class="description-content">
                                <?= nl2br(htmlspecialchars($product['description'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Size Selection -->
                    <?php if (!empty($sizes) && $has_stock): ?>
                        <div class="size-selection">
                            <h3 id="size-selection-heading">Select Size <?= $sizes_required ? '<span class="required">*</span>' : '' ?></h3>
                            <div class="size-options" role="radiogroup" aria-labelledby="size-selection-heading">
                                <?php foreach ($sizes as $size): ?>
                                    <?php $size_available = $size['stock'] > 0; ?>
                                    <label class="size-option <?= !$size_available ? 'disabled' : '' ?>">
                                        <input type="radio" 
                                               name="product_size" 
                                               value="<?= htmlspecialchars($size['size']) ?>"
                                               data-stock="<?= $size['stock'] ?>"
                                               <?= !$size_available ? 'disabled aria-disabled="true"' : '' ?>
                                               onchange="handleSizeChange()"
                                               aria-describedby="size-<?= htmlspecialchars($size['size']) ?>-status">
                                        <span class="size-label"><?= strtoupper($size['size']) ?></span>
                                        <?php if (!$size_available): ?>
                                            <small class="size-status" id="size-<?= htmlspecialchars($size['size']) ?>-status">Out of Stock</small>
                                        <?php elseif ($size['stock'] <= 3): ?>
                                            <small class="size-status" id="size-<?= htmlspecialchars($size['size']) ?>-status">Only <?= $size['stock'] ?> left</small>
                                        <?php endif; ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <div id="sizeError" class="size-error" style="display: none;" role="alert" aria-live="polite">
                                Please select a size
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Quantity Selector -->
                    <?php if ($has_stock): ?>
                        <div class="quantity-section">
                            <h3 id="quantity-heading">Quantity</h3>
                            <div class="quantity-selector" role="group" aria-labelledby="quantity-heading">
                                <button type="button" 
                                        class="qty-btn" 
                                        onclick="updateQuantity(-1)"
                                        aria-label="Decrease quantity">-</button>
                                <input type="number" 
                                       id="productQuantity" 
                                       value="1" 
                                       min="1" 
                                       max="<?= min($total_stock, 10) ?>" 
                                       readonly
                                       aria-label="Product quantity">
                                <button type="button" 
                                        class="qty-btn" 
                                        onclick="updateQuantity(1)"
                                        aria-label="Increase quantity">+</button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="product-actions" role="group" aria-label="Product actions">
                        <?php if ($has_stock): ?>
                            <button type="button" 
                                    class="btn btn-cart" 
                                    data-action="cart"
                                    id="addToCartBtn"
                                    <?= $sizes_required ? 'disabled aria-disabled="true"' : '' ?>
                                    aria-label="Add to shopping cart">
                                <i class="fas fa-cart-shopping" aria-hidden="true"></i>
                                <span>Add to Cart</span>
                            </button>
                        <?php else: ?>
                            <button type="button" 
                                    class="btn btn-disabled" 
                                    disabled 
                                    aria-disabled="true"
                                    aria-label="Product out of stock">
                                <i class="fas fa-times" aria-hidden="true"></i>
                                <span>Out of Stock</span>
                            </button>
                        <?php endif; ?>
                        
                        <button type="button" 
                                class="btn btn-wishlist" 
                                data-action="wishlist"
                                aria-label="Add to wishlist">
                            <i class="fas fa-heart" aria-hidden="true"></i>
                            <span>Add to Wishlist</span>
                        </button>
                        
                        <?php if ($has_stock): ?>
                            <!-- FIXED: Remove CSRF from URL -->
                            <a href="order.php?product_id=<?= $product_id ?>" 
                               class="btn btn-order"
                               id="orderNowBtn"
                               aria-label="Order this product now">
                                <i class="fas fa-bolt" aria-hidden="true"></i>
                                <span>Order Now</span>
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Product Meta Info -->
                    <div class="product-meta" aria-label="Product information">
                        <div class="meta-item">
                            <strong>SKU:</strong> <span>BM<?= str_pad($product_id, 4, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <?php if (!empty($product['season'])): ?>
                            <div class="meta-item">
                                <strong>Season:</strong> <span><?= htmlspecialchars(ucfirst($product['season'])) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="meta-item">
                            <strong>Category:</strong> 
                            <a href="products.php?category=<?= $product['category_id'] ?>">
                                <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?>
                            </a>
                        </div>
                        <?php if ($has_stock): ?>
                            <div class="meta-item">
                                <strong>Availability:</strong> <span class="in-stock-text">In Stock</span>
                            </div>
                        <?php else: ?>
                            <div class="meta-item">
                                <strong>Availability:</strong> <span class="out-of-stock-text">Out of Stock</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
        <section class="related-products-section" aria-labelledby="related-heading">
            <div class="container">
                <div class="section-header">
                    <h2 id="related-heading">You might also like</h2>
                    <?php if (!empty($product['category_name'])): ?>
                        <a href="products.php?category=<?= $product['category_id'] ?>" 
                           class="view-all-link"
                           aria-label="View all <?= htmlspecialchars($product['category_name']) ?> products">
                            View All <?= htmlspecialchars($product['category_name']) ?>
                            <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="products-grid" role="list">
                    <?php foreach ($related_products as $related): ?>
                        <div role="listitem">
                            <?= renderProductCard($related, $pdo) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- JavaScript -->
    <script>
        // Global variables
        let maxQuantity = <?= min($total_stock, 10) ?>;
        const sizesRequired = <?= $sizes_required ? 'true' : 'false' ?>;
        
        // Change main image
        function changeImage(newSrc, thumbnail) {
            const mainImage = document.getElementById('mainProductImage');
            if (mainImage && newSrc) {
                mainImage.src = newSrc;
                
                document.querySelectorAll('.thumbnail-btn').forEach(btn => {
                    btn.classList.remove('active');
                    btn.setAttribute('aria-selected', 'false');
                });
                
                if (thumbnail) {
                    thumbnail.classList.add('active');
                    thumbnail.setAttribute('aria-selected', 'true');
                }
            }
        }

        // Update quantity
        function updateQuantity(change) {
            const quantityInput = document.getElementById('productQuantity');
            if (!quantityInput) return;
            
            const currentValue = parseInt(quantityInput.value) || 1;
            const selectedSize = document.querySelector('input[name="product_size"]:checked');
            
            let currentMax = maxQuantity;
            if (selectedSize && selectedSize.dataset.stock) {
                currentMax = Math.min(parseInt(selectedSize.dataset.stock), 10);
            }
            
            const newValue = Math.max(1, Math.min(currentMax, currentValue + change));
            quantityInput.value = newValue;
            quantityInput.max = currentMax;
            quantityInput.setAttribute('aria-label', `Product quantity: ${newValue}`);
            
            updateProductData();
        }

        // Handle size selection
        function handleSizeChange() {
            const selectedSize = document.querySelector('input[name="product_size"]:checked');
            const cartBtn = document.getElementById('addToCartBtn');
            const orderBtn = document.getElementById('orderNowBtn');
            const sizeError = document.getElementById('sizeError');
            const quantityInput = document.getElementById('productQuantity');
            
            if (selectedSize) {
                const sizeStock = parseInt(selectedSize.dataset.stock) || 0;
                
                if (cartBtn) {
                    cartBtn.disabled = false;
                    cartBtn.setAttribute('aria-disabled', 'false');
                }
                if (orderBtn) {
                    orderBtn.classList.remove('disabled');
                    orderBtn.style.pointerEvents = 'auto';
                }
                if (sizeError) sizeError.style.display = 'none';
                
                const newMax = Math.min(sizeStock, 10);
                if (quantityInput) {
                    quantityInput.max = newMax;
                    if (parseInt(quantityInput.value) > newMax) {
                        quantityInput.value = newMax;
                    }
                }
                maxQuantity = newMax;
                
            } else if (sizesRequired) {
                if (cartBtn) {
                    cartBtn.disabled = true;
                    cartBtn.setAttribute('aria-disabled', 'true');
                }
                if (orderBtn) {
                    orderBtn.classList.add('disabled');
                    orderBtn.style.pointerEvents = 'none';
                }
            }
            
            updateProductData();
        }

        // Update product data for store.js
        function updateProductData() {
            const productCard = document.querySelector('.product-card');
            if (!productCard) return;
            
            const selectedSize = document.querySelector('input[name="product_size"]:checked');
            const quantity = document.getElementById('productQuantity');
            
            if (selectedSize) {
                productCard.dataset.productSize = selectedSize.value;
            }
            
            if (quantity) {
                productCard.dataset.productQuantity = quantity.value;
            }
        }

        // Integration with store.js
        function handleProductDetailsActions() {
            const productCard = document.querySelector('.product-card');
            if (!productCard) return;

            // Cart button
            const cartBtn = document.getElementById('addToCartBtn');
            if (cartBtn) {
                cartBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const sizeInputs = document.querySelectorAll('input[name="product_size"]');
                    if (sizesRequired && sizeInputs.length > 0) {
                        const selectedSize = document.querySelector('input[name="product_size"]:checked');
                        if (!selectedSize) {
                            if (window.showToast) {
                                showToast('Please select a size first', 'warning');
                            }
                            sizeInputs[0].focus();
                            return;
                        }
                    }
                    
                    updateProductData();
                    
                    if (window.extractProductData && window.addToCart) {
                        const product = extractProductData(productCard);
                        addToCart(product, cartBtn);
                        updateProductDetailsButtons();
                    }
                });
            }

            // Wishlist button
            const wishlistBtn = document.querySelector('[data-action="wishlist"]');
            if (wishlistBtn) {
                wishlistBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    updateProductData();
                    
                    if (window.extractProductData && window.addToWishlist) {
                        const product = extractProductData(productCard);
                        addToWishlist(product, wishlistBtn);
                        updateProductDetailsButtons();
                    }
                });
            }

            // Order button - Add size validation
            const orderBtn = document.getElementById('orderNowBtn');
            if (orderBtn && sizesRequired) {
                orderBtn.addEventListener('click', function(e) {
                    const sizeInputs = document.querySelectorAll('input[name="product_size"]');
                    if (sizeInputs.length > 0) {
                        const selectedSize = document.querySelector('input[name="product_size"]:checked');
                        if (!selectedSize) {
                            e.preventDefault();
                            if (window.showToast) {
                                showToast('Please select a size first', 'warning');
                            }
                            sizeInputs[0].focus();
                            return false;
                        }
                        
                        // Add size to URL
                        const url = new URL(orderBtn.href);
                        url.searchParams.set('size', selectedSize.value);
                        orderBtn.href = url.toString();
                    }
                });
            }
        }

        // Update button states
        function updateProductDetailsButtons() {
            const productCard = document.querySelector('.product-card');
            if (!productCard) return;
            
            const productId = parseInt(productCard.dataset.productId);
            const productSize = productCard.dataset.productSize || null;
            
            try {
                const cart = JSON.parse(localStorage.getItem('basemood_cart') || '[]');
                const wishlist = JSON.parse(localStorage.getItem('basemood_wishlist') || '[]');
                
                const cartBtn = document.getElementById('addToCartBtn');
                if (cartBtn) {
                    const inCart = cart.some(item => 
                        item.id === productId && (item.size === productSize || (!item.size && !productSize))
                    );
                    cartBtn.classList.toggle('active-cart', inCart);
                }
                
                const wishlistBtn = document.querySelector('[data-action="wishlist"]');
                if (wishlistBtn) {
                    const inWishlist = wishlist.some(item => item.id === productId);
                    wishlistBtn.classList.toggle('active-wishlist', inWishlist);
                }
            } catch (error) {
                console.warn('Error updating button states:', error);
            }
        }

        // Initialize
        function initializeProductDetailsButtons() {
            updateProductDetailsButtons();
            
            document.querySelectorAll('input[name="product_size"]').forEach(input => {
                input.addEventListener('change', function() {
                    setTimeout(updateProductDetailsButtons, 10);
                });
            });
        }

        // Page initialization
        document.addEventListener('DOMContentLoaded', function() {
            try {
                updateProductData();
                
                const sizeInputs = document.querySelectorAll('input[name="product_size"]');
                const cartBtn = document.getElementById('addToCartBtn');
                const orderBtn = document.getElementById('orderNowBtn');
                
                if (sizesRequired && sizeInputs.length > 0 && cartBtn) {
                    cartBtn.disabled = true;
                    cartBtn.setAttribute('aria-disabled', 'true');
                }
                
                if (sizesRequired && sizeInputs.length > 0 && orderBtn) {
                    orderBtn.classList.add('disabled');
                    orderBtn.style.pointerEvents = 'none';
                }

                setTimeout(() => {
                    handleProductDetailsActions();
                    initializeProductDetailsButtons();
                }, 100);
                
                window.addEventListener('pageshow', function(event) {
                    setTimeout(updateProductDetailsButtons, 50);
                });
                
            } catch (error) {
                console.error('Error initializing product page:', error);
            }
        });

        // Performance: Lazy load thumbnails
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.classList.remove('lazy');
                            observer.unobserve(img);
                        }
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }
    </script>

    <!-- Load store.js for cart/wishlist functionality -->
    <script src="assets/js/store.js" defer></script>
</body>
</html>