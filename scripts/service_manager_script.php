<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || !is_admin($_SESSION['user_id'], $mysqli)) {
    // Redirect or show an error
    header("location: " . BASE_URL . "index.php?error=unauthorized");
    exit;
}

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'add':
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $category = $_POST['category'] ?? 'General';
        $audience = $_POST['audience'] ?? 'Everyone';

        if (!empty($name) && is_numeric($price)) {
            $stmt = $mysqli->prepare("INSERT INTO services (name, description, price, category, audience) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdss", $name, $description, $price, $category, $audience);
            if ($stmt->execute()) {
                header("location: " . BASE_URL . "admin_services.php?success=added");
            } else {
                header("location: " . BASE_URL . "admin_services.php?error=dberror");
            }
            $stmt->close();
        } else {
            header("location: " . BASE_URL . "admin_services.php?error=invaliddata");
        }
        break;

    case 'edit':
        $service_id = $_POST['service_id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $category = $_POST['category'] ?? 'General';
        $audience = $_POST['audience'] ?? 'Everyone';

        if ($service_id > 0 && !empty($name) && is_numeric($price)) {
            $stmt = $mysqli->prepare("UPDATE services SET name = ?, description = ?, price = ?, category = ?, audience = ? WHERE id = ?");
            $stmt->bind_param("ssdssi", $name, $description, $price, $category, $audience, $service_id);
            if ($stmt->execute()) {
                header("location: " . BASE_URL . "admin_services.php?success=updated");
            } else {
                header("location: " . BASE_URL . "admin_services.php?error=dberror");
            }
            $stmt->close();
        } else {
             header("location: " . BASE_URL . "admin_services.php?error=invaliddata");
        }
        break;

    case 'delete':
        $service_id = $_GET['id'] ?? 0;
        if ($service_id > 0) {
            $stmt = $mysqli->prepare("DELETE FROM services WHERE id = ?");
            $stmt->bind_param("i", $service_id);
             if ($stmt->execute()) {
                header("location: " . BASE_URL . "admin_services.php?success=deleted");
            } else {
                header("location: " . BASE_URL . "admin_services.php?error=dberror");
            }
            $stmt->close();
        } else {
            header("location: " . BASE_URL . "admin_services.php?error=invaliddata");
        }
        break;

    default:
        header("location: " . BASE_URL . "admin_services.php");
        break;
}

$mysqli->close();
