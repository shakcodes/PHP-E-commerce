<?php
require_once './includes/db.php';
require_once './includes/db.php';
require_once './includes/functions.php';

$conn = connect_db();

// Get filter parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;

// Build WHERE clause for count
$where_conditions = ["1=1"];

if($category_id > 0) {
    $where_conditions[] = "category_id = $category_id";
}

if($min_price > 0) {
    $where_conditions[] = "price >= $min_price";
}

if($max_price > 0) {
    $where_conditions[] = "price <= $max_price";
}

if(!empty($search)) {
    $where_conditions[] = "(name LIKE '%$search%' OR description LIKE '%$search%')";
}

$where_clause = implode(' AND ', $where_conditions);

// Get total products count
$count_sql = "SELECT COUNT(*) as total FROM products WHERE $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $limit);

if($total_pages > 1): ?>
    <nav aria-label="Product pagination" class="mt-4">
        <ul class="pagination justify-content-center">
            <!-- Previous Button -->
            <?php if($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="javascript:void(0)" onclick="changePage(<?php echo $page - 1; ?>)">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link"><i class="fas fa-chevron-left"></i> Previous</span>
                </li>
            <?php endif; ?>
            
            <!-- Page Numbers -->
            <?php
            $start = max(1, $page - 2);
            $end = min($total_pages, $page + 2);
            
            if($start > 1) {
                echo '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="changePage(1)">1</a></li>';
                if($start > 2) {
                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
            }
            
            for($i = $start; $i <= $end; $i++): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="javascript:void(0)" onclick="changePage(<?php echo $i; ?>)">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor;
            
            if($end < $total_pages) {
                if($end < $total_pages - 1) {
                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                }
                echo '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="changePage(' . $total_pages . ')">' . $total_pages . '</a></li>';
            }
            ?>
            
            <!-- Next Button -->
            <?php if($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="javascript:void(0)" onclick="changePage(<?php echo $page + 1; ?>)">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            <?php else: ?>
                <li class="page-item disabled">
                    <span class="page-link">Next <i class="fas fa-chevron-right"></i></span>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>