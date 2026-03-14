<?php
/**
 * Email Configuration File
 * This file handles email sending without modifying php.ini
 */

// Mail settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'mohd.shakib261047@gmail.com');
define('SMTP_PASSWORD', 'zmlc qrni jpiv cbhj'); // Your app password
define('SMTP_FROM', 'mohd.shakib261047@gmail.com');
define('SMTP_FROM_NAME', '4U Store');

/**
 * Check if PHPMailer exists and load it
 */
function loadPHPMailer() {
    // Possible PHPMailer paths (try multiple possibilities)
    $possible_paths = [
        __DIR__ . '/../phpmailer/src/Exception.php',
        __DIR__ . '/../PHPMailer/src/Exception.php',
        __DIR__ . '/../PHPMailer-master/src/Exception.php',
        __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php',
        __DIR__ . '/../PHPMailer/Exception.php'
    ];
    
    $loaded = false;
    foreach($possible_paths as $path) {
        $phpmailer_path = str_replace('Exception.php', 'PHPMailer.php', $path);
        if(file_exists($phpmailer_path)) {
            require_once $path; // Exception.php
            require_once $phpmailer_path; // PHPMailer.php
            require_once str_replace('Exception.php', 'SMTP.php', $path); // SMTP.php
            $loaded = true;
            break;
        }
    }
    
    return $loaded;
}

/**
 * Send email using PHPMailer (Recommended)
 * FIXED: Moved 'use' statements outside the function
 */
function sendMailPHPMailer($to, $subject, $message, $from = null, $fromName = null) {
    
    // Try to load PHPMailer
    if(!loadPHPMailer()) {
        return ['success' => false, 'message' => 'PHPMailer not found. Please download it from: https://github.com/PHPMailer/PHPMailer'];
    }
    
    // FIXED: Create PHPMailer without using 'use' statement inside function
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Recipients
        $mail->setFrom($from ?? SMTP_FROM, $fromName ?? SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->addReplyTo($from ?? SMTP_FROM, $fromName ?? SMTP_FROM_NAME);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message);
        
        $mail->send();
        return ['success' => true, 'message' => 'Email sent successfully'];
        
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        return ['success' => false, 'message' => "Mailer Error: " . $mail->ErrorInfo];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => "Error: " . $e->getMessage()];
    }
}

/**
 * Simplified function that doesn't require PHPMailer
 * Uses Gmail SMTP directly with sockets
 */
function sendMailSimple($to, $subject, $message, $from = null, $fromName = null) {
    
    $from = $from ?? SMTP_FROM;
    $fromName = $fromName ?? SMTP_FROM_NAME;
    
    // Prepare email content
    $boundary = md5(time());
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "From: $fromName <$from>\r\n";
    $headers .= "Reply-To: $fromName <$from>\r\n";
    $headers .= "Return-Path: $from\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
    
    // Plain text version
    $plain_message = strip_tags($message);
    
    // HTML version
    $html_message = $message;
    
    // Build message body
    $body = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= "$plain_message\r\n\r\n";
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= "$html_message\r\n\r\n";
    $body .= "--$boundary--";
    
    // SMTP connection
    $smtp = @fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 30);
    
    if(!$smtp) {
        return ['success' => false, 'message' => "SMTP connection failed: $errstr"];
    }
    
    // Read initial response
    $response = fgets($smtp, 515);
    
    // EHLO
    fputs($smtp, "EHLO " . gethostname() . "\r\n");
    while($line = fgets($smtp, 515)) {
        if(substr($line, 3, 1) == ' ') break;
    }
    
    // STARTTLS
    fputs($smtp, "STARTTLS\r\n");
    $response = fgets($smtp, 515);
    
    // Enable encryption
    stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
    
    // EHLO again after TLS
    fputs($smtp, "EHLO " . gethostname() . "\r\n");
    while($line = fgets($smtp, 515)) {
        if(substr($line, 3, 1) == ' ') break;
    }
    
    // AUTH LOGIN
    fputs($smtp, "AUTH LOGIN\r\n");
    $response = fgets($smtp, 515);
    
    fputs($smtp, base64_encode(SMTP_USERNAME) . "\r\n");
    $response = fgets($smtp, 515);
    
    fputs($smtp, base64_encode(SMTP_PASSWORD) . "\r\n");
    $response = fgets($smtp, 515);
    
    // Check authentication response
    if(substr($response, 0, 3) != '235') {
        fputs($smtp, "QUIT\r\n");
        fclose($smtp);
        return ['success' => false, 'message' => "SMTP Authentication failed"];
    }
    
    // MAIL FROM
    fputs($smtp, "MAIL FROM: <$from>\r\n");
    $response = fgets($smtp, 515);
    
    // RCPT TO
    fputs($smtp, "RCPT TO: <$to>\r\n");
    $response = fgets($smtp, 515);
    
    // DATA
    fputs($smtp, "DATA\r\n");
    $response = fgets($smtp, 515);
    
    // Send headers and body
    fputs($smtp, "Subject: $subject\r\n");
    fputs($smtp, $headers);
    fputs($smtp, "\r\n");
    fputs($smtp, $body . "\r\n");
    fputs($smtp, ".\r\n");
    $response = fgets($smtp, 515);
    
    // QUIT
    fputs($smtp, "QUIT\r\n");
    fclose($smtp);
    
    return ['success' => true, 'message' => 'Email sent successfully'];
}

/**
 * Send email using the best available method
 */
function sendMail($to, $subject, $message, $from = null, $fromName = null) {
    
    // Try PHPMailer first (if available)
    $result = sendMailPHPMailer($to, $subject, $message, $from, $fromName);
    
    // If PHPMailer fails or not found, try simple method
    if(!$result['success']) {
        $result = sendMailSimple($to, $subject, $message, $from, $fromName);
    }
    
    return $result;
}

/**
 * Test email configuration
 */
function testMailConfig() {
    $test_message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .success { color: green; }
        </style>
    </head>
    <body>
        <h2 class='success'>✓ Email Configuration Test Passed!</h2>
        <p>Your email settings are working correctly.</p>
        <table border='1' cellpadding='5' style='border-collapse: collapse;'>
            <tr><th>Setting</th><th>Value</th></tr>
            <tr><td>SMTP Host</td><td>" . SMTP_HOST . "</td></tr>
            <tr><td>SMTP Port</td><td>" . SMTP_PORT . "</td></tr>
            <tr><td>Username</td><td>" . SMTP_USERNAME . "</td></tr>
        </table>
        <p><small>Tested at: " . date('Y-m-d H:i:s') . "</small></p>
    </body>
    </html>
    ";
    
    return sendMail(SMTP_USERNAME, 'Email Configuration Test', $test_message);
}
?>