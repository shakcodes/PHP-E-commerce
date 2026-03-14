<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$conn = connect_db();

// Redirect if not logged in
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to view your profile';
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user details from users table only
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

// Get user statistics from available tables
$stats_sql = "SELECT 
                (SELECT COUNT(*) FROM orders WHERE user_id = $user_id) as total_orders,
                (SELECT COUNT(*) FROM orders WHERE user_id = $user_id AND order_status = 'delivered') as delivered_orders,
                (SELECT COUNT(*) FROM reviews WHERE user_id = $user_id) as review_count,
                (SELECT SUM(total_amount) FROM orders WHERE user_id = $user_id AND order_status != 'cancelled') as total_spent
              FROM dual";
$stats_result = mysqli_query($conn, $stats_sql);

if($stats_result) {
    $stats = mysqli_fetch_assoc($stats_result);
} else {
    // Set default values if query fails
    $stats = [
        'total_orders' => 0,
        'delivered_orders' => 0,
        'review_count' => 0,
        'total_spent' => 0
    ];
}

// Get recent orders
$recent_orders_sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_sql);
$recent_orders = [];
if($recent_orders_result) {
    while($row = mysqli_fetch_assoc($recent_orders_result)) {
        $recent_orders[] = $row;
    }
}

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    
    // Validation
    $errors = [];
    
    if(empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if(empty($email)) {
        $errors[] = 'Email is required';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Check if email already exists (excluding current user)
    if($email != $user['email']) {
        $check_sql = "SELECT id FROM users WHERE email = '$email' AND id != $user_id";
        $check_result = mysqli_query($conn, $check_sql);
        if($check_result && mysqli_num_rows($check_result) > 0) {
            $errors[] = 'Email already in use by another account';
        }
    }
    
    if(!empty($phone) && !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Invalid phone number (10 digits required)';
    }
    
    if(empty($errors)) {
        $update_sql = "UPDATE users SET name = '$name', email = '$email', phone = '$phone', address = '$address' WHERE id = $user_id";
        
        if(mysqli_query($conn, $update_sql)) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $success = 'Profile updated successfully';
            
            // Refresh user data
            $result = mysqli_query($conn, $sql);
            $user = mysqli_fetch_assoc($result);
        } else {
            $error = 'Failed to update profile';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle password change
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    if(empty($current_password)) {
        $errors[] = 'Current password is required';
    } elseif(!password_verify($current_password, $user['password'])) {
        $errors[] = 'Current password is incorrect';
    }
    
    if(empty($new_password)) {
        $errors[] = 'New password is required';
    } elseif(strlen($new_password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    } elseif(!preg_match('/[A-Z]/', $new_password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    } elseif(!preg_match('/[a-z]/', $new_password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    } elseif(!preg_match('/[0-9]/', $new_password)) {
        $errors[] = 'Password must contain at least one number';
    }
    
    if($new_password != $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    if(empty($errors)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
        
        if(mysqli_query($conn, $update_sql)) {
            $success = 'Password changed successfully';
        } else {
            $error = 'Failed to change password';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'My Profile';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: #f8f9fa;
        }
        
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .profile-sidebar {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
            position: sticky;
            top: 20px;
        }
        
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #667eea;
            border: 3px solid white;
        }
        
        .profile-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .profile-email {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .profile-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .profile-menu li {
            border-bottom: 1px solid #eee;
        }
        
        .profile-menu li a {
            display: block;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .profile-menu li a:hover {
            background: #f8f9fa;
            color: #667eea;
            padding-left: 25px;
        }
        
        .profile-menu li a i {
            width: 25px;
            color: #667eea;
        }
        
        .profile-menu li.active a {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .profile-menu li.active a i {
            color: white;
        }
        
        .profile-content {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        .section-title {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-title h3 {
            margin: 0;
            font-size: 1.5rem;
            color: #333;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .address-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background 0.3s;
        }
        
        .order-item:hover {
            background: #f8f9fa;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-info {
            flex: 1;
        }
        
        .order-number {
            font-weight: 600;
            color: #667eea;
        }
        
        .order-date {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .order-status {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d1ecf1; color: #0c5460; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }
        
        .tab-pane {
            padding: 20px 0;
        }
        
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
            border: none;
            padding: 12px 20px;
        }
        
        .nav-tabs .nav-link.active {
            color: #667eea;
            border-bottom: 2px solid #667eea;
            background: transparent;
        }
        
        .nav-tabs .nav-link i {
            margin-right: 8px;
        }
        
        .password-strength {
            margin-top: 5px;
            height: 5px;
            border-radius: 3px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s;
        }
        
        .strength-weak { width: 33.33%; background: #dc3545; }
        .strength-medium { width: 66.66%; background: #ffc107; }
        .strength-strong { width: 100%; background: #28a745; }
        
        @media (max-width: 768px) {
            .profile-sidebar {
                margin-bottom: 20px;
                position: static;
            }
            
            .profile-content {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <div class="container profile-container py-5">
        
        <!-- Success/Error Messages -->
        <?php if(!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="profile-sidebar">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="profile-name"><?php echo htmlspecialchars($user['name']); ?></div>
                        <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                    
                    <ul class="profile-menu">
                        <li class="active"><a href="#profile" data-bs-toggle="tab"><i class="fas fa-user me-2"></i>Profile</a></li>
                        <li><a href="#orders" data-bs-toggle="tab"><i class="fas fa-shopping-bag me-2"></i>My Orders</a></li>
                        <li><a href="#reviews" data-bs-toggle="tab"><i class="fas fa-star me-2"></i>My Reviews</a></li>
                        <li><a href="#password" data-bs-toggle="tab"><i class="fas fa-lock me-2"></i>Change Password</a></li>
                        <li><a href="../logout.php" class="text-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="profile-content">
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="stat-card">
                                <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
                                <div class="stat-value"><?php echo $stats['total_orders'] ?? 0; ?></div>
                                <div class="stat-label">Total Orders</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                                <div class="stat-value"><?php echo $stats['delivered_orders'] ?? 0; ?></div>
                                <div class="stat-label">Delivered</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8 0%, #0dcaf0 100%);">
                                <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
                                <div class="stat-value"><?php echo formatPrice($stats['total_spent'] ?? 0); ?></div>
                                <div class="stat-label">Total Spent</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Tab Content -->
                    <div class="tab-content">
                        
                        <!-- Profile Tab -->
                        <div class="tab-pane active" id="profile">
                            <div class="section-title">
                                <h3><i class="fas fa-user me-2"></i>Personal Information</h3>
                            </div>
                            
                            <form action="" method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="name" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" name="phone" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['phone']); ?>" 
                                               placeholder="Enter 10 digit number"
                                               pattern="[0-9]{10}" maxlength="10">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Member Since</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" disabled>
                                    </div>
                                    
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Address</label>
                                        <textarea name="address" class="form-control" rows="3" 
                                                  placeholder="Enter your full address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary mt-3">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </form>
                        </div>
                        
                        <!-- Orders Tab -->
                        <div class="tab-pane" id="orders">
                            <div class="section-title">
                                <h3><i class="fas fa-shopping-bag me-2"></i>Recent Orders</h3>
                                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            
                            <?php if(empty($recent_orders)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
                                    <h5>No orders yet</h5>
                                    <p class="text-muted">Start shopping to see your orders here</p>
                                    <a href="../products.php" class="btn btn-primary">Browse Products</a>
                                </div>
                            <?php else: ?>
                                <?php foreach($recent_orders as $order): ?>
                                    <div class="order-item">
                                        <div class="order-info">
                                            <div class="order-number">Order #<?php echo $order['order_number']; ?></div>
                                            <div class="order-date"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></div>
                                        </div>
                                        <div class="text-end me-3">
                                            <div><?php echo formatPrice($order['total_amount']); ?></div>
                                        </div>
                                        <div>
                                            <span class="order-status status-<?php echo $order['order_status']; ?>">
                                                <?php echo ucfirst($order['order_status']); ?>
                                            </span>
                                        </div>
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-link">
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Reviews Tab -->
                        <div class="tab-pane" id="reviews">
                            <div class="section-title">
                                <h3><i class="fas fa-star me-2"></i>My Reviews</h3>
                            </div>
                            <?php
                            // Get user reviews
                            $reviews_sql = "SELECT r.*, p.name as product_name 
                                           FROM reviews r 
                                           JOIN products p ON r.product_id = p.id 
                                           WHERE r.user_id = $user_id 
                                           ORDER BY r.created_at DESC";
                            $reviews_result = mysqli_query($conn, $reviews_sql);
                            ?>
                            
                            <?php if($reviews_result && mysqli_num_rows($reviews_result) == 0): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-star fa-4x text-muted mb-3"></i>
                                    <h5>No reviews yet</h5>
                                    <p class="text-muted">Review products you've purchased</p>
                                </div>
                            <?php elseif($reviews_result): ?>
                                <?php while($review = mysqli_fetch_assoc($reviews_result)): ?>
                                    <div class="border-bottom pb-3 mb-3">
                                        <div class="d-flex justify-content-between">
                                            <h6><?php echo $review['product_name']; ?></h6>
                                            <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                                        </div>
                                        <div class="text-warning mb-2">
                                            <?php 
                                            for($i = 1; $i <= 5; $i++) {
                                                if($i <= $review['rating']) {
                                                    echo '<i class="fas fa-star"></i>';
                                                } else {
                                                    echo '<i class="far fa-star"></i>';
                                                }
                                            }
                                            ?>
                                        </div>
                                        <p class="mb-2"><?php echo $review['comment']; ?></p>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-star fa-4x text-muted mb-3"></i>
                                    <h5>No reviews yet</h5>
                                    <p class="text-muted">Review products you've purchased</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Change Password Tab -->
                        <div class="tab-pane" id="password">
                            <div class="section-title">
                                <h3><i class="fas fa-lock me-2"></i>Change Password</h3>
                            </div>
                            
                            <form action="" method="POST" id="passwordForm">
                                <div class="mb-3">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" id="new_password" class="form-control" 
                                           required onkeyup="checkPasswordStrength()">
                                    <div class="password-strength">
                                        <div class="strength-bar" id="strengthBar"></div>
                                    </div>
                                    <small class="text-muted">Minimum 6 characters with uppercase, lowercase & number</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" name="confirm_password" id="confirm_password" 
                                           class="form-control" required onkeyup="checkPasswordMatch()">
                                    <div id="passwordMatchMsg"></div>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    <i class="fas fa-key me-2"></i>Change Password
                                </button>
                            </form>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthBar = document.getElementById('strengthBar');
            
            strengthBar.className = 'strength-bar';
            
            if(password.length === 0) {
                strengthBar.style.width = '0';
                return;
            }
            
            let strength = 0;
            
            if(password.length >= 6) strength++;
            if(/[A-Z]/.test(password)) strength++;
            if(/[a-z]/.test(password)) strength++;
            if(/[0-9]/.test(password)) strength++;
            
            if(strength <= 2) {
                strengthBar.classList.add('strength-weak');
            } else if(strength <= 3) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        }
        
        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirm = document.getElementById('confirm_password').value;
            const msgDiv = document.getElementById('passwordMatchMsg');
            
            if(confirm.length === 0) {
                msgDiv.innerHTML = '';
                return;
            }
            
            if(password === confirm) {
                msgDiv.innerHTML = '<small class="text-success"><i class="fas fa-check"></i> Passwords match</small>';
            } else {
                msgDiv.innerHTML = '<small class="text-danger"><i class="fas fa-times"></i> Passwords do not match</small>';
            }
        }
        
        // Phone number formatting
        document.querySelector('input[name="phone"]')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if(this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
        
        // Auto-hide alerts
        setTimeout(function() {
            let alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });
        }, 5000);
    </script>
    
</body>
</html>