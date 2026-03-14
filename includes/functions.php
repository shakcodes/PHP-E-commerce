<?php
// Start session if not already started

use LDAP\Result;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
require_once 'db.php';

/* ========================================
   CART MANAGEMENT FUNCTIONS
   ======================================== */

/**
 * Add item to cart
 * @param int $product_id
 * @param int $quantity
 * @return bool
 */
function addToCart($product_id, $quantity = 1)
{
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $product_id = (int)$product_id;
    $quantity = (int)$quantity;

    // Check if product exists and has enough stock
    $product = getProductById($product_id);
    if (!$product || $product['stock'] < $quantity) {
        return false;
    }

    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }

    return true;
}

/**
 * Update cart item quantity
 * @param int $product_id
 * @param int $quantity
 * @return bool
 */
function updateCartItem($product_id, $quantity)
{
    if (!isset($_SESSION['cart'])) {
        return false;
    }

    $product_id = (int)$product_id;
    $quantity = (int)$quantity;

    // Check product stock
    $product = getProductById($product_id);
    if (!$product || $product['stock'] < $quantity) {
        return false;
    }

    if ($quantity <= 0) {
        removeFromCart($product_id);
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }

    return true;
}

/**
 * Remove item from cart
 * @param int $product_id
 */
function removeFromCart($product_id)
{
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
}

/**
 * Get cart items with product details
 * @return array
 */
function getCartItems()
{
    $items = [];

    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return $items;
    }

    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product = getProductById($product_id);
        if ($product) {
            $product['cart_quantity'] = $quantity;
            $product['subtotal'] = $product['price'] * $quantity;
            $items[] = $product;
        }
    }

    return $items;
}

/**
 * Get cart total count (number of items)
 * @return int
 */
function getCartCount()
{
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    return array_sum($_SESSION['cart']);
}

/**
 * Get cart subtotal
 * @return float
 */
function getCartSubtotal()
{
    $total = 0;
    $items = getCartItems();

    foreach ($items as $item) {
        $total += $item['subtotal'];
    }

    return $total;
}

/**
 * Clear entire cart
 */
function clearCart()
{
    unset($_SESSION['cart']);
}

/**
 * Save cart to database for logged-in user
 * @param int $user_id
 */
function saveCartToDatabase($user_id)
{
    global $conn;

    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return;
    }

    // Clear existing cart items for user
    mysqli_query($conn, "DELETE FROM cart WHERE user_id = $user_id");

    // Insert new cart items
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product_id = (int)$product_id;
        $quantity = (int)$quantity;

        $sql = "INSERT INTO cart (user_id, product_id, quantity) 
                VALUES ($user_id, $product_id, $quantity)";
        mysqli_query($conn, $sql);
    }
}

/**
 * Load cart from database for logged-in user
 * @param int $user_id
 */
function loadCartFromDatabase($user_id)
{
    global $conn;

    $sql = "SELECT product_id, quantity FROM cart WHERE user_id = $user_id";
    $result = mysqli_query($conn, $sql);

    $_SESSION['cart'] = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $_SESSION['cart'][$row['product_id']] = $row['quantity'];
    }
}

/* ========================================
   USER AUTHENTICATION FUNCTIONS
   ======================================== */

/**
 * Register new user
 * @param string $name
 * @param string $email
 * @param string $password
 * @param string $phone
 * @return array ['success' => bool, 'message' => string]
 */
function registerUser($name, $email, $password, $phone = '')
{
    global $conn;

    // Validate inputs
    $validation = validateUserInput($name, $email, $password, $phone);
    if (!$validation['valid']) {
        return ['success' => false, 'message' => $validation['message']];
    }

    // Check if email already exists
    $email = mysqli_real_escape_string($conn, $email);
    $check_sql = "SELECT id FROM users WHERE email = '$email'";
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) > 0) {
        return ['success' => false, 'message' => 'Email already registered'];
    }

    // Hash password and insert user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $name = mysqli_real_escape_string($conn, $name);
    $phone = mysqli_real_escape_string($conn, $phone);

    $sql = "INSERT INTO users (name, email, password, phone) 
            VALUES ('$name', '$email', '$hashed_password', '$phone')";

    if (mysqli_query($conn, $sql)) {
        return ['success' => true, 'message' => 'Registration successful', 'user_id' => mysqli_insert_id($conn)];
    } else {
        return ['success' => false, 'message' => 'Registration failed: ' . mysqli_error($conn)];
    }
}

