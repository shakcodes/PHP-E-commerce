<?php
// admin/dashboard.php
// session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit();
// }

$page_title = 'Dashboard';

// Fetch real statistics from database using procedural MySQLi
try {
    // Establish database connection
    $conn = connect_db();
    
    // Total products
    $products_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM products");
    $products_row = mysqli_fetch_assoc($products_result);
    $total_products = $products_row['count'];
    
    // Total orders
    $orders_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders");
    $orders_row = mysqli_fetch_assoc($orders_result);
    $total_orders = $orders_row['count'];
    
    // Total customers (using your users table schema)
    $customers_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'customer'");
    $customers_row = mysqli_fetch_assoc($customers_result);
    $total_customers = $customers_row['count'] ?? 0;
    
    // Total revenue - FIXED: using order_status instead of status
    $revenue_result = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE order_status != 'cancelled'");
    $revenue_row = mysqli_fetch_assoc($revenue_result);
    $total_revenue = $revenue_row['total'] ?? 0;
    
    // Recent orders - FIXED: using order_date instead of created_at
    $recent_orders_result = mysqli_query($conn, "
        SELECT o.*, u.name as customer_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.order_date DESC 
        LIMIT 5
    ");
    $recent_orders = [];
    while ($row = mysqli_fetch_assoc($recent_orders_result)) {
        $recent_orders[] = $row;
    }
    
    // Low stock products
    $low_stock_result = mysqli_query($conn, "
        SELECT * FROM products 
        WHERE stock <= 5 AND stock > 0 
        ORDER BY stock ASC 
        LIMIT 5
    ");
    $low_stock = [];
    while ($row = mysqli_fetch_assoc($low_stock_result)) {
        $low_stock[] = $row;
    }
    
    // Get pending orders count - FIXED: using order_status instead of status
    $pending_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending'");
    $pending_row = mysqli_fetch_assoc($pending_result);
    $pending_orders = $pending_row['count'] ?? 0;
    
    // Get new customers this month - FIXED: using created_at column
    $first_day_month = date('Y-m-01');
    $new_customers_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'customer' AND created_at >= '$first_day_month'");
    $new_customers_row = mysqli_fetch_assoc($new_customers_result);
    $new_customers = $new_customers_row['count'] ?? 0;
    
    // Get monthly sales data for chart - FIXED: using order_date instead of created_at
    $monthly_sales_result = mysqli_query($conn, "
        SELECT 
            DATE_FORMAT(order_date, '%b') as month,
            SUM(total_amount) as total
        FROM orders 
        WHERE order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY MONTH(order_date)
        ORDER BY order_date ASC
    ");
    
    $chart_labels = [];
    $chart_data = [];
    while ($row = mysqli_fetch_assoc($monthly_sales_result)) {
        $chart_labels[] = $row['month'];
        $chart_data[] = $row['total'];
    }
    
    // If no data, provide default values
    if (empty($chart_labels)) {
        $chart_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
        $chart_data = [0, 0, 0, 0, 0, 0];
    }
    
    // Get category distribution
    $category_result = mysqli_query($conn, "
        SELECT c.name, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        LIMIT 4
    ");
    
    $category_labels = [];
    $category_data = [];
    while ($row = mysqli_fetch_assoc($category_result)) {
        $category_labels[] = $row['name'];
        $category_data[] = $row['product_count'];
    }
    
    // Close connection
    mysqli_close($conn);
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    // Set default values if error occurs
    $total_products = 0;
    $total_orders = 0;
    $total_customers = 0;
    $total_revenue = 0;
    $recent_orders = [];
    $low_stock = [];
    $pending_orders = 0;
    $new_customers = 0;
    $chart_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
    $chart_data = [0, 0, 0, 0, 0, 0];
    $category_labels = ['Electronics', 'Clothing', 'Books', 'Home'];
    $category_data = [0, 0, 0, 0];
}

$page_title = 'Dashboard';
include 'admin-header.php';
?>

<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Total Products</h6>
                            <h2 class="mb-0"><?php echo number_format($total_products); ?></h2>
                            <small class="text-success"><i class="fas fa-arrow-up"></i> Active products</small>
                        </div>
                        <div class="stat-icon bg-primary text-white">
                            <i class="fas fa-box fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Total Orders</h6>
                            <h2 class="mb-0"><?php echo number_format($total_orders); ?></h2>
                            <small class="text-warning"><i class="fas fa-clock"></i> <?php echo $pending_orders; ?> pending</small>
                        </div>
                        <div class="stat-icon bg-success text-white">
                            <i class="fas fa-shopping-cart fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Total Customers</h6>
                            <h2 class="mb-0"><?php echo number_format($total_customers); ?></h2>
                            <small class="text-success"><i class="fas fa-user-plus"></i> <?php echo $new_customers; ?> new</small>
                        </div>
                        <div class="stat-icon bg-warning text-white">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Revenue</h6>
                            <h2 class="mb-0">₹<?php echo number_format($total_revenue, 2); ?></h2>
                            <small class="text-info"><i class="fas fa-chart-line"></i> Total sales</small>
                        </div>
                        <div class="stat-icon bg-danger text-white">
                            <i class="fas fa-rupee-sign fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div class="row mt-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Sales Overview (Last 6 Months)</h5>
                </div>
                <div class="card-body">
                    <canvas id="salesChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Products by Category</h5>
                </div>
                <div class="card-body">
                    <canvas id="categoriesChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Orders Table -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Orders</h5>
                    <a href="manage-orders.php" class="btn btn-sm btn-primary">View All <i class="fas fa-arrow-right ms-2"></i></a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_orders)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></td>
                                    <td>₹<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['order_status'] == 'delivered' ? 'success' : 
                                                ($order['order_status'] == 'cancelled' ? 'danger' : 
                                                ($order['order_status'] == 'pending' ? 'warning' : 'info')); 
                                        ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-info" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="update-order.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-muted py-3">No recent orders found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Alert -->
    <?php if (!empty($low_stock)): ?>
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card border-warning">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alert</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($low_stock as $product): ?>
                        <div class="col-md-3 mb-3">
                            <div class="border p-3 rounded">
                                <h6><?php echo htmlspecialchars($product['name']); ?></h6>
                                <p class="text-danger mb-2">Stock: <?php echo $product['stock']; ?> left</p>
                                <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning">Restock</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <a href="add-product.php" class="btn btn-outline-primary w-100 py-3">
                                <i class="fas fa-plus-circle fa-2x mb-2"></i><br>
                                Add Product
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="manage-orders.php" class="btn btn-outline-success w-100 py-3">
                                <i class="fas fa-truck fa-2x mb-2"></i><br>
                                Process Orders
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="manage-users.php" class="btn btn-outline-warning w-100 py-3">
                                <i class="fas fa-user-cog fa-2x mb-2"></i><br>
                                Manage Users
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="reports.php" class="btn btn-outline-info w-100 py-3">
                                <i class="fas fa-chart-bar fa-2x mb-2"></i><br>
                                View Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Sales Chart
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{
            label: 'Sales (₹)',
            data: <?php echo json_encode($chart_data); ?>,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value;
                    }
                }
            }
        }
    }
});

// Categories Chart
const catCtx = document.getElementById('categoriesChart').getContext('2d');
new Chart(catCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($category_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($category_data); ?>,
            backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php
include '../includes/footer.php';
?>