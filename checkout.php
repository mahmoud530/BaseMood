<?php
// ====== BaseMood - checkout.php (Updated for New DB Structure) ======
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

// Egyptian regions (matching database ENUM)
$egyptian_regions = [
    'Cairo', 'Giza', 'Alexandria', 'Dakahlia', 'Red Sea', 'Beheira', 'Fayoum',
    'Gharbia', 'Ismailia', 'Menofia', 'Minya', 'Qaliubiya', 'New Valley', 'Suez',
    'Aswan', 'Assiut', 'Beni Suef', 'Port Said', 'Damietta', 'Sharkia',
    'South Sinai', 'Kafr El Sheikh', 'Matrouh', 'Luxor', 'Qena', 'North Sinai', 'Sohag'
];

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $errors[] = "Invalid security token. Please refresh and try again.";
    }
    
    // Sanitize inputs
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_region = trim($_POST['customer_region'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $order_notes = trim($_POST['order_notes'] ?? '');
    $cart_data = $_POST['cart_data'] ?? '';
    
    // Validation
    if (strlen($first_name) < 2) {
        $errors[] = "First name must be at least 2 characters";
    }
    
    if (strlen($last_name) < 2) {
        $errors[] = "Last name must be at least 2 characters";
    }
    
    // Egyptian phone validation
    if (!preg_match('/^01[0125][0-9]{8}$/', $customer_phone)) {
        $errors[] = "Please enter a valid Egyptian mobile number (e.g., 01012345678)";
    }
    
    // Region validation
    if (empty($customer_region)) {
        $errors[] = "Please select your region";
    } elseif (!in_array($customer_region, $egyptian_regions)) {
        $errors[] = "Invalid region selected";
    }
    
    if (strlen($customer_address) < 10) {
        $errors[] = "Please provide a complete address (at least 10 characters)";
    }
    
    $cart_items = [];
    if (!empty($cart_data)) {
        $cart_items = json_decode($cart_data, true);
        if (json_last_error() !== JSON_ERROR_NONE || empty($cart_items)) {
            $errors[] = "Invalid cart data";
        }
    } else {
        $errors[] = "No items in cart";
    }
    
    // Validate sizes
    if (empty($errors) && !empty($cart_items)) {
        foreach ($cart_items as $item) {
            $sizes = getSizesForProduct($pdo, $item['id']);
            if (!empty($sizes) && empty($item['size'])) {
                $errors[] = "Please select size for: " . $item['name'];
            }
        }
    }


    if (empty($errors) && !empty($cart_items)) {
    try {
        $pdo->beginTransaction();
        
        $total_price = 0;
        $validated_items = [];
        
        // ✅ Validate each item and get real prices from database
        foreach ($cart_items as $item) {
            if (!isset($item['id'], $item['quantity'])) {
                throw new Exception("Invalid item data");
            }
            
            $product_id = (int)$item['id'];
            $quantity = (int)$item['quantity'];
            $size = $item['size'] ?? null;
            
            // ✅ Get product from database (NEVER trust client)
            $product = getProductById($pdo, $product_id);
            if (!$product) {
                throw new Exception("Product not found: " . $product_id);
            }
            
            // ✅ Calculate actual price from database
            $actual_price = !empty($product['sale_price']) ? 
                (float)$product['sale_price'] : 
                (float)$product['original_price'];
            
            // ✅ Check if size is required
            $sizes = getSizesForProduct($pdo, $product_id);
            $size_required = !empty($sizes);
            
            if ($size_required && empty($size)) {
                throw new Exception("Size required for: " . $product['product_name']);
            }
            
            // ✅ Validate stock availability
            $available_stock = getProductStock($pdo, $product_id, $size);
            if ($available_stock < $quantity) {
                throw new Exception(
                    "Insufficient stock for: " . $product['product_name'] . 
                    ". Available: " . $available_stock
                );
            }
            
            // ✅ Store validated data
            $validated_items[] = [
                'id' => $product_id,
                'name' => $product['product_name'],
                'price' => $actual_price,
                'quantity' => $quantity,
                'size' => $size,
                'size_required' => $size_required
            ];
            
            $total_price += $actual_price * $quantity;
        }
        
        if ($total_price <= 0) {
            throw new Exception("Invalid order total");
        }
        
        // ✅ Create order
        $order_id = createOrder(
            $pdo,
            $first_name,
            $last_name,
            $customer_phone,
            $customer_region,
            $customer_address,
            $order_notes,
            $total_price
        );
        
        if (!$order_id) {
            throw new Exception("Failed to create order");
        }
        
        // ✅ Add items and update stock atomically
        foreach ($validated_items as $item) {
            // Add to order_items
            $item_added = addOrderItem(
                $pdo,
                $order_id,
                $item['id'],
                $item['size'],
                $item['quantity'],
                $item['price']
            );
            
            if (!$item_added) {
                throw new Exception("Failed to add order item");
            }
            
            // ✅ Update stock with safety check
            if ($item['size_required'] && !empty($item['size'])) {
                $stmt = $pdo->prepare("
                    UPDATE product_sizes 
                    SET stock = stock - ? 
                    WHERE product_id = ? 
                    AND size = ? 
                    AND stock >= ?
                ");
                $stock_updated = $stmt->execute([
                    $item['quantity'],
                    $item['id'],
                    $item['size'],
                    $item['quantity']
                ]);
                
                if (!$stock_updated || $stmt->rowCount() === 0) {
                    throw new Exception("Failed to update stock - item may be out of stock");
                }
            }
        }
        
        $pdo->commit();
        
        error_log("Cart Order #{$order_id} created - Total: {$total_price} EGP, Customer: {$first_name} {$last_name}");
        
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        
        header("Location: checkout.php?success=1&order_id=" . $order_id);
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Checkout Error: " . $e->getMessage());
        $errors[] = $e->getMessage();
    }
}   

}

// Handle success display
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $show_success = true;
    $order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - BaseMood</title>
    <link rel="stylesheet" href="assets/css/root.css">
    <link rel="stylesheet" href="assets/css/nav.css">
    <link rel="stylesheet" href="assets/css/checkout.css">
    <link rel="icon" href="assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <?php include 'include/nav.php'; ?>

    <section class="checkout-section">
        <div class="container">

            <?php if ($show_success): ?>
            <div class="checkout-success">
                <div class="success-content">
                    <i class="fas fa-check-circle"></i>
                    <h2>Order Placed Successfully!</h2>
                    <p>Your order <strong>#<?= htmlspecialchars($order_id) ?></strong> has been received.</p>
                    <p>We will contact you soon to confirm the details and arrange delivery.</p>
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

            <script>
                localStorage.removeItem('basemood_cart');
                if (typeof updateCartCount === 'function') {
                    setTimeout(updateCartCount, 100);
                }
            </script>

            <?php else: ?>
            <div class="page-header">
                <h1><i class="fas fa-credit-card"></i> Checkout</h1>
                <p>Review your order and complete your purchase</p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <?php foreach ($errors as $error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="checkout-container">
                <div class="order-summary">
                    <h3><i class="fas fa-shopping-bag"></i> Order Summary</h3>
                    <div id="cart-items-summary">
                        <div class="loading-placeholder">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p>Loading items...</p>
                        </div>
                    </div>
                    <div class="shipping-info">
                        <div class="shipping-row">
                            <span>Shipping:</span>
                            <span>Free</span>
                        </div>
                        <div class="total-row">
                            <span>Total:</span>
                            <span id="order-total">0.00 EGP</span>
                        </div>
                    </div>
                </div>

                <div class="checkout-form-container">
                    <form method="POST" class="checkout-form" id="checkout-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="cart_data" id="cart-data-input">

                        <div id="error-container"></div>

                        <div class="form-section">
                            <h3><i class="fas fa-user"></i> Customer Information</h3>

                            <div class="form-group">
                                <label for="first_name">First Name *</label>
                                <input type="text" 
                                       id="first_name" 
                                       name="first_name"
                                       value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" 
                                       minlength="2"
                                       placeholder="Enter your first name">
                                <small class="form-hint">Your first name as it should appear on delivery</small>
                            </div>

                            <div class="form-group">
                                <label for="last_name">Last Name *</label>
                                <input type="text" 
                                       id="last_name" 
                                       name="last_name"
                                       value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" 
                                       minlength="2"
                                       placeholder="Enter your last name">
                                <small class="form-hint">Your last name as it should appear on delivery</small>
                            </div>

                            <div class="form-group">
                                <label for="customer_phone">Phone Number *</label>
                                <input type="tel" 
                                       id="customer_phone" 
                                       name="customer_phone"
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
                                <textarea id="customer_address" 
                                          name="customer_address" 
                                          rows="3"
                                          placeholder="Street, Building, Floor, Apartment, Area, City"
                                          minlength="10"><?= htmlspecialchars($_POST['customer_address'] ?? '') ?></textarea>
                                <small class="form-hint">Complete address for accurate delivery</small>
                            </div>

                            <div class="form-group">
                                <label for="order_notes">Order Notes (Optional)</label>
                                <textarea id="order_notes" 
                                          name="order_notes" 
                                          rows="2"
                                          placeholder="Special instructions..."><?= htmlspecialchars($_POST['order_notes'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-truck"></i> Delivery Information</h3>
                            <div class="delivery-info">
                                <div class="info-card">
                                    <i class="fas fa-clock"></i>
                                    <div>
                                        <strong>Delivery Time</strong>
                                        <p>3-5 days in Greater Cairo<br>5-7 days nationwide</p>
                                    </div>
                                </div>
                                <div class="info-card">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <div>
                                        <strong>Payment Method</strong>
                                        <p>Cash on Delivery (COD)</p>
                                    </div>
                                </div>
                                <div class="info-card">
                                    <i class="fas fa-shield-alt"></i>
                                    <div>
                                        <strong>Quality Guarantee</strong>
                                        <p>7-day return & exchange policy</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="cart.php" class="back-to-cart-btn">
                                <i class="fas fa-arrow-left"></i> Back to Cart
                            </a>
                            <button type="submit" class="place-order-btn" id="place-order-btn" disabled>
                                <i class="fas fa-paper-plane"></i> Place Order
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        class CheckoutManager {
            constructor() {
                this.cart = this.loadCart();
                this.productSizes = {};
                this.init();
            }

            loadCart() {
                try {
                    return JSON.parse(localStorage.getItem('basemood_cart') || '[]');
                } catch (e) {
                    return [];
                }
            }

            async init() {
                if (this.cart.length === 0) {
                    window.location.href = 'cart.php';
                    return;
                }

                await this.checkSizes();
                this.renderOrderSummary();
                this.setupForm();
            }

            async checkSizes() {
                for (let item of this.cart) {
                    if (!item.size) {
                        try {
                            const response = await fetch(`get_product_sizes.php?id=${item.id}`);
                            const sizes = await response.json();
                            if (sizes && sizes.length > 0) {
                                this.productSizes[item.id] = sizes;
                            }
                        } catch (e) {
                            console.error('Error fetching sizes:', e);
                        }
                    }
                }
            }

            renderOrderSummary() {
                const container = document.getElementById('cart-items-summary');
                let total = 0;
                let summaryHTML = '';

                this.cart.forEach((item, index) => {
                    const subtotal = (item.price || 0) * (item.quantity || 1);
                    total += subtotal;

                    const needsSize = this.productSizes[item.id] && !item.size;

                    summaryHTML += `
                        <div class="summary-item">
                            <img src="${item.image || 'assets/images/default.png'}" 
                                 alt="${item.name || 'Product'}"
                                 onerror="this.src='assets/images/default.png'">
                            <div class="summary-item-details">
                                <h4>${item.name || 'Product'}</h4>
                                ${item.size ? `<p>Size: <strong>${item.size.toUpperCase()}</strong></p>` : ''}
                                ${needsSize ? this.renderSizeSelector(item, index) : ''}
                                <div class="summary-item-price">
                                    <span class="quantity">Qty: ${item.quantity || 1}</span>
                                    <span class="price">${subtotal.toFixed(2)} EGP</span>
                                </div>
                            </div>
                        </div>
                    `;
                });

                container.innerHTML = summaryHTML;
                document.getElementById('order-total').textContent = total.toFixed(2) + ' EGP';
                this.updateCartData();
            }

            renderSizeSelector(item, index) {
                const sizes = this.productSizes[item.id] || [];
                if (sizes.length === 0) return '';

                return `
                    <div class="size-selector-checkout">
                        <label><strong>Select Size: *</strong></label>
                        <select onchange="checkoutManager.selectSize(${index}, this.value)">
                            <option value="">Choose size</option>
                            ${sizes.map(s => `
                                <option value="${s.size}" ${s.stock <= 0 ? 'disabled' : ''}>
                                    ${s.size.toUpperCase()} ${s.stock <= 0 ? '(Out of Stock)' : ''}
                                </option>
                            `).join('')}
                        </select>
                    </div>
                `;
            }

            selectSize(index, size) {
                if (this.cart[index]) {
                    this.cart[index].size = size;
                    localStorage.setItem('basemood_cart', JSON.stringify(this.cart));
                    this.updateCartData();
                    this.validateForm();
                }
            }

            updateCartData() {
                document.getElementById('cart-data-input').value = JSON.stringify(this.cart);
            }

            validateForm() {
                const submitBtn = document.getElementById('place-order-btn');
                
                const allSizesSelected = this.cart.every(item => {
                    if (this.productSizes[item.id] && this.productSizes[item.id].length > 0) {
                        return item.size && item.size.length > 0;
                    }
                    return true;
                });

                submitBtn.disabled = !allSizesSelected;
            }

            showValidationErrors(errors) {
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

            setupForm() {
                const form = document.getElementById('checkout-form');
                const submitBtn = document.getElementById('place-order-btn');

                this.validateForm();

                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const errors = [];

                    const firstName = document.getElementById('first_name');
                    const lastName = document.getElementById('last_name');
                    const phone = document.getElementById('customer_phone');
                    const region = document.getElementById('customer_region');
                    const address = document.getElementById('customer_address');

                    // Clear previous errors
                    document.querySelectorAll('.form-group-error').forEach(el => {
                        el.classList.remove('form-group-error');
                    });

                    // Validate first name
                    if (!firstName.value.trim() || firstName.value.trim().length < 2) {
                        errors.push('First name must be at least 2 characters');
                        firstName.parentElement.classList.add('form-group-error');
                    }

                    // Validate last name
                    if (!lastName.value.trim() || lastName.value.trim().length < 2) {
                        errors.push('Last name must be at least 2 characters');
                        lastName.parentElement.classList.add('form-group-error');
                    }

                    // Validate phone
                    const phoneRegex = /^01[0125][0-9]{8}$/;
                    if (!phoneRegex.test(phone.value)) {
                        errors.push('Please enter a valid Egyptian mobile number (e.g., 01012345678)');
                        phone.parentElement.classList.add('form-group-error');
                    }

                    // Validate region
                    if (!region.value) {
                        errors.push('Please select your region');
                        region.parentElement.classList.add('form-group-error');
                    }

                    // Validate address
                    if (!address.value.trim() || address.value.trim().length < 10) {
                        errors.push('Please provide a complete address (at least 10 characters)');
                        address.parentElement.classList.add('form-group-error');
                    }

                    // Check sizes
                    const missingSizes = this.cart.filter(item => {
                        return this.productSizes[item.id] && 
                               this.productSizes[item.id].length > 0 && 
                               !item.size;
                    });

                    if (missingSizes.length > 0) {
                        errors.push('Please select sizes for all items');
                    }

                    if (errors.length > 0) {
                        this.showValidationErrors(errors);
                        return false;
                    }

                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    form.submit();
                });
            }
        }

        let checkoutManager;
        document.addEventListener('DOMContentLoaded', function() {
            checkoutManager = new CheckoutManager();
        });
    </script>

    <script src="assets/js/store.js"></script>
</body>
</html>