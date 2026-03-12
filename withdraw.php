<?php
require_once 'includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$wallets = getUserWallets($userId);
$error = '';
$success = '';

// Get current balances
$currentMWK = $wallets['MWK']['balance'] ?? 0;
$currentUSD = $wallets['USD']['balance'] ?? 0;

// Withdrawal limits (can be configured in admin panel)
$dailyLimitMWK = 1000000; // 1,000,000 MWK per day
$dailyLimitUSD = 5000; // $5,000 USD per day
$minWithdrawalMWK = 1000; // Minimum 1,000 MWK
$minWithdrawalUSD = 10; // Minimum $10 USD

// Get today's total withdrawals (example - implement actual logic)
$todayTotalMWK = 0; // This would be calculated from database
$todayTotalUSD = 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = floatval($_POST['amount']);
    $currency = $_POST['currency'];
    $provider = $_POST['provider'];
    $phoneNumber = sanitizeInput($_POST['phone_number']);
    
    // Validate
    if ($amount <= 0) {
        $error = 'Please enter a valid amount';
    } elseif ($amount > ($wallets[$currency]['balance'] ?? 0)) {
        $error = 'Insufficient balance';
    } elseif ($currency == 'MWK' && $amount < $minWithdrawalMWK) {
        $error = 'Minimum withdrawal amount is ' . formatCurrency($minWithdrawalMWK, 'MWK');
    } elseif ($currency == 'USD' && $amount < $minWithdrawalUSD) {
        $error = 'Minimum withdrawal amount is ' . formatCurrency($minWithdrawalUSD, 'USD');
    } elseif ($currency == 'MWK' && ($todayTotalMWK + $amount) > $dailyLimitMWK) {
        $error = 'Daily withdrawal limit exceeded. Maximum ' . formatCurrency($dailyLimitMWK, 'MWK') . ' per day';
    } elseif ($currency == 'USD' && ($todayTotalUSD + $amount) > $dailyLimitUSD) {
        $error = 'Daily withdrawal limit exceeded. Maximum ' . formatCurrency($dailyLimitUSD, 'USD') . ' per day';
    } else {
        // Simulate mobile money withdrawal
        $result = simulateMobileMoneyWithdrawal($phoneNumber, $amount, $provider);
        
        if ($result['success']) {
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Update wallet balance
            $updateStmt = $conn->prepare("UPDATE wallets SET balance = balance - ? WHERE user_id = ? AND currency = ? AND balance >= ?");
            $updateStmt->bind_param("dids", $amount, $userId, $currency, $amount);
            
            if ($updateStmt->execute() && $conn->affected_rows > 0) {
                logTransaction($userId, 'withdrawal', $amount, $currency, 'completed', "Withdrawal via {$provider} - Ref: {$result['reference']}");
                $success = "Successfully withdrew " . formatCurrency($amount, $currency) . " from your wallet. Reference: {$result['reference']}";
                
                // Refresh wallet balances
                $wallets = getUserWallets($userId);
                $currentMWK = $wallets['MWK']['balance'] ?? 0;
                $currentUSD = $wallets['USD']['balance'] ?? 0;
            } else {
                $error = 'Failed to process withdrawal';
            }
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw Funds - UlayaPay</title>
    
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
            --gradient-warning: linear-gradient(135deg, #f59e0b, #d97706);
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
        .withdraw-container {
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
            background: var(--gradient-warning);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .balance-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .balance-icon.usd {
            background: var(--gradient-danger);
        }

        .balance-currency {
            font-size: 1rem;
            font-weight: 600;
            color: var(--warning);
            background: rgba(245, 158, 11, 0.1);
            padding: 0.3rem 1rem;
            border-radius: 50px;
        }

        .balance-currency.usd {
            color: var(--danger);
            background: rgba(239, 68, 68, 0.1);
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

        /* Withdraw Form Card */
        .withdraw-card {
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
            color: var(--warning);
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
            color: var(--warning);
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
            border-color: var(--warning);
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1);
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

        /* Provider Cards */
        .provider-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .provider-card {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            padding: 1.5rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .provider-card.selected {
            border-color: var(--warning);
            background: rgba(245, 158, 11, 0.05);
        }

        .provider-card:hover {
            border-color: var(--warning);
            transform: translateY(-5px);
        }

        .provider-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-warning);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .provider-icon i {
            font-size: 2rem;
            color: white;
        }

        .provider-name {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.3rem;
        }

        .provider-desc {
            font-size: 0.8rem;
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
            background: var(--gradient-warning);
            border-color: transparent;
            color: white;
        }

        .quick-amount.max-amount {
            background: rgba(245, 158, 11, 0.1);
            border-color: var(--warning);
            color: var(--warning);
        }

        .quick-amount.max-amount:hover {
            background: var(--gradient-warning);
            color: white;
        }

        /* Limit Info */
        .limit-info {
            background: #f8fafc;
            border-radius: 15px;
            padding: 1rem;
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }

        .limit-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .limit-item:last-child {
            border-bottom: none;
        }

        .limit-label {
            color: #6b7280;
        }

        .limit-value {
            font-weight: 600;
            color: var(--dark);
        }

        .limit-value.warning {
            color: var(--warning);
        }

        /* Fee Info */
        .fee-info {
            background: linear-gradient(135deg, #f8fafc 0%, #eef2f6 100%);
            border-radius: 15px;
            padding: 1rem;
            margin: 1.5rem 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .fee-icon {
            width: 40px;
            height: 40px;
            background: var(--gradient-warning);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .fee-icon i {
            color: white;
            font-size: 1.2rem;
        }

        .fee-details {
            flex: 1;
        }

        .fee-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.2rem;
        }

        .fee-description {
            font-size: 0.9rem;
            color: #6b7280;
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

        /* Withdraw Button */
        .btn-withdraw {
            width: 100%;
            padding: 1.2rem;
            background: var(--gradient-warning);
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

        .btn-withdraw:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(245, 158, 11, 0.4);
        }

        .btn-withdraw:active {
            transform: translateY(0);
        }

        .btn-withdraw:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Recent Withdrawals */
        .recent-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .recent-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .recent-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .recent-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .recent-item:last-child {
            border-bottom: none;
        }

        .recent-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .recent-icon {
            width: 40px;
            height: 40px;
            background: rgba(245, 158, 11, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--warning);
        }

        .recent-details h6 {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.2rem;
        }

        .recent-details p {
            font-size: 0.8rem;
            color: #6b7280;
            margin: 0;
        }

        .recent-amount {
            font-weight: 700;
            color: var(--danger);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .withdraw-container {
                padding: 1rem;
            }

            .withdraw-card {
                padding: 1.5rem;
            }

            .provider-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .quick-amounts {
                justify-content: center;
            }

            .fee-info {
                flex-direction: column;
                text-align: center;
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
                        <a class="nav-link active" href="withdraw.php">
                            <i class="fas fa-arrow-up"></i>Withdraw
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
    <div class="withdraw-container">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <h1><i class="fas fa-arrow-up text-warning me-2"></i>Withdraw Funds</h1>
            <p>Cash out to your mobile money account</p>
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
                <div class="balance-label">Available for withdrawal</div>
            </div>
            <div class="balance-card">
                <div class="balance-header">
                    <div class="balance-icon usd">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <span class="balance-currency usd">USD</span>
                </div>
                <div class="balance-amount"><?php echo formatCurrency($currentUSD, 'USD'); ?></div>
                <div class="balance-label">Available for withdrawal</div>
            </div>
        </div>

        <!-- Withdraw Form -->
        <div class="withdraw-card" data-aos="fade-up" data-aos-delay="150">
            <div class="form-title">
                <i class="fas fa-arrow-up"></i>
                Withdrawal Details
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

            <form method="POST" action="" id="withdrawForm">
                <!-- Mobile Money Provider Selection -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-building"></i>
                        Select Mobile Money Provider
                    </label>
                    <div class="provider-grid">
                        <div class="provider-card" data-provider="Airtel Money" onclick="selectProvider('Airtel Money')">
                            <div class="provider-icon">
                                <i class="fas fa-wifi"></i>
                            </div>
                            <div class="provider-name">Airtel Money</div>
                            <div class="provider-desc">Instant withdrawal</div>
                        </div>
                        <div class="provider-card" data-provider="TNM Mpamba" onclick="selectProvider('TNM Mpamba')">
                            <div class="provider-icon">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <div class="provider-name">TNM Mpamba</div>
                            <div class="provider-desc">Low fees</div>
                        </div>
                        <div class="provider-card" data-provider="M-Pesa" onclick="selectProvider('M-Pesa')">
                            <div class="provider-icon">
                                <i class="fas fa-sim-card"></i>
                            </div>
                            <div class="provider-name">M-Pesa</div>
                            <div class="provider-desc">24/7 service</div>
                        </div>
                    </div>
                    <input type="hidden" name="provider" id="selectedProvider" required>
                </div>

                <!-- Phone Number -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-phone-alt"></i>
                        Mobile Money Phone Number
                    </label>
                    <input type="tel" 
                           name="phone_number" 
                           class="form-control" 
                           placeholder="e.g., 0999123456" 
                           value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>"
                           required 
                           id="phoneNumber">
                    <small class="text-muted">Enter the phone number registered with your mobile money account</small>
                </div>

                <!-- Amount and Currency -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-coins"></i>
                        Amount to Withdraw
                    </label>
                    
                    <!-- Quick Amount Buttons -->
                    <div class="quick-amounts" id="quickAmounts">
                        <span class="quick-amount" data-amount="5000">5,000 MWK</span>
                        <span class="quick-amount" data-amount="10000">10,000 MWK</span>
                        <span class="quick-amount" data-amount="50000">50,000 MWK</span>
                        <span class="quick-amount" data-amount="100000">100,000 MWK</span>
                        <span class="quick-amount max-amount" id="maxAmount">Max Amount</span>
                        
                        <!-- USD quick amounts (hidden by default) -->
                        <span class="quick-amount usd-amount" data-amount="50" style="display: none;">$50</span>
                        <span class="quick-amount usd-amount" data-amount="100" style="display: none;">$100</span>
                        <span class="quick-amount usd-amount" data-amount="500" style="display: none;">$500</span>
                        <span class="quick-amount usd-amount" data-amount="1000" style="display: none;">$1,000</span>
                    </div>

                    <div class="input-group">
                        <input type="number" 
                               name="amount" 
                               class="form-control" 
                               step="0.01" 
                               min="1" 
                               placeholder="Enter amount"
                               value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>"
                               required 
                               id="amount"
                               oninput="updateWithdrawalInfo()">
                        <select name="currency" class="form-select" id="currency" onchange="toggleCurrency(); updateWithdrawalInfo();">
                            <option value="MWK" <?php echo (!isset($_POST['currency']) || $_POST['currency'] == 'MWK') ? 'selected' : ''; ?>>MWK</option>
                            <option value="USD" <?php echo (isset($_POST['currency']) && $_POST['currency'] == 'USD') ? 'selected' : ''; ?>>USD</option>
                        </select>
                    </div>
                </div>

                <!-- Withdrawal Limits Info -->
                <div class="limit-info">
                    <div class="limit-item">
                        <span class="limit-label"><i class="fas fa-check-circle text-success me-1"></i>Minimum</span>
                        <span class="limit-value" id="minAmount"><?php echo formatCurrency($minWithdrawalMWK, 'MWK'); ?></span>
                    </div>
                    <div class="limit-item">
                        <span class="limit-label"><i class="fas fa-exclamation-triangle text-warning me-1"></i>Daily Limit</span>
                        <span class="limit-value" id="dailyLimit"><?php echo formatCurrency($dailyLimitMWK, 'MWK'); ?></span>
                    </div>
                    <div class="limit-item">
                        <span class="limit-label"><i class="fas fa-clock text-info me-1"></i>Remaining Today</span>
                        <span class="limit-value warning" id="remainingLimit">
                            <?php 
                            $remainingMWK = $dailyLimitMWK - $todayTotalMWK;
                            echo formatCurrency($remainingMWK, 'MWK');
                            ?>
                        </span>
                    </div>
                </div>

                <!-- Fee Information -->
                <div class="fee-info">
                    <div class="fee-icon">
                        <i class="fas fa-percent"></i>
                    </div>
                    <div class="fee-details">
                        <div class="fee-title">Withdrawal Fee</div>
                        <div class="fee-description">
                            <span id="feeText">1% fee (minimum 500 MWK, maximum 5,000 MWK)</span>
                        </div>
                    </div>
                </div>

                <!-- Security Notice -->
                <div class="alert alert-warning">
                    <i class="fas fa-shield-alt"></i>
                    <div>
                        <strong>Security Check</strong><br>
                        You will receive an SMS confirmation. Never share your PIN with anyone.
                    </div>
                </div>

                <!-- Withdraw Button -->
                <button type="submit" class="btn-withdraw" id="withdrawBtn">
                    <i class="fas fa-lock"></i>
                    <span>Confirm Withdrawal</span>
                </button>
            </form>
        </div>

        <!-- Recent Withdrawals -->
        <div class="recent-card" data-aos="fade-up" data-aos-delay="200">
            <div class="recent-title">
                <i class="fas fa-history text-warning"></i>
                Recent Withdrawals
            </div>
            <ul class="recent-list">
                <li class="recent-item">
                    <div class="recent-info">
                        <div class="recent-icon">
                            <i class="fas fa-wifi"></i>
                        </div>
                        <div class="recent-details">
                            <h6>Airtel Money</h6>
                            <p><i class="far fa-clock me-1"></i>Today, 09:30 AM</p>
                        </div>
                    </div>
                    <div class="recent-amount">-50,000 MWK</div>
                </li>
                <li class="recent-item">
                    <div class="recent-info">
                        <div class="recent-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <div class="recent-details">
                            <h6>TNM Mpamba</h6>
                            <p><i class="far fa-clock me-1"></i>Yesterday, 2:15 PM</p>
                        </div>
                    </div>
                    <div class="recent-amount">-25,000 MWK</div>
                </li>
                <li class="recent-item">
                    <div class="recent-info">
                        <div class="recent-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="recent-details">
                            <h6>Bank Transfer</h6>
                            <p><i class="far fa-clock me-1"></i>2 days ago</p>
                        </div>
                    </div>
                    <div class="recent-amount">-$200 USD</div>
                </li>
            </ul>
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

        // Provider Selection
        function selectProvider(provider) {
            document.querySelectorAll('.provider-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            const selectedCard = document.querySelector(`[data-provider="${provider}"]`);
            if (selectedCard) {
                selectedCard.classList.add('selected');
            }
            
            document.getElementById('selectedProvider').value = provider;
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
            
            updateWithdrawalInfo();
        }

        // Update withdrawal information based on currency and amount
        function updateWithdrawalInfo() {
            const currency = document.getElementById('currency').value;
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            
            // Update min amount display
            const minMWK = <?php echo $minWithdrawalMWK; ?>;
            const minUSD = <?php echo $minWithdrawalUSD; ?>;
            const dailyLimitMWK = <?php echo $dailyLimitMWK; ?>;
            const dailyLimitUSD = <?php echo $dailyLimitUSD; ?>;
            const remainingMWK = <?php echo $dailyLimitMWK - $todayTotalMWK; ?>;
            const remainingUSD = <?php echo $dailyLimitUSD - $todayTotalUSD; ?>;
            
            document.getElementById('minAmount').textContent = currency === 'USD' ? 
                '$' + minUSD.toFixed(2) : 
                'MK ' + minMWK.toLocaleString();
            
            document.getElementById('dailyLimit').textContent = currency === 'USD' ? 
                '$' + dailyLimitUSD.toLocaleString() : 
                'MK ' + dailyLimitMWK.toLocaleString();
            
            document.getElementById('remainingLimit').textContent = currency === 'USD' ? 
                '$' + remainingUSD.toLocaleString() : 
                'MK ' + remainingMWK.toLocaleString();
            
            // Update fee text
            if (currency === 'USD') {
                const fee = Math.max(1, Math.min(amount * 0.01, 50));
                document.getElementById('feeText').textContent = 
                    `1% fee (minimum $1, maximum $50) - Fee: $${fee.toFixed(2)}`;
            } else {
                const fee = Math.max(500, Math.min(amount * 0.01, 5000));
                document.getElementById('feeText').textContent = 
                    `1% fee (minimum 500 MWK, maximum 5,000 MWK) - Fee: MK ${Math.round(fee).toLocaleString()}`;
            }
        }

        // Quick amount selection
        document.querySelectorAll('.quick-amount').forEach(btn => {
            btn.addEventListener('click', function() {
                if (this.id === 'maxAmount') {
                    setMaxAmount();
                } else {
                    document.getElementById('amount').value = this.dataset.amount;
                }
                updateWithdrawalInfo();
            });
        });

        // Set max amount based on selected currency
        function setMaxAmount() {
            const currency = document.getElementById('currency').value;
            const maxMWK = <?php echo $currentMWK; ?>;
            const maxUSD = <?php echo $currentUSD; ?>;
            const dailyLimitMWK = <?php echo $dailyLimitMWK - $todayTotalMWK; ?>;
            const dailyLimitUSD = <?php echo $dailyLimitUSD - $todayTotalUSD; ?>;
            
            if (currency === 'USD') {
                document.getElementById('amount').value = Math.min(maxUSD, dailyLimitUSD);
            } else {
                document.getElementById('amount').value = Math.min(maxMWK, dailyLimitMWK);
            }
            updateWithdrawalInfo();
        }

        // Form validation and submission
        const withdrawForm = document.getElementById('withdrawForm');
        const withdrawBtn = document.getElementById('withdrawBtn');

        withdrawForm.addEventListener('submit', function(e) {
            const provider = document.getElementById('selectedProvider').value;
            const phoneNumber = document.getElementById('phoneNumber').value;
            const amount = parseFloat(document.getElementById('amount').value);
            const currency = document.getElementById('currency').value;
            const maxMWK = <?php echo $currentMWK; ?>;
            const maxUSD = <?php echo $currentUSD; ?>;
            const minMWK = <?php echo $minWithdrawalMWK; ?>;
            const minUSD = <?php echo $minWithdrawalUSD; ?>;
            
            let isValid = true;
            let errorMessage = '';

            // Validate provider
            if (!provider) {
                isValid = false;
                errorMessage = 'Please select a mobile money provider';
            }

            // Validate phone number
            const phoneRegex = /^[0-9+\-\s]{10,15}$/;
            if (!phoneRegex.test(phoneNumber.replace(/\s/g, ''))) {
                isValid = false;
                errorMessage = 'Please enter a valid phone number';
            }

            // Validate amount
            if (amount <= 0) {
                isValid = false;
                errorMessage = 'Please enter a valid amount';
            } else if (currency === 'USD') {
                if (amount < minUSD) {
                    isValid = false;
                    errorMessage = `Minimum withdrawal amount is $${minUSD}`;
                } else if (amount > maxUSD) {
                    isValid = false;
                    errorMessage = 'Insufficient USD balance';
                }
            } else if (currency === 'MWK') {
                if (amount < minMWK) {
                    isValid = false;
                    errorMessage = `Minimum withdrawal amount is MK ${minMWK.toLocaleString()}`;
                } else if (amount > maxMWK) {
                    isValid = false;
                    errorMessage = 'Insufficient MWK balance';
                }
            }

            if (!isValid) {
                e.preventDefault();
                showNotification(errorMessage, 'error');
            } else {
                // Show loading state
                withdrawBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                withdrawBtn.disabled = true;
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
            
            const withdrawCard = document.querySelector('.withdraw-card');
            withdrawCard.insertBefore(alertDiv, withdrawCard.firstChild.nextSibling);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        // Phone number formatting
        document.getElementById('phoneNumber').addEventListener('input', function(e) {
            let x = e.target.value.replace(/\D/g, '').match(/(\d{0,4})(\d{0,3})(\d{0,4})/);
            e.target.value = !x[2] ? x[1] : '0' + x[1] + ' ' + x[2] + (x[3] ? ' ' + x[3] : '');
        });

        // Input focus effects
        document.querySelectorAll('.form-control, .form-select').forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = '#f59e0b';
            });

            input.addEventListener('blur', function() {
                this.style.borderColor = '#e2e8f0';
            });
        });

        // Initialize with MWK quick amounts visible
        toggleCurrency();
        updateWithdrawalInfo();

        // Set default provider if any
        <?php if (isset($_POST['provider'])): ?>
        selectProvider('<?php echo $_POST['provider']; ?>');
        <?php endif; ?>
    </script>
</body>
</html>