/**
 * Login user
 * @param string $email
 * @param string $password
 * @return array ['success' => bool, 'message' => string, 'user' => array]
 */
function loginUser($email, $password)
{
    global $conn;

    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Email and password are required'];
    }

    $email = mysqli_real_escape_string($conn, $email);
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 0) {
        return ['success' => false, 'message' => 'Invalid email or password'];
    }

    $user = mysqli_fetch_assoc($result);

    if (password_verify($password, $user['password'])) {
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        // Load cart from database if exists
        loadCartFromDatabase($user['id']);

        return ['success' => true, 'message' => 'Login successful', 'user' => $user];
    } else {
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin()
{
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
}

/**
 * Get current user data
 * @return array|null
 */
function getCurrentUser()
{
    global $conn;

    if (!isLoggedIn()) {
        return null;
    }

    $user_id = (int)$_SESSION['user_id'];
    $sql = "SELECT id, name, email, phone, address, role, created_at 
            FROM users WHERE id = $user_id";
    $result = mysqli_query($conn, $sql);

    return mysqli_fetch_assoc($result);
}

/**
 * Logout user
 */
function logoutUser()
{
    // Save cart to database before logout
    if (isLoggedIn()) {
        saveCartToDatabase($_SESSION['user_id']);
    }

    // Unset all session variables
    $_SESSION = [];

    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Destroy session
    session_destroy();
}

/**
 * Check if user is logged in, redirect if not
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect('login.php');
    }
}

/**
 * Check if user is admin, redirect if not
 */
function requireAdmin()
{
    requireLogin();
    if (!isAdmin()) {
        redirect('index.php');
    }
}

/* ========================================
   PRODUCT UTILITY FUNCTIONS
   ======================================== */

/**
 * Get product by ID
 * @param int $product_id
 * @return array|null
 */
function getProductById($product_id)
{
    global $conn;

    $product_id = (int)$product_id;
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = $product_id AND p.status = 'active'";

    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }

    return null;
}

/**
 * Get all active products
 * @param int $limit
 * @param int $offset
 * @param int $category_id
 * @return array
 */
function getProducts($limit = null, $offset = 0, $category_id = null)
{
    global $conn;

    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.status = 'active'";

    if ($category_id) {
        $category_id = (int)$category_id;
        $sql .= " AND p.category_id = $category_id";
    }

    $sql .= " ORDER BY p.created_at DESC";

    if ($limit) {
        $limit = (int)$limit;
        $offset = (int)$offset;
        $sql .= " LIMIT $offset, $limit";
    }

    $result = mysqli_query($conn, $sql);
    $products = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }

    return $products;
}

/**
 * Search products
 * @param string $keyword
 * @return array
 */
function searchProducts($keyword)
{
    global $conn;

    $keyword = mysqli_real_escape_string($conn, $keyword);

    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.status = 'active' 
            AND (p.name LIKE '%$keyword%' 
            OR p.description LIKE '%$keyword%') 
            ORDER BY p.name";

    $result = mysqli_query($conn, $sql);
    $products = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }

    return $products;
}

/**
 * Get products by category
 * @param int $category_id
 * @return array
 */
function getProductsByCategory($category_id)
{
    return getProducts(null, 0, $category_id);
}

/**
 * Get featured products
 * @param int $limit
 * @return array
 */
function getFeaturedProducts($limit = 8)
{
    global $conn;

    $limit = (int)$limit;
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.status = 'active' 
            ORDER BY RAND() 
            LIMIT $limit";

    $result = mysqli_query($conn, $sql);
    $products = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }

    return $products;
}

/**
 * Update product stock after order
 * @param int $product_id
 * @param int $quantity
 * @return bool
 */
function updateProductStock($product_id, $quantity)
{
    global $conn;

    $product_id = (int)$product_id;
    $quantity = (int)$quantity;

    $sql = "UPDATE products SET stock = stock - $quantity 
            WHERE id = $product_id AND stock >= $quantity";

    return mysqli_query($conn, $sql);
}

/**
 * Check product availability
 * @param int $product_id
 * @param int $quantity
 * @return bool
 */
