<?php
// ====== BaseMood - index.php (Updated with Stock Support) ======
require_once 'include/connection.php';
require_once 'include/functions.php';
require_once 'include/products_functions.php';

try {
    $categories = getCategories($pdo);
    
    // استخدام الـ filters بدل الـ conditions المباشرة
    $latestProducts = getProductsWithFilters($pdo, [], 6);
    $summerProducts = getProductsWithFilters($pdo, ['season' => 'summer'], 6);
    $saleProducts = getProductsWithFilters($pdo, ['on_sale' => true], 6);
} catch (Exception $e) {
    die("Error loading page. Please try again later.");
}

$categories = $categories ?: [];
$latestProducts = $latestProducts ?: [];
$summerProducts = $summerProducts ?: [];
$saleProducts = $saleProducts ?: [];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BaseMood | Premium Streetwear Collection</title>
    <meta name="description"
        content="Discover unique streetwear at BaseMood. Premium quality fashion for the bold and creative. Free shipping on orders over 500 EGP.">
    <!-- links -->
    <link rel="preload" href="assets/images/intro.jpeg" as="image">
    <link rel="preload" href="assets/css/root.css" as="style">
    <link rel="stylesheet" href="assets/css/root.css" />
    <link rel="stylesheet" href="assets/css/nav.css" />
    <link rel="stylesheet" href="assets/css/home.css" />
    <link rel="stylesheet" href="assets/css/footer.css" />
    <link rel="stylesheet" href="assets/css/product-card.css" />


    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="https://unpkg.com/aos@2.3.1/dist/aos.css" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />

    <noscript>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
        <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
    </noscript>
</head>

