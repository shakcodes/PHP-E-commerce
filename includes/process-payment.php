<?php
// process-payment.php
// session_start();
require_once 'db.php';
require_once 'payment.php';

$payment = new PaymentGateway();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = $_POST['order_id'];
    $payment_method_id = $_POST['payment_method_id'];
    $amount = $_POST['amount'];
    $user_id = $_SESSION['user_id'] ?? 1;
    
    // Get payment method details
    $conn = connect_db();
    $method_sql = "SELECT * FROM payment_methods WHERE id = ?";
    $method_stmt = mysqli_prepare($conn, $method_sql);
    mysqli_stmt_bind_param($method_stmt, "i", $payment_method_id);
    mysqli_stmt_execute($method_stmt);
    $method_result = mysqli_stmt_get_result($method_stmt);
    $method = mysqli_fetch_assoc($method_result);
    
    if (!$method) {
        die("Invalid payment method");
    }
    
    // Create payment record
    $result = $payment->createPayment($order_id, $user_id, $payment_method_id, $amount);
    
    if ($result['success']) {
        $transaction_id = $result['transaction_id'];
        
        // Route to appropriate payment gateway
        switch($method['method_code']) {
            case 'cod':
                // Cash on Delivery
                $payment->updatePaymentStatus($transaction_id, 'success', 'COD', json_encode(['method' => 'cod']));
                header('Location: payment-success.php?txn=' . $transaction_id);
                break;
                
            case 'razorpay':
                // Razorpay
                header('Location: razorpay-checkout.php?txn=' . $transaction_id);
                break;
                
            case 'phonepe':
            case 'googlepay':
            case 'paytm':
                // Wallet payments
                header('Location: wallet-checkout.php?txn=' . $transaction_id . '&wallet=' . $method['method_code']);
                break;
                
            default:
                header('Location: checkout.php?error=invalid_method');
        }
        exit;
    } else {
        // Payment creation failed
        header('Location: checkout.php?error=payment_creation_failed');
        exit;
    }
}
?>