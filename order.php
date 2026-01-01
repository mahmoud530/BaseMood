<?php
// ====== BaseMood - order.php (Fixed & Updated) ======
require_once 'include/connection.php';
require_once 'include/functions.php';
require_once 'include/products_functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$show_success = false;
$order_id = 0;

$egyptian_regions = [
    'Cairo', 'Giza', 'Alexandria', 'Dakahlia', 'Red Sea', 'Beheira', 'Fayoum',
    'Gharbia', 'Ismailia', 'Menofia', 'Minya', 'Qaliubiya', 'New Valley', 'Suez',
    'Aswan', 'Assiut', 'Beni Suef', 'Port Said', 'Damietta', 'Sharkia',
    'South Sinai', 'Kafr El Sheikh', 'Matrouh', 'Luxor', 'Qena', 'North Sinai', 'Sohag'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $errors[] = "Invalid security token. Please refresh and try again.";
    }
    
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_region = trim($_POST['customer_region'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $order_notes = trim($_POST['order_notes'] ?? '');
    $product_id = (int)($_POST['product_id'] ?? 0);
    $size = trim($_POST['size'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if (strlen($first_name) < 2) {
        $errors[] = "First name must be at least 2 characters";
    }
    if (strlen($last_name) < 2) {
        $errors[] = "Last name must be at least 2 characters";
    }
    
    if (!preg_match('/^01[0125][0-9]{8}$/', $customer_phone)) {
        $errors[] = "Please enter a valid Egyptian mobile number (e.g., 01012345678)";
    }
    
    if (empty($customer_region)) {
        $errors[] = "Please select your region";
    } elseif (!in_array($customer_region, $egyptian_regions)) {
        $errors[] = "Invalid region selected";
    }
    
    if (strlen($customer_address) < 10) {
        $errors[] = "Please provide a complete address";
    }
    
    if ($product_id <= 0) {
        $errors[] = "Invalid product";
    }
    
    if ($quantity < 1 || $quantity > 10) {
        $errors[] = "Quantity must be between 1 and 10";
    }
    
    $product = null;
    if (empty($errors)) {
        try {
            $product = getProductById($pdo, $product_id);
            if (!$product) {
                $errors[] = "Product not found";
            }
        } catch (Exception $e) {
            error_log("Order product fetch error: " . $e->getMessage());
            $errors[] = "Error retrieving product information";
        }
    }
    
    $sizes_available = [];
    $size_required = false;
    if ($product && empty($errors)) {
        try {
            $sizes_available = getSizesForProduct($pdo, $product_id);
            $size_required = !empty($sizes_available);
            
            if ($size_required) {
                if (empty($size)) {
                    $errors[] = "Please select a size";
                } else {
                    $size_valid = false;
                    $size_stock = 0;
                    foreach ($sizes_available as $s) {
                        if ($s['size'] === $size) {
                            $size_valid = true;
                            $size_stock = (int)$s['stock'];
                            break;
                        }
                    }
                    
                    if (!$size_valid) {
                        $errors[] = "Invalid size selected";
                    } elseif ($size_stock < $quantity) {
                        $errors[] = "Insufficient stock for size " . strtoupper($size) . ". Only {$size_stock} available.";
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Order size validation error: " . $e->getMessage());
            $errors[] = "Error validating product availability";
        }
    }
    
    if ($product && empty($errors)) {
        $available_stock = getProductStock($pdo, $product_id, $size_required ? $size : null);
        if ($available_stock < $quantity) {
            $errors[] = "Insufficient stock. Only {$available_stock} units available.";
        }
    }
    
    if (empty($errors) && $product) {
        try {
            $pdo->beginTransaction();
            
            $original_price = (float)$product['original_price'];
            $sale_price = !empty($product['sale_price']) ? (float)$product['sale_price'] : null;
            $is_on_sale = $sale_price && $sale_price > 0 && $sale_price < $original_price;
            $unit_price = $is_on_sale ? $sale_price : $original_price;
            $total_price = $unit_price * $quantity;
            
            $order_id = createOrder($pdo, $first_name, $last_name, $customer_phone, $customer_region, $customer_address, $order_notes, $total_price);
            
            if (!$order_id) {
                throw new Exception("Failed to create order");
            }
            
            $item_added = addOrderItem($pdo, $order_id, $product_id, $size, $quantity, $unit_price);
            
            if (!$item_added) {
                throw new Exception("Failed to add order item");
            }
            
            if ($size_required && !empty($size)) {
                $stmt = $pdo->prepare("UPDATE product_sizes SET stock = stock - ? WHERE product_id = ? AND size = ? AND stock >= ?");
                $stock_updated = $stmt->execute([$quantity, $product_id, $size, $quantity]);
                
                if (!$stock_updated || $stmt->rowCount() === 0) {
                    throw new Exception("Failed to update stock");
                }
            }
            
            $pdo->commit();
            
            error_log("Order #{$order_id} created successfully - Product: {$product_id}, Qty: {$quantity}, Customer: {$first_name} {$last_name}");
            
            header("Location: order.php?success=1&order_id=" . $order_id);
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("=== ORDER ERROR ===");
            error_log("Exception Message: " . $e->getMessage());
            error_log("Exception Code: " . $e->getCode());
            error_log("Exception File: " . $e->getFile());
            error_log("Exception Line: " . $e->getLine());
            error_log("Stack Trace: " . $e->getTraceAsString());
            error_log("==================");
            
            $errors[] = "Error processing order. Please try again or contact support.";
        }
    }
}

if (isset($_GET['success']) && $_GET['success'] == '1') {
    $show_success = true;
    $order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
}

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$pre_selected_size = isset($_GET['size']) ? trim($_GET['size']) : '';
$product = null;
$sizes = [];

if ($product_id > 0 && !$show_success) {
    try {
        $product = getProductById($pdo, $product_id);
        if ($product) {
            $sizes = getSizesForProduct($pdo, $product_id);
            
            if (!empty($pre_selected_size)) {
                $size_exists = false;
                foreach ($sizes as $s) {
                    if ($s['size'] === $pre_selected_size && $s['stock'] > 0) {
                        $size_exists = true;
                        break;
                    }
                }
                if (!$size_exists) {
                    $pre_selected_size = '';
                }
            }
        }
    } catch (Exception $e) {
        error_log("Order page product fetch error: " . $e->getMessage());
    }
}

$unit_price = 0;
$original_price = 0;
$is_on_sale = false;
if ($product) {
    $original_price = (float)$product['original_price'];
    $sale_price = !empty($product['sale_price']) ? (float)$product['sale_price'] : null;
    $is_on_sale = $sale_price && $sale_price > 0 && $sale_price < $original_price;
    $unit_price = $is_on_sale ? $sale_price : $original_price;
}

$total_stock = $product ? getProductStock($pdo, $product_id) : 0;
$has_stock = $total_stock > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BaseMood | Quick Order</title>
    <link rel="stylesheet" href="assets/css/root.css">
    <link rel="stylesheet" href="assets/css/nav.css">
    <link rel="stylesheet" href="assets/css/order.css">
    <link rel="icon" href="assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <?php include 'include/nav.php'; ?>

    <section class="order-section">
        <div class="container">
            <?php if ($show_success && $order_id): ?>
            <div class="success-message">
                <div class="success-content">
                    <i class="fas fa-check-circle"></i>
                    <h2>Order Placed Successfully!</h2>
                    <p>Your order <strong>#<?= htmlspecialchars($order_id) ?></strong> has been received.</p>
                    <p>We will contact you soon at your provided phone number to confirm details and arrange delivery.</p>
                    <div class="success-actions">
                        <a href="products.php" class="continue-shopping-btn">
                            <i class="fas fa-shopping-bag"></i> Continue Shopping
                        </a>
                        <a href="index.php" class="home-btn">
                            <i class="fas fa-home"></i> Go to Home
                        </a>
                    </div>
                </div>
            </div>

            <?php elseif ($product && $has_stock): ?>
            <div class="page-header">
                <h1><i class="fas fa-shopping-bag"></i> Quick Order</h1>
                <p>Complete your order in just a few steps</p>
            </div>

            <div class="order-form-container">
                <div class="product-summary">
                    <h3><i class="fas fa-box"></i> Product Details</h3>
                    <div class="product-summary-card">
                        <img src="<?= htmlspecialchars(productImageUrl($product['image'])) ?>"
                            alt="<?= htmlspecialchars($product['product_name']) ?>" class="product-summary-image"
                            onerror="this.src='assets/images/default.png'">
                        <div class="product-summary-info">
                            <h4><?= htmlspecialchars($product['product_name']) ?></h4>
                            <div class="product-summary-price">
                                <?php if ($is_on_sale): ?>
                                <span class="old-price"><?= number_format($original_price, 2) ?> EGP</span>
                                <span class="current-price"><?= number_format($unit_price, 2) ?> EGP</span>
                                <span class="discount-badge">Save <?= number_format($original_price - $unit_price, 2) ?> EGP</span>
                                <?php else: ?>
                                <span class="current-price"><?= number_format($unit_price, 2) ?> EGP</span>
                                <?php endif; ?>
                            </div>
                            <div class="stock-info">
                                <?php if ($total_stock <= 5): ?>
                                <span class="low-stock"><i class="fas fa-exclamation-circle"></i> Only <?= $total_stock ?> left in stock</span>
                                <?php else: ?>
                                <span class="in-stock"><i class="fas fa-check-circle"></i> In Stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" class="order-form" id="order-form" novalidate>
                    <div id="error-container"></div>
                    
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="product_id" value="<?= $product_id ?>">

                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Customer Information</h3>

                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name"
                                value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                                placeholder="Enter your first name" minlength="2">
                            <small class="form-hint">Your first name as it should appear on delivery</small>
                        </div>

                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name"
                                value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                                placeholder="Enter your last name" minlength="2">
                            <small class="form-hint">Your last name as it should appear on delivery</small>
                        </div>

                        <div class="form-group">
                            <label for="customer_phone">Phone Number *</label>
                            <input type="tel" id="customer_phone" name="customer_phone"
                                value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>"
                                placeholder="01012345678">
                            <small class="form-hint">Egyptian mobile number (11 digits, starting with 010, 011, 012, or 015)</small>
                        </div>

                        <div class="form-group">
                            <label for="customer_region">Select Your Region *</label>
                            <select id="customer_region" name="customer_region">
                                <option value="" disabled <?= empty($_POST['customer_region']) ? 'selected' : '' ?>>
                                    -- Select Your Governorate --
                                </option>
                                <?php foreach ($egyptian_regions as $region): ?>
                                <option value="<?= htmlspecialchars($region) ?>"
                                    <?= (isset($_POST['customer_region']) && $_POST['customer_region'] === $region) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($region) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-hint">Select your governorate for delivery</small>
                        </div>

                        <div class="form-group">
                            <label for="customer_address">Full Delivery Address *</label>
                            <textarea id="customer_address" name="customer_address" rows="3"
                                placeholder="Street, Building, Floor, Apartment, Area, City"
                                minlength="10"><?= htmlspecialchars($_POST['customer_address'] ?? '') ?></textarea>
                            <small class="form-hint">Please provide complete address for accurate delivery</small>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-shopping-cart"></i> Order Details</h3>

                        <?php if (!empty($sizes)): ?>
                        <div class="form-group">
                            <label>Select Size *</label>
                            <div class="size-selection">
                                <?php foreach ($sizes as $size_info): ?>
                                <?php 
                                    $is_available = $size_info['stock'] > 0;
                                    $size_class = $is_available ? 'size-option' : 'size-option disabled';
                                    $is_preselected = $pre_selected_size === $size_info['size'];
                                    $checked = ($is_preselected || ($_POST['size'] ?? '') === $size_info['size']) ? 'checked' : '';
                                ?>
                                <label class="<?= $size_class ?>">
                                    <input type="radio" name="size" value="<?= htmlspecialchars($size_info['size']) ?>"
                                        data-stock="<?= $size_info['stock'] ?>" <?= $is_available ? '' : 'disabled' ?> <?= $checked ?>>
                                    <span class="size-label"><?= htmlspecialchars(strtoupper($size_info['size'])) ?></span>
                                    <?php if (!$is_available): ?>
                                    <small class="size-status out">Out of Stock</small>
                                    <?php elseif ($size_info['stock'] <= 3): ?>
                                    <small class="size-status low">Only <?= $size_info['stock'] ?> left</small>
                                    <?php else: ?>
                                    <small class="size-status available"><?= $size_info['stock'] ?> available</small>
                                    <?php endif; ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="quantity">Quantity *</label>
                            <div class="quantity-controls">
                                <button type="button" class="qty-btn" onclick="changeQuantity(-1)" aria-label="Decrease quantity">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" id="quantity" name="quantity"
                                    value="<?= max(1, (int)($_POST['quantity'] ?? 1)) ?>" min="1" max="10" readonly>
                                <button type="button" class="qty-btn" onclick="changeQuantity(1)" aria-label="Increase quantity">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <small class="form-hint">Maximum 10 units per order</small>
                        </div>

                        <div class="form-group">
                            <label for="order_notes">Order Notes (Optional)</label>
                            <textarea id="order_notes" name="order_notes" rows="2"
                                placeholder="Any special delivery instructions or preferences..."><?= htmlspecialchars($_POST['order_notes'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="order-summary-section">
                        <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                        <div class="summary-row">
                            <span>Unit Price:</span>
                            <span id="unit-price"><?= number_format($unit_price, 2) ?> EGP</span>
                        </div>
                        <div class="summary-row">
                            <span>Quantity:</span>
                            <span id="total-quantity">1</span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping:</span>
                            <span class="free-shipping">Free <i class="fas fa-truck"></i></span>
                        </div>
                        <div class="summary-row total-row">
                            <span>Total Amount:</span>
                            <span id="total-price"><?= number_format($unit_price, 2) ?> EGP</span>
                        </div>
                    </div>

                    <div class="delivery-info-section">
                        <div class="info-item">
                            <i class="fas fa-clock"></i>
                            <div>
                                <strong>Delivery Time</strong>
                                <p>3-5 days in Greater Cairo, 5-7 days nationwide</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-money-bill-wave"></i>
                            <div>
                                <strong>Payment Method</strong>
                                <p>Cash on Delivery (COD)</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-shield-alt"></i>
                            <div>
                                <strong>Quality Guarantee</strong>
                                <p>7-day return & exchange policy</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="product.php?id=<?= $product_id ?>" class="back-btn">
                            <i class="fas fa-arrow-left"></i> Back to Product
                        </a>
                        <button type="submit" class="submit-order-btn" id="submit-btn">
                            <i class="fas fa-paper-plane"></i> Place Order
                        </button>
                    </div>
                </form>
            </div>

            <?php elseif ($product && !$has_stock): ?>
            <div class="no-product-message">
                <i class="fas fa-times-circle"></i>
                <h3>Product Out of Stock</h3>
                <p>Sorry, "<?= htmlspecialchars($product['product_name']) ?>" is currently out of stock.</p>
                <div class="message-actions">
                    <a href="product.php?id=<?= $product_id ?>" class="cta-btn">
                        <i class="fas fa-arrow-left"></i> Back to Product
                    </a>
                    <a href="products.php" class="cta-btn secondary">
                        <i class="fas fa-shopping-bag"></i> Browse Products
                    </a>
                </div>
            </div>

            <?php else: ?>
            <div class="no-product-message">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>No Product Selected</h3>
                <p>Please select a product to place an order.</p>
                <a href="products.php" class="cta-btn">
                    <i class="fas fa-shopping-bag"></i> Browse Products
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
    const unitPrice = <?= $unit_price ?>;
    const maxStock = <?= $total_stock ?>;
    let currentMaxQty = maxStock;

    function updateMaxQuantity() {
        const sizeRadios = document.querySelectorAll('input[name="size"]');
        const quantityInput = document.getElementById('quantity');
        if (!sizeRadios.length || !quantityInput) return;
        const selectedSize = document.querySelector('input[name="size"]:checked');
        if (selectedSize) {
            const sizeStock = parseInt(selectedSize.dataset.stock) || 10;
            currentMaxQty = Math.min(sizeStock, 10);
            quantityInput.max = currentMaxQty;
            if (parseInt(quantityInput.value) > currentMaxQty) {
                quantityInput.value = currentMaxQty;
                updateTotal();
            }
        }
    }

    function changeQuantity(delta) {
        const quantityInput = document.getElementById('quantity');
        if (!quantityInput) return;
        const currentValue = parseInt(quantityInput.value) || 1;
        const newValue = Math.max(1, Math.min(currentMaxQty, currentValue + delta));
        if (newValue !== currentValue) {
            quantityInput.value = newValue;
            updateTotal();
        }
    }

    function updateTotal() {
        const quantityInput = document.getElementById('quantity');
        if (!quantityInput) return;
        const quantity = parseInt(quantityInput.value) || 1;
        const totalPrice = unitPrice * quantity;
        const qtyElement = document.getElementById('total-quantity');
        const priceElement = document.getElementById('total-price');
        if (qtyElement) qtyElement.textContent = quantity;
        if (priceElement) priceElement.textContent = totalPrice.toFixed(2) + ' EGP';
    }

    function showValidationErrors(errors) {
        const errorContainer = document.getElementById('error-container');
        if (!errorContainer) return;
        
        let html = '<div class="client-validation-errors">';
        html += '<div class="validation-error-header"><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</div>';
        
        errors.forEach(error => {
            html += `<div class="validation-error-item"><i class="fas fa-times"></i> ${error}</div>`;
        });
        
        html += '</div>';
        errorContainer.innerHTML = html;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validateForm(e) {
        e.preventDefault();
        const errors = [];
        
        const firstName = document.getElementById('first_name');
        const lastName = document.getElementById('last_name');
        const phone = document.getElementById('customer_phone');
        const region = document.getElementById('customer_region');
        const address = document.getElementById('customer_address');
        const sizeRadios = document.querySelectorAll('input[name="size"]');

        document.querySelectorAll('.form-group-error').forEach(el => {
            el.classList.remove('form-group-error');
        });
        document.querySelectorAll('.size-selection-error').forEach(el => {
            el.classList.remove('size-selection-error');
        });

        if (!firstName.value.trim() || firstName.value.trim().length < 2) {
            errors.push('First name must be at least 2 characters');
            firstName.parentElement.classList.add('form-group-error');
        }

        if (!lastName.value.trim() || lastName.value.trim().length < 2) {
            errors.push('Last name must be at least 2 characters');
            lastName.parentElement.classList.add('form-group-error');
        }

        const phoneRegex = /^01[0125][0-9]{8}$/;
        if (!phoneRegex.test(phone.value)) {
            errors.push('Please enter a valid Egyptian mobile number (e.g., 01012345678)');
            phone.parentElement.classList.add('form-group-error');
        }

        if (!region.value) {
            errors.push('Please select your region');
            region.parentElement.classList.add('form-group-error');
        }

        if (!address.value.trim() || address.value.trim().length < 10) {
            errors.push('Please provide a complete address (at least 10 characters)');
            address.parentElement.classList.add('form-group-error');
        }

        if (sizeRadios.length > 0) {
            const sizeSelected = Array.from(sizeRadios).some(radio => radio.checked);
            if (!sizeSelected) {
                errors.push('Please select a size');
                document.querySelector('.size-selection').parentElement.classList.add('size-selection-error');
            }
        }

        if (errors.length > 0) {
            showValidationErrors(errors);
            return false;
        }

        const submitBtn = document.getElementById('submit-btn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        }

        document.getElementById('order-form').submit();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('order-form');
        const quantityInput = document.getElementById('quantity');
        const sizeRadios = document.querySelectorAll('input[name="size"]');

        if (form) form.addEventListener('submit', validateForm);
        if (quantityInput) quantityInput.addEventListener('input', updateTotal);
        
        sizeRadios.forEach(radio => {
            radio.addEventListener('change', updateMaxQuantity);
        });

        updateMaxQuantity();
        updateTotal();
    });
    </script>

    <script src="assets/js/store.js"></script>
</body>
</html>