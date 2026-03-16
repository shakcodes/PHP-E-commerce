<?php
// razorpay-checkout.php
// session_start();
require_once 'db.php';
require_once 'payment.php';

// Check if transaction ID is provided
if (!isset($_GET['txn']) || empty($_GET['txn'])) {
    die('Invalid transaction ID');
}

$transaction_id = $_GET['txn'];
$payment = new PaymentGateway();
$payment_details = $payment->getPayment($transaction_id);

// Check if payment details found
if (!$payment_details) {
    // Redirect to checkout with error
    header('Location: checkout.php?error=invalid_transaction');
    exit;
}

// Check if payment method is Razorpay (optional)
if ($payment_details['method_code'] != 'razorpay') {
    header('Location: checkout.php?error=invalid_payment_method');
    exit;
}

// Razorpay API keys (from your Razorpay dashboard)
$razorpay_key = 'rzp_test_J60bqBOi1z1aF5'; // Change to live key in production
$amount = $payment_details['amount'] * 100; // Convert to paise
$order_number = $payment_details['order_number'] ?? 'N/A';
$customer_name = $_SESSION['user_name'] ?? 'Customer';
$customer_email = $_SESSION['user_email'] ?? 'customer@example.com';
$customer_phone = $_SESSION['user_phone'] ?? '9999999999';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Razorpay Payment</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .loading {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="loading">
        <div class="spinner"></div>
        <p>Redirecting to payment gateway...</p>
    </div>

    <script>
        // Razorpay options
        var options = {
            "key": "<?php echo $razorpay_key; ?>",
            "amount": "<?php echo $amount; ?>",
            "currency": "INR",
            "name": "Your Store Name",
            "description": "Order #<?php echo $order_number; ?>",
            "image": "logo.png",
            "order_id": "",
            "handler": function (response) {
                // Payment successful - show loading
                document.querySelector('.loading p').textContent = 'Payment successful! Processing...';
                
                // Send to callback
                fetch('razorpay-callback.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        transaction_id: '<?php echo $transaction_id; ?>',
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_signature: response.razorpay_signature
                    })
                })
                .then(res => {
                    if (!res.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return res.json();
                })
                .then(data => {
                    if(data.success) {
                        window.location.href = 'payment-success.php?txn=<?php echo $transaction_id; ?>';
                    } else {
                        alert('Payment verification failed. Please contact support.');
                        window.location.href = 'checkout.php';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please contact support.');
                    window.location.href = 'checkout.php';
                });
            },
            "modal": {
                "ondismiss": function() {
                    if(confirm('Are you sure you want to cancel the payment?')) {
                        window.location.href = 'checkout.php';
                    }
                }
            },
            "prefill": {
                "name": "<?php echo $customer_name; ?>",
                "email": "<?php echo $customer_email; ?>",
                "contact": "<?php echo $customer_phone; ?>"
            },
            "theme": {
                "color": "#3b82f6"
            }
        };
        
        // Open Razorpay checkout
        var rzp = new Razorpay(options);
        
        // Handle payment failure
        rzp.on('payment.failed', function(response){
            console.log('Payment failed:', response.error);
            
            // Send failure to server
            fetch('razorpay-callback.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    transaction_id: '<?php echo $transaction_id; ?>',
                    error: response.error,
                    status: 'failed'
                })
            })
            .then(() => {
                alert('Payment failed: ' + response.error.description);
                window.location.href = 'checkout.php';
            });
        });
        
        // Open the razorpay checkout
        rzp.open();
    </script>
</body>
</html>