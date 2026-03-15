<?php
// edit-product.php
// session_start(); // Enable session for messages
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
// if (!isAdminLoggedIn()) {
//     header('Location: login.php');
//     exit;
// }

// Check if ID parameter exists and is valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = 'Invalid product ID!';
    $_SESSION['msg_type'] = 'danger';
    header('Location: manage-products.php');
    exit;
}

$id = (int)$_GET['id']; // Cast to integer for security

// Establish database connection
$conn = connect_db();

// Get product details
$sql = "SELECT * FROM products WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

// Check if product exists
if (!$product) {
    $_SESSION['message'] = 'Product not found!';
    $_SESSION['msg_type'] = 'danger';
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header('Location: manage-products.php');
    exit;
}
mysqli_stmt_close($stmt);

// Get all categories for dropdown
$categories = [];
$cat_sql = "SELECT * FROM categories ORDER BY name";
$cat_result = mysqli_query($conn, $cat_sql);
while ($row = mysqli_fetch_assoc($cat_result)) {
    $categories[] = $row;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $name = isset($_POST['name']) ? mysqli_real_escape_string($conn, trim($_POST['name'])) : '';
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $description = isset($_POST['description']) ? mysqli_real_escape_string($conn, trim($_POST['description'])) : '';
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    $status = isset($_POST['status']) ? mysqli_real_escape_string($conn, $_POST['status']) : 'draft';
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Product name is required";
    }
    
    if ($price <= 0) {
        $errors[] = "Price must be greater than 0";
    }
    
    if ($stock < 0) {
        $errors[] = "Stock cannot be negative";
    }
    
    // Handle image upload
    $image = $product['image']; // Keep old image by default
    
    // Debug: Log file upload information
    error_log("FILES array: " . print_r($_FILES, true));
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        // File was uploaded successfully
        $upload_result = uploadImage($_FILES['image'], 'product');
        
        error_log("Upload result: " . print_r($upload_result, true));
        
        if ($upload_result['success']) {
            // Delete old image if it exists
            if (!empty($product['image'])) {
                $old_image_path = dirname(__DIR__) . '/assets/images/products/' . $product['image'];
                if (file_exists($old_image_path)) {
                    unlink($old_image_path);
                    error_log("Old image deleted: " . $old_image_path);
                }
            }
            // Set new image filename
            $image = $upload_result['filename'];
            error_log("New image set to: " . $image);
        } else {
            $errors[] = $upload_result['message'];
            error_log("Upload error: " . $upload_result['message']);
        }
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {
        // There was an upload error other than no file
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        ];
        
        $error_code = $_FILES['image']['error'];
        $error_message = isset($upload_errors[$error_code]) ? $upload_errors[$error_code] : 'Unknown upload error';
        $errors[] = "Upload error: " . $error_message;
        error_log("Upload error code: " . $error_code . " - " . $error_message);
    }
    
    // Update database if no errors
    if (empty($errors)) {
        // Prepare update query
        $update_sql = "UPDATE products SET 
                       category_id = ?, 
                       name = ?, 
                       description = ?, 
                       price = ?, 
                       image = ?, 
                       stock = ?, 
                       status = ? 
                       WHERE id = ?";
        
        $update_stmt = mysqli_prepare($conn, $update_sql);
        
        if (!$update_stmt) {
            $errors[] = "Database error: " . mysqli_error($conn);
        } else {
            // Bind parameters
            mysqli_stmt_bind_param($update_stmt, "issdsisi", 
                $category_id, $name, $description, $price, $image, $stock, $status, $id
            );
            
            if (mysqli_stmt_execute($update_stmt)) {
                $_SESSION['message'] = 'Product updated successfully!';
                $_SESSION['msg_type'] = 'success';
                mysqli_stmt_close($update_stmt);
                mysqli_close($conn);
                header('Location: manage-products.php');
                exit;
            } else {
                $errors[] = 'Error updating product: ' . mysqli_error($conn);
                error_log("Update error: " . mysqli_error($conn));
            }
            mysqli_stmt_close($update_stmt);
        }
    }
    
    // If there are errors, store them in session
    if (!empty($errors)) {
        $_SESSION['message'] = implode('<br>', $errors);
        $_SESSION['msg_type'] = 'danger';
    }
}

// Close connection
mysqli_close($conn);

// Set page title for admin header
$page_title = 'Edit Product - ' . htmlspecialchars($product['name']);
include 'admin-header.php';
?>

