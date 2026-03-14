<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit();
}

$user_id = intval($_POST['id']);
$name = trim($_POST['name']);
$email = trim($_POST['email']);
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : null;
$is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;

// Check if email already exists for another user
$check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param('si', $email, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already exists']);
    exit();
}

// Update user
$query = "UPDATE users SET name = ?, email = ?, phone = ?, is_active = ? WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('sssii', $name, $email, $phone, $is_active, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'User updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update user']);
}

$stmt->close();
$check_stmt->close();
$conn->close();
?>