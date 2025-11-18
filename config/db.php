<?php
// config/db.php

// Start the session. This must be at the top of any script that uses sessions.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- IMPORTANT: REPLACE WITH YOUR ACTUAL DATABASE CREDENTIALS ---
define('DB_SERVER', 'localhost');       // e.g., 'localhost' or an IP address
define('DB_USERNAME', 'cplumb'); // e.g., 'root'
define('DB_PASSWORD', 'Murraychev2025!!'); // Your database password
define('DB_NAME', 'detail_shop');                // The name of the database you created

// Attempt to connect to the MySQL database
$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check the connection
if ($mysqli === false) {
    // If connection fails, stop the script and display an error.
    // In a production environment, you would log this error instead of showing it to the user.
    die("ERROR: Could not connect. " . $mysqli->connect_error);
}

// Set the character set to utf8mb4 for full Unicode support
$mysqli->set_charset("utf8mb4");

// Define the base URL of your application for easy linking
define('BASE_URL', 'http://recon.webmonkeys.ca/public/');

?>
