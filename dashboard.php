<?php
require_once 'includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$wallets = getUserWallets($userId);
$recentTransactions = getRecentTransactions($userId, 5);

// Get total balance in USD equivalent (simplified)
$totalBalanceUSD = ($wallets['MWK']['balance'] ?? 0) * 0.00098 + ($wallets['USD']['balance'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - UlayaPay</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            --gradient-warning: linear-gradient(135deg, #f59e0b, #d97706);
            --gradient-danger: linear-gradient(135deg, #ef4444, #dc2626);
        }

        * {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f3f4f6;
            min-height: 100vh;
        }

        /* Modern Navigation */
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

        /* Dashboard Content */
        .dashboard-container {
            padding: 2rem 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Welcome Card */
        .welcome-card {
            background: var(--gradient);
            border-radius: 30px;
            padding: 2rem;
            color: white;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: rotate(30deg);
        }

        .welcome-card::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -5%;
            width: 250px;
            height: 250px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .welcome-content {
            position: relative;
            z-index: 2;
        }

        .welcome-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .welcome-subtitle {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0;
        }

        .date-badge {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        /* Balance Cards */
        .balance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .balance-card {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .balance-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(37, 99, 235, 0.15);
        }

        .balance-card.mwk::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.1), rgba(124, 58, 237, 0.1));
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .balance-card.usd::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(5, 150, 105, 0.1));
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .balance-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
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
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .balance-label {
            color: #6b7280;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .balance-label i {
            color: var(--success);
        }

        .total-balance {
            background: var(--gradient);
            color: white;
        }

        .total-balance .balance-amount {
            color: white;
        }

        .total-balance .balance-label {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
        }

        .section-title a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            transition: color 0.3s ease;
        }

        .section-title a:hover {
            color: var(--secondary);
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .action-card {
            background: #f8fafc;
            border-radius: 20px;
            padding: 1.5rem 1rem;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .action-card:hover {
            background: white;
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.1);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .action-icon i {
            font-size: 1.8rem;
            color: white;
        }

        .action-card h4 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.3rem;
        }

        .action-card p {
            font-size: 0.8rem;
            color: #6b7280;
            margin: 0;
        }

        /* Chart and Transactions */
        .row-custom {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .chart-container {
            position: relative;
            height: 250px;
            margin-top: 1rem;
        }

        /* Recent Transactions */
        .transactions-card {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .transaction-list {
            margin-top: 1rem;
        }

        .transaction-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .transaction-item:hover {
            background: #f8fafc;
            border-color: rgba(37, 99, 235, 0.1);
        }

        .transaction-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
        }

        .transaction-icon.send {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .transaction-icon.receive {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .transaction-icon.deposit {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
        }

        .transaction-icon.withdrawal {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .transaction-icon i {
            font-size: 1.3rem;
        }

        .transaction-details {
            flex: 1;
        }

        .transaction-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.2rem;
        }

        .transaction-date {
            font-size: 0.8rem;
            color: #6b7280;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .transaction-amount {
            font-weight: 700;
            font-size: 1.1rem;
        }

        .transaction-amount.positive {
            color: var(--success);
        }

        .transaction-amount.negative {
            color: var(--danger);
        }

        .transaction-status {
            font-size: 0.7rem;
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        .status-completed {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-failed {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .view-all-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.5rem;
            background: var(--gradient);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .view-all-btn:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #e2e8f0;
            margin-bottom: 1rem;
        }

        .empty-state p {
            color: #94a3b8;
            font-size: 1rem;
            margin-bottom: 1.5rem;
        }

        .empty-state .btn {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .empty-state .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .row-custom {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }

            .welcome-title {
                font-size: 1.5rem;
            }

            .balance-grid {
                grid-template-columns: 1fr;
            }

            .action-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .balance-amount {
                font-size: 1.8rem;
            }
        }

        /* Animations */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-slide-in {
            animation: slideIn 0.5s ease forwards;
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
                        <a class="nav-link active" href="dashboard.php">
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
                        <a class="nav-link" href="#">
                            <i class="fas fa-chart-line"></i>Analytics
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

    <!-- Main Dashboard Content -->
    <div class="dashboard-container" style="margin-top: 80px;">
        <!-- Welcome Card -->
        <div class="welcome-card" data-aos="fade-up">
            <div class="welcome-content">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="welcome-title">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>! 👋</h1>
                        <p class="welcome-subtitle">Here's what's happening with your finances today.</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="date-badge">
                            <i class="far fa-calendar-alt"></i>
                            <?php echo date('l, F j, Y'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Balance Cards -->
        <div class="balance-grid" data-aos="fade-up" data-aos-delay="100">
            <!-- MWK Balance -->
            <div class="balance-card mwk">
                <div class="balance-header">
                    <div class="balance-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <span class="balance-currency">MWK</span>
                </div>
                <div class="balance-amount"><?php echo formatCurrency($wallets['MWK']['balance'] ?? 0, 'MWK'); ?></div>
                <div class="balance-label">
                    <i class="fas fa-arrow-up text-success"></i>
                    <span>Malawi Kwacha</span>
                </div>
            </div>

            <!-- USD Balance -->
            <div class="balance-card usd">
                <div class="balance-header">
                    <div class="balance-icon balance-usd-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <span class="balance-currency">USD</span>
                </div>
                <div class="balance-amount"><?php echo formatCurrency($wallets['USD']['balance'] ?? 0, 'USD'); ?></div>
                <div class="balance-label">
                    <i class="fas fa-arrow-up text-success"></i>
                    <span>US Dollar</span>
                </div>
            </div>

            <!-- Total Balance (USD Equivalent) -->
            <div class="balance-card total-balance">
                <div class="balance-header">
                    <div class="balance-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <span class="balance-currency">TOTAL</span>
                </div>
                <div class="balance-amount">$<?php echo number_format($totalBalanceUSD, 2); ?></div>
                <div class="balance-label">
                    <i class="fas fa-globe"></i>
                    <span>Total Portfolio (USD)</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions" data-aos="fade-up" data-aos-delay="150">
            <div class="section-title">
                <h3><i class="fas fa-bolt me-2 text-primary"></i>Quick Actions</h3>
                <a href="#">View All Services <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
            <div class="action-grid">
                <a href="send-money.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <h4>Send Money</h4>
                    <p>Transfer to users</p>
                </a>
                <a href="deposit.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <h4>Deposit</h4>
                    <p>Add funds</p>
                </a>
                <a href="withdraw.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <h4>Withdraw</h4>
                    <p>Cash out</p>
                </a>
                <a href="wallet.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <h4>Exchange</h4>
                    <p>Convert currency</p>
                </a>
                <a href="#" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <h4>Pay Bills</h4>
                    <p>Utilities & more</p>
                </a>
                <a href="#" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h4>Mobile Money</h4>
                    <p>Airtime & bundles</p>
                </a>
            </div>
        </div>

        <!-- Chart and Recent Transactions -->
        <div class="row-custom">
            <!-- Spending Chart -->
            <div class="chart-card" data-aos="fade-up" data-aos-delay="200">
                <div class="section-title">
                    <h3><i class="fas fa-chart-line me-2 text-primary"></i>Spending Overview</h3>
                    <select class="form-select form-select-sm" style="width: auto;">
                        <option>Last 7 days</option>
                        <option>Last 30 days</option>
                        <option>Last 3 months</option>
                    </select>
                </div>
                <div class="chart-container">
                    <canvas id="spendingChart"></canvas>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="transactions-card" data-aos="fade-up" data-aos-delay="250">
                <div class="section-title">
                    <h3><i class="fas fa-history me-2 text-primary"></i>Recent Transactions</h3>
                    <a href="transactions.php" class="view-all-btn">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <?php if (empty($recentTransactions)): ?>
                    <div class="empty-state">
                        <i class="fas fa-exchange-alt"></i>
                        <p>No transactions yet</p>
                        <a href="deposit.php" class="btn">Make Your First Deposit</a>
                    </div>
                <?php else: ?>
                    <div class="transaction-list">
                        <?php foreach ($recentTransactions as $transaction): 
                            $iconClass = match($transaction['type']) {
                                'send' => 'send fa-paper-plane',
                                'receive' => 'receive fa-arrow-down',
                                'deposit' => 'deposit fa-arrow-down',
                                'withdrawal' => 'withdrawal fa-arrow-up',
                                default => 'send fa-exchange-alt'
                            };
                            
                            $amountClass = in_array($transaction['type'], ['send', 'withdrawal']) ? 'negative' : 'positive';
                            $amountPrefix = in_array($transaction['type'], ['send', 'withdrawal']) ? '-' : '+';
                            
                            $statusClass = match($transaction['status']) {
                                'completed' => 'status-completed',
                                'pending' => 'status-pending',
                                'failed' => 'status-failed',
                                default => 'status-pending'
                            };
                        ?>
                        <div class="transaction-item">
                            <div class="transaction-icon <?php echo explode(' ', $iconClass)[0]; ?>">
                                <i class="fas <?php echo explode(' ', $iconClass)[1]; ?>"></i>
                            </div>
                            <div class="transaction-details">
                                <div class="transaction-title">
                                    <?php echo ucfirst($transaction['type']); ?>
                                    <?php if ($transaction['type'] == 'send' && $transaction['recipient_id']): ?>
                                        to User #<?php echo $transaction['recipient_id']; ?>
                                    <?php elseif ($transaction['type'] == 'receive' && $transaction['recipient_id']): ?>
                                        from User #<?php echo $transaction['recipient_id']; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="transaction-date">
                                    <i class="far fa-clock"></i>
                                    <?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?>
                                    <span class="transaction-status <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="transaction-amount <?php echo $amountClass; ?>">
                                <?php echo $amountPrefix . ' ' . formatCurrency($transaction['amount'], $transaction['currency']); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Additional Stats (Optional) -->
        <div class="row mt-4">
            <div class="col-md-3 col-6 mb-3" data-aos="fade-up" data-aos-delay="300">
                <div class="bg-white p-4 rounded-4 shadow-sm">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-3 me-3">
                            <i class="fas fa-exchange-alt text-primary"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Total Transactions</h6>
                            <h4 class="mb-0 fw-bold">156</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3" data-aos="fade-up" data-aos-delay="350">
                <div class="bg-white p-4 rounded-4 shadow-sm">
                    <div class="d-flex align-items-center">
                        <div class="bg-success bg-opacity-10 p-3 rounded-3 me-3">
                            <i class="fas fa-users text-success"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Contacts</h6>
                            <h4 class="mb-0 fw-bold">23</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3" data-aos="fade-up" data-aos-delay="400">
                <div class="bg-white p-4 rounded-4 shadow-sm">
                    <div class="d-flex align-items-center">
                        <div class="bg-warning bg-opacity-10 p-3 rounded-3 me-3">
                            <i class="fas fa-gift text-warning"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Rewards Points</h6>
                            <h4 class="mb-0 fw-bold">1,250</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3" data-aos="fade-up" data-aos-delay="450">
                <div class="bg-white p-4 rounded-4 shadow-sm">
                    <div class="d-flex align-items-center">
                        <div class="bg-info bg-opacity-10 p-3 rounded-3 me-3">
                            <i class="fas fa-percent text-info"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-1">Cashback</h6>
                            <h4 class="mb-0 fw-bold">$12.50</h4>
                        </div>
                    </div>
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

        // Spending Chart
        const ctx = document.getElementById('spendingChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Spending',
                    data: [65, 59, 80, 81, 56, 55, 40],
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#2563eb',
                    pointBorderColor: 'white',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'white',
                        titleColor: '#0f172a',
                        bodyColor: '#4b5563',
                        borderColor: '#e2e8f0',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return `$${context.raw}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e2e8f0',
                            drawBorder: false
                        },
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Auto-refresh data every 30 seconds (optional)
        setInterval(function() {
            // You can implement AJAX call here to refresh balances
            console.log('Refreshing data...');
        }, 30000);

        // Tooltips initialization
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Smooth scroll to top
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>