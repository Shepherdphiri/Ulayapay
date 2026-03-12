<?php
require_once 'includes/db.php';

$message = '';
$messageType = '';
$token = $_GET['token'] ?? '';

if ($token) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // First check if token exists and not expired (you can add expiry logic)
    $checkStmt = $conn->prepare("SELECT email, created_at FROM users WHERE verification_token = ?");
    $checkStmt->bind_param("s", $token);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        // Optional: Check if token is expired (e.g., 24 hours)
        $createdAt = strtotime($user['created_at']);
        $now = time();
        $expiryTime = 24 * 60 * 60; // 24 hours
        
        if (($now - $createdAt) > $expiryTime) {
            $message = 'This verification link has expired. Please request a new one.';
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE users SET email_verified = TRUE, verification_token = NULL WHERE verification_token = ?");
            $stmt->bind_param("s", $token);
            
            if ($stmt->execute() && $conn->affected_rows > 0) {
                $message = 'Email verified successfully! You can now login to your account.';
                $messageType = 'success';
            } else {
                $message = 'Invalid verification token.';
                $messageType = 'error';
            }
        }
    } else {
        $message = 'Invalid or expired verification token.';
        $messageType = 'error';
    }
} else {
    $message = 'No verification token provided.';
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - UlayaPay</title>
    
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
            --gradient-success: linear-gradient(135deg, #10b981, #059669);
            --gradient-danger: linear-gradient(135deg, #ef4444, #dc2626);
        }

        * {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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
        .verification-wrapper {
            width: 100%;
            max-width: 550px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }

        /* Brand Section */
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

        /* Verification Card */
        .verification-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 3rem 2.5rem;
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

        /* Icon Container */
        .icon-container {
            width: 120px;
            height: 120px;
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
            font-size: 4rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .icon-container.success i {
            background: var(--gradient-success);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .icon-container.error i {
            background: var(--gradient-danger);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .icon-container.pending i {
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Title */
        .verification-title {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .verification-title h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .verification-title p {
            color: #6b7280;
            font-size: 1rem;
        }

        /* Message Container */
        .message-container {
            text-align: center;
            margin-bottom: 2rem;
        }

        .message-text {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .message-text.success {
            color: var(--success);
        }

        .message-text.error {
            color: var(--danger);
        }

        /* Status Card */
        .status-card {
            background: #f8fafc;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .status-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .status-item:last-child {
            border-bottom: none;
        }

        .status-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .status-icon i {
            font-size: 1.2rem;
            color: var(--primary);
        }

        .status-content {
            flex: 1;
        }

        .status-label {
            font-size: 0.9rem;
            color: #6b7280;
            margin-bottom: 0.2rem;
        }

        .status-value {
            font-weight: 600;
            color: var(--dark);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn-primary-custom {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 1rem 2.5rem;
            border-radius: 15px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(37, 99, 235, 0.4);
            color: white;
        }

        .btn-secondary-custom {
            background: white;
            color: var(--dark);
            border: 2px solid #e2e8f0;
            padding: 1rem 2.5rem;
            border-radius: 15px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary-custom:hover {
            background: #f8fafc;
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        /* Resend Section */
        .resend-section {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }

        .resend-section p {
            color: #6b7280;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }

        .resend-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .resend-link:hover {
            color: var(--secondary);
            text-decoration: underline;
        }

        .countdown {
            font-weight: 600;
            color: var(--primary);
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

        .alert i {
            font-size: 1.2rem;
        }

        /* Progress Bar */
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            margin: 2rem 0;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--gradient);
            animation: progress 2s ease-in-out;
        }

        @keyframes progress {
            from {
                width: 0;
            }
            to {
                width: 100%;
            }
        }

        /* Responsive */
        @media (max-width: 480px) {
            .verification-card {
                padding: 2rem 1.5rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-primary-custom,
            .btn-secondary-custom {
                width: 100%;
                justify-content: center;
            }

            .icon-container {
                width: 100px;
                height: 100px;
            }

            .icon-container i {
                font-size: 3rem;
            }

            .verification-title h2 {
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

    <!-- Main Container -->
    <div class="verification-wrapper">
        <!-- Brand -->
        <div class="brand" data-aos="fade-down">
            <a href="index.php">UlayaPay</a>
            <p>Secure • Fast • Reliable</p>
        </div>

        <!-- Verification Card -->
        <div class="verification-card" data-aos="fade-up">
            <!-- Icon based on message type -->
            <div class="icon-container <?php echo $messageType; ?>">
                <i class="fas fa-<?php 
                    echo match($messageType) {
                        'success' => 'check-circle',
                        'error' => 'exclamation-circle',
                        default => 'envelope-open-text'
                    };
                ?>"></i>
            </div>

            <!-- Title -->
            <div class="verification-title">
                <h2>Email Verification</h2>
                <p><?php echo $messageType == 'success' ? 'Your email has been verified' : 'Verification Status'; ?></p>
            </div>

            <!-- Main Message -->
            <div class="message-container">
                <div class="message-text <?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>

                <?php if ($messageType == 'success'): ?>
                    <!-- Success Status Card -->
                    <div class="status-card">
                        <div class="status-item">
                            <div class="status-icon">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                            <div class="status-content">
                                <div class="status-label">Verification Status</div>
                                <div class="status-value text-success">Verified Successfully</div>
                            </div>
                        </div>
                        <div class="status-item">
                            <div class="status-icon">
                                <i class="fas fa-envelope text-primary"></i>
                            </div>
                            <div class="status-content">
                                <div class="status-label">Email</div>
                                <div class="status-value"><?php echo isset($user['email']) ? htmlspecialchars($user['email']) : 'your email'; ?></div>
                            </div>
                        </div>
                        <div class="status-item">
                            <div class="status-icon">
                                <i class="fas fa-clock text-warning"></i>
                            </div>
                            <div class="status-content">
                                <div class="status-label">Verified At</div>
                                <div class="status-value"><?php echo date('M d, Y H:i'); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar (optional) -->
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>

                    <!-- Action Buttons for Success -->
                    <div class="action-buttons">
                        <a href="login.php" class="btn-primary-custom">
                            <i class="fas fa-sign-in-alt"></i>
                            Proceed to Login
                        </a>
                        <a href="dashboard.php" class="btn-secondary-custom">
                            <i class="fas fa-home"></i>
                            Go to Homepage
                        </a>
                    </div>

                <?php elseif ($messageType == 'error'): ?>
                    <!-- Error Status Card -->
                    <div class="status-card">
                        <div class="status-item">
                            <div class="status-icon">
                                <i class="fas fa-exclamation-triangle text-danger"></i>
                            </div>
                            <div class="status-content">
                                <div class="status-label">Error Type</div>
                                <div class="status-value text-danger">Verification Failed</div>
                            </div>
                        </div>
                        <div class="status-item">
                            <div class="status-icon">
                                <i class="fas fa-clock text-muted"></i>
                            </div>
                            <div class="status-content">
                                <div class="status-label">Token Status</div>
                                <div class="status-value"><?php echo strpos($message, 'expired') !== false ? 'Expired' : 'Invalid'; ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons for Error -->
                    <div class="action-buttons">
                        <a href="login.php" class="btn-primary-custom">
                            <i class="fas fa-redo-alt"></i>
                            Request New Link
                        </a>
                        <a href="index.php" class="btn-secondary-custom">
                            <i class="fas fa-home"></i>
                            Go to Homepage
                        </a>
                    </div>

                    <!-- Resend Section for Expired Tokens -->
                    <?php if (strpos($message, 'expired') !== false): ?>
                    <div class="resend-section">
                        <p>Didn't receive the email or link expired?</p>
                        <a href="#" class="resend-link" onclick="resendVerification()">
                            <i class="fas fa-paper-plane me-2"></i>
                            Resend Verification Email
                        </a>
                        <div class="countdown mt-2" id="countdown"></div>
                    </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- Pending/Default State -->
                    <div class="status-card">
                        <div class="status-item">
                            <div class="status-icon">
                                <i class="fas fa-hourglass-half text-warning"></i>
                            </div>
                            <div class="status-content">
                                <div class="status-label">Status</div>
                                <div class="status-value text-warning">Awaiting Verification</div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons for Pending -->
                    <div class="action-buttons">
                        <a href="login.php" class="btn-primary-custom">
                            <i class="fas fa-redo-alt"></i>
                            Try Again
                        </a>
                        <a href="index.php" class="btn-secondary-custom">
                            <i class="fas fa-home"></i>
                            Home
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Help Text -->
            <div class="text-center mt-4">
                <small class="text-muted">
                    <i class="fas fa-question-circle me-1"></i>
                    Need help? <a href="#" class="text-primary text-decoration-none">Contact Support</a>
                </small>
            </div>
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

        // Resend verification function
        function resendVerification() {
            // Show loading state
            const resendLink = document.querySelector('.resend-link');
            const originalText = resendLink.innerHTML;
            resendLink.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
            resendLink.style.pointerEvents = 'none';
            
            // Simulate API call (replace with actual AJAX)
            setTimeout(() => {
                // Show success message
                showNotification('Verification email sent! Please check your inbox.', 'success');
                
                // Reset link
                resendLink.innerHTML = originalText;
                resendLink.style.pointerEvents = 'auto';
                
                // Start countdown
                startCountdown(60); // 60 seconds cooldown
            }, 1500);
        }

        // Countdown timer for resend button
        function startCountdown(seconds) {
            const resendLink = document.querySelector('.resend-link');
            const countdownEl = document.getElementById('countdown');
            
            resendLink.style.pointerEvents = 'none';
            resendLink.style.opacity = '0.5';
            
            const interval = setInterval(() => {
                if (seconds <= 0) {
                    clearInterval(interval);
                    resendLink.style.pointerEvents = 'auto';
                    resendLink.style.opacity = '1';
                    countdownEl.innerHTML = '';
                } else {
                    countdownEl.innerHTML = `Resend available in ${seconds} seconds`;
                    seconds--;
                }
            }, 1000);
        }

        // Show notification
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            notification.style.maxWidth = '350px';
            notification.style.boxShadow = '0 10px 40px rgba(0,0,0,0.1)';
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }

        // Add slide out animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideOut {
                from {
                    opacity: 1;
                    transform: translateX(0);
                }
                to {
                    opacity: 0;
                    transform: translateX(100%);
                }
            }
        `;
        document.head.appendChild(style);

        // Auto redirect after successful verification (optional)
        <?php if ($messageType == 'success'): ?>
        let redirectTimer = 10; // seconds
        const redirectMessage = document.createElement('div');
        redirectMessage.className = 'text-center mt-3';
        redirectMessage.innerHTML = `<small class="text-muted">Redirecting to login in <span id="timer">${redirectTimer}</span> seconds...</small>`;
        document.querySelector('.message-container').appendChild(redirectMessage);
        
        const timerInterval = setInterval(() => {
            redirectTimer--;
            document.getElementById('timer').textContent = redirectTimer;
            
            if (redirectTimer <= 0) {
                clearInterval(timerInterval);
                window.location.href = 'login.php';
            }
        }, 1000);
        <?php endif; ?>

        // Add particle effect for success (optional)
        <?php if ($messageType == 'success'): ?>
        function createParticle() {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.cssText = `
                position: fixed;
                width: 10px;
                height: 10px;
                background: linear-gradient(135deg, #10b981, #059669);
                border-radius: 50%;
                pointer-events: none;
                z-index: 9999;
                left: ${Math.random() * 100}vw;
                top: ${Math.random() * 100}vh;
                animation: float ${Math.random() * 3 + 2}s linear infinite;
                opacity: ${Math.random() * 0.5 + 0.3};
            `;
            document.body.appendChild(particle);
            
            setTimeout(() => particle.remove(), 5000);
        }

        // Add floating animation
        const particleStyle = document.createElement('style');
        particleStyle.textContent = `
            @keyframes float {
                0% {
                    transform: translateY(0) rotate(0deg);
                }
                100% {
                    transform: translateY(-100vh) rotate(360deg);
                }
            }
        `;
        document.head.appendChild(particleStyle);

        // Create particles every 500ms for 3 seconds
        let particleCount = 0;
        const particleInterval = setInterval(() => {
            if (particleCount < 20) {
                createParticle();
                particleCount++;
            } else {
                clearInterval(particleInterval);
            }
        }, 150);
        <?php endif; ?>
    </script>
</body>
</html>