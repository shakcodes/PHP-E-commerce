<?php
// ajax/add-to-cart.php
// session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$conn = connect_db();

// Check if product_id is provided
if(!isset($_POST['product_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Product ID is required'
    ]);
    exit();
}

$product_id = (int)$_POST['product_id'];
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

// Validate quantity
if($quantity < 1) {
    $quantity = 1;
}

// Check if product exists and has stock
$sql = "SELECT * FROM products WHERE id = $product_id";
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) == 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Product not found'
    ]);
    exit();
}

$product = mysqli_fetch_assoc($result);

// Check stock
if($product['stock'] < $quantity) {
    echo json_encode([
        'success' => false,
        'message' => 'Only ' . $product['stock'] . ' items available in stock'
    ]);
    exit();
}

// Initialize cart if not exists
if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart
if(isset($_SESSION['cart'][$product_id])) {
    $_SESSION['cart'][$product_id] += $quantity;
} else {
    $_SESSION['cart'][$product_id] = $quantity;
}

// Calculate total cart count
$cart_count = array_sum($_SESSION['cart']);

// Return success response
echo json_encode([
    'success' => true,
    'message' => 'Product added to cart successfully',
    'cart_count' => $cart_count,
    'cart' => $_SESSION['cart']
]);
exit();
?>