<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

// Initialize date filters
$report_type = isset($_GET['report']) ? $_GET['report'] : 'daily';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01'); // First day of current month
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d'); // Today
$fuel_type = isset($_GET['fuel_type']) ? $_GET['fuel_type'] : 'all';

// Default date ranges
if ($report_type == 'daily') {
    $date_from = date('Y-m-d');
    $date_to = date('Y-m-d');
} elseif ($report_type == 'weekly') {
    $date_from = date('Y-m-d', strtotime('-7 days'));
    $date_to = date('Y-m-d');
} elseif ($report_type == 'monthly') {
    $date_from = date('Y-m-01');
    $date_to = date('Y-m-d');
} elseif ($report_type == 'yearly') {
    $date_from = date('Y-01-01');
    $date_to = date('Y-m-d');
} elseif ($report_type == 'custom') {
    // Use the submitted dates
    if (isset($_GET['date_from']) && isset($_GET['date_to'])) {
        $date_from = $_GET['date_from'];
        $date_to = $_GET['date_to'];
    }
}

// Build WHERE clause for reports
$where_clause = "WHERE transaction_date BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'";
if ($fuel_type != 'all') {
    $where_clause .= " AND fuel_type = '$fuel_type'";
}

// Get summary statistics
$summary_query = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(total_amount) as total_revenue,
                    AVG(total_amount) as avg_transaction,
                    SUM(quantity) as total_quantity,
                    SUM(CASE WHEN payment_status = 'Success' THEN total_amount ELSE 0 END) as successful_revenue,
                    SUM(CASE WHEN payment_status = 'Success' THEN 1 ELSE 0 END) as successful_count
                  FROM transactions 
                  $where_clause";

$summary_result = $conn->query($summary_query);
$summary = $summary_result->fetch_assoc();

// Get daily sales trend
$daily_trend_query = "SELECT 
                        DATE(transaction_date) as date,
                        COUNT(*) as transaction_count,
                        SUM(total_amount) as daily_revenue,
                        SUM(quantity) as daily_quantity
                      FROM transactions 
                      WHERE transaction_date BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'
                      GROUP BY DATE(transaction_date)
                      ORDER BY date";

$daily_trend_result = $conn->query($daily_trend_query);
$daily_data = [];
$date_labels = [];
$revenue_data = [];
$quantity_data = [];

while ($row = $daily_trend_result->fetch_assoc()) {
    $daily_data[] = $row;
    $date_labels[] = date('d M', strtotime($row['date']));
    $revenue_data[] = $row['daily_revenue'];
    $quantity_data[] = $row['daily_quantity'];
}

// Get fuel type distribution
$fuel_dist_query = "SELECT 
                      fuel_type,
                      COUNT(*) as transaction_count,
                      SUM(total_amount) as total_revenue,
                      SUM(quantity) as total_quantity
                    FROM transactions 
                    $where_clause
                    GROUP BY fuel_type
                    ORDER BY total_revenue DESC";

$fuel_dist_result = $conn->query($fuel_dist_query);
$fuel_data = [];
$fuel_labels = [];
$fuel_revenue = [];

while ($row = $fuel_dist_result->fetch_assoc()) {
    $fuel_data[] = $row;
    $fuel_labels[] = $row['fuel_type'];
    $fuel_revenue[] = $row['total_revenue'];
}

// Get pump performance - FIXED: Removed pump_name reference
$pump_perf_query = "SELECT 
                      pump_id,
                      COUNT(*) as transaction_count,
                      SUM(total_amount) as total_revenue,
                      AVG(total_amount) as avg_revenue,
                      SUM(quantity) as total_quantity
                    FROM transactions 
                    $where_clause
                    GROUP BY pump_id
                    ORDER BY total_revenue DESC
                    LIMIT 10";

$pump_perf_result = $conn->query($pump_perf_query);

// Get payment method distribution
$payment_query = "SELECT 
                    payment_method,
                    COUNT(*) as transaction_count,
                    SUM(total_amount) as total_revenue,
                    ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM transactions $where_clause)), 2) as percentage
                  FROM transactions 
                  $where_clause AND payment_method IS NOT NULL
                  GROUP BY payment_method
                  ORDER BY total_revenue DESC";

$payment_result = $conn->query($payment_query);

// Get top users
$top_users_query = "SELECT 
                      t.user_id,
                      u.name,
                      u.email,
                      COUNT(t.id) as transaction_count,
                      SUM(t.total_amount) as total_spent,
                      AVG(t.total_amount) as avg_spent
                    FROM transactions t
                    LEFT JOIN users u ON t.user_id = u.id
                    $where_clause
                    GROUP BY t.user_id
                    ORDER BY total_spent DESC
                    LIMIT 10";

