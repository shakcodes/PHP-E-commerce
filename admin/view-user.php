<?php
// view-user.php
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

// Get user statistics
$stats = [];

// Total orders
$orders_sql = "SELECT COUNT(*) as total, SUM(total_amount) as total_spent 
               FROM orders WHERE user_id = ?";
$orders_stmt = mysqli_prepare($conn, $orders_sql);
mysqli_stmt_bind_param($orders_stmt, "i", $id);
mysqli_stmt_execute($orders_stmt);
$orders_result = mysqli_stmt_get_result($orders_stmt);
$stats['orders'] = mysqli_fetch_assoc($orders_result);
mysqli_stmt_close($orders_stmt);

// Recent orders
$recent_sql = "SELECT id, order_number, total_amount, order_status, payment_status, order_date 
               FROM orders 
               WHERE user_id = ? 
               ORDER BY order_date DESC 
               LIMIT 5";
$recent_stmt = mysqli_prepare($conn, $recent_sql);
mysqli_stmt_bind_param($recent_stmt, "i", $id);
mysqli_stmt_execute($recent_stmt);
$recent_result = mysqli_stmt_get_result($recent_stmt);
$recent_orders = [];
while ($row = mysqli_fetch_assoc($recent_result)) {
    $recent_orders[] = $row;
}
mysqli_stmt_close($recent_stmt);

mysqli_close($conn);

$page_title = 'View User - ' . htmlspecialchars($user['name']);
include 'admin-header.php';
?>

