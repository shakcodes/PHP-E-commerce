<?php
// user/order-confirmation.php
// session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/config.php';

$conn = connect_db();

// if(!isLoggedIn()) {
//     header('Location: login.php');
//     exit();
// }

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$user_id = $_SESSION['user_id'];

// Get order details - FIXED: Use shipping_address and phone from orders table
$sql = "SELECT o.*, 
        u.name as user_name, 
        u.email as user_email
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = "Order not found.";
    header('Location: index.php');
    exit();
}

$order = mysqli_fetch_assoc($result);

// Get order items
$sql = "SELECT oi.*, p.name as product_name, p.image as product_image
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items_result = mysqli_stmt_get_result($stmt);

$order_items = [];
while($row = mysqli_fetch_assoc($items_result)) {
    $order_items[] = $row;
}

// Parse shipping address from orders table
$shipping_address = $order['shipping_address'] ?? '';

// Try to parse address components (if stored as formatted text)
$address_lines = explode("\n", trim($shipping_address));
$address_line1 = $address_lines[0] ?? '';
$address_line2 = $address_lines[1] ?? '';
$city_state = $address_lines[2] ?? '';
$phone = $order['phone'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Confirmation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .confirmation-icon {
            font-size: 80px;
            color: #28a745;
            animation: bounce 1s ease;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-20px);}
            60% {transform: translateY(-10px);}
        }
        
        .order-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .order-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .table th {
            font-weight: 600;
            color: #495057;
        }
        
        .badge {
            padding: 0.5em 1em;
            font-size: 0.85em;
        }
        
        .product-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .address-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            height: 100%;
        }
        
        .print-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            border-radius: 50px;
            padding: 0.8rem 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        
        @media print {
            .no-print, .print-btn {
                display: none !important;
            }
            body {
                background: white;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container py-5">
        <!-- Success Message -->
        <div class="text-center mb-5">
            <i class="fas fa-check-circle confirmation-icon"></i>
            <h1 class="mt-3">Thank You for Your Order!</h1>
            <p class="lead text-muted">Order #<?php echo htmlspecialchars($order['order_number']); ?> has been placed successfully.</p>
            <?php if(isset($_SESSION['user_email'])): ?>
            <p>We've sent a confirmation email to <strong><?php echo htmlspecialchars($_SESSION['user_email']); ?></strong></p>
            <?php endif; ?>
        </div>
        
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <!-- Order Details Card -->
                <div class="card order-card mb-4">
                    <div class="card-header order-header py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Details</h5>
                            <span class="badge bg-light text-dark">Order Date: <?php echo date('F j, Y', strtotime($order['order_date'])); ?></span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <!-- Order Status -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6><i class="fas fa-hashtag text-primary me-2"></i>Order Number</h6>
                                <p class="fs-5"><?php echo htmlspecialchars($order['order_number']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-info-circle text-primary me-2"></i>Order Status</h6>
                                <p>
                                    <span class="badge bg-warning fs-6">
                                        <i class="fas fa-clock me-1"></i><?php echo ucfirst($order['order_status']); ?>
                                    </span>
                                    <span class="badge bg-info ms-2 fs-6">
                                        <i class="fas fa-credit-card me-1"></i><?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Order Items -->
                        <h6 class="mb-3"><i class="fas fa-box text-primary me-2"></i>Items Ordered</h6>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Quantity</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($order_items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if(!empty($item['product_image'])): ?>
                                                <img src="../assets/images/products/<?php echo htmlspecialchars($item['product_image']); ?>" 
                                                     class="product-img me-3" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td class="text-end"><?php echo formatPrice($item['price']); ?></td>
                                        <td class="text-end"><?php echo formatPrice($item['total_amount']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="3" class="text-end fw-bold">Subtotal:</td>
                                        <td class="text-end"><?php echo formatPrice($order['total_amount'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end fw-bold">Shipping:</td>
                                        <td class="text-end">Free</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end fw-bold">Total:</td>
                                        <td class="text-end text-primary fs-5 fw-bold"><?php echo formatPrice($order['total_amount'] ?? 0); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        <!-- Addresses -->
                        <div class="row mt-4">
                            <div class="col-md-6 mb-3">
                                <div class="address-box">
                                    <h6><i class="fas fa-truck text-primary me-2"></i>Shipping Address</h6>
                                    <p class="mb-0">
                                        <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Customer'); ?><br>
                                        <?php echo nl2br(htmlspecialchars($shipping_address)); ?><br>
                                        Phone: <?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="address-box">
                                    <h6><i class="fas fa-credit-card text-primary me-2"></i>Payment Method</h6>
                                    <p class="mb-2">
                                        <strong><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'] ?? 'N/A')); ?></strong>
                                    </p>
                                    <p class="mb-0 text-muted small">
                                        Payment Status: 
                                        <span class="badge bg-<?php echo $order['payment_status'] == 'paid' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($order['payment_status'] ?? 'pending'); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="text-center mt-4 no-print">
                    <a href="products.php" class="btn btn-primary btn-lg me-2">
                        <i class="fas fa-shopping-cart me-2"></i>Continue Shopping
                    </a>
                    <a href="orders.php" class="btn btn-outline-primary btn-lg me-2">
                        <i class="fas fa-list me-2"></i>View All Orders
                    </a>
                    <a href="invoice.php?order_id=<?php echo $order['id']; ?>" class="btn btn-outline-secondary btn-lg">
                        <i class="fas fa-download me-2"></i>Download Invoice
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Print Button -->
    <button onclick="window.print()" class="btn btn-dark print-btn no-print">
        <i class="fas fa-print me-2"></i>Print Confirmation
    </button>
    
    <?php include '../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>