<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <style>
        .cart-item {
            transition: all 0.3s ease;
        }
        .cart-item:hover {
            background-color: #f8f9fa;
        }
        .quantity-input {
            width: 80px;
            text-align: center;
        }
        .cart-summary {
            position: sticky;
            top: 20px;
        }
        .empty-cart {
            padding: 80px 0;
            text-align: center;
        }
        .empty-cart i {
            font-size: 80px;
            color: #dee2e6;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

    <?php 
    require_once 'includes/config.php';
    require_once 'includes/db.php';
    require_once 'includes/functions.php';
    
    $conn = connect_db();
    
    // Handle cart actions
    if($_SERVER['REQUEST_METHOD'] == 'POST') {
        
        // Update quantity
        if(isset($_POST['update_cart'])) {
            $product_id = $_POST['product_id'];
            $quantity = $_POST['quantity'];
            
            if($quantity > 0) {
                updateCartItem($product_id, $quantity);
                $_SESSION['success'] = 'Cart updated successfully';
            } else {
                removeFromCart($product_id);
                $_SESSION['success'] = 'Item removed from cart';
            }
            header('Location: cart.php');
            exit();
        }
        
        // Remove item
        if(isset($_POST['remove_item'])) {
            $product_id = $_POST['product_id'];
            removeFromCart($product_id);
            $_SESSION['success'] = 'Item removed from cart';
            header('Location: cart.php');
            exit();
        }
        
        // Clear cart
        if(isset($_POST['clear_cart'])) {
            clearCart();
            $_SESSION['success'] = 'Cart cleared successfully';
            header('Location: cart.php');
            exit();
        }
        
        // Apply coupon
        if(isset($_POST['apply_coupon'])) {
            $coupon_code = $_POST['coupon_code'];
            // Add coupon logic here
            $_SESSION['info'] = 'Coupon feature coming soon!';
            header('Location: cart.php');
            exit();
        }
    }
    
    // Get cart items
    $cart_items = getCartItems();
    $subtotal = getCartSubtotal();
    
    // Calculate totals
    $shipping = 50; // Flat shipping rate
    $tax_rate = 10; // 10% tax
    $tax = ($subtotal * $tax_rate) / 100;
    $total = $subtotal + $shipping + $tax;
    
    // Free shipping threshold
    $free_shipping_threshold = 5000;
    if($subtotal >= $free_shipping_threshold) {
        $shipping = 0;
        $total = $subtotal + $tax;
    }
    ?>

    <?php include 'includes/header.php'; ?>

    <!-- Cart Section -->
    <div class="container py-5">
        
        <!-- Page Title -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-shopping-cart me-2"></i>Shopping Cart</h1>
            <?php if(!empty($cart_items)): ?>
                <form method="POST" onsubmit="return confirm('Clear all items from cart?')">
                    <button type="submit" name="clear_cart" class="btn btn-outline-danger">
                        <i class="fas fa-trash me-2"></i>Clear Cart
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if(empty($cart_items)): ?>
            <!-- Empty Cart -->
            <div class="empty-cart bg-light rounded">
                <i class="fas fa-shopping-cart"></i>
                <h3 class="mb-3">Your cart is empty</h3>
                <p class="text-muted mb-4">Looks like you haven't added anything to your cart yet.</p>
                <a href="products.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                </a>
            </div>

        <?php else: ?>
            
            <div class="row">
                <!-- Cart Items -->
                <div class="col-lg-8">
                    <div class="card shadow-sm mb-4">
                        <div class="card-body p-4">
                            
                            <?php foreach($cart_items as $item): ?>
                                <div class="cart-item row align-items-center py-3 border-bottom">
                                    
                                    <!-- Product Image -->
                                    <div class="col-md-2 col-4">
                                        <img src="assets/images/products/<?php echo $item['image'] ?? 'default-product.jpg'; ?>" 
                                             alt="<?php echo $item['name']; ?>"
                                             class="img-fluid rounded"
                                             onerror="this.src='assets/images/no-image.jpg'">
                                    </div>
                                    
                                    <!-- Product Details -->
                                    <div class="col-md-4 col-8">
                                        <h6 class="mb-1">
                                            <a href="product.php?id=<?php echo $item['id']; ?>" class="text-dark text-decoration-none">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                        </h6>
                                        <p class="text-muted small mb-1">SKU: <?php echo $item['sku'] ?? 'N/A'; ?></p>
                                        <?php if($item['stock'] < 5): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-exclamation-circle me-1"></i>Only <?php echo $item['stock']; ?> left
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Price -->
                                    <div class="col-md-2 col-4 text-center mt-3 mt-md-0">
                                        <span class="fw-bold"><?php echo formatPrice($item['price']); ?></span>
                                    </div>
                                    
                                    <!-- Quantity -->
                                    <div class="col-md-2 col-4 text-center mt-3 mt-md-0">
                                        <form method="POST" class="d-flex align-items-center justify-content-center">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <div class="input-group input-group-sm" style="width: 120px;">
                                                <button type="button" class="btn btn-outline-secondary" onclick="decrementQuantity(this)">-</button>
                                                <input type="number" name="quantity" class="form-control text-center quantity-input" 
                                                       value="<?php echo $item['cart_quantity']; ?>" 
                                                       min="1" max="<?php echo $item['stock']; ?>"
                                                       onchange="this.form.submit()">
                                                <button type="button" class="btn btn-outline-secondary" onclick="incrementQuantity(this)">+</button>
                                            </div>
                                            <input type="hidden" name="update_cart" value="1">
                                        </form>
                                    </div>
                                    
                                    <!-- Subtotal & Remove -->
                                    <div class="col-md-2 col-4 text-end mt-3 mt-md-0">
                                        <div class="fw-bold text-primary mb-2">
                                            <?php echo formatPrice($item['subtotal']); ?>
                                        </div>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" name="remove_item" class="btn btn-sm btn-outline-danger" 
                                                    onclick="return confirm('Remove this item from cart?')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    </div>
                                    
                                </div>
                            <?php endforeach; ?>
                            
                        </div>
                    </div>
                    
                    <!-- Continue Shopping -->
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="products.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                        </a>
                        
                        <?php if(isLoggedIn()): ?>
                            <a href="wishlist.php" class="btn btn-outline-danger">
                                <i class="fas fa-heart me-2"></i>Save to Wishlist
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Cart Summary -->
                <div class="col-lg-4 mt-4 mt-lg-0">
                    <div class="card shadow-sm cart-summary">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Order Summary</h5>
                        </div>
                        
                        <div class="card-body">
                            
                            <!-- Subtotal -->
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Subtotal</span>
                                <span class="fw-bold"><?php echo formatPrice($subtotal); ?></span>
                            </div>
                            
                            <!-- Shipping -->
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Shipping</span>
                                <span class="fw-bold">
                                    <?php if($shipping == 0): ?>
                                        <span class="text-success">Free</span>
                                    <?php else: ?>
                                        <?php echo formatPrice($shipping); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <!-- Tax -->
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Tax (<?php echo $tax_rate; ?>%)</span>
                                <span class="fw-bold"><?php echo formatPrice($tax); ?></span>
                            </div>
                            
                            <!-- Free Shipping Progress -->
                            <?php if($subtotal < $free_shipping_threshold): ?>
                                <div class="alert alert-info py-2 small">
                                    <i class="fas fa-truck me-2"></i>
                                    Add <?php echo formatPrice($free_shipping_threshold - $subtotal); ?> more for FREE shipping!
                                </div>
                                <div class="progress mb-3" style="height: 5px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo ($subtotal / $free_shipping_threshold) * 100; ?>%"></div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-success py-2 small">
                                    <i class="fas fa-check-circle me-2"></i>
                                    You have qualified for FREE shipping!
                                </div>
                            <?php endif; ?>
                            
                            <hr>
                            
                            <!-- Total -->
                            <div class="d-flex justify-content-between mb-4">
                                <span class="h5">Total</span>
                                <span class="h5 text-primary"><?php echo formatPrice($total); ?></span>
                            </div>
                            
                            <!-- Coupon Code -->
                            <form method="POST" class="mb-4">
                                <div class="input-group">
                                    <input type="text" name="coupon_code" class="form-control" placeholder="Coupon code">
                                    <button class="btn btn-outline-primary" type="submit" name="apply_coupon">
                                        Apply
                                    </button>
                                </div>
                            </form>
                            
                            <!-- Checkout Button -->
                            <?php if(isLoggedIn()): ?>
                                <a href="/ecommerce/includes/checkout.php" class="btn btn-primary w-100 py-3 mb-2">
                                    <i class="fas fa-lock me-2"></i>Proceed to Checkout
                                </a>
                            <?php else: ?>
                                <div class="alert alert-warning mb-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    Please <a href="login.php?redirect=cart.php" class="alert-link">login</a> to checkout
                                </div>
                                <a href="login.php?redirect=cart.php" class="btn btn-primary w-100 py-3">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login to Checkout
                                </a>
                            <?php endif; ?>
                            
                            <!-- Payment Methods -->
                            <div class="text-center mt-4">
                                <p class="text-muted small mb-2">We Accept</p>
                                <div>
                                    <i class="fab fa-cc-visa fa-2x me-1 text-secondary"></i>
                                    <i class="fab fa-cc-mastercard fa-2x me-1 text-secondary"></i>
                                    <i class="fab fa-cc-amex fa-2x me-1 text-secondary"></i>
                                    <i class="fab fa-cc-paypal fa-2x text-secondary"></i>
                                </div>
                            </div>
                            
                            <!-- Secure Checkout -->
                            <div class="text-center mt-3">
                                <small class="text-muted">
                                    <i class="fas fa-shield-alt me-1"></i>
                                    Secure Checkout
                                </small>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Recommended Products -->
                    <div class="card shadow-sm mt-4">
                        <div class="card-header bg-white">
                            <h6 class="mb-0">You May Also Like</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            $recommended = getFeaturedProducts(3);
                            foreach($recommended as $product):
                            ?>
                            <div class="d-flex align-items-center mb-3">
                                <img src="assets/images/products/<?php echo $product['image'] ?? 'default-product.jpg'; ?>" 
                                     alt="" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                <div class="ms-3 flex-grow-1">
                                    <h6 class="mb-0 small"><?php echo $product['name']; ?></h6>
                                    <small class="text-primary fw-bold"><?php echo formatPrice($product['price']); ?></small>
                                </div>
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                </div>
            </div>
            
        <?php endif; ?>
        
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <script>
        // Quantity increment/decrement functions
        function incrementQuantity(btn) {
            let input = btn.parentElement.querySelector('input[type="number"]');
            let max = parseInt(input.getAttribute('max'));
            let current = parseInt(input.value);
            if(current < max) {
                input.value = current + 1;
                input.form.submit();
            }
        }
        
        function decrementQuantity(btn) {
            let input = btn.parentElement.querySelector('input[type="number"]');
            let current = parseInt(input.value);
            if(current > 1) {
                input.value = current - 1;
                input.form.submit();
            }
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            let alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });
        }, 5000);
    </script>
    
</body>
</html>