<?php
session_start();
require_once '../db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit();
}

// Get admin name for welcome message
$admin_name = "Admin";
if (isset($_SESSION['full_name'])) {
    $admin_name = $_SESSION['full_name'];
} elseif (isset($_SESSION['username'])) {
    $admin_name = $_SESSION['username'];
}

// Initialize variables
$search = '';
$status_filter = '';
$date_from = '';
$date_to = '';

// Handle search and filters
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    $status_filter = isset($_POST['status_filter']) ? $_POST['status_filter'] : '';
    $date_from = isset($_POST['date_from']) ? $_POST['date_from'] : '';
    $date_to = isset($_POST['date_to']) ? $_POST['date_to'] : '';
}

// Query to get transactions with user info
$query = "SELECT t.*, u.name as user_name, u.email, u.phone 
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE 1=1";

$params = [];
$types = '';

// Apply search filter
if (!empty($search)) {
    $query .= " AND (t.transaction_id LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

// Apply status filter
if (!empty($status_filter)) {
    $query .= " AND t.payment_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

// Apply date filters
if (!empty($date_from)) {
    $query .= " AND DATE(t.transaction_date) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $query .= " AND DATE(t.transaction_date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

$query .= " ORDER BY t.transaction_date DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Calculate statistics
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$this_month = date('Y-m');

$stats_query = "SELECT 
                COUNT(*) as total_count,
                SUM(total_amount) as total_revenue,
                SUM(CASE WHEN payment_status = 'Success' THEN total_amount ELSE 0 END) as successful_revenue,
                SUM(CASE WHEN DATE(transaction_date) = ? THEN total_amount ELSE 0 END) as today_revenue,
                SUM(CASE WHEN DATE(transaction_date) = ? THEN 1 ELSE 0 END) as today_count,
                SUM(CASE WHEN DATE_FORMAT(transaction_date, '%Y-%m') = ? THEN total_amount ELSE 0 END) as month_revenue
                FROM transactions";

$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param('sss', $today, $today, $this_month);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();

// Get success rate
$success_rate = 0;
if ($stats['total_count'] > 0) {
    $success_count = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE payment_status = 'Success'")->fetch_assoc()['count'];
    $success_rate = round(($success_count / $stats['total_count']) * 100);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Smart Fueling System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #6c757d;
            --success: #4cc9a8;
            --warning: #ffc107;
            --danger: #ef233c;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --border: #dee2e6;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f7fb;
            color: #333;
            line-height: 1.6;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .logo {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .logo h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
        }
        
        .logo span {
            color: var(--primary);
        }
        
        .user-info {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .user-info h4 {
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .user-info p {
            color: rgba(255,255,255,0.7);
            font-size: 0.9rem;
        }
        
        .nav-menu {
            padding: 20px 0;
        }
        
        .nav-item {
            list-style: none;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 3px solid var(--primary);
        }
        
        .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }
        
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .page-title h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .page-title p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .user-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn-logout {
            background: var(--danger);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-logout:hover {
            background: #d90429;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }
        
        .stat-card:nth-child(1) .stat-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        
        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        
        .stat-card:nth-child(4) .stat-icon {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        
        .stat-card h3 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .stat-subtext {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
        }
        
        .filter-section h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-section h3 i {
            color: var(--primary);
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .filter-group {
            margin-bottom: 0;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 0.9rem;
        }
        
        .filter-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .filter-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: var(--gray-light);
            color: var(--dark);
        }
        
        .btn-secondary:hover {
            background: var(--gray);
            color: white;
        }
        
        /* Table Section */
        .table-section {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            margin-bottom: 30px;
        }
        
        .table-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table td {
            padding: 15px;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }
        
        .table tr:hover {
            background-color: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-success {
            background: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-refunded {
            background: #cce5ff;
            color: #004085;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-action {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            font-size: 0.85rem;
        }
        
        .btn-view {
            background: var(--primary);
            color: white;
        }
        
        .btn-view:hover {
            background: var(--primary-dark);
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: #3db895;
        }
        
        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #d90429;
        }
        
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .no-data h3 {
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        /* Export Section */
        .export-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
        }
        
        .export-section h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--dark);
        }
        
        .export-buttons {
            display: flex;
            gap: 15px;
        }
        
        .btn-export {
            background: white;
            border: 1px solid var(--border);
            color: var(--dark);
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-export:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .logo h2,
            .sidebar .user-info h4,
            .sidebar .user-info p,
            .sidebar .nav-link span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .nav-link {
                justify-content: center;
                padding: 15px;
            }
            
            .nav-link i {
                margin-right: 0;
                font-size: 1.2rem;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .table-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .export-buttons {
                flex-direction: column;
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <h2>Smart<span>Fuel</span></h2>
            </div>
            
            <div class="user-info">
                <h4><?php echo htmlspecialchars($admin_name); ?></h4>
                <p>Administrator</p>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="transactions.php" class="nav-link active">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Transactions</span>
                    </a>
                </li>
                
               
                
                
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <h1>Transaction Management</h1>
                    <p>View and manage all fueling transactions</p>
                </div>
                
                <div class="user-actions">
                    <button class="btn-logout" onclick="window.location.href='../logout.php'">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </button>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <h3>Total Transactions</h3>
                    <div class="stat-value"><?php echo number_format($stats['total_count']); ?></div>
                    <div class="stat-subtext">All-time transactions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                    <h3>Total Revenue</h3>
                    <div class="stat-value">₹<?php echo number_format($stats['total_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-subtext">All-time revenue</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Today's Revenue</h3>
                    <div class="stat-value">₹<?php echo number_format($stats['today_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-subtext"><?php echo $stats['today_count']; ?> transactions today</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <h3>Success Rate</h3>
                    <div class="stat-value"><?php echo $success_rate; ?>%</div>
                    <div class="stat-subtext">Successful transactions rate</div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <h3><i class="fas fa-filter"></i> Filter Transactions</h3>
                <form method="POST" class="filter-grid">
                    <div class="filter-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" class="filter-control" 
                               placeholder="Transaction ID, Name, Email, Phone..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="status_filter">Status</label>
                        <select id="status_filter" name="status_filter" class="filter-control">
                            <option value="">All Status</option>
                            <option value="Success" <?php echo $status_filter == 'Success' ? 'selected' : ''; ?>>Success</option>
                            <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Failed" <?php echo $status_filter == 'Failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="Refunded" <?php echo $status_filter == 'Refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date_from">Date From</label>
                        <input type="date" id="date_from" name="date_from" class="filter-control" 
                               value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="date_to">Date To</label>
                        <input type="date" id="date_to" name="date_to" class="filter-control" 
                               value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                    
                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <button type="button" onclick="resetFilters()" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Transactions Table -->
            <div class="table-section">
                <div class="table-header">
                    <h3><i class="fas fa-list"></i> Transaction Records</h3>
                    <div>
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>
                
                <div class="table-container">
                    <?php if ($result->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Transaction ID</th>
                                    <th>User Details</th>
                                    <th>Pump ID</th>
                                    <th>Fuel & Quantity</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment Method</th>
                                    <th>Date & Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): 
                                    $status_class = 'status-' . strtolower($row['payment_status']);
                                ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['transaction_id']); ?></strong></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['user_name'] ?? 'N/A'); ?></strong><br>
                                        <small><?php echo htmlspecialchars($row['email'] ?? ''); ?></small><br>
                                        <small><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></small>
                                    </td>
                                    <td>Pump #<?php echo $row['pump_id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['fuel_type']); ?></strong><br>
                                        <small><?php echo $row['quantity']; ?> L</small>
                                    </td>
                                    <td>
                                        <strong>₹<?php echo number_format($row['total_amount'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $row['payment_status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($row['payment_method'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        <?php echo date('d M Y', strtotime($row['transaction_date'])); ?><br>
                                        <small><?php echo date('h:i A', strtotime($row['transaction_date'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button onclick="viewTransaction(<?php echo $row['id']; ?>)" 
                                                    class="btn-action btn-view" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($row['payment_status'] == 'Pending'): ?>
                                                <button onclick="updateStatus(<?php echo $row['id']; ?>, 'Success')" 
                                                        class="btn-action btn-success" title="Mark as Success">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($row['payment_status'] == 'Success'): ?>
                                                <button onclick="issueRefund(<?php echo $row['id']; ?>)" 
                                                        class="btn-action btn-warning" title="Issue Refund">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-inbox"></i>
                            <h3>No Transactions Found</h3>
                            <p>No transaction records match your search criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Export Section -->
            <div class="export-section">
                <h3><i class="fas fa-download"></i> Export Data</h3>
                <div class="export-buttons">
                    <button onclick="exportToCSV()" class="btn-export">
                        <i class="fas fa-file-csv"></i> Export to CSV
                    </button>
                    <button onclick="exportToExcel()" class="btn-export">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </button>
                    <button onclick="exportToPDF()" class="btn-export">
                        <i class="fas fa-file-pdf"></i> Export to PDF
                    </button>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Reset filters
        function resetFilters() {
            document.getElementById('search').value = '';
            document.getElementById('status_filter').value = '';
            document.getElementById('date_from').value = '';
            document.getElementById('date_to').value = '';
            document.querySelector('form').submit();
        }
        
        // View transaction details
        function viewTransaction(id) {
            window.open('view_transaction.php?id=' + id, '_blank');
        }
        
        // Update payment status
        function updateStatus(id, status) {
            if (confirm('Mark transaction #' + id + ' as ' + status + '?')) {
                window.location.href = 'update_status.php?id=' + id + '&status=' + status;
            }
        }
        
        // Issue refund
        function issueRefund(id) {
            if (confirm('Issue refund for transaction #' + id + '?')) {
                window.location.href = 'issue_refund.php?id=' + id;
            }
        }
        
        // Export functions
        function exportToCSV() {
            alert('CSV export feature will be implemented soon');
            // window.location.href = 'export.php?format=csv';
        }
        
        function exportToExcel() {
            alert('Excel export feature will be implemented soon');
            // window.location.href = 'export.php?format=excel';
        }
        
        function exportToPDF() {
            alert('PDF export feature will be implemented soon');
            // window.location.href = 'export.php?format=pdf';
        }
        
        // Auto-refresh page every 30 seconds to show new transactions
        setTimeout(function() {
            // Only refresh if no filters are active
            if (!document.getElementById('search').value && 
                !document.getElementById('status_filter').value &&
                !document.getElementById('date_from').value &&
                !document.getElementById('date_to').value) {
                window.location.reload();
            }
        }, 30000);
    </script>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>