$top_users_result = $conn->query($top_users_query);

// Get success rate over time
$success_query = "SELECT 
                    DATE(transaction_date) as date,
                    COUNT(*) as total_transactions,
                    SUM(CASE WHEN payment_status = 'Success' THEN 1 ELSE 0 END) as successful,
                    ROUND((SUM(CASE WHEN payment_status = 'Success' THEN 1 ELSE 0 END) * 100.0 / COUNT(*)), 2) as success_rate
                  FROM transactions 
                  WHERE transaction_date BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'
                  GROUP BY DATE(transaction_date)
                  ORDER BY date";

$success_result = $conn->query($success_query);
$success_data = [];
while ($row = $success_result->fetch_assoc()) {
    $success_data[] = $row;
}

// Get hour-wise distribution
$hour_query = "SELECT 
                 HOUR(transaction_date) as hour,
                 COUNT(*) as transaction_count,
                 SUM(total_amount) as total_revenue
               FROM transactions 
               $where_clause
               GROUP BY HOUR(transaction_date)
               ORDER BY hour";

$hour_result = $conn->query($hour_query);
$hour_data = [];
while ($row = $hour_result->fetch_assoc()) {
    $hour_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Smart Fueling System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            background: linear-gradient(180deg, #ffffff 0%, #f0f3f6 100%);
            color: blue;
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
            color: rgb(0, 0, 0);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(198, 8, 8, 0.89);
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
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .summary-card:hover {
            transform: translateY(-5px);
        }
        
        .summary-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.5rem;
        }
        
        .summary-card:nth-child(1) .summary-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .summary-card:nth-child(2) .summary-icon {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        
        .summary-card:nth-child(3) .summary-icon {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        
        .summary-card:nth-child(4) .summary-icon {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        
        .summary-card:nth-child(5) .summary-icon {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }
        
        .summary-card:nth-child(6) .summary-icon {
            background: linear-gradient(135deg, #30cfd0 0%, #330867 100%);
            color: white;
        }
        
        .summary-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .summary-label {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 500;
        }
        
        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .chart-header h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .chart-container {
            height: 300px;
            position: relative;
        }
        
        /* Tables Section */
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .table-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
        }
        
        .table-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .table-header h3 {
            font-size: 1.1rem;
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
            min-width: 400px;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid var(--border);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }
        
        .table tr:hover {
            background-color: #f8f9fa;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-primary {
            background: #cce5ff;
            color: #004085;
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
            flex-wrap: wrap;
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
        
        /* Date Range Display */
        .date-range {
            background: white;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .date-range i {
            color: var(--primary);
        }
        
        .date-range span {
            font-weight: 600;
            color: var(--dark);
        }
        
        /* Quick Report Links */
        .quick-links {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .report-link {
            padding: 8px 15px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 6px;
            color: var(--dark);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .report-link:hover, .report-link.active {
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
            .charts-grid,
            .tables-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-buttons {
                flex-direction: column;
            }
        }
        
        @media (max-width: 576px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 15px;
            }
            
            .quick-links {
                flex-direction: column;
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
                    <a href="reports.php" class="nav-link active">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <h1>Reports & Analytics</h1>
                    <p>Comprehensive insights and performance metrics</p>
                </div>
                
                <div class="user-actions">
                    <button class="btn-logout" onclick="window.location.href='../logout.php'">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </button>
                </div>
            </div>
            
            <!-- Quick Report Links -->
            <div class="quick-links">
                <a href="?report=daily" class="report-link <?php echo $report_type == 'daily' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-day"></i> Daily
                </a>
                <a href="?report=weekly" class="report-link <?php echo $report_type == 'weekly' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-week"></i> Weekly
                </a>
                <a href="?report=monthly" class="report-link <?php echo $report_type == 'monthly' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i> Monthly
                </a>
                <a href="?report=yearly" class="report-link <?php echo $report_type == 'yearly' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar"></i> Yearly
                </a>
                <a href="?report=custom" class="report-link <?php echo $report_type == 'custom' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i> Custom
                </a>
            </div>
            
            <!-- Date Range Display -->
            <div class="date-range">
                <i class="fas fa-calendar-alt"></i>
                <span>Reporting Period:</span> 
                <?php echo date('F d, Y', strtotime($date_from)); ?> 
                to 
                <?php echo date('F d, Y', strtotime($date_to)); ?>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <h3><i class="fas fa-filter"></i> Filter Reports</h3>
                <form method="GET" class="filter-grid">
                    <input type="hidden" name="report" value="custom">
                    
                    <div class="filter-group">
                        <label for="date_from">Date From</label>
                        <input type="date" id="date_from" name="date_from" class="filter-control" 
                               value="<?php echo htmlspecialchars($date_from); ?>" required>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date_to">Date To</label>
                        <input type="date" id="date_to" name="date_to" class="filter-control" 
                               value="<?php echo htmlspecialchars($date_to); ?>" required>
                    </div>
                    
                    <div class="filter-group">
                        <label for="fuel_type">Fuel Type</label>
                        <select id="fuel_type" name="fuel_type" class="filter-control">
                            <option value="all">All Fuel Types</option>
                            <option value="Petrol" <?php echo $fuel_type == 'Petrol' ? 'selected' : ''; ?>>Petrol</option>
                            <option value="Diesel" <?php echo $fuel_type == 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                            <option value="CNG" <?php echo $fuel_type == 'CNG' ? 'selected' : ''; ?>>CNG</option>
                            <option value="Electric" <?php echo $fuel_type == 'Electric' ? 'selected' : ''; ?>>Electric</option>
                        </select>
                    </div>
                    
                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-chart-line"></i> Generate Report
                        </button>
                        <button type="button" onclick="printReport()" class="btn btn-secondary">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="summary-value"><?php echo number_format($summary['total_transactions'] ?? 0); ?></div>
                    <div class="summary-label">Total Transactions</div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                    <div class="summary-value">₹<?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
                    <div class="summary-label">Total Revenue</div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="summary-value"><?php echo number_format($summary['total_quantity'] ?? 0, 2); ?> L</div>
                    <div class="summary-label">Total Quantity</div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="summary-value"><?php echo number_format($summary['successful_count'] ?? 0); ?></div>
                    <div class="summary-label">Successful Transactions</div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="summary-value">₹<?php echo number_format($summary['avg_transaction'] ?? 0, 2); ?></div>
                    <div class="summary-label">Avg. Transaction</div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="summary-value">
                        <?php 
                        $success_rate = ($summary['total_transactions'] > 0) 
                            ? round(($summary['successful_count'] / $summary['total_transactions']) * 100, 1) 
                            : 0;
                        echo $success_rate; 
                        ?>%
                    </div>
                    <div class="summary-label">Success Rate</div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-grid">
                <!-- Revenue Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Revenue Trend</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
                
                <!-- Fuel Distribution Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Fuel Type Distribution</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="fuelChart"></canvas>
                    </div>
                </div>
                
                <!-- Success Rate Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Transaction Success Rate</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="successChart"></canvas>
                    </div>
                </div>
                
                <!-- Hourly Distribution Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Hourly Transaction Pattern</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="hourChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Tables Section -->
            <div class="tables-grid">
                <!-- Top Performing Pumps -->
                <div class="table-card">
                    <div class="table-header">
                        <h3><i class="fas fa-gas-pump"></i> Top Performing Pumps</h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Pump ID</th>
                                    <th>Transactions</th>
                                    <th>Revenue</th>
                                    <th>Quantity</th>
                                    <th>Avg. Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($pump_perf_result->num_rows > 0): ?>
                                    <?php while ($pump = $pump_perf_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>Pump #<?php echo $pump['pump_id']; ?></td>
                                        <td><?php echo $pump['transaction_count']; ?></td>
                                        <td>₹<?php echo number_format($pump['total_revenue'], 2); ?></td>
                                        <td><?php echo number_format($pump['total_quantity'], 2); ?> L</td>
                                        <td>₹<?php echo number_format($pump['avg_revenue'], 2); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px;">
                                            No pump data available for the selected period
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Top Users -->
                <div class="table-card">
                    <div class="table-header">
                        <h3><i class="fas fa-users"></i> Top Users</h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Transactions</th>
                                    <th>Total Spent</th>
                                    <th>Avg. Spent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($top_users_result->num_rows > 0): ?>
                                    <?php while ($user = $top_users_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($user['email']); ?></small>
                                        </td>
                                        <td><?php echo $user['transaction_count']; ?></td>
                                        <td>₹<?php echo number_format($user['total_spent'], 2); ?></td>
                                        <td>₹<?php echo number_format($user['avg_spent'], 2); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; padding: 20px;">
                                            No user data available for the selected period
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Payment Method Distribution -->
                <div class="table-card">
                    <div class="table-header">
                        <h3><i class="fas fa-credit-card"></i> Payment Methods</h3>
                    </div>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Payment Method</th>
                                    <th>Transactions</th>
                                    <th>Revenue</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($payment_result->num_rows > 0): ?>
                                    <?php while ($payment = $payment_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                        <td><?php echo $payment['transaction_count']; ?></td>
                                        <td>₹<?php echo number_format($payment['total_revenue'], 2); ?></td>
                                        <td>
                                            <span class="badge badge-primary">
                                                <?php echo $payment['percentage']; ?>%
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; padding: 20px;">
                                            No payment data available
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Export Section -->
            <div class="export-section">
                <h3><i class="fas fa-download"></i> Export Reports</h3>
                <div class="export-buttons">
                    <button onclick="exportToPDF()" class="btn-export">
                        <i class="fas fa-file-pdf"></i> Export as PDF
                    </button>
                    <button onclick="exportToExcel()" class="btn-export">
                        <i class="fas fa-file-excel"></i> Export as Excel
                    </button>
                    <button onclick="exportToCSV()" class="btn-export">
                        <i class="fas fa-file-csv"></i> Export as CSV
                    </button>
                    <button onclick="printReport()" class="btn-export">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($date_labels); ?>,
                datasets: [{
                    label: 'Daily Revenue (₹)',
                    data: <?php echo json_encode($revenue_data); ?>,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    }
                }
            }
        });
        
        // Fuel Distribution Chart
        const fuelCtx = document.getElementById('fuelChart').getContext('2d');
        const fuelChart = new Chart(fuelCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($fuel_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($fuel_revenue); ?>,
                    backgroundColor: [
                        '#4361ee',
                        '#4cc9a8',
                        '#ffc107',
                        '#ef233c',
                        '#6c757d',
                        '#9d4edd'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += '₹' + context.parsed.toLocaleString();
                                return label;
                            }
                        }
                    }
                }
            }
        });
        
        // Success Rate Chart
        const successCtx = document.getElementById('successChart').getContext('2d');
        const successChart = new Chart(successCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($success_data, 'date')); ?>,
                datasets: [{
                    label: 'Success Rate (%)',
                    data: <?php echo json_encode(array_column($success_data, 'success_rate')); ?>,
                    backgroundColor: '#4cc9a8',
                    borderColor: '#3db895',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    }
                }
            }
        });
        
        // Hourly Distribution Chart
        const hourCtx = document.getElementById('hourChart').getContext('2d');
        
        // Prepare hour labels (0-23)
        const hourLabels = Array.from({length: 24}, (_, i) => {
            const hour = i % 12 || 12;
            const period = i < 12 ? 'AM' : 'PM';
            return hour + ' ' + period;
        });
        
        // Prepare hour data (initialize with zeros)
        const hourRevenue = Array(24).fill(0);
        <?php 
        foreach ($hour_data as $hour) {
            echo "if (hourRevenue[{$hour['hour']}] !== undefined) hourRevenue[{$hour['hour']}] = {$hour['total_revenue']};";
        }
        ?>
        
        const hourChart = new Chart(hourCtx, {
            type: 'bar',
            data: {
                labels: hourLabels,
                datasets: [{
                    label: 'Revenue by Hour (₹)',
                    data: hourRevenue,
                    backgroundColor: '#fa709a',
                    borderColor: '#f5576c',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    }
                }
            }
        });
        
        // Print report
        function printReport() {
            window.print();
        }
        
        // Export functions
        function exportToPDF() {
            alert('PDF export will be implemented soon. This would generate a comprehensive PDF report.');
        }
        
        function exportToExcel() {
            const params = new URLSearchParams(window.location.search);
            window.location.href = 'export_report.php?format=excel&' + params.toString();
        }
        
        function exportToCSV() {
            const params = new URLSearchParams(window.location.search);
            window.location.href = 'export_report.php?format=csv&' + params.toString();
        }
        
        // Update quick links to maintain other parameters
        document.querySelectorAll('.report-link').forEach(link => {
            link.addEventListener('click', function(e) {
                if (this.href.includes('report=')) {
                    const url = new URL(this.href);
                    const reportType = url.searchParams.get('report');
                    
                    // Update the form's report type
                    document.querySelector('input[name="report"]').value = reportType;
                    
                    // If not custom, update dates
                    if (reportType !== 'custom') {
                        e.preventDefault();
                        window.location.href = `?report=${reportType}`;
                    }
                }
            });
        });
        
        // Auto-refresh every 5 minutes for real-time updates
        setTimeout(function() {
            window.location.reload();
        }, 300000); // 5 minutes
    </script>
</body>
</html>

<?php
// Close database connections
$conn->close();
?>