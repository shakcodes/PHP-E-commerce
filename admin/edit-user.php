<?php
// edit-user.php
// session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit;
// }

// Set a default user_id for testing if not logged in (remove in production)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_role'] = 'admin';
    $_SESSION['user_name'] = 'Admin User';
}

// Check if ID parameter exists
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = 'Invalid user ID!';
    $_SESSION['msg_type'] = 'danger';
    header('Location: manage-users.php');
    exit;
}

$id = (int)$_GET['id'];
$conn = connect_db();

// Get user details
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    $_SESSION['message'] = 'User not found!';
    $_SESSION['msg_type'] = 'danger';
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header('Location: manage-users.php');
    exit;
}
mysqli_stmt_close($stmt);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    $errors = [];
    
    // Validate inputs
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email already exists for another user
    $check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "si", $email, $id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    
    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        $errors[] = "Email already exists for another user";
    }
    mysqli_stmt_close($check_stmt);
    
    // Handle password change if provided
    $password_updated = false;
    if (!empty($_POST['new_password'])) {
        if (strlen($_POST['new_password']) < 6) {
            $errors[] = "New password must be at least 6 characters";
        } else {
            $password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $password_updated = true;
        }
    }
    
    // Update user if no errors
    if (empty($errors)) {
        if ($password_updated) {
            $update_sql = "UPDATE users SET name = ?, email = ?, phone = ?, address = ?, role = ?, password = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "ssssssi", $name, $email, $phone, $address, $role, $password, $id);
        } else {
            $update_sql = "UPDATE users SET name = ?, email = ?, phone = ?, address = ?, role = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "sssssi", $name, $email, $phone, $address, $role, $id);
        }
        
        if (mysqli_stmt_execute($update_stmt)) {
            $_SESSION['message'] = 'User updated successfully!';
            $_SESSION['msg_type'] = 'success';
            
            // If updating own profile, update session
            if ($id == $_SESSION['user_id']) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = $role;
            }
            
            mysqli_stmt_close($update_stmt);
            mysqli_close($conn);
            header('Location: view-user.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating user: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($update_stmt);
    }
    
    // If there are errors, store them in session
    if (!empty($errors)) {
        $_SESSION['message'] = implode('<br>', $errors);
        $_SESSION['msg_type'] = 'danger';
    }
}

mysqli_close($conn);

$page_title = 'Edit User - ' . htmlspecialchars($user['name']);
include 'admin-header.php';
?>

