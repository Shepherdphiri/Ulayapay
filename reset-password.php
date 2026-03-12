<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$step = 1; // 1: Request reset, 2: Verify token, 3: Set new password
$email = '';
$token = '';

// Check if token is provided in URL
if (isset($_GET['token'])) {
    $token = sanitizeInput($_GET['token']);
    $step = 2;
    
    // Verify token
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT id, email, reset_token_expiry FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        $email = $user['email'];
        $step = 3;
    } else {
        $error = 'Invalid or expired reset token. Please request a new password reset link.';
        $step = 1;
    }
}

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'request_reset') {
        $email = sanitizeInput($_POST['email']);
        
        if (!validateEmail($email)) {
            $error = 'Please enter a valid email address';
        } else {
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Check if email exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($user = $result->fetch_assoc()) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Save token to database
                $updateStmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE email = ?");
                $updateStmt->bind_param("sss", $token, $expiry, $email);
                
                if ($updateStmt->execute()) {
                    // Send reset email
                    $resetLink = SITE_URL . "/reset-password.php?token=" . $token;
                    
                    $subject = "Password Reset Request - " . SITE_NAME;
                    
                    $message = "
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: 'Inter', sans-serif; background: #f3f4f6; padding: 20px; }
                            .email-container { max-width: 600px; margin: 0 auto; background: white; border-radius: 20px; padding: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.1); }
                            .header { text-align: center; margin-bottom: 30px; }
                            .header h1 { background: linear-gradient(135deg, #2563eb, #7c3aed); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 2rem; margin: 0; }
                            .content { color: #4b5563; line-height: 1.6; }
                            .button { display: inline-block; background: linear-gradient(135deg, #2563eb, #7c3aed); color: white; text-decoration: none; padding: 14px 30px; border-radius: 50px; margin: 20px 0; font-weight: 600; }
                            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 0.9rem; color: #9ca3af; text-align: center; }
                        </style>
                    </head>
                    <body>
                        <div class='email-container'>
                            <div class='header'>
                                <h1>UlayaPay</h1>
                            </div>
                            <div class='content'>
                                <h2 style='color: #0f172a;'>Password Reset Request</h2>
                                <p>Hello,</p>
                                <p>We received a request to reset your password for your UlayaPay account. Click the button below to set a new password:</p>
                                <div style='text-align: center;'>
                                    <a href='$resetLink' class='button'>Reset Password</a>
                                </div>
                                <p>Or copy and paste this link into your browser:</p>
                                <p style='word-break: break-all; background: #f1f5f9; padding: 12px; border-radius: 10px; font-size: 0.9rem;'>$resetLink</p>
                                <p><strong>This link will expire in 1 hour.</strong></p>
                                <p>If you didn't request a password reset, please ignore this email or contact support if you have concerns.</p>
                            </div>
                            <div class='footer'>
                                <p>&copy; 2024 UlayaPay. All rights reserved.</p>
                                <p>Lilongwe, Malawi</p>
                            </div>
                        </div>
                    </body>
                    </html>
                    ";
                    
                    if (sendEmail($email, $subject, $message)) {
                        $success = "Password reset instructions have been sent to your email address. Please check your inbox.";
                    } else {
                        $error = "Failed to send email. Please try again later.";
                    }
                }
            } else {
                // Don't reveal if email exists or not (security)
                $success = "If your email is registered, you will receive password reset instructions.";
            }
        }
    } elseif ($_POST['action'] == 'reset_password' && $step == 3) {
        $token = sanitizeInput($_POST['token']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        
        // Validate password
        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $error = 'Password must contain at least one lowercase letter';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = 'Password must contain at least one number';
        } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $error = 'Password must contain at least one special character';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match';
        } else {
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Verify token again
            $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($user = $result->fetch_assoc()) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Update password and clear token
                $updateStmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
                $updateStmt->bind_param("si", $hashedPassword, $user['id']);
                
                if ($updateStmt->execute()) {
                    $success = "Your password has been successfully reset. You can now login with your new password.";
                    $step = 4; // Success step
                } else {
                    $error = "Failed to reset password. Please try again.";
                }
            } else {
                $error = "Invalid or expired reset token. Please request a new password reset link.";
                $step = 1;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - UlayaPay</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #7c3aed;
            --accent: #06b6d4;
            --dark: #0f172a;
            --light: #f8fafc;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            position: relative;
            overflow-x: hidden;
        }

        /* Floating Shapes */
        .floating-shape {
            position: fixed;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            filter: blur(60px);
            z-index: 0;
        }

        .shape-1 {
            top: -100px;
            left: -100px;
            background: rgba(37, 99, 235, 0.3);
        }

        .shape-2 {
            bottom: -100px;
            right: -100px;
            background: rgba(124, 58, 237, 0.3);
        }

        .shape-3 {
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            filter: blur(80px);
        }

        /* Main Container */
        .reset-wrapper {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }

        /* Brand */
        .brand {
            text-align: center;
            margin-bottom: 2rem;
        }

        .brand a {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ffffff, #f0f0f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .brand p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1rem;
            margin-top: 0.5rem;
        }

        /* Reset Card */
        .reset-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 2.5rem;
            box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Progress Steps */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2.5rem;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 25px;
            left: 50px;
            right: 50px;
            height: 3px;
            background: #e2e8f0;
            z-index: 1;
        }

        .step {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .step-circle {
            width: 50px;
            height: 50px;
            background: white;
            border: 3px solid #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #94a3b8;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .step.active .step-circle {
            background: var(--gradient);
            border-color: transparent;
            color: white;
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
        }

        .step.completed .step-circle {
            background: var(--success);
            border-color: transparent;
            color: white;
        }

        .step.completed .step-circle i {
            font-size: 1.2rem;
        }

        .step-label {
            font-size: 0.85rem;
            color: #64748b;
            font-weight: 500;
        }

        .step.active .step-label {
            color: var(--primary);
            font-weight: 600;
        }

        /* Icon Container */
        .icon-container {
            width: 100px;
            height: 100px;
            margin: 0 auto 2rem;
            background: linear-gradient(135deg, #f8fafc, #eef2f6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.4);
            }
            70% {
                box-shadow: 0 0 0 20px rgba(37, 99, 235, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(37, 99, 235, 0);
            }
        }

        .icon-container i {
            font-size: 3rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Title */
        .reset-title {
            text-align: center;
            margin-bottom: 2rem;
        }

        .reset-title h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .reset-title p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: block;
        }

        .input-group {
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            z-index: 10;
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .form-control.is-invalid {
            border-color: var(--danger);
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            cursor: pointer;
            transition: color 0.3s ease;
            z-index: 10;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        /* Password Strength Meter */
        .password-strength {
            margin-top: 1rem;
            padding: 1rem;
            border-radius: 12px;
            background: #f8fafc;
        }

        .strength-bar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .strength-segment {
            height: 6px;
            flex: 1;
            background: #e2e8f0;
            border-radius: 3px;
            transition: all 0.3s ease;
        }

        .strength-segment.active {
            background: var(--gradient);
        }

        .strength-text {
            font-size: 0.85rem;
            color: #6b7280;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .strength-score {
            font-weight: 600;
        }

        .strength-score.weak {
            color: var(--danger);
        }

        .strength-score.medium {
            color: var(--warning);
        }

        .strength-score.strong {
            color: var(--success);
        }

        /* Password Requirements */
        .password-requirements {
            background: #f8fafc;
            border-radius: 15px;
            padding: 1.2rem;
            margin-top: 1rem;
        }

        .requirements-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.8rem;
            font-size: 0.9rem;
        }

        .requirement-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            color: #64748b;
            transition: all 0.3s ease;
        }

        .requirement-item i {
            width: 16px;
            font-size: 0.8rem;
        }

        .requirement-item.valid {
            color: var(--success);
        }

        .requirement-item.invalid {
            color: #64748b;
        }

        /* Alert Styles */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .alert-danger {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .alert-warning {
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
        }

        .alert-info {
            background: #dbeafe;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }

        .alert i {
            font-size: 1.2rem;
        }

        /* Button Styles */
        .btn-reset {
            width: 100%;
            padding: 1.2rem;
            background: var(--gradient);
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-reset:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .btn-outline {
            width: 100%;
            padding: 1.2rem;
            background: transparent;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            color: var(--dark);
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        /* Links */
        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }

        .back-link a {
            color: #6b7280;
            text-decoration: none;
            font-size: 0.95rem;
            transition: color 0.3s ease;
        }

        .back-link a:hover {
            color: var(--primary);
        }

        .back-link i {
            margin-right: 0.5rem;
        }

        /* Security Note */
        .security-note {
            margin-top: 2rem;
            padding: 1rem;
            background: rgba(37, 99, 235, 0.05);
            border-radius: 12px;
            font-size: 0.85rem;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .security-note i {
            color: var(--primary);
        }

        /* Responsive */
        @media (max-width: 480px) {
            .reset-card {
                padding: 1.5rem;
            }

            .progress-steps::before {
                left: 30px;
                right: 30px;
            }

            .step-circle {
                width: 40px;
                height: 40px;
            }

            .step-label {
                font-size: 0.7rem;
            }

            .icon-container {
                width: 80px;
                height: 80px;
            }

            .icon-container i {
                font-size: 2.5rem;
            }

            .reset-title h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Floating Shapes -->
    <div class="floating-shape shape-1"></div>
    <div class="floating-shape shape-2"></div>
    <div class="floating-shape shape-3"></div>

    <div class="reset-wrapper">
        <!-- Brand -->
        <div class="brand" data-aos="fade-down">
            <a href="index.php">UlayaPay</a>
            <p>Secure • Fast • Reliable</p>
        </div>

        <!-- Reset Card -->
        <div class="reset-card" data-aos="fade-up">
            <!-- Progress Steps -->
            <div class="progress-steps">
                <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                    <div class="step-circle">
                        <?php if ($step > 1): ?>
                            <i class="fas fa-check"></i>
                        <?php else: ?>
                            1
                        <?php endif; ?>
                    </div>
                    <div class="step-label">Request</div>
                </div>
                <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">
                    <div class="step-circle">
                        <?php if ($step > 2): ?>
                            <i class="fas fa-check"></i>
                        <?php else: ?>
                            2
                        <?php endif; ?>
                    </div>
                    <div class="step-label">Verify</div>
                </div>
                <div class="step <?php echo $step >= 3 ? 'active' : ''; ?> <?php echo $step > 3 ? 'completed' : ''; ?>">
                    <div class="step-circle">
                        <?php if ($step > 3): ?>
                            <i class="fas fa-check"></i>
                        <?php else: ?>
                            3
                        <?php endif; ?>
                    </div>
                    <div class="step-label">Reset</div>
                </div>
            </div>

            <!-- Icon based on step -->
            <div class="icon-container">
                <?php if ($step == 4): ?>
                    <i class="fas fa-check-circle"></i>
                <?php elseif ($step == 3): ?>
                    <i class="fas fa-lock"></i>
                <?php elseif ($step == 2): ?>
                    <i class="fas fa-envelope"></i>
                <?php else: ?>
                    <i class="fas fa-key"></i>
                <?php endif; ?>
            </div>

            <!-- Title based on step -->
            <div class="reset-title">
                <?php if ($step == 4): ?>
                    <h2>Password Reset Successful!</h2>
                    <p>Your password has been changed successfully</p>
                <?php elseif ($step == 3): ?>
                    <h2>Set New Password</h2>
                    <p>Enter your new password below</p>
                <?php elseif ($step == 2): ?>
                    <h2>Check Your Email</h2>
                    <p>We've sent a reset link to your email</p>
                <?php else: ?>
                    <h2>Forgot Password?</h2>
                    <p>Enter your email to reset your password</p>
                <?php endif; ?>
            </div>

            <!-- Error/Success Messages -->
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php endif; ?>

            <!-- Step 1: Request Reset Form -->
            <?php if ($step == 1): ?>
                <form method="POST" action="" id="requestForm">
                    <input type="hidden" name="action" value="request_reset">
                    
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <div class="input-group">
                            <i class="fas fa-envelope"></i>
                            <input type="email" 
                                   name="email" 
                                   class="form-control" 
                                   placeholder="Enter your registered email"
                                   value="<?php echo htmlspecialchars($email); ?>"
                                   required
                                   id="email">
                        </div>
                    </div>

                    <button type="submit" class="btn-reset" id="requestBtn">
                        <i class="fas fa-paper-plane"></i>
                        Send Reset Instructions
                    </button>

                    <div class="back-link">
                        <a href="login.php">
                            <i class="fas fa-arrow-left"></i>
                            Back to Login
                        </a>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Step 2: Check Email (Info only) -->
            <?php if ($step == 2): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Didn't receive the email?</strong>
                        <p class="mb-0 mt-1">Check your spam folder or <a href="#" onclick="resendEmail()" class="text-primary">click here to resend</a></p>
                    </div>
                </div>

                <div class="security-note">
                    <i class="fas fa-shield-alt"></i>
                    <span>The reset link will expire in 1 hour for security reasons.</span>
                </div>

                <div class="back-link">
                    <a href="login.php">
                        <i class="fas fa-arrow-left"></i>
                        Back to Login
                    </a>
                </div>
            <?php endif; ?>

            <!-- Step 3: Set New Password -->
            <?php if ($step == 3): ?>
                <form method="POST" action="" id="resetPasswordForm">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Enter new password"
                                   required
                                   id="password">
                            <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                        </div>
                    </div>

                    <!-- Password Strength Meter -->
                    <div class="password-strength" id="strengthMeter" style="display: none;">
                        <div class="strength-bar">
                            <div class="strength-segment" id="seg1"></div>
                            <div class="strength-segment" id="seg2"></div>
                            <div class="strength-segment" id="seg3"></div>
                            <div class="strength-segment" id="seg4"></div>
                        </div>
                        <div class="strength-text">
                            <span>Password strength:</span>
                            <span class="strength-score" id="strengthText">Too weak</span>
                        </div>
                    </div>

                    <!-- Password Requirements -->
                    <div class="password-requirements">
                        <div class="requirements-title">Password must contain:</div>
                        <div class="requirement-item" id="reqLength">
                            <i class="fas fa-circle"></i>
                            <span>At least 8 characters</span>
                        </div>
                        <div class="requirement-item" id="reqUppercase">
                            <i class="fas fa-circle"></i>
                            <span>One uppercase letter</span>
                        </div>
                        <div class="requirement-item" id="reqLowercase">
                            <i class="fas fa-circle"></i>
                            <span>One lowercase letter</span>
                        </div>
                        <div class="requirement-item" id="reqNumber">
                            <i class="fas fa-circle"></i>
                            <span>One number</span>
                        </div>
                        <div class="requirement-item" id="reqSpecial">
                            <i class="fas fa-circle"></i>
                            <span>One special character (!@#$%^&*)</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" 
                                   name="confirm_password" 
                                   class="form-control" 
                                   placeholder="Confirm new password"
                                   required
                                   id="confirmPassword">
                            <i class="fas fa-eye password-toggle" id="toggleConfirmPassword"></i>
                        </div>
                    </div>

                    <button type="submit" class="btn-reset" id="resetBtn">
                        <i class="fas fa-sync-alt"></i>
                        Reset Password
                    </button>

                    <div class="back-link">
                        <a href="login.php">
                            <i class="fas fa-arrow-left"></i>
                            Back to Login
                        </a>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Step 4: Success -->
            <?php if ($step == 4): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span>Your password has been reset successfully!</span>
                </div>

                <a href="login.php" class="btn-reset">
                    <i class="fas fa-sign-in-alt"></i>
                    Proceed to Login
                </a>

                <div class="back-link">
                    <a href="index.php">
                        <i class="fas fa-home"></i>
                        Go to Homepage
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Password Toggle
        const togglePassword = document.getElementById('togglePassword');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirmPassword');

        if (togglePassword) {
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }

        if (toggleConfirmPassword) {
            toggleConfirmPassword.addEventListener('click', function() {
                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPassword.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }

        // Password Strength Checker
        if (password) {
            password.addEventListener('input', function() {
                const val = this.value;
                checkPasswordStrength(val);
                checkPasswordRequirements(val);
            });
        }

        function checkPasswordStrength(password) {
            let score = 0;
            
            // Length check
            if (password.length >= 8) score++;
            if (password.length >= 12) score++;
            
            // Character variety checks
            if (/[a-z]/.test(password)) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) score++;
            
            // Update strength meter
            const meter = document.getElementById('strengthMeter');
            const seg1 = document.getElementById('seg1');
            const seg2 = document.getElementById('seg2');
            const seg3 = document.getElementById('seg3');
            const seg4 = document.getElementById('seg4');
            const strengthText = document.getElementById('strengthText');
            
            meter.style.display = 'block';
            
            // Reset segments
            [seg1, seg2, seg3, seg4].forEach(seg => seg.classList.remove('active'));
            
            if (password.length === 0) {
                meter.style.display = 'none';
                return;
            }
            
            // Set segments based on score
            if (score >= 2) seg1.classList.add('active');
            if (score >= 4) seg2.classList.add('active');
            if (score >= 6) seg3.classList.add('active');
            if (score >= 8) seg4.classList.add('active');
            
            // Set strength text
            if (score < 3) {
                strengthText.textContent = 'Weak';
                strengthText.className = 'strength-score weak';
            } else if (score < 5) {
                strengthText.textContent = 'Fair';
                strengthText.className = 'strength-score medium';
            } else if (score < 7) {
                strengthText.textContent = 'Good';
                strengthText.className = 'strength-score medium';
            } else {
                strengthText.textContent = 'Strong';
                strengthText.className = 'strength-score strong';
            }
        }

        function checkPasswordRequirements(password) {
            const reqLength = document.getElementById('reqLength');
            const reqUppercase = document.getElementById('reqUppercase');
            const reqLowercase = document.getElementById('reqLowercase');
            const reqNumber = document.getElementById('reqNumber');
            const reqSpecial = document.getElementById('reqSpecial');
            
            // Length check
            if (password.length >= 8) {
                reqLength.classList.add('valid');
                reqLength.querySelector('i').className = 'fas fa-check-circle text-success';
            } else {
                reqLength.classList.remove('valid');
                reqLength.querySelector('i').className = 'fas fa-circle';
            }
            
            // Uppercase check
            if (/[A-Z]/.test(password)) {
                reqUppercase.classList.add('valid');
                reqUppercase.querySelector('i').className = 'fas fa-check-circle text-success';
            } else {
                reqUppercase.classList.remove('valid');
                reqUppercase.querySelector('i').className = 'fas fa-circle';
            }
            
            // Lowercase check
            if (/[a-z]/.test(password)) {
                reqLowercase.classList.add('valid');
                reqLowercase.querySelector('i').className = 'fas fa-check-circle text-success';
            } else {
                reqLowercase.classList.remove('valid');
                reqLowercase.querySelector('i').className = 'fas fa-circle';
            }
            
            // Number check
            if (/[0-9]/.test(password)) {
                reqNumber.classList.add('valid');
                reqNumber.querySelector('i').className = 'fas fa-check-circle text-success';
            } else {
                reqNumber.classList.remove('valid');
                reqNumber.querySelector('i').className = 'fas fa-circle';
            }
            
            // Special character check
            if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
                reqSpecial.classList.add('valid');
                reqSpecial.querySelector('i').className = 'fas fa-check-circle text-success';
            } else {
                reqSpecial.classList.remove('valid');
                reqSpecial.querySelector('i').className = 'fas fa-circle';
            }
        }

        // Form validation
        const requestForm = document.getElementById('requestForm');
        if (requestForm) {
            requestForm.addEventListener('submit', function(e) {
                const email = document.getElementById('email');
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                
                if (!emailRegex.test(email.value)) {
                    e.preventDefault();
                    showNotification('Please enter a valid email address', 'error');
                }
            });
        }

        const resetPasswordForm = document.getElementById('resetPasswordForm');
        if (resetPasswordForm) {
            resetPasswordForm.addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirmPassword').value;
                
                let isValid = true;
                let errorMessage = '';

                // Check all requirements
                if (password.length < 8) {
                    isValid = false;
                    errorMessage = 'Password must be at least 8 characters long';
                } else if (!/[A-Z]/.test(password)) {
                    isValid = false;
                    errorMessage = 'Password must contain at least one uppercase letter';
                } else if (!/[a-z]/.test(password)) {
                    isValid = false;
                    errorMessage = 'Password must contain at least one lowercase letter';
                } else if (!/[0-9]/.test(password)) {
                    isValid = false;
                    errorMessage = 'Password must contain at least one number';
                } else if (!/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
                    isValid = false;
                    errorMessage = 'Password must contain at least one special character';
                } else if (password !== confirmPassword) {
                    isValid = false;
                    errorMessage = 'Passwords do not match';
                }

                if (!isValid) {
                    e.preventDefault();
                    showNotification(errorMessage, 'error');
                }
            });
        }

        // Resend email function
        function resendEmail() {
            // In production, implement actual resend logic
            showNotification('A new reset link has been sent to your email', 'success');
        }

        // Notification function
        function showNotification(message, type = 'success') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type === 'success' ? 'success' : 'danger'}`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            const resetCard = document.querySelector('.reset-card');
            resetCard.insertBefore(alertDiv, resetCard.firstChild.nextSibling.nextSibling);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
    </script>
</body>
</html>