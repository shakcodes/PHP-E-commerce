<?php
// wallet-checkout.php
// session_start();
require_once 'db.php';
require_once 'payment.php';

$transaction_id = $_GET['txn'];
$wallet = $_GET['wallet'];
$payment = new PaymentGateway();
$payment_details = $payment->getPayment($transaction_id);

// Generate UPI intent link
$upi_id = "store@okhdfcbank"; // Your store's UPI ID
$amount = $payment_details['amount'];
$order_number = $payment_details['order_number'];

// Create UPI intent URL
$upi_intent = "upi://pay?pa=$upi_id&pn=YourStore&am=$amount&tn=Order%20$order_number&cu=INR";

// Wallet specific schemes
$wallet_schemes = [
    'phonepe' => 'phonepe://pay?params',
    'googlepay' => 'tez://upi/pay?params',
    'paytm' => 'paytmmp://pay?params'
];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Wallet Payment</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: system-ui, sans-serif; }
        body { background: #f5f7fa; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 1rem; }
        .wallet-card { background: white; border-radius: 30px; padding: 2rem; max-width: 400px; width: 100%; text-align: center; box-shadow: 0 20px 40px -10px rgba(0,0,0,0.2); }
        .wallet-icon { font-size: 4rem; color: #3b82f6; margin-bottom: 1rem; }
        h2 { color: #1e293b; margin-bottom: 0.5rem; }
        .amount { font-size: 2rem; font-weight: 700; color: #059669; margin: 1rem 0; }
        .app-buttons { display: flex; flex-direction: column; gap: 1rem; margin: 2rem 0; }
        .app-btn { display: flex; align-items: center; gap: 1rem; padding: 1rem; border: 2px solid #e2e8f0; border-radius: 15px; text-decoration: none; color: inherit; transition: 0.3s; }
        .app-btn:hover { border-color: #3b82f6; background: #f0f7ff; }
        .app-icon { width: 40px; height: 40px; background: #f1f5f9; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .btn-manual { background: #3b82f6; color: white; padding: 1rem; border-radius: 50px; text-decoration: none; font-weight: 600; transition: 0.3s; display: inline-block; }
        .btn-manual:hover { background: #2563eb; transform: translateY(-2px); }
    </style>
</head>
<body>
    <div class="wallet-card">
        <div class="wallet-icon">
            <i class="fas fa-<?php echo $wallet == 'phonepe' ? 'mobile-alt' : ($wallet == 'googlepay' ? 'google' : 'wallet'); ?>"></i>
        </div>
        
        <h2>Pay with <?php echo ucfirst($wallet); ?></h2>
        <p>Order #<?php echo $payment_details['order_number']; ?></p>
        <div class="amount">₹<?php echo number_format($payment_details['amount'], 2); ?></div>
        
        <div class="app-buttons">
            <a href="<?php echo $upi_intent; ?>" class="app-btn">
                <div class="app-icon"><i class="fas fa-qrcode"></i></div>
                <div style="flex: 1; text-align: left;">
                    <strong>Open in <?php echo ucfirst($wallet); ?> App</strong>
                    <br><small>Pay directly from app</small>
                </div>
            </a>
        </div>
        
        <p style="margin: 1rem 0; color: #666;">OR</p>
        
        <p style="margin-bottom: 1rem;">Scan QR code with any UPI app:</p>
        <div style="background: #f8fafd; padding: 2rem; border-radius: 20px; margin-bottom: 1.5rem;">
            <!-- Generate QR code dynamically -->
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo urlencode($upi_intent); ?>" 
                 alt="UPI QR Code" style="width: 150px; height: 150px;">
        </div>
        
        <p style="margin-bottom: 1rem;">
            <small>After payment, click below to confirm</small>
        </p>
        
        <a href="payment-success.php?txn=<?php echo $transaction_id; ?>" class="btn-manual">
            <i class="fas fa-check-circle"></i> I've Completed Payment
        </a>
    </div>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        // Poll for payment status (simplified)
        setTimeout(function() {
            fetch('check-payment-status.php?txn=<?php echo $transaction_id; ?>')
            .then(res => res.json())
            .then(data => {
                if(data.status == 'success') {
                    window.location.href = 'payment-success.php?txn=<?php echo $transaction_id; ?>';
                }
            });
        }, 5000);
    </script>
</body>
</html>