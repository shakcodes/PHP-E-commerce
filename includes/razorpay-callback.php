<?php
// razorpay-callback.php
require_once 'db.php';
require_once 'payment.php';

$payment = new PaymentGateway();
$data = json_decode(file_get_contents('php://input'), true);

$transaction_id = $data['transaction_id'];
$razorpay_payment_id = $data['razorpay_payment_id'];

// Verify signature (in production)
// $generated_signature = hash_hmac('sha256', $data['razorpay_order_id'] . '|' . $razorpay_payment_id, 'YOUR_SECRET');

// Update payment status
$payment->updatePaymentStatus(
    $transaction_id, 
    'success', 
    $razorpay_payment_id, 
    json_encode($data)
);

echo json_encode(['success' => true]);
?>