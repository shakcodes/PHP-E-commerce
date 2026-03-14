<?php
// manage-users.php
// session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit;
// }

// Set a default user_id for testing if not logged in
// IMPORTANT: Remove this in production and use proper login
if (!isset($_SESSION['user_id'])) {
    // For testing purposes only - set a default admin ID
    // In production, this should be handled by your login system
    $_SESSION['user_id'] = 1; // Assuming admin has ID 1
    $_SESSION['user_role'] = 'admin';
    $_SESSION['user_name'] = 'Admin User';
}

$conn = connect_db();

// Handle user role update
if (isset($_POST['update_role']) && isset($_POST['user_id']) && isset($_POST['role'])) {
    $user_id = (int)$_POST['user_id'];
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Don't allow changing own role (prevent admin from demoting themselves)
    if (isset($_SESSION['user_id']) && $user_id == $_SESSION['user_id']) {
        $_SESSION['message'] = 'You cannot change your own role!';
        $_SESSION['msg_type'] = 'danger';
    } else {
        $update_sql = "UPDATE users SET role = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "si", $role, $user_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $_SESSION['message'] = 'User role updated successfully!';
            $_SESSION['msg_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Error updating user role: ' . mysqli_error($conn);
            $_SESSION['msg_type'] = 'danger';
        }
        mysqli_stmt_close($update_stmt);
    }
    
    header('Location: manage-users.php');
    exit;
}

