<?php
// index.php
// session_start();
require_once './includes/config.php';
require_once './includes/db.php';
require_once './includes/functions.php';

// Connect to database
$conn = connect_db();

// Get data for homepage
$featured_products = getFeaturedProducts(8);
$categories = getCategories();
$latest_products = getLatestProducts(4);

// Get cart count for header
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopHub - Your Online Store</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Navbar Styles */
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 700;
            color: #333;
        }

        .navbar-brand span {
            color: #007bff;
        }

        .cart-icon {
            position: relative;
            font-size: 1.5rem;
            color: #333;
            transition: color 0.3s;
        }

        .cart-icon:hover {
            color: #007bff;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -12px;
            background: #dc3545;
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            min-width: 20px;
            text-align: center;
            transition: transform 0.3s;
        }

        .cart-count.bounce {
            animation: bounce 0.3s ease;
        }

        @keyframes bounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.3); }
        }

        /* Hero Slider */
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 0;
        }

        .hero-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        /* Category Cards */
        .category-card {
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            height: 100%;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .category-card img {
            height: 200px;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .category-card:hover img {
            transform: scale(1.05);
        }

        .category-card .card-body {
            text-align: center;
            padding: 1.5rem;
        }

        .category-card .card-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .category-card .card-text {
            color: #6c757d;
        }

        /* Product Cards */
        .product-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
            height: 100%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .product-card .card-img-top {
            height: 250px;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .product-card:hover .card-img-top {
            transform: scale(1.05);
        }

        .product-card .card-body {
            padding: 1.5rem;
        }

        .product-card .card-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .product-card .card-title a {
            color: #333;
            text-decoration: none;
        }

        .product-card .card-title a:hover {
            color: #007bff;
        }

        .product-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: #28a745;
            margin: 1rem 0;
        }

        .old-price {
            font-size: 1rem;
            color: #6c757d;
            text-decoration: line-through;
            margin-right: 0.5rem;
        }

        .btn-add-to-cart {
            width: 100%;
            padding: 0.75rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-add-to-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,123,255,0.3);
        }

        /* Features Section */
        .feature-box {
            text-align: center;
            padding: 2rem;
            transition: transform 0.3s;
        }

        .feature-box:hover {
            transform: translateY(-5px);
        }

        .feature-box i {
            font-size: 3rem;
            color: #007bff;
            margin-bottom: 1rem;
        }

        .feature-box h5 {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .feature-box p {
            color: #6c757d;
            margin-bottom: 0;
        }

        /* Newsletter */
        .newsletter-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 0;
        }

        .newsletter-form {
            max-width: 500px;
            margin: 0 auto;
        }

        /* Notification */
        #notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }

        .notification {
            min-width: 300px;
            margin-bottom: 10px;
            padding: 1rem;
            border-radius: 10px;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .notification.success {
            background: #28a745;
        }

        .notification.error {
            background: #dc3545;
        }

        .notification i {
            font-size: 1.5rem;
        }

        .notification .message {
            flex: 1;
        }

        .notification .close-btn {
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s;
        }

        .notification .close-btn:hover {
            opacity: 1;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Loading Spinner */
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .hero-subtitle {
                font-size: 1rem;
            }
            
            .product-card .card-img-top {
                height: 200px;
            }
            
            #notification-container {
                left: 20px;
                right: 20px;
            }
            
            .notification {
                min-width: auto;
            }
        }
    </style>
</head>
<body>

<!-- Navigation -->
<!-- <nav class="navbar navbar-expand-lg navbar-light bg-white">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-store text-primary me-2"></i>Shop<span>Hub</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="products.php">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="categories.php">Categories</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php">Contact</a>
                </li>
            </ul>
            
            <div class="d-flex align-items-center gap-3">
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span id="cart-count" class="cart-count"><?php echo $cart_count; ?></span>
                </a>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-dark dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-2"></i><?php echo $_SESSION['user_name'] ?? 'Account'; ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="orders.php"><i class="fas fa-box me-2"></i>Orders</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-dark">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                    <a href="register.php" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav> -->

<?php include './includes/header.php';?>

<!-- HERO SLIDER -->
<div id="heroSlider" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="hero-section">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h1 class="hero-title">Premium Tech Gadgets</h1>
                            <p class="hero-subtitle">Discover the latest electronics with up to 40% off. Limited time offer!</p>
                            <a href="category.php?id=1" class="btn btn-light btn-lg">
                                <i class="fas fa-arrow-right me-2"></i>Shop Now
                            </a>
                        </div>
                        <div class="col-md-6 text-center">
                            <img src="assets/images/hero-tech.png" class="img-fluid" alt="Tech Gadgets" style="max-height: 400px;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="carousel-item">
            <div class="hero-section" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h1 class="hero-title">Fashion Essentials</h1>
                            <p class="hero-subtitle">Upgrade your wardrobe with the latest fashion trends. New arrivals daily!</p>
                            <a href="category.php?id=2" class="btn btn-light btn-lg">
                                <i class="fas fa-arrow-right me-2"></i>Explore
                            </a>
                        </div>
                        <div class="col-md-6 text-center">
                            <img src="assets/images/hero-fashion.png" class="img-fluid" alt="Fashion" style="max-height: 400px;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Carousel controls -->
    <button class="carousel-control-prev" type="button" data-bs-target="#heroSlider" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroSlider" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>

<!-- CATEGORIES SECTION -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2>Shop By Category</h2>
            <p class="text-muted">Browse our wide range of categories</p>
        </div>
        
        <div class="row g-4">
            <?php if(!empty($categories)): ?>
                <?php foreach($categories as $cat): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <a href="category.php?id=<?php echo $cat['id']; ?>" class="text-decoration-none">
                            <div class="card category-card">
                                <?php 
                                $cat_image = !empty($cat['image']) ? $cat['image'] : 'default-category.jpg';
                                ?>
                                <img src="assets/images/categories/<?php echo $cat_image; ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo $cat['name']; ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $cat['name']; ?></h5>
                                    <p class="card-text">
                                        <?php echo isset($cat['product_count']) ? $cat['product_count'] : '0'; ?> items
                                    </p>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>No categories found
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Featured Products</h2>
                <p class="text-muted">Hand-picked just for you</p>
            </div>
            <a href="products.php?featured=1" class="btn btn-outline-primary">
                View All <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
        
        <div class="row g-4">
            <?php if(!empty($featured_products)): ?>
                <?php foreach($featured_products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="card product-card">
                            <?php 
                            $product_image = !empty($product['image']) ? $product['image'] : 'default-product.jpg';
                            ?>
                            <img src="assets/images/products/<?php echo $product_image; ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo $product['name']; ?>">
                            
                            <div class="card-body">
                                <?php if(isset($product['category_name'])): ?>
                                    <p class="text-muted small mb-2"><?php echo $product['category_name']; ?></p>
                                <?php endif; ?>
                                
                                <h5 class="card-title">
                                    <a href="product.php?id=<?php echo $product['id']; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </h5>
                                
                                <!-- Rating Stars -->
                                <?php if(isset($product['rating'])): ?>
                                    <div class="mb-2">
                                        <?php echo displayStars($product['rating']); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Price -->
                                <div class="product-price">
                                    <?php if(isset($product['old_price']) && $product['old_price'] > 0): ?>
                                        <span class="old-price">$<?php echo number_format($product['old_price'], 2); ?></span>
                                    <?php endif; ?>
                                    $<?php echo number_format($product['price'], 2); ?>
                                </div>
                                
                                <?php if($product['stock'] > 0): ?>
                                    <button class="btn btn-primary btn-add-to-cart" 
                                            onclick="addToCart(<?php echo $product['id']; ?>, 1, this)">
                                        <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-add-to-cart" disabled>
                                        <i class="fas fa-times-circle me-2"></i>Out of Stock
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>No featured products available
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- NEW ARRIVALS -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2>New Arrivals</h2>
            <p class="text-muted">Check out our latest products</p>
        </div>
        
        <div class="row g-4">
            <?php if(!empty($latest_products)): ?>
                <?php foreach($latest_products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="card product-card">
                            <?php 
                            $product_image = !empty($product['image']) ? $product['image'] : 'default-product.jpg';
                            ?>
                            <img src="assets/images/products/<?php echo $product_image; ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo $product['name']; ?>">
                            
                            <div class="card-body">
                                <h5 class="card-title">
                                    <a href="product.php?id=<?php echo $product['id']; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </h5>
                                
                                <div class="product-price">
                                    $<?php echo number_format($product['price'], 2); ?>
                                </div>
                                
                                <?php if($product['stock'] > 0): ?>
                                    <button class="btn btn-primary btn-add-to-cart" 
                                            onclick="addToCart(<?php echo $product['id']; ?>, 1, this)">
                                        <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-add-to-cart" disabled>
                                        <i class="fas fa-times-circle me-2"></i>Out of Stock
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>No new arrivals
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FEATURES SECTION -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-3 col-6">
                <div class="feature-box">
                    <i class="fas fa-shipping-fast"></i>
                    <h5>Free Shipping</h5>
                    <p>On orders above $50</p>
                </div>
            </div>
            
            <div class="col-md-3 col-6">
                <div class="feature-box">
                    <i class="fas fa-undo"></i>
                    <h5>Easy Returns</h5>
                    <p>30-day return policy</p>
                </div>
            </div>
            
            <div class="col-md-3 col-6">
                <div class="feature-box">
                    <i class="fas fa-lock"></i>
                    <h5>Secure Payment</h5>
                    <p>100% secure transactions</p>
                </div>
            </div>
            
            <div class="col-md-3 col-6">
                <div class="feature-box">
                    <i class="fas fa-headset"></i>
                    <h5>24/7 Support</h5>
                    <p>Dedicated support team</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- NEWSLETTER SECTION -->
<section class="newsletter-section">
    <div class="container text-center">
        <h2>Subscribe to Our Newsletter</h2>
        <p class="mb-4">Get exclusive deals and offers delivered to your inbox</p>
        
        <form class="newsletter-form" action="subscribe.php" method="POST">
            <div class="input-group">
                <input type="email" name="email" class="form-control form-control-lg" 
                       placeholder="Enter your email" required>
                <button type="submit" class="btn btn-warning btn-lg">
                    <i class="fas fa-paper-plane me-2"></i>Subscribe
                </button>
            </div>
        </form>
    </div>
</section>

<!-- Footer -->
<footer class="bg-dark text-white py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h5>ShopHub</h5>
                <p class="text-muted">Your one-stop shop for all your needs. Quality products, competitive prices, and excellent customer service.</p>
                <div class="social-links">
                    <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-instagram fa-lg"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-pinterest fa-lg"></i></a>
                </div>
            </div>
            
            <div class="col-lg-2">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="about.php" class="text-muted text-decoration-none">About Us</a></li>
                    <li class="mb-2"><a href="contact.php" class="text-muted text-decoration-none">Contact</a></li>
                    <li class="mb-2"><a href="faq.php" class="text-muted text-decoration-none">FAQ</a></li>
                    <li class="mb-2"><a href="shipping.php" class="text-muted text-decoration-none">Shipping Info</a></li>
                </ul>
            </div>
            
            <div class="col-lg-2">
                <h5>Categories</h5>
                <ul class="list-unstyled">
                    <?php 
                    $footer_cats = array_slice($categories ?? [], 0, 4);
                    foreach($footer_cats as $cat): 
                    ?>
                        <li class="mb-2"><a href="category.php?id=<?php echo $cat['id']; ?>" class="text-muted text-decoration-none"><?php echo $cat['name']; ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div class="col-lg-4">
                <h5>Contact Info</h5>
                <ul class="list-unstyled">
                    <li class="mb-3">
                        <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                        <span class="text-muted">123 Business Ave, Suite 100, New York, NY 10001</span>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-phone me-2 text-primary"></i>
                        <span class="text-muted">+1 (555) 123-4567</span>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-envelope me-2 text-primary"></i>
                        <span class="text-muted">support@shophub.com</span>
                    </li>
                </ul>
            </div>
        </div>
        
        <hr class="my-4 bg-secondary">
        
        <div class="text-center text-muted">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> ShopHub. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Notification Container -->
<div id="notification-container"></div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Notification system
function showNotification(message, type = 'success') {
    const container = document.getElementById('notification-container');
    
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <div class="message">${message}</div>
        <div class="close-btn" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </div>
    `;
    
    container.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Add animation keyframes
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Add to cart function
function addToCart(productId, quantity = 1, button) {
    // Store original button content
    const originalHTML = button.innerHTML;
    
    // Show loading state
    button.innerHTML = '<span class="spinner"></span> Adding...';
    button.disabled = true;
    
    // Prepare form data
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);
    
    // Send AJAX request
    fetch('ajax/add-to-cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Show success message
            showNotification(data.message, 'success');
            
            // Update cart count
            const cartCount = document.getElementById('cart-count');
            if (cartCount) {
                cartCount.textContent = data.cart_count;
                cartCount.classList.add('bounce');
                setTimeout(() => cartCount.classList.remove('bounce'), 300);
            }
            
            // Change button text temporarily
            button.innerHTML = '<i class="fas fa-check me-2"></i>Added!';
            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.disabled = false;
            }, 2000);
        } else {
            // Show error message
            showNotification(data.message, 'error');
            
            // Restore button
            button.innerHTML = originalHTML;
            button.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to add product to cart. Please try again.', 'error');
        
        // Restore button
        button.innerHTML = originalHTML;
        button.disabled = false;
    });
}

// Update cart count from session (for page load)
document.addEventListener('DOMContentLoaded', function() {
    // You can add additional initialization here if needed
    console.log('Page loaded, cart ready');
});
</script>

</body>
</html>