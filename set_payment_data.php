<?php
// set_payment_data.php
session_start();
require_once 'db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get POST data
$pump_id = $_POST['pump_id'] ?? 0;
$fuel_type = $_POST['fuel_type'] ?? '';
$quantity = $_POST['quantity'] ?? 0;
$price = $_POST['price'] ?? 0;

// Validate
if (!$pump_id || !$fuel_type || !$quantity) {
    echo json_encode(['success' => false, 'message' => 'Invalid data received']);
    exit();
}

// Store in session
$_SESSION['selected_pump_id'] = (int)$pump_id;
$_SESSION['selected_fuel_type'] = htmlspecialchars($fuel_type);
$_SESSION['selected_quantity'] = (float)$quantity;
$_SESSION['selected_price'] = (float)$price;

// Calculate total
$total_amount = round($quantity * $price, 2);
$_SESSION['total_amount'] = $total_amount;

// Create transaction record in database
if (isset($_SESSION['user_id'])) {
    $transaction_id = 'TXN' . date('YmdHis') . rand(100, 999);
    $sql = "INSERT INTO transactions (transaction_id, user_id, pump_id, fuel_type, quantity, total_amount, payment_status, transaction_date) 
            VALUES ('$transaction_id', {$_SESSION['user_id']}, $pump_id, '$fuel_type', $quantity, $total_amount, 'Pending', NOW())";
    
    if (executeQuery($sql)) {
        $_SESSION['transaction_id'] = $transaction_id;
        $_SESSION['transaction_db_id'] = getLastInsertId();
        
        echo json_encode([
            'success' => true, 
            'transaction_id' => $transaction_id,
            'message' => 'Payment data prepared successfully',
            'redirect' => 'payment.php'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: Could not create transaction']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
}
?>