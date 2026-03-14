<?php
// Get current year for copyright
$current_year = date('Y');
?>

</main>
<!-- Main Content End -->

<!-- Footer Section -->
<footer class="bg-dark text-white pt-5 pb-3 mt-5">
    <div class="container">
        <div class="row">
            
            <!-- Company Info -->
            <div class="col-md-4 mb-4">
                <h5 class="fw-bold mb-3">
                    <i class="fas fa-store text-primary me-2"></i><?php echo SITE_NAME; ?>
                </h5>
                <p class="text-muted">
                    Your one-stop shop for all your needs. We provide quality products at affordable prices with excellent customer service.
                </p>
                <div class="social-links">
                    <a href="#" class="text-white me-2"><i class="fab fa-facebook fa-lg"></i></a>
                    <a href="#" class="text-white me-2"><i class="fab fa-twitter fa-lg"></i></a>
                    <a href="#" class="text-white me-2"><i class="fab fa-instagram fa-lg"></i></a>
                    <a href="#" class="text-white me-2"><i class="fab fa-youtube fa-lg"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-pinterest fa-lg"></i></a>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="col-md-2 mb-4">
                <h6 class="fw-bold">Quick Links</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="about.php" class="text-muted text-decoration-none">About Us</a></li>
                    <li class="mb-2"><a href="contact.php" class="text-muted text-decoration-none">Contact Us</a></li>
                    <li class="mb-2"><a href="faq.php" class="text-muted text-decoration-none">FAQ</a></li>
                    <li class="mb-2"><a href="blog.php" class="text-muted text-decoration-none">Blog</a></li>
                </ul>
            </div>
            
            <!-- Categories -->
            <div class="col-md-2 mb-4">
                <h6 class="fw-bold">Categories</h6>
                <ul class="list-unstyled">
                    <?php
                    // Get top categories for footer
                    $footer_categories = getCategories();
                    $cat_count = 0;
                    foreach($footer_categories as $cat):
                        if($cat_count >= 5) break;
                    ?>
                    <li class="mb-2">
                        <a href="category.php?id=<?php echo $cat['id']; ?>" class="text-muted text-decoration-none">
                            <?php echo $cat['name']; ?>
                        </a>
                    </li>
                    <?php 
                        $cat_count++;
                    endforeach; 
                    ?>
                </ul>
            </div>
            
            <!-- Customer Service -->
            <div class="col-md-2 mb-4">
                <h6 class="fw-bold">Customer Service</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="shipping.php" class="text-muted text-decoration-none">Shipping Policy</a></li>
                    <li class="mb-2"><a href="returns.php" class="text-muted text-decoration-none">Returns & Exchanges</a></li>
                    <li class="mb-2"><a href="privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                    <li class="mb-2"><a href="terms.php" class="text-muted text-decoration-none">Terms of Service</a></li>
                </ul>
            </div>
            
            <!-- Contact Info -->
            <div class="col-md-2 mb-4">
                <h6 class="fw-bold">Contact Info</h6>
                <ul class="list-unstyled text-muted">
                    <li class="mb-2">
                        <i class="fas fa-map-marker-alt me-2"></i>123 Main Street, City, Country
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-phone me-2"></i>+1 234 567 890
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-envelope me-2"></i>support@example.com
                    </li>
                </ul>
            </div>
            
        </div>
        
        <!-- Payment Methods & Copyright -->
        <hr class="border-secondary">
        
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                <p class="mb-0 text-muted">
                    &copy; <?php echo $current_year; ?> <?php echo SITE_NAME; ?>. All rights reserved.
                </p>
            </div>
            
            <div class="col-md-6 text-center text-md-end">
                <img src="assets/images/payment-methods.png" alt="Payment Methods" class="img-fluid" style="max-height: 30px;">
                <span class="text-muted ms-2">
                    <i class="fab fa-cc-visa fa-2x me-1"></i>
                    <i class="fab fa-cc-mastercard fa-2x me-1"></i>
                    <i class="fab fa-cc-amex fa-2x me-1"></i>
                    <i class="fab fa-cc-paypal fa-2x"></i>
                </span>
            </div>
        </div>
        
        <!-- Footer Bottom Links -->
        <div class="row mt-3">
            <div class="col-12 text-center">
                <small class="text-muted">
                    <a href="sitemap.php" class="text-muted text-decoration-none me-2">Sitemap</a> | 
                    <a href="privacy.php" class="text-muted text-decoration-none mx-2">Privacy</a> | 
                    <a href="terms.php" class="text-muted text-decoration-none mx-2">Terms</a> | 
                    <a href="disclaimer.php" class="text-muted text-decoration-none ms-2">Disclaimer</a>
                </small>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- jQuery (if needed) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Custom JavaScript -->
<script src="<?php echo SITE_URL; ?>assets/js/main.js"></script>

<!-- Live Chat Widget (Optional) -->
<script>
    // Simple cart count update function
    function updateCartCount() {
        fetch('ajax/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartBadge = document.querySelector('.badge.bg-danger');
                if(cartBadge) {
                    if(data.count > 0) {
                        cartBadge.textContent = data.count;
                        cartBadge.style.display = 'inline';
                    } else {
                        cartBadge.style.display = 'none';
                    }
                }
            });
    }
</script>

</body>
</html>