<body>
    <?php include 'include/nav.php'; ?>

    <!-- Flash Offer Banner -->
    <section id="announcement-banner">
        <div class="container">
            <p id="offer-text">
                <i class="fas fa-fire"></i>
                خصم 25% على كل التيشيرتات – العرض لفترة محدودة!
                <a href="products.php?category=6" class="offer-link">اشتري الآن</a>
            </p>
        </div>
    </section>

    <!-- Hero Slider -->
    <section id="hero-slider" class="swiper hero-swiper">
        <div class="swiper-wrapper">
            <div class="swiper-slide hero-slide" data-bg="assets/images/hoodies.jpeg">
                <div class="hero-overlay">
                    <div class="hero-content">
                        <h1 data-aos="fade-up">Elevate Your Street Style</h1>
                        <p data-aos="fade-up" data-aos-delay="200">Discover unique fashion pieces crafted for the bold
                            and creative.</p>
                        <a href="products.php" class="cta-btn" data-aos="fade-up" data-aos-delay="400">
                            Shop Now <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="swiper-slide hero-slide" data-bg="assets/images/intro.jpeg">
                <div class="hero-overlay">
                    <div class="hero-content">
                        <h1 data-aos="fade-up">New Drop Just Landed</h1>
                        <p data-aos="fade-up" data-aos-delay="200">Unleash bold fashion tailored for the street-smart
                            generation.</p>
                        <a href="products.php?sort=new" class="cta-btn" data-aos="fade-up" data-aos-delay="400">
                            Explore Collection <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="swiper-slide hero-slide" data-bg="assets/images/intro.jpeg">
                <div class="hero-overlay">
                    <div class="hero-content">
                        <h1 data-aos="fade-up">Summer Vibes Collection</h1>
                        <p data-aos="fade-up" data-aos-delay="200">Fresh designs perfect for the Egyptian summer heat.
                        </p>
                        <a href="products.php?season=summer" class="cta-btn" data-aos="fade-up" data-aos-delay="400">
                            Shop Summer <i class="fas fa-sun"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </section>

    <!-- Quick Stats -->
    <section class="quick-stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item" data-aos="fade-up" data-aos-delay="100">
                    <i class="fas fa-shipping-fast"></i>
                    <span class="stat-number">Free</span>
                    <span class="stat-text">Shipping</span>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-delay="200">
                    <i class="fas fa-medal"></i>
                    <span class="stat-number">Premium</span>
                    <span class="stat-text">Quality</span>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-delay="300">
                    <i class="fas fa-exchange-alt"></i>
                    <span class="stat-number">7 Days</span>
                    <span class="stat-text">Return</span>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-delay="400">
                    <i class="fas fa-headset"></i>
                    <span class="stat-number">24/7</span>
                    <span class="stat-text">Support</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories -->
    <section id="categories" class="section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2 class="section-title">Shop by Category</h2>
                <p class="section-subtitle">Discover our carefully curated collections</p>
            </div>

            <?php if (!empty($categories)): ?>
            <div class="category-grid">
                <?php foreach($categories as $index => $category): 
                    $imagePath = categoryImageUrl($category['category_image'] ?? '');
                ?>
                <div class="category-card" data-aos="zoom-in" data-aos-delay="<?= $index * 100 ?>">
                    <a href="products.php?category=<?= $category['id'] ?>" class="category-link">
                        <div class="category-image">
                            <img src="<?= htmlspecialchars($imagePath) ?>"
                                alt="<?= htmlspecialchars($category['category_name']) ?>" loading="lazy">
                            <div class="category-overlay">
                                <span class="shop-now">Shop Now</span>
                            </div>
                        </div>
                        <div class="category-info">
                            <h3><?= htmlspecialchars($category['category_name']) ?></h3>
                            <?php if (!empty($category['category_description'])): ?>
                            <p><?= htmlspecialchars($category['category_description']) ?></p>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-content" data-aos="fade-up">
                <i class="fas fa-box"></i>
                <p>Categories coming soon! Stay tuned for exciting collections.</p>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Featured Products Tabs -->
    <section class="featured-products-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <h2 class="section-title">Featured Products</h2>
            </div>

            <div class="product-tabs" data-aos="fade-up" data-aos-delay="200">
                <button class="tab-btn active" data-tab="new">New Arrivals</button>
                <button class="tab-btn" data-tab="sale">On Sale</button>
                <button class="tab-btn" data-tab="summer">Summer Collection</button>
            </div>

            <!-- New Arrivals Tab -->
            <div class="tab-content active" id="tab-new">
                <?php if (!empty($latestProducts)): ?>
                <div class="product-grid">
                    <?php foreach ($latestProducts as $index => $product): ?>
                    <div data-aos="fade-up" data-aos-delay="<?= $index * 100 ?>">
                        <?= renderProductCard($product, $pdo) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="tab-footer">
                    <a href="products.php?sort=newest" class="view-all-btn">
                        View All New Arrivals <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <p>No new products yet. Check back soon!</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sale Tab -->
            <div class="tab-content" id="tab-sale">
                <?php if (!empty($saleProducts)): ?>
                <div class="product-grid">
                    <?php foreach ($saleProducts as $index => $product): ?>
                    <div data-aos="fade-up" data-aos-delay="<?= $index * 100 ?>">
                        <?= renderProductCard($product, $pdo) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="tab-footer">
                    <a href="products.php?sale=1" class="view-all-btn">
                        View All Sale Items <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-percent"></i>
                    <p>No sale items right now. Follow us for updates!</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Summer Tab -->
            <div class="tab-content" id="tab-summer">
                <?php if (!empty($summerProducts)): ?>
                <div class="product-grid">
                    <?php foreach ($summerProducts as $index => $product): ?>
                    <div data-aos="fade-up" data-aos-delay="<?= $index * 100 ?>">
                        <?= renderProductCard($product, $pdo) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="tab-footer">
                    <a href="products.php?season=summer" class="view-all-btn">
                        View Summer Collection <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-sun"></i>
                    <p>Summer collection coming soon!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about-us" class="about-section">
        <div class="container">
            <div class="about-content">
                <div class="about-text" data-aos="fade-right">
                    <h2>We Don't Sell Clothes<br>We Build <span class="highlight">Identity</span></h2>
                    <p>BaseMood is more than a brand — it's a mindset. We design streetwear for the bold, the dreamers,
                        and the rebels who dare to stand out.</p>
                    <div class="about-features">
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Premium Egyptian Cotton</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Locally Made with Pride</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Sustainable Fashion</span>
                        </div>
                    </div>
                    <a href="products.php" class="cta-btn">
                        Explore the Collection <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="about-image" data-aos="fade-left">
                    <img src="assets/images/default.png" alt="BaseMood Story" loading="lazy">
                    <div class="image-overlay"></div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'include/footer.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const heroSlides = document.querySelectorAll('.hero-slide[data-bg]');
        heroSlides.forEach(slide => {
            const bgImage = slide.dataset.bg;
            if (bgImage) {
                const img = new Image();
                img.onload = function() {
                    slide.style.backgroundImage = `url('${bgImage}')`;
                };
                img.src = bgImage;
            }
        });
    });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js" defer></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
    <script src="assets/js/home.js" defer></script>
    <script src="assets/js/store.js" defer></script>
</body>

</html>