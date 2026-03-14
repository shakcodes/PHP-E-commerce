<?php
require_once './includes/config.php';
require_once './includes/db.php';
require_once './includes/functions.php';

$conn = connect_db();

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($product_id <= 0) {
    header('Location: products.php');
    exit();
}

// Get product details
$sql = "SELECT p.*, c.name as category_name, c.id as category_id 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = $product_id";

// Removed status check since column may not exist
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = 'Product not found';
    header('Location: products.php');
    exit();
}

$product = mysqli_fetch_assoc($result);

// Update product views (if column exists)
// mysqli_query($conn, "UPDATE products SET views_count = views_count + 1 WHERE id = $product_id");

// Get product images (if table exists)
$product_images = [];
// $sql = "SELECT * FROM product_images WHERE product_id = $product_id ORDER BY is_primary DESC, sort_order ASC";
// $images_result = mysqli_query($conn, $sql);
// while($row = mysqli_fetch_assoc($images_result)) {
//     $product_images[] = $row;
// }

// Get product reviews
$sql = "SELECT r.*, u.name as user_name 
        FROM reviews r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.product_id = $product_id 
        ORDER BY r.created_at DESC 
        LIMIT 10";
$reviews_result = mysqli_query($conn, $sql);
$reviews = [];
if($reviews_result) {
    while($row = mysqli_fetch_assoc($reviews_result)) {
        $reviews[] = $row;
    }
}

// Get rating summary
$sql = "SELECT 
            COUNT(*) as total_reviews,
            ROUND(AVG(rating), 1) as average_rating,
            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
        FROM reviews 
        WHERE product_id = $product_id";
$rating_result = mysqli_query($conn, $sql);
$rating_summary = mysqli_fetch_assoc($rating_result);

// Get related products (same category)
$sql = "SELECT * FROM products 
        WHERE category_id = {$product['category_id']} 
        AND id != $product_id 
        LIMIT 4";
$related_result = mysqli_query($conn, $sql);
$related_products = [];
if($related_result) {
    while($row = mysqli_fetch_assoc($related_result)) {
        $related_products[] = $row;
    }
}

// Handle add to cart
if(isset($_POST['add_to_cart'])) {
    $quantity = (int)$_POST['quantity'];
    
    if(addToCart($product_id, $quantity)) {
        $_SESSION['success'] = 'Product added to cart successfully!';
    } else {
        $_SESSION['error'] = 'Failed to add product to cart. Only ' . $product['stock'] . ' items available.';
    }
    
    header('Location: cart.php');
    exit();
}

// Handle add to wishlist
if(isset($_POST['add_to_wishlist']) && isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    
    // Check if wishlist table exists
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'wishlist'");
    if(mysqli_num_rows($table_check) == 0) {
        $_SESSION['error'] = 'Wishlist feature is not available';
        header('Location: product-detail.php?id=' . $product_id);
        exit();
    }
    
    // Check if already in wishlist
    $check_sql = "SELECT id FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    $check_result = mysqli_query($conn, $check_sql);
    
    if(mysqli_num_rows($check_result) == 0) {
        $sql = "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)";
        if(mysqli_query($conn, $sql)) {
            $_SESSION['success'] = 'Product added to wishlist!';
        } else {
            $_SESSION['error'] = 'Failed to add to wishlist';
        }
    } else {
        $_SESSION['info'] = 'Product already in wishlist';
    }
    
    header('Location: product-detail.php?id=' . $product_id);
    exit();
}

// Handle review submission
if(isset($_POST['submit_review']) && isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    $rating = (int)$_POST['rating'];
    $comment = mysqli_real_escape_string($conn, $_POST['comment']);
    
    // Check if user already reviewed
    $check_sql = "SELECT id FROM reviews WHERE product_id = $product_id AND user_id = $user_id";
    $check_result = mysqli_query($conn, $check_sql);
    
    if(mysqli_num_rows($check_result) == 0) {
        $sql = "INSERT INTO reviews (product_id, user_id, rating, comment) 
                VALUES ($product_id, $user_id, $rating, '$comment')";
        
        if(mysqli_query($conn, $sql)) {
            $_SESSION['success'] = 'Thank you for your review!';
        } else {
            $_SESSION['error'] = 'Failed to submit review';
        }
    } else {
        $_SESSION['info'] = 'You have already reviewed this product';
    }
    
    header('Location: product-detail.php?id=' . $product_id . '#reviews');
    exit();
}

