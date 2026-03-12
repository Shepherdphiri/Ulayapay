<?php
require_once 'includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$user = getUserById($userId);

// Pagination setup
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter setup
$filter = isset($_GET['filter']) ? sanitizeInput($_GET['filter']) : 'all';
$dateRange = isset($_GET['date_range']) ? sanitizeInput($_GET['date_range']) : 'all';
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

$db = Database::getInstance();
$conn = $db->getConnection();

// Build query with filters
$query = "SELECT * FROM transactions WHERE user_id = ?";
$params = [$userId];
$types = "i";

// Apply type filter
if ($filter != 'all') {
    $query .= " AND type = ?";
    $params[] = $filter;
    $types .= "s";
}

// Apply date range filter
if ($dateRange != 'all') {
    $dateCondition = "";
    switch($dateRange) {
        case 'today':
            $dateCondition = "DATE(created_at) = CURDATE()";
            break;
        case 'week':
            $dateCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $dateCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $dateCondition = "created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
            break;
    }
    if ($dateCondition) {
        $query .= " AND " . $dateCondition;
    }
}

// Apply search filter
if (!empty($search)) {
    $query .= " AND (transaction_id LIKE ? OR description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

// Get total count for pagination
$countQuery = str_replace("SELECT *", "SELECT COUNT(*) as total", $query);
$countStmt = $conn->prepare($countQuery);
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$totalResult = $countStmt->get_result();
$totalRows = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// Get paginated results
$query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$transactions = $stmt->get_result();

// Get statistics
$statsQuery = "
    SELECT 
        COUNT(*) as total_transactions,
        SUM(CASE WHEN type = 'send' THEN amount ELSE 0 END) as total_sent,
        SUM(CASE WHEN type = 'receive' THEN amount ELSE 0 END) as total_received,
        SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END) as total_deposited,
        SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawn
    FROM transactions 
    WHERE user_id = ? AND status = 'completed'";
    
