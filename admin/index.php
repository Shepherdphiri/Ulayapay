<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Admin authentication
$adminLoggedIn = isset($_SESSION['admin_id']);

// Handle login
if (!$adminLoggedIn && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ? AND status = 'active'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($admin = $result->fetch_assoc()) {
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['name'] ?? $admin['username'];
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['admin_avatar'] = $admin['avatar'] ?? 'https://randomuser.me/api/portraits/men/1.jpg';
            
            // Log admin login
            $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, ip_address) VALUES (?, 'login', ?)");
            $ip = $_SERVER['REMOTE_ADDR'];
            $logStmt->bind_param("is", $admin['id'], $ip);
            $logStmt->execute();
            
            header('Location: index.php');
            exit();
        }
    }
    $error = 'Invalid username or password';
}

// Handle logout
if (isset($_GET['logout'])) {
    if (isset($_SESSION['admin_id'])) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, ip_address) VALUES (?, 'logout', ?)");
        $ip = $_SERVER['REMOTE_ADDR'];
        $logStmt->bind_param("is", $_SESSION['admin_id'], $ip);
        $logStmt->execute();
    }
    session_destroy();
    header('Location: index.php');
    exit();
}

// Get statistics for dashboard
if ($adminLoggedIn) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Today's date
    $today = date('Y-m-d');
    $firstDayOfMonth = date('Y-m-01');
    
    // User statistics
    $totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    $newUsersToday = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = '$today'")->fetch_assoc()['count'];
    $activeUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'];
    $verifiedUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE email_verified = 1")->fetch_assoc()['count'];
    
    // Transaction statistics
    $totalTransactions = $conn->query("SELECT COUNT(*) as count FROM transactions")->fetch_assoc()['count'];
    $pendingTransactions = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'pending'")->fetch_assoc()['count'];
    $completedTransactions = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'completed'")->fetch_assoc()['count'];
    $failedTransactions = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'failed'")->fetch_assoc()['count'];
    
    // Volume statistics
    $totalVolume = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE status = 'completed'")->fetch_assoc()['total'] ?? 0;
    $todayVolume = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE status = 'completed' AND DATE(created_at) = '$today'")->fetch_assoc()['total'] ?? 0;
    $monthVolume = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE status = 'completed' AND created_at >= '$firstDayOfMonth'")->fetch_assoc()['total'] ?? 0;
    
    // Recent transactions
    $recentTransactions = $conn->query("
        SELECT t.*, u.first_name, u.last_name, u.email 
        FROM transactions t 
        JOIN users u ON t.user_id = u.id 
        ORDER BY t.created_at DESC 
        LIMIT 10
    ");
    
    // System health
    $systemUptime = "99.9%"; // This would be calculated from actual system metrics
    $apiStatus = "Operational";
    $dbStatus = "Connected";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - UlayaPay</title>
    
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
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #0f172a;
            --light: #f8fafc;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
            --sidebar-width: 280px;
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #f1f5f9;
            overflow-x: hidden;
        }

        /* Login Page Styles */
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-header h2 {
            font-size: 2rem;
            font-weight: 700;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .login-form .form-group {
            margin-bottom: 1.5rem;
        }

        .login-form label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: block;
        }

        .login-form .input-group {
            position: relative;
        }

        .login-form .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            z-index: 10;
        }

        .login-form .form-control {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .login-form .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .login-btn {
            width: 100%;
            padding: 1rem;
            background: var(--gradient);
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        /* Admin Dashboard Styles */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.05);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .sidebar-header h3 {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .sidebar-header p {
            color: #6b7280;
            font-size: 0.85rem;
            margin: 0.5rem 0 0 0;
        }

        .admin-info {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .admin-avatar {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            background: var(--gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
        }

        .admin-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 15px;
            object-fit: cover;
        }

        .admin-details h6 {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.2rem;
        }

        .admin-details p {
            color: #6b7280;
            font-size: 0.85rem;
            margin: 0;
        }

        .admin-details .badge {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.7rem;
        }

        .nav-menu {
            padding: 1.5rem 0;
        }

        .nav-item {
            margin: 0.5rem 1rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: #64748b;
            border-radius: 15px;
            transition: all 0.3s ease;
            gap: 1rem;
        }

        .nav-link i {
            width: 24px;
            font-size: 1.2rem;
        }

        .nav-link:hover, .nav-link.active {
            background: var(--gradient);
            color: white;
            transform: translateX(5px);
        }

        .nav-link:hover i, .nav-link.active i {
            color: white;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
        }

        /* Top Bar */
        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 1rem 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        }

        .page-title h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
        }

        .page-title p {
            color: #6b7280;
            font-size: 0.9rem;
            margin: 0.2rem 0 0 0;
        }

        .top-bar-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .notification-badge {
            position: relative;
            cursor: pointer;
        }

        .notification-badge i {
            font-size: 1.3rem;
            color: #64748b;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger);
            color: white;
            font-size: 0.6rem;
            padding: 0.2rem 0.4rem;
            border-radius: 50px;
        }

        .date-display {
            background: #f1f5f9;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            color: var(--dark);
        }

        .date-display i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 25px;
            padding: 1.8rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
            border: 1px solid rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.05), rgba(124, 58, 237, 0.05));
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(37, 99, 235, 0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 2rem;
            color: white;
        }

        .stat-icon.users {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }

        .stat-icon.transactions {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .stat-icon.volume {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .stat-icon.pending {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        .stat-badge {
            background: #f1f5f9;
            color: var(--dark);
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 0.3rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .stat-change {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
            font-size: 0.85rem;
        }

        .change-up {
            color: var(--success);
        }

        .change-down {
            color: var(--danger);
        }

        /* Charts Row */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            border-radius: 25px;
            padding: 1.8rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
            border: 1px solid rgba(0, 0, 0, 0.03);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h5 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }

        .chart-header select {
            padding: 0.4rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.9rem;
            color: var(--dark);
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .quick-stat-item {
            background: #f8fafc;
            border-radius: 15px;
            padding: 1rem;
            text-align: center;
        }

        .quick-stat-label {
            font-size: 0.8rem;
            color: #6b7280;
            margin-bottom: 0.3rem;
        }

        .quick-stat-value {
            font-weight: 700;
            color: var(--dark);
        }

        /* Recent Transactions Table */
        .table-card {
            background: white;
            border-radius: 25px;
            padding: 1.8rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
            border: 1px solid rgba(0, 0, 0, 0.03);
            margin-bottom: 2rem;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .table-header h5 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }

        .view-all-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .view-all-link:hover {
            color: var(--secondary);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8fafc;
            color: var(--dark);
            font-weight: 600;
            font-size: 0.85rem;
            padding: 1rem;
            border-bottom: none;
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
            font-size: 0.9rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            background: var(--gradient);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-name {
            font-weight: 600;
            color: var(--dark);
        }

        .user-email {
            font-size: 0.8rem;
            color: #6b7280;
        }

        .status-badge {
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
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

        .type-badge {
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .type-send {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .type-receive {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .type-deposit {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
        }

        .type-withdrawal {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: #f1f5f9;
            color: #64748b;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .action-btn:hover {
            background: var(--gradient);
            color: white;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .charts-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .quick-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php if (!$adminLoggedIn): ?>
        <!-- Login Page -->
        <div class="login-container">
            <div class="login-card" data-aos="fade-up">
                <div class="login-header">
                    <h2>UlayaPay Admin</h2>
                    <p>Enter your credentials to access the dashboard</p>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label>Username</label>
                        <div class="input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" name="username" class="form-control" placeholder="Enter your username" required autofocus>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="login-btn">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Login to Dashboard
                    </button>
                </form>
                
                <div class="text-center mt-4">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt me-1"></i>
                        Secure Admin Access
                    </small>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Admin Dashboard -->
        <div class="admin-wrapper">
            <!-- Sidebar -->
            <div class="sidebar" id="sidebar">
                <div class="sidebar-header">
                    <h3>UlayaPay</h3>
                    <p>Admin Dashboard</p>
                </div>
                
                <div class="admin-info">
                    <div class="admin-avatar">
                        <?php if (isset($_SESSION['admin_avatar'])): ?>
                            <img src="<?php echo $_SESSION['admin_avatar']; ?>" alt="Admin">
                        <?php else: ?>
                            <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="admin-details">
                        <h6><?php echo $_SESSION['admin_name']; ?></h6>
                        <p><?php echo $_SESSION['admin_role']; ?></p>
                        <span class="badge">Online</span>
                    </div>
                </div>
                
                <div class="nav-menu">
                    <div class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-chart-pie"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users"></i>
                            <span>Users Management</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="transactions.php">
                            <i class="fas fa-exchange-alt"></i>
                            <span>Transactions</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="exchange-rates.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Exchange Rates</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="withdrawals.php">
                            <i class="fas fa-arrow-up"></i>
                            <span>Withdrawals</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="deposits.php">
                            <i class="fas fa-arrow-down"></i>
                            <span>Deposits</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="settings.php">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-file-alt"></i>
                            <span>Reports</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a class="nav-link" href="?logout=1" onclick="return confirm('Are you sure you want to logout?')">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <!-- Top Bar -->
                <div class="top-bar">
                    <div class="page-title">
                        <h2>Dashboard Overview</h2>
                        <p>Welcome back, <?php echo $_SESSION['admin_name']; ?>! Here's what's happening today.</p>
                    </div>
                    <div class="top-bar-actions">
                        <div class="notification-badge">
                            <i class="fas fa-bell"></i>
                            <span class="notification-count">3</span>
                        </div>
                        <div class="date-display">
                            <i class="far fa-calendar-alt"></i>
                            <?php echo date('l, F j, Y'); ?>
                        </div>
                        <button class="btn btn-sm btn-outline-primary" onclick="toggleSidebar()">
                            <i class="fas fa-bars"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                        <div class="stat-header">
                            <div class="stat-icon users">
                                <i class="fas fa-users"></i>
                            </div>
                            <span class="stat-badge">+<?php echo $newUsersToday; ?> today</span>
                        </div>
                        <div class="stat-value"><?php echo number_format($totalUsers); ?></div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-change">
                            <span class="change-up"><i class="fas fa-arrow-up"></i> <?php echo round(($verifiedUsers/$totalUsers)*100); ?>% verified</span>
                            <span class="change-down ms-2"><?php echo $totalUsers - $activeUsers; ?> inactive</span>
                        </div>
                    </div>
                    
                    <div class="stat-card" data-aos="fade-up" data-aos-delay="150">
                        <div class="stat-header">
                            <div class="stat-icon transactions">
                                <i class="fas fa-exchange-alt"></i>
                            </div>
                            <span class="stat-badge"><?php echo $completedTransactions; ?> completed</span>
                        </div>
                        <div class="stat-value"><?php echo number_format($totalTransactions); ?></div>
                        <div class="stat-label">Total Transactions</div>
                        <div class="stat-change">
                            <span class="change-up"><i class="fas fa-check-circle"></i> <?php echo round(($completedTransactions/$totalTransactions)*100); ?>% success</span>
                            <span class="change-down ms-2"><?php echo $failedTransactions; ?> failed</span>
                        </div>
                    </div>
                    
                    <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                        <div class="stat-header">
                            <div class="stat-icon volume">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <span class="stat-badge">This month</span>
                        </div>
                        <div class="stat-value">$<?php echo number_format($totalVolume, 2); ?></div>
                        <div class="stat-label">Total Volume</div>
                        <div class="stat-change">
                            <span class="change-up"><i class="fas fa-arrow-up"></i> $<?php echo number_format($monthVolume, 2); ?> this month</span>
                        </div>
                    </div>
                    
                    <div class="stat-card" data-aos="fade-up" data-aos-delay="250">
                        <div class="stat-header">
                            <div class="stat-icon pending">
                                <i class="fas fa-clock"></i>
                            </div>
                            <span class="stat-badge">Action needed</span>
                        </div>
                        <div class="stat-value"><?php echo $pendingTransactions; ?></div>
                        <div class="stat-label">Pending Transactions</div>
                        <div class="stat-change">
                            <span class="change-down"><i class="fas fa-exclamation-triangle"></i> Requires review</span>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="charts-row">
                    <div class="chart-card" data-aos="fade-up" data-aos-delay="300">
                        <div class="chart-header">
                            <h5><i class="fas fa-chart-line me-2 text-primary"></i>Transaction Volume (Last 7 Days)</h5>
                            <select>
                                <option>Last 7 days</option>
                                <option>Last 30 days</option>
                                <option>Last 3 months</option>
                            </select>
                        </div>
                        <div class="chart-container">
                            <canvas id="volumeChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="chart-card" data-aos="fade-up" data-aos-delay="350">
                        <div class="chart-header">
                            <h5><i class="fas fa-chart-pie me-2 text-primary"></i>Transaction Distribution</h5>
                        </div>
                        <div class="chart-container">
                            <canvas id="distributionChart"></canvas>
                        </div>
                        <div class="quick-stats">
                            <div class="quick-stat-item">
                                <div class="quick-stat-label">Send</div>
                                <div class="quick-stat-value">45%</div>
                            </div>
                            <div class="quick-stat-item">
                                <div class="quick-stat-label">Receive</div>
                                <div class="quick-stat-value">30%</div>
                            </div>
                            <div class="quick-stat-item">
                                <div class="quick-stat-label">Deposit</div>
                                <div class="quick-stat-value">15%</div>
                            </div>
                            <div class="quick-stat-item">
                                <div class="quick-stat-label">Withdraw</div>
                                <div class="quick-stat-value">10%</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Transactions -->
                <div class="table-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="table-header">
                        <h5><i class="fas fa-clock me-2 text-primary"></i>Recent Transactions</h5>
                        <a href="transactions.php" class="view-all-link">View All <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Transaction ID</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($transaction = $recentTransactions->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($transaction['first_name'], 0, 1) . substr($transaction['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="user-name"><?php echo $transaction['first_name'] . ' ' . $transaction['last_name']; ?></div>
                                                <div class="user-email"><?php echo $transaction['email']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><small><?php echo $transaction['transaction_id']; ?></small></td>
                                    <td>
                                        <span class="type-badge type-<?php echo $transaction['type']; ?>">
                                            <?php echo ucfirst($transaction['type']); ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo formatCurrency($transaction['amount'], $transaction['currency']); ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $transaction['status']; ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><i class="far fa-clock me-1"></i><?php echo date('M d, H:i', strtotime($transaction['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <button class="action-btn" onclick="viewTransaction('<?php echo $transaction['transaction_id']; ?>')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- System Status -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="mb-3"><i class="fas fa-server me-2 text-primary"></i>System Status</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>API Service</span>
                                    <span class="badge bg-success">Operational</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Database</span>
                                    <span class="badge bg-success">Connected</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Queue Service</span>
                                    <span class="badge bg-warning">Maintenance</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Uptime</span>
                                    <span class="badge bg-info">99.9%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <h6 class="mb-3"><i class="fas fa-tasks me-2 text-primary"></i>Quick Actions</h6>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-outline-primary btn-sm" onclick="location.href='exchange-rates.php'">
                                        <i class="fas fa-sync-alt me-2"></i>Update Exchange Rates
                                    </button>
                                    <button class="btn btn-outline-warning btn-sm" onclick="location.href='withdrawals.php'">
                                        <i class="fas fa-clock me-2"></i>Process Pending Withdrawals (<?php echo $pendingTransactions; ?>)
                                    </button>
                                    <button class="btn btn-outline-success btn-sm" onclick="location.href='reports.php'">
                                        <i class="fas fa-download me-2"></i>Generate Report
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Transaction View Modal -->
        <div class="modal fade" id="transactionModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Transaction Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="transactionModalBody">
                        <!-- Content will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });
        
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = event.target.closest('.btn-outline-primary');
            
            if (window.innerWidth <= 992) {
                if (!sidebar.contains(event.target) && !toggleBtn) {
                    sidebar.classList.remove('show');
                }
            }
        });
        
        // Volume Chart
        const volumeCtx = document.getElementById('volumeChart').getContext('2d');
        new Chart(volumeCtx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Transaction Volume ($)',
                    data: [12500, 19200, 15800, 21400, 18700, 23100, 19800],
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
                        callbacks: {
                            label: function(context) {
                                return '$' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e2e8f0'
                        },
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        
        // Distribution Chart
        const distCtx = document.getElementById('distributionChart').getContext('2d');
        new Chart(distCtx, {
            type: 'doughnut',
            data: {
                labels: ['Send', 'Receive', 'Deposit', 'Withdrawal'],
                datasets: [{
                    data: [45, 30, 15, 10],
                    backgroundColor: [
                        '#ef4444',
                        '#10b981',
                        '#3b82f6',
                        '#f59e0b'
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 15
                        }
                    }
                },
                cutout: '60%'
            }
        });
        
        // View transaction function
        function viewTransaction(transactionId) {
            // In production, fetch transaction details via AJAX
            const modalBody = document.getElementById('transactionModalBody');
            modalBody.innerHTML = `
                <div class="text-center mb-3">
                    <h6>Transaction ID: ${transactionId}</h6>
                </div>
                <div class="row">
                    <div class="col-6 mb-2">
                        <small class="text-muted">Amount</small>
                        <div class="fw-bold">$500.00</div>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted">Type</small>
                        <div class="fw-bold">Send</div>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted">Status</small>
                        <div><span class="badge bg-success">Completed</span></div>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted">Date</small>
                        <div class="fw-bold">${new Date().toLocaleString()}</div>
                    </div>
                </div>
            `;
            
            new bootstrap.Modal(document.getElementById('transactionModal')).show();
        }
        
        // Auto-refresh dashboard every 60 seconds
        setInterval(function() {
            location.reload();
        }, 60000);
    </script>
</body>
</html>