// Handle user deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Don't allow deleting own account
    if (isset($_SESSION['user_id']) && $user_id == $_SESSION['user_id']) {
        $_SESSION['message'] = 'You cannot delete your own account!';
        $_SESSION['msg_type'] = 'danger';
    } else {
        // Check if user has orders
        $check_orders_sql = "SELECT COUNT(*) as count FROM orders WHERE user_id = ?";
        $check_stmt = mysqli_prepare($conn, $check_orders_sql);
        mysqli_stmt_bind_param($check_stmt, "i", $user_id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $check_row = mysqli_fetch_assoc($check_result);
        $order_count = $check_row['count'];
        
        if ($order_count > 0) {
            $_SESSION['message'] = "Cannot delete user with $order_count order(s). Archive instead.";
            $_SESSION['msg_type'] = 'warning';
        } else {
            // Delete the user
            $delete_sql = "DELETE FROM users WHERE id = ?";
            $delete_stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($delete_stmt, "i", $user_id);
            
            if (mysqli_stmt_execute($delete_stmt)) {
                $_SESSION['message'] = 'User deleted successfully!';
                $_SESSION['msg_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Error deleting user: ' . mysqli_error($conn);
                $_SESSION['msg_type'] = 'danger';
            }
            mysqli_stmt_close($delete_stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
    
    header('Location: manage-users.php');
    exit;
}

// Handle adding new user
if (isset($_POST['add_user'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Check if email already exists
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "s", $email);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    
    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        $_SESSION['message'] = 'Email already exists!';
        $_SESSION['msg_type'] = 'danger';
    } else {
        $insert_sql = "INSERT INTO users (name, email, password, phone, address, role, created_at) 
                       VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $insert_stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($insert_stmt, "ssssss", $name, $email, $password, $phone, $address, $role);
        
        if (mysqli_stmt_execute($insert_stmt)) {
            $_SESSION['message'] = 'User added successfully!';
            $_SESSION['msg_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Error adding user: ' . mysqli_error($conn);
            $_SESSION['msg_type'] = 'danger';
        }
        mysqli_stmt_close($insert_stmt);
    }
    mysqli_stmt_close($check_stmt);
    
    header('Location: manage-users.php');
    exit;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$role_filter = isset($_GET['role']) ? mysqli_real_escape_string($conn, $_GET['role']) : '';

// Build WHERE clause
$where_conditions = ["1=1"];

if (!empty($search)) {
    $where_conditions[] = "(name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = '$role_filter'";
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users WHERE $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$count_row = mysqli_fetch_assoc($count_result);
$total_users = $count_row['total'];
$total_pages = ceil($total_users / $limit);

// Get users
$sql = "SELECT * FROM users 
        WHERE $where_clause 
        ORDER BY id DESC 
        LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error in query: " . mysqli_error($conn) . "<br>SQL: " . $sql);
}

// Get user statistics
$stats = [];
$stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
                SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) as customers,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today
              FROM users";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);

mysqli_close($conn);

$page_title = 'Manage Users';
include 'admin-header.php';
?>

<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Users</h6>
                            <h3><?php echo $stats['total'] ?? 0; ?></h3>
                        </div>
                        <i class="fas fa-users fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Customers</h6>
                            <h3><?php echo $stats['customers'] ?? 0; ?></h3>
                        </div>
                        <i class="fas fa-user fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Admins</h6>
                            <h3><?php echo $stats['admins'] ?? 0; ?></h3>
                        </div>
                        <i class="fas fa-user-shield fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Joined Today</h6>
                            <h3><?php echo $stats['today'] ?? 0; ?></h3>
                        </div>
                        <i class="fas fa-calendar-day fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Actions -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <label for="search" class="form-label">Search Users</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Name, Email or Phone" 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="col-md-4">
                            <label for="role" class="form-label">Filter by Role</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">All Roles</option>
                                <option value="customer" <?php echo $role_filter == 'customer' ? 'selected' : ''; ?>>Customer</option>
                                <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Filter
                            </button>
                        </div>
                        <div class="col-12">
                            <a href="manage-users.php" class="btn btn-secondary btn-sm">
                                <i class="fas fa-times"></i> Clear Filters
                            </a>
                        </div>
                    </form>
                </div>
                <div class="col-md-4 text-end">
                    <button type="button" class="btn btn-success mt-4" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-user-plus"></i> Add New User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Users List</h5>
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

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($user = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><strong>#<?php echo $user['id']; ?></strong></td>
                                    <td>
                                        <?php echo htmlspecialchars($user['name']); ?>
                                        <?php if (isset($_SESSION['user_id']) && $user['id'] == $_SESSION['user_id']): ?>
                                            <span class="badge bg-info">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'success'; ?>">
                                            <i class="fas <?php echo $user['role'] == 'admin' ? 'fa-shield-alt' : 'fa-user'; ?> me-1"></i>
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                        <br>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($user['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group-vertical btn-group-sm" role="group">
                                            <a href="view-user.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-info" title="View Details">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <a href="edit-user.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-warning" title="Edit User">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <?php if (!isset($_SESSION['user_id']) || $user['id'] != $_SESSION['user_id']): ?>
                                                <button type="button" class="btn btn-primary" title="Change Role"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#roleModal<?php echo $user['id']; ?>">
                                                    <i class="fas fa-user-tag"></i> Role
                                                </button>
                                                <a href="?delete=<?php echo $user['id']; ?>" 
                                                   class="btn btn-danger" 
                                                   title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this user?\n\nUser: <?php echo htmlspecialchars($user['name']); ?>\nEmail: <?php echo htmlspecialchars($user['email']); ?>\nThis action cannot be undone!')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No users found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address *</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">Role *</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="customer">Customer</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_user" class="btn btn-success">
                        <i class="fas fa-user-plus"></i> Add User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Role Update Modals -->
<?php 
// Reset result pointer to loop again for modals
if (mysqli_num_rows($result) > 0) {
    mysqli_data_seek($result, 0);
    while ($user = mysqli_fetch_assoc($result)): 
        // Only show role modal if user_id is set and it's not the current user
        if (!isset($_SESSION['user_id']) || $user['id'] != $_SESSION['user_id']):
?>
<div class="modal fade" id="roleModal<?php echo $user['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change User Role - <?php echo htmlspecialchars($user['name']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    
                    <div class="mb-3">
                        <label for="role<?php echo $user['id']; ?>" class="form-label">Select Role</label>
                        <select class="form-select" name="role" id="role<?php echo $user['id']; ?>" required>
                            <option value="customer" <?php echo $user['role'] == 'customer' ? 'selected' : ''; ?>>Customer</option>
                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Current Role:</strong> <?php echo ucfirst($user['role']); ?><br>
                        <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?><br>
                        <strong>Joined:</strong> <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_role" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Role
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php 
        endif;
    endwhile;
}
?>

<!-- Include Bootstrap JS for modals -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<style>
    .opacity-50 {
        opacity: 0.5;
    }
    
    .card {
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .table th {
        background-color: #f8f9fa;
    }
    
    .btn-group-vertical .btn {
        margin: 2px 0;
    }
    
    .badge {
        padding: 0.5em 0.8em;
        font-size: 0.85em;
    }
    
    @media (max-width: 768px) {
        .table-responsive {
            font-size: 0.9rem;
        }
    }
</style>

<script>
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
    
    // Password validation
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            if (this.value.length < 6) {
                this.setCustomValidity('Password must be at least 6 characters');
            } else {
                this.setCustomValidity('');
            }
        });
    }
</script>

<?php include '../includes/footer.php'; ?>