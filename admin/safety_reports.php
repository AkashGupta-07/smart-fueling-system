<?php
// safety_reports.php - Safety Reports Management
// SMART FUELING SYSTEM ADMIN PANEL

// START SESSION AND CHECK IF ADMIN IS ALREADY LOGGED IN
session_start();

// If NOT logged in, set dummy admin session for testing
// REMOVE THIS IN PRODUCTION - Replace with actual login check
if (!isset($_SESSION['admin_logged_in'])) {
    $_SESSION['admin_id'] = 1;
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_name'] = "Admin User";
    $_SESSION['admin_email'] = "admin@smartfuel.com";
}

// If you want to temporarily disable login check completely, use this:
// No redirects at all - direct access to safety_reports.php
// Comment out the entire redirect block below:

/*
// UNCOMMENT THIS ONLY WHEN YOU HAVE WORKING LOGIN SYSTEM:
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_logged_in'] !== true) {
    // If login.php exists in admin folder
    if (file_exists('login.php')) {
        header('Location: login.php');
    } 
    // If login.php exists in parent folder (root)
    elseif (file_exists('../login.php')) {
        header('Location: ../login.php');
    }
    // If no login page exists, show error
    else {
        die("Login system not configured. Please contact administrator.");
    }
    exit();
}
*/

// DATABASE CONNECTION - ADJUST PATH AS NEEDED
$conn = null;
try {
    // Try to include database config
    if (file_exists('../config/database.php')) {
        require_once '../config/database.php';
    } 
    // Or create a simple connection for testing
    else {
        $conn = new mysqli('localhost', 'root', '', 'smart_fueling');
        if ($conn->connect_error) {
            throw new Exception("Database connection failed: " . $conn->connect_error);
        }
    }
} catch (Exception $e) {
    // If database fails, continue with demo data
    $demo_mode = true;
    $conn = null;
}

// HANDLE FORM ACTIONS
$action_message = '';
$message_type = '';

// Delete report
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    if ($conn && $conn->query("DELETE FROM safety_reports WHERE id = $delete_id")) {
        $action_message = "Report #$delete_id deleted successfully!";
        $message_type = "success";
    } else {
        $action_message = "Error deleting report!";
        $message_type = "error";
    }
}