<div class="container-fluid">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="manage-users.php">Manage Users</a></li>
            <li class="breadcrumb-item active" aria-current="page">View User</li>
        </ol>
    </nav>

    <!-- User Profile Header -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="d-flex align-items-center">
                        <div class="user-avatar me-4">
                            <div class="avatar-circle">
                                <span class="avatar-initials"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></span>
                            </div>
                        </div>
                        <div>
                            <h2 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h2>
                            <p class="text-muted mb-2">
                                <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?>
                                <?php if ($user['email']): ?>
                                    <span class="badge bg-success ms-2">Verified</span>
                                <?php endif; ?>
                            </p>
                            <p class="text-muted mb-0">
                                <i class="fas fa-calendar me-2"></i>Joined on <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
                                <span class="mx-2">|</span>
                                <i class="fas fa-clock me-2"></i><?php echo date('h:i A', strtotime($user['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'success'; ?> p-3" style="font-size: 1rem;">
                        <i class="fas <?php echo $user['role'] == 'admin' ? 'fa-shield-alt' : 'fa-user'; ?> me-2"></i>
                        <?php echo strtoupper($user['role']); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Orders</h6>
                            <h3><?php echo $stats['orders']['total'] ?? 0; ?></h3>
                        </div>
                        <i class="fas fa-shopping-cart fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Spent</h6>
                            <h3>$<?php echo number_format($stats['orders']['total_spent'] ?? 0, 2); ?></h3>
                        </div>
                        <i class="fas fa-dollar-sign fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Avg. Order Value</h6>
                            <?php 
                            $avg = 0;
                            if (($stats['orders']['total'] ?? 0) > 0) {
                                $avg = ($stats['orders']['total_spent'] ?? 0) / $stats['orders']['total'];
                            }
                            ?>
                            <h3>$<?php echo number_format($avg, 2); ?></h3>
                        </div>
                        <i class="fas fa-chart-line fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Member Since</h6>
                            <h3><?php 
                                $days = floor((time() - strtotime($user['created_at'])) / (60 * 60 * 24));
                                echo $days . ' days';
                            ?></h3>
                        </div>
                        <i class="fas fa-calendar-alt fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- User Details and Recent Orders -->
    <div class="row">
        <!-- User Details -->
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Personal Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td style="width: 40%;"><strong>Full Name:</strong></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Email:</strong></td>
                            <td>
                                <?php echo htmlspecialchars($user['email']); ?>
                                <br>
                                <small class="text-muted"><?php echo $user['email'] ? 'Verified' : 'Not verified'; ?></small>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Phone:</strong></td>
                            <td>
                                <?php if (!empty($user['phone'])): ?>
                                    <?php echo htmlspecialchars($user['phone']); ?>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-whatsapp text-success"></i> Available on WhatsApp
                                    </small>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Role:</strong></td>
                            <td>
                                <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'success'; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Account Status:</strong></td>
                            <td>
                                <span class="badge bg-success">Active</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Address Information -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Address Information</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($user['address'])): ?>
                        <p class="mb-0">
                            <i class="fas fa-home text-muted me-2"></i>
                            <?php echo nl2br(htmlspecialchars($user['address'])); ?>
                        </p>
                        <hr>
                        <div class="text-muted small">
                            <i class="fas fa-map-pin me-2"></i>
                            Default shipping address
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-map-marked-alt fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No address provided</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Recent Orders</h5>
                    <a href="manage-orders.php?search=<?php echo urlencode($user['email']); ?>" class="btn btn-sm btn-primary">
                        View All Orders
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_orders)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Order Status</th>
                                        <th>Payment Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr>
                                            <td>
                                                <strong>#<?php echo $order['order_number'] ?? $order['id']; ?></strong>
                                            </td>
                                            <td>
                                                <?php echo date('M d, Y', strtotime($order['order_date'])); ?>
                                                <br>
                                                <small class="text-muted"><?php echo date('h:i A', strtotime($order['order_date'])); ?></small>
                                            </td>
                                            <td>
                                                <strong>$<?php echo number_format($order['total_amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $order['order_status'] == 'delivered' ? 'success' : 
                                                        ($order['order_status'] == 'cancelled' ? 'danger' : 
                                                        ($order['order_status'] == 'pending' ? 'warning' : 'info')); 
                                                ?>">
                                                    <?php echo ucfirst($order['order_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $order['payment_status'] == 'paid' ? 'success' : 
                                                        ($order['payment_status'] == 'failed' ? 'danger' : 'warning'); 
                                                ?>">
                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                                   class="btn btn-sm btn-info" title="View Order">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No Orders Yet</h5>
                            <p class="text-muted">This user hasn't placed any orders</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <a href="edit-user.php?id=<?php echo $user['id']; ?>" class="btn btn-warning w-100">
                                <i class="fas fa-edit"></i> Edit User
                            </a>
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#roleModal">
                                <i class="fas fa-user-tag"></i> Change Role
                            </button>
                        </div>
                        <div class="col-md-3">
                            <a href="mailto:<?php echo $user['email']; ?>" class="btn btn-info w-100">
                                <i class="fas fa-envelope"></i> Send Email
                            </a>
                        </div>
                        <div class="col-md-3">
                            <?php if (!isset($_SESSION['user_id']) || $user['id'] != $_SESSION['user_id']): ?>
                                <a href="manage-users.php?delete=<?php echo $user['id']; ?>" 
                                   class="btn btn-danger w-100"
                                   onclick="return confirm('Are you sure you want to delete this user?\n\nUser: <?php echo htmlspecialchars($user['name']); ?>\nEmail: <?php echo htmlspecialchars($user['email']); ?>\nThis action cannot be undone!')">
                                    <i class="fas fa-trash"></i> Delete User
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Role Modal -->
<div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change User Role - <?php echo htmlspecialchars($user['name']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="manage-users.php">
                <div class="modal-body">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">Select Role</label>
                        <select class="form-select" name="role" id="role" required>
                            <option value="customer" <?php echo $user['role'] == 'customer' ? 'selected' : ''; ?>>Customer</option>
                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Current Role:</strong> <?php echo ucfirst($user['role']); ?><br>
                        <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?>
                    </div>
                    
                    <?php if ($user['role'] == 'admin'): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Warning:</strong> Changing an admin to customer will remove their admin privileges.
                    </div>
                    <?php endif; ?>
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

<style>
    .user-avatar {
        width: 80px;
        height: 80px;
    }
    
    .avatar-circle {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .avatar-initials {
        color: white;
        font-size: 36px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .opacity-50 {
        opacity: 0.5;
    }
    
    .card {
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .card-header {
        background-color: #f8f9fa;
        border-bottom: 2px solid #dee2e6;
    }
    
    .table-borderless td {
        padding: 0.75rem 0;
    }
    
    .badge {
        padding: 0.5em 0.8em;
    }
    
    @media (max-width: 768px) {
        .user-avatar {
            margin-bottom: 1rem;
        }
        
        .text-end {
            text-align: left !important;
            margin-top: 1rem;
        }
    }
</style>

<!-- Include Bootstrap JS for modals -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<?php include '../includes/footer.php'; ?>