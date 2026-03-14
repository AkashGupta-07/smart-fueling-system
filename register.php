<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = escapeString($_POST['name']);
    $email = escapeString($_POST['email']);
    $phone = escapeString($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    $errors = [];
    
    // Check if passwords match
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match!";
    }
    
    // Check password length
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long!";
    }
    
    // Check if email already exists
    $check_email = "SELECT id FROM users WHERE email = '$email'";
    if (fetchSingle($check_email)) {
        $errors[] = "Email already registered!";
    }
    
    // If no errors, register user
    if (empty($errors)) {
        // For now, store plain password (we'll hash later)
        $sql = "INSERT INTO users (name, email, phone, password, created_at, is_active) 
                VALUES ('$name', '$email', '$phone', '$password', NOW(), TRUE)";
        
        if (executeQuery($sql)) {
            $user_id = getLastInsertId();
            
            // Auto-login after registration
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            
            $_SESSION['success'] = "Registration successful! Welcome to Smart Fueling System.";
            header("Location: safety.php");
            exit();
        } else {
            $_SESSION['error'] = "Registration failed. Please try again.";
            header("Location: index.php");
            exit();
        }
    } else {
        // Show errors
        $_SESSION['error'] = implode("<br>", $errors);
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>