<?php
require_once './includes/config.php';
require_once './includes/db.php';
require_once './includes/functions.php';

$conn = connect_db();

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12; // Products per page
$offset = ($page - 1) * $limit;

// Get filter parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build WHERE clause
$where_conditions = ["1=1"];

if($category_id > 0) {
    $where_conditions[] = "p.category_id = $category_id";
}

if($min_price > 0) {
    $where_conditions[] = "p.price >= $min_price";
}

if($max_price > 0) {
    $where_conditions[] = "p.price <= $max_price";
}

if(!empty($search)) {
    $where_conditions[] = "(p.name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

$where_clause = implode(' AND ', $where_conditions);

// Build ORDER BY clause
switch($sort) {
    case 'price_low':
        $order_by = "p.price ASC";
        break;
    case 'price_high':
        $order_by = "p.price DESC";
        break;
    case 'name_asc':
        $order_by = "p.name ASC";
        break;
    case 'name_desc':
        $order_by = "p.name DESC";
        break;
    case 'newest':
    default:
        $order_by = "p.id DESC";
        break;
}

// Get total products count
$count_sql = "SELECT COUNT(*) as total FROM products p WHERE $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $limit);

// Get products
$sql = "SELECT p.*, c.name as category_name,
        (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count,
        (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as avg_rating
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE $where_clause 
        ORDER BY $order_by 
        LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);
$products = [];
while($row = mysqli_fetch_assoc($result)) {
    $products[] = $row;
}

// Get all categories for filter
$categories_sql = "SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count 
                   FROM categories c 
                   ORDER BY c.name";
$categories_result = mysqli_query($conn, $categories_sql);
$categories = [];
while($row = mysqli_fetch_assoc($categories_result)) {
    $categories[] = $row;
}

// Get price range for filter
$price_range_sql = "SELECT MIN(price) as min_price, MAX(price) as max_price FROM products";
$price_range_result = mysqli_query($conn, $price_range_sql);
$price_range = mysqli_fetch_assoc($price_range_result);

$page_title = 'Products';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .product-card {
            transition: all 0.3s ease;
            height: 100%;
            border: 1px solid #dee2e6;
            overflow: hidden;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important;
            border-color: #0d6efd;
        }
        
        .product-image {
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.05);
        }
        
        .product-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 1;
        }
        
        .filter-sidebar {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            position: sticky;
            top: 20px;
        }
        
        .filter-section {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .category-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .category-list li {
            margin-bottom: 8px;
        }
        
        .category-list a {
            color: #495057;
            text-decoration: none;
            display: block;
            padding: 5px 10px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .category-list a:hover {
            background: #e9ecef;
            color: #0d6efd;
        }
        
        .category-list a.active {
            background: #0d6efd;
            color: white;
        }
        
        .rating-stars {
            color: #ffc107;
        }
        
        .pagination {
            justify-content: center;
            margin-top: 30px;
        }
        
        .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        
        .sort-select {
            width: 200px;
            display: inline-block;
        }
        
        .no-products {
            text-align: center;
            padding: 50px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .no-products i {
            font-size: 60px;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        
        .btn-add-to-cart {
            position: relative;
        }
        
        .btn-add-to-cart.loading {
            pointer-events: none;
            opacity: 0.7;
        }
        
        .cart-feedback {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
        }
    </style>
</head>

<body>

    <?php include './includes/header.php'; ?>

    <!-- Cart Feedback Container -->
    <div id="cartFeedback" class="cart-feedback"></div>

    <!-- Page Header -->
    <div class="bg-light py-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-0">Products</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Products</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-5">
        <div class="row">
            
            <!-- Sidebar Filters -->
            <div class="col-lg-3 mb-4">
                <div class="filter-sidebar">
                    <h5 class="mb-3">Filters</h5>
                    
                    <!-- Search Filter - FIXED: Prevent form submission reload -->
                    <div class="filter-section">
                        <h6 class="mb-3">Search</h6>
                        <form id="searchForm" onsubmit="return false;">
                            <div class="input-group">
                                <input type="text" id="searchInput" class="form-control" 
                                       placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-primary" type="button" onclick="applyFilters()">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Categories Filter - FIXED: AJAX links -->
                    <div class="filter-section">
                        <h6 class="mb-3">Categories</h6>
                        <ul class="category-list">
                            <li>
                                <a href="javascript:void(0)" onclick="setCategory(0)" 
                                   class="<?php echo $category_id == 0 ? 'active' : ''; ?>">
                                    All Categories
                                </a>
                            </li>
                            <?php foreach($categories as $cat): ?>
                                <li>
                                    <a href="javascript:void(0)" onclick="setCategory(<?php echo $cat['id']; ?>)" 
                                       class="<?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                                        <?php echo $cat['name']; ?> 
                                        <span class="badge bg-secondary float-end"><?php echo $cat['product_count']; ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <!-- Price Range Filter - FIXED: AJAX form -->
                    <div class="filter-section">
                        <h6 class="mb-3">Price Range</h6>
                        <form id="priceFilterForm" onsubmit="return false;">
                            <div class="mb-3">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label">Min</label>
                                        <input type="number" id="minPrice" class="form-control" 
                                               value="<?php echo $min_price ?: ''; ?>" 
                                               placeholder="<?php echo floor($price_range['min_price']); ?>"
                                               min="0" step="0.01">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Max</label>
                                        <input type="number" id="maxPrice" class="form-control" 
                                               value="<?php echo $max_price ?: ''; ?>" 
                                               placeholder="<?php echo ceil($price_range['max_price']); ?>"
                                               min="0" step="0.01">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="button" class="btn btn-primary w-100" onclick="applyPriceFilter()">
                                Apply Price Filter
                            </button>
                        </form>
                    </div>
                    
                    <!-- Clear Filters -->
                    <a href="javascript:void(0)" onclick="clearAllFilters()" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Clear All Filters
                    </a>
                </div>
            </div>
            
            <!-- Products Grid -->
            <div class="col-lg-9">
                
                <!-- Active Filters Display -->
                <div id="activeFiltersContainer"></div>
                
                <!-- Sort and View Options - FIXED: AJAX select -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                        <label class="me-2">Sort by:</label>
                        <select class="form-select sort-select" id="sortSelect" onchange="applySort(this.value)">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                            <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                        </select>
                    </div>
                    
                    <div>
                        <span class="text-muted">
                            Page <span id="currentPage"><?php echo $page; ?></span> of <span id="totalPages"><?php echo $total_pages; ?></span>
                        </span>
                    </div>
                </div>
                
                <!-- Products Grid Container -->
                <div id="productsGridContainer">
                    <?php include './ajax/products-grid.php'; ?>
                </div>
                
                <!-- Pagination Container -->
                <div id="paginationContainer">
                    <?php include './ajax/load-pagination.php'; ?>
                </div>
                
            </div>
        </div>
    </div>

    <?php include './includes/footer.php'; ?>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Current filter state
        let currentFilters = {
            category: <?php echo $category_id; ?>,
            min_price: <?php echo $min_price; ?>,
            max_price: <?php echo $max_price; ?>,
            sort: '<?php echo $sort; ?>',
            search: '<?php echo addslashes($search); ?>',
            page: <?php echo $page; ?>
        };
        
        // Load products with AJAX
        function loadProducts() {
            const productsGrid = document.getElementById('productsGridContainer');
            const paginationDiv = document.getElementById('paginationContainer');
            
            // Show loading
            productsGrid.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            
            // Build query string
            const params = new URLSearchParams(currentFilters);
            
            fetch('./ajax/load-products.php?' + params.toString())
                .then(response => response.text())
                .then(html => {
                    productsGrid.innerHTML = html;
                })
                .catch(error => {
                    console.error('Error:', error);
                    productsGrid.innerHTML = '<div class="alert alert-danger">Error loading products</div>';
                });
            
            // Load pagination
            fetch('ajax/load-pagination.php?' + params.toString())
                .then(response => response.text())
                .then(html => {
                    paginationDiv.innerHTML = html;
                });
            
            // Update URL without reload
            const url = new URL(window.location);
            url.search = params.toString();
            window.history.pushState({}, '', url);
            
            // Update active filters display
            updateActiveFilters();
        }
        
        // Set category filter
        function setCategory(categoryId) {
            currentFilters.category = categoryId;
            currentFilters.page = 1;
            loadProducts();
        }
        
        // Apply search filter
        function applyFilters() {
            const searchInput = document.getElementById('searchInput');
            currentFilters.search = searchInput.value;
            currentFilters.page = 1;
            loadProducts();
        }
        
        // Apply price filter
        function applyPriceFilter() {
            const minPrice = document.getElementById('minPrice');
            const maxPrice = document.getElementById('maxPrice');
            
            const min = parseFloat(minPrice.value) || 0;
            const max = parseFloat(maxPrice.value) || 0;
            
            if(min > 0 && max > 0 && min > max) {
                alert('Minimum price cannot be greater than maximum price');
                return;
            }
            
            currentFilters.min_price = min;
            currentFilters.max_price = max;
            currentFilters.page = 1;
            loadProducts();
        }
        
        // Apply sort
        function applySort(sortValue) {
            currentFilters.sort = sortValue;
            currentFilters.page = 1;
            loadProducts();
        }
        
        // Change page
        function changePage(page) {
            if(page < 1 || page > <?php echo $total_pages; ?>) return;
            currentFilters.page = page;
            loadProducts();
        }
        
        // Clear all filters
        function clearAllFilters() {
            currentFilters = {
                category: 0,
                min_price: 0,
                max_price: 0,
                sort: 'newest',
                search: '',
                page: 1
            };
            
            // Update input fields
            document.getElementById('searchInput').value = '';
            document.getElementById('minPrice').value = '';
            document.getElementById('maxPrice').value = '';
            document.getElementById('sortSelect').value = 'newest';
            
            loadProducts();
        }
        
        // Update active filters display
        function updateActiveFilters() {
            const container = document.getElementById('activeFiltersContainer');
            let html = '';
            
            if(currentFilters.search || currentFilters.category > 0 || currentFilters.min_price > 0 || currentFilters.max_price > 0) {
                html = '<div class="active-filters"><strong class="me-2">Active Filters:</strong>';
                
                if(currentFilters.search) {
                    html += `<span class="filter-tag">Search: "${currentFilters.search}" <i class="fas fa-times" onclick="clearSearch()"></i></span>`;
                }
                
                if(currentFilters.category > 0) {
                    html += `<span class="filter-tag">Category: <?php 
                        foreach($categories as $cat) {
                            if($cat['id'] == $category_id) echo $cat['name'];
                        }
                    ?> <i class="fas fa-times" onclick="setCategory(0)"></i></span>`;
                }
                
                if(currentFilters.min_price > 0 || currentFilters.max_price > 0) {
                    html += '<span class="filter-tag">Price: ';
                    if(currentFilters.min_price > 0 && currentFilters.max_price > 0) {
                        html += `$${currentFilters.min_price} - $${currentFilters.max_price}`;
                    } else if(currentFilters.min_price > 0) {
                        html += `Min $${currentFilters.min_price}`;
                    } else if(currentFilters.max_price > 0) {
                        html += `Max $${currentFilters.max_price}`;
                    }
                    html += ` <i class="fas fa-times" onclick="clearPrice()"></i></span>`;
                }
                
                html += '</div>';
            }
            
            container.innerHTML = html;
        }
        
        // Clear search
        function clearSearch() {
            currentFilters.search = '';
            document.getElementById('searchInput').value = '';
            currentFilters.page = 1;
            loadProducts();
        }
        
        // Clear price
        function clearPrice() {
            currentFilters.min_price = 0;
            currentFilters.max_price = 0;
            document.getElementById('minPrice').value = '';
            document.getElementById('maxPrice').value = '';
            currentFilters.page = 1;
            loadProducts();
        }
        
        // Show feedback message
        function showFeedback(message, type = 'success') {
            const feedbackDiv = document.getElementById('cartFeedback');
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            
            feedbackDiv.innerHTML = `
                <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            setTimeout(() => {
                const alert = feedbackDiv.querySelector('.alert');
                if(alert) {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        feedbackDiv.innerHTML = '';
                    }, 500);
                }
            }, 3000);
        }
        
        // Update cart count
        function updateCartCount(count) {
            const cartBadge = document.querySelector('.badge.bg-danger');
            if(cartBadge) {
                cartBadge.textContent = count;
                cartBadge.style.display = count > 0 ? 'inline' : 'none';
            }
        }
        
        // Add to cart function
        function addToCart(productId, button) {
            button.disabled = true;
            button.classList.add('loading');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Adding...';
            
            fetch('ajax/add-to-cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId + '&quantity=1'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showFeedback('Product added to cart!', 'success');
                    updateCartCount(data.cart_count);
                } else {
                    showFeedback(data.message || 'Failed to add product', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showFeedback('Failed to add product', 'error');
            })
            .finally(() => {
                button.disabled = false;
                button.classList.remove('loading');
                button.innerHTML = originalText;
            });
        }
    </script>
    
</body>
</html>