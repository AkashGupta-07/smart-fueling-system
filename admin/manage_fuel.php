<?php
require_once '../db.php';

// Start session and check admin login
// session_start();
// if (!isset($_SESSION['admin_id'])) {
//     header("Location: index.php");
//     exit();
// }

// Handle price update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_prices'])) {
    $petrol_price = (float)$_POST['petrol_price'];
    $diesel_price = (float)$_POST['diesel_price'];
    
    // Update petrol pumps
    $sql1 = "UPDATE pumps SET price_per_liter = $petrol_price WHERE fuel_type = 'Petrol'";
    executeQuery($sql1);
    
    // Update diesel pumps
    $sql2 = "UPDATE pumps SET price_per_liter = $diesel_price WHERE fuel_type = 'Diesel'";
    executeQuery($sql2);
    
    $_SESSION['success'] = "Fuel prices updated successfully!";
    header("Location: manage_fuel.php");
    exit();
}

// Get current prices
$petrol_price = fetchSingle("SELECT price_per_liter FROM pumps WHERE fuel_type = 'Petrol' LIMIT 1");
$diesel_price = fetchSingle("SELECT price_per_liter FROM pumps WHERE fuel_type = 'Diesel' LIMIT 1");

$current_petrol = $petrol_price ? $petrol_price['price_per_liter'] : 102.50;
$current_diesel = $diesel_price ? $diesel_price['price_per_liter'] : 95.80;

