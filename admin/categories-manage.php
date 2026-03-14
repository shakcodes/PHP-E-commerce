<?php
// categories.php
// session_start(); // Uncomment this for session messages
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit();
// }

// Handle delete category
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $conn = connect_db();
    
    // Check if category has products
    $check_sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "i", $id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $check_row = mysqli_fetch_assoc($check_result);
    $product_count = $check_row['count'];
    
    if ($product_count > 0) {
        $_SESSION['message'] = 'Cannot delete category with products!';
        $_SESSION['msg_type'] = 'danger';
    } else {
        $delete_sql = "DELETE FROM categories WHERE id = ?";
        $delete_stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($delete_stmt, "i", $id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            $_SESSION['message'] = 'Category deleted successfully!';
            $_SESSION['msg_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Error deleting category: ' . mysqli_error($conn);
            $_SESSION['msg_type'] = 'danger';
        }
        mysqli_stmt_close($delete_stmt);
    }
    
    mysqli_stmt_close($check_stmt);
    mysqli_close($conn);
    
    header('Location: categories.php');
    exit;
}

// Get all categories with product count
$conn = connect_db();
$sql = "
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.name
";
$result = mysqli_query($conn, $sql);

$categories = [];
while ($row = mysqli_fetch_assoc($result)) {
    $categories[] = $row;
}

mysqli_close($conn);

// Set page title for admin-header
$page_title = 'Manage Categories';
// Include admin header
include 'admin-header.php';
?>

<!-- Main Content (without duplicate header) -->
<div class="main-content">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['msg_type']; ?>">
            <i class="fas <?php echo $_SESSION['msg_type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <?php 
                echo $_SESSION['message'];
                unset($_SESSION['message']);
                unset($_SESSION['msg_type']);
            ?>
        </div>
    <?php endif; ?>

    <div class="action-bar">
        <h2><i class="fas fa-list"></i> All Categories</h2>
        <a href="add_category.php" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Add New Category
        </a>
    </div>

    <?php if (count($categories) > 0): ?>
    <div class="categories-grid">
        <?php foreach ($categories as $category): ?>
        <div class="category-card" id="category-<?php echo $category['id']; ?>">
            <div class="category-header">
                <h3>
                    <i class="fas fa-folder" style="color: #10b981;"></i>
                    <?php echo htmlspecialchars($category['name']); ?>
                </h3>
            </div>
            
            <div class="category-description">
                <?php echo htmlspecialchars($category['description'] ?? 'No description'); ?>
            </div>

            <div class="category-stats">
                <div class="stat">
                    <i class="fas fa-box"></i>
                    <span><?php echo $category['product_count']; ?> products</span>
                </div>
                <div class="stat">
                    <i class="fas fa-calendar"></i>
                    <span><?php echo isset($category['created_at']) ? date('M d, Y', strtotime($category['created_at'])) : 'N/A'; ?></span>
                </div>
            </div>

            <div class="category-actions">
                <a href="edit_category.php?id=<?php echo $category['id']; ?>" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <?php if ($category['product_count'] == 0): ?>
                <a href="?delete=<?php echo $category['id']; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Are you sure you want to delete this category? This action cannot be undone.')">
                    <i class="fas fa-trash"></i> Delete
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-folder-open"></i>
        <h3>No Categories Found</h3>
        <p>Get started by creating your first category to organize your products</p>
        <a href="add_category.php" class="btn btn-primary" style="margin-top: 1rem;">
            <i class="fas fa-plus-circle"></i> Add Category
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- Optional: Add custom styles to complement admin-header -->
<style>
    /* Additional styles specific to categories page */
    .main-content {
        background: white;
        border-radius: 1rem;
        padding: 2rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        margin-top: 1.5rem;
    }

    .action-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .action-bar h2 {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #1e2b3c;
        font-size: 1.5rem;
    }

    .categories-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
    }

    .category-card {
        background: #f7fafc;
        border-radius: 1rem;
        padding: 1.5rem;
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
        display: flex;
        flex-direction: column;
    }

    .category-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px -10px rgba(0,0,0,0.2);
        border-color: #10b981;
    }

    .category-header h3 {
        color: #1e2b3c;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .category-description {
        color: #718096;
        font-size: 0.9rem;
        margin: 1rem 0;
        line-height: 1.5;
        flex-grow: 1;
    }

    .category-stats {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid #e2e8f0;
        padding-top: 1rem;
        margin-bottom: 1rem;
    }

    .stat {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #4a5568;
        font-size: 0.9rem;
    }

    .category-actions {
        display: flex;
        gap: 0.5rem;
        justify-content: flex-end;
        margin-top: auto;
    }

    .btn-warning {
        background: #f59e0b;
        color: white;
        padding: 0.4rem 1rem;
        font-size: 0.85rem;
        border-radius: 2rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        transition: all 0.2s;
    }

    .btn-warning:hover {
        background: #d97706;
        transform: translateY(-2px);
    }

    .btn-danger {
        background: #ef4444;
        color: white;
        padding: 0.4rem 1rem;
        font-size: 0.85rem;
        border-radius: 2rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        transition: all 0.2s;
    }

    .btn-danger:hover {
        background: #dc2626;
        transform: translateY(-2px);
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #a0aec0;
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
        .action-bar {
            flex-direction: column;
            align-items: stretch;
        }
        
        .btn-primary {
            text-align: center;
            justify-content: center;
        }
    }
</style>

<script>
    // Enhance delete confirmation
    document.querySelectorAll('.btn-danger').forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this category? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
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

<?php
// Include footer if you have one
// include '../includes/footer.php';
?>