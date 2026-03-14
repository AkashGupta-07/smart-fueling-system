<?php
require_once '../db.php';

// Start session and check admin login
// session_start();
// if (session_status() === PHP_SESSION_NONE) {
    // session_start();
// }

require_once '../db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit();
}

// Get admin info
$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];

// Get statistics
$total_users = countRows('users', "is_active = TRUE");
$total_pumps = countRows('pumps');
$available_pumps = countRows('pumps', "status = 'Available'");
$today_sales = fetchSingle("SELECT SUM(total_amount) as total FROM transactions 
                           WHERE DATE(transaction_date) = CURDATE() 
                           AND payment_status = 'Success'");
$today_sales = $today_sales['total'] ?? 0;

// Get recent transactions
$recent_transactions = fetchAll("
    SELECT t.*, u.name as user_name, p.pump_number 
    FROM transactions t
    LEFT JOIN users u ON t.user_id = u.id
    LEFT JOIN pumps p ON t.pump_id = p.id
    ORDER BY t.transaction_date DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Fueling System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
            color: #333;
        }
        
        .admin-navbar {
            background: linear-gradient(135deg, #2c3e50 0%, #e74c3c 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
        }
        
        .admin-logo {
            font-size: 24px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .logout-btn {
            background: #c0392b;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
        }
        
        .logout-btn:hover {
            background: #a93226;
        }
        
        .sidebar {
            background: white;
            width: 250px;
            min-height: calc(100vh - 70px);
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            position: fixed;
            left: 0;
            top: 70px;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            border-bottom: 1px solid #f0f0f0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 18px 25px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover {
            background: #f8f9fa;
            color: #e74c3c;
            padding-left: 30px;
        }
        
        .sidebar-menu a.active {
            background: #e74c3c;
            color: white;
            border-left: 4px solid #c0392b;
        }
        
        .menu-icon {
            font-size: 20px;
            margin-right: 15px;
            width: 24px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 30px;
        }
        
        .welcome-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .welcome-box h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
            display: block;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: #e74c3c;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #666;
            font-size: 16px;
        }
        
        .recent-transactions {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .section-title {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .view-all {
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
        }
        
        .transactions-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .transactions-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            color: #2c3e50;
            font-weight: 600;
            border-bottom: 2px solid #eee;
        }
        
        .transactions-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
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
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        
        .action-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .action-card:hover {
            border-color: #3498db;
            transform: translateY(-3px);
        }
        
        .action-icon {
            font-size: 30px;
            margin-bottom: 15px;
            display: block;
            color: #e74c3c;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: static;
                min-height: auto;
                margin-bottom: 20px;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Admin Navigation -->
    <nav class="admin-navbar">
        <div class="admin-logo">
            <span>⚙️</span>
            <span>Admin Panel</span>
        </div>
        <div class="admin-info">
            <div>
                Welcome, <strong><?php echo htmlspecialchars($admin_name); ?></strong>
                <br>
                <small>Administrator</small>
            </div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>
    
    <!-- Sidebar Menu -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active">
                <span class="menu-icon">📊</span> Dashboard
            </a></li>
            <li><a href="manage_pumps.php">
                <span class="menu-icon">⛽</span> Manage Pumps
            </a></li>
            <li><a href="manage_fuel.php">
                <span class="menu-icon">💰</span> Fuel Prices
            </a></li>
            <li><a href="transactions.php">
                <span class="menu-icon">📝</span> Transactions
            </a></li>
            <li><a href="users.php">
                <span class="menu-icon">👥</span> Users
            </a></li>
            <li><a href="reports.php">
                <span class="menu-icon">📈</span> Reports
            </a></li>
            <li><a href="safety_reports.php">
                <span class="menu-icon">⚠️</span> Safety Reports
            </a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Welcome Section -->
        <div class="welcome-box">
            <h1>Admin Dashboard</h1>
            <p>Manage your Smart Fueling System efficiently. Monitor sales, pumps, and user activities.</p>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?php echo $total_users; ?></div>
                <div class="stat-label">Active Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⛽</div>
                <div class="stat-value"><?php echo $available_pumps; ?>/<?php echo $total_pumps; ?></div>
                <div class="stat-label">Available Pumps</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-value">₹<?php echo number_format($today_sales, 2); ?></div>
                <div class="stat-label">Today's Sales</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-value">
                    <?php 
                    $success_rate = fetchSingle("SELECT 
                        (COUNT(CASE WHEN payment_status = 'Success' THEN 1 END) * 100.0 / COUNT(*)) as rate 
                        FROM transactions");
                    echo number_format($success_rate['rate'] ?? 0, 1) . '%';
                    ?>
                </div>
                <div class="stat-label">Success Rate</div>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="recent-transactions">
            <div class="section-title">
                <span>Recent Transactions</span>
                <a href="transactions.php" class="view-all">View All →</a>
            </div>
            
            <?php if (empty($recent_transactions)): ?>
                <p style="text-align: center; padding: 40px; color: #666;">No transactions yet.</p>
            <?php else: ?>
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Pump</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $transaction): ?>
                        <tr>
                            <td><?php echo substr($transaction['transaction_id'], 0, 12) . '...'; ?></td>
                            <td><?php echo htmlspecialchars($transaction['user_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($transaction['pump_number'] ?? 'N/A'); ?></td>
                            <td>₹<?php echo $transaction['total_amount']; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($transaction['payment_status']); ?>">
                                    <?php echo $transaction['payment_status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('H:i, M d', strtotime($transaction['transaction_date'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="action-card" onclick="window.location.href='manage_pumps.php'">
                <div class="action-icon">⛽</div>
                <h3>Manage Pumps</h3>
                <p>Add, edit, or disable fuel pumps</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='manage_fuel.php'">
                <div class="action-icon">💰</div>
                <h3>Update Prices</h3>
                <p>Change petrol/diesel prices</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='users.php'">
                <div class="action-icon">👥</div>
                <h3>User Management</h3>
                <p>View and manage users</p>
            </div>
            
            <div class="action-card" onclick="window.location.href='reports.php'">
                <div class="action-icon">📈</div>
                <h3>Generate Reports</h3>
                <p>Sales and analytics reports</p>
            </div>
        </div>
    </div>

    <script>
        // Simple dashboard interactions
        document.querySelectorAll('.action-card').forEach(card => {
            card.addEventListener('click', function() {
                window.location.href = this.getAttribute('onclick').match(/'([^']+)'/)[1];
            });
        });
        
        // Auto-refresh dashboard every 60 seconds
        setTimeout(() => {
            window.location.reload();
        }, 60000);
    </script>
</body>
</html>