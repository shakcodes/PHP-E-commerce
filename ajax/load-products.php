<?php
require_once '../includes/db.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$conn = connect_db();

// Get filter parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where_conditions = ["1=1"];

if($category_id > 0) {
    $where_conditions[] = "p.category_id = $category_id";
}

if($min_price > 0) {
    $where_conditions[] = "p.price >= $min_price";
}

if($max_price > 0) {
    $where_conditions[] = "p.price <= $max_price";
}

if(!empty($search)) {
    $where_conditions[] = "(p.name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

$where_clause = implode(' AND ', $where_conditions);

// Build ORDER BY clause
switch($sort) {
    case 'price_low':
        $order_by = "p.price ASC";
        break;
    case 'price_high':
        $order_by = "p.price DESC";
        break;
    case 'name_asc':
        $order_by = "p.name ASC";
        break;
    case 'name_desc':
        $order_by = "p.name DESC";
        break;
    default:
        $order_by = "p.id DESC";
        break;
}

// Get products
$sql = "SELECT p.*, c.name as category_name,
        (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count,
        (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as avg_rating
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE $where_clause 
        ORDER BY $order_by 
        LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) == 0): ?>
    <div class="no-products">
        <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
        <h4>No Products Found</h4>
        <p class="text-muted">Try adjusting your filters or search criteria.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php while($product = mysqli_fetch_assoc($result)): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card product-card shadow-sm h-100">
                    
                    <!-- Product Badges -->
                    <div class="product-badge">
                        <?php if($product['stock'] <= 0): ?>
                            <span class="badge bg-danger">Out of Stock</span>
                        <?php elseif($product['stock'] < 5): ?>
                            <span class="badge bg-warning text-dark">Only <?php echo $product['stock']; ?> Left</span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Product Image (Clickable) -->
                    <a href="../product-detail.php?id=<?php echo $product['id']; ?>" class="text-decoration-none">
                        <img src="../assets/images/products/<?php echo $product['image'] ?? 'default-product.jpg'; ?>" 
                             class="card-img-top product-image" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='../assets/images/no-image.jpg'"
                             style="height: 200px; object-fit: cover;">
                    </a>
                    
                    <div class="card-body d-flex flex-column">
                        <!-- Category -->
                        <p class="text-muted small mb-1">
                            <i class="fas fa-tag me-1"></i>
                            <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                        </p>
                        
                        <!-- Product Name (Clickable) -->
                        <h6 class="card-title">
                            <a href="../product-detail.php?id=<?php echo $product['id']; ?>" 
                               class="text-dark text-decoration-none product-title">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </a>
                        </h6>
                        
                        <!-- Rating -->
                        <?php if(!empty($product['avg_rating'])): ?>
                        <div class="d-flex align-items-center mb-2">
                            <div class="rating-stars me-2">
                                <?php 
                                $rating = round($product['avg_rating'] * 2) / 2;
                                for($i = 1; $i <= 5; $i++):
                                    if($i <= $rating):
                                        echo '<i class="fas fa-star text-warning"></i>';
                                    elseif($i - 0.5 == $rating):
                                        echo '<i class="fas fa-star-half-alt text-warning"></i>';
                                    else:
                                        echo '<i class="far fa-star text-warning"></i>';
                                    endif;
                                endfor;
                                ?>
                            </div>
                            <small class="text-muted">
                                (<?php echo $product['review_count'] ?? 0; ?>)
                            </small>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Price -->
                        <div class="mt-auto">
                            <div class="h5 text-primary mb-3">
                                <?php echo formatPrice($product['price']); ?>
                            </div>
                            
                            <!-- Add to Cart Button -->
                            <?php if($product['stock'] > 0): ?>
                                <button class="btn btn-primary w-100 btn-add-to-cart" 
                                        onclick="addToCart(<?php echo $product['id']; ?>, this)">
                                    <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                </button>
                            <?php else: ?>
                                <button class="btn btn-secondary w-100" disabled>
                                    <i class="fas fa-times-circle me-2"></i>Out of Stock
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php endif; ?>