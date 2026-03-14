<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

// Pagination setup
$limit = 10; // Number of records per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get total records for pagination
$total_query = "SELECT COUNT(*) as total FROM transactions WHERE user_id = ?";
$total_stmt = $conn->prepare($total_query);
$total_stmt->bind_param("i", $user_id);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

// Check if pumps table exists and has columns
$pumps_exists = true;
try {
    $pump_check = $conn->query("DESCRIBE pumps");
    if (!$pump_check) {
        $pumps_exists = false;
    } else {
        $pump_columns = [];
        while ($col = $pump_check->fetch_assoc()) {
            $pump_columns[] = $col['Field'];
        }
        // Check for name column
        $has_pump_name = in_array('pump_name', $pump_columns);
        $has_name = in_array('name', $pump_columns);
        $has_location = in_array('location', $pump_columns);
    }
} catch (Exception $e) {
    $pumps_exists = false;
}

// Build query based on available columns
if ($pumps_exists && $has_pump_name) {
    $query = "SELECT t.*, p.pump_name 
              FROM transactions t 
              LEFT JOIN pumps p ON t.pump_id = p.id 
              WHERE t.user_id = ? 
              ORDER BY t.transaction_date DESC 
              LIMIT ? OFFSET ?";
} elseif ($pumps_exists && $has_name) {
    $query = "SELECT t.*, p.name as pump_name 
              FROM transactions t 
              LEFT JOIN pumps p ON t.pump_id = p.id 
              WHERE t.user_id = ? 
              ORDER BY t.transaction_date DESC 
              LIMIT ? OFFSET ?";
} elseif ($pumps_exists && $has_location) {
    $query = "SELECT t.*, p.location as pump_name 
              FROM transactions t 
              LEFT JOIN pumps p ON t.pump_id = p.id 
              WHERE t.user_id = ? 
              ORDER BY t.transaction_date DESC 
              LIMIT ? OFFSET ?";
} else {
    // If pumps table doesn't exist or doesn't have name columns
    $query = "SELECT t.* 
              FROM transactions t 
              WHERE t.user_id = ? 
              ORDER BY t.transaction_date DESC 
              LIMIT ? OFFSET ?";
}

$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $user_id, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

// Calculate totals
$total_spent_query = "SELECT SUM(total_amount) as total_spent FROM transactions WHERE user_id = ? AND payment_status = 'Success'";
$total_stmt = $conn->prepare($total_spent_query);
$total_stmt->bind_param("i", $user_id);
$total_stmt->execute();
$total_spent_result = $total_stmt->get_result();
$total_spent_row = $total_spent_result->fetch_assoc();
$total_spent = $total_spent_row['total_spent'] ?? 0;

