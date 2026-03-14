<?php
// admin/add-product.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is admin
// if (!isAdmin()) {
//     header('Location: login.php');
//     exit;
// }

$message = '';
$error = '';
$conn= connect_db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn,$_POST['name']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $stock = intval($_POST['stock']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Handle image upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadImage($_FILES['image'], 'product');
        
        if ($upload_result['success']) {
            $image_path = $upload_result['path'];
        } else {
            $error = $upload_result['message'];
        }
    }
    
    // If no error, insert into database
    if (empty($error)) {
        $sql = "INSERT INTO products (name, price, category_id, description, image, stock, status, created_at) 
                VALUES ('$name', $price, $category_id, '$description', '$image_path', $stock, '$status', NOW())";
        
        if (mysqli_query($conn, $sql)) {
            $message = '<div class="alert alert-success">Product added successfully!</div>';
        } else {
            $error = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
        }
    }
}

// Get categories for dropdown
$categories = getCategories();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .upload-preview {
            margin-top: 15px;
            max-width: 200px;
            border: 2px dashed #ddd;
            padding: 10px;
            border-radius: 5px;
        }
        .upload-preview img {
            max-width: 100%;
            max-height: 150px;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include '../admin/admin-header.php'; ?>
        
        <div class="admin-main">
            <div class="container">
                <div class="page-header">
                    <h1><i class="fas fa-plus-circle"></i> Add New Product</h1>
                    <a href="manage-products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>
                
                <?php echo $message; ?>
                <?php echo $error; ?>
                
                <div class="form-container" style="max-width: 800px; margin: 0 auto;">
                    <form method="POST" enctype="multipart/form-data" id="productForm">
                        <input type="hidden" name="MAX_FILE_SIZE" value="2097152" /> <!-- 2MB -->
                        
                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="price">Price ($) *</label>
                                <input type="number" id="price" name="price" step="0.01" min="0" class="form-control" required>
                            </div>
                            
                            <div class="form-group col-md-6">
                                <label for="stock">Stock Quantity *</label>
                                <input type="number" id="stock" name="stock" min="0" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="category_id">Category *</label>
                            <select id="category_id" name="category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="5"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="image">Product Image</label>
                            <div class="file-upload-wrapper">
                                <input type="file" id="image" name="image" accept="image/*" class="form-control-file" onchange="previewImage(this)">
                                <small class="form-text text-muted">Allowed: JPG, JPEG, PNG, GIF, WEBP (Max: 2MB)</small>
                            </div>
                            <div id="imagePreview" class="upload-preview" style="display: none;">
                                <img id="preview" src="#" alt="Image preview">
                                <button type="button" class="btn btn-sm btn-danger" onclick="removeImage()">
                                    <i class="fas fa-times"></i> Remove
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('preview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
                
                // Check file size
                if (input.files[0].size > 2097152) { // 2MB
                    alert('File is too large! Maximum size is 2MB.');
                    input.value = '';
                    preview.style.display = 'none';
                }
            }
        }
        
        function removeImage() {
            document.getElementById('image').value = '';
            document.getElementById('imagePreview').style.display = 'none';
        }
    </script>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>