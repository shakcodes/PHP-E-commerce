<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$conn = connect_db();

// Redirect if not logged in
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to checkout';
    header('Location: login.php?redirect=checkout.php');
    exit();
}

// Get cart items
$cart_items = getCartItems();
if(empty($cart_items)) {
    $_SESSION['error'] = 'Your cart is empty';
    header('Location: cart.php');
    exit();
}

// Get user details
$user_id = $_SESSION['user_id'];
$user = getCurrentUser();

// Get user addresses
$addresses = getUserAddresses($user_id);

// Calculate totals
$subtotal = getCartSubtotal();
$shipping = 50; // Default shipping
$tax_rate = 10;
$tax = ($subtotal * $tax_rate) / 100;

// Free shipping check
$free_shipping_threshold = 5000;
if($subtotal >= $free_shipping_threshold) {
    $shipping = 0;
}

$total = $subtotal + $shipping + $tax;

// Handle order submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    
    // Validate inputs
    $errors = [];
    
    $shipping_address_id = (int)$_POST['shipping_address'];
    $billing_address_id = (int)$_POST['billing_address'];
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $notes = mysqli_real_escape_string($conn, $_POST['order_notes']);
    
    if($shipping_address_id <= 0) {
        $errors[] = 'Please select shipping address';
    }
    
    if($billing_address_id <= 0) {
        $errors[] = 'Please select billing address';
    }
    
    if(empty($payment_method)) {
        $errors[] = 'Please select payment method';
    }
    
    // If no errors, create order
    if(empty($errors)) {
        
        // Begin transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Generate order number
            $order_number = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
            
            // Insert order
            $sql = "INSERT INTO orders (user_id, order_number, subtotal, shipping_amount, tax_amount, total_amount, 
                    payment_method, shipping_address_id, billing_address_id, notes, order_status, payment_status) 
                    VALUES ($user_id, '$order_number', $subtotal, $shipping, $tax, $total, 
                    '$payment_method', $shipping_address_id, $billing_address_id, '$notes', 'pending', 'pending')";
            
            if(!mysqli_query($conn, $sql)) {
                throw new Exception('Failed to create order');
            }
            
            $order_id = mysqli_insert_id($conn);
            
            // Insert order items
            foreach($cart_items as $item) {
                $product_id = $item['id'];
                $product_name = mysqli_real_escape_string($conn, $item['name']);
                $quantity = $item['cart_quantity'];
                $price = $item['price'];
                $total_price = $price * $quantity;
                
                $sql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price, total_amount) 
                        VALUES ($order_id, $product_id, '$product_name', $quantity, $price, $total_price)";
                
                if(!mysqli_query($conn, $sql)) {
                    throw new Exception('Failed to create order items');
                }
                
                // Update product stock
                $sql = "UPDATE products SET stock = stock - $quantity WHERE id = $product_id";
                mysqli_query($conn, $sql);
            }
            
            // Clear cart
            unset($_SESSION['cart']);
            
            // Commit transaction
            mysqli_commit($conn);
            
            // Set success message and redirect
            $_SESSION['success'] = 'Order placed successfully! Order Number: ' . $order_number;
            header('Location: order-confirmation.php?order_id=' . $order_id);
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = 'Order failed: ' . $e->getMessage();
        }
    }
}