function isProductAvailable($product_id, $quantity = 1)
{
    $product = getProductById($product_id);
    return ($product && $product['stock'] >= $quantity);
}

/* ========================================
   PRICE FORMATTING FUNCTIONS
   ======================================== */

/**
 * Format price with currency symbol
 * @param float $price
 * @param string $currency
 * @return string
 */
function formatPrice($price, $currency = '$')
{
    return $currency . number_format((float)$price, 2);
}

/**
 * Format price with Indian Rupee symbol
 * @param float $price
 * @return string
 */
function formatPriceINR($price)
{
    $price = (float)$price;
    $decimal = (string)($price - floor($price));
    $decimal = substr($decimal, 1, 3); // Get first 2 decimals

    $price = floor($price);
    $lastThree = substr($price, -3);
    $otherNumbers = substr($price, 0, -3);
    if ($otherNumbers != '') {
        $lastThree = ',' . $lastThree;
    }
    $result = $otherNumbers . $lastThree . $decimal;

    return '₹' . $result;
}

/**
 * Calculate discount percentage
 * @param float $original_price
 * @param float $sale_price
 * @return int
 */
function getDiscountPercentage($original_price, $sale_price)
{
    if ($original_price <= 0 || $sale_price <= 0 || $sale_price >= $original_price) {
        return 0;
    }

    $discount = (($original_price - $sale_price) / $original_price) * 100;
    return round($discount);
}

/**
 * Calculate tax amount
 * @param float $price
 * @param float $tax_rate
 * @return float
 */
function calculateTax($price, $tax_rate = 10)
{
    return ($price * $tax_rate) / 100;
}

/**
 * Calculate shipping cost
 * @param float $subtotal
 * @param float $free_shipping_threshold
 * @param float $shipping_rate
 * @return float
 */
function calculateShipping($subtotal, $free_shipping_threshold = 5000, $shipping_rate = 50)
{
    if ($subtotal >= $free_shipping_threshold) {
        return 0;
    }
    return $shipping_rate;
}

/* ========================================
   DATA VALIDATION FUNCTIONS
   ======================================== */

/**
 * Validate email
 * @param string $email
 * @return bool
 */
function validateEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (10 digits)
 * @param string $phone
 * @return bool
 */
function validatePhone($phone)
{
    return preg_match('/^[0-9]{10}$/', $phone);
}

/**
 * Validate password strength
 * @param string $password
 * @return array ['valid' => bool, 'message' => string]
 */
function validatePassword($password)
{
    if (strlen($password) < 6) {
        return ['valid' => false, 'message' => 'Password must be at least 6 characters'];
    }

    if (!preg_match('/[A-Z]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one uppercase letter'];
    }

    if (!preg_match('/[a-z]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one lowercase letter'];
    }

    if (!preg_match('/[0-9]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one number'];
    }

    return ['valid' => true, 'message' => 'Password is strong'];
}

/**
 * Validate user input
 * @param string $name
 * @param string $email
 * @param string $password
 * @param string $phone
 * @return array ['valid' => bool, 'message' => string]
 */
function validateUserInput($name, $email, $password, $phone = '')
{
    if (empty($name) || empty($email) || empty($password)) {
        return ['valid' => false, 'message' => 'All fields are required'];
    }

    if (strlen($name) < 2) {
        return ['valid' => false, 'message' => 'Name must be at least 2 characters'];
    }

    if (!validateEmail($email)) {
        return ['valid' => false, 'message' => 'Invalid email format'];
    }

    $password_validation = validatePassword($password);
    if (!$password_validation['valid']) {
        return $password_validation;
    }

    if (!empty($phone) && !validatePhone($phone)) {
        return ['valid' => false, 'message' => 'Invalid phone number (must be 10 digits)'];
    }

    return ['valid' => true, 'message' => 'Validation passed'];
}

/**
 * Sanitize input string
 * @param string $data
 * @return string
 */
