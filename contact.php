<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Load the working email configuration
require_once './includes/mail_config.php';

$conn = connect_db();

$success = '';
$error = '';
$name = $email = $phone = $subject = $message = '';

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Get and sanitize input
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $subject = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $message = mysqli_real_escape_string($conn, trim($_POST['message']));
    
    // Validation
    $errors = [];
    
    if(empty($name)) $errors[] = 'Name is required';
    if(empty($email)) $errors[] = 'Email is required';
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if(!empty($phone) && !preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'Invalid phone number';
    if(empty($subject)) $errors[] = 'Subject is required';
    if(empty($message)) $errors[] = 'Message is required';
    elseif(strlen($message) < 10) $errors[] = 'Message too short (min 10 characters)';
    
    if(empty($errors)) {
        
        // Prepare email content
        $to = "mohd.shakib261047@gmail.com"; // Your email
        $email_subject = "New Contact Message: $subject";
        
        $email_message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .header { background: #667eea; color: white; padding: 20px; text-align: center; }
                .content { padding: 30px; }
                .field { margin-bottom: 15px; }
                .label { font-weight: bold; color: #333; }
                .value { padding: 10px; background: #f8f9fa; border-radius: 5px; }
                table { width: 100%; border-collapse: collapse; }
                td { padding: 10px; border-bottom: 1px solid #ddd; }
                .label-cell { width: 100px; background: #f1f1f1; font-weight: bold; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h2>📬 New Contact Message</h2>
            </div>
            <div class='content'>
                <table>
                    <tr>
                        <td class='label-cell'>Name:</td>
                        <td>$name</td>
                    </tr>
                    <tr>
                        <td class='label-cell'>Email:</td>
                        <td>$email</td>
                    </tr>
                    <tr>
                        <td class='label-cell'>Phone:</td>
                        <td>" . (!empty($phone) ? $phone : 'Not provided') . "</td>
                    </tr>
                    <tr>
                        <td class='label-cell'>Subject:</td>
                        <td>$subject</td>
                    </tr>
                    <tr>
                        <td class='label-cell'>Message:</td>
                        <td>$message</td>
                    </tr>
                    <tr>
                        <td class='label-cell'>Received:</td>
                        <td>" . date('Y-m-d H:i:s') . "</td>
                    </tr>
                </table>
            </div>
        </body>
        </html>
        ";
        
        // Send email using the working function
        $result = sendMailPHPMailer($to, $email_subject, $email_message, $email, $name);
        
        if($result['success']) {
            $success = '✅ Thank you! Your message has been sent successfully. We will get back to you soon.';
            
            // FIXED: Removed database insert since table doesn't exist
            // If you want to save messages, create the table first
            
            // Clear form
            $name = $email = $phone = $subject = $message = '';
            
        } else {
            // Log the error but show user-friendly message
            error_log("Contact form error: " . $result['message']);
            $error = '❌ Failed to send message. Please try again later.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$page_title = 'Contact Us';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: #f5f5f5;
        }
        
        .contact-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            height: 100%;
        }
        
        .contact-info i {
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .contact-info-item {
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            transition: transform 0.3s;
        }
        
        .contact-info-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.2);
        }
        
        .contact-form {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.1);
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .map-container {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-top: 40px;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            border: none;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .social-links {
            margin-top: 30px;
        }
        
        .social-link {
            display: inline-block;
            width: 45px;
            height: 45px;
            line-height: 45px;
            text-align: center;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            color: white;
            margin: 0 5px;
            transition: all 0.3s;
        }
        
        .social-link:hover {
            background: white;
            color: #667eea;
            transform: translateY(-3px);
        }
        
        .business-hours {
            margin-top: 30px;
            padding: 20px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }
        
        .hours-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed rgba(255,255,255,0.2);
        }
        
        .hours-item:last-child {
            border-bottom: none;
        }
        
        .faq-section {
            margin-top: 40px;
        }
        
        .accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .accordion-button:focus {
            box-shadow: none;
        }
        
        .required:after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>

    <?php include 'includes/header.php'; ?>

    <!-- Page Header -->
    <div class="bg-light py-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-0">📞 Contact Us</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Contact</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">We'd love to hear from you! ✉️</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-5">
        
        <!-- Success/Error Messages -->
        <?php if(!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Contact Information -->
            <div class="col-lg-4 mb-4">
                <div class="contact-info">
                    <h2 class="mb-4">Get in Touch</h2>
                    
                    <div class="contact-info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <h5>Visit Us</h5>
                        <p class="mb-0">123 Business Street<br>City, State 12345<br>Country</p>
                    </div>
                    
                    <div class="contact-info-item">
                        <i class="fas fa-phone"></i>
                        <h5>Call Us</h5>
                        <p class="mb-0">📞 +1 (234) 567-890</p>
                        <p class="mb-0">📱 +1 (234) 567-891</p>
                    </div>
                    
                    <div class="contact-info-item">
                        <i class="fas fa-envelope"></i>
                        <h5>Email Us</h5>
                        <p class="mb-0">✉️ info@example.com</p>
                        <p class="mb-0">📧 support@example.com</p>
                    </div>
                    
                    <!-- Social Links -->
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                    
                    <!-- Business Hours -->
                    <div class="business-hours">
                        <h5><i class="far fa-clock me-2"></i>Business Hours</h5>
                        <div class="hours-item">
                            <span>Monday - Friday</span>
                            <span>9:00 AM - 8:00 PM</span>
                        </div>
                        <div class="hours-item">
                            <span>Saturday</span>
                            <span>10:00 AM - 6:00 PM</span>
                        </div>
                        <div class="hours-item">
                            <span>Sunday</span>
                            <span>Closed</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div class="col-lg-8">
                <div class="contact-form">
                    <h2 class="mb-4">Send us a Message</h2>
                    
                    <form action="" method="POST" id="contactForm">
                        
                        <!-- Name Field -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Your Name</label>
                                <input type="text" 
                                       class="form-control" 
                                       name="name" 
                                       value="<?php echo htmlspecialchars($name); ?>"
                                       placeholder="Enter your full name"
                                       required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Email Address</label>
                                <input type="email" 
                                       class="form-control" 
                                       name="email" 
                                       value="<?php echo htmlspecialchars($email); ?>"
                                       placeholder="Enter your email"
                                       required>
                            </div>
                        </div>
                        
                        <!-- Phone Field -->
                        <div class="mb-3">
                            <label class="form-label">Phone Number (Optional)</label>
                            <input type="tel" 
                                   class="form-control" 
                                   name="phone" 
                                   value="<?php echo htmlspecialchars($phone); ?>"
                                   placeholder="Enter your phone number"
                                   pattern="[0-9]{10}"
                                   maxlength="10">
                            <small class="text-muted">Format: 10 digits (1234567890)</small>
                        </div>
                        
                        <!-- Subject Field -->
                        <div class="mb-3">
                            <label class="form-label required">Subject</label>
                            <select class="form-select" name="subject" required>
                                <option value="">Select a subject</option>
                                <option value="General Inquiry" <?php echo $subject == 'General Inquiry' ? 'selected' : ''; ?>>General Inquiry</option>
                                <option value="Product Support" <?php echo $subject == 'Product Support' ? 'selected' : ''; ?>>Product Support</option>
                                <option value="Order Status" <?php echo $subject == 'Order Status' ? 'selected' : ''; ?>>Order Status</option>
                                <option value="Returns & Refunds" <?php echo $subject == 'Returns & Refunds' ? 'selected' : ''; ?>>Returns & Refunds</option>
                                <option value="Feedback" <?php echo $subject == 'Feedback' ? 'selected' : ''; ?>>Feedback</option>
                                <option value="Partnership" <?php echo $subject == 'Partnership' ? 'selected' : ''; ?>>Partnership</option>
                            </select>
                        </div>
                        
                        <!-- Message Field -->
                        <div class="mb-3">
                            <label class="form-label required">Message</label>
                            <textarea class="form-control" 
                                      name="message" 
                                      rows="5" 
                                      placeholder="Write your message here..."
                                      required><?php echo htmlspecialchars($message); ?></textarea>
                            <small class="text-muted">Minimum 10 characters</small>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="btn-submit" id="submitBtn">
                            <i class="fas fa-paper-plane me-2"></i>Send Message
                        </button>
                        
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Google Map -->
        <div class="map-container">
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d14003.144439654709!2d77.26371115248406!3d28.666122360338914!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390cfc8f764004d5%3A0x9e1df3de140cade!2sGandhi%20Nagar%2C%20West%20Kanti%20Nagar%2C%20Seelampur%2C%20Shahdara%2C%20Delhi%2C%20110031!5e0!3m2!1sen!2sin!4v1773313035206!5m2!1sen!2sin"
                width="100%" 
                height="400" 
                style="border:0;" 
                allowfullscreen="" 
                loading="lazy">
            </iframe>
        </div>
        
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Phone number formatting
        document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if(this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
        
        // Form validation before submit
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const button = document.getElementById('submitBtn');
            
            // Disable button to prevent double submission
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
        });
    </script>
    
</body>
</html>