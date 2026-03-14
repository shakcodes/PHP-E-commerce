<?php
require_once 'includes/mail_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Email Test</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .success { color: green; background: #e8f5e9; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #ffebee; padding: 10px; border-radius: 5px; }
        .info { background: #e3f2fd; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Email Configuration Test</h1>";

// Test 1: Configuration Loaded
echo "<h2>Test 1: Configuration</h2>";
echo "<div class='info'>";
echo "SMTP Host: " . SMTP_HOST . "<br>";
echo "SMTP Port: " . SMTP_PORT . "<br>";
echo "Username: " . SMTP_USERNAME . "<br>";
echo "</div>";

// Test 2: PHPMailer Check
echo "<h2>Test 2: PHPMailer Check</h2>";
if(loadPHPMailer()) {
    echo "<div class='success'>✓ PHPMailer found and loaded</div>";
} else {
    echo "<div class='error'>✗ PHPMailer not found. Using simple mail method.</div>";
}

// Test 3: Send Test Email
echo "<h2>Test 3: Sending Test Email</h2>";
$result = testMailConfig();

if($result['success']) {
    echo "<div class='success'>✓ " . $result['message'] . "</div>";
    echo "<p>Check your inbox at: " . SMTP_USERNAME . "</p>";
} else {
    echo "<div class='error'>✗ " . $result['message'] . "</div>";
    
    echo "<h3>Troubleshooting Tips:</h3>";
    echo "<ul>";
    echo "<li>Make sure you're using an App Password (not your regular Gmail password)</li>";
    echo "<li>Enable 2-Factor Authentication in your Google Account</li>";
    echo "<li>Check if the App Password has no spaces when pasted</li>";
    echo "<li>Verify your internet connection allows port 587</li>";
    echo "<li>Check if Windows Firewall is blocking PHP</li>";
    echo "</ul>";
}

echo "</body></html>";
?>