<div class="container-fluid">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="manage-users.php">Manage Users</a></li>
            <li class="breadcrumb-item"><a href="view-user.php?id=<?php echo $id; ?>">View User</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit User</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-user-edit me-2"></i>Edit User: <?php echo htmlspecialchars($user['name']); ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['message'])): ?>
                        <div class="alert alert-<?php echo $_SESSION['msg_type']; ?> alert-dismissible fade show" role="alert">
                            <i class="fas <?php echo $_SESSION['msg_type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> me-2"></i>
                            <?php 
                                echo $_SESSION['message'];
                                unset($_SESSION['message']);
                                unset($_SESSION['msg_type']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="editUserForm">
                        <!-- Basic Information -->
                        <h6 class="section-title">Basic Information</h6>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="e.g., +1 234 567 8900">
                            </div>
                            <div class="col-md-6">
                                <label for="role" class="form-label">User Role *</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="customer" <?php echo $user['role'] == 'customer' ? 'selected' : ''; ?>>Customer</option>
                                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                    <small class="text-warning">
                                        <i class="fas fa-exclamation-triangle me-1"></i>You are editing your own profile
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Address -->
                        <h6 class="section-title mt-4">Address Information</h6>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3" 
                                      placeholder="Street address, City, State, ZIP code"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>

                        <!-- Change Password -->
                        <h6 class="section-title mt-4">Change Password</h6>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Leave password fields empty to keep current password
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       minlength="6" autocomplete="new-password">
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" 
                                       autocomplete="new-password">
                            </div>
                        </div>

                        <!-- Password strength meter -->
                        <div class="mb-3" id="password-strength" style="display: none;">
                            <label class="form-label">Password Strength</label>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" id="strength-bar" role="progressbar" style="width: 0%;"></div>
                            </div>
                            <small class="text-muted" id="strength-text"></small>
                        </div>

                        <!-- Account Info -->
                        <h6 class="section-title mt-4">Account Information</h6>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">User ID</label>
                                <input type="text" class="form-control" value="#<?php echo $user['id']; ?>" readonly disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Joined Date</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" readonly disabled>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex justify-content-between mt-4">
                            <div>
                                <a href="view-user.php?id=<?php echo $id; ?>" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                            <div>
                                <button type="reset" class="btn btn-warning me-2">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danger Zone (for admin users only) -->
            <?php if ($user['id'] != $_SESSION['user_id']): ?>
            <div class="card mt-4 border-danger">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6>Delete this user account</h6>
                            <p class="text-muted mb-0">Once you delete a user, there is no going back. Please be certain.</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="manage-users.php?delete=<?php echo $user['id']; ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Are you sure you want to delete this user?\n\nUser: <?php echo htmlspecialchars($user['name']); ?>\nEmail: <?php echo htmlspecialchars($user['email']); ?>\nThis action cannot be undone!')">
                                <i class="fas fa-trash"></i> Delete User
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .section-title {
        color: #495057;
        font-weight: 600;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .card {
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .card-header {
        background-color: #f8f9fa;
        border-bottom: 2px solid #dee2e6;
    }
    
    .form-label {
        font-weight: 500;
        color: #495057;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
    }
    
    .btn {
        padding: 0.5rem 1.5rem;
    }
    
    @media (max-width: 768px) {
        .btn {
            width: 100%;
            margin-bottom: 0.5rem;
        }
        
        .d-flex {
            flex-direction: column;
        }
        
        .text-end {
            text-align: left !important;
            margin-top: 1rem;
        }
    }
</style>

<!-- Password strength checker and validation -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const strengthDiv = document.getElementById('password-strength');
        const strengthBar = document.getElementById('strength-bar');
        const strengthText = document.getElementById('strength-text');
        
        // Password strength checker
        newPassword.addEventListener('input', function() {
            const password = this.value;
            
            if (password.length > 0) {
                strengthDiv.style.display = 'block';
                
                // Calculate strength
                let strength = 0;
                
                // Length check
                if (password.length >= 6) strength += 20;
                if (password.length >= 8) strength += 10;
                
                // Character variety checks
                if (password.match(/[a-z]+/)) strength += 10;
                if (password.match(/[A-Z]+/)) strength += 15;
                if (password.match(/[0-9]+/)) strength += 15;
                if (password.match(/[$@#&!]+/)) strength += 20;
                
                // Cap at 100
                strength = Math.min(strength, 100);
                
                // Update progress bar
                strengthBar.style.width = strength + '%';
                
                // Update color and text
                if (strength < 30) {
                    strengthBar.className = 'progress-bar bg-danger';
                    strengthText.textContent = 'Weak password';
                } else if (strength < 60) {
                    strengthBar.className = 'progress-bar bg-warning';
                    strengthText.textContent = 'Medium password';
                } else if (strength < 80) {
                    strengthBar.className = 'progress-bar bg-info';
                    strengthText.textContent = 'Good password';
                } else {
                    strengthBar.className = 'progress-bar bg-success';
                    strengthText.textContent = 'Strong password';
                }
            } else {
                strengthDiv.style.display = 'none';
            }
        });
        
        // Confirm password validation
        function validatePassword() {
            if (newPassword.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity("Passwords don't match");
            } else {
                confirmPassword.setCustomValidity('');
            }
        }
        
        newPassword.addEventListener('change', validatePassword);
        confirmPassword.addEventListener('keyup', validatePassword);
        
        // Form validation
        document.getElementById('editUserForm').addEventListener('submit', function(e) {
            if (newPassword.value.length > 0 && newPassword.value.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long');
            }
            
            if (newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
        
        // Phone number formatting (optional)
        const phoneInput = document.getElementById('phone');
        if (phoneInput) {
            phoneInput.addEventListener('input', function(e) {
                let x = e.target.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,3})(\d{0,4})/);
                e.target.value = !x[2] ? x[1] : '(' + x[1] + ') ' + x[2] + (x[3] ? '-' + x[3] : '');
            });
        }
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
</script>

<!-- Include Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<?php include '../includes/footer.php'; ?>