<div class="container-fluid">
    <!-- Breadcrumb -->
    <!-- <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="manage-products.php">Products</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit Product</li>
        </ol>
    </nav> -->

    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="admin-card">
                <div class="admin-header">
                    <i class="fas fa-edit"></i>
                    <h1>Edit Product</h1>
                    <span class="badge"><i class="fas fa-shield-alt"></i> ID: <?php echo $product['id']; ?></span>
                </div>

                <div class="form-container">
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

                    <form method="POST" enctype="multipart/form-data">
                        <div class="section-title">
                            <i class="fas fa-tag"></i>
                            <span>Basic Information</span>
                        </div>

                        <div class="grid-2">
                            <div class="input-field">
                                <label><i class="fas fa-font"></i> Product name <span class="required-dot"></span></label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required maxlength="255">
                            </div>
                            <div class="input-field">
                                <label><i class="fas fa-layer-group"></i> Category</label>
                                <select name="category_id">
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                            <?php echo ($category['id'] == $product['category_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="grid-2">
                            <div class="input-field">
                                <label><i class="fas fa-dollar-sign"></i> Price <span class="required-dot"></span></label>
                                <input type="number" step="0.01" min="0.01" name="price" value="<?php echo $product['price']; ?>" required>
                            </div>
                            <div class="input-field">
                                <label><i class="fas fa-cubes"></i> Stock Quantity</label>
                                <input type="number" min="0" name="stock" value="<?php echo $product['stock']; ?>">
                            </div>
                        </div>

                        <div class="section-title">
                            <i class="fas fa-image"></i>
                            <span>Description & Image</span>
                        </div>

                        <div class="input-field">
                            <label><i class="fas fa-align-left"></i> Description</label>
                            <textarea name="description" maxlength="1000"><?php echo htmlspecialchars($product['description']); ?></textarea>
                            <small style="color: #718096;">Maximum 1000 characters</small>
                        </div>

                        <?php 
                        // Define image paths
                        $base_path = dirname(__DIR__);
                        $image_base = $base_path . '/assets/images/products/';
                        $image_url = '/ecommerce/assets/images/products/'; // Adjust this if your project path is different
                        
                        if (!empty($product['image']) && file_exists($image_base . $product['image'])): 
                        ?>
                        <div class="current-image">
                            <img src="<?php echo $image_url . $product['image']; ?>" alt="Current product image">
                            <div>
                                <p><strong>Current image:</strong> <?php echo $product['image']; ?></p>
                                <p style="color: #666; font-size: 0.9rem;">
                                    <i class="fas fa-info-circle"></i> 
                                    Upload a new image to replace the current one
                                </p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="upload-area">
                            <div class="image-zone" onclick="document.getElementById('fileInput').click();">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload new product image</p>
                                <small>JPG, JPEG, PNG, WEBP, GIF up to 2 MB</small>
                                <input type="file" id="fileInput" name="image" accept="image/*" style="display: none;" onchange="previewImage(this)">
                            </div>
                            <div class="file-info" id="fileInfo">
                                <i class="fas fa-info-circle"></i> Leave empty to keep current image
                            </div>
                            <div id="imagePreview" style="display: none; margin-top: 1rem; text-align: center;">
                                <img id="previewImg" src="#" alt="Preview" class="image-preview">
                            </div>
                        </div>

                        <!-- Meta Information -->
                        <div class="meta-info">
                            <p>
                                <i class="fas fa-clock"></i> Created: <?php echo isset($product['created_at']) ? date('F j, Y', strtotime($product['created_at'])) : 'N/A'; ?>
                                <?php if (isset($product['updated_at']) && $product['updated_at'] != $product['created_at']): ?>
                                    <br><i class="fas fa-edit"></i> Last Updated: <?php echo date('F j, Y', strtotime($product['updated_at'])); ?>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="section-title">
                            <i class="fas fa-cog"></i>
                            <span>Status & Settings</span>
                        </div>

                        <div class="input-field">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <select name="status">
                                <option value="active" <?php echo ($product['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($product['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                <option value="draft" <?php echo ($product['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                            </select>
                        </div>

                        <div class="action-buttons">
                            <a href="manage-products.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                            <a href="manage-products.php?delete=<?php echo $product['id']; ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Are you sure you want to delete this product?\n\nProduct: <?php echo htmlspecialchars($product['name']); ?>\nThis action cannot be undone!')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Product</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danger Zone (Alternative delete option) -->
            <div class="card mt-4 border-danger">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6>Delete this product</h6>
                            <p class="text-muted mb-0">Once you delete a product, it cannot be recovered. This action is permanent.</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="manage-products.php?delete=<?php echo $product['id']; ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Are you sure you want to delete this product?\n\nProduct: <?php echo htmlspecialchars($product['name']); ?>\nThis action cannot be undone!')">
                                <i class="fas fa-trash"></i> Delete Product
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
        max-width: 100%;
        background: rgba(255,255,255,0.95);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border-radius: 2.5rem;
        box-shadow: 0 25px 50px -12px rgba(0,0,0,0.3);
        overflow: hidden;
        border: 1px solid rgba(255,255,255,0.7);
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

    .admin-header h1 {
        font-weight: 600;
        font-size: 2rem;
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

    .alert {
        padding: 1rem 1.5rem;
        border-radius: 1rem;
        margin-bottom: 1.5rem;
        animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
        from {
            transform: translateY(-20px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .alert-success {
        background: #c6f6d5;
        color: #22543d;
        border: 1px solid #9ae6b4;
    }

    .alert-danger {
        background: #fed7d7;
        color: #742a2a;
        border: 1px solid #feb2b2;
    }

    .section-title {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 1.3rem;
        font-weight: 600;
        color: #1e293b;
        margin: 1.8rem 0 1.2rem 0;
        border-bottom: 2px dashed #b0c9e0;
        padding-bottom: 0.5rem;
    }

    .section-title i {
        color: #f59e0b;
        font-size: 1.5rem;
        width: 2rem;
    }

    .grid-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }

    .input-field {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    .input-field label {
        font-weight: 600;
        font-size: 0.9rem;
        color: #2c3e4f;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .input-field label i {
        color: #f59e0b;
        width: 1.2rem;
    }

    .input-field input,
    .input-field select,
    .input-field textarea {
        background: white;
        border: 2px solid #dde7f0;
        border-radius: 18px;
        padding: 0.7rem 1.2rem;
        font-size: 0.95rem;
        transition: all 0.2s;
        outline: none;
    }

    .input-field input:focus,
    .input-field select:focus,
    .input-field textarea:focus {
        border-color: #f59e0b;
        box-shadow: 0 4px 12px rgba(245,158,11,0.25);
    }

    .input-field textarea {
        resize: vertical;
        min-height: 100px;
    }

    .current-image {
        margin-top: 1rem;
        padding: 1rem;
        background: #f7fafc;
        border-radius: 1rem;
        display: flex;
        align-items: center;
        gap: 1.5rem;
        border: 1px solid #e2e8f0;
    }

    .current-image img {
        width: 100px;
        height: 100px;
        border-radius: 10px;
        object-fit: cover;
        border: 3px solid #10b981;
    }

    .image-zone {
        border: 2px dashed #9bb6d0;
        border-radius: 28px;
        background: #fbfdff;
        padding: 1.8rem 1.5rem;
        text-align: center;
        transition: all 0.2s;
        cursor: pointer;
    }

    .image-zone:hover {
        background: #eef4fa;
        border-color: #f59e0b;
    }

    .image-zone i {
        font-size: 2.5rem;
        color: #f59e0b;
        opacity: 0.8;
        margin-bottom: 0.5rem;
    }

    .file-info {
        margin-top: 0.8rem;
        padding: 0.5rem 1rem;
        border-radius: 1rem;
        background: #f0f4f9;
        color: #4a5568;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .image-preview {
        max-width: 200px;
        max-height: 200px;
        margin-top: 1rem;
        border-radius: 10px;
        border: 3px solid #f59e0b;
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

    .action-buttons {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 2rem;
        border-top: 2px solid #cbddee;
        padding-top: 2rem;
        flex-wrap: wrap;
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
        color: #dc2626;
        margin-left: 4px;
        font-weight: 800;
    }

    .card {
        border-radius: 1rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .breadcrumb {
        background: white;
        padding: 0.75rem 1rem;
        border-radius: 0.5rem;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }

    @media (max-width: 768px) {
        .grid-2 {
            grid-template-columns: 1fr;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
            justify-content: center;
        }
        
        .current-image {
            flex-direction: column;
            text-align: center;
        }
        
        .admin-header {
            flex-direction: column;
            text-align: center;
        }
        
        .admin-header .badge {
            margin: 0;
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
    function previewImage(input) {
        const fileInfo = document.getElementById('fileInfo');
        const previewDiv = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewDiv.style.display = 'block';
                fileInfo.innerHTML = `<i class="fas fa-check-circle" style="color: #10b981;"></i> New image selected: ${input.files[0].name}`;
            }
            
            reader.readAsDataURL(input.files[0]);
        } else {
            fileInfo.innerHTML = `<i class="fas fa-info-circle"></i> Leave empty to keep current image`;
            previewDiv.style.display = 'none';
        }
    }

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