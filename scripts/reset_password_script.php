<?php
// scripts/reset_password_script.php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['token'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // --- Validate passwords match ---
    if ($password !== $confirm_password) {
        header("location: ../public/reset_password.php?token={$token}&error=mismatch");
        exit();
    }

    // --- Find the user ID associated with the token ---
    $token_hash = hash('sha256', $token);
    $user_id = null;
    $sql_find = "SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()";
    if ($stmt_find = $mysqli->prepare($sql_find)) {
        $stmt_find->bind_param("s", $token_hash);
        $stmt_find->execute();
        $stmt_find->bind_result($user_id);
        $stmt_find->fetch();
        $stmt_find->close();
    }

    if ($user_id) {
        // --- Token is valid, update the user's password ---
        $new_password_hash = password_hash($password, PASSWORD_DEFAULT);
        $sql_update = "UPDATE users SET password_hash = ? WHERE id = ?";
        if ($stmt_update = $mysqli->prepare($sql_update)) {
            $stmt_update->bind_param("si", $new_password_hash, $user_id);
            $stmt_update->execute();
            $stmt_update->close();
        }

        // --- Delete the used token from the password_resets table ---
        $sql_delete = "DELETE FROM password_resets WHERE token_hash = ?";
        if ($stmt_delete = $mysqli->prepare($sql_delete)) {
            $stmt_delete->bind_param("s", $token_hash);
            $stmt_delete->execute();
            $stmt_delete->close();
        }

        // --- Redirect to login with success message ---
        header("location: ../public/index.php?success=password_reset");
        exit();
    } else {
        // --- Token was invalid or expired ---
        header("location: ../public/forgot_password.php?error=invalid_token");
        exit();
    }
}
?>
