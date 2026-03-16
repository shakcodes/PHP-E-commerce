<?php
// payment.php
require_once 'db.php';

class PaymentGateway {
    private $conn;
    
    public function __construct() {
        $this->conn = connect_db();
    }
    
    /**
     * Get all active payment methods
     */
    public function getPaymentMethods() {
        $sql = "SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY display_order";
        $result = mysqli_query($this->conn, $sql);
        
        if (!$result) {
            error_log("Error getting payment methods: " . mysqli_error($this->conn));
            return [];
        }
        
        $methods = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $methods[] = $row;
        }
        return $methods;
    }
    
    /**
     * Create a new payment record
     */
    public function createPayment($order_id, $user_id, $payment_method_id, $amount) {
        // Generate unique transaction ID
        $transaction_id = 'TXN_' . time() . '_' . uniqid();
        
        $sql = "INSERT INTO payments (order_id, user_id, payment_method_id, transaction_id, amount, status) 
                VALUES (?, ?, ?, ?, ?, 'pending')";
        
        $stmt = mysqli_prepare($this->conn, $sql);
        
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($this->conn));
            return ['success' => false, 'message' => 'Database error'];
        }
        
        mysqli_stmt_bind_param($stmt, "iiisd", $order_id, $user_id, $payment_method_id, $transaction_id, $amount);
        
        if (mysqli_stmt_execute($stmt)) {
            $payment_id = mysqli_insert_id($this->conn);
            
            // Update order with payment_id
            $update_sql = "UPDATE orders SET payment_id = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($this->conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "ii", $payment_id, $order_id);
            mysqli_stmt_execute($update_stmt);
            
            mysqli_stmt_close($stmt);
            mysqli_stmt_close($update_stmt);
            
            return [
                'success' => true, 
                'payment_id' => $payment_id, 
                'transaction_id' => $transaction_id
            ];
        }
        
        $error = mysqli_error($this->conn);
        mysqli_stmt_close($stmt);
        error_log("Execute failed: " . $error);
        
        return ['success' => false, 'message' => 'Failed to create payment: ' . $error];
    }
    
    /**
     * Update payment status
     */
    public function updatePaymentStatus($transaction_id, $status, $gateway_transaction_id = null, $payment_data = null) {
        $sql = "UPDATE payments SET status = ?, gateway_transaction_id = ?, payment_data = ? 
                WHERE transaction_id = ?";
        $stmt = mysqli_prepare($this->conn, $sql);
        
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($this->conn));
            return false;
        }
        
        mysqli_stmt_bind_param($stmt, "ssss", $status, $gateway_transaction_id, $payment_data, $transaction_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Get order_id to update order payment_status
            $order_sql = "SELECT order_id FROM payments WHERE transaction_id = ?";
            $order_stmt = mysqli_prepare($this->conn, $order_sql);
            mysqli_stmt_bind_param($order_stmt, "s", $transaction_id);
            mysqli_stmt_execute($order_stmt);
            $order_result = mysqli_stmt_get_result($order_stmt);
            $order_row = mysqli_fetch_assoc($order_result);
            
            if ($order_row) {
                $order_status = ($status == 'success') ? 'paid' : 
                                (($status == 'failed') ? 'failed' : 'pending');
                
                $update_order = "UPDATE orders SET payment_status = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($this->conn, $update_order);
                mysqli_stmt_bind_param($update_stmt, "si", $order_status, $order_row['order_id']);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);
            }
            
            mysqli_stmt_close($order_stmt);
            mysqli_stmt_close($stmt);
            return true;
        }
        
        $error = mysqli_error($this->conn);
        mysqli_stmt_close($stmt);
        error_log("Execute failed: " . $error);
        return false;
    }
    
    /**
     * Get payment by transaction ID
     */
    public function getPayment($transaction_id) {
        $sql = "SELECT p.*, pm.method_name, pm.method_code, o.order_number, o.total_amount 
                FROM payments p
                LEFT JOIN payment_methods pm ON p.payment_method_id = pm.id
                LEFT JOIN orders o ON p.order_id = o.id
                WHERE p.transaction_id = ?";
        
        $stmt = mysqli_prepare($this->conn, $sql);
        
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($this->conn));
            return null;
        }
        
        mysqli_stmt_bind_param($stmt, "s", $transaction_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $payment = mysqli_fetch_assoc($result);
        
        mysqli_stmt_close($stmt);
        
        if (!$payment) {
            error_log("Payment not found for transaction_id: " . $transaction_id);
            return null;
        }
        
        return $payment;
    }
    
    /**
     * Get payment by order ID
     */
    public function getPaymentByOrderId($order_id) {
        $sql = "SELECT p.*, pm.method_name, pm.method_code 
                FROM payments p
                JOIN payment_methods pm ON p.payment_method_id = pm.id
                WHERE p.order_id = ?
                ORDER BY p.id DESC LIMIT 1";
        
        $stmt = mysqli_prepare($this->conn, $sql);
        
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($this->conn));
            return null;
        }
        
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $payment = mysqli_fetch_assoc($result);
        
        mysqli_stmt_close($stmt);
        return $payment;
    }
}
?>