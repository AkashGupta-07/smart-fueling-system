<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = escapeString($_POST['email']);
    $password = $_POST['password'];
    
    // For now, using plain password (we'll add hashing later)
    $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$password' AND is_active = TRUE";
    $user = fetchSingle($sql);
    
    if ($user) {
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_phone'] = $user['phone'];
        
        // Log safety view requirement
        $ip = $_SERVER['REMOTE_ADDR'];
        $sql_log = "INSERT INTO safety_logs (user_id, ip_address) VALUES ({$user['id']}, '$ip')";
        executeQuery($sql_log);
        
        // Redirect to safety page
        header("Location: safety.php");
        exit();
    } else {
        $_SESSION['error'] = "Invalid email or password!";
        header("Location: index.php");
        exit();
    }
} else {
    // If someone tries to access directly
    header("Location: index.php");
    exit();
}
?>