$statsStmt = $conn->prepare($statsQuery);
$statsStmt->bind_param("i", $userId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - UlayaPay</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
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
            --info: #3b82f6;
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
        .transactions-container {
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(37, 99, 235, 0.15);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.sent {
            background: var(--gradient-danger);
        }

        .stat-icon.received {
            background: var(--gradient-success);
        }

        .stat-title {
            font-size: 0.9rem;
            color: #6b7280;
            font-weight: 500;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
        }

        .stat-value.sent {
            color: var(--danger);
        }

        .stat-value.received {
            color: var(--success);
        }

        /* Filters Card */
        .filters-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }

        .filters-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .filter-item {
            position: relative;
        }

        .filter-item i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            z-index: 1;
        }

        .filter-select, .filter-input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
            appearance: none;
        }

        .filter-select:focus, .filter-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .filter-select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        .btn-apply-filters {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            height: 100%;
        }

        .btn-apply-filters:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-reset {
            background: #f1f5f9;
            color: var(--dark);
            border: 2px solid #e2e8f0;
            padding: 0.8rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-reset:hover {
            background: #e2e8f0;
            border-color: #cbd5e1;
        }

        /* Transactions Table Card */
        .table-card {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .table-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .export-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-export {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--dark);
            transition: all 0.3s ease;
        }

        .btn-export:hover {
            background: var(--gradient);
            border-color: transparent;
            color: white;
        }

        .btn-export i {
            margin-right: 0.5rem;
        }

        /* Table Styles */
        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8fafc;
            color: var(--dark);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: #f8fafc;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            color: #4b5563;
            font-size: 0.95rem;
        }

        .transaction-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .badge-send {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .badge-receive {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge-deposit {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
        }

        .badge-withdrawal {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge-exchange {
            background: rgba(124, 58, 237, 0.1);
            color: var(--secondary);
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.8rem;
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

        .amount-positive {
            color: var(--success);
            font-weight: 600;
        }

        .amount-negative {
            color: var(--danger);
            font-weight: 600;
        }

        .transaction-id {
            font-family: monospace;
            font-size: 0.9rem;
            color: var(--primary);
            font-weight: 500;
        }

        /* Pagination */
        .pagination {
            margin-top: 2rem;
            justify-content: center;
        }

        .page-link {
            border: 2px solid #e2e8f0;
            margin: 0 0.2rem;
            border-radius: 10px !important;
            color: var(--dark);
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--gradient);
            border-color: transparent;
            color: white;
        }

        .page-item.active .page-link {
            background: var(--gradient);
            border-color: transparent;
            color: white;
        }

        .page-item.disabled .page-link {
            background: #f1f5f9;
            border-color: #e2e8f0;
            color: #94a3b8;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #e2e8f0;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #94a3b8;
            margin-bottom: 2rem;
        }

        .btn-primary-custom {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .transactions-container {
                padding: 1rem;
            }

            .table-card {
                padding: 1rem;
            }

            .table-header {
                flex-direction: column;
                gap: 1rem;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .export-buttons {
                width: 100%;
            }

            .btn-export {
                flex: 1;
            }

            .table td, .table th {
                white-space: nowrap;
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
                        <a class="nav-link active" href="transactions.php">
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
    <div class="transactions-container">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <h1><i class="fas fa-exchange-alt text-primary me-2"></i>Transaction History</h1>
            <p>View and track all your financial activities</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid" data-aos="fade-up" data-aos-delay="100">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total Transactions</div>
                        <div class="stat-value"><?php echo number_format($stats['total_transactions'] ?? 0); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon sent">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total Sent</div>
                        <div class="stat-value sent"><?php echo formatCurrency($stats['total_sent'] ?? 0, 'USD'); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon received">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total Received</div>
                        <div class="stat-value received"><?php echo formatCurrency($stats['total_received'] ?? 0, 'USD'); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div>
                        <div class="stat-title">Net Flow</div>
                        <div class="stat-value <?php echo (($stats['total_received'] ?? 0) - ($stats['total_sent'] ?? 0)) >= 0 ? 'received' : 'sent'; ?>">
                            <?php 
                            $netFlow = ($stats['total_received'] ?? 0) - ($stats['total_sent'] ?? 0);
                            echo formatCurrency($netFlow, 'USD');
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="filters-card" data-aos="fade-up" data-aos-delay="150">
            <div class="filters-title">
                <i class="fas fa-filter text-primary"></i>
                Filter Transactions
            </div>
            <form method="GET" action="" id="filterForm">
                <div class="filter-grid">
                    <div class="filter-item">
                        <i class="fas fa-tag"></i>
                        <select name="filter" class="filter-select">
                            <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="send" <?php echo $filter == 'send' ? 'selected' : ''; ?>>Send</option>
                            <option value="receive" <?php echo $filter == 'receive' ? 'selected' : ''; ?>>Receive</option>
                            <option value="deposit" <?php echo $filter == 'deposit' ? 'selected' : ''; ?>>Deposit</option>
                            <option value="withdrawal" <?php echo $filter == 'withdrawal' ? 'selected' : ''; ?>>Withdrawal</option>
                            <option value="exchange" <?php echo $filter == 'exchange' ? 'selected' : ''; ?>>Exchange</option>
                        </select>
                    </div>
                    <div class="filter-item">
                        <i class="fas fa-calendar"></i>
                        <select name="date_range" class="filter-select">
                            <option value="all" <?php echo $dateRange == 'all' ? 'selected' : ''; ?>>All Time</option>
                            <option value="today" <?php echo $dateRange == 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="week" <?php echo $dateRange == 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                            <option value="month" <?php echo $dateRange == 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                            <option value="year" <?php echo $dateRange == 'year' ? 'selected' : ''; ?>>Last Year</option>
                        </select>
                    </div>
                    <div class="filter-item">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="filter-input" placeholder="Search by ID or description" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-apply-filters flex-fill">
                            <i class="fas fa-check me-2"></i>Apply Filters
                        </button>
                        <a href="transactions.php" class="btn-reset">
                            <i class="fas fa-redo-alt"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Transactions Table -->
        <div class="table-card" data-aos="fade-up" data-aos-delay="200">
            <div class="table-header">
                <div class="table-title">
                    <i class="fas fa-list text-primary"></i>
                    Transactions List
                </div>
                <div class="export-buttons">
                    <button class="btn-export" onclick="exportTableToCSV()">
                        <i class="fas fa-file-csv"></i> CSV
                    </button>
                    <button class="btn-export" onclick="exportTableToPDF()">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                    <button class="btn-export" onclick="printTable()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>

            <?php if ($transactions->num_rows == 0): ?>
                <div class="empty-state">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>No Transactions Found</h3>
                    <p>Start by making your first deposit or sending money to someone</p>
                    <a href="deposit.php" class="btn-primary-custom">
                        <i class="fas fa-arrow-down me-2"></i>Make a Deposit
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table" id="transactionsTable">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($transaction = $transactions->fetch_assoc()): 
                                $badgeClass = match($transaction['type']) {
                                    'send' => 'badge-send',
                                    'receive' => 'badge-receive',
                                    'deposit' => 'badge-deposit',
                                    'withdrawal' => 'badge-withdrawal',
                                    'exchange' => 'badge-exchange',
                                    default => 'badge-send'
                                };
                                
                                $amountClass = in_array($transaction['type'], ['send', 'withdrawal']) ? 'amount-negative' : 'amount-positive';
                                $amountPrefix = in_array($transaction['type'], ['send', 'withdrawal']) ? '-' : '+';
                                
                                $statusClass = match($transaction['status']) {
                                    'completed' => 'status-completed',
                                    'pending' => 'status-pending',
                                    'failed' => 'status-failed',
                                    default => 'status-pending'
                                };
                            ?>
                            <tr>
                                <td>
                                    <span class="transaction-id"><?php echo $transaction['transaction_id']; ?></span>
                                </td>
                                <td>
                                    <i class="far fa-clock me-1 text-muted"></i>
                                    <?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?>
                                </td>
                                <td>
                                    <span class="transaction-badge <?php echo $badgeClass; ?>">
                                        <i class="fas fa-<?php 
                                            echo match($transaction['type']) {
                                                'send' => 'arrow-up',
                                                'receive' => 'arrow-down',
                                                'deposit' => 'arrow-down',
                                                'withdrawal' => 'arrow-up',
                                                'exchange' => 'exchange-alt',
                                                default => 'circle'
                                            };
                                        ?>"></i>
                                        <?php echo ucfirst($transaction['type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="<?php echo $amountClass; ?>">
                                        <?php echo $amountPrefix . ' ' . number_format($transaction['amount'], 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark"><?php echo $transaction['currency']; ?></span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($transaction['description'] ?: '-'); ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewTransaction('<?php echo $transaction['transaction_id']; ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <nav aria-label="Transaction pagination" class="mt-4">
                    <ul class="pagination">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page-1; ?>&filter=<?php echo $filter; ?>&date_range=<?php echo $dateRange; ?>&search=<?php echo urlencode($search); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        
                        <?php for($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i >= $page - 2 && $i <= $page + 2): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?>&date_range=<?php echo $dateRange; ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page+1; ?>&filter=<?php echo $filter; ?>&date_range=<?php echo $dateRange; ?>&search=<?php echo urlencode($search); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Transaction Details Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Transaction Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="transactionDetails">
                    <!-- Transaction details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="downloadReceipt()">
                        <i class="fas fa-download me-2"></i>Download Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 50
        });

        // View transaction details
        function viewTransaction(transactionId) {
            // In production, you would fetch transaction details via AJAX
            const modal = new bootstrap.Modal(document.getElementById('transactionModal'));
            
            // Example transaction details - replace with actual data
            document.getElementById('transactionDetails').innerHTML = `
                <div class="text-center mb-4">
                    <div class="display-6 mb-3">Transaction ID: ${transactionId}</div>
                    <span class="badge bg-success">Completed</span>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <small class="text-muted">Amount</small>
                        <div class="fw-bold">$500.00</div>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Currency</small>
                        <div class="fw-bold">USD</div>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Type</small>
                        <div class="fw-bold">Send</div>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted">Date</small>
                        <div class="fw-bold">${new Date().toLocaleString()}</div>
                    </div>
                    <div class="col-12 mb-3">
                        <small class="text-muted">Description</small>
                        <div class="fw-bold">Payment for services</div>
                    </div>
                </div>
            `;
            
            modal.show();
        }

        // Export to CSV
        function exportTableToCSV() {
            const table = document.getElementById('transactionsTable');
            const rows = table.querySelectorAll('tr');
            let csv = [];
            
            rows.forEach(row => {
                const cols = row.querySelectorAll('td, th');
                const rowData = [];
                cols.forEach(col => {
                    // Remove HTML tags and clean up text
                    let text = col.innerText.replace(/(\r\n|\n|\r)/gm, '').trim();
                    rowData.push('"' + text + '"');
                });
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'transactions.csv';
            a.click();
        }

        // Export to PDF
        function exportTableToPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.autoTable({
                html: '#transactionsTable',
                theme: 'grid',
                styles: {
                    font: 'Inter',
                    fontSize: 8,
                    cellPadding: 3
                },
                headStyles: {
                    fillColor: [37, 99, 235],
                    textColor: [255, 255, 255],
                    fontStyle: 'bold'
                },
                alternateRowStyles: {
                    fillColor: [245, 247, 250]
                }
            });
            
            doc.save('transactions.pdf');
        }

        // Print table
        function printTable() {
            const printWindow = window.open('', '_blank');
            const table = document.getElementById('transactionsTable').cloneNode(true);
            
            // Add basic styling
            const style = document.createElement('style');
            style.textContent = `
                body { font-family: 'Inter', sans-serif; padding: 2rem; }
                table { width: 100%; border-collapse: collapse; }
                th { background: #2563eb; color: white; padding: 0.75rem; }
                td { padding: 0.75rem; border-bottom: 1px solid #e2e8f0; }
                .badge { padding: 0.25rem 0.5rem; border-radius: 9999px; }
            `;
            
            printWindow.document.head.appendChild(style);
            printWindow.document.body.appendChild(table);
            printWindow.print();
        }

        // Download receipt
        function downloadReceipt() {
            // In production, generate actual PDF receipt
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            // Add receipt content
            doc.setFontSize(20);
            doc.text('UlayaPay Transaction Receipt', 20, 20);
            
            doc.setFontSize(12);
            doc.text(`Transaction ID: TXN${Date.now()}`, 20, 40);
            doc.text(`Date: ${new Date().toLocaleString()}`, 20, 50);
            doc.text(`Amount: $500.00`, 20, 60);
            doc.text(`Status: Completed`, 20, 70);
            
            doc.save('receipt.pdf');
        }

        // Auto-submit form when filters change (optional)
        document.querySelectorAll('.filter-select').forEach(select => {
            select.addEventListener('change', function() {
                document.getElementById('filterForm').submit();
            });
        });

        // Search with debounce
        let searchTimeout;
        document.querySelector('input[name="search"]').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 500);
        });
    </script>
</body>
</html>