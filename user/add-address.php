<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$conn = connect_db();

if(!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Get and sanitize input
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $address_line1 = mysqli_real_escape_string($conn, $_POST['address_line1']);
    $address_line2 = mysqli_real_escape_string($conn, $_POST['address_line2']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode = mysqli_real_escape_string($conn, $_POST['pincode']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    
    // Validate
    if(empty($full_name)) $errors[] = 'Full name is required';
    if(empty($address_line1)) $errors[] = 'Address is required';
    if(empty($city)) $errors[] = 'City is required';
    if(empty($state)) $errors[] = 'State is required';
    if(empty($pincode)) $errors[] = 'Pincode is required';
    if(empty($phone)) $errors[] = 'Phone is required';
    
    if(empty($errors)) {
        
        // If this is default, remove default from others
        if($is_default) {
            mysqli_query($conn, "UPDATE addresses SET is_default = 0 WHERE user_id = $user_id");
        }
        
        // Insert address
        $sql = "INSERT INTO addresses (user_id, full_name, address_line1, address_line2, city, state, pincode, phone, is_default) 
                VALUES ($user_id, '$full_name', '$address_line1', '$address_line2', '$city', '$state', '$pincode', '$phone', $is_default)";
        
        if(mysqli_query($conn, $sql)) {
            $_SESSION['success'] = 'Address added successfully';
            
            // Redirect back to checkout if specified
            if(isset($_GET['redirect'])) {
                header('Location: ../' . $_GET['redirect']);
            } else {
                header('Location: profile.php');
            }
            exit();
        } else {
            $errors[] = 'Failed to add address';
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Address</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Add New Address</h4>
                    </div>
                    <div class="card-body">
                        
                        <?php if(!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address Line 1 *</label>
                                <input type="text" name="address_line1" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address Line 2</label>
                                <input type="text" name="address_line2" class="form-control">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">City *</label>
                                    <input type="text" name="city" class="form-control" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">State *</label>
                                    <input type="text" name="state" class="form-control" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Pincode *</label>
                                    <input type="text" name="pincode" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" name="is_default" class="form-check-input" id="isDefault">
                                <label class="form-check-label" for="isDefault">Set as default address</label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Save Address</button>
                            <a href="profile.php" class="btn btn-secondary">Cancel</a>
                        </form>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>