<?php
// edit_category.php
// session_start(); // Uncomment this for session messages
require_once '../includes/db.php';
require_once '../includes/functions.php'; // Make sure this contains sanitize() function

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit();
// }

// Check if ID parameter exists and is valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = 'Invalid category ID!';
    $_SESSION['msg_type'] = 'danger';
    header('Location: categories.php');
    exit;
}

$conn = connect_db();
$id = (int)$_GET['id']; // Cast to integer for security

// Fetch category data
$sql = "SELECT * FROM categories WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$category = mysqli_fetch_assoc($result);

// Check if category exists
if (!$category) {
    $_SESSION['message'] = 'Category not found!';
    $_SESSION['msg_type'] = 'danger';
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header('Location: categories.php');
    exit;
}
mysqli_stmt_close($stmt);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs (make sure sanitize() exists in functions.php)
    $name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
    $description = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Category name is required";
    } elseif (strlen($name) < 2) {
        $errors[] = "Category name must be at least 2 characters";
    } elseif (strlen($name) > 100) {
        $errors[] = "Category name must be less than 100 characters";
    }
    
    if (strlen($description) > 500) {
        $errors[] = "Description must be less than 500 characters";
    }
    
    if (empty($errors)) {
        // Check if another category already has this name (excluding current category)
        $check_sql = "SELECT id FROM categories WHERE name = ? AND id != ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "si", $name, $id);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);
        
        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $_SESSION['message'] = 'Error: Category name already exists!';
            $_SESSION['msg_type'] = 'danger';
        } else {
            // Update category
            $update_sql = "UPDATE categories SET name = ?, description = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "ssi", $name, $description, $id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                $_SESSION['message'] = 'Category updated successfully!';
                $_SESSION['msg_type'] = 'success';
                mysqli_stmt_close($update_stmt);
                mysqli_stmt_close($check_stmt);
                mysqli_close($conn);
                header('Location: categories-manage.php');
                exit;
            } else {
                $_SESSION['message'] = 'Error updating category: ' . mysqli_error($conn);
                $_SESSION['msg_type'] = 'danger';
            }
            mysqli_stmt_close($update_stmt);
        }
        mysqli_stmt_close($check_stmt);
    } else {
        $_SESSION['message'] = implode('<br>', $errors);
        $_SESSION['msg_type'] = 'danger';
    }
}

// Close connection
mysqli_close($conn);

