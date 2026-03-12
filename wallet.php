<?php
require_once 'includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$wallets = getUserWallets($userId);
$error = '';
$success = '';

// Get exchange rates
$db = Database::getInstance();
$conn = $db->getConnection();
$ratesStmt = $conn->query("SELECT * FROM exchange_rates ORDER BY from_currency, to_currency");
$exchangeRates = [];
while ($row = $ratesStmt->fetch_assoc()) {
    $exchangeRates[] = $row;
}

// Get total portfolio value in USD
$totalUSD = 0;
foreach ($wallets as $currency => $wallet) {
    if ($currency == 'USD') {
        $totalUSD += $wallet['balance'];
    } else {
        $rate = getExchangeRate($currency, 'USD');
        if ($rate) {
            $totalUSD += $wallet['balance'] * $rate;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['exchange'])) {
    $fromCurrency = $_POST['from_currency'];
    $toCurrency = $_POST['to_currency'];
    $amount = floatval($_POST['amount']);
    
    $rate = getExchangeRate($fromCurrency, $toCurrency);
    
    if (!$rate) {
        $error = 'Exchange rate not available';
    } elseif ($amount <= 0) {
        $error = 'Please enter a valid amount';
    } elseif ($amount > ($wallets[$fromCurrency]['balance'] ?? 0)) {
        $error = 'Insufficient balance';
    } else {
        $convertedAmount = $amount * $rate;
        
        $conn->begin_transaction();
        
        try {
            // Deduct from source currency
            $deductStmt = $conn->prepare("UPDATE wallets SET balance = balance - ? WHERE user_id = ? AND currency = ? AND balance >= ?");
            $deductStmt->bind_param("dids", $amount, $userId, $fromCurrency, $amount);
            
            if (!$deductStmt->execute() || $conn->affected_rows == 0) {
                throw new Exception('Failed to deduct from source wallet');
            }
            
            // Add to target currency
            $addStmt = $conn->prepare("INSERT INTO wallets (user_id, currency, balance) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE balance = balance + ?");
            $addStmt->bind_param("isdd", $userId, $toCurrency, $convertedAmount, $convertedAmount);
            
            if (!$addStmt->execute()) {
                throw new Exception('Failed to credit target wallet');
            }
            
            // Log exchange transaction
            $description = "Exchanged {$amount} {$fromCurrency} to {$convertedAmount} {$toCurrency} (Rate: {$rate})";
            logTransaction($userId, 'exchange', $amount, $fromCurrency, 'completed', $description);
            
            $conn->commit();
            $success = "Successfully exchanged " . formatCurrency($amount, $fromCurrency) . " to " . formatCurrency($convertedAmount, $toCurrency);
            
            // Refresh wallets
            $wallets = getUserWallets($userId);
            
            // Recalculate total
            $totalUSD = 0;
            foreach ($wallets as $currency => $wallet) {
                if ($currency == 'USD') {
                    $totalUSD += $wallet['balance'];
                } else {
                    $rate = getExchangeRate($currency, 'USD');
                    if ($rate) {
                        $totalUSD += $wallet['balance'] * $rate;
                    }
                }
            }
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Exchange failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet & Exchange - UlayaPay</title>
    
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
        .wallet-container {
            padding: 2rem 1.5rem;
            max-width: 1400px;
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

        /* Portfolio Summary */
        .portfolio-card {
            background: var(--gradient);
            border-radius: 30px;
            padding: 2rem;
            color: white;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .portfolio-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .portfolio-card::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -5%;
            width: 250px;
            height: 250px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .portfolio-content {
            position: relative;
            z-index: 2;
        }

        .portfolio-label {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }

        .portfolio-value {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .portfolio-change {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            width: fit-content;
        }

        /* Wallet Grid */
        .wallets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .wallet-card {
            background: white;
            border-radius: 25px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .wallet-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(37, 99, 235, 0.15);
        }

        .wallet-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.1), rgba(124, 58, 237, 0.1));
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .wallet-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
        }

        .wallet-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .wallet-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .wallet-currency {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .wallet-balance {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .wallet-name {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
        }

        .wallet-actions {
            display: flex;
            gap: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .wallet-action-btn {
            flex: 1;
            padding: 0.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            background: transparent;
            color: var(--dark);
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
        }

        .wallet-action-btn:hover {
            background: var(--gradient);
            border-color: transparent;
            color: white;
        }

        /* Exchange Card */
        .exchange-card {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }

        .exchange-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .exchange-title i {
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

        .currency-swap {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 1rem 0;
        }

        .swap-btn {
            width: 50px;
            height: 50px;
            background: var(--gradient);
            border: none;
            border-radius: 50%;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .swap-btn:hover {
            transform: rotate(180deg);
        }

        /* Rate Display */
        .rate-display {
            background: linear-gradient(135deg, #f8fafc 0%, #eef2f6 100%);
            border-radius: 20px;
            padding: 1.5rem;
            margin: 1.5rem 0;
        }

        .rate-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .rate-badge {
            background: var(--gradient);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .rate-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
        }

        .conversion-result {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 2px dashed #e2e8f0;
        }

        .conversion-label {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .conversion-amount {
            font-size: 1.8rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Exchange Button */
        .btn-exchange {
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

        .btn-exchange:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-exchange:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Rates Table */
        .rates-card {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .rates-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .rates-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }

        .rates-table th {
            color: #6b7280;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 0.5rem;
        }

        .rates-table td {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 12px;
            font-weight: 500;
        }

        .rate-up {
            color: var(--success);
        }

        .rate-down {
            color: var(--danger);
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

        .alert-info {
            background: #dbeafe;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .wallet-container {
                padding: 1rem;
            }

            .portfolio-value {
                font-size: 2rem;
            }

            .wallets-grid {
                grid-template-columns: 1fr;
            }

            .exchange-card,
            .rates-card {
                padding: 1.5rem;
            }

            .conversion-amount {
                font-size: 1.3rem;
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
                        <a class="nav-link active" href="wallet.php">
                            <i class="fas fa-wallet"></i>Wallet
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transactions.php">
                            <i class="fas fa-exchange-alt"></i>Transactions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="send-money.php">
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
    <div class="wallet-container">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <h1><i class="fas fa-wallet text-primary me-2"></i>Wallet & Exchange</h1>
            <p>Manage your multi-currency wallets and exchange funds</p>
        </div>

        <!-- Portfolio Summary -->
        <div class="portfolio-card" data-aos="fade-up" data-aos-delay="100">
            <div class="portfolio-content">
                <div class="portfolio-label">Total Portfolio Value (USD)</div>
                <div class="portfolio-value">$<?php echo number_format($totalUSD, 2); ?></div>
                <div class="portfolio-change">
                    <i class="fas fa-arrow-up"></i>
                    <span>+2.4% from last month</span>
                </div>
            </div>
        </div>

        <!-- Wallets Grid -->
        <div class="wallets-grid" data-aos="fade-up" data-aos-delay="150">
            <?php foreach (SUPPORTED_CURRENCIES as $currency): ?>
                <?php if (isset($wallets[$currency])): ?>
                    <div class="wallet-card">
                        <div class="wallet-header">
                            <div class="wallet-icon">
                                <i class="fas fa-<?php echo $currency == 'USD' ? 'dollar-sign' : 'wallet'; ?>"></i>
                            </div>
                            <span class="wallet-currency"><?php echo $currency; ?></span>
                        </div>
                        <div class="wallet-balance"><?php echo formatCurrency($wallets[$currency]['balance'], $currency); ?></div>
                        <div class="wallet-name">
                            <?php 
                            echo match($currency) {
                                'MWK' => 'Malawi Kwacha',
                                'USD' => 'US Dollar',
                                'ZAR' => 'South African Rand',
                                'KES' => 'Kenyan Shilling',
                                'TZS' => 'Tanzanian Shilling',
                                'UGX' => 'Ugandan Shilling',
                                default => $currency
                            };
                            ?>
                        </div>
                        <div class="wallet-actions">
                            <a href="deposit.php?currency=<?php echo $currency; ?>" class="wallet-action-btn">
                                <i class="fas fa-arrow-down me-1"></i>Deposit
                            </a>
                            <a href="withdraw.php?currency=<?php echo $currency; ?>" class="wallet-action-btn">
                                <i class="fas fa-arrow-up me-1"></i>Withdraw
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <!-- Exchange Section -->
        <div class="exchange-card" data-aos="fade-up" data-aos-delay="200">
            <div class="exchange-title">
                <i class="fas fa-exchange-alt"></i>
                Currency Exchange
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

            <form method="POST" action="" id="exchangeForm">
                <!-- From Currency -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-arrow-right"></i>
                        From
                    </label>
                    <select name="from_currency" class="form-select" id="fromCurrency" required>
                        <option value="" disabled selected>Select currency to exchange from</option>
                        <?php foreach ($wallets as $currency => $wallet): ?>
                            <?php if ($wallet['balance'] > 0): ?>
                                <option value="<?php echo $currency; ?>" data-balance="<?php echo $wallet['balance']; ?>">
                                    <?php echo $currency; ?> - <?php echo formatCurrency($wallet['balance'], $currency); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Swap Button -->
                <div class="currency-swap">
                    <button type="button" class="swap-btn" onclick="swapCurrencies()">
                        <i class="fas fa-exchange-alt"></i>
                    </button>
                </div>

                <!-- To Currency -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-arrow-left"></i>
                        To
                    </label>
                    <select name="to_currency" class="form-select" id="toCurrency" required>
                        <option value="" disabled selected>Select currency to exchange to</option>
                        <?php foreach (SUPPORTED_CURRENCIES as $currency): ?>
                            <option value="<?php echo $currency; ?>"><?php echo $currency; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Amount -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-coins"></i>
                        Amount to Exchange
                    </label>
                    <input type="number" 
                           name="amount" 
                           class="form-control" 
                           step="0.01" 
                           min="0.01" 
                           placeholder="Enter amount"
                           id="exchangeAmount"
                           oninput="updateExchangeRate()"
                           required>
                </div>

                <!-- Rate Display -->
                <div class="rate-display" id="rateDisplay" style="display: none;">
                    <div class="rate-info">
                        <span class="rate-badge" id="ratePair">MWK → USD</span>
                        <span class="rate-value" id="rateValue">1 MWK = 0.00098 USD</span>
                    </div>
                    <div class="conversion-result">
                        <span class="conversion-label">You will receive</span>
                        <span class="conversion-amount" id="convertedAmount">$0.00</span>
                    </div>
                </div>

                <!-- Available Balance Info -->
                <div class="alert alert-info" id="balanceInfo" style="display: none;">
                    <i class="fas fa-info-circle"></i>
                    <span id="balanceText"></span>
                </div>

                <!-- Exchange Button -->
                <button type="submit" name="exchange" class="btn-exchange" id="exchangeBtn">
                    <i class="fas fa-exchange-alt"></i>
                    Exchange Currency
                </button>
            </form>
        </div>

        <!-- Exchange Rates Table -->
        <div class="rates-card" data-aos="fade-up" data-aos-delay="250">
            <div class="rates-title">
                <i class="fas fa-chart-line"></i>
                Current Exchange Rates
            </div>
            <div class="table-responsive">
                <table class="rates-table">
                    <thead>
                        <tr>
                            <th>From</th>
                            <th>To</th>
                            <th>Rate</th>
                            <th>Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exchangeRates as $rate): ?>
                            <tr>
                                <td><strong><?php echo $rate['from_currency']; ?></strong></td>
                                <td><?php echo $rate['to_currency']; ?></td>
                                <td>1 <?php echo $rate['from_currency']; ?> = <?php echo number_format($rate['rate'], 4); ?> <?php echo $rate['to_currency']; ?></td>
                                <td class="rate-up">
                                    <i class="fas fa-arrow-up"></i> +0.5%
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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

        // Exchange rates data (in production, fetch from database)
        const rates = {
            'MWK_USD': 0.00098,
            'USD_MWK': 1020.50,
            'MWK_ZAR': 0.018,
            'ZAR_MWK': 55.50,
            'USD_ZAR': 18.75,
            'ZAR_USD': 0.053,
            'MWK_KES': 0.075,
            'KES_MWK': 13.33,
            'USD_KES': 128.50,
            'KES_USD': 0.0078
        };

        const fromSelect = document.getElementById('fromCurrency');
        const toSelect = document.getElementById('toCurrency');
        const amountInput = document.getElementById('exchangeAmount');
        const rateDisplay = document.getElementById('rateDisplay');
        const ratePair = document.getElementById('ratePair');
        const rateValue = document.getElementById('rateValue');
        const convertedAmount = document.getElementById('convertedAmount');
        const balanceInfo = document.getElementById('balanceInfo');
        const balanceText = document.getElementById('balanceText');
        const exchangeBtn = document.getElementById('exchangeBtn');

        // Update exchange rate when inputs change
        function updateExchangeRate() {
            const from = fromSelect.value;
            const to = toSelect.value;
            const amount = parseFloat(amountInput.value) || 0;
            
            if (from && to && amount > 0) {
                const key = from + '_' + to;
                const rate = rates[key];
                
                if (rate) {
                    // Get available balance
                    const selectedOption = fromSelect.options[fromSelect.selectedIndex];
                    const availableBalance = parseFloat(selectedOption.dataset.balance || 0);
                    
                    // Update rate display
                    ratePair.textContent = `${from} → ${to}`;
                    rateValue.textContent = `1 ${from} = ${rate.toFixed(4)} ${to}`;
                    
                    const converted = amount * rate;
                    convertedAmount.textContent = converted.toFixed(2) + ' ' + to;
                    
                    // Show rate display
                    rateDisplay.style.display = 'block';
                    
                    // Show balance info
                    balanceInfo.style.display = 'flex';
                    balanceText.innerHTML = `Available ${from} balance: ${availableBalance.toFixed(2)} ${from}`;
                    
                    // Check if amount exceeds balance
                    if (amount > availableBalance) {
                        balanceInfo.className = 'alert alert-danger';
                        balanceInfo.innerHTML = `
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Insufficient balance! You have ${availableBalance.toFixed(2)} ${from} available.</span>
                        `;
                        exchangeBtn.disabled = true;
                    } else {
                        balanceInfo.className = 'alert alert-info';
                        balanceInfo.innerHTML = `
                            <i class="fas fa-info-circle"></i>
                            <span>Available ${from} balance: ${availableBalance.toFixed(2)} ${from}</span>
                        `;
                        exchangeBtn.disabled = false;
                    }
                } else {
                    rateDisplay.style.display = 'none';
                    balanceInfo.style.display = 'none';
                }
            } else {
                rateDisplay.style.display = 'none';
                balanceInfo.style.display = 'none';
            }
        }

        // Swap currencies
        function swapCurrencies() {
            const fromValue = fromSelect.value;
            const toValue = toSelect.value;
            
            if (fromValue && toValue) {
                fromSelect.value = toValue;
                toSelect.value = fromValue;
                updateExchangeRate();
            }
        }

        // Event listeners
        fromSelect.addEventListener('change', updateExchangeRate);
        toSelect.addEventListener('change', updateExchangeRate);
        amountInput.addEventListener('input', updateExchangeRate);

        // Form validation
        document.getElementById('exchangeForm').addEventListener('submit', function(e) {
            const from = fromSelect.value;
            const to = toSelect.value;
            const amount = parseFloat(amountInput.value) || 0;
            
            if (from === to) {
                e.preventDefault();
                showNotification('Please select different currencies to exchange', 'error');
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
            
            const exchangeCard = document.querySelector('.exchange-card');
            exchangeCard.insertBefore(alertDiv, exchangeCard.firstChild.nextSibling);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
    </script>
</body>
</html>