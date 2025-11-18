<?php
// scripts/account_script.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];

if ($action === 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    // --- Validate that new passwords match ---
    if ($new_password !== $confirm_new_password) {
        header("Location: ../public/my_account.php?error=mismatch");
        exit();
    }

    // --- Verify the current password is correct ---
    $sql_verify = "SELECT password_hash FROM users WHERE id = ?";
    if ($stmt_verify = $mysqli->prepare($sql_verify)) {
        $stmt_verify->bind_param("i", $user_id);
        $stmt_verify->execute();
        $stmt_verify->bind_result($hashed_password);
        $stmt_verify->fetch();
        $stmt_verify->close();

        if (password_verify($current_password, $hashed_password)) {
            // --- Current password is correct, proceed with update ---
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $sql_update = "UPDATE users SET password_hash = ? WHERE id = ?";
            if ($stmt_update = $mysqli->prepare($sql_update)) {
                $stmt_update->bind_param("si", $new_password_hash, $user_id);
                $stmt_update->execute();
                $stmt_update->close();

                // Success
                header("Location: ../public/my_account.php?success=true");
                exit();
            }
        } else {
            // --- Current password was incorrect ---
            header("Location: ../public/my_account.php?error=incorrect");
            exit();
        }
    }
}

// Fallback redirect
header("Location: ../public/my_account.php");
exit();
