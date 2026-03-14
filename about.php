<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$conn = connect_db();
$page_title = 'About Us'; // This will appear in browser title
?>

<?php include 'includes/header.php'; ?>

<!-- Page Content -->
<div class="container py-5">
    <h1>About Us</h1>
    <p>Your content here...</p>
</div>

<?php include 'includes/footer.php'; ?>