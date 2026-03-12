<?php
require_once 'includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$wallets = getUserWallets($userId);
$error = '';
$success = '';

// Get recent recipients (you would implement this from your database)
$recentRecipients = []; // This would be populated from actual data

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $recipientEmail = sanitizeInput($_POST['recipient_email']);
    $amount = floatval($_POST['amount']);
    $currency = $_POST['currency'];
    $description = sanitizeInput($_POST['description']);
    
    // Validate
    if ($amount <= 0) {
        $error = 'Please enter a valid amount';
    } elseif ($amount > ($wallets[$currency]['balance'] ?? 0)) {
        $error = 'Insufficient balance';
    } else {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        // Find recipient
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email FROM users WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $recipientEmail);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($recipient = $result->fetch_assoc()) {
            if ($recipient['id'] == $userId) {
                $error = 'Cannot send money to yourself';
            } else {
                // Start transaction
                $conn->begin_transaction();
                
                try {
                    // Deduct from sender
                    $deductStmt = $conn->prepare("UPDATE wallets SET balance = balance - ? WHERE user_id = ? AND currency = ? AND balance >= ?");
                    $deductStmt->bind_param("dids", $amount, $userId, $currency, $amount);
                    
                    if (!$deductStmt->execute() || $conn->affected_rows == 0) {
                        throw new Exception('Failed to deduct amount');
                    }
                    
                    // Add to recipient
                    $addStmt = $conn->prepare("UPDATE wallets SET balance = balance + ? WHERE user_id = ? AND currency = ?");
                    $addStmt->bind_param("dis", $amount, $recipient['id'], $currency);
                    
                    if (!$addStmt->execute()) {
                        throw new Exception('Failed to credit recipient');
                    }
                    
                    // Log transactions
                    logTransaction($userId, 'send', $amount, $currency, 'completed', "Sent to {$recipient['email']}", $recipient['id']);
                    logTransaction($recipient['id'], 'receive', $amount, $currency, 'completed', "Received from {$_SESSION['user_email']}", $userId);
                    
                    $conn->commit();
                    $success = "Successfully sent " . formatCurrency($amount, $currency) . " to {$recipient['first_name']} {$recipient['last_name']}";
                    
                    // Refresh wallet balances
                    $wallets = getUserWallets($userId);
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = 'Transaction failed. Please try again.';
                }
            }
        } else {
            $error = 'Recipient not found';
        }
    }
}

