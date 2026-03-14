<?php
// process_payment.php
session_start();
require_once 'db.php';
requireLogin();

// Verify transaction exists
$transaction_id = $_POST['transaction_id'] ?? '';
if (empty($transaction_id)) {
    die('Invalid transaction');
}

// Update payment status to Success
$sql = "UPDATE transactions 
        SET payment_status = 'Success', 
            payment_method = 'Online',
            transaction_date = NOW()
        WHERE transaction_id = '$transaction_id' 
        AND user_id = {$_SESSION['user_id']}";
executeQuery($sql);

// Get transaction details for session
$transaction_sql = "SELECT * FROM transactions WHERE transaction_id = '$transaction_id'";
$transaction = fetchSingle($transaction_sql);

// Get pump details
$pump_sql = "SELECT pump_number FROM pumps WHERE id = {$transaction['pump_id']}";
$pump = fetchSingle($pump_sql);

// Store in session for success page
$_SESSION['transaction_data'] = [
    'pump_id' => $transaction['pump_id'],
    'fuel_type' => $transaction['fuel_type'],
    'quantity' => $transaction['quantity'],
    'total_amount' => $transaction['total_amount'],
    'pump_number' => $pump['pump_number']
];

$_SESSION['transaction_id'] = $transaction_id;
$_SESSION['transaction_db_id'] = $transaction['id'];

// Update pump status to Busy
$update_pump = "UPDATE pumps SET status = 'Busy' WHERE id = {$transaction['pump_id']}";
executeQuery($update_pump);

// Clear old selection data
unset($_SESSION['selected_pump_id']);
unset($_SESSION['selected_fuel_type']);
unset($_SESSION['selected_quantity']);

// Redirect to success page
header("Location: payment_success.php");
exit();
?>