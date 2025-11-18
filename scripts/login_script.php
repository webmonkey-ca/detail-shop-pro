<?php
// scripts/login_script.php

require_once __DIR__ . '/../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Prepare a select statement to prevent SQL injection
    $sql = "SELECT id, username, password_hash, role_id FROM users WHERE email = ?";

    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("s", $email);
        
        if ($stmt->execute()) {
            $stmt->store_result();
            
            // Check if user exists
            if ($stmt->num_rows == 1) {
                $stmt->bind_result($id, $username, $hashed_password, $role_id);
                if ($stmt->fetch()) {
                    // Verify password
                    if (password_verify($password, $hashed_password)) {
                        // Password is correct, so start a new session
                        session_regenerate_id(); // Security measure
                        
                        // Store data in session variables
                        $_SESSION["loggedin"] = true;
                        $_SESSION["user_id"] = $id;
                        $_SESSION["username"] = $username;
                        $_SESSION["role_id"] = $role_id;                            
                        
                        // Redirect user to their dashboard
                        header("location: ../public/dashboard.php");
                        exit();
                    }
                }
            }
        }
        $stmt->close();
    }
    
    // If we reach here, something went wrong. Redirect back to login page with an error.
    header("location: ../public/index.php?error=invalid_credentials");
    exit();
}
?>
