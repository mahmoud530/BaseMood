
<footer class="footer">
    <div class="container">
        <!-- Main Footer Content -->
        <div class="footer-main">
            <div class="footer-grid">
                <!-- Company Info -->
                <div class="footer-section">
                    <h3 class="footer-title">BaseMood</h3>
                    <p class="footer-desc">Premium streetwear for the bold and creative. Made in Egypt with love and passion for authentic fashion.</p>
                    <div class="social-links">
                        <a href="#" class="social-link" aria-label="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="Facebook">
                            <i class="fab fa-facebook"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="TikTok">
                            <i class="fab fa-tiktok"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="footer-section">
                    <h4 class="footer-subtitle">Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="products.php">All Products</a></li>
                        <li><a href="products.php?sort=new">New Arrivals</a></li>
                        <li><a href="products.php?sale=1">Sale</a></li>
                        <li><a href="#about-us">About Us</a></li>
                    </ul>
                </div>

                <!-- Categories -->
                <div class="footer-section">
                    <h4 class="footer-subtitle">Categories</h4>
                    <ul class="footer-links">
                        <?php 
                        $footer_categories = getCategories($pdo);
                        foreach($footer_categories as $category): 
                        ?>
                            <li>
                                <a href="products.php?category=<?= $category['id'] ?>">
                                    <?= htmlspecialchars($category['category_name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Contact & Support -->
                <div class="footer-section">
                    <h4 class="footer-subtitle">Contact & Support</h4>
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <span>+20 100 123 4567</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <span>basemood@gmail.com</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Cairo, Egypt</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-clock"></i>
                            <span>24/7 Customer Support</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Service -->
        <div class="footer-services">
            <div class="service-grid">
                <div class="service-item">
                    <i class="fas fa-shipping-fast"></i>
                    <div class="service-text">
                        <strong>Free Shipping</strong>
                    </div>
                </div>
                <div class="service-item">
                    <i class="fas fa-exchange-alt"></i>
                    <div class="service-text">
                        <strong>Easy Returns</strong>
                        <span>7-day return policy</span>
                    </div>
                </div>
                <div class="service-item">
                    <i class="fas fa-shield-alt"></i>
                    <div class="service-text">
                        <strong>Secure Payment</strong>
                        <span>Cash on delivery</span>
                    </div>
                </div>
                <div class="service-item">
                    <i class="fas fa-headset"></i>
                    <div class="service-text">
                        <strong>24/7 Support</strong>
                        <span>Always here to help</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <div class="copyright">
                    <p>&copy; <?= date('Y') ?> BaseMood. All rights reserved. Made with <i class="fas fa-heart"></i> in Egypt</p>
                </div>
                <div class="footer-bottom-links">
                    <a href="#" class="footer-link">Privacy Policy</a>
                    <a href="#" class="footer-link">Terms of Service</a>
                    <a href="#" class="footer-link">Shipping Policy</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Back to Top Button -->
    <button class="back-to-top" id="back-to-top" aria-label="Back to top">
        <i class="fas fa-arrow-up"></i>
    </button>
</footer>
<script>
// Back to top functionality
document.addEventListener('DOMContentLoaded', function() {
    const backToTopBtn = document.getElementById('back-to-top');
    
    // Show/hide back to top button
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopBtn.classList.add('visible');
        } else {
            backToTopBtn.classList.remove('visible');
        }
    });
    
    // Smooth scroll to top
    backToTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
});
</script>