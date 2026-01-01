// BaseMood Home Page JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // تأخير التشغيل شوية علشان الـ libraries تتحمل
    setTimeout(() => {
        initHeroSlider();
        initProductTabs();
        initAOS();
        updateCounts();
        initSmoothScrolling();
        console.log('🚀 BaseMood Home loaded successfully!');
    }, 100);
});

// Hero Slider Initialization
function initHeroSlider() {
    if (document.querySelector('.hero-swiper') && typeof Swiper !== 'undefined') {
        const heroSwiper = new Swiper('.hero-swiper', {
            loop: true,
            autoplay: {
                delay: 4000,
                disableOnInteraction: false,
            },
            effect: 'fade',
            fadeEffect: {
                crossFade: true
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            on: {
                slideChange: function() {
                    // تحديث AOS لو متوفر
                    if (typeof AOS !== 'undefined') {
                        AOS.refresh();
                    }
                }
            }
        });
        
        // Pause autoplay on hover
        const heroSection = document.querySelector('.hero-swiper');
        if (heroSection) {
            heroSection.addEventListener('mouseenter', () => heroSwiper.autoplay.stop());
            heroSection.addEventListener('mouseleave', () => heroSwiper.autoplay.start());
        }
    }
}

// Product Tabs Functionality
function initProductTabs() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.dataset.tab;
            
            // Remove active class from all buttons and contents
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Add active class to clicked button and corresponding content
            this.classList.add('active');
            const targetContent = document.getElementById(`tab-${targetTab}`);
            if (targetContent) {
                targetContent.classList.add('active');
            }
            
            // Refresh AOS animations إذا كان متوفر
            setTimeout(() => {
                if (typeof AOS !== 'undefined') {
                    AOS.refresh();
                }
            }, 100);
        });
    });
}

// Initialize AOS (Animate On Scroll)
function initAOS() {
    // التحقق من وجود AOS قبل التشغيل
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100,
            disable: 'mobile' // تعطيل على الموبايل للأداء
        });
    } else {
        // لو AOS مش متوفر، جرب تاني بعد شوية
        setTimeout(() => {
            if (typeof AOS !== 'undefined') {
                AOS.init({
                    duration: 800,
                    easing: 'ease-in-out',
                    once: true,
                    offset: 100,
                    disable: 'mobile'
                });
            }
        }, 500);
    }
}

// Update cart and wishlist counts
function updateCounts() {
    updateCartCount();
    updateWishlistCount();
}

// Smooth scrolling for anchor links
function initSmoothScrolling() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Floating notification system - نسخة محسنة
function showFloatingNotification(message, type = 'info') {
    // إزالة الإشعارات الموجودة
    const existingNotifications = document.querySelectorAll('.floating-notification');
    existingNotifications.forEach(notification => notification.remove());
    
    const notification = document.createElement('div');
    notification.className = `floating-notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas ${getNotificationIcon(type)}"></i>
            <span>${message}</span>
            <button class="notification-close">&times;</button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // إضافة حدث الإغلاق
    notification.querySelector('.notification-close').addEventListener('click', () => {
        closeNotification(notification);
    });
    
    // تشغيل الأنيميشن
    setTimeout(() => notification.classList.add('show'), 100);
    
    // إزالة تلقائية بعد 4 ثواني
    setTimeout(() => {
        closeNotification(notification);
    }, 4000);
}

function closeNotification(notification) {
    notification.classList.remove('show');
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 300);
}

function getNotificationIcon(type) {
    switch(type) {
        case 'success': return 'fa-check-circle';
        case 'warning': return 'fa-exclamation-triangle';
        case 'error': return 'fa-times-circle';
        default: return 'fa-info-circle';
    }
}

// إضافة CSS للإشعارات
const notificationStyles = `
.floating-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    transform: translateX(400px);
    transition: transform 0.3s ease;
    z-index: 10000;
    border-left: 4px solid #007bff;
    max-width: 300px;
    min-width: 250px;
}

.floating-notification.show {
    transform: translateX(0);
}

.floating-notification.success {
    border-left-color: #28a745;
}

.floating-notification.warning {
    border-left-color: #ffc107;
}

.floating-notification.error {
    border-left-color: #dc3545;
}

.notification-content {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    position: relative;
}

.notification-close {
    background: none;
    border: none;
    font-size: 1.2rem;
    color: #999;
    cursor: pointer;
    margin-left: auto;
    padding: 0;
    line-height: 1;
}

.notification-close:hover {
    color: #333;
}

.floating-notification i {
    font-size: 1.1rem;
    margin-right: 0.5rem;
}

.floating-notification.success i {
    color: #28a745;
}

.floating-notification.warning i {
    color: #ffc107;
}

.floating-notification.error i {
    color: #dc3545;
}

/* Responsive */
@media (max-width: 768px) {
    .floating-notification {
        top: 10px;
        right: 10px;
        left: 10px;
        max-width: none;
        min-width: auto;
        transform: translateY(-100px);
    }
    
    .floating-notification.show {
        transform: translateY(0);
    }
}
`;

// إضافة الـ styles للصفحة
const styleSheet = document.createElement('style');
styleSheet.textContent = notificationStyles;
document.head.appendChild(styleSheet);