<?php
// manage-orders.php
// session_start(); // Uncomment this
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit;
// }

$conn = connect_db();

// Handle order status update
if (isset($_POST['update_status']) && isset($_POST['order_id']) && isset($_POST['status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Using order_status column (not 'status')
    $update_sql = "UPDATE orders SET order_status = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "si", $status, $order_id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $_SESSION['message'] = 'Order status updated successfully!';
        $_SESSION['msg_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Error updating order status: ' . mysqli_error($conn);
        $_SESSION['msg_type'] = 'danger';
    }
    mysqli_stmt_close($update_stmt);
    
    header('Location: manage-orders.php');
    exit;
}

// Handle payment status update
if (isset($_POST['update_payment']) && isset($_POST['order_id']) && isset($_POST['payment_status'])) {
    $order_id = (int)$_POST['order_id'];
    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status']);
    
    $update_sql = "UPDATE orders SET payment_status = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "si", $payment_status, $order_id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $_SESSION['message'] = 'Payment status updated successfully!';
        $_SESSION['msg_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Error updating payment status: ' . mysqli_error($conn);
        $_SESSION['msg_type'] = 'danger';
    }
    mysqli_stmt_close($update_stmt);
    
    header('Location: manage-orders.php');
    exit;
}

// Handle order deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $order_id = (int)$_GET['delete'];
    
    // First delete order items (foreign key constraint)
    $delete_items_sql = "DELETE FROM order_items WHERE order_id = ?";
    $delete_items_stmt = mysqli_prepare($conn, $delete_items_sql);
    mysqli_stmt_bind_param($delete_items_stmt, "i", $order_id);
    mysqli_stmt_execute($delete_items_stmt);
    mysqli_stmt_close($delete_items_stmt);
    
    // Then delete the order
    $delete_sql = "DELETE FROM orders WHERE id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "i", $order_id);
    
    if (mysqli_stmt_execute($delete_stmt)) {
        $_SESSION['message'] = 'Order deleted successfully!';
        $_SESSION['msg_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Error deleting order: ' . mysqli_error($conn);
        $_SESSION['msg_type'] = 'danger';
    }
    mysqli_stmt_close($delete_stmt);
    
    header('Location: manage-orders.php');
    exit;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$order_status_filter = isset($_GET['order_status']) ? mysqli_real_escape_string($conn, $_GET['order_status']) : '';
$payment_status_filter = isset($_GET['payment_status']) ? mysqli_real_escape_string($conn, $_GET['payment_status']) : '';

// Build WHERE clause
$where_conditions = ["1=1"];

if (!empty($search)) {
    $where_conditions[] = "(o.id LIKE '%$search%' OR o.order_number LIKE '%$search%' OR u.name LIKE '%$search%' OR u.email LIKE '%$search%' OR o.phone LIKE '%$search%')";
}

if (!empty($order_status_filter)) {
    $where_conditions[] = "o.order_status = '$order_status_filter'";
}

if (!empty($payment_status_filter)) {
    $where_conditions[] = "o.payment_status = '$payment_status_filter'";
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM orders o 
              LEFT JOIN users u ON o.user_id = u.id 
              WHERE $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$count_row = mysqli_fetch_assoc($count_result);
$total_orders = $count_row['total'];
$total_pages = ceil($total_orders / $limit);

// Get orders - Using order_date for sorting
$sql = "SELECT o.*, u.name as customer_name, u.email as customer_email
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE $where_clause 
        ORDER BY o.order_date DESC 
        LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error in query: " . mysqli_error($conn) . "<br>SQL: " . $sql);
}

// Get order status counts for dashboard
$status_counts = [];
$status_sql = "SELECT order_status, COUNT(*) as count FROM orders GROUP BY order_status";
$status_result = mysqli_query($conn, $status_sql);
while ($row = mysqli_fetch_assoc($status_result)) {
    $status_counts[$row['order_status']] = $row['count'];
}

// Get payment status counts
$payment_counts = [];
$payment_sql = "SELECT payment_status, COUNT(*) as count FROM orders GROUP BY payment_status";
$payment_result = mysqli_query($conn, $payment_sql);
while ($row = mysqli_fetch_assoc($payment_result)) {
    $payment_counts[$row['payment_status']] = $row['count'];
}

// Get today's orders
$today = date('Y-m-d');
$today_sql = "SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) = '$today'";
$today_result = mysqli_query($conn, $today_sql);
$today_row = mysqli_fetch_assoc($today_result);
$today_orders = $today_row['count'] ?? 0;

mysqli_close($conn);

$page_title = 'Manage Orders';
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
                            <h6 class="card-title">Total Orders</h6>
                            <h3><?php echo $total_orders; ?></h3>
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
                            <h6 class="card-title">Today's Orders</h6>
                            <h3><?php echo $today_orders; ?></h3>
                        </div>
                        <i class="fas fa-calendar-day fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Pending Orders</h6>
                            <h3><?php echo $status_counts['pending'] ?? 0; ?></h3>
                        </div>
                        <i class="fas fa-clock fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Processing</h6>
                            <h3><?php echo $status_counts['processing'] ?? 0; ?></h3>
                        </div>
                        <i class="fas fa-spinner fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">Search Orders</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Order ID, Order #, Customer, Email, Phone" 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="col-md-3">
                    <label for="order_status" class="form-label">Order Status</label>
                    <select class="form-select" id="order_status" name="order_status">
                        <option value="">All Order Statuses</option>
                        <option value="pending" <?php echo $order_status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="processing" <?php echo $order_status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="shipped" <?php echo $order_status_filter == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="delivered" <?php echo $order_status_filter == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="cancelled" <?php echo $order_status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="payment_status" class="form-label">Payment Status</label>
                    <select class="form-select" id="payment_status" name="payment_status">
                        <option value="">All Payment Statuses</option>
                        <option value="pending" <?php echo $payment_status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="paid" <?php echo $payment_status_filter == 'paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="failed" <?php echo $payment_status_filter == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="refunded" <?php echo $payment_status_filter == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                    </select>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2 w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
                <div class="col-md-12">
                    <a href="manage-orders.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Orders List</h5>
            <a href="export-orders.php" class="btn btn-success btn-sm">
                <i class="fas fa-download"></i> Export
            </a>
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
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Order Status</th>
                            <th>Payment Status</th>
                            <th>Payment Method</th>
                            <th>Order Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($order = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><strong>#<?php echo $order['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['order_number'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($order['customer_email'] ?? ''); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($order['phone'] ?? ''); ?></small>
                                    </td>
                                    <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['order_status'] == 'delivered' ? 'success' : 
                                                ($order['order_status'] == 'cancelled' ? 'danger' : 
                                                ($order['order_status'] == 'pending' ? 'warning' : 
                                                ($order['order_status'] == 'processing' ? 'info' : 'secondary'))); 
                                        ?>">
                                            <?php echo ucfirst($order['order_status'] ?? 'pending'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['payment_status'] == 'paid' ? 'success' : 
                                                ($order['payment_status'] == 'failed' ? 'danger' : 
                                                ($order['payment_status'] == 'refunded' ? 'info' : 'warning')); 
                                        ?>">
                                            <?php echo ucfirst($order['payment_status'] ?? 'pending'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $order['payment_method'] == 'cod' ? 'info' : 'primary'; ?>">
                                            <?php echo strtoupper($order['payment_method'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <div class="btn-group-vertical btn-group-sm" role="group">
                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                               class="btn btn-info" title="View Details">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <button type="button" class="btn btn-warning" title="Update Order Status"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#statusModal<?php echo $order['id']; ?>">
                                                <i class="fas fa-truck"></i> Order
                                            </button>
                                            <button type="button" class="btn btn-primary" title="Update Payment Status"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#paymentModal<?php echo $order['id']; ?>">
                                                <i class="fas fa-credit-card"></i> Payment
                                            </button>
                                            <a href="?delete=<?php echo $order['id']; ?>" 
                                               class="btn btn-danger" 
                                               title="Delete"
                                               onclick="return confirm('Are you sure you want to delete this order? This action cannot be undone!')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No orders found</p>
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
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&order_status=<?php echo urlencode($order_status_filter); ?>&payment_status=<?php echo urlencode($payment_status_filter); ?>">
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

<!-- Order Status Update Modals -->
<?php 
// Reset result pointer to loop again for modals
if (mysqli_num_rows($result) > 0) {
    mysqli_data_seek($result, 0);
    while ($order = mysqli_fetch_assoc($result)): 
?>
<!-- Order Status Modal -->
<div class="modal fade" id="statusModal<?php echo $order['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Order Status - Order #<?php echo $order['order_number'] ?? $order['id']; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <div class="mb-3">
                        <label for="status<?php echo $order['id']; ?>" class="form-label">Order Status</label>
                        <select class="form-select" name="status" id="status<?php echo $order['id']; ?>" required>
                            <option value="pending" <?php echo $order['order_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $order['order_status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="shipped" <?php echo $order['order_status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="delivered" <?php echo $order['order_status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo $order['order_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Current Status:</strong> <?php echo ucfirst($order['order_status'] ?? 'pending'); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Payment Status Modal -->
<div class="modal fade" id="paymentModal<?php echo $order['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Payment Status - Order #<?php echo $order['order_number'] ?? $order['id']; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <div class="mb-3">
                        <label for="payment<?php echo $order['id']; ?>" class="form-label">Payment Status</label>
                        <select class="form-select" name="payment_status" id="payment<?php echo $order['id']; ?>" required>
                            <option value="pending" <?php echo $order['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo $order['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="failed" <?php echo $order['payment_status'] == 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="refunded" <?php echo $order['payment_status'] == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Current Payment Status:</strong> <?php echo ucfirst($order['payment_status'] ?? 'pending'); ?><br>
                        <strong>Payment Method:</strong> <?php echo strtoupper($order['payment_method'] ?? 'N/A'); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_payment" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php 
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
</script>

<?php include '../includes/footer.php'; ?>