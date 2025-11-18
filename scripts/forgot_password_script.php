<?php
// scripts/forgot_password_script.php

require_once __DIR__ . '/../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $user_id = null;

    // Check if a user with that email exists and get their ID
    $sql_user = "SELECT id FROM users WHERE email = ?";
    if ($stmt_user = $mysqli->prepare($sql_user)) {
        $stmt_user->bind_param("s", $email);
        $stmt_user->execute();
        $stmt_user->bind_result($user_id);
        $stmt_user->fetch();
        $stmt_user->close();
    }

    if ($user_id) {
        // --- Generate a secure token and expiry date ---
        $token = bin2hex(random_bytes(32)); // Create a secure random token
        $token_hash = hash('sha256', $token); // Hash the token for database storage
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token is valid for 1 hour

        // --- Store the token hash in the database ---
        $sql_insert = "INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)";
        if ($stmt_insert = $mysqli->prepare($sql_insert)) {
            $stmt_insert->bind_param("iss", $user_id, $token_hash, $expires_at);
            $stmt_insert->execute();
            $stmt_insert->close();
        }

        // --- SIMULATE SENDING EMAIL ---
        // In a real application, you would email the link.
        // For testing, we will redirect to a page that displays the link.
        // We pass the *raw, unhashed* token in the URL.
        $reset_link = BASE_URL . "reset_password.php?token=" . $token;
        
        // Redirect to a page that shows the link for testing
        header("location: ../public/display_reset_link.php?link=" . urlencode($reset_link));
        exit();
    }

    // IMPORTANT: For security, always show the same success message whether the email
    // exists or not. This prevents attackers from guessing which emails are registered.
    header("location: ../public/forgot_password.php?success=true");
    exit();
}
?>
