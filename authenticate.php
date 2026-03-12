<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Turn off display errors in production
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/error.log');

// Create logs directory if it doesn't exist
if (!file_exists(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'errors' => []
];

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

// Get and sanitize form data
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$remember = isset($_POST['remember']) ? true : false;

// Log login attempt (for debugging)
error_log("Login attempt - Email: " . $email . " - IP: " . $_SERVER['REMOTE_ADDR']);

// Validate inputs
$errors = [];

// Email validation
if (empty($email)) {
    $errors['email'] = 'Email address is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address';
}

// Password validation
if (empty($password)) {
    $errors['password'] = 'Password is required';
}

// If there are validation errors, redirect back to login page with errors
if (!empty($errors)) {
    $errorString = http_build_query(['errors' => $errors]);
    header('Location: login.php?' . $errorString);
    exit();
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Get user by email
    $stmt = $conn->prepare("
        SELECT id, first_name, last_name, email, password, email_verified, status, 
               two_factor_enabled, two_factor_secret, login_attempts, last_login_attempt
        FROM users 
        WHERE email = ?
    ");
    
    if (!$stmt) {
        throw new Exception("Database prepare error: " . $conn->error);
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // User not found - log and redirect
        error_log("Login failed - User not found: " . $email);
        header('Location: login.php?error=invalid_credentials');
        exit();
    }
    
    $user = $result->fetch_assoc();
    error_log("User found: " . $user['email'] . " - Status: " . $user['status']);
    
    // Check login attempts for brute force protection
    if ($user['login_attempts'] >= 5) {
        $lastAttempt = strtotime($user['last_login_attempt']);
        $now = time();
        $diff = $now - $lastAttempt;
        
        // Block for 15 minutes after 5 failed attempts
        if ($diff < 900) { // 900 seconds = 15 minutes
            $minutes = ceil((900 - $diff) / 60);
            error_log("Login blocked - Too many attempts for: " . $email);
            header("Location: login.php?error=too_many_attempts&minutes=$minutes");
            exit();
        } else {
            // Reset login attempts after 15 minutes
            $resetStmt = $conn->prepare("UPDATE users SET login_attempts = 0 WHERE id = ?");
            $resetStmt->bind_param("i", $user['id']);
            $resetStmt->execute();
            error_log("Login attempts reset for: " . $email);
        }
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        // Increment login attempts
        $attempts = $user['login_attempts'] + 1;
        $updateStmt = $conn->prepare("
            UPDATE users 
            SET login_attempts = ?, last_login_attempt = NOW() 
            WHERE id = ?
        ");
        $updateStmt->bind_param("ii", $attempts, $user['id']);
        $updateStmt->execute();
        
        error_log("Login failed - Invalid password for: " . $email . " (Attempt " . $attempts . ")");
        header('Location: login.php?error=invalid_credentials');
        exit();
    }
    
    error_log("Password verified successfully for: " . $email);
    
    // Check if email is verified
    if (!$user['email_verified']) {
        error_log("Login blocked - Email not verified: " . $email);
        header('Location: login.php?error=email_not_verified&email=' . urlencode($email));
        exit();
    }
    
    // Check account status
    if ($user['status'] !== 'active') {
        $statusMessage = '';
        switch ($user['status']) {
            case 'suspended':
                $statusMessage = 'suspended';
                break;
            case 'inactive':
                $statusMessage = 'inactive';
                break;
            default:
                $statusMessage = 'unavailable';
        }
        error_log("Login blocked - Account " . $statusMessage . ": " . $email);
        header("Location: login.php?error=account_$statusMessage");
        exit();
    }
    
    // Check if 2FA is enabled
    if ($user['two_factor_enabled']) {
        // Store user ID in session temporarily for 2FA verification
        $_SESSION['2fa_user_id'] = $user['id'];
        $_SESSION['2fa_remember'] = $remember;
        
        error_log("2FA required for: " . $email);
        header('Location: two-factor-verify.php');
        exit();
    }
    
    // Reset login attempts on successful login
    $resetStmt = $conn->prepare("UPDATE users SET login_attempts = 0, last_login = NOW() WHERE id = ?");
    $resetStmt->bind_param("i", $user['id']);
    $resetStmt->execute();
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_first_name'] = $user['first_name'];
    $_SESSION['user_last_name'] = $user['last_name'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    error_log("Login successful for: " . $email . " - User ID: " . $user['id']);
    
    // Set remember me cookie if requested
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $expires = time() + (30 * 24 * 60 * 60); // 30 days
        
        // Store token in database
        $tokenStmt = $conn->prepare("
            INSERT INTO remember_tokens (user_id, token, expires_at) 
            VALUES (?, ?, FROM_UNIXTIME(?))
        ");
        $tokenStmt->bind_param("isi", $user['id'], $token, $expires);
        
        if ($tokenStmt->execute()) {
            // Set secure cookie
            setcookie(
                'remember_token', 
                $token, 
                [
                    'expires' => $expires,
                    'path' => '/',
                    'domain' => '',
                    'secure' => true,
                    'httponly' => true,
                    'samesite' => 'Strict'
                ]
            );
            error_log("Remember me token set for: " . $email);
        }
    }
    
    // Log the login
    $logStmt = $conn->prepare("
        INSERT INTO user_logs (user_id, action, ip_address, user_agent, details) 
        VALUES (?, 'login', ?, ?, ?)
    ");
    
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $details = json_encode([
        'remember' => $remember,
        'timestamp' => date('Y-m-d H:i:s'),
        'method' => 'password'
    ]);
    
    $logStmt->bind_param("isss", $user['id'], $ipAddress, $userAgent, $details);
    $logStmt->execute();
    
    // Check if there's a redirect URL stored
    $redirect = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : 'dashboard.php';
    unset($_SESSION['redirect_after_login']);
    
    error_log("Redirecting to: " . $redirect);
    
    // Redirect to dashboard
    header('Location: ' . $redirect);
    exit();
    
} catch (Exception $e) {
    // Log the error
    error_log("Login system error: " . $e->getMessage());
    error_log("File: " . $e->getFile() . " - Line: " . $e->getLine());
    
    // For debugging - you can see the actual error (remove in production)
    if (isset($_GET['debug'])) {
        die("Debug - Error: " . $e->getMessage() . "<br>File: " . $e->getFile() . "<br>Line: " . $e->getLine());
    }
    
    // Redirect back to login page with generic error
    header('Location: login.php?error=system_error');
    exit();
}
?>