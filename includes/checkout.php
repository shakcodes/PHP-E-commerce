<?php
// checkout.php
// session_start();
require_once 'db.php';
require_once 'payment.php';

$conn = connect_db();
$payment = new PaymentGateway();

// Get user's cart items (simplified - implement your cart logic)
$user_id = $_SESSION['user_id'] ?? 1; // For testing
$total_amount = 1250.00; // Get from cart

// Get available payment methods
$payment_methods = $payment->getPaymentMethods();

// Check if we have payment methods
if (empty($payment_methods)) {
    die("No payment methods available. Please check if payment_methods table has data.");
}

// Create order first
$order_number = 'ORD_' . time() . '_' . $user_id;
$order_sql = "INSERT INTO orders (user_id, order_number, total_amount, order_status, order_date, payment_status) 
              VALUES (?, ?, ?, 'pending', NOW(), 'pending')";
$order_stmt = mysqli_prepare($conn, $order_sql);
mysqli_stmt_bind_param($order_stmt, "isd", $user_id, $order_number, $total_amount);
mysqli_stmt_execute($order_stmt);
$order_id = mysqli_insert_id($conn);
$_SESSION['current_order_id'] = $order_id;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Checkout - Payment</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: system-ui, sans-serif; }
        body { background: linear-gradient(145deg, #f5f7fa 0%, #e9edf5 100%); min-height: 100vh; padding: 2rem; }
        .container { max-width: 600px; margin: 0 auto; }
        .payment-card { background: white; border-radius: 30px; padding: 2rem; box-shadow: 0 20px 40px -10px rgba(0,0,0,0.2); }
        .order-summary { background: #f8fafd; padding: 1.5rem; border-radius: 20px; margin-bottom: 2rem; }
        .payment-methods { display: grid; gap: 1rem; }
        .method { border: 2px solid #e2e8f0; border-radius: 15px; padding: 1rem; cursor: pointer; transition: 0.3s; display: flex; align-items: center; gap: 1rem; }
        .method:hover { border-color: #3b82f6; background: #f0f7ff; }
        .method input[type="radio"] { width: 20px; height: 20px; accent-color: #3b82f6; }
        .method-icon { width: 40px; height: 40px; background: #f1f5f9; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #3b82f6; }
        .btn-pay { width: 100%; padding: 1rem; background: #3b82f6; color: white; border: none; border-radius: 50px; font-size: 1.2rem; font-weight: 600; cursor: pointer; transition: 0.3s; margin-top: 2rem; }
        .btn-pay:hover { background: #2563eb; transform: translateY(-2px); box-shadow: 0 10px 20px -5px #3b82f6; }
        .amount { font-size: 1.5rem; font-weight: 700; color: #059669; }
    </style>
</head>
<body>
    <div class="container">
        <div class="payment-card">
            <h1 style="margin-bottom: 1.5rem; color: #1e293b;">Complete Payment</h1>
            
            <div class="order-summary">
                <h3 style="margin-bottom: 1rem;">Order Summary</h3>
                <p>Order Number: <strong><?php echo $order_number; ?></strong></p>
                <p>Order Total: <span class="amount">₹<?php echo number_format($total_amount, 2); ?></span></p>
            </div>
            
            <form id="paymentForm" action="process-payment.php" method="POST">
                <h3 style="margin-bottom: 1rem;">Select Payment Method</h3>
                <div class="payment-methods">
                    <?php foreach($payment_methods as $method): ?>
                    <label class="method">
                        <input type="radio" name="payment_method_id" value="<?php echo $method['id']; ?>" required>
                        <div class="method-icon">
                            <i class="fas fa-<?php 
                                echo $method['method_code'] == 'razorpay' ? 'credit-card' : 
                                    ($method['method_code'] == 'phonepe' ? 'mobile-alt' : 
                                    ($method['method_code'] == 'googlepay' ? 'google' : 
                                    ($method['method_code'] == 'paytm' ? 'wallet' : 
                                    ($method['method_code'] == 'cod' ? 'truck' : 'money-bill'))));
                            ?>"></i>
                        </div>
                        <div>
                            <strong><?php echo $method['method_name']; ?></strong>
                            <?php if($method['method_code'] == 'cod'): ?>
                                <br><small style="color: #666;">Pay when you receive</small>
                            <?php endif; ?>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
                
                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                <input type="hidden" name="amount" value="<?php echo $total_amount; ?>">
                
                <button type="submit" class="btn-pay">Proceed to Pay</button>
            </form>
        </div>
    </div>
</body>
</html>