// Update status
if (isset($_POST['update_status'])) {
    $report_id = intval($_POST['report_id']);
    $new_status = $_POST['status'];
    
    if ($conn) {
        $stmt = $conn->prepare("UPDATE safety_reports SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $report_id);
        if ($stmt->execute()) {
            $action_message = "Status updated successfully!";
            $message_type = "success";
        } else {
            $action_message = "Error updating status!";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// GET REPORTS FROM DATABASE OR USE DEMO DATA
$reports = [];
if ($conn) {
    // Real database query
    $result = $conn->query("
        SELECT * FROM safety_reports 
        ORDER BY created_at DESC 
        LIMIT 50
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $reports[] = $row;
        }
    }
} else {
    // DEMO DATA - Remove when database is working
    $reports = [
        [
            'id' => 1,
            'title' => 'Fuel Leak Detected',
            'description' => 'Minor fuel leak at pump #3',
            'severity' => 'High',
            'status' => 'Open',
            'location' => 'Main Station - Pump 3',
            'reported_by' => 'sameer rizvi',
            'created_at' => '2024-01-15 10:30:00'
        ],
        [
            'id' => 2,
            'title' => 'Fire Extinguisher Check Due',
            'description' => 'Monthly fire extinguisher inspection overdue',
            'severity' => 'Medium',
            'status' => 'In Progress',
            'location' => 'Storage Area',
            'reported_by' => 'kauthik shetty',
            'created_at' => '2024-01-14 14:20:00'
        ],
        [
            'id' => 3,
            'title' => 'Safety Signage Faded',
            'description' => 'Warning signs near fuel tanks need replacement',
            'severity' => 'Low',
            'status' => 'Resolved',
            'location' => 'Fuel Tank Area',
            'reported_by' => 'vishesh kadve',
            'created_at' => '2024-01-13 09:15:00'
        ],
        [
            'id' => 4,
            'title' => 'Emergency Exit Blocked',
            'description' => 'Storage boxes blocking emergency exit door',
            'severity' => 'High',
            'status' => 'Open',
            'location' => 'East Wing Exit',
            'reported_by' => 'datta koli',
            'created_at' => '2024-01-12 16:45:00'
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safety Reports - Smart Fueling System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: var(--primary) !important;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--primary) 0%, #ffffff 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 250px;
            padding-top: 20px;
        }
        
        .sidebar a {
            color: #bdc3c7;
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            border-radius: 5px;
            margin: 5px 10px;
            transition: all 0.3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            background-color: rgba(52, 152, 219, 0.2);
            color: white;
            border-left: 4px solid var(--secondary);
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card {
            border-left: 5px solid;
        }
        
        .stat-high { border-left-color: var(--danger); }
        .stat-medium { border-left-color: var(--warning); }
        .stat-low { border-left-color: var(--secondary); }
        .stat-total { border-left-color: var(--success); }
        
        .badge-severity {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
        }
        
        .badge-high { background-color: #ffebee; color: var(--danger); }
        .badge-medium { background-color: #fff3e0; color: #ef6c00; }
        .badge-low { background-color: #e3f2fd; color: var(--secondary); }
        
        .badge-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
        }
        
        .status-open { background-color: #ffeaa7; color: #d35400; }
        .status-progress { background-color: #a29bfe; color: white; }
        .status-resolved { background-color: #55efc4; color: #2d3436; }
        
        .btn-action {
            padding: 5px 10px;
            border-radius: 4px;
            margin: 2px;
            font-size: 0.85em;
        }
        
        .table th {
            background-color: #f8f9fa;
            color: var(--primary);
            font-weight: 600;
            border-top: none;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .alert-message {
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .demo-banner {
            background: linear-gradient(45deg, #ff6b6b, #ffa726);
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-gas-pump me-2"></i>Smart Fueling System
            </a>
            <div class="d-flex align-items-center">
                <span class="me-3 text-muted">
                    <i class="fas fa-user-circle me-1"></i>
                    <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?>
                </span>
                <a href="?logout=1" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="sidebar">
                <h4 class="text-center mb-4">Admin Panel</h4>
                <hr class="bg-light mx-3">
                
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
                
                <a href="safety_reports.php" class="active">
                    <i class="fas fa-exclamation-triangle me-2"></i>Safety Reports
                </a>
                
                
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <!-- Demo Mode Banner -->
                <?php if (!isset($conn) || $conn === null): ?>
                <div class="demo-banner">
                    <i class="fas fa-info-circle me-2"></i>
                    DEMO MODE: Using sample data. Connect database to use real data.
                </div>
                <?php endif; ?>
                
                <!-- Action Message -->
                <?php if ($action_message): ?>
                <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show alert-message" role="alert">
                    <?php echo $action_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                            Safety Reports
                        </h2>
                        <p class="text-muted">Manage and monitor safety reports and incidents</p>
                    </div>
                    <div>
                        <a href="add_report.php" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-1"></i> New Report
                        </a>
                        <button class="btn btn-outline-secondary">
                            <i class="fas fa-download me-1"></i> Export
                        </button>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card stat-total">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="text-muted">Total Reports</h6>
                                        <h3><?php echo count($reports); ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-file-alt fa-2x text-muted"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php
                    // Count severities
                    $high_count = 0;
                    $medium_count = 0;
                    $low_count = 0;
                    
                    foreach ($reports as $report) {
                        switch ($report['severity']) {
                            case 'High': $high_count++; break;
                            case 'Medium': $medium_count++; break;
                            case 'Low': $low_count++; break;
                        }
                    }
                    ?>
                    
                    <div class="col-md-3">
                        <div class="card stat-card stat-high">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="text-muted">High Severity</h6>
                                        <h3 class="text-danger"><?php echo $high_count; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-exclamation-circle fa-2x text-danger"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card stat-card stat-medium">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="text-muted">Medium Severity</h6>
                                        <h3 class="text-warning"><?php echo $medium_count; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card stat-card stat-low">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="text-muted">Low Severity</h6>
                                        <h3 class="text-primary"><?php echo $low_count; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-info-circle fa-2x text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Reports Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Severity</th>
                                        <th>Status</th>
                                        <th>Location</th>
                                        <th>Reported By</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($reports)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                            <h5>No safety reports found</h5>
                                            <p class="text-muted">Create your first safety report to get started</p>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($reports as $report): ?>
                                        <tr>
                                            <td>#<?php echo str_pad($report['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($report['title']); ?></strong>
                                                <?php if (!empty($report['description'])): ?>
                                                <br><small class="text-muted"><?php echo substr(htmlspecialchars($report['description']), 0, 50) . '...'; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $severity_class = 'badge-low';
                                                if ($report['severity'] == 'High') $severity_class = 'badge-high';
                                                elseif ($report['severity'] == 'Medium') $severity_class = 'badge-medium';
                                                ?>
                                                <span class="badge-severity <?php echo $severity_class; ?>">
                                                    <?php echo $report['severity']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                $status_class = 'status-open';
                                                if ($report['status'] == 'In Progress') $status_class = 'status-progress';
                                                elseif ($report['status'] == 'Resolved') $status_class = 'status-resolved';
                                                ?>
                                                <span class="badge-status <?php echo $status_class; ?>">
                                                    <?php echo $report['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($report['location']); ?></td>
                                            <td><?php echo htmlspecialchars($report['reported_by']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-info btn-action" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-warning btn-action" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger btn-action" title="Delete"
                                                            onclick="if(confirm('Delete this report?')) window.location='?delete=<?php echo $report['id']; ?>'">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                                
                                                <!-- Quick Status Update -->
                                                <form method="POST" class="mt-2">
                                                    <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                        <option value="Open" <?php echo $report['status'] == 'Open' ? 'selected' : ''; ?>>Open</option>
                                                        <option value="In Progress" <?php echo $report['status'] == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                                        <option value="Resolved" <?php echo $report['status'] == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                    </select>
                                                    <input type="hidden" name="update_status" value="1">
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <footer class="mt-5 pt-4 border-top text-muted text-center">
                    <p>Smart Fueling System &copy; <?php echo date('Y'); ?>. All rights reserved.</p>
                    <small>For demonstration purposes only</small>
                </footer>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Confirm before delete
        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this report?')) {
                window.location.href = '?delete=' + id;
            }
        }
    </script>
</body>
</html>

<?php
// Close database connection if exists
if ($conn && $conn !== null) {
    $conn->close();
}
?>