$page_title = $product['name'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .product-image {
            width: 100%;
            height: 400px;
            object-fit: contain;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
        }
        
        .thumbnail-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        
        .thumbnail-image:hover {
            border-color: #0d6efd;
            transform: scale(1.05);
        }
        
        .price {
            font-size: 2rem;
            color: #0d6efd;
            font-weight: bold;
        }
        
        .old-price {
            font-size: 1.2rem;
            color: #6c757d;
            text-decoration: line-through;
            margin-left: 10px;
        }
        
        .stock-badge {
            font-size: 1rem;
            padding: 8px 15px;
        }
        
        .rating-stars {
            color: #ffc107;
            font-size: 1.2rem;
        }
        
        .review-item {
            border-bottom: 1px solid #dee2e6;
            padding: 20px 0;
        }
        
        .progress {
            height: 8px;
        }
        
        .quantity-input {
            width: 100px;
            text-align: center;
        }
        
        .product-highlight {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: #0d6efd;
            font-weight: 600;
        }
        
        .related-product-card {
            transition: transform 0.3s;
            height: 100%;
        }
        
        .related-product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .wishlist-btn {
            flex: 0 0 auto;
        }
        
        .cart-btn {
            flex: 1;
        }
    </style>
</head>

<body>

    <?php include 'includes/header.php'; ?>

    <div class="container py-4">
        
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                <li class="breadcrumb-item"><a href="category.php?id=<?php echo $product['category_id']; ?>">
                    <?php echo $product['category_name']; ?>
                </a></li>
                <li class="breadcrumb-item active"><?php echo $product['name']; ?></li>
            </ol>
        </nav>
        
        <div class="row">
            <!-- Product Images -->
            <div class="col-lg-6 mb-4">
                <!-- Main Image -->
                <img src="assets/images/products/<?php echo $product['image'] ?? 'default-product.jpg'; ?>" 
                     alt="<?php echo $product['name']; ?>" 
                     class="product-image mb-3" 
                     id="mainProductImage"
                     onerror="this.src='assets/images/no-image.jpg'">
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-6">
                <h1 class="mb-3"><?php echo $product['name']; ?></h1>
                
                <!-- Ratings -->
                <div class="d-flex align-items-center mb-3">
                    <div class="rating-stars me-2">
                        <?php echo displayStars($rating_summary['average_rating'] ?? 0); ?>
                    </div>
                    <span class="text-muted">
                        (<?php echo $rating_summary['total_reviews'] ?? 0; ?> reviews)
                    </span>
                </div>
                
                <!-- Price -->
                <div class="mb-4">
                    <span class="price"><?php echo formatPrice($product['price']); ?></span>
                </div>
                
                <!-- Stock Status -->
                <div class="mb-4">
                    <?php if($product['stock'] > 10): ?>
                        <span class="badge bg-success stock-badge">
                            <i class="fas fa-check-circle me-2"></i>In Stock (<?php echo $product['stock']; ?>+)
                        </span>
                    <?php elseif($product['stock'] > 0): ?>
                        <span class="badge bg-warning text-dark stock-badge">
                            <i class="fas fa-exclamation-circle me-2"></i>Only <?php echo $product['stock']; ?> left
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger stock-badge">
                            <i class="fas fa-times-circle me-2"></i>Out of Stock
                        </span>
                    <?php endif; ?>
                </div>
                
                <!-- Product Highlights -->
                <div class="product-highlight">
                    <h5 class="mb-3">Product Highlights</h5>
                    <ul class="list-unstyled">
                        <?php if(!empty($product['category_name'])): ?>
                            <li class="mb-2">
                                <i class="fas fa-tag text-primary me-2"></i>
                                <strong>Category:</strong> <?php echo $product['category_name']; ?>
                            </li>
                        <?php endif; ?>
                        <li class="mb-2">
                            <i class="fas fa-truck text-primary me-2"></i>
                            <strong>Free Shipping:</strong> On orders above $50
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-undo text-primary me-2"></i>
                            <strong>Returns:</strong> 30-day return policy
                        </li>
                    </ul>
                </div>
                
                <!-- Action Buttons -->
                <?php if($product['stock'] > 0): ?>
                    <form method="POST" class="mb-4">
                        <div class="row g-3">
                            <div class="col-auto">
                                <label for="quantity" class="form-label">Quantity:</label>
                            </div>
                            <div class="col-auto">
                                <div class="input-group">
                                    <button type="button" class="btn btn-outline-secondary" onclick="decrementQuantity()">-</button>
                                    <input type="number" name="quantity" id="quantity" class="form-control quantity-input" 
                                           value="1" min="1" max="<?php echo $product['stock']; ?>">
                                    <button type="button" class="btn btn-outline-secondary" onclick="incrementQuantity(<?php echo $product['stock']; ?>)">+</button>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="action-buttons">
                                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-lg cart-btn">
                                        <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                    </button>
                                    
                                    <?php if(isLoggedIn()): ?>
                                        <button type="submit" name="add_to_wishlist" class="btn btn-outline-danger btn-lg wishlist-btn">
                                            <i class="far fa-heart"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <button class="btn btn-secondary btn-lg w-100 mb-4" disabled>
                        <i class="fas fa-times-circle me-2"></i>Out of Stock
                    </button>
                <?php endif; ?>
                
                <!-- Login prompt for wishlist -->
                <?php if(!isLoggedIn()): ?>
                    <div class="alert alert-info mt-2">
                        <i class="fas fa-info-circle me-2"></i>
                        <a href="login.php?redirect=product-detail.php?id=<?php echo $product_id; ?>" class="alert-link">Login</a> to add items to wishlist
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Product Details Tabs -->
        <div class="row mt-5">
            <div class="col-12">
                <ul class="nav nav-tabs" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="description-tab" data-bs-toggle="tab" 
                                data-bs-target="#description" type="button" role="tab">
                            <i class="fas fa-info-circle me-2"></i>Description
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" 
                                data-bs-target="#reviews" type="button" role="tab">
                            <i class="fas fa-star me-2"></i>Reviews (<?php echo $rating_summary['total_reviews'] ?? 0; ?>)
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content p-4 bg-white border border-top-0 rounded-bottom">
                    
                    <!-- Description Tab -->
                    <div class="tab-pane fade show active" id="description" role="tabpanel">
                        <h5 class="mb-3">Product Description</h5>
                        <div class="product-description">
                            <?php echo nl2br($product['description'] ?: 'No description available'); ?>
                        </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <div class="row">
                            <!-- Rating Summary -->
                            <div class="col-md-4 mb-4">
                                <div class="text-center">
                                    <h2 class="display-4"><?php echo $rating_summary['average_rating'] ?? 0; ?></h2>
                                    <div class="rating-stars mb-2">
                                        <?php echo displayStars($rating_summary['average_rating'] ?? 0); ?>
                                    </div>
                                    <p class="text-muted">Based on <?php echo $rating_summary['total_reviews'] ?? 0; ?> reviews</p>
                                </div>
                            </div>
                            
                            <!-- Reviews List -->
                            <div class="col-md-8">
                                <h5 class="mb-3">Customer Reviews</h5>
                                
                                <?php if(empty($reviews)): ?>
                                    <div class="text-center py-5">
                                        <i class="far fa-star fa-3x text-muted mb-3"></i>
                                        <h6>No reviews yet</h6>
                                        <p class="text-muted">Be the first to review this product</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach($reviews as $review): ?>
                                        <div class="review-item">
                                            <div class="d-flex justify-content-between mb-2">
                                                <h6 class="fw-bold"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo date('F j, Y', strtotime($review['created_at'])); ?>
                                                </small>
                                            </div>
                                            <div class="rating-stars mb-2">
                                                <?php echo displayStars($review['rating']); ?>
                                            </div>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                
                                <!-- Write Review Form -->
                                <?php if(isLoggedIn()): ?>
                                    <div class="mt-4 pt-4 border-top">
                                        <h5 class="mb-3">Write a Review</h5>
                                        <form method="POST">
                                            <div class="mb-3">
                                                <label class="form-label">Rating</label>
                                                <select name="rating" class="form-select" required>
                                                    <option value="">Select rating</option>
                                                    <option value="5">5 - Excellent</option>
                                                    <option value="4">4 - Very Good</option>
                                                    <option value="3">3 - Average</option>
                                                    <option value="2">2 - Poor</option>
                                                    <option value="1">1 - Terrible</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Your Review</label>
                                                <textarea name="comment" class="form-control" rows="4" 
                                                          placeholder="Share your experience with this product..." required></textarea>
                                            </div>
                                            <button type="submit" name="submit_review" class="btn btn-primary">
                                                Submit Review
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info mt-4">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Please <a href="login.php?redirect=product-detail.php?id=<?php echo $product_id; ?>">login</a> 
                                        to write a review.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if(!empty($related_products)): ?>
            <div class="row mt-5">
                <div class="col-12">
                    <h3 class="mb-4">Related Products</h3>
                </div>
                
                <?php foreach($related_products as $related): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card related-product-card shadow-sm h-100">
                            <img src="assets/images/products/<?php echo $related['image'] ?? 'default-product.jpg'; ?>" 
                                 class="card-img-top" alt="<?php echo $related['name']; ?>"
                                 style="height: 200px; object-fit: cover;"
                                 onerror="this.src='assets/images/no-image.jpg'">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo $related['name']; ?></h6>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-primary"><?php echo formatPrice($related['price']); ?></span>
                                    <a href="product-detail.php?id=<?php echo $related['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">View</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <script>
        // Quantity increment/decrement
        function incrementQuantity(max) {
            let input = document.getElementById('quantity');
            if(input) {
                let value = parseInt(input.value);
                if(value < max) {
                    input.value = value + 1;
                }
            }
        }
        
        function decrementQuantity() {
            let input = document.getElementById('quantity');
            if(input) {
                let value = parseInt(input.value);
                if(value > 1) {
                    input.value = value - 1;
                }
            }
        }
        
        // Validate quantity input
        document.getElementById('quantity')?.addEventListener('change', function() {
            let value = parseInt(this.value);
            let max = parseInt(this.max);
            let min = parseInt(this.min);
            
            if(isNaN(value) || value < min) {
                this.value = min;
            } else if(value > max) {
                this.value = max;
            }
        });
    </script>
    
</body>
</html>