// Set page title for admin header
$page_title = 'Edit Category';
include 'admin-header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="admin-card">
                <div class="admin-header">
                    <i class="fas fa-edit"></i>
                    <h1>Edit Category</h1>
                    <span class="badge"><i class="fas fa-shield-alt"></i> ID: <?php echo $category['id']; ?></span>
                </div>

                <div class="form-container">
                    <?php if (isset($_SESSION['message'])): ?>
                        <div class="message <?php echo $_SESSION['msg_type']; ?>">
                            <i class="fas <?php echo $_SESSION['msg_type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                            <?php 
                                echo $_SESSION['message'];
                                unset($_SESSION['message']);
                                unset($_SESSION['msg_type']);
                            ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="input-field">
                            <label class="required-dot">Category Name</label>
                            <input type="text" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>" 
                                   maxlength="100"
                                   required>
                            <div class="character-count">
                                <span id="nameCount"><?php echo strlen($category['name'] ?? ''); ?></span>/100
                            </div>
                        </div>

                        <div class="input-field">
                            <label>Description</label>
                            <textarea name="description" 
                                      maxlength="500"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                            <div class="character-count">
                                <span id="descCount"><?php echo strlen($category['description'] ?? ''); ?></span>/500
                            </div>
                        </div>

                        <!-- Meta Information -->
                        <div class="meta-info">
                            <p><i class="fas fa-clock"></i> Created: <?php echo isset($category['created_at']) ? date('F j, Y', strtotime($category['created_at'])) : 'N/A'; ?></p>
                        </div>

                        <div class="action-buttons">
                            <a href="categories.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danger Zone (Delete option) -->
            <div class="card mt-4 border-danger">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6>Delete this category</h6>
                            <p class="text-muted mb-0">Once you delete a category, you cannot recover it. Make sure there are no products in this category.</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="categories.php?delete=<?php echo $category['id']; ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Are you sure you want to delete this category?\n\nCategory: <?php echo htmlspecialchars($category['name']); ?>\nThis action cannot be undone!')">
                                <i class="fas fa-trash"></i> Delete Category
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .admin-card {
        max-width: 700px;
        width: 100%;
        background: white;
        border-radius: 2.5rem;
        box-shadow: 0 25px 50px -12px rgba(0,0,0,0.3);
        overflow: hidden;
        margin: 0 auto;
    }

    .admin-header {
        background: #1e2b3c;
        color: white;
        padding: 1.5rem 2.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        border-bottom: 4px solid #f59e0b;
    }

    .admin-header i {
        font-size: 2rem;
        color: #f59e0b;
        background: rgba(255,255,255,0.1);
        padding: 0.7rem;
        border-radius: 1.2rem;
    }

    .admin-header .badge {
        margin-left: auto;
        background: #2d3b4e;
        padding: 0.5rem 1.2rem;
        border-radius: 40px;
        font-size: 0.9rem;
        border: 1px solid #4f6f8f;
    }

    .form-container {
        padding: 2.5rem;
    }

    .input-field {
        margin-bottom: 1.5rem;
    }

    .input-field label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #2c3e4f;
    }

    .input-field input,
    .input-field textarea {
        width: 100%;
        padding: 0.8rem 1.2rem;
        border: 2px solid #e2e8f0;
        border-radius: 1rem;
        font-size: 1rem;
        transition: all 0.2s;
    }

    .input-field input:focus,
    .input-field textarea:focus {
        border-color: #f59e0b;
        outline: none;
        box-shadow: 0 0 0 3px rgba(245,158,11,0.1);
    }

    .input-field textarea {
        resize: vertical;
        min-height: 120px;
    }

    .action-buttons {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 2rem;
    }

    .btn {
        padding: 0.8rem 2rem;
        border-radius: 2rem;
        border: none;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-primary {
        background: #f59e0b;
        color: white;
    }

    .btn-primary:hover {
        background: #d97706;
        transform: translateY(-2px);
        box-shadow: 0 10px 20px -5px #f59e0b;
    }

    .btn-secondary {
        background: #e2e8f0;
        color: #4a5568;
    }

    .btn-secondary:hover {
        background: #cbd5e0;
    }

    .btn-danger {
        background: #ef4444;
        color: white;
    }

    .btn-danger:hover {
        background: #dc2626;
    }

    .required-dot:after {
        content: "*";
        color: #ef4444;
        margin-left: 4px;
    }

    .message {
        padding: 1rem;
        border-radius: 1rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .message.success {
        background: #c6f6d5;
        color: #22543d;
        border: 1px solid #9ae6b4;
    }

    .message.danger {
        background: #fed7d7;
        color: #742a2a;
        border: 1px solid #feb2b2;
    }

    .message i {
        font-size: 1.2rem;
    }

    .character-count {
        font-size: 0.8rem;
        color: #666;
        margin-top: 0.3rem;
        text-align: right;
    }

    .meta-info {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 1rem;
        margin: 1.5rem 0;
        color: #4a5568;
        font-size: 0.9rem;
    }

    .meta-info i {
        color: #f59e0b;
        margin-right: 0.5rem;
    }

    .card {
        border-radius: 1rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .card-header {
        border-radius: 1rem 1rem 0 0 !important;
    }

    @media (max-width: 768px) {
        .action-buttons {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
            justify-content: center;
        }
        
        .row.align-items-center {
            flex-direction: column;
            text-align: center;
        }
        
        .text-end {
            text-align: center !important;
            margin-top: 1rem;
        }
    }
</style>

<script>
    // Character counter for name field
    const nameInput = document.querySelector('input[name="name"]');
    const nameCount = document.getElementById('nameCount');
    
    if (nameInput) {
        nameInput.addEventListener('input', function() {
            nameCount.textContent = this.value.length;
        });
    }
    
    // Character counter for description field
    const descInput = document.querySelector('textarea[name="description"]');
    const descCount = document.getElementById('descCount');
    
    if (descInput) {
        descInput.addEventListener('input', function() {
            descCount.textContent = this.value.length;
        });
    }
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.message');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
</script>

<?php include '../includes/footer.php'; ?>