function sanitize($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Validate integer
 * @param mixed $value
 * @return bool
 */
function validateInteger($value)
{
    return filter_var($value, FILTER_VALIDATE_INT) !== false;
}

/**
 * Validate positive number
 * @param mixed $value
 * @return bool
 */
function validatePositiveNumber($value)
{
    return is_numeric($value) && $value > 0;
}

/**
 * Validate date
 * @param string $date
 * @param string $format
 * @return bool
 */
function validateDate($date, $format = 'Y-m-d')
{
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/* ========================================
   ORDER FUNCTIONS
   ======================================== */

/**
 * Create new order
 * @param int $user_id
 * @param array $order_data
 * @return array ['success' => bool, 'order_id' => int, 'message' => string]
 */
function createOrder($user_id, $order_data)
{
    global $conn;

    $cart_items = getCartItems();
    if (empty($cart_items)) {
        return ['success' => false, 'message' => 'Cart is empty'];
    }

    // Begin transaction
    mysqli_begin_transaction($conn);

    try {
        // Generate order number
        $order_number = 'ORD' . time() . rand(100, 999);

        // Calculate totals
        $subtotal = getCartSubtotal();
        $tax = calculateTax($subtotal);
        $shipping = calculateShipping($subtotal);
        $total = $subtotal + $tax + $shipping;

        // Insert order
        $user_id = (int)$user_id;
        $payment_method = mysqli_real_escape_string($conn, $order_data['payment_method']);
        $shipping_address = mysqli_real_escape_string($conn, $order_data['shipping_address']);
        $phone = mysqli_real_escape_string($conn, $order_data['phone']);
        $notes = mysqli_real_escape_string($conn, $order_data['notes'] ?? '');

        $sql = "INSERT INTO orders (user_id, order_number, total_amount, payment_method, 
                shipping_address, phone, notes, order_status, payment_status) 
                VALUES ($user_id, '$order_number', $total, '$payment_method', 
                '$shipping_address', '$phone', '$notes', 'pending', 'pending')";

        if (!mysqli_query($conn, $sql)) {
            throw new Exception('Failed to create order');
        }

        $order_id = mysqli_insert_id($conn);

        // Insert order items
        foreach ($cart_items as $item) {
            $product_id = $item['id'];
            $product_name = mysqli_real_escape_string($conn, $item['name']);
            $quantity = $item['cart_quantity'];
            $price = $item['price'];

            $sql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price) 
                    VALUES ($order_id, $product_id, '$product_name', $quantity, $price)";

            if (!mysqli_query($conn, $sql)) {
                throw new Exception('Failed to create order items');
            }

            // Update product stock
            updateProductStock($product_id, $quantity);
        }

        // Commit transaction
        mysqli_commit($conn);

        // Clear cart
        clearCart();

        return ['success' => true, 'order_id' => $order_id, 'order_number' => $order_number, 'message' => 'Order created successfully'];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return ['success' => false, 'message' => 'Order failed: ' . $e->getMessage()];
    }
}

/**
 * Get user orders
 * @param int $user_id
 * @return array
 */
function getUserOrders($user_id)
{
    global $conn;

    $user_id = (int)$user_id;
    $sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC";
    $result = mysqli_query($conn, $sql);

    $orders = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
    }

    return $orders;
}

/**
 * Get order details
 * @param int $order_id
 * @return array|null
 */
function getOrderDetails($order_id)
{
    global $conn;

    $order_id = (int)$order_id;

    // Get order
    $sql = "SELECT o.*, u.name as user_name, u.email 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            WHERE o.id = $order_id";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 0) {
        return null;
    }

    $order = mysqli_fetch_assoc($result);

    // Get order items
    $sql = "SELECT * FROM order_items WHERE order_id = $order_id";
    $result = mysqli_query($conn, $sql);

    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
    }

    $order['items'] = $items;

    return $order;
}

/* ========================================
   HELPER FUNCTIONS
   ======================================== */

/**
 * Redirect to URL
 * @param string $url
 */
function redirect($url)
{
    header("Location: " . $url);
    exit();
}

/**
 * Display flash message
 * @param string $message
 * @param string $type (success, error, warning, info)
 */