// Get current balances
$currentMWK = $wallets['MWK']['balance'] ?? 0;
$currentUSD = $wallets['USD']['balance'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Money - UlayaPay</title>
    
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
        }

        body {
            background: #f3f4f6;
            min-height: 100vh;
        }

        /* Navigation */
        .navbar {
            background: white !important;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.05);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .nav-link {
            font-weight: 500;
            color: var(--dark) !important;
            margin: 0 0.5rem;
            padding: 0.5rem 1rem !important;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary) !important;
        }

        .nav-link i {
            margin-right: 0.5rem;
        }

        .user-dropdown {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(37, 99, 235, 0.1);
            border-radius: 50px;
            color: var(--primary);
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .user-dropdown:hover {
            background: var(--gradient);
            color: white !important;
        }

        .user-dropdown img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }

        /* Main Container */
        .send-container {
            padding: 2rem 1.5rem;
            max-width: 1200px;
            margin: 80px auto 0;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #6b7280;
            font-size: 1rem;
        }

        /* Balance Cards */
        .balance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .balance-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .balance-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(37, 99, 235, 0.15);
        }

        .balance-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .balance-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .balance-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .balance-usd-icon {
            background: var(--gradient-success);
        }

        .balance-currency {
            font-size: 1rem;
            font-weight: 600;
            color: var(--primary);
            background: rgba(37, 99, 235, 0.1);
            padding: 0.3rem 1rem;
            border-radius: 50px;
        }

        .balance-amount {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.3rem;
        }

        .balance-label {
            color: #6b7280;
            font-size: 0.9rem;
        }

        /* Send Form Card */
        .send-card {
            background: white;
            border-radius: 30px;
            padding: 2.5rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }

        .form-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-title i {
            color: var(--primary);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label i {
            color: var(--primary);
            font-size: 1rem;
        }

        .form-control, .form-select {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .form-control.is-invalid, .form-select.is-invalid {
            border-color: var(--danger);
        }

        .input-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .input-group .form-control {
            flex: 1;
        }

        .input-group .form-select {
            width: 100px;
        }

        /* Recent Recipients */
        .recipients-section {
            margin-bottom: 1.5rem;
        }

        .recipients-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .recipients-grid {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .recipient-chip {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .recipient-chip:hover {
            border-color: var(--primary);
            background: rgba(37, 99, 235, 0.05);
        }

        .recipient-avatar {
            width: 30px;
            height: 30px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .recipient-info {
            font-size: 0.9rem;
        }

        .recipient-name {
            font-weight: 600;
            color: var(--dark);
        }

        .recipient-email {
            font-size: 0.7rem;
            color: #6b7280;
        }

        /* Quick Amounts */
        .quick-amounts {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .quick-amount {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            padding: 0.5rem 1.5rem;
            font-weight: 600;
            color: var(--dark);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .quick-amount:hover {
            background: var(--gradient);
            border-color: transparent;
            color: white;
        }

        .quick-amount.max-amount {
            background: rgba(37, 99, 235, 0.1);
            border-color: var(--primary);
            color: var(--primary);
        }

        .quick-amount.max-amount:hover {
            background: var(--gradient);
            color: white;
        }

        /* Balance Info */
        .balance-info {
            background: #f8fafc;
            border-radius: 15px;
            padding: 1rem;
            margin-top: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .balance-info-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .balance-info-item i {
            color: var(--primary);
        }

        .balance-info-item span {
            font-weight: 600;
            color: var(--dark);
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

        /* Send Button */
        .btn-send {
            width: 100%;
            padding: 1.2rem;
            background: var(--gradient);
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-send:active {
            transform: translateY(0);
        }

        .btn-send:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Transaction Preview */
        .transaction-preview {
            background: linear-gradient(135deg, #f8fafc 0%, #eef2f6 100%);
            border-radius: 20px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .preview-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .preview-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .preview-item {
            background: white;
            border-radius: 12px;
            padding: 1rem;
        }

        .preview-label {
            font-size: 0.8rem;
            color: #6b7280;
            margin-bottom: 0.3rem;
        }

        .preview-value {
            font-weight: 700;
            color: var(--dark);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .send-container {
                padding: 1rem;
            }

            .send-card {
                padding: 1.5rem;
            }

            .preview-details {
                grid-template-columns: 1fr;
            }

            .recipients-grid {
                flex-direction: column;
            }

            .recipient-chip {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">UlayaPay</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-home"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="wallet.php">
                            <i class="fas fa-wallet"></i>Wallet
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transactions.php">
                            <i class="fas fa-exchange-alt"></i>Transactions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="send-money.php">
                            <i class="fas fa-paper-plane"></i>Send
                        </a>
                    </li>
                </ul>
                <div class="dropdown">
                    <a href="#" class="user-dropdown text-decoration-none" id="userDropdown" data-bs-toggle="dropdown">
                        <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="User">
                        <span><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>Profile</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Settings</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-question-circle me-2"></i>Help</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="send-container">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <h1><i class="fas fa-paper-plane text-primary me-2"></i>Send Money</h1>
            <p>Transfer funds instantly to any UlayaPay user</p>
        </div>

        <!-- Current Balances -->
        <div class="balance-grid" data-aos="fade-up" data-aos-delay="100">
            <div class="balance-card">
                <div class="balance-header">
                    <div class="balance-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <span class="balance-currency">MWK</span>
                </div>
                <div class="balance-amount"><?php echo formatCurrency($currentMWK, 'MWK'); ?></div>
                <div class="balance-label">Available Balance</div>
            </div>
            <div class="balance-card">
                <div class="balance-header">
                    <div class="balance-icon balance-usd-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <span class="balance-currency">USD</span>
                </div>
                <div class="balance-amount"><?php echo formatCurrency($currentUSD, 'USD'); ?></div>
                <div class="balance-label">Available Balance</div>
            </div>
        </div>

        <!-- Send Form -->
        <div class="send-card" data-aos="fade-up" data-aos-delay="150">
            <div class="form-title">
                <i class="fas fa-paper-plane"></i>
                Transfer Details
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="sendForm">
                <!-- Recent Recipients (Example - replace with actual data) -->
                <div class="recipients-section">
                    <div class="recipients-title">Recent Recipients</div>
                    <div class="recipients-grid">
                        <div class="recipient-chip" onclick="setRecipient('john@example.com', 'John Doe')">
                            <div class="recipient-avatar">JD</div>
                            <div class="recipient-info">
                                <div class="recipient-name">John Doe</div>
                                <div class="recipient-email">john@example.com</div>
                            </div>
                        </div>
                        <div class="recipient-chip" onclick="setRecipient('jane@example.com', 'Jane Smith')">
                            <div class="recipient-avatar">JS</div>
                            <div class="recipient-info">
                                <div class="recipient-name">Jane Smith</div>
                                <div class="recipient-email">jane@example.com</div>
                            </div>
                        </div>
                        <div class="recipient-chip" onclick="setRecipient('peter@example.com', 'Peter Jones')">
                            <div class="recipient-avatar">PJ</div>
                            <div class="recipient-info">
                                <div class="recipient-name">Peter Jones</div>
                                <div class="recipient-email">peter@example.com</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recipient Email -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-envelope"></i>
                        Recipient Email
                    </label>
                    <input type="email" 
                           name="recipient_email" 
                           class="form-control" 
                           placeholder="e.g., recipient@example.com" 
                           value="<?php echo isset($_POST['recipient_email']) ? htmlspecialchars($_POST['recipient_email']) : ''; ?>"
                           required 
                           id="recipientEmail">
                </div>

                <!-- Amount and Currency -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-coins"></i>
                        Amount to Send
                    </label>
                    
                    <!-- Quick Amount Buttons -->
                    <div class="quick-amounts" id="quickAmounts">
                        <span class="quick-amount" data-amount="1000">1,000 MWK</span>
                        <span class="quick-amount" data-amount="5000">5,000 MWK</span>
                        <span class="quick-amount" data-amount="10000">10,000 MWK</span>
                        <span class="quick-amount" data-amount="50000">50,000 MWK</span>
                        <span class="quick-amount max-amount" id="maxAmount">Max Amount</span>
                        
                        <!-- USD quick amounts (hidden by default) -->
                        <span class="quick-amount usd-amount" data-amount="10" style="display: none;">$10</span>
                        <span class="quick-amount usd-amount" data-amount="50" style="display: none;">$50</span>
                        <span class="quick-amount usd-amount" data-amount="100" style="display: none;">$100</span>
                        <span class="quick-amount usd-amount" data-amount="500" style="display: none;">$500</span>
                    </div>

                    <div class="input-group">
                        <input type="number" 
                               name="amount" 
                               class="form-control" 
                               step="0.01" 
                               min="0.01" 
                               placeholder="Enter amount"
                               value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>"
                               required 
                               id="amount"
                               oninput="updatePreview()">
                        <select name="currency" class="form-select" id="currency" onchange="toggleCurrency(); updatePreview();">
                            <option value="MWK" <?php echo (!isset($_POST['currency']) || $_POST['currency'] == 'MWK') ? 'selected' : ''; ?>>MWK</option>
                            <option value="USD" <?php echo (isset($_POST['currency']) && $_POST['currency'] == 'USD') ? 'selected' : ''; ?>>USD</option>
                        </select>
                    </div>

                    <!-- Balance Info -->
                    <div class="balance-info">
                        <div class="balance-info-item">
                            <i class="fas fa-wallet"></i>
                            <span>Available MWK: <?php echo formatCurrency($currentMWK, 'MWK'); ?></span>
                        </div>
                        <div class="balance-info-item">
                            <i class="fas fa-dollar-sign"></i>
                            <span>Available USD: <?php echo formatCurrency($currentUSD, 'USD'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-pencil-alt"></i>
                        Description (Optional)
                    </label>
                    <textarea name="description" 
                              class="form-control" 
                              rows="3" 
                              placeholder="What's this payment for? e.g., Rent, Dinner, Gift, etc."
                              oninput="updatePreview()"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>

                <!-- Transaction Preview -->
                <div class="transaction-preview" id="transactionPreview">
                    <div class="preview-title">
                        <i class="fas fa-eye"></i>
                        Transaction Preview
                    </div>
                    <div class="preview-details">
                        <div class="preview-item">
                            <div class="preview-label">Amount</div>
                            <div class="preview-value" id="previewAmount">- MWK 0.00</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-label">Fee</div>
                            <div class="preview-value" id="previewFee">Free</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-label">Total Deduction</div>
                            <div class="preview-value" id="previewTotal">MWK 0.00</div>
                        </div>
                        <div class="preview-item">
                            <div class="preview-label">Description</div>
                            <div class="preview-value" id="previewDesc">-</div>
                        </div>
                    </div>
                </div>

                <!-- Warning for low balance -->
                <div class="alert alert-warning" id="lowBalanceWarning" style="display: none;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Warning: Amount exceeds your available balance!</span>
                </div>

                <!-- Send Button -->
                <button type="submit" class="btn-send" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send Money Now</span>
                </button>
            </form>
        </div>

        <!-- Help Card -->
        <div class="send-card" data-aos="fade-up" data-aos-delay="200">
            <div class="form-title">
                <i class="fas fa-question-circle text-primary"></i>
                Need Help?
            </div>
            <div class="row g-4">
                <div class="col-md-4 text-center">
                    <i class="fas fa-bolt fa-2x text-primary mb-3"></i>
                    <h6>Instant Transfer</h6>
                    <p class="text-muted small">Money is sent instantly to recipient</p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="fas fa-shield-alt fa-2x text-primary mb-3"></i>
                    <h6>Secure Transaction</h6>
                    <p class="text-muted small">End-to-end encryption for all transfers</p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="fas fa-clock fa-2x text-primary mb-3"></i>
                    <h6>24/7 Support</h6>
                    <p class="text-muted small">Contact us anytime for assistance</p>
                </div>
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
            once: true,
            offset: 50
        });

        // Set recipient from recent list
        function setRecipient(email, name) {
            document.getElementById('recipientEmail').value = email;
            showNotification(`Recipient set to ${name}`, 'success');
        }

        // Toggle currency and quick amounts
        function toggleCurrency() {
            const currency = document.getElementById('currency').value;
            const mwkAmounts = document.querySelectorAll('.quick-amount:not(.usd-amount):not(#maxAmount)');
            const usdAmounts = document.querySelectorAll('.usd-amount');
            
            if (currency === 'USD') {
                mwkAmounts.forEach(el => el.style.display = 'none');
                usdAmounts.forEach(el => el.style.display = 'inline-block');
            } else {
                mwkAmounts.forEach(el => el.style.display = 'inline-block');
                usdAmounts.forEach(el => el.style.display = 'none');
            }
            
            updatePreview();
        }

        // Quick amount selection
        document.querySelectorAll('.quick-amount').forEach(btn => {
            btn.addEventListener('click', function() {
                if (this.id === 'maxAmount') {
                    setMaxAmount();
                } else {
                    document.getElementById('amount').value = this.dataset.amount;
                }
                updatePreview();
            });
        });

        // Set max amount based on selected currency
        function setMaxAmount() {
            const currency = document.getElementById('currency').value;
            const maxMWK = <?php echo $currentMWK; ?>;
            const maxUSD = <?php echo $currentUSD; ?>;
            
            document.getElementById('amount').value = currency === 'USD' ? maxUSD : maxMWK;
            updatePreview();
        }

        // Update transaction preview
        function updatePreview() {
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            const currency = document.getElementById('currency').value;
            const description = document.querySelector('textarea[name="description"]').value || '-';
            const maxMWK = <?php echo $currentMWK; ?>;
            const maxUSD = <?php echo $currentUSD; ?>;
            
            // Format amount for preview
            const formattedAmount = amount.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            
            document.getElementById('previewAmount').textContent = `- ${currency} ${formattedAmount}`;
            document.getElementById('previewTotal').textContent = `${currency} ${formattedAmount}`;
            document.getElementById('previewDesc').textContent = description.substring(0, 30) + (description.length > 30 ? '...' : '');
            
            // Check for low balance
            const lowBalanceWarning = document.getElementById('lowBalanceWarning');
            if ((currency === 'USD' && amount > maxUSD) || (currency === 'MWK' && amount > maxMWK)) {
                lowBalanceWarning.style.display = 'flex';
            } else {
                lowBalanceWarning.style.display = 'none';
            }
        }

        // Form validation and submission
        const sendForm = document.getElementById('sendForm');
        const sendBtn = document.getElementById('sendBtn');

        sendForm.addEventListener('submit', function(e) {
            const recipientEmail = document.getElementById('recipientEmail').value;
            const amount = parseFloat(document.getElementById('amount').value);
            const currency = document.getElementById('currency').value;
            const maxMWK = <?php echo $currentMWK; ?>;
            const maxUSD = <?php echo $currentUSD; ?>;
            
            let isValid = true;
            let errorMessage = '';

            // Validate email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(recipientEmail)) {
                isValid = false;
                errorMessage = 'Please enter a valid email address';
            }

            // Validate amount
            if (amount <= 0) {
                isValid = false;
                errorMessage = 'Please enter a valid amount';
            } else if (currency === 'USD' && amount > maxUSD) {
                isValid = false;
                errorMessage = 'Insufficient USD balance';
            } else if (currency === 'MWK' && amount > maxMWK) {
                isValid = false;
                errorMessage = 'Insufficient MWK balance';
            }

            if (!isValid) {
                e.preventDefault();
                showNotification(errorMessage, 'error');
            } else {
                // Show loading state
                sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                sendBtn.disabled = true;
            }
        });

        // Notification function
        function showNotification(message, type = 'success') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type === 'success' ? 'success' : 'danger'}`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            const sendCard = document.querySelector('.send-card');
            sendCard.insertBefore(alertDiv, sendCard.firstChild.nextSibling);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        // Input focus effects
        document.querySelectorAll('.form-control, .form-select').forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = '#2563eb';
            });

            input.addEventListener('blur', function() {
                this.style.borderColor = '#e2e8f0';
            });
        });

        // Initialize with correct currency display
        toggleCurrency();
        updatePreview();
    </script>
</body>
</html>