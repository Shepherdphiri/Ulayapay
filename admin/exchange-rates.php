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

// Get all exchange rates
$query = "SELECT er.*, 
          a.username as updated_by_name,
          DATE_FORMAT(er.updated_at, '%Y-%m-%d %H:%i:%s') as formatted_updated
          FROM exchange_rates er 
          LEFT JOIN admins a ON er.updated_by = a.id 
          ORDER BY er.from_currency, er.to_currency";
$result = $conn->query($query);
$exchangeRates = [];
while ($row = $result->fetch_assoc()) {
    $exchangeRates[] = $row;
}

// Get unique currencies
$currencies = $conn->query("SELECT DISTINCT from_currency FROM exchange_rates UNION SELECT DISTINCT to_currency FROM exchange_rates ORDER BY 1");
$currencyList = [];
while ($row = $currencies->fetch_assoc()) {
    $currencyList[] = $row['from_currency'];
}

// Get update history
$historyQuery = "SELECT er.*, a.username, 
                DATE_FORMAT(er.updated_at, '%Y-%m-%d %H:%i:%s') as update_time
                FROM exchange_rates er 
                LEFT JOIN admins a ON er.updated_by = a.id 
                ORDER BY er.updated_at DESC 
                LIMIT 20";
$historyResult = $conn->query($historyQuery);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'update_rate') {
        $id = (int)$_POST['id'];
        $rate = floatval($_POST['rate']);
        
        if ($rate <= 0) {
            $response['message'] = 'Rate must be greater than 0';
        } else {
            $stmt = $conn->prepare("UPDATE exchange_rates SET rate = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("dii", $rate, $_SESSION['admin_id'], $id);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Exchange rate updated successfully'];
                
                // Log admin action
                $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, 'update_rate', ?, ?)");
                $details = "Updated rate ID $id to $rate";
                $ip = $_SERVER['REMOTE_ADDR'];
                $logStmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
                $logStmt->execute();
            } else {
                $response['message'] = 'Failed to update exchange rate';
            }
        }
    }
    
    if ($_POST['action'] == 'add_rate') {
        $fromCurrency = strtoupper(sanitizeInput($_POST['from_currency']));
        $toCurrency = strtoupper(sanitizeInput($_POST['to_currency']));
        $rate = floatval($_POST['rate']);
        
        // Check if pair already exists
        $checkStmt = $conn->prepare("SELECT id FROM exchange_rates WHERE from_currency = ? AND to_currency = ?");
        $checkStmt->bind_param("ss", $fromCurrency, $toCurrency);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $response['message'] = 'This currency pair already exists';
        } elseif ($rate <= 0) {
            $response['message'] = 'Rate must be greater than 0';
        } elseif ($fromCurrency == $toCurrency) {
            $response['message'] = 'From and To currencies must be different';
        } else {
            $stmt = $conn->prepare("INSERT INTO exchange_rates (from_currency, to_currency, rate, updated_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssdi", $fromCurrency, $toCurrency, $rate, $_SESSION['admin_id']);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Exchange rate added successfully'];
                
                // Log admin action
                $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, 'add_rate', ?, ?)");
                $details = "Added rate $fromCurrency/$toCurrency: $rate";
                $ip = $_SERVER['REMOTE_ADDR'];
                $logStmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
                $logStmt->execute();
            } else {
                $response['message'] = 'Failed to add exchange rate';
            }
        }
    }
    
    if ($_POST['action'] == 'delete_rate') {
        $id = (int)$_POST['id'];
        
        // Get rate details before deleting
        $getStmt = $conn->prepare("SELECT from_currency, to_currency, rate FROM exchange_rates WHERE id = ?");
        $getStmt->bind_param("i", $id);
        $getStmt->execute();
        $rateDetails = $getStmt->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("DELETE FROM exchange_rates WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Exchange rate deleted successfully'];
            
            // Log admin action
            $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, 'delete_rate', ?, ?)");
            $details = "Deleted rate {$rateDetails['from_currency']}/{$rateDetails['to_currency']}: {$rateDetails['rate']}";
            $ip = $_SERVER['REMOTE_ADDR'];
            $logStmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
            $logStmt->execute();
        } else {
            $response['message'] = 'Failed to delete exchange rate';
        }
    }
    
    if ($_POST['action'] == 'bulk_update') {
        $updates = json_decode($_POST['updates'], true);
        $successCount = 0;
        $totalCount = count($updates);
        
        $conn->begin_transaction();
        
        try {
            foreach ($updates as $update) {
                $stmt = $conn->prepare("UPDATE exchange_rates SET rate = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("dii", $update['rate'], $_SESSION['admin_id'], $update['id']);
                if ($stmt->execute()) {
                    $successCount++;
                }
            }
            
            $conn->commit();
            $response = [
                'success' => true, 
                'message' => "Successfully updated $successCount out of $totalCount rates"
            ];
            
            // Log admin action
            $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, 'bulk_update', ?, ?)");
            $details = "Bulk updated $successCount exchange rates";
            $ip = $_SERVER['REMOTE_ADDR'];
            $logStmt->bind_param("iss", $_SESSION['admin_id'], $details, $ip);
            $logStmt->execute();
            
        } catch (Exception $e) {
            $conn->rollback();
            $response = ['success' => false, 'message' => 'Bulk update failed'];
        }
    }
    
    // Return JSON response for AJAX requests
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exchange Rates - UlayaPay Admin</title>
    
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

        .stat-icon.rates { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .stat-icon.pairs { background: linear-gradient(135deg, #10b981, #059669); }
        .stat-icon.updated { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
        .stat-icon.currencies { background: linear-gradient(135deg, #f59e0b, #d97706); }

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

        /* Action Bar */
        .action-bar {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
        }

        .btn-primary-custom {
            background: var(--gradient);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-outline-custom {
            background: white;
            color: var(--dark);
            border: 2px solid #e2e8f0;
            padding: 0.8rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-outline-custom:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-outline-custom.danger:hover {
            border-color: var(--danger);
            color: var(--danger);
        }

        /* Exchange Rates Table */
        .table-card {
            background: white;
            border-radius: 25px;
            padding: 1.8rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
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

        .currency-pair {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .currency-flag {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 0.8rem;
        }

        .currency-code {
            font-weight: 700;
            color: var(--dark);
        }

        .rate-input {
            width: 120px;
            padding: 0.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .rate-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .rate-input.edited {
            border-color: var(--warning);
            background: #fef3c7;
        }

        .update-badge {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
        }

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

        .action-btn.save:hover { background: linear-gradient(135deg, #10b981, #059669); }
        .action-btn.delete:hover { background: linear-gradient(135deg, #ef4444, #dc2626); }

        /* History Card */
        .history-card {
            background: white;
            border-radius: 25px;
            padding: 1.8rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.05);
        }

        .history-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .history-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .history-item:hover {
            background: #f8fafc;
            border-radius: 12px;
        }

        .history-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(37, 99, 235, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            margin-right: 1rem;
        }

        .history-details {
            flex: 1;
        }

        .history-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.2rem;
        }

        .history-meta {
            font-size: 0.8rem;
            color: #64748b;
        }

        .history-time {
            font-size: 0.75rem;
            color: #94a3b8;
        }

        /* Modal */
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

        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            padding: 0.8rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        /* Responsive */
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
            .action-bar {
                flex-direction: column;
                gap: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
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
                    <a class="nav-link" href="users.php">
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
                    <a class="nav-link active" href="exchange-rates.php">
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
                    <h2>Exchange Rates</h2>
                    <p>Manage currency exchange rates for the platform</p>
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
                        <div class="stat-icon rates">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo count($exchangeRates); ?></div>
                    <div class="stat-label">Total Rate Pairs</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon pairs">
                            <i class="fas fa-arrow-right-arrow-left"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo count($currencyList); ?></div>
                    <div class="stat-label">Active Currencies</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon updated">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-value">
                        <?php 
                        $latestUpdate = !empty($exchangeRates) ? max(array_column($exchangeRates, 'updated_at')) : 'N/A';
                        echo $latestUpdate != 'N/A' ? date('H:i', strtotime($latestUpdate)) : 'N/A';
                        ?>
                    </div>
                    <div class="stat-label">Last Update</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon currencies">
                            <i class="fas fa-globe"></i>
                        </div>
                    </div>
                    <div class="stat-value">MWK</div>
                    <div class="stat-label">Base Currency</div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="action-bar">
                <div>
                    <button class="btn-primary-custom me-2" onclick="showAddRateModal()">
                        <i class="fas fa-plus me-2"></i>Add Rate Pair
                    </button>
                    <button class="btn-outline-custom" onclick="refreshRates()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh
                    </button>
                </div>
                <div>
                    <button class="btn-outline-custom me-2" onclick="saveAllChanges()">
                        <i class="fas fa-save me-2"></i>Save All Changes
                    </button>
                    <button class="btn-outline-custom danger" onclick="resetRates()">
                        <i class="fas fa-undo me-2"></i>Reset
                    </button>
                </div>
            </div>

            <!-- Exchange Rates Table -->
            <div class="table-card">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-chart-line me-2 text-primary"></i>
                        Currency Exchange Rates
                    </div>
                    <div>
                        <span class="update-badge me-2">
                            <i class="fas fa-circle me-1"></i>Live
                        </span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table" id="ratesTable">
                        <thead>
                            <tr>
                                <th>Currency Pair</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Exchange Rate</th>
                                <th>Last Updated</th>
                                <th>Updated By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exchangeRates as $rate): ?>
                            <tr data-id="<?php echo $rate['id']; ?>">
                                <td>
                                    <div class="currency-pair">
                                        <div class="currency-flag">
                                            <?php echo substr($rate['from_currency'], 0, 1); ?>
                                        </div>
                                        <div>
                                            <span class="currency-code"><?php echo $rate['from_currency']; ?> → <?php echo $rate['to_currency']; ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?php echo $rate['from_currency']; ?></strong></td>
                                <td><strong><?php echo $rate['to_currency']; ?></strong></td>
                                <td>
                                    <input type="number" 
                                           class="rate-input" 
                                           value="<?php echo number_format($rate['rate'], 4); ?>" 
                                           step="0.0001" 
                                           min="0.0001"
                                           data-original="<?php echo $rate['rate']; ?>"
                                           onchange="markAsEdited(this)">
                                </td>
                                <td>
                                    <small><?php echo date('M d, H:i', strtotime($rate['updated_at'])); ?></small>
                                </td>
                                <td>
                                    <small><?php echo $rate['updated_by_name'] ?? 'System'; ?></small>
                                </td>
                                <td>
                                    <button class="action-btn save" onclick="saveRate(<?php echo $rate['id']; ?>, this)" title="Save changes">
                                        <i class="fas fa-save"></i>
                                    </button>
                                    <button class="action-btn delete" onclick="deleteRate(<?php echo $rate['id']; ?>)" title="Delete rate">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Update History -->
            <div class="history-card">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-history me-2 text-primary"></i>
                        Recent Updates
                    </div>
                </div>

                <div class="history-list">
                    <?php while ($history = $historyResult->fetch_assoc()): ?>
                    <div class="history-item">
                        <div class="history-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="history-details">
                            <div class="history-title">
                                <?php echo $history['from_currency']; ?> → <?php echo $history['to_currency']; ?> 
                                updated to <?php echo number_format($history['rate'], 4); ?>
                            </div>
                            <div class="history-meta">
                                By <?php echo $history['username'] ?? 'System'; ?>
                            </div>
                        </div>
                        <div class="history-time">
                            <i class="far fa-clock me-1"></i>
                            <?php echo date('M d, H:i', strtotime($history['update_time'])); ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Rate Modal -->
    <div class="modal fade" id="addRateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Exchange Rate Pair</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addRateForm">
                        <div class="mb-3">
                            <label class="form-label">From Currency</label>
                            <select class="form-select" name="from_currency" required>
                                <option value="">Select currency</option>
                                <?php foreach ($currencyList as $currency): ?>
                                    <option value="<?php echo $currency; ?>"><?php echo $currency; ?></option>
                                <?php endforeach; ?>
                                <option value="MWK">MWK (Malawi Kwacha)</option>
                                <option value="USD">USD (US Dollar)</option>
                                <option value="ZAR">ZAR (South African Rand)</option>
                                <option value="KES">KES (Kenyan Shilling)</option>
                                <option value="TZS">TZS (Tanzanian Shilling)</option>
                                <option value="UGX">UGX (Ugandan Shilling)</option>
                                <option value="GBP">GBP (British Pound)</option>
                                <option value="EUR">EUR (Euro)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">To Currency</label>
                            <select class="form-select" name="to_currency" required>
                                <option value="">Select currency</option>
                                <?php foreach ($currencyList as $currency): ?>
                                    <option value="<?php echo $currency; ?>"><?php echo $currency; ?></option>
                                <?php endforeach; ?>
                                <option value="MWK">MWK (Malawi Kwacha)</option>
                                <option value="USD">USD (US Dollar)</option>
                                <option value="ZAR">ZAR (South African Rand)</option>
                                <option value="KES">KES (Kenyan Shilling)</option>
                                <option value="TZS">TZS (Tanzanian Shilling)</option>
                                <option value="UGX">UGX (Ugandan Shilling)</option>
                                <option value="GBP">GBP (British Pound)</option>
                                <option value="EUR">EUR (Euro)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Exchange Rate</label>
                            <input type="number" class="form-control" name="rate" step="0.0001" min="0.0001" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="addRate()">Add Rate</button>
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

        // Track edited rows
        let editedRows = new Set();

        // Toggle sidebar
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Mark input as edited
        function markAsEdited(input) {
            const row = input.closest('tr');
            const id = row.dataset.id;
            input.classList.add('edited');
            editedRows.add(id);
        }

        // Save individual rate
        function saveRate(id, button) {
            const row = button.closest('tr');
            const input = row.querySelector('.rate-input');
            const newRate = parseFloat(input.value);
            const originalRate = parseFloat(input.dataset.original);

            if (newRate === originalRate) {
                Swal.fire({
                    icon: 'info',
                    title: 'No Changes',
                    text: 'The rate has not been modified',
                    timer: 2000
                });
                return;
            }

            Swal.fire({
                title: 'Update Rate?',
                text: `Change rate from ${originalRate.toFixed(4)} to ${newRate.toFixed(4)}`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, update',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('exchange_rates.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: `action=update_rate&id=${id}&rate=${newRate}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            input.dataset.original = newRate;
                            input.classList.remove('edited');
                            editedRows.delete(id);
                            
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated!',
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

        // Save all changes
        function saveAllChanges() {
            if (editedRows.size === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'No Changes',
                    text: 'No rates have been modified',
                    timer: 2000
                });
                return;
            }

            const updates = [];
            editedRows.forEach(id => {
                const row = document.querySelector(`tr[data-id="${id}"]`);
                const input = row.querySelector('.rate-input');
                updates.push({
                    id: id,
                    rate: parseFloat(input.value)
                });
            });

            Swal.fire({
                title: 'Save All Changes?',
                text: `You are about to update ${editedRows.size} exchange rate(s)`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, save all',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('exchange_rates.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: `action=bulk_update&updates=${JSON.stringify(updates)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: data.message,
                                timer: 2000,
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

        // Delete rate
        function deleteRate(id) {
            const row = document.querySelector(`tr[data-id="${id}"]`);
            const pair = row.querySelector('.currency-code').textContent;

            Swal.fire({
                title: 'Delete Rate?',
                text: `Are you sure you want to delete the rate for ${pair}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('exchange_rates.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: `action=delete_rate&id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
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

        // Show add rate modal
        function showAddRateModal() {
            new bootstrap.Modal(document.getElementById('addRateModal')).show();
        }

        // Add new rate
        function addRate() {
            const form = document.getElementById('addRateForm');
            const formData = new FormData(form);
            formData.append('action', 'add_rate');

            fetch('exchange_rates.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Added!',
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

        // Refresh rates
        function refreshRates() {
            Swal.fire({
                title: 'Refreshing...',
                text: 'Fetching latest exchange rates',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                    
                    // Simulate API call
                    setTimeout(() => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Refreshed!',
                            text: 'Exchange rates have been updated',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }, 1500);
                }
            });
        }

        // Reset rates
        function resetRates() {
            Swal.fire({
                title: 'Reset Changes?',
                text: 'This will revert all unsaved changes',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, reset',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    location.reload();
                }
            });
        }

        // Auto-refresh rates every 60 seconds
        setInterval(() => {
            // You can implement auto-refresh logic here
            console.log('Auto-refreshing rates...');
        }, 60000);
    </script>
</body>
</html>