// Get available payment methods
$payment_methods = [
    'cod' => 'Cash on Delivery',
    'card' => 'Credit/Debit Card',
    'upi' => 'UPI',
    'netbanking' => 'Net Banking',
    'paypal' => 'PayPal'
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .checkout-step {
            position: relative;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .step-number {
            position: absolute;
            top: -10px;
            left: 20px;
            background: #0d6efd;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .order-summary {
            position: sticky;
            top: 20px;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
        }
        .payment-method-card {
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 10px;
        }
        .payment-method-card:hover {
            border-color: #0d6efd;
            background: #f0f7ff;
        }
        .payment-method-card.selected {
            border-color: #0d6efd;
            background: #e7f1ff;
        }
        .payment-method-card input[type="radio"] {
            display: none;
        }
    </style>
</head>

<body>

    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        
        <!-- Page Header -->
        <div class="mb-4">
            <h1><i class="fas fa-credit-card me-2"></i>Checkout</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="cart.php">Cart</a></li>
                    <li class="breadcrumb-item active">Checkout</li>
                    <li class="breadcrumb-item">Payment</li>
                </ol>
            </nav>
        </div>

        <!-- Error Messages -->
        <?php if(!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Checkout Form -->
            <div class="col-lg-8">
                <form method="POST" action="" id="checkoutForm">
                    
                    <!-- Shipping Address -->
                    <div class="checkout-step">
                        <div class="step-number">1</div>
                        <h5 class="mb-4">Shipping Address</h5>
                        
                        <?php if(empty($addresses)): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                No addresses found. Please add an address.
                                <a href="user/add-address.php?redirect=checkout.php" class="btn btn-sm btn-primary ms-3">
                                    Add Address
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($addresses as $address): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card h-100 <?php echo $address['is_default'] ? 'border-primary' : ''; ?>">
                                            <div class="card-body">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="shipping_address" 
                                                           value="<?php echo $address['id']; ?>" 
                                                           id="shipping_<?php echo $address['id']; ?>"
                                                           <?php echo $address['is_default'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="shipping_<?php echo $address['id']; ?>">
                                                        <strong><?php echo htmlspecialchars($address['full_name']); ?></strong>
                                                        <?php if($address['is_default']): ?>
                                                            <span class="badge bg-primary ms-2">Default</span>
                                                        <?php endif; ?>
                                                    </label>
                                                </div>
                                                <p class="mb-1 mt-2">
                                                    <?php echo htmlspecialchars($address['address_line1']); ?><br>
                                                    <?php if($address['address_line2']): ?>
                                                        <?php echo htmlspecialchars($address['address_line2']); ?><br>
                                                    <?php endif; ?>
                                                    <?php echo htmlspecialchars($address['city']); ?>, 
                                                    <?php echo htmlspecialchars($address['state']); ?> - 
                                                    <?php echo htmlspecialchars($address['pincode']); ?><br>
                                                    Phone: <?php echo htmlspecialchars($address['phone']); ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <div class="col-12">
                                    <a href="user/add-address.php?redirect=checkout.php" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-plus me-1"></i>Add New Address
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Billing Address -->
                    <div class="checkout-step">
                        <div class="step-number">2</div>
                        <h5 class="mb-4">Billing Address</h5>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="sameAsShipping" checked>
                            <label class="form-check-label" for="sameAsShipping">
                                Same as shipping address
                            </label>
                        </div>
                        
                        <div id="billingAddressSection" style="display: none;">
                            <?php if(!empty($addresses)): ?>
                                <div class="row">
                                    <?php foreach($addresses as $address): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="card h-100">
                                                <div class="card-body">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="billing_address" 
                                                               value="<?php echo $address['id']; ?>" 
                                                               id="billing_<?php echo $address['id']; ?>">
                                                        <label class="form-check-label" for="billing_<?php echo $address['id']; ?>">
                                                            <strong><?php echo htmlspecialchars($address['full_name']); ?></strong>
                                                        </label>
                                                    </div>
                                                    <p class="mb-1 mt-2">
                                                        <?php echo htmlspecialchars($address['address_line1']); ?><br>
                                                        <?php if($address['address_line2']): ?>
                                                            <?php echo htmlspecialchars($address['address_line2']); ?><br>
                                                        <?php endif; ?>
                                                        <?php echo htmlspecialchars($address['city']); ?>, 
                                                        <?php echo htmlspecialchars($address['state']); ?> - 
                                                        <?php echo htmlspecialchars($address['pincode']); ?><br>
                                                        Phone: <?php echo htmlspecialchars($address['phone']); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="checkout-step">
                        <div class="step-number">3</div>
                        <h5 class="mb-4">Payment Method</h5>
                        
                        <div class="row">
                            <?php foreach($payment_methods as $value => $label): ?>
                                <div class="col-md-6">
                                    <label class="payment-method-card w-100" for="payment_<?php echo $value; ?>">
                                        <input type="radio" name="payment_method" value="<?php echo $value; ?>" 
                                               id="payment_<?php echo $value; ?>" required>
                                        <div class="d-flex align-items-center">
                                            <?php if($value == 'cod'): ?>
                                                <i class="fas fa-money-bill-wave fa-2x me-3 text-success"></i>
                                            <?php elseif($value == 'card'): ?>
                                                <i class="fas fa-credit-card fa-2x me-3 text-primary"></i>
                                            <?php elseif($value == 'upi'): ?>
                                                <i class="fas fa-mobile-alt fa-2x me-3 text-info"></i>
                                            <?php elseif($value == 'netbanking'): ?>
                                                <i class="fas fa-university fa-2x me-3 text-warning"></i>
                                            <?php elseif($value == 'paypal'): ?>
                                                <i class="fab fa-paypal fa-2x me-3 text-primary"></i>
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-0"><?php echo $label; ?></h6>
                                                <?php if($value == 'cod'): ?>
                                                    <small class="text-muted">Pay when you receive</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Credit Card Details (hidden by default) -->
                        <div id="cardDetails" style="display: none;" class="mt-4">
                            <h6 class="mb-3">Card Details</h6>
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Card Number</label>
                                    <input type="text" class="form-control" placeholder="1234 5678 9012 3456">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">CVV</label>
                                    <input type="text" class="form-control" placeholder="123">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Expiry Month</label>
                                    <select class="form-select">
                                        <option>01 - January</option>
                                        <option>02 - February</option>
                                        <option>03 - March</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Expiry Year</label>
                                    <select class="form-select">
                                        <option>2024</option>
                                        <option>2025</option>
                                        <option>2026</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- UPI Details (hidden by default) -->
                        <div id="upiDetails" style="display: none;" class="mt-4">
                            <h6 class="mb-3">UPI ID</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" placeholder="username@okhdfcbank">
                                </div>
                                <div class="col-md-6">
                                    <button class="btn btn-primary" type="button">Verify</button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Order Notes -->
                        <div class="mt-4">
                            <label class="form-label">Order Notes (Optional)</label>
                            <textarea class="form-control" name="order_notes" rows="2" 
                                      placeholder="Any special instructions for delivery?"></textarea>
                        </div>
                    </div>
                    
                    <!-- Place Order Button (Mobile) -->
                    <div class="d-lg-none mt-3">
                        <button type="submit" name="place_order" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-check-circle me-2"></i>Place Order
                        </button>
                    </div>
                    
                </form>
            </div>
            
            <!-- Order Summary Sidebar -->
            <div class="col-lg-4">
                <div class="order-summary">
                    <h5 class="mb-4">Order Summary</h5>
                    
                    <!-- Items List -->
                    <div class="mb-4">
                        <?php foreach($cart_items as $item): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <span class="fw-bold"><?php echo $item['name']; ?></span>
                                    <br>
                                    <small class="text-muted">Qty: <?php echo $item['cart_quantity']; ?></small>
                                </div>
                                <span><?php echo formatPrice($item['subtotal']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <hr>
                    
                    <!-- Price Breakdown -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span><?php echo formatPrice($subtotal); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Shipping</span>
                            <?php if($shipping == 0): ?>
                                <span class="text-success">Free</span>
                            <?php else: ?>
                                <span><?php echo formatPrice($shipping); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tax (<?php echo $tax_rate; ?>%)</span>
                            <span><?php echo formatPrice($tax); ?></span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- Total -->
                    <div class="d-flex justify-content-between mb-4">
                        <span class="h5">Total</span>
                        <span class="h5 text-primary"><?php echo formatPrice($total); ?></span>
                    </div>
                    
                    <!-- Place Order Button (Desktop) -->
                    <button type="submit" form="checkoutForm" name="place_order" class="btn btn-primary btn-lg w-100">
                        <i class="fas fa-check-circle me-2"></i>Place Order
                    </button>
                    
                    <!-- Back to Cart -->
                    <div class="text-center mt-3">
                        <a href="cart.php" class="text-muted">
                            <i class="fas fa-arrow-left me-1"></i>Back to Cart
                        </a>
                    </div>
                    
                    <!-- Trust Badges -->
                    <div class="text-center mt-4">
                        <img src="assets/images/trust-badges.png" alt="Secure Payment" class="img-fluid">
                        <p class="text-muted small mt-2">
                            <i class="fas fa-lock me-1"></i>
                            Your information is secure
                        </p>
                    </div>
                    
                </div>
            </div>
        </div>
        
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <script>
        // Same as shipping checkbox
        document.getElementById('sameAsShipping').addEventListener('change', function() {
            const billingSection = document.getElementById('billingAddressSection');
            billingSection.style.display = this.checked ? 'none' : 'block';
            
            // If same as shipping, copy shipping address to billing
            if(this.checked) {
                const selectedShipping = document.querySelector('input[name="shipping_address"]:checked');
                if(selectedShipping) {
                    const shippingValue = selectedShipping.value;
                    const billingRadios = document.querySelectorAll('input[name="billing_address"]');
                    billingRadios.forEach(radio => {
                        radio.checked = (radio.value === shippingValue);
                    });
                }
            }
        });
        
        // Payment method selection
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Update card styling
                document.querySelectorAll('.payment-method-card').forEach(card => {
                    card.classList.remove('selected');
                });
                this.closest('.payment-method-card').classList.add('selected');
                
                // Show/hide payment details
                document.getElementById('cardDetails').style.display = 'none';
                document.getElementById('upiDetails').style.display = 'none';
                
                if(this.value === 'card') {
                    document.getElementById('cardDetails').style.display = 'block';
                } else if(this.value === 'upi') {
                    document.getElementById('upiDetails').style.display = 'block';
                }
            });
        });
        
        // Select first payment method by default
        document.querySelector('input[name="payment_method"]').checked = true;
        document.querySelector('.payment-method-card').classList.add('selected');
        
        // Form validation
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const shippingSelected = document.querySelector('input[name="shipping_address"]:checked');
            if(!shippingSelected) {
                e.preventDefault();
                alert('Please select a shipping address');
                return;
            }
            
            const billingSelected = document.querySelector('input[name="billing_address"]:checked');
            const sameAsShipping = document.getElementById('sameAsShipping').checked;
            
            if(!sameAsShipping && !billingSelected) {
                e.preventDefault();
                alert('Please select a billing address');
                return;
            }
            
            const paymentSelected = document.querySelector('input[name="payment_method"]:checked');
            if(!paymentSelected) {
                e.preventDefault();
                alert('Please select a payment method');
                return;
            }
            
            return confirm('Place your order now?');
        });
    </script>
    
</body>
</html>