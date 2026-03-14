<?php
require_once './includes/config.php';
require_once './includes/db.php';
require_once './includes/functions.php';

// Connect to database
$conn = connect_db();

// Get data for homepage
$featured_products = getFeaturedProducts(8);
$categories = getCategories();
$latest_products = getLatestProducts(4);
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include './includes/header.php'; ?>

<!-- HERO SLIDER -->
<div id="heroSlider" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="container-fluid bg-primary text-white py-5">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h1>Premium Tech Gadgets</h1>
                            <p>Discover electronics with up to 40% off</p>
                            <a href="category.php?cat=electronics" class="btn btn-light">Shop Now</a>
                        </div>
                        <div class="col-md-6 text-center">
                            <img src="assets/images/hero-tech.png" class="img-fluid" alt="Tech Gadgets">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="carousel-item">
            <div class="container-fluid bg-danger text-white py-5">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h1>Fashion Essentials</h1>
                            <p>Upgrade your wardrobe with latest styles</p>
                            <a href="category.php?cat=fashion" class="btn btn-light">Explore</a>
                        </div>
                        <div class="col-md-6 text-center">
                            <img src="assets/images/hero-fashion.png" class="img-fluid" alt="Fashion">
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
        <h2 class="text-center mb-5">Shop By Category</h2>
        
        <div class="row g-4">
            <?php if(!empty($categories)): ?>
                <?php foreach($categories as $cat): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <a href="category.php?id=<?php echo $cat['id']; ?>" class="text-decoration-none text-dark">
                            <div class="card text-center shadow-sm h-100">
                                <?php 
                                $cat_image = !empty($cat['image']) ? $cat['image'] : 'default-category.jpg';
                                ?>
                                <img src="assets/images/categories/<?php echo $cat_image; ?>" 
                                     class="card-img-top p-3" 
                                     alt="<?php echo $cat['name']; ?>"
                                     style="height: 150px; object-fit: contain;">
                                <div class="card-body">
                                    <h5><?php echo $cat['name']; ?></h5>
                                    <p class="text-muted mb-0">
                                        <?php echo isset($cat['product_count']) ? $cat['product_count'] : '0'; ?> items
                                    </p>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <p>No categories found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Featured Products</h2>
            <a href="products.php?featured=1" class="btn btn-outline-dark">View All</a>
        </div>
        
        <div class="row g-4">
            <?php if(!empty($featured_products)): ?>
                <?php foreach($featured_products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="card h-100 shadow-sm">
                            <?php 
                            $product_image = !empty($product['image']) ? $product['image'] : 'default-product.jpg';
                            ?>
                            <img src="assets/images/products/<?php echo $product_image; ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo $product['name']; ?>"
                                 style="height: 200px; object-fit: cover;">
                            
                            <div class="card-body">
                                <?php if(isset($product['category_name'])): ?>
                                    <h6 class="text-muted"><?php echo $product['category_name']; ?></h6>
                                <?php endif; ?>
                                
                                <h5 class="card-title">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" 
                                       class="text-dark text-decoration-none">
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
                                <div class="fw-bold mb-3">
                                    <?php if(isset($product['old_price']) && $product['old_price'] > 0): ?>
                                        <span class="text-muted text-decoration-line-through me-2">
                                            $<?php echo number_format($product['old_price'], 2); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <span class="text-success fs-5">
                                        $<?php echo number_format($product['price'], 2); ?>
                                    </span>
                                </div>
                                
                                <button class="btn btn-dark w-100" 
                                        onclick="addToCart(<?php echo $product['id']; ?>, 1)"
                                        <?php echo ($product['stock'] <= 0) ? 'disabled' : ''; ?>>
                                    <?php echo ($product['stock'] > 0) ? 'Add to Cart' : 'Out of Stock'; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <p>No featured products available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- NEW ARRIVALS -->
<section class="py-5">
    <div class="container">
        <h2 class="mb-4 text-center">New Arrivals</h2>
        
        <div class="row g-4">
            <?php if(!empty($latest_products)): ?>
                <?php foreach($latest_products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="card h-100 shadow-sm">
                            <?php 
                            $product_image = !empty($product['image']) ? $product['image'] : 'default-product.jpg';
                            ?>
                            <img src="assets/images/products/<?php echo $product_image; ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo $product['name']; ?>"
                                 style="height: 200px; object-fit: cover;">
                            
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="fw-bold fs-5 text-primary">
                                    $<?php echo number_format($product['price'], 2); ?>
                                </p>
                                <button class="btn btn-dark" 
                                        onclick="addToCart(<?php echo $product['id']; ?>, 1)"
                                        <?php echo ($product['stock'] <= 0) ? 'disabled' : ''; ?>>
                                    <?php echo ($product['stock'] > 0) ? 'Add to Cart' : 'Out of Stock'; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <p>No new arrivals</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FEATURES SECTION -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row text-center g-4">
            <div class="col-md-3 col-6">
                <i class="fas fa-shipping-fast fa-3x mb-3 text-primary"></i>
                <h5>Free Shipping</h5>
                <p class="text-muted">On orders above $50</p>
            </div>
            
            <div class="col-md-3 col-6">
                <i class="fas fa-undo fa-3x mb-3 text-primary"></i>
                <h5>Easy Returns</h5>
                <p class="text-muted">30-day return policy</p>
            </div>
            
            <div class="col-md-3 col-6">
                <i class="fas fa-lock fa-3x mb-3 text-primary"></i>
                <h5>Secure Payment</h5>
                <p class="text-muted">100% secure transactions</p>
            </div>
            
            <div class="col-md-3 col-6">
                <i class="fas fa-headset fa-3x mb-3 text-primary"></i>
                <h5>24/7 Support</h5>
                <p class="text-muted">Dedicated support team</p>
            </div>
        </div>
    </div>
</section>

<!-- NEWSLETTER SECTION -->
<section class="bg-dark text-white py-5">
    <div class="container text-center">
        <h2>Subscribe to Our Newsletter</h2>
        <p class="mb-4">Get exclusive deals and offers</p>
        
        <form class="row justify-content-center g-2" action="subscribe.php" method="POST">
            <div class="col-md-5">
                <input type="email" name="email" class="form-control" 
                       placeholder="Enter your email" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-warning w-100">
                    <i class="fas fa-paper-plane me-2"></i>Subscribe
                </button>
            </div>
        </form>
    </div>
</section>

<?php include './includes/footer.php'; ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JS -->
<script src="assets/js/main.js"></script>

<script>
// Simple add to cart function
function addToCart(productId, quantity = 1) {
    fetch('ajax/add-to-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'product_id=' + productId + '&quantity=' + quantity
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert('Product added to cart!');
            // Update cart count in header
            document.getElementById('cart-count').textContent = data.cart_count;
        } else {
            alert(data.message || 'Failed to add product to cart');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred');
    });
}
</script>

</body>
</html>