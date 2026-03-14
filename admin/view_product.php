<?php
// view_product.php
// session_start(); // Add this for session messages
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit;
// }

// Check if ID parameter exists and is valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = 'Invalid product ID!';
    $_SESSION['msg_type'] = 'danger';
    header('Location: index.php');
    exit;
}

$id = (int)$_GET['id']; // Cast to integer for security

// Establish database connection
$conn = connect_db();

// Get product details with category information
$sql = "
    SELECT p.*, c.name as category_name, c.description as category_description 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ?
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

// Check if product exists
if (!$product) {
    $_SESSION['message'] = 'Product not found!';
    $_SESSION['msg_type'] = 'danger';
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header('Location: index.php');
    exit;
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

// Set page title
$page_title = 'View Product - ' . htmlspecialchars($product['name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background: linear-gradient(145deg, #f6f9fc 0%, #e9f0f5 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .back-link {
            margin-bottom: 1.5rem;
        }

        .back-link a {
            color: #4a5568;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: white;
            border-radius: 2rem;
            transition: all 0.2s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .back-link a:hover {
            background: #1e2b3c;
            color: white;
            transform: translateX(-5px);
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .alert-danger {
            background: #fed7d7;
            color: #742a2a;
            border: 1px solid #feb2b2;
        }

        .product-card {
            background: white;
            border-radius: 2rem;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.3);
        }

        .product-header {
            background: #1e2b3c;
            color: white;
            padding: 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .product-header i {
            font-size: 2.5rem;
            color: #3b82f6;
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 1.5rem;
        }

        .product-header h1 {
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }

        .product-header p {
            color: #a0aec0;
            font-size: 0.9rem;
        }

        .product-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            padding: 2rem;
        }

        .product-image {
            background: #f7fafc;
            border-radius: 1.5rem;
            padding: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 300px;
            border: 2px dashed #e2e8f0;
        }

        .product-image img {
            max-width: 100%;
            max-height: 300px;
            border-radius: 1rem;
            object-fit: contain;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .product-image .no-image {
            text-align: center;
            color: #a0aec0;
        }

        .product-image .no-image i {
            font-size: 5rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .product-info {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .info-group {
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 1rem;
        }

        .info-label {
            color: #718096;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-label i {
            width: 20px;
            color: #10b981;
        }

        .info-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1e2b3c;
        }

        .price-tag {
            font-size: 2rem;
            color: #10b981;
            font-weight: 700;
        }

        .stock-badge {
            display: inline-block;
            padding: 0.5rem 1.2rem;
            border-radius: 2rem;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .stock-high {
            background: #c6f6d5;
            color: #22543d;
        }

        .stock-medium {
            background: #feebc8;
            color: #744210;
        }

        .stock-low {
            background: #fed7d7;
            color: #742a2a;
        }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1.2rem;
            border-radius: 2rem;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .status-active {
            background: #c6f6d5;
            color: #22543d;
        }

        .status-inactive {
            background: #e2e8f0;
            color: #4a5568;
        }

        .status-draft {
            background: #feebc8;
            color: #744210;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.8rem 1.8rem;
            border-radius: 2rem;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px #3b82f6;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
        }

        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px #f59e0b;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px #ef4444;
        }

        .meta-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 0.5rem;
        }

        @media (max-width: 768px) {
            .product-content {
                grid-template-columns: 1fr;
            }
            
            .product-header {
                flex-direction: column;
                text-align: center;
            }
            
            .action-buttons {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['msg_type']; ?>">
                <i class="fas <?php echo $_SESSION['msg_type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php 
                    echo $_SESSION['message'];
                    unset($_SESSION['message']);
                    unset($_SESSION['msg_type']);
                ?>
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="manage-products.php">
                <i class="fas fa-arrow-left"></i> Back to Products
            </a>
        </div>

        <div class="product-card">
            <div class="product-header">
                <i class="fas fa-box-open"></i>
                <div>
                    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                    <p>
                        <i class="fas fa-hashtag"></i> Product ID: #<?php echo $product['id']; ?> | 
                        <i class="fas fa-calendar"></i> Added: <?php echo isset($product['created_at']) ? date('F j, Y', strtotime($product['created_at'])) : 'N/A'; ?>
                    </p>
                </div>
            </div>

            <div class="product-content">
                <div class="product-image">
                    <?php 
                    // Check if image exists
                    $image_path = '../uploads/' . $product['image'];
                    if (!empty($product['image']) && file_exists($image_path)): 
                    ?>
                        <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-image"></i>
                            <p>No image available</p>
                            <small style="color: #cbd5e0;">Upload a product image to display here</small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="product-info">
                    <div class="info-group">
                        <div class="info-label"><i class="fas fa-tag"></i> Price</div>
                        <div class="price-tag">$<?php echo number_format($product['price'], 2); ?></div>
                    </div>

                    <div class="info-group">
                        <div class="info-label"><i class="fas fa-layer-group"></i> Category</div>
                        <div class="info-value"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></div>
                        <?php if (!empty($product['category_description'])): ?>
                            <p style="color: #718096; margin-top: 0.5rem; font-size: 0.9rem;">
                                <i class="fas fa-info-circle"></i> 
                                <?php echo htmlspecialchars($product['category_description']); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="info-group">
                        <div class="info-label"><i class="fas fa-cubes"></i> Stock Status</div>
                        <div class="info-value">
                            <?php 
                            $stock_class = 'stock-high';
                            $stock_text = 'In Stock';
                            
                            if ($product['stock'] == 0) {
                                $stock_class = 'stock-low';
                                $stock_text = 'Out of Stock';
                            } elseif ($product['stock'] < 10) {
                                $stock_class = 'stock-medium';
                                $stock_text = 'Low Stock';
                            }
                            ?>
                            <span class="stock-badge <?php echo $stock_class; ?>">
                                <i class="fas <?php echo $stock_class == 'stock-high' ? 'fa-check-circle' : ($stock_class == 'stock-medium' ? 'fa-exclamation-triangle' : 'fa-times-circle'); ?>"></i>
                                <?php echo $product['stock']; ?> units - <?php echo $stock_text; ?>
                            </span>
                        </div>
                    </div>

                    <div class="info-group">
                        <div class="info-label"><i class="fas fa-info-circle"></i> Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $product['status'] ?? 'draft'; ?>">
                                <i class="fas <?php 
                                    echo ($product['status'] == 'active') ? 'fa-check-circle' : 
                                        (($product['status'] == 'inactive') ? 'fa-ban' : 'fa-pen'); 
                                ?>"></i>
                                <?php echo ucfirst($product['status'] ?? 'Draft'); ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($product['description'])): ?>
                    <div class="info-group">
                        <div class="info-label"><i class="fas fa-align-left"></i> Description</div>
                        <div class="info-value" style="font-weight: normal; line-height: 1.6; color: #4a5568;">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="meta-info">
                        <div>
                            <div class="info-label"><i class="fas fa-clock"></i> Last Updated</div>
                            <div><?php echo isset($product['updated_at']) ? date('M j, Y g:i A', strtotime($product['updated_at'])) : 'N/A'; ?></div>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Edit Product
                        </a>
                        <a href="manage-products.php?delete=<?php echo $product['id']; ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Are you sure you want to delete this product?\n\nProduct: <?php echo htmlspecialchars($product['name']); ?>\nThis action cannot be undone!')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                        <a href="../product-detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary" target="_blank">
                            <i class="fas fa-external-link-alt"></i> View on Site
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Add keyboard shortcut for editing (Ctrl+E)
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                window.location.href = 'edit-product.php?id=<?php echo $product['id']; ?>';
            }
        });
    </script>
</body>
</html>