// =============================
// BaseMood Store.js - Cart & Wishlist Manager
// =============================

// Storage helpers
function getStorage(key) {
    try {
        const data = localStorage.getItem(key);
        return data ? JSON.parse(data) : [];
    } catch (e) {
        console.warn('Storage read error:', e);
        return [];
    }
}

function setStorage(key, data) {
    try {
        localStorage.setItem(key, JSON.stringify(data));
        return true;
    } catch (e) {
        console.warn('Storage write error:', e);
        return false;
    }
}

// =============================
// Toast Notifications
// =============================
function showToast(message, type = 'success') {
    const existing = document.querySelector('.bm-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.className = `bm-toast bm-toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas ${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
    `;

    document.body.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function getToastIcon(type) {
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle', 
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    return icons[type] || icons.info;
}

// =============================
// CART Functions
// =============================
function addToCart(product, button) {
    if (!product || !product.id) {
        showToast('Invalid product data', 'error');
        return;
    }

    let cart = getStorage('basemood_cart');
    const existingIndex = cart.findIndex(item => 
        item.id === product.id && (item.size === product.size || (!item.size && !product.size))
    );

    if (existingIndex > -1) {
        cart.splice(existingIndex, 1);
        showToast(`${product.name} removed from cart`, 'warning');
        if (button) button.classList.remove('active-cart');
    } else {
        cart.push({
            id: product.id,
            name: product.name || 'Unknown Product',
            price: parseFloat(product.price) || 0,
            image: product.image || 'assets/images/default.png',
            size: product.size || null,
            quantity: Math.max(1, parseInt(product.quantity) || 1),
            added_date: new Date().toISOString()
        });
        showToast(`${product.name} added to cart`, 'success');
        if (button) button.classList.add('active-cart');
    }

    if (setStorage('basemood_cart', cart)) {
        updateCartCount();
        updateAllCartButtons(product.id, product.size, existingIndex === -1);
    }
}

function removeFromCart(productId, size = null) {
    let cart = getStorage('basemood_cart');
    const index = cart.findIndex(item => 
        item.id === productId && (item.size === size || (!item.size && !size))
    );
    
    if (index > -1) {
        const removed = cart.splice(index, 1)[0];
        setStorage('basemood_cart', cart);
        updateCartCount();
        updateAllCartButtons(productId, size, false);
        return removed;
    }
    return null;
}

function updateCartItemQuantity(index, quantity) {
    let cart = getStorage('basemood_cart');
    if (cart[index]) {
        cart[index].quantity = Math.max(1, Math.min(10, parseInt(quantity) || 1));
        setStorage('basemood_cart', cart);
        updateCartCount();
        return true;
    }
    return false;
}

function clearCart() {
    if (setStorage('basemood_cart', [])) {
        updateCartCount();
        updateAllCartButtons();
        return true;
    }
    return false;
}

function getCartItems() {
    return getStorage('basemood_cart');
}

function getCartTotal() {
    const cart = getStorage('basemood_cart');
    return cart.reduce((total, item) => total + ((item.price || 0) * (item.quantity || 1)), 0);
}

// =============================
// WISHLIST Functions
// =============================
function addToWishlist(product, button) {
    if (!product || !product.id) {
        showToast('Invalid product data', 'error');
        return;
    }

    let wishlist = getStorage('basemood_wishlist');
    const existingIndex = wishlist.findIndex(item => item.id === product.id);

    if (existingIndex > -1) {
        wishlist.splice(existingIndex, 1);
        showToast(`${product.name} removed from wishlist`, 'warning');
        if (button) button.classList.remove('active-wishlist');
    } else {
        wishlist.push({
            id: product.id,
            name: product.name || 'Unknown Product',
            price: parseFloat(product.price) || 0,
            image: product.image || 'assets/images/default.png',
            size: product.size || null,
            added_date: new Date().toISOString()
        });
        showToast(`${product.name} added to wishlist`, 'success');
        if (button) button.classList.add('active-wishlist');
    }

    if (setStorage('basemood_wishlist', wishlist)) {
        updateWishlistCount();
        updateAllWishlistButtons(product.id, existingIndex === -1);
    }
}

function removeFromWishlist(productId) {
    let wishlist = getStorage('basemood_wishlist');
    const index = wishlist.findIndex(item => item.id === productId);
    
    if (index > -1) {
        const removed = wishlist.splice(index, 1)[0];
        setStorage('basemood_wishlist', wishlist);
        updateWishlistCount();
        updateAllWishlistButtons(productId, false);
        return removed;
    }
    return null;
}

function clearWishlist() {
    if (setStorage('basemood_wishlist', [])) {
        updateWishlistCount();
        updateAllWishlistButtons();
        return true;
    }
    return false;
}

function getWishlistItems() {
    return getStorage('basemood_wishlist');
}

// =============================
// Button State Management
// =============================
function updateAllCartButtons(productId = null, size = null, isAdded = false) {
    if (productId === null) {
        // Update all buttons
        const cart = getStorage('basemood_cart');
        document.querySelectorAll('.product-card').forEach(card => {
            const pid = parseInt(card.dataset.productId);
            const psize = card.dataset.productSize || null;
            const inCart = cart.some(item => 
                item.id === pid && (item.size === psize || (!item.size && !psize))
            );
            const btn = card.querySelector('[data-action="cart"]');
            if (btn) btn.classList.toggle('active-cart', inCart);
        });
        return;
    }

    document.querySelectorAll('.product-card').forEach(card => {
        if (parseInt(card.dataset.productId) === productId) {
            const cardSize = card.dataset.productSize || null;
            if (cardSize === size || (!cardSize && !size)) {
                const btn = card.querySelector('[data-action="cart"]');
                if (btn) btn.classList.toggle('active-cart', isAdded);
            }
        }
    });

    const detailsBtn = document.getElementById('addToCartBtn');
    const productCard = document.querySelector('.product-card[data-product-id]');
    
    if (detailsBtn && productCard && parseInt(productCard.dataset.productId) === productId) {
        const currentSize = productCard.dataset.productSize || null;
        if (currentSize === size || (!currentSize && !size)) {
            detailsBtn.classList.toggle('active-cart', isAdded);
        }
    }
}

function updateAllWishlistButtons(productId = null, isAdded = false) {
    if (productId === null) {
        // Update all buttons
        const wishlist = getStorage('basemood_wishlist');
        document.querySelectorAll('[data-action="wishlist"]').forEach(btn => {
            const card = btn.closest('.product-card');
            if (card) {
                const pid = parseInt(card.dataset.productId);
                const inWishlist = wishlist.some(item => item.id === pid);
                btn.classList.toggle('active-wishlist', inWishlist);
            }
        });
        return;
    }

    document.querySelectorAll('[data-action="wishlist"]').forEach(btn => {
        const card = btn.closest('.product-card');
        if (card && parseInt(card.dataset.productId) === productId) {
            btn.classList.toggle('active-wishlist', isAdded);
        }
    });

    const detailsBtn = document.querySelector('.product-details-page [data-action="wishlist"]');
    const productCard = document.querySelector('.product-card[data-product-id]');
    
    if (detailsBtn && productCard && parseInt(productCard.dataset.productId) === productId) {
        detailsBtn.classList.toggle('active-wishlist', isAdded);
    }
}

// =============================
// Counter Updates
// =============================
function updateCartCount() {
    const cart = getStorage('basemood_cart');
    const count = cart.reduce((sum, item) => sum + (parseInt(item.quantity) || 1), 0);
    
    const elements = document.querySelectorAll('#cart-count, .cart-count');
    elements.forEach(el => {
        el.textContent = count;
        el.style.display = count > 0 ? 'block' : 'none';
    });
}

function updateWishlistCount() {
    const wishlist = getStorage('basemood_wishlist');
    const count = wishlist.length;
    
    const elements = document.querySelectorAll('#wishlist-count, .wishlist-count');
    elements.forEach(el => {
        el.textContent = count;
        el.style.display = count > 0 ? 'block' : 'none';
    });
}

// =============================
// Product Data Extraction
// =============================
function extractProductData(card) {
    if (!card) return null;

    let selectedSize = null;
    const sizeSelectors = [
        'input[name="product_size"]:checked',
        '.size-selector select',
        '.active-size'
    ];
    
    for (const selector of sizeSelectors) {
        const element = card.querySelector(selector);
        if (element && element.value) {
            selectedSize = element.value;
            break;
        }
    }
    
    if (!selectedSize) {
        selectedSize = card.dataset.productSize || null;
    }

    let quantity = 1;
    const qtyElement = document.getElementById('productQuantity') || 
                     card.querySelector('.quantity-input, input[type="number"]');
    if (qtyElement) {
        quantity = Math.max(1, parseInt(qtyElement.value) || 1);
    } else if (card.dataset.productQuantity) {
        quantity = Math.max(1, parseInt(card.dataset.productQuantity) || 1);
    }

    return {
        id: parseInt(card.dataset.productId),
        name: card.dataset.productName || 'Unknown Product',
        price: parseFloat(card.dataset.productPrice) || 0,
        image: card.dataset.productImage || 'assets/images/default.png',
        size: selectedSize,
        quantity: quantity
    };
}

// =============================
// Initialize Button States
// =============================
function initializeButtonStates() {
    const cart = getStorage('basemood_cart');
    const wishlist = getStorage('basemood_wishlist');

    document.querySelectorAll('.product-card[data-product-id]').forEach(card => {
        const productId = parseInt(card.dataset.productId);
        const productSize = card.dataset.productSize || null;

        const inCart = cart.some(item => 
            item.id === productId && (item.size === productSize || (!item.size && !productSize))
        );
        
        const cartBtn = card.querySelector('[data-action="cart"]');
        if (cartBtn) cartBtn.classList.toggle('active-cart', inCart);

        const inWishlist = wishlist.some(item => item.id === productId);
        const wishlistBtn = card.querySelector('[data-action="wishlist"]');
        if (wishlistBtn) wishlistBtn.classList.toggle('active-wishlist', inWishlist);
    });

    initializeProductDetailsStates(cart, wishlist);
}

function initializeProductDetailsStates(cart, wishlist) {
    const productCard = document.querySelector('.product-card[data-product-id]');
    if (!productCard) return;

    const productId = parseInt(productCard.dataset.productId);
    const productSize = productCard.dataset.productSize || null;

    const cartBtn = document.getElementById('addToCartBtn');
    if (cartBtn) {
        const inCart = cart.some(item => 
            item.id === productId && (item.size === productSize || (!item.size && !productSize))
        );
        cartBtn.classList.toggle('active-cart', inCart);
    }

    const wishlistBtn = document.querySelector('.product-details-page [data-action="wishlist"]');
    if (wishlistBtn) {
        const inWishlist = wishlist.some(item => item.id === productId);
        wishlistBtn.classList.toggle('active-wishlist', inWishlist);
    }
}

// =============================
// Event Handling
// =============================
function handleProductAction(event) {
    const btn = event.target.closest('[data-action]');
    if (!btn) return;

    const action = btn.dataset.action;
    const card = btn.closest('.product-card');
    if (!card) return;

    if (action === 'cart') {
        const hasSizeOptions = card.querySelector('.size-selector, input[name="product_size"]');
        if (hasSizeOptions) {
            const selectedSize = card.querySelector(
                'input[name="product_size"]:checked, .size-selector select'
            );
            if (!selectedSize || !selectedSize.value) {
                showToast('Please select a size first', 'warning');
                return;
            }
        }
    }

    const product = extractProductData(card);
    if (!product) {
        showToast('Unable to process product data', 'error');
        return;
    }

    if (action === 'cart') {
        addToCart(product, btn);
    } else if (action === 'wishlist') {
        addToWishlist(product, btn);
    }
}

// =============================
// Initialize on Page Load
// =============================
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    updateWishlistCount();
    setTimeout(initializeButtonStates, 100);
    document.body.addEventListener('click', handleProductAction);
});

window.addEventListener('pageshow', function() {
    setTimeout(() => {
        updateCartCount();
        updateWishlistCount();
        initializeButtonStates();
    }, 50);
});

window.addEventListener('storage', function(e) {
    if (e.key === 'basemood_cart' || e.key === 'basemood_wishlist') {
        setTimeout(() => {
            updateCartCount();
            updateWishlistCount();
            initializeButtonStates();
        }, 50);
    }
});

// Load CSS if not already loaded
if (!document.querySelector('#store-styles')) {
    const link = document.createElement('link');
    link.id = 'store-styles';
    link.rel = 'stylesheet';
    link.href = 'assets/css/store-toast.css';
    document.head.appendChild(link);
}