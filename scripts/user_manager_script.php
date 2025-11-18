<?php
// scripts/user_manager_script.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('Admin');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$current_user_id = $_SESSION['user_id'];

switch ($action) {
    case 'add':
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            $role_id = $_POST['role_id'];

            // Hash the password for security
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (username, email, password_hash, role_id) VALUES (?, ?, ?, ?)";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("sssi", $username, $email, $hashed_password, $role_id);
            $stmt->execute();
            $stmt->close();
        }
        break;

    case 'edit':
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $user_id_to_edit = $_POST['user_id'];
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $role_id = $_POST['role_id'];

            // Prevent admin from changing their own role to something else
            // This assumes the Admin role has an ID of 1.
            if ($user_id_to_edit == $current_user_id && $role_id != 1) {
                 header("Location: ../public/admin_users.php?error=self_role_change");
                 exit();
            }

            $sql = "UPDATE users SET username = ?, email = ?, role_id = ? WHERE id = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("ssii", $username, $email, $role_id, $user_id_to_edit);
            $stmt->execute();
            $stmt->close();
        }
        break;

    case 'delete':
        if (isset($_GET['id'])) {
            $id_to_delete = $_GET['id'];

            // IMPORTANT: Prevent an admin from deleting their own account
            if ($id_to_delete != $current_user_id) {
                // In a more complex app, you might want to re-assign any jobs
                // from a deleted detailer before deleting them.
                $sql = "DELETE FROM users WHERE id = ?";
                $stmt = $mysqli->prepare($sql);
                $stmt->bind_param("i", $id_to_delete);
                $stmt->execute();
                $stmt->close();
            }
        }
        break;
}

// Redirect back to the user management page after the action is complete
header("Location: ../public/admin_users.php?success=true");
exit();
?>
