<?php
session_start();
require_once 'functions.php';

class Auth {
    
    public static function register($firstName, $lastName, $email, $password, $phoneNumber, $country) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        // Check if email exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $verificationToken = bin2hex(random_bytes(32));
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, phone_number, country, verification_token) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $firstName, $lastName, $email, $hashedPassword, $phoneNumber, $country, $verificationToken);
        
        if ($stmt->execute()) {
            $userId = $conn->insert_id;
            
            // Create default wallets
            $currencies = ['MWK', 'USD'];
            foreach ($currencies as $currency) {
                $walletStmt = $conn->prepare("INSERT INTO wallets (user_id, currency, balance) VALUES (?, ?, 0.00)");
                $walletStmt->bind_param("is", $userId, $currency);
                $walletStmt->execute();
            }
            
            // Send verification email
            $verificationLink = SITE_URL . "/verify-email.php?token=" . $verificationToken;
            $subject = "Verify Your Email - " . SITE_NAME;
            $message = "<h1>Welcome to " . SITE_NAME . "</h1>";
            $message .= "<p>Please click the link below to verify your email address:</p>";
            $message .= "<p><a href='" . $verificationLink . "'>Verify Email</a></p>";
            
            sendEmail($email, $subject, $message);
            
            return ['success' => true, 'message' => 'Registration successful. Please check your email to verify your account.'];
        }
        
        return ['success' => false, 'message' => 'Registration failed'];
    }
    
    public static function login($email, $password) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                if (!$user['email_verified']) {
                    return ['success' => false, 'message' => 'Please verify your email first'];
                }
                
                if ($user['status'] != 'active') {
                    return ['success' => false, 'message' => 'Your account is not active'];
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_email'] = $user['email'];
                
                return ['success' => true, 'message' => 'Login successful'];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    public static function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    public static function sendPasswordReset($email) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $updateStmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE email = ?");
            $updateStmt->bind_param("sss", $token, $expiry, $email);
            $updateStmt->execute();
            
            $resetLink = SITE_URL . "/reset-password.php?token=" . $token;
            $subject = "Password Reset - " . SITE_NAME;
            $message = "<h1>Password Reset Request</h1>";
            $message .= "<p>Click the link below to reset your password. This link expires in 1 hour.</p>";
            $message .= "<p><a href='" . $resetLink . "'>Reset Password</a></p>";
            
            sendEmail($email, $subject, $message);
        }
        
        // Always return success to prevent email enumeration
        return ['success' => true, 'message' => 'If your email exists, you will receive a password reset link'];
    }
    
    public static function resetPassword($token, $newPassword) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $updateStmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
            $updateStmt->bind_param("si", $hashedPassword, $user['id']);
            
            if ($updateStmt->execute()) {
                return ['success' => true, 'message' => 'Password reset successful'];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid or expired reset token'];
    }
}
?>