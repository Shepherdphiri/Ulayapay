<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

// Pagination setup
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Filter setup
$status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : 'all';
$verification = isset($_GET['verification']) ? sanitizeInput($_GET['verification']) : 'all';
$country = isset($_GET['country']) ? sanitizeInput($_GET['country']) : 'all';
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Build query with filters
$query = "SELECT * FROM users WHERE 1=1";
$countQuery = "SELECT COUNT(*) as total FROM users WHERE 1=1";
$params = [];
$types = "";

// Apply status filter
if ($status != 'all') {
    $query .= " AND status = ?";
    $countQuery .= " AND status = ?";
    $params[] = $status;
    $types .= "s";
}

// Apply verification filter
if ($verification != 'all') {
    $query .= " AND email_verified = ?";
    $countQuery .= " AND email_verified = ?";
    $params[] = ($verification == 'verified') ? 1 : 0;
    $types .= "i";
}

// Apply country filter
if ($country != 'all') {
    $query .= " AND country = ?";
    $countQuery .= " AND country = ?";
    $params[] = $country;
    $types .= "s";
}

// Apply search filter
if (!empty($search)) {
    $query .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone_number LIKE ?)";
    $countQuery .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone_number LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ssss";
}

// Get total count for pagination
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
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
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();

// Get statistics
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'active' => $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'],
    'suspended' => $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'suspended'")->fetch_assoc()['count'],
    'inactive' => $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'inactive'")->fetch_assoc()['count'],
    'verified' => $conn->query("SELECT COUNT(*) as count FROM users WHERE email_verified = 1")->fetch_assoc()['count'],
    'unverified' => $conn->query("SELECT COUNT(*) as count FROM users WHERE email_verified = 0")->fetch_assoc()['count'],
    'new_today' => $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'],
    'new_week' => $conn->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['count'],
    'new_month' => $conn->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch_assoc()['count'],
];

