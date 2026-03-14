<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$conn = connect_db();

// Redirect if not logged in
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to view your orders';
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Orders per page
$offset = ($page - 1) * $limit;

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// Build query
$where_clause = "WHERE user_id = $user_id";
if(!empty($status_filter)) {
    $where_clause .= " AND order_status = '$status_filter'";
}

// Get total orders count
$count_sql = "SELECT COUNT(*) as total FROM orders $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$total_orders = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_orders / $limit);

// Get user orders
$sql = "SELECT * FROM orders 
        $where_clause 
        ORDER BY order_date DESC 
        LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);
$orders = [];
while($row = mysqli_fetch_assoc($result)) {
    $orders[] = $row;
}

$page_title = 'My Orders';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: #f8f9fa;
        }
        
        .orders-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .page-header {
            background: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .order-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
            transition: transform 0.3s;
        }
        
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .order-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .order-body {
            padding: 20px;
        }
        
        .order-items {
            margin-top: 15px;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px dashed #eee;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .item-meta {
            font-size: 0.9rem;
            color: #666;
        }
        
        .order-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-processing {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-shipped {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-delivered {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .filter-buttons {
            margin-bottom: 30px;
        }
        
        .filter-btn {
            display: inline-block;
            padding: 8px 16px;
            margin-right: 10px;
            border-radius: 20px;
            text-decoration: none;
            color: #666;
            background: white;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        
        .filter-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .filter-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination {
            justify-content: center;
            margin-top: 30px;
        }
        
        .page-item.active .page-link {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: #667eea;
        }
        
        .page-link {
            color: #667eea;
        }
        
        .empty-orders {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
        }
        
        .empty-orders i {
            font-size: 80px;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        
        .order-total {
            font-size: 1.2rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 5px;
        }
        
        .tracking-info {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                text-align: center;
            }
            
            .filter-btn {
                display: block;
                margin-bottom: 10px;
            }
        }
    </style>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>My Orders</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="profile.php">My Account</a></li>
                            <li class="breadcrumb-item active">My Orders</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Welcome back, <strong><?php echo $_SESSION['user_name']; ?></strong>!</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container orders-container py-4">
        
        <!-- Filter Buttons -->
        <div class="filter-buttons">
            <a href="orders.php" class="filter-btn <?php echo empty($status_filter) ? 'active' : ''; ?>">
                <i class="fas fa-list me-1"></i>All Orders
            </a>
            <a href="orders.php?status=pending" class="filter-btn <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <i class="fas fa-clock me-1"></i>Pending
            </a>
            <a href="orders.php?status=processing" class="filter-btn <?php echo $status_filter == 'processing' ? 'active' : ''; ?>">
                <i class="fas fa-cog me-1"></i>Processing
            </a>
            <a href="orders.php?status=shipped" class="filter-btn <?php echo $status_filter == 'shipped' ? 'active' : ''; ?>">
                <i class="fas fa-truck me-1"></i>Shipped
            </a>
            <a href="orders.php?status=delivered" class="filter-btn <?php echo $status_filter == 'delivered' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle me-1"></i>Delivered
            </a>
            <a href="orders.php?status=cancelled" class="filter-btn <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">
                <i class="fas fa-times-circle me-1"></i>Cancelled
            </a>
        </div>

        <?php if(empty($orders)): ?>
            <!-- Empty State -->
            <div class="empty-orders">
                <i class="fas fa-shopping-bag"></i>
                <h3>No orders found</h3>
                <p class="text-muted">You haven't placed any orders yet.</p>
                <a href="../products.php" class="btn btn-primary">
                    <i class="fas fa-shopping-cart me-2"></i>Start Shopping
                </a>
            </div>
        <?php else: ?>
            <!-- Orders List -->
            <?php foreach($orders as $order): ?>
                <?php
                // Get order items
                $items_sql = "SELECT * FROM order_items WHERE order_id = {$order['id']}";
                $items_result = mysqli_query($conn, $items_sql);
                $items = [];
                while($item = mysqli_fetch_assoc($items_result)) {
                    $items[] = $item;
                }
                
                // Status class for styling
                $status_class = '';
                switch($order['order_status']) {
                    case 'pending':
                        $status_class = 'status-pending';
                        break;
                    case 'processing':
                        $status_class = 'status-processing';
                        break;
                    case 'shipped':
                        $status_class = 'status-shipped';
                        break;
                    case 'delivered':
                        $status_class = 'status-delivered';
                        break;
                    case 'cancelled':
                        $status_class = 'status-cancelled';
                        break;
                }
                ?>
                
                <div class="order-card">
                    <!-- Order Header -->
                    <div class="order-header">
                        <div>
                            <strong>Order #:</strong> <?php echo $order['order_number']; ?>
                            <span class="ms-3"><strong>Placed on:</strong> <?php echo date('M d, Y', strtotime($order['order_date'])); ?></span>
                        </div>
                        <div>
                            <span class="order-status <?php echo $status_class; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Order Body -->
                    <div class="order-body">
                        <!-- Order Items -->
                        <div class="order-items">
                            <?php foreach($items as $item): ?>
                                <div class="order-item">
                                    <img src="../assets/images/products/<?php echo $item['product_image'] ?? 'default-product.jpg'; ?>" 
                                         alt="<?php echo $item['product_name']; ?>"
                                         class="item-image"
                                         onerror="this.src='../assets/images/no-image.jpg'">
                                    <div class="item-details">
                                        <div class="item-name"><?php echo $item['product_name']; ?></div>
                                        <div class="item-meta">
                                            Quantity: <?php echo $item['quantity']; ?> × 
                                            <?php echo formatPrice($item['price']); ?>
                                        </div>
                                    </div>
                                    <div class="item-total">
                                        <strong><?php echo formatPrice($item['total_amount']); ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Order Summary -->
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <?php if(!empty($order['tracking_number'])): ?>
                                    <div class="tracking-info">
                                        <i class="fas fa-truck me-2"></i>
                                        <strong>Tracking Number:</strong> 
                                        <a href="#" target="_blank"><?php echo $order['tracking_number']; ?></a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <div class="order-total">
                                    Total: <?php echo formatPrice($order['total_amount']); ?>
                                </div>
                                <div class="mt-2">
                                    <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i>View Details
                                    </a>
                                    <?php if($order['order_status'] == 'delivered'): ?>
                                        <a href="invoice.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                            <i class="fas fa-download me-1"></i>Invoice
                                        </a>
                                    <?php endif; ?>
                                    <?php if($order['order_status'] == 'pending'): ?>
                                        <a href="cancel-order.php?id=<?php echo $order['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Are you sure you want to cancel this order?')">
                                            <i class="fas fa-times me-1"></i>Cancel
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Info -->
                        <div class="mt-3 pt-3 border-top">
                            <small class="text-muted">
                                <i class="fas fa-credit-card me-1"></i>
                                Payment Method: <?php echo strtoupper($order['payment_method']); ?> | 
                                Payment Status: 
                                <span class="badge bg-<?php 
                                    echo $order['payment_status'] == 'paid' ? 'success' : 
                                        ($order['payment_status'] == 'pending' ? 'warning' : 'secondary'); 
                                ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <nav aria-label="Orders pagination">
                    <ul class="pagination">
                        <?php if($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
            
        <?php endif; ?>
        
    </div>

    <?php include '../includes/footer.php'; ?>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            let alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });
        }, 5000);
    </script>
    
</body>
</html>