<?php
// payment-success.php
// session_start();
require_once '../includes/db.php';
require_once '../includes/payment.php';
require_once '../includes/config.php';

// Check if transaction ID is provided
if (!isset($_GET['txn']) || empty($_GET['txn'])) {
    header('Location: ../index.php');
    exit;
}

$transaction_id = $_GET['txn'];
$payment = new PaymentGateway();
$payment_details = $payment->getPayment($transaction_id);

// If payment not found, redirect
if (!$payment_details) {
    header('Location: ../index.php?error=payment_not_found');
    exit;
}
if (isset($_SESSION['cart'])) {
    unset($_SESSION['cart']); // Remove entire cart
    // OR set to empty array
    // $_SESSION['cart'] = [];
}

// Also clear any temporary cart data from database if you store it
$conn = connect_db();
$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id > 0) {
    // If you store cart in database, delete it
    $delete_cart = "DELETE FROM cart WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $delete_cart);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
}

$base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Successful</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: system-ui, sans-serif; }
        body { background: linear-gradient(145deg, #f0fdf4 0%, #dcfce7 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .success-card { background: white; border-radius: 30px; padding: 3rem; max-width: 500px; width: 100%; text-align: center; box-shadow: 0 20px 40px -10px rgba(0,0,0,0.2); }
        .success-icon { width: 80px; height: 80px; background: #10b981; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3rem; margin: 0 auto 2rem; animation: scaleIn 0.5s ease; }
        @keyframes scaleIn {
            0% { transform: scale(0); }
            70% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        h1 { color: #1e293b; margin-bottom: 1rem; }
        .order-info { background: #f8fafc; padding: 1.5rem; border-radius: 20px; margin: 2rem 0; text-align: left; }
        .order-info p { margin-bottom: 0.5rem; }
        .btn { display: inline-block; padding: 1rem 2rem; background: #3b82f6; color: white; text-decoration: none; border-radius: 50px; font-weight: 600; transition: 0.3s; margin: 0.5rem; border: none; cursor: pointer; }
        .btn:hover { background: #2563eb; transform: translateY(-2px); box-shadow: 0 10px 20px -5px #3b82f6; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        .btn-secondary:hover { background: #cbd5e1; }
        .order-number { font-size: 1.2rem; color: #059669; font-weight: 600; margin: 1rem 0; }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1>Payment Successful!</h1>
        <p style="color: #64748b;">Thank you for your purchase</p>
        
        <div class="order-number">
            Order #<?php echo htmlspecialchars($payment_details['order_number']); ?>
        </div>
        
        <div class="order-info">
            <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($payment_details['transaction_id']); ?></p>
            <p><strong>Amount Paid:</strong> ₹<?php echo number_format($payment_details['amount'], 2); ?></p>
            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($payment_details['method_name']); ?></p>
            <p><strong>Status:</strong> <span style="color: #10b981;"><?php echo ucfirst($payment_details['status']); ?></span></p>
        </div>
        
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <!-- FIXED: Added order_id parameter -->
            <a href="/ecommerce/user/order-confirmation.php?order_id=<?php echo $payment_details['order_id']; ?>" class="btn">
                <i class="fas fa-eye me-2"></i>View Order
            </a>
            
            <a href="/ecommerce/index.php" class="btn btn-secondary">
                <i class="fas fa-shopping-cart me-2"></i>Continue Shopping
            </a>
        </div>
        
        <p style="margin-top: 2rem; color: #94a3b8; font-size: 0.9rem;">
            A confirmation email has been sent to your registered email address.
        </p>
    </div>
</body>
</html>