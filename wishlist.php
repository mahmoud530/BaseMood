<?php
// ====== BaseMood - wishlist.php (Final Fixed) ======
require_once 'include/connection.php';
require_once 'include/functions.php';
require_once 'include/products_functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - BaseMood</title>

    <link rel="stylesheet" href="assets/css/root.css">
    <link rel="stylesheet" href="assets/css/nav.css">
    <link rel="stylesheet" href="assets/css/wishlist.css">
    <link rel="icon" href="assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <?php include 'include/nav.php'; ?>

    <section class="wishlist-section">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-heart"></i> My Wishlist</h1>
                <p id="wishlist-count-text">Loading your favorites...</p>
            </div>

            <div id="wishlist-content">
                <div class="loading-placeholder">
                    <div class="loading-spinner-lg"></div>
                    <p>Loading your wishlist...</p>
                </div>
            </div>
        </div>
    </section>

    <script>
    const WishlistPage = {
        wishlist: [],
        productSizes: {},

        init() {
            if (typeof getWishlistItems === 'function') {
                this.load();
            } else {
                setTimeout(() => this.init(), 100);
            }
        },

        async load() {
            this.wishlist = getWishlistItems();
            await this.fetchProductSizes();
            this.render();
            this.updateHeader();
        },

        async fetchProductSizes() {
            const promises = this.wishlist.map(async (item) => {
                try {
                    const response = await fetch(`get_product_sizes.php?id=${item.id}`);
                    const sizes = await response.json();
                    if (sizes && sizes.length > 0) {
                        this.productSizes[item.id] = sizes;
                    }
                } catch (e) {
                    console.error(`Error fetching sizes for product ${item.id}:`, e);
                }
            });
            await Promise.all(promises);
        },

        render() {
            const container = document.getElementById('wishlist-content');

            if (!this.wishlist || this.wishlist.length === 0) {
                container.innerHTML = this.renderEmpty();
                return;
            }

            container.innerHTML = `
                    ${this.renderActionsHeader()}
                    <div class="wishlist-grid">
                        ${this.wishlist.map((item, i) => this.renderItem(item, i)).join('')}
                    </div>
                    ${this.renderFooter()}
                `;
        },

        renderEmpty() {
            return `
                    <div class="empty-wishlist">
                        <div class="empty-wishlist-icon">
                            <i class="fas fa-heart-broken"></i>
                        </div>
                        <h3>Your Wishlist is Empty</h3>
                        <p>Start adding items you love to save them for later!</p>
                        <a href="products.php" class="cta-btn">
                            <i class="fas fa-shopping-bag"></i> Browse Products
                        </a>
                    </div>
                `;
        },

        renderActionsHeader() {
            return `
                    <div class="wishlist-actions-header">
                        <div class="action-info">
                            <i class="fas fa-heart"></i>
                            <span><strong>${this.wishlist.length}</strong> ${this.wishlist.length === 1 ? 'item' : 'items'}</span>
                        </div>
                        <div class="action-buttons">
                            <button class="btn-secondary-action" onclick="WishlistPage.clear()">
                                <i class="fas fa-trash-alt"></i> Clear All
                            </button>
                            <button class="btn-primary-action" onclick="WishlistPage.moveAllToCart()">
                                <i class="fas fa-cart-plus"></i> Move All to Cart
                            </button>
                        </div>
                    </div>
                `;
        },

        renderFooter() {
            return `
                    <div class="wishlist-footer">
                        <a href="products.php" class="continue-shopping-btn">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                    </div>
                `;
        },

        renderItem(item, index) {
            const addedDate = item.added_date ?
                new Date(item.added_date).toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                }) : 'Recently added';

            const hasSizes = this.productSizes[item.id]?.length > 0;
            const inStock = !hasSizes || this.productSizes[item.id].some(s => s.stock > 0);

            return `
                    <div class="wishlist-card fade-in">
                        <button class="remove-wishlist-btn" onclick="WishlistPage.remove(${index})" aria-label="Remove from wishlist">
                            <i class="fas fa-times"></i>
                        </button>
                        
                        <a href="product.php?id=${item.id}" class="wishlist-card-image">
                            <img src="${item.image || 'assets/images/default.png'}" 
                                 alt="${item.name || 'Product'}"
                                 loading="lazy"
                                 onerror="this.src='assets/images/default.png'">
                            ${!inStock ? '<div class="out-of-stock-badge">Out of Stock</div>' : ''}
                        </a>
                        
                        <div class="wishlist-card-content">
                            <a href="product.php?id=${item.id}" class="product-name">
                                <h3>${item.name || 'Unknown Product'}</h3>
                            </a>
                            
                            <div class="product-price">
                                ${item.price ? `${parseFloat(item.price).toFixed(2)} EGP` : 'Price not available'}
                            </div>
                            
                            <div class="product-meta">
                                <i class="fas fa-calendar-alt"></i> ${addedDate}
                            </div>

                            ${hasSizes ? this.renderSizeSelector(item, index) : ''}
                            
                            <div class="wishlist-card-actions">
                                ${inStock ? this.renderInStockActions(item, index, hasSizes) : this.renderOutOfStockAction()}
                            </div>
                        </div>
                    </div>
                `;
        },

        renderSizeSelector(item, index) {
            const sizes = this.productSizes[item.id] || [];

            return `
                    <div class="size-selector-wishlist">
                        <label><i class="fas fa-ruler"></i> Select Size:</label>
                        <select onchange="WishlistPage.onSizeChange(${index}, this.value)" id="size-select-${index}">
                            <option value="">Choose size</option>
                            ${sizes.map(s => `
                                <option value="${s.size}" ${s.stock <= 0 ? 'disabled' : ''}>
                                    ${s.size.toUpperCase()} ${this.getSizeStockLabel(s.stock)}
                                </option>
                            `).join('')}
                        </select>
                    </div>
                `;
        },

        getSizeStockLabel(stock) {
            if (stock <= 0) return '(Out of Stock)';
            if (stock <= 3) return `(Only ${stock} left)`;
            return '';
        },

        renderInStockActions(item, index, hasSizes) {
            return `
                    <button class="add-to-cart-btn" 
                            onclick="WishlistPage.addToCart(${index})" 
                            ${hasSizes ? `id="cart-btn-${index}" disabled` : ''}>
                        <i class="fas fa-cart-shopping"></i> Add to Cart
                    </button>
                    <a href="order.php?product_id=${item.id}" class="quick-order-btn">
                        <i class="fas fa-bolt"></i> Quick Order
                    </a>
                `;
        },

        renderOutOfStockAction() {
            return `
                    <button class="out-of-stock-btn" disabled>
                        <i class="fas fa-times-circle"></i> Out of Stock
                    </button>
                `;
        },

        onSizeChange(index, size) {
            const cartBtn = document.getElementById(`cart-btn-${index}`);
            if (cartBtn) {
                cartBtn.disabled = !size;
                if (size) {
                    this.wishlist[index].selectedSize = size;
                } else {
                    delete this.wishlist[index].selectedSize;
                }
            }
        },

        addToCart(index) {
            const item = this.wishlist[index];
            if (!item) return;

            const hasSizes = this.productSizes[item.id]?.length > 0;

            if (hasSizes && !item.selectedSize) {
                this.showMessage('Please select a size first', 'warning');
                return;
            }

            const cart = this.getCart();
            const size = item.selectedSize || null;

            const existingIndex = cart.findIndex(cartItem =>
                cartItem.id === item.id && cartItem.size === size
            );

            if (existingIndex > -1) {
                cart[existingIndex].quantity += 1;
                this.showMessage('Quantity updated in cart', 'info');
            } else {
                cart.push({
                    id: item.id,
                    name: item.name,
                    price: item.price,
                    image: item.image,
                    size: size,
                    quantity: 1,
                    added_date: new Date().toISOString()
                });
                this.showMessage('✓ Added to cart!', 'success');
            }

            this.saveCart(cart);
            this.resetSizeSelection(index);
        },

        moveAllToCart() {
            if (!this.wishlist?.length) {
                this.showMessage('Your wishlist is empty', 'warning');
                return;
            }

            // فلترة المنتجات المتاحة فقط (اللي in stock)
            const availableItems = this.wishlist.filter(item => {
                const hasSizes = this.productSizes[item.id]?.length > 0;

                // لو مفيش sizes، يبقى المنتج متاح
                if (!hasSizes) return true;

                // لو في sizes، تحقق من وجود stock
                return this.productSizes[item.id].some(s => s.stock > 0);
            });

            // لو مفيش حاجة متاحة خالص
            if (availableItems.length === 0) {
                this.showMessage('No items available in stock', 'warning');
                return;
            }
            // شوف المنتجات اللي عندها أحجام لكن المستخدم لسه مختارش منها
            const itemsNeedingSize = availableItems.filter(item => {
                const hasSizes = this.productSizes[item.id]?.length > 0;
                return hasSizes && !item.selectedSize;
            });

            if (itemsNeedingSize.length > 0) {
                this.showMessage(
                    `${itemsNeedingSize.length} ${itemsNeedingSize.length === 1 ? 'item requires' : 'items require'} size selection. Please select size for them before moving to cart.`,
                    'warning'
                );
                return;
            }
            // تأكيد من اليوزر
            if (!confirm(
                `Add ${availableItems.length} ${availableItems.length === 1 ? 'item' : 'items'} to cart?`)) {
                return;
            }

            const cart = this.getCart();
            let addedCount = 0;
            let updatedCount = 0;

            availableItems.forEach(item => {
                const existingIndex = cart.findIndex(cartItem =>
                    cartItem.id === item.id && !cartItem.size
                );

                if (existingIndex > -1) {
                    cart[existingIndex].quantity += 1;
                    updatedCount++;
                } else {
                    cart.push({
                        id: item.id,
                        name: item.name,
                        price: item.price,
                        image: item.image,
                        size: null,
                        quantity: 1,
                        added_date: new Date().toISOString()
                    });
                    addedCount++;
                }
            });

            this.saveCart(cart);

            const message = this.getAddAllMessage(addedCount, updatedCount);
            this.showMessage(message, 'success');

            setTimeout(() => window.location.href = 'cart.php', 1500);
        },

        getAddAllMessage(added, updated) {
            if (added > 0 && updated > 0) {
                return `✓ ${added} added, ${updated} updated`;
            }
            if (added > 0) {
                return `✓ ${added} ${added === 1 ? 'item' : 'items'} added to cart`;
            }
            return `✓ ${updated} ${updated === 1 ? 'quantity' : 'quantities'} updated`;
        },

        remove(index) {
            const item = this.wishlist[index];
            if (!item) return;

            const itemName = item.name || 'Item';

            if (confirm(`Remove "${itemName}" from your wishlist?`)) {
                this.wishlist.splice(index, 1);
                this.save();
                this.showMessage('✓ Removed from wishlist', 'info');
            }
        },

        clear() {
            if (!this.wishlist?.length) return;

            if (confirm(`Are you sure you want to clear all ${this.wishlist.length} items from your wishlist?`)) {
                this.wishlist = [];
                this.save();
                this.showMessage('✓ Wishlist cleared', 'info');
            }
        },

        save() {
            localStorage.setItem('basemood_wishlist', JSON.stringify(this.wishlist));
            this.load();

            if (typeof updateWishlistCount === 'function') {
                updateWishlistCount();
            }
        },

        updateHeader() {
            const el = document.getElementById('wishlist-count-text');
            if (!el) return;

            if (!this.wishlist?.length) {
                el.textContent = 'No items saved yet';
            } else if (this.wishlist.length === 1) {
                el.textContent = '1 item saved for later';
            } else {
                el.textContent = `${this.wishlist.length} items saved for later`;
            }
        },

        // Helper methods
        getCart() {
            return JSON.parse(localStorage.getItem('basemood_cart') || '[]');
        },

        saveCart(cart) {
            localStorage.setItem('basemood_cart', JSON.stringify(cart));
            if (typeof updateCartCount === 'function') {
                updateCartCount();
            }
        },

        resetSizeSelection(index) {
            const sizeSelect = document.getElementById(`size-select-${index}`);
            if (sizeSelect) {
                sizeSelect.value = '';
                delete this.wishlist[index].selectedSize;
                const cartBtn = document.getElementById(`cart-btn-${index}`);
                if (cartBtn) cartBtn.disabled = true;
            }
        },

        showMessage(message, type) {
            if (typeof showToast === 'function') {
                showToast(message, type);
            } else {
                alert(message);
            }
        }
    };

    // Initialize
    document.addEventListener('DOMContentLoaded', () => WishlistPage.init());

    // Sync across tabs
    window.addEventListener('storage', (e) => {
        if (e.key === 'basemood_wishlist') {
            WishlistPage.load();
        }
    });

    // Prevent double-click
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('button');
        if (btn && !btn.disabled) {
            btn.style.pointerEvents = 'none';
            setTimeout(() => btn.style.pointerEvents = '', 500);
        }
    });
    </script>

    <script src="assets/js/store.js"></script>
</body>

</html>