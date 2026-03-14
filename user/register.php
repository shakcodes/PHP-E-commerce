<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$conn = connect_db();

// Redirect if already logged in
if(isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

$errors = [];
$success = '';
$name = '';
$email = '';
$phone = '';

// Handle registration form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Get and sanitize input
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $terms = isset($_POST['terms']) ? true : false;
    
    // Validation
    if(empty($name)) {
        $errors[] = 'Name is required';
    } elseif(strlen($name) < 2) {
        $errors[] = 'Name must be at least 2 characters';
    } elseif(strlen($name) > 50) {
        $errors[] = 'Name must be less than 50 characters';
    }
    
    if(empty($email)) {
        $errors[] = 'Email is required';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    } else {
        // Check if email already exists
        $check_sql = "SELECT id FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_sql);
        if(mysqli_num_rows($check_result) > 0) {
            $errors[] = 'Email already registered. Please use a different email or <a href="login.php">login</a>.';
        }
    }
    
    if(!empty($phone)) {
        // Remove any non-digit characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if(strlen($phone) != 10) {
            $errors[] = 'Please enter a valid 10-digit phone number';
        }
    }
    
    if(empty($password)) {
        $errors[] = 'Password is required';
    } elseif(strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    } elseif(!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    } elseif(!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    } elseif(!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    
    if($password != $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    if(!$terms) {
        $errors[] = 'You must agree to the Terms and Conditions';
    }
    
    // If no errors, create account
    if(empty($errors)) {
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // FIXED: Removed 'status' and 'role' columns if they don't exist in your table
        // Using only columns that exist in your users table
        $sql = "INSERT INTO users (name, email, password, phone, created_at) 
                VALUES ('$name', '$email', '$hashed_password', '$phone', NOW())";
        
        if(mysqli_query($conn, $sql)) {
            $user_id = mysqli_insert_id($conn);
            
            // Set success message
            $_SESSION['success'] = 'Registration successful! Please login to continue.';
            
            // Redirect to login page
            header('Location: login.php');
            exit();
        } else {
            $errors[] = 'Registration failed: ' . mysqli_error($conn);
        }
    }
}

$page_title = 'Register';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .register-container {
            max-width: 550px;
            width: 100%;
        }
        
        .register-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .register-header h1 {
            margin: 0;
            font-size: 2.2rem;
            font-weight: 700;
        }
        
        .register-header p {
            margin: 10px 0 0;
            opacity: 0.95;
            font-size: 1rem;
        }
        
        .register-body {
            padding: 35px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            z-index: 10;
        }
        
        .form-control {
            padding: 12px 15px 12px 45px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            height: auto;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.1);
            outline: none;
        }
        
        .password-field {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            cursor: pointer;
            z-index: 10;
        }
        
        .toggle-password:hover {
            color: #667eea;
        }
        
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .error-box {
            background: #fee;
            color: #c33;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #c33;
        }
        
        .error-box ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .error-box li {
            margin-bottom: 5px;
        }
        
        .error-box li:last-child {
            margin-bottom: 0;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        
        .login-link a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .password-strength {
            margin-top: 8px;
            height: 5px;
            border-radius: 3px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 3px;
        }
        
        .strength-weak {
            width: 33.33%;
            background: #dc3545;
        }
        
        .strength-medium {
            width: 66.66%;
            background: #ffc107;
        }
        
        .strength-strong {
            width: 100%;
            background: #28a745;
        }
        
        .password-match {
            font-size: 0.85rem;
            margin-top: 5px;
            padding-left: 5px;
        }
        
        .match-success {
            color: #28a745;
        }
        
        .match-error {
            color: #dc3545;
        }
        
        .terms-check {
            margin: 20px 0 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        
        .form-check-label a {
            color: #667eea;
            text-decoration: none;
        }
        
        .form-check-label a:hover {
            text-decoration: underline;
        }
        
        .back-home {
            text-align: center;
            margin-top: 15px;
        }
        
        .back-home a {
            color: white;
            text-decoration: none;
            font-size: 0.95rem;
            transition: opacity 0.3s;
        }
        
        .back-home a:hover {
            opacity: 0.8;
        }
        
        .password-hint {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 5px;
            padding-left: 5px;
        }
        
        .password-hint i {
            margin-right: 5px;
            color: #667eea;
        }
        
        @media (max-width: 576px) {
            .register-body {
                padding: 25px;
            }
            
            .register-header {
                padding: 25px;
            }
            
            .register-header h1 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>

<body>

    <div class="register-container">
        <div class="register-card">
            
            <!-- Header -->
            <div class="register-header">
                <h1><i class="fas fa-user-plus me-2"></i>Create Account</h1>
                <p>Join <?php echo SITE_NAME; ?> and start shopping today!</p>
            </div>
            
            <!-- Body -->
            <div class="register-body">
                
                <!-- Error Display -->
                <?php if(!empty($errors)): ?>
                    <div class="error-box">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Please fix the following errors:</strong>
                        <ul class="mt-2">
                            <?php foreach($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Registration Form -->
                <form action="" method="POST" id="registerForm" novalidate>
                    
                    <!-- Name Field -->
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" 
                               class="form-control" 
                               name="name" 
                               placeholder="Full Name" 
                               value="<?php echo htmlspecialchars($name); ?>"
                               required
                               minlength="2"
                               maxlength="50">
                    </div>
                    
                    <!-- Email Field -->
                    <div class="form-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" 
                               class="form-control" 
                               name="email" 
                               placeholder="Email Address" 
                               value="<?php echo htmlspecialchars($email); ?>"
                               required>
                    </div>
                    
                    <!-- Phone Field -->
                    <div class="form-group">
                        <i class="fas fa-phone"></i>
                        <input type="tel" 
                               class="form-control" 
                               name="phone" 
                               placeholder="Phone Number (Optional)" 
                               value="<?php echo htmlspecialchars($phone); ?>"
                               pattern="[0-9]{10}"
                               maxlength="10">
                    </div>
                    
                    <!-- Password Field -->
                    <div class="form-group password-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" 
                               class="form-control" 
                               name="password" 
                               id="password"
                               placeholder="Password"
                               required
                               minlength="6"
                               onkeyup="checkPasswordStrength()">
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('password', this)"></i>
                    </div>
                    
                    <!-- Password Strength Indicator -->
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="password-hint">
                        <i class="fas fa-info-circle"></i>
                        Password must be at least 6 characters with 1 uppercase, 1 lowercase, and 1 number
                    </div>
                    
                    <!-- Confirm Password Field -->
                    <div class="form-group password-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" 
                               class="form-control" 
                               name="confirm_password" 
                               id="confirmPassword"
                               placeholder="Confirm Password"
                               required
                               onkeyup="checkPasswordMatch()">
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('confirmPassword', this)"></i>
                    </div>
                    <div class="password-match" id="passwordMatchMsg"></div>
                    
                    <!-- Terms and Conditions -->
                    <div class="terms-check">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="terms" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="../terms.php" target="_blank">Terms and Conditions</a> and 
                                <a href="../privacy.php" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Register Button -->
                    <button type="submit" class="btn-register" id="registerButton">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </button>
                    
                    <!-- Login Link -->
                    <div class="login-link">
                        Already have an account? 
                        <a href="login.php">
                            Login here <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    
                </form>
            </div>
        </div>
        
        <!-- Back to Home -->
        <div class="back-home">
            <a href="../index.php">
                <i class="fas fa-arrow-left me-1"></i>Back to Home
            </a>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Toggle password visibility
        function togglePassword(fieldId, icon) {
            const field = document.getElementById(fieldId);
            
            if(field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('strengthBar');
            
            // Remove all classes
            strengthBar.className = 'strength-bar';
            
            if(password.length === 0) {
                strengthBar.style.width = '0';
                return;
            }
            
            let strength = 0;
            
            // Length check
            if(password.length >= 6) strength++;
            
            // Uppercase check
            if(/[A-Z]/.test(password)) strength++;
            
            // Lowercase check
            if(/[a-z]/.test(password)) strength++;
            
            // Number check
            if(/[0-9]/.test(password)) strength++;
            
            // Update strength bar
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
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirmPassword').value;
            const msgDiv = document.getElementById('passwordMatchMsg');
            
            if(confirm.length === 0) {
                msgDiv.innerHTML = '';
                return;
            }
            
            if(password === confirm) {
                msgDiv.innerHTML = '<i class="fas fa-check-circle me-1"></i> Passwords match';
                msgDiv.className = 'password-match match-success';
            } else {
                msgDiv.innerHTML = '<i class="fas fa-times-circle me-1"></i> Passwords do not match';
                msgDiv.className = 'password-match match-error';
            }
        }
        
        // Phone number validation
        document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if(this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
        
        // Form validation before submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirmPassword').value;
            const terms = document.getElementById('terms').checked;
            const button = document.getElementById('registerButton');
            
            // Check if passwords match
            if(password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
                return;
            }
            
            // Check terms
            if(!terms) {
                e.preventDefault();
                alert('Please agree to the Terms and Conditions');
                return;
            }
            
            // Disable button to prevent double submission
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
        });
    </script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
</body>
</html>