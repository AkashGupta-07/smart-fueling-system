<?php
require_once '../db.php';

// Start session and check admin login
// session_start();
// if (!isset($_SESSION['admin_id'])) {
//     header("Location: index.php");
//     exit();
// }

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_pump'])) {
        // Add new pump
        $pump_number = escapeString($_POST['pump_number']);
        $fuel_type = escapeString($_POST['fuel_type']);
        $price = (float)$_POST['price'];
        $location = escapeString($_POST['location']);
        
        $sql = "INSERT INTO pumps (pump_number, fuel_type, price_per_liter, location, status) 
                VALUES ('$pump_number', '$fuel_type', $price, '$location', 'Available')";
        
        if (executeQuery($sql)) {
            $_SESSION['success'] = "Pump added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add pump!";
        }
    }
    elseif (isset($_POST['update_pump'])) {
        // Update pump
        $pump_id = (int)$_POST['pump_id'];
        $status = escapeString($_POST['status']);
        $price = (float)$_POST['price'];
        $location = escapeString($_POST['location']);
        
        $sql = "UPDATE pumps 
                SET status = '$status', 
                    price_per_liter = $price,
                    location = '$location'
                WHERE id = $pump_id";
        
        if (executeQuery($sql)) {
            $_SESSION['success'] = "Pump updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to update pump!";
        }
    }
    elseif (isset($_POST['delete_pump'])) {
        // Delete pump
        $pump_id = (int)$_POST['pump_id'];
        
        $sql = "DELETE FROM pumps WHERE id = $pump_id";
        
        if (executeQuery($sql)) {
            $_SESSION['success'] = "Pump deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete pump!";
        }
    }
    
    header("Location: manage_pumps.php");
    exit();
}

// Get all pumps
$pumps = fetchAll("SELECT * FROM pumps ORDER BY pump_number");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pumps - Admin Panel</title>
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
        
        .pumps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .pump-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: 2px solid #e1e1e1;
            position: relative;
        }
        
        .pump-status {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-available {
            background: #d4edda;
            color: #155724;
        }
        
        .status-busy {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-maintenance {
            background: #fff3cd;
            color: #856404;
        }
        
        .pump-number {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .pump-details {
            margin: 20px 0;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #eee;
        }
        
        .detail-label {
            color: #666;
        }
        
        .detail-value {
            font-weight: 500;
        }
        
        .pump-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-edit {
            background: #3498db;
            color: white;
        }
        
        .btn-edit:hover {
            background: #2980b9;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c0392b;
        }
        
        .add-pump-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 40px;
        }
        
        .form-title {
            color: #2c3e50;
            font-size: 22px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .btn-submit {
            background: #2ecc71;
            color: white;
            padding: 14px 30px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .close-modal {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 30px;
            cursor: pointer;
            color: #666;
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
                Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong>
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
            <li><a href="manage_pumps.php" class="active">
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
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <h1 class="section-title">⛽ Manage Fuel Pumps</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="message success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="message error">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>
        
        <!-- Add New Pump Form -->
        <div class="add-pump-form">
            <h2 class="form-title">➕ Add New Pump</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="pump_number">Pump Number *</label>
                        <input type="text" id="pump_number" name="pump_number" 
                               placeholder="e.g., PUMP-01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="fuel_type">Fuel Type *</label>
                        <select id="fuel_type" name="fuel_type" required>
                            <option value="Petrol">Petrol</option>
                            <option value="Diesel">Diesel</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price per Liter (₹) *</label>
                        <input type="number" id="price" name="price" 
                               step="0.01" min="1" placeholder="e.g., 102.50" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" 
                           placeholder="e.g., Lane 1, Near Entrance">
                </div>
                
                <button type="submit" name="add_pump" class="btn-submit">
                    Add Pump
                </button>
            </form>
        </div>
        
        <!-- Existing Pumps -->
        <h2 style="color: #2c3e50; margin-bottom: 25px;">Existing Pumps (<?php echo count($pumps); ?>)</h2>
        
        <?php if (empty($pumps)): ?>
            <div style="text-align: center; padding: 40px; background: white; border-radius: 10px;">
                <div style="font-size: 48px; margin-bottom: 20px;">⛽</div>
                <h3>No pumps added yet</h3>
                <p>Add your first pump using the form above.</p>
            </div>
        <?php else: ?>
            <div class="pumps-grid">
                <?php foreach ($pumps as $pump): ?>
                    <div class="pump-card">
                        <div class="pump-status status-<?php echo strtolower($pump['status']); ?>">
                            <?php echo $pump['status']; ?>
                        </div>
                        
                        <div class="pump-number"><?php echo htmlspecialchars($pump['pump_number']); ?></div>
                        
                        <div class="pump-details">
                            <div class="detail-row">
                                <span class="detail-label">Fuel Type:</span>
                                <span class="detail-value"><?php echo $pump['fuel_type']; ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Price/Liter:</span>
                                <span class="detail-value">₹<?php echo $pump['price_per_liter']; ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Location:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($pump['location']); ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Last Updated:</span>
                                <span class="detail-value">
                                    <?php echo date('M d, Y', strtotime($pump['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="pump-actions">
                            <button class="btn btn-edit" onclick="editPump(<?php echo $pump['id']; ?>)">
                                Edit
                            </button>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="pump_id" value="<?php echo $pump['id']; ?>">
                                <button type="submit" name="delete_pump" class="btn btn-delete" 
                                        onclick="return confirm('Delete this pump?')">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Edit Pump Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h2 style="color: #2c3e50; margin-bottom: 25px;">Edit Pump</h2>
            <form id="editForm" method="POST" action="">
                <input type="hidden" id="edit_pump_id" name="pump_id">
                
                <div class="form-group">
                    <label for="edit_status">Status *</label>
                    <select id="edit_status" name="status" required>
                        <option value="Available">Available</option>
                        <option value="Busy">Busy</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_price">Price per Liter (₹) *</label>
                    <input type="number" id="edit_price" name="price" 
                           step="0.01" min="1" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_location">Location</label>
                    <input type="text" id="edit_location" name="location">
                </div>
                
                <button type="submit" name="update_pump" class="btn-submit">
                    Update Pump
                </button>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function editPump(pumpId) {
            // For demo, we'll just show the modal
            // In real app, you'd fetch pump data via AJAX
            document.getElementById('edit_pump_id').value = pumpId;
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        // Quick status toggle
        function toggleStatus(pumpId, currentStatus) {
            const newStatus = currentStatus === 'Available' ? 'Busy' : 'Available';
            if (confirm(`Change pump status to ${newStatus}?`)) {
                // Submit form via AJAX
                const formData = new FormData();
                formData.append('pump_id', pumpId);
                formData.append('status', newStatus);
                formData.append('update_status', true);
                
                fetch('manage_pumps.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    location.reload();
                });
            }
        }
    </script>
</body>
</html>