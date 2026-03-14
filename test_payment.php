<?php
// test_payment.php - Direct test
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'Test User';
$_SESSION['selected_pump_id'] = 1;
$_SESSION['selected_fuel_type'] = 'Petrol';
$_SESSION['selected_quantity'] = 10;
header("Location: payment.php");
?>