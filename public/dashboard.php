<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// public/dashboard.php

// The header handles session start, db connection, and includes functions.
include_once __DIR__ . '/../includes/header.php';

// This function will redirect to login page if user is not logged in.
require_login();

// Get the role of the currently logged-in user.
$user_role = get_user_role($_SESSION['user_id'], $mysqli);
// Display a welcome message
echo "<h1>Welcome, " . htmlspecialchars($_SESSION['username']) . "!</h1>";
echo "<p class='lead'>Your role: <strong>" . htmlspecialchars($user_role) . "</strong></p><hr>";

// Include the specific dashboard view based on the user's role.
switch ($user_role) {
    case 'Admin':
        include_once __DIR__ . '/../includes/dashboards/_admin_dashboard.php';
        break;
    case 'Detailer':
        include_once __DIR__ . '/../includes/dashboards/_detailer_dashboard.php';
        break;
    case 'Customer':
        include_once __DIR__ . '/../includes/dashboards/_customer_dashboard.php';
        break;
    // NEW: Case for the Finance role
    case 'Finance':
        include_once __DIR__ . '/../includes/dashboards/_finance_dashboard.php';
        break;
    default:
        // If role is not recognized, show a generic message or error.
        echo "<div class='alert alert-warning'>Your user role could not be determined. Please contact support.</div>";
        break;
}

// Include the standard footer
include_once __DIR__ . '/../includes/footer.php';
?>
