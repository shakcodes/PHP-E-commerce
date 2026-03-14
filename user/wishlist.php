<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$conn = connect_db();

// Redirect if not logged in
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to view your wishlist';
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
// Add this at the top of wishlist.php (after user check)
if(isset($_POST['add_to_wishlist'])) {
    $product_id = (int)$_POST['product_id'];
    
    // Check if already in wishlist
    $check_sql = "SELECT id FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    $check_result = mysqli_query($conn, $check_sql);
    
    if(mysqli_num_rows($check_result) == 0) {
        $insert_sql = "INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $product_id)";
        if(mysqli_query($conn, $insert_sql)) {
            $_SESSION['success'] = 'Added to wishlist';
        }
    } else {
        $_SESSION['info'] = 'Already in wishlist';
    }
    header('Location: product-detail.php?id=' . $product_id);
    exit();
}

// Handle remove from wishlist
if(isset($_GET['remove'])) {
    $product_id = (int)$_GET['remove'];
    $delete_sql = "DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
    mysqli_query($conn, $delete_sql);
    $_SESSION['success'] = 'Item removed from wishlist';
    header('Location: wishlist.php');
    exit();
}

// Handle add to cart from wishlist
if(isset($_POST['add_to_cart'])) {
    $product_id = (int)$_POST['product_id'];
    
    if(addToCart($product_id, 1)) {
        // Remove from wishlist after adding to cart (optional)
        $delete_sql = "DELETE FROM wishlist WHERE user_id = $user_id AND product_id = $product_id";
        mysqli_query($conn, $delete_sql);
        $_SESSION['success'] = 'Product moved to cart';
    } else {
        $_SESSION['error'] = 'Failed to add to cart';
    }
    header('Location: wishlist.php');
    exit();
}

// Get wishlist items
$sql = "SELECT w.*, p.name, p.price, p.image, p.stock, p.description 
        FROM wishlist w 
        JOIN products p ON w.product_id = p.id 
        WHERE w.user_id = $user_id 
        ORDER BY w.created_at DESC";
$result = mysqli_query($conn, $sql);

$page_title = 'My Wishlist';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .wishlist-item {
            transition: transform 0.3s;
        }
        .wishlist-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .empty-wishlist {
            text-align: center;
            padding: 60px 20px;
        }
        .empty-wishlist i {
            font-size: 80px;
            color: #dee2e6;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="container py-5">
        <h1 class="mb-4"><i class="fas fa-heart text-danger me-2"></i>My Wishlist</h1>

        <?php if(mysqli_num_rows($result) == 0): ?>
            <div class="empty-wishlist">
                <i class="fas fa-heart"></i>
                <h3>Your wishlist is empty</h3>
                <p class="text-muted">Save items you love to your wishlist</p>
                <a href="products.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php while($item = mysqli_fetch_assoc($result)): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card wishlist-item h-100">
                            <img src="assets/images/products/<?php echo $item['image'] ?? 'default-product.jpg'; ?>" 
                                 class="card-img-top" alt="<?php echo $item['name']; ?>"
                                 style="height: 200px; object-fit: cover;">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $item['name']; ?></h5>
                                <p class="card-text text-primary fw-bold"><?php echo formatPrice($item['price']); ?></p>
                                <p class="card-text small text-muted"><?php echo substr($item['description'], 0, 100); ?>...</p>
                                
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <form action="" method="POST" class="d-inline">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <?php if($item['stock'] > 0): ?>
                                            <button type="submit" name="add_to_cart" class="btn btn-primary btn-sm">
                                                <i class="fas fa-shopping-cart me-1"></i>Add to Cart
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm" disabled>Out of Stock</button>
                                        <?php endif; ?>
                                    </form>
                                    <a href="?remove=<?php echo $item['product_id']; ?>" 
                                       class="btn btn-outline-danger btn-sm"
                                       onclick="return confirm('Remove from wishlist?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="card-footer text-muted small">
                                Added on <?php echo date('M d, Y', strtotime($item['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>