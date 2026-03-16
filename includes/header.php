<?php
// Start session if not already started
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// Get cart count for display
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Dynamic Page Title -->
    <title><?php echo isset($page_title) ? $page_title . ' | ' : ''; ?><?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS (this belongs in head) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?php echo SITE_URL; ?>assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Additional styles to fix dropdown issues -->
    <style>
        /* Ensure dropdown menus appear above other content */
        .dropdown-menu {
            z-index: 9999 !important;
        }
        
        /* Fix for sticky header dropdown issues */
        .sticky-top {
            z-index: 1020;
        }
    </style>
</head>
<body>

<!-- Top Bar (Announcement) -->
<div class="bg-dark text-white py-2">
    <div class="container">
        <div class="row">
            <div class="col-md-6 text-center text-md-start">
                <small>
                    <i class="fas fa-truck me-1"></i> Free Shipping on Orders Above $50
                </small>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <small>
                    <i class="fas fa-phone me-1"></i> 24/7 Support: +1 234 567 890
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Main Header -->
<header class="bg-white shadow-sm sticky-top">
    <nav class="navbar navbar-expand-lg navbar-light bg-light py-3">
        <div class="container">
            
            <!-- Logo / Brand -->
            <a class="navbar-brand fw-bold fs-3 text-primary" href="<?php echo SITE_URL; ?>index.php">
                <i class="fas fa-store me-2"></i>4U Store
            </a>
            
            <!-- Mobile Toggle Button -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" 
                           href="/ecommerce/index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    
                    <!-- <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="/ecommerce/.php" id="categoriesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-th-large me-1"></i>Categories
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="categoriesDropdown">
                            <?php
                            // Get categories for dropdown
                            $categories = getCategories();
                            $category_count = 0;
                            foreach($categories as $cat):
                                if($category_count >= 8) break; // Show only first 8
                            ?>
                            <li>
                                <a class="dropdown-item" href="products.php?category=<?php echo $cat['id']; ?>">
                                    <?php echo $cat['name']; ?>
                                </a>
                            </li>
                            <?php 
                                $category_count++;
                            endforeach; 
                            ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="products.php">
                                    <i class="fas fa-arrow-right me-1"></i>View All Categories
                                </a>
                            </li>
                        </ul>
                    </li> -->
                    
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>" 
                           href="products.php">
                            <i class="fas fa-box me-1"></i>Products
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : ''; ?>" 
                           href="about.php">
                            <i class="fas fa-info-circle me-1"></i>About
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>" 
                           href="contact.php">
                            <i class="fas fa-envelope me-1"></i>Contact
                        </a>
                    </li>
                </ul>
                
                <!-- Search Bar -->
                <form class="d-flex me-3" action="search.php" method="GET">
                    <div class="input-group">
                        <input class="form-control" type="search" name="q" placeholder="Search products..." 
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
                
                <!-- User & Cart Icons -->
                <div class="d-flex align-items-center">
                    
                    <!-- User Dropdown -->
                    <?php if(isLoggedIn()): ?>
                        <div class="dropdown me-2">
                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user-circle"></i>
                                <span class="d-none d-lg-inline"><?php echo $_SESSION['user_name']; ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li>
                                    <a class="dropdown-item" href="/ecommerce/user/profile.php">
                                        <i class="fas fa-id-card me-2"></i>My Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="/ecommerce/user/orders.php">
                                        <i class="fas fa-shopping-bag me-2"></i>My Orders
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="wishlist.php">
                                        <i class="fas fa-heart me-2"></i>Wishlist
                                    </a>
                                </li>
                                <?php if(isAdmin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-primary" href="admin/dashboard.php">
                                        <i class="fas fa-cog me-2"></i>Admin Panel
                                    </a>
                                </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="/ecommerce/user/logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="me-2">
                            <a href="/ecommerce/user/login.php" class="btn btn-outline-primary me-1">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                            <a href="/ecommerce/user/register.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Cart Icon -->
                    <a href="cart.php" class="btn btn-outline-dark position-relative">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if($cart_count > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $cart_count; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                    
                </div>
            </div>
        </div>
    </nav>
</header>

<!-- Flash Message Display -->
<div class="container mt-3">
    <?php displayFlashMessage(); ?>
</div>

<!-- Bootstrap JavaScript Bundle (with Popper) - MOVED TO BOTTOM -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- BEFORE (incorrect) - at the top of the file -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- AFTER (correct) - at the bottom just before closing body tag -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JavaScript -->
<script src="<?php echo SITE_URL; ?>assets/js/main.js"></script>

<!-- Additional JavaScript to ensure dropdown works -->
<script>
    // Ensure Bootstrap dropdowns are initialized
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize all dropdowns
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function(dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
        
        console.log('Bootstrap initialized, dropdowns ready');
    });
    
    // Fix for dropdowns in sticky headers
    window.addEventListener('load', function() {
        // Re-initialize dropdowns after page load
        if (typeof bootstrap !== 'undefined') {
            var dropdowns = document.querySelectorAll('.dropdown-toggle');
            dropdowns.forEach(function(dropdown) {
                new bootstrap.Dropdown(dropdown);
            });
        }
    });
</script>

</body>
</html>