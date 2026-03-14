<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit();
}

$format = $_GET['format'] ?? 'csv';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$fuel_type = $_GET['fuel_type'] ?? 'all';

// Build WHERE clause
$where_clause = "WHERE transaction_date BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'";
if ($fuel_type != 'all') {
    $where_clause .= " AND fuel_type = '$fuel_type'";
}

// Get transaction data
$query = "SELECT 
            t.*,
            u.name as user_name,
            u.email,
            u.phone
          FROM transactions t
          LEFT JOIN users u ON t.user_id = u.id
          $where_clause
          ORDER BY t.transaction_date DESC";

$result = $conn->query($query);

if ($format == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV header
    fputcsv($output, [
        'Transaction ID', 'User Name', 'Email', 'Phone', 'Fuel Type', 
        'Quantity (L)', 'Total Amount', 'Payment Status', 'Payment Method',
        'Transaction Date'
    ]);
    
    // CSV data
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['transaction_id'],
            $row['user_name'],
            $row['email'],
            $row['phone'],
            $row['fuel_type'],
            $row['quantity'],
            $row['total_amount'],
            $row['payment_status'],
            $row['payment_method'],
            $row['transaction_date']
        ]);
    }
    
    fclose($output);
} elseif ($format == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d') . '.xls"');
    
    echo '<table border="1">';
    echo '<tr>
            <th>Transaction ID</th>
            <th>User Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Fuel Type</th>
            <th>Quantity (L)</th>
            <th>Total Amount</th>
            <th>Payment Status</th>
            <th>Payment Method</th>
            <th>Transaction Date</th>
          </tr>';
    
    while ($row = $result->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $row['transaction_id'] . '</td>';
        echo '<td>' . $row['user_name'] . '</td>';
        echo '<td>' . $row['email'] . '</td>';
        echo '<td>' . $row['phone'] . '</td>';
        echo '<td>' . $row['fuel_type'] . '</td>';
        echo '<td>' . $row['quantity'] . '</td>';
        echo '<td>' . $row['total_amount'] . '</td>';
        echo '<td>' . $row['payment_status'] . '</td>';
        echo '<td>' . $row['payment_method'] . '</td>';
        echo '<td>' . $row['transaction_date'] . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
}

$conn->close();
?>