// Get unique countries for filter
$countries = $conn->query("SELECT DISTINCT country FROM users WHERE country IS NOT NULL ORDER BY country");

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'update_status') {
        $userId = (int)$_POST['user_id'];
        $newStatus = sanitizeInput($_POST['status']);
        
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $userId);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'User status updated successfully'];
            
            // Log admin action
            $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, 'update_user_status', ?, ?)");
            $details = "Updated user ID $userId to status: $newStatus";
            $ip = $_SERVER['REMOTE_ADDR'];
            $logStmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
            $logStmt->execute();
        }
    }
    
    if ($_POST['action'] == 'verify_email') {
        $userId = (int)$_POST['user_id'];
        
        $stmt = $conn->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Email verified successfully'];
            
            // Log admin action
            $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, 'verify_email', ?, ?)");
            $details = "Verified email for user ID $userId";
            $ip = $_SERVER['REMOTE_ADDR'];
            $logStmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
            $logStmt->execute();
        }
    }
    
    if ($_POST['action'] == 'delete_user') {
        $userId = (int)$_POST['user_id'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete user's transactions first
            $delTrans = $conn->prepare("DELETE FROM transactions WHERE user_id = ?");
            $delTrans->bind_param("i", $userId);
            $delTrans->execute();
            
            // Delete user's wallets
            $delWallets = $conn->prepare("DELETE FROM wallets WHERE user_id = ?");
            $delWallets->bind_param("i", $userId);
            $delWallets->execute();
            
            // Delete user
            $delUser = $conn->prepare("DELETE FROM users WHERE id = ?");
            $delUser->bind_param("i", $userId);
            $delUser->execute();
            
            $conn->commit();
            $response = ['success' => true, 'message' => 'User deleted successfully'];
            
            // Log admin action
            $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, 'delete_user', ?, ?)");
            $details = "Deleted user ID $userId";
            $ip = $_SERVER['REMOTE_ADDR'];
            $logStmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
            $logStmt->execute();
            
        } catch (Exception $e) {
            $conn->rollback();
            $response = ['success' => false, 'message' => 'Failed to delete user'];
        }
    }
    
    // Return JSON response for AJAX requests
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - UlayaPay Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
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
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f1f5f9;
            min-height: 100vh;
        }

        /* Admin Wrapper */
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

        .date-display {
            background: #f1f5f9;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            color: var(--dark);
        }

        /* Stats Grid */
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
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
            border: 1px solid rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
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
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.total { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .stat-icon.active { background: linear-gradient(135deg, #10b981, #059669); }
        .stat-icon.suspended { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .stat-icon.verified { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            line-height: 1.2;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.85rem;
        }

        .stat-trend {
            font-size: 0.8rem;
            color: var(--success);
            margin-top: 0.3rem;
        }

        /* Filters Card */
        .filters-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
        }

        .filters-title {
            font-size: 1rem;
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
        }

        .filter-select:focus, .filter-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .btn-apply {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            height: 100%;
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

        /* Users Table Card */
        .table-card {
            background: white;
            border-radius: 25px;
            padding: 1.8rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .table-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--dark);
        }

        .btn-add-user {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }

        .table thead th {
            color: #64748b;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 1rem;
            background: #f8fafc;
            border-bottom: none;
        }

        .table tbody tr {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.1);
            transform: translateY(-2px);
        }

        .table td {
            padding: 1.2rem 1rem;
            vertical-align: middle;
            color: #334155;
            font-size: 0.95rem;
        }

        .table td:first-child {
            border-top-left-radius: 15px;
            border-bottom-left-radius: 15px;
        }

        .table td:last-child {
            border-top-right-radius: 15px;
            border-bottom-right-radius: 15px;
        }

        /* User Info */
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: var(--gradient);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1rem;
        }

        .user-details {
            flex: 1;
        }

        .user-name {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.2rem;
        }

        .user-email {
            font-size: 0.8rem;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .user-email i {
            font-size: 0.7rem;
            color: var(--primary);
        }

        /* Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .status-suspended {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-inactive {
            background: rgba(100, 116, 139, 0.1);
            color: #64748b;
        }

        .verification-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
        }

        .verified {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .unverified {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .country-badge {
            background: #f1f5f9;
            color: var(--dark);
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Action Buttons */
        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 10px;
            border: none;
            background: #f1f5f9;
            color: #64748b;
            transition: all 0.3s ease;
            cursor: pointer;
            margin: 0 0.2rem;
        }

        .action-btn:hover {
            background: var(--gradient);
            color: white;
            transform: translateY(-2px);
        }

        .action-btn.view:hover { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .action-btn.edit:hover { background: linear-gradient(135deg, #10b981, #059669); }
        .action-btn.suspend:hover { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .action-btn.delete:hover { background: linear-gradient(135deg, #ef4444, #dc2626); }

        .dropdown-menu {
            border: none;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
            padding: 0.5rem;
        }

        .dropdown-item {
            padding: 0.7rem 1rem;
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: #f1f5f9;
        }

        .dropdown-item i {
            width: 20px;
            color: var(--primary);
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

        /* Modal Styles */
        .modal-content {
            border: none;
            border-radius: 25px;
            box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            border-bottom: 1px solid #e2e8f0;
            padding: 1.5rem 2rem;
        }

        .modal-header h5 {
            font-weight: 700;
            color: var(--dark);
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: 1px solid #e2e8f0;
            padding: 1.5rem 2rem;
        }

        .btn-modal {
            padding: 0.8rem 1.8rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-modal-primary {
            background: var(--gradient);
            color: white;
            border: none;
        }

        .btn-modal-secondary {
            background: #f1f5f9;
            color: var(--dark);
            border: 2px solid #e2e8f0;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .table-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>UlayaPay</h3>
            </div>
            
            <div class="admin-info">
                <div class="admin-avatar">
                    <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                </div>
                <div class="admin-details">
                    <h6><?php echo $_SESSION['admin_name'] ?? $_SESSION['admin_username']; ?></h6>
                    <p><?php echo $_SESSION['admin_role'] ?? 'Administrator'; ?></p>
                </div>
            </div>
            
            <div class="nav-menu">
                <div class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a class="nav-link active" href="users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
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
                    <a class="nav-link" href="?logout=1">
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
                    <h2>User Management</h2>
                    <p>Manage and monitor all users</p>
                </div>
                <div class="top-bar-actions">
                    <div class="date-display">
                        <i class="far fa-calendar-alt me-2"></i>
                        <?php echo date('l, F j, Y'); ?>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon total">
                            <i class="fas fa-users"></i>
                        </div>
                        <span class="stat-trend">+<?php echo $stats['new_today']; ?> today</span>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon active">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <span class="stat-trend"><?php echo round(($stats['active']/$stats['total'])*100); ?>%</span>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['active']); ?></div>
                    <div class="stat-label">Active Users</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon suspended">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <span class="stat-trend"><?php echo $stats['suspended']; ?> suspended</span>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['inactive']); ?></div>
                    <div class="stat-label">Inactive Users</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon verified">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <span class="stat-trend"><?php echo $stats['unverified']; ?> unverified</span>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['verified']); ?></div>
                    <div class="stat-label">Verified Users</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-card">
                <div class="filters-title">
                    <i class="fas fa-filter text-primary"></i>
                    Filter Users
                </div>
                <form method="GET" action="" id="filterForm">
                    <div class="filter-grid">
                        <div class="filter-item">
                            <i class="fas fa-tag"></i>
                            <select name="status" class="filter-select">
                                <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="suspended" <?php echo $status == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="filter-item">
                            <i class="fas fa-envelope"></i>
                            <select name="verification" class="filter-select">
                                <option value="all" <?php echo $verification == 'all' ? 'selected' : ''; ?>>All Users</option>
                                <option value="verified" <?php echo $verification == 'verified' ? 'selected' : ''; ?>>Verified</option>
                                <option value="unverified" <?php echo $verification == 'unverified' ? 'selected' : ''; ?>>Unverified</option>
                            </select>
                        </div>
                        <div class="filter-item">
                            <i class="fas fa-globe"></i>
                            <select name="country" class="filter-select">
                                <option value="all" <?php echo $country == 'all' ? 'selected' : ''; ?>>All Countries</option>
                                <?php while($row = $countries->fetch_assoc()): ?>
                                    <option value="<?php echo $row['country']; ?>" <?php echo $country == $row['country'] ? 'selected' : ''; ?>>
                                        <?php echo $row['country']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="filter-item">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" class="filter-input" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-apply">
                                <i class="fas fa-check me-2"></i>Apply
                            </button>
                            <a href="users.php" class="btn-reset">
                                <i class="fas fa-redo-alt"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="table-card">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-users me-2 text-primary"></i>
                        Users List
                    </div>
                    <button class="btn-add-user" onclick="showAddUserModal()">
                        <i class="fas fa-plus me-2"></i>Add User
                    </button>
                </div>

                <?php if ($users->num_rows == 0): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-4x text-muted mb-3"></i>
                        <h5>No Users Found</h5>
                        <p class="text-muted">Try adjusting your filters or add a new user</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Contact</th>
                                    <th>Country</th>
                                    <th>Status</th>
                                    <th>Verification</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                            </div>
                                            <div class="user-details">
                                                <div class="user-name">
                                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                                </div>
                                                <div class="user-email">
                                                    <i class="fas fa-envelope"></i>
                                                    <?php echo htmlspecialchars($user['email']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div><i class="fas fa-phone-alt me-2 text-muted"></i><?php echo htmlspecialchars($user['phone_number']); ?></div>
                                    </td>
                                    <td>
                                        <span class="country-badge">
                                            <i class="fas fa-globe me-1"></i>
                                            <?php echo htmlspecialchars($user['country']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $user['status']; ?>">
                                            <i class="fas fa-circle"></i>
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['email_verified']): ?>
                                            <span class="verification-badge verified">
                                                <i class="fas fa-check-circle"></i> Verified
                                            </span>
                                        <?php else: ?>
                                            <span class="verification-badge unverified">
                                                <i class="fas fa-clock"></i> Unverified
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <i class="far fa-calendar-alt me-2 text-muted"></i>
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="action-btn view" onclick="viewUser(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn edit" onclick="editUser(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <div class="dropdown d-inline">
                                                <button class="action-btn" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" href="#" onclick="changeUserStatus(<?php echo $user['id']; ?>, 'active')">
                                                            <i class="fas fa-check-circle text-success me-2"></i>Set Active
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="#" onclick="changeUserStatus(<?php echo $user['id']; ?>, 'suspended')">
                                                            <i class="fas fa-exclamation-triangle text-warning me-2"></i>Suspend
                                                        </a>
                                                    </li>
                                                    <?php if (!$user['email_verified']): ?>
                                                    <li>
                                                        <a class="dropdown-item" href="#" onclick="verifyEmail(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-envelope text-info me-2"></i>Verify Email
                                                        </a>
                                                    </li>
                                                    <?php endif; ?>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-danger" href="#" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-trash me-2"></i>Delete User
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&status=<?php echo $status; ?>&verification=<?php echo $verification; ?>&country=<?php echo $country; ?>&search=<?php echo urlencode($search); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            
                            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i >= $page - 2 && $i <= $page + 2): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&verification=<?php echo $verification; ?>&country=<?php echo $country; ?>&search=<?php echo urlencode($search); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&status=<?php echo $status; ?>&verification=<?php echo $verification; ?>&country=<?php echo $country; ?>&search=<?php echo urlencode($search); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- User Details Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="userModalBody">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-modal-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn-modal btn-modal-primary" onclick="editUserFromModal()">Edit User</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" name="phone" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Country</label>
                                <select class="form-select" name="country" required>
                                    <option value="">Select Country</option>
                                    <option value="Malawi">Malawi</option>
                                    <option value="South Africa">South Africa</option>
                                    <option value="Zambia">Zambia</option>
                                    <option value="Mozambique">Mozambique</option>
                                    <option value="Tanzania">Tanzania</option>
                                    <option value="Eswatini">Eswatini</option>
                                    <option value="Kenya">Kenya</option>
                                    <option value="Uganda">Uganda</option>
                                    <option value="United Kingdom">United Kingdom</option>
                                    <option value="United States">United States</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-modal btn-modal-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn-modal btn-modal-primary" onclick="addUser()">Add User</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Toggle sidebar
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // View user details
        function viewUser(userId) {
            // In production, fetch user details via AJAX
            Swal.fire({
                title: 'Loading...',
                text: 'Fetching user details',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                    
                    // Simulate API call
                    setTimeout(() => {
                        Swal.close();
                        
                        // Show modal with dummy data (replace with actual data)
                        document.getElementById('userModalBody').innerHTML = `
                            <div class="text-center mb-4">
                                <div class="display-1 mb-3">👤</div>
                                <h4>John Doe</h4>
                                <p class="text-muted">john.doe@example.com</p>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <small class="text-muted">Phone</small>
                                    <div>+265 991 234 567</div>
                                </div>
                                <div class="col-6 mb-3">
                                    <small class="text-muted">Country</small>
                                    <div>Malawi</div>
                                </div>
                                <div class="col-6 mb-3">
                                    <small class="text-muted">Status</small>
                                    <div><span class="badge bg-success">Active</span></div>
                                </div>
                                <div class="col-6 mb-3">
                                    <small class="text-muted">Joined</small>
                                    <div>${new Date().toLocaleDateString()}</div>
                                </div>
                                <div class="col-12 mb-3">
                                    <small class="text-muted">Wallet Balances</small>
                                    <div class="mt-2">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>MWK Wallet</span>
                                            <span class="fw-bold">50,000 MWK</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>USD Wallet</span>
                                            <span class="fw-bold">$500.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        
                        new bootstrap.Modal(document.getElementById('userModal')).show();
                    }, 1000);
                }
            });
        }

        // Edit user
        function editUser(userId) {
            Swal.fire({
                title: 'Edit User',
                html: `
                    <div class="mb-3">
                        <input type="text" class="form-control" id="editFirstName" placeholder="First Name" value="John">
                    </div>
                    <div class="mb-3">
                        <input type="text" class="form-control" id="editLastName" placeholder="Last Name" value="Doe">
                    </div>
                    <div class="mb-3">
                        <input type="email" class="form-control" id="editEmail" placeholder="Email" value="john@example.com">
                    </div>
                    <div class="mb-3">
                        <input type="tel" class="form-control" id="editPhone" placeholder="Phone" value="+265991234567">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Update',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                preConfirm: () => {
                    const firstName = document.getElementById('editFirstName').value;
                    const lastName = document.getElementById('editLastName').value;
                    const email = document.getElementById('editEmail').value;
                    const phone = document.getElementById('editPhone').value;
                    
                    if (!firstName || !lastName || !email || !phone) {
                        Swal.showValidationMessage('Please fill all fields');
                        return false;
                    }
                    
                    return { firstName, lastName, email, phone };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        icon: 'success',
                        title: 'User Updated',
                        text: 'User information has been updated successfully',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            });
        }

        // Change user status
        function changeUserStatus(userId, status) {
            let title, text, icon;
            
            if (status === 'active') {
                title = 'Activate User?';
                text = 'This user will be able to access their account.';
                icon = 'question';
            } else if (status === 'suspended') {
                title = 'Suspend User?';
                text = 'This user will temporarily lose access to their account.';
                icon = 'warning';
            }
            
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonText: 'Yes, proceed',
                cancelButtonText: 'Cancel',
                confirmButtonColor: status === 'active' ? '#10b981' : '#f59e0b'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Send AJAX request
                    fetch('users.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: `action=update_status&user_id=${userId}&status=${status}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Status Updated',
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    });
                }
            });
        }

        // Verify email
        function verifyEmail(userId) {
            Swal.fire({
                title: 'Verify Email?',
                text: 'This will mark the user\'s email as verified.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, verify',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: `action=verify_email&user_id=${userId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Email Verified',
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    });
                }
            });
        }

        // Delete user
        function deleteUser(userId) {
            Swal.fire({
                title: 'Delete User?',
                text: 'This action cannot be undone. All user data including transactions and wallets will be permanently deleted.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#ef4444'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: `action=delete_user&user_id=${userId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'User Deleted',
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    });
                }
            });
        }

        // Show add user modal
        function showAddUserModal() {
            new bootstrap.Modal(document.getElementById('addUserModal')).show();
        }

        // Add user
        function addUser() {
            const form = document.getElementById('addUserForm');
            const formData = new FormData(form);
            formData.append('action', 'add_user');
            
            Swal.fire({
                title: 'Adding User...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                    
                    // Simulate API call
                    setTimeout(() => {
                        Swal.fire({
                            icon: 'success',
                            title: 'User Added',
                            text: 'New user has been created successfully',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    }, 1500);
                }
            });
        }

        // Auto-submit filters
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