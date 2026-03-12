<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'errors' => []
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // If not POST request, redirect to register page
    header('Location: register.php');
    exit();
}

// Get and sanitize form data
$firstName = sanitizeInput($_POST['first_name'] ?? '');
$lastName = sanitizeInput($_POST['last_name'] ?? '');
$email = sanitizeInput($_POST['email'] ?? '');
$phone = sanitizeInput($_POST['phone'] ?? '');
$country = sanitizeInput($_POST['country'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$terms = isset($_POST['terms']) ? true : false;

// Validate inputs
$errors = [];

// First Name validation
if (empty($firstName)) {
    $errors['first_name'] = 'First name is required';
} elseif (strlen($firstName) < 2) {
    $errors['first_name'] = 'First name must be at least 2 characters';
} elseif (!preg_match("/^[a-zA-Z\s-']+$/", $firstName)) {
    $errors['first_name'] = 'First name can only contain letters, spaces, hyphens and apostrophes';
}

// Last Name validation
if (empty($lastName)) {
    $errors['last_name'] = 'Last name is required';
} elseif (strlen($lastName) < 2) {
    $errors['last_name'] = 'Last name must be at least 2 characters';
} elseif (!preg_match("/^[a-zA-Z\s-']+$/", $lastName)) {
    $errors['last_name'] = 'Last name can only contain letters, spaces, hyphens and apostrophes';
}

// Email validation
if (empty($email)) {
    $errors['email'] = 'Email address is required';
} elseif (!validateEmail($email)) {
    $errors['email'] = 'Please enter a valid email address';
} else {
    // Check if email already exists
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $errors['email'] = 'This email address is already registered';
    }
}

// Phone validation
if (empty($phone)) {
    $errors['phone'] = 'Phone number is required';
} else {
    // Remove all non-numeric characters
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    
    // Check if phone number is valid (at least 10 digits)
    if (strlen($cleanPhone) < 10 || strlen($cleanPhone) > 15) {
        $errors['phone'] = 'Please enter a valid phone number (10-15 digits)';
    } else {
        // Format phone number for storage
        $phone = '+' . $cleanPhone;
    }
}

// Country validation
if (empty($country)) {
    $errors['country'] = 'Please select your country';
}

// Password validation
if (empty($password)) {
    $errors['password'] = 'Password is required';
} elseif (strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters long';
} elseif (!preg_match('/[A-Z]/', $password)) {
    $errors['password'] = 'Password must contain at least one uppercase letter';
} elseif (!preg_match('/[a-z]/', $password)) {
    $errors['password'] = 'Password must contain at least one lowercase letter';
} elseif (!preg_match('/[0-9]/', $password)) {
    $errors['password'] = 'Password must contain at least one number';
} elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
    $errors['password'] = 'Password must contain at least one special character';
}

// Confirm password validation
if ($password !== $confirmPassword) {
    $errors['confirm_password'] = 'Passwords do not match';
}

// Terms validation
if (!$terms) {
    $errors['terms'] = 'You must agree to the Terms of Service and Privacy Policy';
}

