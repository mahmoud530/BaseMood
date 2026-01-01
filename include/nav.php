<?php
try {
    $nav_categories = getCategories($pdo);
} catch (Exception $e) {
    $nav_categories = []; // Fallback to empty array if error
}
?>
<header class="header">
    <!-- Top Bar -->
    <div class="top-bar">
        <div class="container">
            <div class="top-bar-content">
                <div class="contact-info">
                    <span><i class="fas fa-phone"></i> +20 100 123 4567</span>
                    <span><i class="fas fa-envelope"></i> basemood@gmail.com</span>
                </div>
                <div class="top-bar-links">
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="main-nav">
        <div class="container">
            <div class="nav-content">
                <!-- Logo -->
                <div class="nav-brand">
                    <a href="index.php" class="logo">
                        <span class="logo-text">Base<span class="logo-highlight">Mood</span></span>
                    </a>
                </div>

                <!-- Navigation Menu -->
                <div class="nav-menu" id="nav-menu">
                    <a href="index.php"
                        class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                        <i class="fas fa-home"></i> Home
                    </a>

                    <!-- Categories Dropdown -->
                    <div class="nav-dropdown">
                        <a href="products.php"
                            class="nav-link dropdown-toggle <?= basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : '' ?>">
                            <i class="fas fa-tshirt"></i> Shop <i class="fas fa-chevron-down"></i>
                        </a>
                        <div class="dropdown-menu">
                            <a href="products.php" class="dropdown-item">All Products</a>
                            <div class="dropdown-divider"></div>
                            <?php foreach($nav_categories as $category): ?>
                            <a href="products.php?category=<?= $category['id'] ?>" class="dropdown-item">
                                <?= htmlspecialchars($category['category_name']) ?>
                            </a>
                            <?php endforeach; ?>
                            <div class="dropdown-divider"></div>
                            <a href="products.php?sale=1" class="dropdown-item sale-item">
                                <i class="fas fa-fire"></i> Sale Items
                            </a>
                        </div>
                    </div>

                    <a href="products.php?sort=new" class="nav-link">
                        <i class="fas fa-star"></i> New
                    </a>

                    <a href="products.php?sale=1" class="nav-link sale-link">
                        <i class="fas fa-percent"></i> Sale
                    </a>
                </div>

                <!-- Search Bar -->
                <div class="nav-search">
                    <form action="products.php" method="GET" class="search-form">
                        <input type="text" name="search" placeholder="Search products..."
                            value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" class="search-input">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>

                <!-- Cart & Wishlist -->
                <div class="nav-actions">
                    <a href="wishlist.php" class="nav-action-btn" title="Wishlist">
                        <i class="fas fa-heart"></i>
                        <span class="action-count" id="wishlist-count">0</span>
                    </a>

                    <a href="cart.php" class="nav-action-btn" title="Shopping Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="action-count" id="cart-count">0</span>
                    </a>
                </div>

                <!-- Mobile Menu Toggle -->
                <button class="mobile-menu-toggle" id="mobile-menu-toggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </nav>

    <!-- Mobile Menu Overlay -->
    <div class="mobile-menu-overlay" id="mobile-menu-overlay">
        <div class="mobile-menu-content">
            <div class="mobile-menu-header">
                <span class="mobile-logo">BaseMood</span>
                <button class="mobile-menu-close" id="mobile-menu-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="mobile-search">
                <form action="products.php" method="GET">
                    <input type="text" name="search" placeholder="Search products...">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
            </div>

            <div class="mobile-menu-links">
                <a href="index.php" class="mobile-nav-link">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="products.php" class="mobile-nav-link">
                    <i class="fas fa-tshirt"></i> All Products
                </a>

                <!-- Categories -->
                <div class="mobile-dropdown">
                    <button class="mobile-dropdown-toggle">
                        <i class="fas fa-list"></i> Categories <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="mobile-dropdown-content">
                        <?php foreach($nav_categories as $category): ?>
                        <a href="products.php?category=<?= $category['id'] ?>" class="mobile-dropdown-item">
                            <?= htmlspecialchars($category['category_name']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <a href="products.php?sort=new" class="mobile-nav-link">
                    <i class="fas fa-star"></i> New Arrivals
                </a>
                <a href="products.php?sale=1" class="mobile-nav-link">
                    <i class="fas fa-percent"></i> Sale
                </a>
                <a href="wishlist.php" class="mobile-nav-link">
                    <i class="fas fa-heart"></i> Wishlist
                </a>
                <a href="cart.php" class="mobile-nav-link">
                    <i class="fas fa-shopping-cart"></i> Shopping Cart
                </a>
            </div>
        </div>
    </div>
</header>
<script>
// Navigation functionality
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const mobileToggle = document.getElementById('mobile-menu-toggle');
    const mobileOverlay = document.getElementById('mobile-menu-overlay');
    const mobileClose = document.getElementById('mobile-menu-close');

    mobileToggle?.addEventListener('click', () => {
        mobileOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    });

    mobileClose?.addEventListener('click', closeMobileMenu);
    mobileOverlay?.addEventListener('click', (e) => {
        if (e.target === mobileOverlay) closeMobileMenu();
    });

    function closeMobileMenu() {
        mobileOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    // Mobile dropdown toggle
    const mobileDropdownToggles = document.querySelectorAll('.mobile-dropdown-toggle');
    mobileDropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const dropdown = this.parentElement;
            const content = dropdown.querySelector('.mobile-dropdown-content');
            const icon = this.querySelector('.fa-chevron-down');

            dropdown.classList.toggle('active');
            icon.style.transform = dropdown.classList.contains('active') ? 'rotate(180deg)' :
                '';
        });
    });
    // Search form enhancement
    const searchInput = document.querySelector('.search-input');
    searchInput?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && this.value.trim() === '') {
            e.preventDefault();
            window.location.href = 'products.php';
        }
    });
}); 
</script>