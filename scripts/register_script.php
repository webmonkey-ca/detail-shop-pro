<?php
// scripts/register_script.php

require_once __DIR__ . '/../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate passwords match
    if ($password !== $confirm_password) {
        header("location: ../public/register.php?error=password_mismatch");
        exit();
    }

    // Check if email already exists
    $sql_check = "SELECT id FROM users WHERE email = ?";
    if ($stmt_check = $mysqli->prepare($sql_check)) {
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows > 0) {
            header("location: ../public/register.php?error=email_exists");
            exit();
        }
        $stmt_check->close();
    }

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // By default, new registrations are 'Customers'. The role_id for Customer is 3.
    $customer_role_id = 3;

    // Prepare an insert statement
    $sql = "INSERT INTO users (username, email, password_hash, role_id) VALUES (?, ?, ?, ?)";
    
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("sssi", $username, $email, $hashed_password, $customer_role_id);
        
        if ($stmt->execute()) {
            // Redirect to login page after successful registration
            header("location: ../public/index.php?success=registered");
            exit();
        } else {
            // Handle errors
            header("location: ../public/register.php?error=unknown");
            exit();
        }
        $stmt->close();
    }
    $mysqli->close();
}
?>