// If there are validation errors, redirect back to register page with errors
if (!empty($errors)) {
    $errorString = http_build_query(['errors' => $errors]);
    header('Location: register.php?' . $errorString);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Generate email verification token
    $verificationToken = bin2hex(random_bytes(32));
    
    // Insert user into database
    $insertStmt = $conn->prepare("
        INSERT INTO users (
            first_name, 
            last_name, 
            email, 
            phone_number, 
            country, 
            password, 
            verification_token,
            email_verified,
            status,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'active', NOW())
    ");
    
    $insertStmt->bind_param(
        "sssssss",
        $firstName,
        $lastName,
        $email,
        $phone,
        $country,
        $hashedPassword,
        $verificationToken
    );
    
    if (!$insertStmt->execute()) {
        throw new Exception('Failed to create user account');
    }
    
    $userId = $conn->insert_id;
    
    // Create default wallets for the user
    $currencies = ['MWK', 'USD'];
    $walletStmt = $conn->prepare("INSERT INTO wallets (user_id, currency, balance) VALUES (?, ?, 0.00)");
    
    foreach ($currencies as $currency) {
        $walletStmt->bind_param("is", $userId, $currency);
        if (!$walletStmt->execute()) {
            throw new Exception('Failed to create user wallets');
        }
    }
    
    // Log the registration
    $logStmt = $conn->prepare("
        INSERT INTO user_logs (user_id, action, ip_address, user_agent) 
        VALUES (?, 'registration', ?, ?)
    ");
    
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bind_param("iss", $userId, $ipAddress, $userAgent);
    $logStmt->execute();
    
    // Commit transaction
    $conn->commit();
    
    // Send verification email
    $verificationLink = SITE_URL . "/verify-email.php?token=" . $verificationToken;
    
    $subject = "Welcome to UlayaPay - Verify Your Email";
    
    // Email template
    $emailMessage = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: #f3f4f6;
                margin: 0;
                padding: 20px;
            }
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background: white;
                border-radius: 20px;
                overflow: hidden;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            }
            .header {
                background: linear-gradient(135deg, #2563eb, #7c3aed);
                padding: 40px 30px;
                text-align: center;
            }
            .header h1 {
                color: white;
                font-size: 2rem;
                margin: 0;
                font-weight: 700;
            }
            .content {
                padding: 40px 30px;
                color: #1f2937;
            }
            .content h2 {
                font-size: 1.5rem;
                margin-bottom: 20px;
                color: #111827;
            }
            .content p {
                line-height: 1.6;
                color: #4b5563;
                margin-bottom: 20px;
            }
            .button {
                display: inline-block;
                background: linear-gradient(135deg, #2563eb, #7c3aed);
                color: white;
                text-decoration: none;
                padding: 14px 35px;
                border-radius: 50px;
                font-weight: 600;
                margin: 20px 0;
                box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
            }
            .button:hover {
                transform: translateY(-2px);
                box-shadow: 0 15px 30px rgba(37, 99, 235, 0.4);
            }
            .footer {
                background: #f9fafb;
                padding: 30px;
                text-align: center;
                color: #6b7280;
                font-size: 0.9rem;
                border-top: 1px solid #e5e7eb;
            }
            .social-links {
                margin: 20px 0;
            }
            .social-links a {
                display: inline-block;
                margin: 0 10px;
                color: #6b7280;
                text-decoration: none;
            }
            .social-links a:hover {
                color: #2563eb;
            }
            .divider {
                height: 1px;
                background: linear-gradient(to right, transparent, #e5e7eb, transparent);
                margin: 20px 0;
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                <h1>🏦 UlayaPay</h1>
            </div>
            <div class='content'>
                <h2>Welcome to UlayaPay, $firstName! 👋</h2>
                <p>Thank you for creating an account with us. We're excited to have you on board! UlayaPay is your trusted digital payment platform for Southern and Eastern Africa.</p>
                
                <p>To get started, please verify your email address by clicking the button below:</p>
                
                <div style='text-align: center;'>
                    <a href='$verificationLink' class='button'>Verify Email Address</a>
                </div>
                
                <p>Or copy and paste this link into your browser:</p>
                <p style='background: #f3f4f6; padding: 12px; border-radius: 10px; word-break: break-all; font-size: 0.9rem;'>
                    $verificationLink
                </p>
                
                <div class='divider'></div>
                
                <p><strong>Your Account Details:</strong></p>
                <ul style='color: #4b5563;'>
                    <li>Name: $firstName $lastName</li>
                    <li>Email: $email</li>
                    <li>Phone: $phone</li>
                    <li>Country: $country</li>
                </ul>
                
                <p><strong>Next Steps:</strong></p>
                <ol style='color: #4b5563;'>
                    <li>Verify your email address</li>
                    <li>Login to your dashboard</li>
                    <li>Make your first deposit</li>
                    <li>Start sending money instantly!</li>
                </ol>
                
                <p style='background: #fef3c7; padding: 15px; border-radius: 10px; color: #92400e;'>
                    <strong>⚠️ Important:</strong> For security reasons, this verification link will expire in 24 hours.
                </p>
            </div>
            <div class='footer'>
                <p>© 2024 UlayaPay. All rights reserved.</p>
                <p>Making African payments borderless 🌍</p>
                <div class='social-links'>
                    <a href='#'>Facebook</a> • 
                    <a href='#'>Twitter</a> • 
                    <a href='#'>LinkedIn</a> • 
                    <a href='#'>Instagram</a>
                </div>
                <p style='font-size: 0.8rem; margin-top: 20px;'>
                    Lilongwe, Malawi | support@ulayapay.com | +265 1 234 5678
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Send the email
    $mailSent = sendEmail($email, $subject, $emailMessage);
    
    if (!$mailSent) {
        // Log email failure but don't stop registration
        error_log("Failed to send verification email to: $email");
    }
    
    // Registration successful - Set session and redirect to dashboard
    $_SESSION['registration_success'] = true;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_name'] = $firstName . ' ' . $lastName;
    
    // You can optionally auto-login the user
    $_SESSION['user_id'] = $userId;
    $_SESSION['logged_in'] = true;
    
    // Redirect to dashboard with success message
    header('Location: dashboard.php?welcome=1');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Log the error
    error_log("Registration error: " . $e->getMessage());
    
    // Redirect back to register page with error message
    header('Location: register.php?error=registration_failed');
    exit();
}
?>