// Get price history
$price_history = fetchAll("
    SELECT 'Petrol' as fuel_type, price_per_liter, created_at 
    FROM pumps 
    WHERE fuel_type = 'Petrol' 
    UNION 
    SELECT 'Diesel' as fuel_type, price_per_liter, created_at 
    FROM pumps 
    WHERE fuel_type = 'Diesel' 
    ORDER BY created_at DESC 
    LIMIT 20
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Fuel Prices - Admin Panel</title>
    <style>
        /* Reuse admin dashboard styles */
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
        
        .section-title {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid #e74c3c;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .price-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .price-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            text-align: center;
            border: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .price-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .price-card.petrol {
            border-color: #3498db;
        }
        
        .price-card.diesel {
            border-color: #2c3e50;
        }
        
        .fuel-icon {
            font-size: 60px;
            margin-bottom: 20px;
            display: block;
        }
        
        .fuel-name {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .current-price {
            font-size: 48px;
            font-weight: bold;
            color: #e74c3c;
            margin: 20px 0;
        }
        
        .price-input-container {
            margin: 30px 0;
        }
        
        .price-input {
            width: 100%;
            padding: 20px;
            font-size: 24px;
            text-align: center;
            border: 3px solid #eee;
            border-radius: 10px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .price-input:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .price-change {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
            margin-top: 15px;
        }
        
        .price-up {
            background: #d4edda;
            color: #155724;
        }
        
        .price-down {
            background: #f8d7da;
            color: #721c24;
        }
        
        .price-same {
            background: #fff3cd;
            color: #856404;
        }
        
        .update-form {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            margin-bottom: 40px;
        }
        
        .form-title {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #555;
            font-weight: 500;
            font-size: 18px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            padding: 18px 50px;
            font-size: 20px;
            font-weight: bold;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            display: block;
            margin: 40px auto 0;
            width: 100%;
            max-width: 300px;
        }
        
        .btn-submit:hover {
            background: linear-gradient(135deg, #27ae60 0%, #219653 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46, 204, 113, 0.3);
        }
        
        .price-history {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .history-title {
            color: #2c3e50;
            font-size: 22px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .history-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            color: #2c3e50;
            font-weight: 600;
            border-bottom: 2px solid #eee;
        }
        
        .history-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .fuel-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-petrol {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .badge-diesel {
            background: #eceff1;
            color: #37474f;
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
                Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name']); ?></strong>
            </div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>
    
    <!-- Sidebar Menu -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php">
                <span class="menu-icon">📊</span> Dashboard
            </a></li>
            <li><a href="manage_pumps.php">
                <span class="menu-icon">⛽</span> Manage Pumps
            </a></li>
            <li><a href="manage_fuel.php" class="active">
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
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <h1 class="section-title">💰 Manage Fuel Prices</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="message success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <!-- Current Prices Display -->
        <div class="price-cards">
            <div class="price-card petrol">
                <div class="fuel-icon">⛽</div>
                <div class="fuel-name">PETROL</div>
                <div class="current-price">₹<?php echo number_format($current_petrol, 2); ?></div>
                <div>Price per liter</div>
                <div class="price-change price-same">Current Market Rate</div>
            </div>
            
            <div class="price-card diesel">
                <div class="fuel-icon">🛢️</div>
                <div class="fuel-name">DIESEL</div>
                <div class="current-price">₹<?php echo number_format($current_diesel, 2); ?></div>
                <div>Price per liter</div>
                <div class="price-change price-same">Current Market Rate</div>
            </div>
        </div>
        
        <!-- Update Prices Form -->
        <div class="update-form">
            <h2 class="form-title">Update Fuel Prices</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="petrol_price">New Petrol Price (₹/Liter)</label>
                        <input type="number" id="petrol_price" name="petrol_price" 
                               class="price-input" step="0.01" min="1"
                               value="<?php echo $current_petrol; ?>" required>
                        <div style="margin-top: 10px; color: #666;">
                            Current: ₹<?php echo number_format($current_petrol, 2); ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="diesel_price">New Diesel Price (₹/Liter)</label>
                        <input type="number" id="diesel_price" name="diesel_price" 
                               class="price-input" step="0.01" min="1"
                               value="<?php echo $current_diesel; ?>" required>
                        <div style="margin-top: 10px; color: #666;">
                            Current: ₹<?php echo number_format($current_diesel, 2); ?>
                        </div>
                    </div>
                </div>
                
                <div style="text-align: center; margin: 30px 0; color: #e74c3c; font-weight: 500;">
                    ⚠️ Price change will affect all pumps immediately
                </div>
                
                <button type="submit" name="update_prices" class="btn-submit">
                    💰 Update All Prices
                </button>
            </form>
        </div>
        
        <!-- Price History -->
        <div class="price-history">
            <h2 class="history-title">Price Change History</h2>
            
            <?php if (empty($price_history)): ?>
                <p style="text-align: center; padding: 30px; color: #666;">
                    No price history available.
                </p>
            <?php else: ?>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Fuel Type</th>
                            <th>Price (₹/L)</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($price_history as $record): ?>
                        <tr>
                            <td>
                                <span class="fuel-badge badge-<?php echo strtolower($record['fuel_type']); ?>">
                                    <?php echo $record['fuel_type']; ?>
                                </span>
                            </td>
                            <td style="font-weight: bold; color: #e74c3c;">
                                ₹<?php echo number_format($record['price_per_liter'], 2); ?>
                            </td>
                            <td style="color: #666;">
                                <?php echo date('d M Y, H:i', strtotime($record['created_at'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Price input validation
        document.getElementById('petrol_price').addEventListener('change', function() {
            const value = parseFloat(this.value);
            if (value < 1) {
                alert('Price must be at least ₹1');
                this.value = <?php echo $current_petrol; ?>;
            }
            if (value > 500) {
                alert('Price seems too high. Please verify.');
            }
        });
        
        document.getElementById('diesel_price').addEventListener('change', function() {
            const value = parseFloat(this.value);
            if (value < 1) {
                alert('Price must be at least ₹1');
                this.value = <?php echo $current_diesel; ?>;
            }
            if (value > 500) {
                alert('Price seems too high. Please verify.');
            }
        });
        
        // Form submission confirmation
        document.querySelector('form').addEventListener('submit', function(e) {
            const petrol = parseFloat(document.getElementById('petrol_price').value);
            const diesel = parseFloat(document.getElementById('diesel_price').value);
            
            if (petrol === <?php echo $current_petrol; ?> && diesel === <?php echo $current_diesel; ?>) {
                if (!confirm('Prices are unchanged. Are you sure you want to continue?')) {
                    e.preventDefault();
                    return false;
                }
            } else {
                const changePetrol = petrol - <?php echo $current_petrol; ?>;
                const changeDiesel = diesel - <?php echo $current_diesel; ?>;
                
                let message = 'Confirm price changes:\n\n';
                message += `Petrol: ₹${<?php echo $current_petrol; ?>} → ₹${petrol} `;
                message += `(${changePetrol >= 0 ? '+' : ''}${changePetrol.toFixed(2)})\n`;
                message += `Diesel: ₹${<?php echo $current_diesel; ?>} → ₹${diesel} `;
                message += `(${changeDiesel >= 0 ? '+' : ''}${changeDiesel.toFixed(2)})\n\n`;
                message += 'This change will affect all pumps immediately.';
                
                if (!confirm(message)) {
                    e.preventDefault();
                    return false;
                }
            }
        });
        
        // Auto-format price inputs
        document.querySelectorAll('.price-input').forEach(input => {
            input.addEventListener('blur', function() {
                const value = parseFloat(this.value);
                if (!isNaN(value)) {
                    this.value = value.toFixed(2);
                }
            });
        });
    </script>
</body>
</html>