// Get successful transactions count
$success_query = "SELECT COUNT(*) as success_count FROM transactions WHERE user_id = ? AND payment_status = 'Success'";
$success_stmt = $conn->prepare($success_query);
$success_stmt->bind_param("i", $user_id);
$success_stmt->execute();
$success_result = $success_stmt->get_result();
$success_row = $success_result->fetch_assoc();
$success_count = $success_row['success_count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fueling History - Smart Fueling System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 80px;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .history-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
            padding: 25px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .transaction-item {
            border-left: 4px solid #28a745;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
            border-radius: 8px;
            transition: transform 0.2s;
        }
        .transaction-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,.1);
        }
        .transaction-item.pending {
            border-left-color: #ffc107;
        }
        .transaction-item.failed {
            border-left-color: #dc3545;
        }
        .transaction-item.refunded {
            border-left-color: #6c757d;
        }
        .badge-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .pagination {
            justify-content: center;
        }
        .filter-btn {
            margin: 0 5px;
        }
        .fuel-badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-gas-pump"></i> Smart Fueling System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="mb-3">
                    <i class="fas fa-history text-primary"></i> Fueling History
                </h2>
                <p class="text-muted">View all your past fueling transactions</p>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <h5><i class="fas fa-receipt"></i> Total Transactions</h5>
                    <h2><?php echo $total_records; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <h5><i class="fas fa-check-circle"></i> Successful</h5>
                    <h2><?php echo $success_count; ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <h5><i class="fas fa-money-bill-wave"></i> Total Spent</h5>
                    <h2>₹<?php echo number_format($total_spent, 2); ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <h5><i class="fas fa-gas-pump"></i> Avg. Per Transaction</h5>
                    <h2>₹<?php echo $success_count > 0 ? number_format($total_spent / $success_count, 2) : '0.00'; ?></h2>
                </div>
            </div>
        </div>

        <!-- Filter Buttons -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="btn-group" role="group">
                    <a href="history.php" class="btn btn-outline-primary filter-btn">All</a>
                    <a href="history.php?status=Success" class="btn btn-outline-success filter-btn">Success</a>
                    <a href="history.php?status=Pending" class="btn btn-outline-warning filter-btn">Pending</a>
                    <a href="history.php?status=Failed" class="btn btn-outline-danger filter-btn">Failed</a>
                    <a href="history.php?status=Refunded" class="btn btn-outline-secondary filter-btn">Refunded</a>
                </div>
                <button class="btn btn-primary float-end" onclick="window.print()">
                    <i class="fas fa-print"></i> Print History
                </button>
            </div>
        </div>

        <!-- History Card -->
        <div class="history-card">
            <?php if ($result->num_rows > 0): ?>
                <div class="row">
                    <?php while ($row = $result->fetch_assoc()): 
                        $status_class = strtolower($row['payment_status']);
                        $status_badge = '';
                        switch ($row['payment_status']) {
                            case 'Success':
                                $status_badge = 'success';
                                break;
                            case 'Pending':
                                $status_badge = 'warning';
                                break;
                            case 'Failed':
                                $status_badge = 'danger';
                                break;
                            case 'Refunded':
                                $status_badge = 'secondary';
                                break;
                            default:
                                $status_badge = 'info';
                        }
                        
                        // Get pump display name
                        $pump_display = 'Pump #' . $row['pump_id'];
                        if (isset($row['pump_name']) && !empty($row['pump_name'])) {
                            $pump_display = htmlspecialchars($row['pump_name']);
                        }
                    ?>
                    <div class="col-md-6">
                        <div class="transaction-item <?php echo $status_class; ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-1">
                                        <i class="fas fa-gas-pump text-primary"></i>
                                        <?php echo htmlspecialchars($row['fuel_type'] ?? 'N/A'); ?>
                                    </h5>
                                    <span class="fuel-badge">
                                        ₹<?php echo number_format($row['price_per_liter'] ?? 0, 2); ?>/L
                                    </span>
                                    <p class="text-muted mb-1 mt-1">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo $pump_display; ?>
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M d, Y h:i A', strtotime($row['transaction_date'])); ?>
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-hashtag"></i>
                                        ID: <?php echo htmlspecialchars($row['transaction_id']); ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-<?php echo $status_badge; ?> badge-status">
                                        <?php echo htmlspecialchars($row['payment_status']); ?>
                                    </span>
                                    <h4 class="mt-2 text-primary">₹<?php echo number_format($row['total_amount'], 2); ?></h4>
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted">
                                        <i class="fas fa-weight"></i> Quantity:
                                    </small>
                                    <br>
                                    <strong><?php echo number_format($row['quantity'], 2); ?> L</strong>
                                </div>
                                <div class="col-6 text-end">
                                    <small class="text-muted">
                                        <i class="fas fa-tag"></i> Price/L:
                                    </small>
                                    <br>
                                    <strong>₹<?php echo number_format($row['price_per_liter'], 2); ?></strong>
                                </div>
                            </div>
                            <?php if (!empty($row['payment_method'])): ?>
                            <div class="mt-2">
                                <small class="text-muted">
                                    <i class="fas fa-credit-card"></i>
                                    Paid via: <?php echo ucfirst($row['payment_method']); ?>
                                </small>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($row['razorpay_payment_id'])): ?>
                            <div class="mt-1">
                                <small class="text-muted">
                                    <i class="fas fa-receipt"></i>
                                    Payment ID: <?php echo substr($row['razorpay_payment_id'], 0, 15) . '...'; ?>
                                </small>
                            </div>
                            <?php endif; ?>
                            <?php if (isset($row['receipt_generated']) && $row['receipt_generated'] == 1): ?>
                            <div class="mt-2">
                                <a href="receipt.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-file-invoice"></i> View Receipt
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-history fa-4x text-muted mb-3"></i>
                    <h4>No transactions found</h4>
                    <p class="text-muted">You haven't made any fueling transactions yet.</p>
                    <a href="fueling.php" class="btn btn-primary">
                        <i class="fas fa-gas-pump"></i> Start Fueling Now
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-light mt-5 py-4">
        <div class="container text-center">
            <p class="text-muted mb-0">
                &copy; <?php echo date('Y'); ?> Smart Fueling System. All rights reserved.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>