function setFlashMessage($message, $type = 'info')
{
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Display flash message in HTML
 */
function displayFlashMessage()
{
    $flash = getFlashMessage();
    if ($flash) {
        $type = $flash['type'];
        $message = htmlspecialchars($flash['message']);
        echo "<div class='alert alert-$type'>$message</div>";
    }
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get page title
 * @param string $page
 * @return string
 */
function getPageTitle($page = '')
{
    $site_name = SITE_NAME ?? 'My eCommerce Store';

    if (empty($page)) {
        return $site_name;
    }

    return $page . ' | ' . $site_name;
}

/**
 * Truncate text
 * @param string $text
 * @param int $length
 * @param string $suffix
 * @return string
 */
function truncateText($text, $length = 100, $suffix = '...')
{
    if (strlen($text) <= $length) {
        return $text;
    }

    return substr($text, 0, $length) . $suffix;
}

/**
 * Get all categories
 * @return array
 */
function getCategories() {
    $conn= connect_db();
    
    $sql = "SELECT c.*, 
            (SELECT COUNT(*) FROM products WHERE category_id = c.id AND status = 'active') as product_count 
            FROM categories c 
            ORDER BY c.name";
    
    $result = mysqli_query($conn, $sql);
    
    if(!$result) {
        return [];
    }
    
    $categories = [];
    while($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }
    
    return $categories;
}

/**
 * Get latest products
 * @param int $limit
 * @return array
 */
function getLatestProducts($limit = 4) {
    global $conn;
    
    $limit = (int)$limit;
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.status = 'active' 
            ORDER BY p.created_at DESC 
            LIMIT $limit";
    
    $result = mysqli_query($conn, $sql);
    
    if(!$result) {
        return [];
    }
    
    $products = [];
    while($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    
    return $products;
}

/**
 * Display star ratings
 * @param float $rating
 * @return string
 */
function displayStars($rating) {
    $rating = round($rating * 2) / 2; // Round to nearest 0.5
    $stars = '';
    
    for($i = 1; $i <= 5; $i++) {
        if($i <= $rating) {
            $stars .= '<i class="fas fa-star text-warning"></i>';
        } elseif($i - 0.5 == $rating) {
            $stars .= '<i class="fas fa-star-half-alt text-warning"></i>';
        } else {
            $stars .= '<i class="far fa-star text-warning"></i>';
        }
    }
    
    return $stars;
}

/**
 * Get user addresses
 * @param int $user_id
 * @return array
 */
function getUserAddresses($user_id) {
    global $conn;
    
    $user_id = (int)$user_id;
    $sql = "SELECT * FROM addresses WHERE user_id = $user_id ORDER BY is_default DESC, id DESC";
    $result = mysqli_query($conn, $sql);
    
    $addresses = [];
    while($row = mysqli_fetch_assoc($result)) {
        $addresses[] = $row;
    }
    
    return $addresses;
}

// includes/db.php

/**
 * Upload image to the correct directory based on your folder structure
 * @param array $file The $_FILES['image'] array
 * @param string $type The type of upload (product, category, user, etc.)
 * @return array Result with success status and message/filename
 */
function uploadImage($file, $type = 'product') {
    // Define base paths
    $base_path = dirname(__DIR__); // Go up one level from includes/ to root
    $upload_dir = $base_path . '/assets/images/';
    
    // Create type-specific subdirectory
    switch($type) {
        case 'product':
            $target_dir = $upload_dir . 'products/';
            break;
        case 'category':
            $target_dir = $upload_dir . 'categories/';
            break;
        case 'user':
            $target_dir = $upload_dir . 'users/';
            break;
        case 'banner':
            $target_dir = $upload_dir . 'banners/';
            break;
        default:
            $target_dir = $upload_dir . 'misc/';
    }
    
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        if (!mkdir($target_dir, 0777, true)) {
            error_log("Failed to create directory: " . $target_dir);
            return ['success' => false, 'message' => 'Failed to create upload directory.'];
        }
        
        // Create index.html to prevent directory listing
        file_put_contents($target_dir . 'index.html', '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>Forbidden</h1></body></html>');
    }
    
    // Check if directory is writable
    if (!is_writable($target_dir)) {
        // Try to fix permissions on Windows
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows - attempt to set permissions
            @chmod($target_dir, 0777);
        } else {
            // Linux/Unix
            @chmod($target_dir, 0755);
        }
        
        // Check again
        if (!is_writable($target_dir)) {
            error_log("Directory not writable: " . $target_dir);
            return ['success' => false, 'message' => 'Upload directory is not writable. Please check permissions.'];
        }
    }
    
    // Validate file
    if (!isset($file) || !is_array($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form',
            UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        ];
        
        $error_code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $error_message = isset($error_messages[$error_code]) ? $error_messages[$error_code] : 'Unknown upload error';
        
        return ['success' => false, 'message' => $error_message];
    }
    
    // Validate image
    $check = getimagesize($file["tmp_name"]);
    if($check === false) {
        error_log("File is not an image: " . $file["tmp_name"]);
        return ['success' => false, 'message' => 'File is not an image.'];
    }
    
    // Generate unique filename
    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $unique_filename = $type . '_' . time() . '_' . uniqid() . '.' . $imageFileType;
    $target_file = $target_dir . $unique_filename;
    
    // Check file size (2MB max)
    $max_size = 2 * 1024 * 1024; // 2MB in bytes
    if ($file["size"] > $max_size) {
        return ['success' => false, 'message' => 'File is too large. Maximum size is 2MB.'];
    }
    
    // Allow certain file formats
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if(!in_array($imageFileType, $allowed_types)) {
        return ['success' => false, 'message' => 'Only JPG, JPEG, PNG, WEBP & GIF files are allowed.'];
    }
    
    // Try to upload
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        // Return the relative path for database storage
        $relative_path = 'assets/images/' . $type . 's/' . $unique_filename;
        
        error_log("File uploaded successfully: " . $target_file);
        
        return [
            'success' => true,
            'message' => 'File uploaded successfully',
            'filename' => $unique_filename,
            'path' => $relative_path,
            'full_path' => $target_file
        ];
    } else {
        $error = error_get_last();
        error_log("Upload failed: " . ($error ? print_r($error, true) : 'Unknown error'));
        return ['success' => false, 'message' => 'Failed to upload file. Please try again.'];
    }
}

