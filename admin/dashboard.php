<?php
// admin/dashboard.php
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
    
    // Total customers (assuming role column exists)
    $customers_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'customer'");
    $customers_row = mysqli_fetch_assoc($customers_result);
    $total_customers = $customers_row['count'] ?? 0;
    
    // Total revenue
    $revenue_result = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'");
    $revenue_row = mysqli_fetch_assoc($revenue_result);
    $total_revenue = $revenue_row['total'] ?? 0;
    
    // Recent orders
    $recent_orders_result = mysqli_query($conn, "
        SELECT o.*, u.name as customer_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC 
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
    
    // Get pending orders count for the stat card
    $pending_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
    $pending_row = mysqli_fetch_assoc($pending_result);
    $pending_orders = $pending_row['count'];
    
    // Get new customers this month
    $first_day_month = date('Y-m-01');
    $new_customers_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'customer' AND created_at >= '$first_day_month'");
    $new_customers_row = mysqli_fetch_assoc($new_customers_result);
    $new_customers = $new_customers_row['count'];
    
    // Get monthly sales data for chart
    $monthly_sales_result = mysqli_query($conn, "
        SELECT 
            DATE_FORMAT(created_at, '%b') as month,
            SUM(total_amount) as total
        FROM orders 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY MONTH(created_at)
        ORDER BY created_at ASC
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

include 'admin-header.php';
?>

<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Products</h3>
                <div class="stat-number"><?php echo number_format($total_products); ?></div>
                <small class="stat-change positive">
                    <i class="fas fa-arrow-up"></i> Active products
                </small>
            </div>
            <div class="stat-icon primary">
                <i class="fas fa-box"></i>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Orders</h3>
                <div class="stat-number"><?php echo number_format($total_orders); ?></div>
                <small class="stat-change">
                    <i class="fas fa-clock"></i> <?php echo $pending_orders; ?> pending
                </small>
            </div>
            <div class="stat-icon success">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Customers</h3>
                <div class="stat-number"><?php echo number_format($total_customers); ?></div>
                <small class="stat-change positive">
                    <i class="fas fa-user-plus"></i> <?php echo $new_customers; ?> new this month
                </small>
            </div>
            <div class="stat-icon warning">
                <i class="fas fa-users"></i>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <h3>Revenue</h3>
                <div class="stat-number">$<?php echo number_format($total_revenue, 2); ?></div>
                <small class="stat-change positive">
                    <i class="fas fa-chart-line"></i> Total sales
                </small>
            </div>
            <div class="stat-icon danger">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div class="charts-row">
        <div class="chart-card">
            <div class="card-header">
                <h3>Sales Overview (Last 6 Months)</h3>
                <div class="card-actions">
                    <select id="salesPeriod" class="period-select">
                        <option value="6">Last 6 months</option>
                        <option value="12">Last 12 months</option>
                        <option value="30">This year</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
        
        <div class="chart-card">
            <div class="card-header">
                <h3>Products by Category</h3>
            </div>
            <div class="card-body">
                <canvas id="categoriesChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Recent Orders Table -->
    <div class="recent-orders-card">
        <div class="card-header">
            <h3>Recent Orders</h3>
            <a href="manage-orders.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="card-body">
            <?php if (!empty($recent_orders)): ?>
            <div class="table-responsive">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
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
                            <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                            <td>
                                <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-action" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="update-order.php?id=<?php echo $order['id']; ?>" class="btn-action" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="no-data">No recent orders found.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Low Stock Alert -->
    <?php if (!empty($low_stock)): ?>
    <div class="alert-card warning">
        <div class="card-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Low Stock Alert</h3>
        </div>
        <div class="card-body">
            <div class="stock-grid">
                <?php foreach ($low_stock as $product): ?>
                <div class="stock-item">
                    <div class="product-info">
                        <span class="product-name"><?php echo htmlspecialchars($product['name']); ?></span>
                        <span class="stock-count">Stock: <?php echo $product['stock']; ?></span>
                    </div>
                    <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn-small">Restock</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Quick Actions -->
    <div class="quick-actions">
        <h3>Quick Actions</h3>
        <div class="action-buttons">
            <a href="add-product.php" class="action-btn">
                <i class="fas fa-plus-circle"></i>
                <span>Add Product</span>
            </a>
            <a href="manage-orders.php" class="action-btn">
                <i class="fas fa-truck"></i>
                <span>Process Orders</span>
            </a>
            <a href="manage-users.php" class="action-btn">
                <i class="fas fa-user-cog"></i>
                <span>Manage Users</span>
            </a>
            <a href="reports.php" class="action-btn">
                <i class="fas fa-chart-bar"></i>
                <span>View Reports</span>
            </a>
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
            label: 'Sales ($)',
            data: <?php echo json_encode($chart_data); ?>,
            borderColor: '#4CAF50',
            backgroundColor: 'rgba(76, 175, 80, 0.1)',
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
                        return '$' + value;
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
            backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0']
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

// Period selector functionality (if you want to implement AJAX)
document.getElementById('salesPeriod')?.addEventListener('change', function() {
    // You can implement AJAX to fetch different time periods
    console.log('Selected period:', this.value);
});
</script>

<?php
include '../includes/footer.php';
?>