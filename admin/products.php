<?php
// products.php - Full products listing with search and filters
require_once 'config.php';

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query with filters
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE 1=1";
$count_sql = "SELECT COUNT(*) FROM products p WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $count_sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($category_filter > 0) {
    $sql .= " AND p.category_id = ?";
    $count_sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($status_filter)) {
    $sql .= " AND p.status = ?";
    $count_sql .= " AND p.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// Get total count for pagination
$stmt = $pdo->prepare($count_sql);
$stmt->execute(array_slice($params, 0, count($params) - 2));
$total_products = $stmt->fetchColumn();
$total_pages = ceil($total_products / $limit);

// Get products
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for filter
$categories = getCategories($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Admin Catalog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Copy styles from index.php and add additional styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background: linear-gradient(145deg, #f6f9fc 0%, #e9f0f5 100%);
            min-height: 100vh;
            padding: 1.5rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .admin-header {
            background: #1e2b3c;
            color: white;
            padding: 1.5rem 2.5rem;
            border-radius: 2rem 2rem 0 0;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-bottom: 4px solid #3b82f6;
        }

        .admin-header i {
            font-size: 2rem;
            color: #3b82f6;
            background: rgba(255,255,255,0.1);
            padding: 0.7rem;
            border-radius: 1.2rem;
        }

        .admin-nav {
            background: white;
            padding: 1rem 2.5rem;
            display: flex;
            gap: 2rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .admin-nav a {
            text-decoration: none;
            color: #4a5568;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            transition: all 0.2s;
        }

        .admin-nav a:hover,
        .admin-nav a.active {
            background: #3b82f6;
            color: white;
        }

        .main-content {
            background: white;
            border-radius: 0 0 2rem 2rem;
            padding: 2rem;
            box-shadow: 0 20px 40px -15px rgba(0,0,0,0.2);
        }

        .filter-bar {
            background: #f7fafc;
            padding: 1.5rem;
            border-radius: 1rem;
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 0.3rem;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 0.5rem;
            font-size: 0.95rem;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            border-color: #3b82f6;
            outline: none;
        }

        .btn-filter {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.7rem 2rem;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 600;
            height: 42px;
        }

        .btn-filter:hover {
            background: #2563eb;
        }

        .btn-reset {
            background: #e2e8f0;
            color: #4a5568;
            border: none;
            padding: 0.7rem 2rem;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            height: 42px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .product-card {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 1rem;
            overflow: hidden;
            transition: all 0.2s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px -10px rgba(0,0,0,0.2);
            border-color: #3b82f6;
        }

        .product-image {
            height: 200px;
            background: #f7fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .product-image img {
            max-width: 100%;
            max-height: 180px;
            object-fit: contain;
        }

        .product-image .no-image {
            text-align: center;
            color: #a0aec0;
        }

        .product-image .no-image i {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .product-details {
            padding: 1.5rem;
            border-top: 2px solid #e2e8f0;
        }

        .product-details h3 {
            color: #1e2b3c;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .product-category {
            color: #718096;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 0.5rem;
        }

        .product-stock {
            margin-bottom: 1rem;
        }

        .product-footer {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            border-top: 1px solid #e2e8f0;
            padding-top: 1rem;
            margin-top: 1rem;
        }

        .btn-small {
            padding: 0.4rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            text-decoration: none;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .btn-view { background: #3b82f6; }
        .btn-edit { background: #f59e0b; }
        .btn-delete { background: #ef4444; }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            background: white;
            border: 1px solid #e2e8f0;
            color: #4a5568;
            text-decoration: none;
        }

        .page-link:hover,
        .page-link.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-header">
            <i class="fas fa-boxes"></i>
            <h1>Product Catalog</h1>
            <span class="badge"><i class="fas fa-shield-alt"></i> <?php echo $total_products; ?> products total</span>
        </div>

        <div class="admin-nav">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="products.php" class="active"><i class="fas fa-box"></i> Products</a>
            <a href="categories.php"><i class="fas fa-tags"></i> Categories</a>
            <a href="add_product.php"><i class="fas fa-plus-circle"></i> Add Product</a>
            <a href="add_category.php"><i class="fas fa-folder-plus"></i> Add Category</a>
        </div>

        <div class="main-content">
            <!-- Filter Bar -->
            <div class="filter-bar">
                <form method="GET" style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
                    <div class="filter-group">
                        <label>Search Products</label>
                        <input type="text" name="search" placeholder="Search by name or description..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="draft" <?php echo $status_filter == 'draft' ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>

                    <div style="display: flex; gap: 0.5rem; align-items: flex-end;">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="products.php" class="btn-reset">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>

            <!-- Products Grid -->
            <?php if (count($products) > 0): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($product['image'] && file_exists('uploads/' . $product['image'])): ?>
                                    <img src="uploads/<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-image"></i>
                                        <p>No image</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-details">
                                <h3 title="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php echo htmlspecialchars(substr($product['name'], 0, 30)) . (strlen($product['name']) > 30 ? '...' : ''); ?>
                                </h3>
                                
                                <div class="product-category">
                                    <i class="fas fa-tag"></i> 
                                    <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                </div>
                                
                                <div class="product-price">
                                    $<?php echo number_format($product['price'], 2); ?>
                                </div>
                                
                                <div class="product-stock">
                                    <span class="status-badge status-<?php echo $product['status']; ?>">
                                        <?php echo ucfirst($product['status']); ?>
                                    </span>
                                    <span style="margin-left: 0.5rem; color: #718096;">
                                        <i class="fas fa-box"></i> Stock: <?php echo $product['stock']; ?>
                                    </span>
                                </div>
                                
                                <div class="product-footer">
                                    <a href="view_product.php?id=<?php echo $product['id']; ?>" class="btn-small btn-view">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn-small btn-edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="index.php?delete=<?php echo $product['id']; ?>" 
                                       class="btn-small btn-delete"
                                       onclick="return confirm('Delete this product?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>" 
                               class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div style="text-align: center; padding: 4rem; color: #a0aec0;">
                    <i class="fas fa-box-open" style="font-size: 5rem; margin-bottom: 1rem;"></i>
                    <h3>No Products Found</h3>
                    <p>Try adjusting your filters or add a new product</p>
                    <a href="add_product.php" class="btn-filter" style="display: inline-block; margin-top: 1rem; text-decoration: none;">
                        <i class="fas fa-plus-circle"></i> Add New Product
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>