/**
 * Delete an image file
 * @param string $image_path The relative path to the image
 * @return bool Success status
 */
function deleteImage($image_path) {
    if (empty($image_path)) {
        return false;
    }
    
    $base_path = dirname(__DIR__);
    $full_path = $base_path . '/' . $image_path;
    
    if (file_exists($full_path) && is_file($full_path)) {
        return unlink($full_path);
    }
    
    return false;
}

/**
 * Get the full URL for an image
 * @param string $image_path The relative path from the database
 * @return string The full URL to the image
 */
function getImageUrl($image_path) {
    if (empty($image_path)) {
        return '/ecommerce-site/assets/images/placeholder.jpg';
    }
    
    // Check if it's already a full URL
    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
        return $image_path;
    }
    
    // Remove any leading slashes
    $image_path = ltrim($image_path, '/');
    
    return '/ecommerce-site/' . $image_path;
}

// includes/functions.php

/**
 * Get the correct image path based on the current directory
 * @param string $image The image filename from database
 * @param string $type The type of image (product, category, user, etc.)
 * @return string The correct image path
 */
function getImagePath($image, $type = 'product') {
    if (empty($image)) {
        return getDefaultImage($type);
    }
    
    // If it's already a full URL or starts with http
    if (filter_var($image, FILTER_VALIDATE_URL) || strpos($image, 'http') === 0) {
        return $image;
    }
    
    // Check how many levels deep we are to determine the correct path
    $script_path = $_SERVER['SCRIPT_NAME'];
    $depth = substr_count($script_path, '/') - 1; // Subtract 1 for the root
    
    $prefix = str_repeat('../', $depth);
    
    return $prefix . 'assets/images/' . $type . 's/' . $image;
}

/**
 * Get default image based on type
 * @param string $type The type of image
 * @return string Path to default image
 */
function getDefaultImage($type = 'product') {
    $script_path = $_SERVER['SCRIPT_NAME'];
    $depth = substr_count($script_path, '/') - 1;
    $prefix = str_repeat('../', $depth);
    
    $default_images = [
        'product' => $prefix . 'assets/images/default-product.jpg',
        'category' => $prefix . 'assets/images/default-category.jpg',
        'user' => $prefix . 'assets/images/default-avatar.jpg',
        'banner' => $prefix . 'assets/images/default-banner.jpg'
    ];
    
    return $default_images[$type] ?? $default_images['product'];
}

/**
 * Get the correct URL for product detail page
 * @param int $product_id The product ID
 * @return string The correct URL
 */
function getProductUrl($product_id) {
    $script_path = $_SERVER['SCRIPT_NAME'];
    $depth = substr_count($script_path, '/') - 1;
    $prefix = str_repeat('../', $depth);
    
    return $prefix . 'product-detail.php?id=' . $product_id;
}

