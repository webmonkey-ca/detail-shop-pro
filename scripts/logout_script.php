<?php
// scripts/logout_script.php

// The config file starts the session.
require_once __DIR__ . '/../config/db.php';

// Unset all of the session variables.
$_SESSION = array();

// Destroy the session.
session_destroy();

// Redirect to the login page (index.php).
header("location: ../public/index.php");
exit;
?>
