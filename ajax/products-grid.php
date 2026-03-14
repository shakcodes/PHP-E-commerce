<?php
require_once './includes/db.php';
require_once './includes/db.php';
require_once './includes/functions.php';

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

if(empty($result) || mysqli_num_rows($result) == 0): ?>
    <div class="no-products">
        <i class="fas fa-box-open"></i>
        <h4>No Products Found</h4>
        <p class="text-muted">Try adjusting your filters or search criteria.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php while($product = mysqli_fetch_assoc($result)): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card product-card shadow-sm">
                    <div class="product-badge">
                        <?php if($product['stock'] <= 0): ?>
                            <span class="badge bg-danger">Out of Stock</span>
                        <?php elseif($product['stock'] < 5): ?>
                            <span class="badge bg-warning text-dark">Only <?php echo $product['stock']; ?> Left</span>
                        <?php endif; ?>
                    </div>
                    
                    <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                        <?php 
                        // Build correct image path
                        $image_path = '';
                        $fallback_image = 'assets/images/no-image.png';
                        
                        if (!empty($product['image'])) {
                            // If image is stored with path, use it directly
                            if (strpos($product['image'], 'assets/') !== false) {
                                $image_path = '../' . $product['image'];
                            } 
                            // If only filename is stored
                            else {
                                $image_path = './assets/images/products/' . $product['image'];
                            }
                        } else {
                            // No image, use placeholder
                            $image_path = '../assets/images/placeholder.jpg';
                        }
                        ?>
                        <img src="<?php echo $image_path; ?>" 
                             class="card-img-top product-image" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             onerror="this.src='../assets/images/placeholder.jpg'">
                    </a>
                    
                    <div class="card-body">
                        <p class="text-muted small mb-1"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></p>
                        <h6 class="card-title">
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="text-dark text-decoration-none">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </a>
                        </h6>
                        
                        <?php if(!empty($product['avg_rating'])): ?>
                        <div class="d-flex align-items-center mb-2">
                            <div class="rating-stars me-2">
                                <?php echo displayStars($product['avg_rating']); ?>
                            </div>
                            <small class="text-muted">(<?php echo $product['review_count']; ?>)</small>
                        </div>
                        <?php endif; ?>
                        
                        <div class="h5 text-primary mb-0">
                            $<?php echo number_format($product['price'], 2); ?>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-white border-0 pb-3">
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
        <?php endwhile; ?>
    </div>
<?php endif; ?>