<?php
require_once 'db.php';

// Generate unique transaction ID
function generateTransactionId() {
    return 'TXN' . time() . rand(1000, 9999);
}

// Format currency
function formatCurrency($amount, $currency = 'MWK') {
    $symbols = [
        'MWK' => 'MK',
        'USD' => '$',
        'ZAR' => 'R',
        'KES' => 'KSh',
        'TZS' => 'TSh'
    ];
    
    $symbol = isset($symbols[$currency]) ? $symbols[$currency] : $currency;
    
    if ($currency == 'USD') {
        return $symbol . ' ' . number_format($amount, 2);
    } else {
        return $symbol . ' ' . number_format($amount, 2);
    }
}

// Get user by ID
function getUserById($userId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Get user wallet balances
function getUserWallets($userId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM wallets WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $wallets = [];
    while ($row = $result->fetch_assoc()) {
        $wallets[$row['currency']] = $row;
    }
    
    return $wallets;
}

// Get exchange rate
function getExchangeRate($fromCurrency, $toCurrency) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT rate FROM exchange_rates WHERE from_currency = ? AND to_currency = ?");
    $stmt->bind_param("ss", $fromCurrency, $toCurrency);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['rate'];
    }
    
    return null;
}

// Send email (simplified)
function sendEmail($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . SITE_NAME . ' <noreply@ulayapay.com>' . "\r\n";
    
    // In production, use a proper mail library like PHPMailer
    return mail($to, $subject, $message, $headers);
}

// Log transaction
function logTransaction($userId, $type, $amount, $currency, $status, $description = '', $recipientId = null) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $transactionId = generateTransactionId();
    
    $stmt = $conn->prepare("INSERT INTO transactions (transaction_id, user_id, type, amount, currency, recipient_id, status, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sisdsiss", $transactionId, $userId, $type, $amount, $currency, $recipientId, $status, $description);
    
    return $stmt->execute();
}

// Update wallet balance
function updateWalletBalance($userId, $currency, $amount, $operation = 'add') {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    if ($operation == 'add') {
        $stmt = $conn->prepare("UPDATE wallets SET balance = balance + ? WHERE user_id = ? AND currency = ?");
    } else {
        $stmt = $conn->prepare("UPDATE wallets SET balance = balance - ? WHERE user_id = ? AND currency = ? AND balance >= ?");
        $stmt->bind_param("dids", $amount, $userId, $currency, $amount);
    }
    
    if ($operation == 'add') {
        $stmt->bind_param("dis", $amount, $userId, $currency);
    }
    
    return $stmt->execute();
}

// Simulate mobile money deposit
function simulateMobileMoneyDeposit($phoneNumber, $amount, $provider) {
    // This is a simulated integration
    // In production, you would integrate with actual mobile money APIs
    
    $success = rand(0, 10) > 1; // 90% success rate for simulation
    
    if ($success) {
        return [
            'success' => true,
            'message' => "Successfully deposited {$amount} via {$provider}",
            'reference' => 'REF' . time() . rand(100, 999)
        ];
    } else {
        return [
            'success' => false,
            'message' => "Transaction failed. Please try again."
        ];
    }
}

// Simulate mobile money withdrawal
function simulateMobileMoneyWithdrawal($phoneNumber, $amount, $provider) {
    // Similar simulation for withdrawals
    return simulateMobileMoneyDeposit($phoneNumber, $amount, $provider);
}

// Get recent transactions
function getRecentTransactions($userId, $limit = 10) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $transactions = [];
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }
    
    return $transactions;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}
?>