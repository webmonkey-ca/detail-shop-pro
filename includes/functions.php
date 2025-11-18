<?php
// includes/functions.php

/**
 * Checks if a user has a specific role. If not, redirects to the main dashboard with an error.
 * @param string $required_role The name of the role required to access the page (e.g., 'Admin').
 */
function require_role($required_role) {
    // Ensure the user is logged in first.
    if (!is_logged_in()) {
        require_login();
    }
    
    // This requires a database connection. Ensure it's available.
    // This assumes $mysqli is available in the scope where require_role is called.
    // A better approach would be to pass $mysqli as an argument.
    global $mysqli; 

    $user_role = get_user_role($_SESSION['user_id'], $mysqli);

    if ($user_role !== $required_role) {
        // Redirect to a safe page with an access denied error
        header('Location: dashboard.php?error=accessdenied');
        exit();
    }
}


/**
 * Checks if a user is currently logged in by looking for a user_id in the session.
 * If not, it redirects to the login page and stops script execution.
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php?error=loginrequired');
        exit();
    }
}

/**
 * Checks if a user is currently logged in by looking for a user_id in the session.
 * @return bool True if the user is logged in, false otherwise.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Gets the role name for a given user ID.
 *
 * @param int $user_id The ID of the user to check.
 * @param mysqli $mysqli The database connection object.
 * @return string|null The role name or null if not found.
 */
function get_user_role($user_id, $mysqli) {
    if (!$user_id || !$mysqli) {
        return null;
    }
    $stmt = $mysqli->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $stmt->close();
        return $user['name'];
    }
    $stmt->close();
    return null;
}

/**
 * Checks if a user has the 'Admin' role.
 *
 * @param int $user_id The ID of the user to check.
 * @param mysqli $mysqli The database connection object.
 * @return bool True if the user is an admin, false otherwise.
 */
function is_admin($user_id, $mysqli) {
    return get_user_role($user_id, $mysqli) === 'Admin';
}

/**
 * Checks if a user has the 'Finance' role.
 *
 * @param int $user_id The ID of the user to check.
 * @param mysqli $mysqli The database connection object.
 * @return bool True if the user is a finance manager, false otherwise.
 */
function is_finance($user_id, $mysqli) {
    return get_user_role($user_id, $mysqli) === 'Finance';
}


/**
 * Gets the count of unread message conversations for a user.
 *
 * @param mysqli $mysqli The database connection object.
 * @param int $user_id The ID of the user.
 * @return int The number of unread conversations.
 */
function get_unread_message_count($mysqli, $user_id) {
    if (!$mysqli || !$user_id) {
        return 0;
    }
    $sql = "SELECT COUNT(DISTINCT conversation_id) AS unread_count 
            FROM conversation_participants 
            WHERE user_id = ? AND is_read = 0";

    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row['unread_count'] ?? 0;
    }
    return 0;
}
