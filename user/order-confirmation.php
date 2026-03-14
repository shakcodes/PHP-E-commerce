<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$conn = connect_db();

if(!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$user_id = $_SESSION['user_id'];

// Get order details
$sql = "SELECT o.*, 
        sa.full_name as ship_name, sa.address_line1 as ship_addr1, sa.address_line2 as ship_addr2,
        sa.city as ship_city, sa.state as ship_state, sa.pincode as ship_pincode, sa.phone as ship_phone,
        ba.full_name as bill_name, ba.address_line1 as bill_addr1, ba.address_line2 as bill_addr2,
        ba.city as bill_city, ba.state as bill_state, ba.pincode as bill_pincode, ba.phone as bill_phone
        FROM orders o
        LEFT JOIN addresses sa ON o.shipping_address_id = sa.id
        LEFT JOIN addresses ba ON o.billing_address_id = ba.id
        WHERE o.id = $order_id AND o.user_id = $user_id";

$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) == 0) {
    header('Location: index.php');
    exit();
}

$order = mysqli_fetch_assoc($result);

// Get order items
$sql = "SELECT * FROM order_items WHERE order_id = $order_id";
$items_result = mysqli_query($conn, $sql);
$order_items = [];
while($row = mysqli_fetch_assoc($items_result)) {
    $order_items[] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Confirmation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .confirmation-icon {
            font-size: 80px;
            color: #28a745;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container py-5">
        <div class="text-center mb-5">
            <i class="fas fa-check-circle confirmation-icon"></i>
            <h1 class="mt-3">Thank You for Your Order!</h1>
            <p class="lead">Order #<?php echo $order['order_number']; ?> has been placed successfully.</p>
            <p>We've sent a confirmation email to <?php echo $_SESSION['user_email']; ?></p>
        </div>
        
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card shadow mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Order Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-sm-6">
                                <h6>Order Date:</h6>
                                <p><?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?></p>
                            </div>
                            <div class="col-sm-6">
                                <h6>Order Status:</h6>
                                <p><span class="badge bg-warning"><?php echo ucfirst($order['order_status']); ?></span></p>
                            </div>
                        </div>
                        
                        <h6 class="mb-3">Items Ordered</h6>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($order_items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><?php echo formatPrice($item['price']); ?></td>
                                    <td><?php echo formatPrice($item['total_amount']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Subtotal:</th>
                                    <th><?php echo formatPrice($order['subtotal']); ?></th>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end">Shipping:</th>
                                    <th><?php echo formatPrice($order['shipping_amount']); ?></th>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end">Tax:</th>
                                    <th><?php echo formatPrice($order['tax_amount']); ?></th>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end">Total:</th>
                                    <th><?php echo formatPrice($order['total_amount']); ?></th>
                                </tr>
                            </tfoot>
                        </table>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <h6>Shipping Address</h6>
                                <p>
                                    <?php echo htmlspecialchars($order['ship_name']); ?><br>
                                    <?php echo htmlspecialchars($order['ship_addr1']); ?><br>
                                    <?php if($order['ship_addr2']): ?>
                                        <?php echo htmlspecialchars($order['ship_addr2']); ?><br>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($order['ship_city']); ?>, 
                                    <?php echo htmlspecialchars($order['ship_state']); ?> - 
                                    <?php echo htmlspecialchars($order['ship_pincode']); ?><br>
                                    Phone: <?php echo htmlspecialchars($order['ship_phone']); ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <h6>Billing Address</h6>
                                <p>
                                    <?php echo htmlspecialchars($order['bill_name']); ?><br>
                                    <?php echo htmlspecialchars($order['bill_addr1']); ?><br>
                                    <?php if($order['bill_addr2']): ?>
                                        <?php echo htmlspecialchars($order['bill_addr2']); ?><br>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($order['bill_city']); ?>, 
                                    <?php echo htmlspecialchars($order['bill_state']); ?> - 
                                    <?php echo htmlspecialchars($order['bill_pincode']); ?><br>
                                    Phone: <?php echo htmlspecialchars($order['bill_phone']); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <h6>Payment Method</h6>
                            <p><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                            <p class="text-muted">
                                Payment Status: <span class="badge bg-warning"><?php echo ucfirst($order['payment_status']); ?></span>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="text-center">
                    <a href="products.php" class="btn btn-primary">Continue Shopping</a>
                    <a href="user/orders.php" class="btn btn-outline-primary">View All Orders</a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
</body>
</html>