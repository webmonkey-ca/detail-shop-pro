<?php
// includes/header.php


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

// Get user role and unread message count
$user_role = get_user_role($_SESSION['user_id'], $mysqli);
$unread_messages = get_unread_message_count($mysqli, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Shop Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo BASE_URL; ?>index.php">Detail Shop Pro</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="offcanvasNavbarLabel">Menu</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body">
                <ul class="navbar-nav justify-content-end flex-grow-1 pe-3">
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="<?php echo BASE_URL; ?>messages.php">
                                <i class="bi bi-chat-dots me-2"></i>Messages
                                <?php if ($unread_messages > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        <?php echo $unread_messages; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>my_account.php"><i class="bi bi-person-circle me-2"></i>My Account</a>
                        </li>
                        <?php if ($user_role === 'Admin'): ?>
                            <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>admin_users.php"><i class="bi bi-people me-2"></i>Manage Users</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>admin_services.php"><i class="bi bi-card-checklist me-2"></i>Manage Services</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>reports.php"><i class="bi bi-bar-chart-line me-2"></i>Reports</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>schedule.php"><i class="bi bi-calendar-week me-2"></i>Schedule</a></li>
                        <?php endif; ?>
                        
                        <?php if ($user_role === 'Finance'): ?>
                            <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>request_service.php?reactivate=true"><i class="bi bi-arrow-clockwise me-2"></i>Reactivate Vehicle</a></li>
                            <!-- UPDATED: Schedule link for Finance role -->
                            <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>schedule.php"><i class="bi bi-calendar-week me-2"></i>Schedule</a></li>
                        <?php endif; ?>

                        <li class="nav-item mt-auto">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>../scripts/logout_script.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>index.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</nav>

<main class="container mt-4">
