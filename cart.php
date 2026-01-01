<?php
// ====== BaseMood - cart.php (With Size Selector & No Duplicates) ======
require_once 'include/connection.php';
require_once 'include/functions.php';
require_once 'include/products_functions.php';
session_start();

// API endpoint for stock validation
if (isset($_GET['action']) && $_GET['action'] === 'get_stock') {
    header('Content-Type: application/json');
    
    $product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
    $size = isset($_GET['size']) ? $_GET['size'] : null;
    
    if ($product_id > 0) {
        $stock = getProductStock($pdo, $product_id, $size);
        echo json_encode(['success' => true, 'stock' => $stock]);
    } else {
        echo json_encode(['success' => false, 'stock' => 0]);
    }
    exit;
}

// API endpoint to get available sizes for a product
if (isset($_GET['action']) && $_GET['action'] === 'get_sizes') {
    header('Content-Type: application/json');
    
    $product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
    
    if ($product_id > 0) {
        $sizes = getSizesForProduct($pdo, $product_id);
        echo json_encode(['success' => true, 'sizes' => $sizes]);
    } else {
        echo json_encode(['success' => false, 'sizes' => []]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - BaseMood</title>
    
    <link rel="stylesheet" href="assets/css/root.css">
    <link rel="stylesheet" href="assets/css/nav.css">
    <link rel="stylesheet" href="assets/css/cart.css">
    <link rel="icon" href="assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        .size-selector-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
            padding: 0.5rem;
            background: #fff3cd;
            border-radius: 6px;
            border: 1px solid #ffc107;
        }
        
        .size-selector-wrapper i {
            color: #856404;
        }
        
        .size-selector-wrapper select {
            padding: 0.5rem;
            border: 2px solid #ffc107;
            border-radius: 6px;
            font-weight: bold;
            background: white;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .size-selector-wrapper select:focus {
            outline: none;
            border-color: #ff8800;
        }
        
        .size-selector-label {
            font-size: 0.85rem;
            color: #856404;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php include 'include/nav.php'; ?>

    <section class="cart-section">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
                <p id="cart-count-text">Loading...</p>
            </div>

            <div id="cart-content">
                <div class="loading-placeholder" style="text-align: center; padding: 3rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #666;"></i>
                    <p>Loading your cart...</p>
                </div>
            </div>
        </div>
    </section>

    <script>
        const CartPage = {
            cart: [],
            stockInfo: {},
            sizesCache: {}, // Cache للـ sizes
            isValidating: false,

            init() {
                if (typeof getCartItems === 'function') {
                    this.load();
                } else {
                    setTimeout(() => this.init(), 100);
                }
            },

            async load() {
                this.cart = getCartItems();
                
                // Remove duplicates (same ID + same Size)
                this.cart = this.removeDuplicates(this.cart);
                
                if (this.cart.length > 0) {
                    // Load sizes for products without size
                    await this.loadMissingSizes();
                    await this.validateStock();
                }
                
                this.render();
                this.updateHeader();
            },

            /**
             * Remove duplicate products (same ID + same Size)
             */
            removeDuplicates(cart) {
                const productMap = new Map();
                let hasChanges = false;

                cart.forEach(item => {
                    const uniqueKey = `${item.id}_${item.size || 'no-size'}`;
                    
                    if (productMap.has(uniqueKey)) {
                        const existing = productMap.get(uniqueKey);
                        existing.quantity = (existing.quantity || 1) + (item.quantity || 1);
                        hasChanges = true;
                    } else {
                        productMap.set(uniqueKey, { ...item });
                    }
                });

                const dedupedCart = Array.from(productMap.values());

                if (hasChanges) {
                    localStorage.setItem('basemood_cart', JSON.stringify(dedupedCart));
                    if (typeof showToast === 'function') {
                        showToast('Duplicate items merged', 'info');
                    }
                }

                return dedupedCart;
            },

            /**
             * Load available sizes for products that don't have size selected
             */
            async loadMissingSizes() {
                for (let item of this.cart) {
                    if (!item.size && !this.sizesCache[item.id]) {
                        try {
                            const response = await fetch(`cart.php?action=get_sizes&product_id=${item.id}`);
                            const data = await response.json();
                            
                            if (data.success && data.sizes && data.sizes.length > 0) {
                                this.sizesCache[item.id] = data.sizes;
                            }
                        } catch (error) {
                            console.error('Error loading sizes:', error);
                        }
                    }
                }
            },

            async validateStock() {
                this.isValidating = true;
                
                try {
                    for (let item of this.cart) {
                        const response = await fetch(`cart.php?action=get_stock&product_id=${item.id}&size=${item.size || ''}`);
                        const data = await response.json();
                        
                        if (data.success) {
                            const key = `${item.id}_${item.size || 'no-size'}`;
                            this.stockInfo[key] = data.stock;
                            
                            if (item.quantity > data.stock) {
                                item.quantity = Math.max(1, data.stock);
                                this.saveCart();
                            }
                        }
                    }
                } catch (error) {
                    console.error('Stock validation error:', error);
                }
                
                this.isValidating = false;
            },

            getAvailableStock(item) {
                const key = `${item.id}_${item.size || 'no-size'}`;
                return this.stockInfo[key] || 10;
            },

            render() {
                const container = document.getElementById('cart-content');
                
                if (!this.cart || this.cart.length === 0) {
                    container.innerHTML = `
                        <div class="empty-cart">
                            <i class="fas fa-shopping-cart"></i>
                            <h3>Your cart is empty</h3>
                            <p>Add some amazing products to get started!</p>
                            <a href="products.php" class="cta-btn">Start Shopping</a>
                        </div>
                    `;
                    return;
                }

                const total = this.cart.reduce((sum, item) => 
                    sum + ((item.price || 0) * (item.quantity || 1)), 0
                );
                
                const hasOutOfStock = this.cart.some(item => {
                    const stock = this.getAvailableStock(item);
                    return stock < item.quantity;
                });

                const hasMissingSize = this.cart.some(item => !item.size && this.sizesCache[item.id]);

                container.innerHTML = `
                    <div class="cart-items">
                        ${this.cart.map((item, i) => this.renderItem(item, i)).join('')}
                    </div>
                    <div class="cart-summary">
                        <div class="summary-row">
                            <span>Subtotal (${this.cart.length} items):</span>
                            <span>${total.toFixed(2)} EGP</span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping:</span>
                            <span>Free</span>
                        </div>
                        <div class="summary-row total-row">
                            <span>Total:</span>
                            <span>${total.toFixed(2)} EGP</span>
                        </div>
                        ${hasOutOfStock ? '<p style="color: #dc3545; text-align: center; margin-top: 1rem;"><i class="fas fa-exclamation-triangle"></i> Some items are out of stock.</p>' : ''}
                        ${hasMissingSize ? '<p style="color: #ff8800; text-align: center; margin-top: 1rem;"><i class="fas fa-exclamation-circle"></i> Please select sizes for all items.</p>' : ''}
                        <div class="cart-actions">
                            <a href="products.php" class="continue-shopping-btn">Continue Shopping</a>
                            <button class="clear-cart-btn" onclick="CartPage.clear()">Clear Cart</button>
                            <a href="checkout.php" class="checkout-btn" 
                               onclick="return CartPage.checkoutValidation()">
                                Proceed to Checkout
                            </a>
                        </div>
                    </div>
                `;
            },
        

            renderItem(item, index) {
                const subtotal = (item.price || 0) * (item.quantity || 1);
                const stock = this.getAvailableStock(item);
                const maxQty = Math.min(stock, 10);
                const isOutOfStock = stock === 0;
                const exceededStock = item.quantity > stock;
                
                // Check if product needs size selection
                const availableSizes = this.sizesCache[item.id] || [];
                const needsSizeSelection = !item.size && availableSizes.length > 0;
                
                return `
                    <div class="cart-item ${isOutOfStock || exceededStock ? 'out-of-stock' : ''}">
                        <a href="product.php?id=${item.id}">
                            <img src="${item.image || 'assets/images/default.png'}" 
                                 alt="${item.name || 'Product'}"
                                 loading="lazy"
                                 onerror="this.src='assets/images/default.png'">
                        </a>
                        <div class="item-details">
                            <h3><a href="product.php?id=${item.id}">${item.name || 'Unknown Product'}</a></h3>
                            ${item.size ? `<p><strong>Size:</strong> ${item.size.toUpperCase()}</p>` : ''}
                            <p><strong>Price:</strong> ${(item.price || 0).toFixed(2)} EGP</p>
                            
                            
                            ${needsSizeSelection ? this.renderSizeSelector(item, index, availableSizes) : ''}
                            
                            ${isOutOfStock ? 
                                '<span class="stock-warning"><i class="fas fa-times-circle"></i> Out of Stock</span>' : 
                                (stock <= 5 ? 
                                    `<span class="stock-info"><i class="fas fa-info-circle"></i> Only ${stock} left</span>` : 
                                    `<span class="stock-info"><i class="fas fa-check-circle"></i> In Stock</span>`
                                )
                            }
                            ${exceededStock && !isOutOfStock ? 
                                `<span class="stock-warning"><i class="fas fa-exclamation-triangle"></i> Only ${stock} available</span>` : 
                                ''
                            }
                        </div>
                        <div class="quantity-controls">
                            <button onclick="CartPage.changeQty(${index}, -1)" 
                                    ${isOutOfStock ? 'disabled' : ''}
                                    aria-label="Decrease">-</button>
                            <input type="number" 
                                   value="${item.quantity || 1}" 
                                   onchange="CartPage.setQty(${index}, this.value)"
                                   min="1" 
                                   max="${maxQty}"
                                   ${isOutOfStock ? 'disabled' : ''}>
                            <button onclick="CartPage.changeQty(${index}, 1)" 
                                    ${isOutOfStock || item.quantity >= maxQty ? 'disabled' : ''}
                                    aria-label="Increase">+</button>
                        </div>
                        <div class="item-subtotal">
                            <strong>${subtotal.toFixed(2)} EGP</strong>
                        </div>
                        <button class="remove-btn" onclick="CartPage.remove(${index})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                `;
            },

            renderSizeSelector(item, index, sizes) {
                const options = sizes.map(s => {
                    const disabled = s.stock === 0 ? 'disabled' : '';
                    const label = s.stock === 0 ? `${s.size.toUpperCase()} (Out)` : `${s.size.toUpperCase()} (${s.stock} left)`;
                    return `<option value="${s.size}" ${disabled}>${label}</option>`;
                }).join('');

                return `
                    <div class="size-selector-wrapper">
                        <i class="fas fa-exclamation-circle"></i>
                        <span class="size-selector-label">Select Size:</span>
                        <select onchange="CartPage.updateSize(${index}, this.value)">
                            <option value="">Choose...</option>
                            ${options}
                        </select>
                    </div>
                `;
            },

            async updateSize(index, size) {
                if (!this.cart[index] || !size) return;
                
                const item = this.cart[index];
                const oldKey = `${item.id}_${item.size || 'no-size'}`;
                const newKey = `${item.id}_${size}`;
                
                // Check if this combination already exists
                const duplicate = this.cart.find((cartItem, i) => 
                    i !== index && cartItem.id === item.id && cartItem.size === size
                );
                
                if (duplicate) {
                    if (typeof showToast === 'function') {
                        showToast('This size is already in your cart. Merging quantities.', 'info');
                    }
                    // Merge quantities
                    duplicate.quantity += item.quantity;
                    this.cart.splice(index, 1);
                } else {
                    // Update size
                    item.size = size;
                }
                
                this.saveCart();
                await this.validateStock();
                this.render();
                
                if (typeof showToast === 'function') {
                    showToast('Size updated successfully', 'success');
                }
            },

            async changeQty(index, delta) {
                if (!this.cart[index]) return;
                
                const item = this.cart[index];
                const stock = this.getAvailableStock(item);
                const newQty = (item.quantity || 1) + delta;
                
                if (newQty <= 0) {
                    this.remove(index);
                } else if (newQty > stock) {
                    if (typeof showToast === 'function') {
                        showToast(`Only ${stock} units available`, 'warning');
                    }
                } else if (newQty > 10) {
                    if (typeof showToast === 'function') {
                        showToast('Maximum quantity is 10', 'warning');
                    }
                } else {
                    item.quantity = newQty;
                    this.saveCart();
                    this.render();
                }
            },

            async setQty(index, qty) {
                if (!this.cart[index]) return;
                
                const item = this.cart[index];
                const stock = this.getAvailableStock(item);
                const newQty = parseInt(qty) || 1;
                
                if (newQty > stock) {
                    if (typeof showToast === 'function') {
                        showToast(`Only ${stock} available. Adjusted.`, 'warning');
                    }
                    item.quantity = stock;
                } else if (newQty > 10) {
                    item.quantity = 10;
                } else {
                    item.quantity = Math.max(1, newQty);
                }
                
                this.saveCart();
                this.render();
            },

            remove(index) {
                if (!this.cart[index]) return;
                
                if (confirm(`Remove "${this.cart[index].name}"?`)) {
                    this.cart.splice(index, 1);
                    this.saveCart();
                    this.render();
                    this.updateHeader();
                    
                    if (typeof showToast === 'function') {
                        showToast('Item removed', 'warning');
                    }
                }
            },

            clear() {
                if (this.cart.length === 0) return;
                
                if (confirm('Clear entire cart?')) {
                    this.cart = [];
                    this.stockInfo = {};
                    this.sizesCache = {};
                    this.saveCart();
                    this.render();
                    this.updateHeader();
                    
                    if (typeof showToast === 'function') {
                        showToast('Cart cleared', 'info');
                    }
                }
            },

            saveCart() {
                localStorage.setItem('basemood_cart', JSON.stringify(this.cart));
                
                if (typeof updateCartCount === 'function') {
                    updateCartCount();
                }
            },

            updateHeader() {
                const el = document.getElementById('cart-count-text');
                if (!el) return;
                
                const total = this.cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
                el.textContent = total === 0 ? 'Your cart is empty' : 
                    `${total} item${total > 1 ? 's' : ''}`;
            },

            checkoutValidation() {
                // Check stock
                const hasStockIssues = this.cart.some(item => {
                    const stock = this.getAvailableStock(item);
                    return stock < item.quantity || stock === 0;
                });
                
                if (hasStockIssues) {
                    if (typeof showToast === 'function') {
                        showToast('Fix stock issues first', 'error');
                    } else {
                        alert('Fix stock issues first');
                    }
                    return false;
                }
                
                // Check missing sizes
                const hasMissingSizes = this.cart.some(item => 
                    !item.size && this.sizesCache[item.id] && this.sizesCache[item.id].length > 0
                );
                
                if (hasMissingSizes) {
                    if (typeof showToast === 'function') {
                        showToast('Please select sizes for all items', 'error');
                    } else {
                        alert('Please select sizes for all items');
                    }
                    return false;
                }
                
                return true;
            }
        };

        document.addEventListener('DOMContentLoaded', () => CartPage.init());
        
        window.addEventListener('storage', (e) => {
            if (e.key === 'basemood_cart') CartPage.load();
        });
        
        setInterval(() => {
            if (CartPage.cart.length > 0 && !CartPage.isValidating) {
                CartPage.validateStock().then(() => CartPage.render());
            }
        }, 30000);
    </script>

    <script src="assets/js/store.js"></script>
</body>
</html>