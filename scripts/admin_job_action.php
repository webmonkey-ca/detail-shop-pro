<?php
// scripts/admin_job_action.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('Admin');

// --- Validate input ---
if (!isset($_GET['job_id'], $_GET['action']) || !is_numeric($_GET['job_id'])) {
    header("location: ../public/dashboard.php?error=invalid_request");
    exit();
}

$job_id = $_GET['job_id'];
$action = $_GET['action'];
$new_status = '';

// --- Determine the new status based on the admin's action ---
switch ($action) {
    case 'approve_date':
        $new_status = 'Pending Approval';
        break;
    case 'approve_inspection':
        $new_status = 'Ready for Customer Pickup';
        break;
    case 'mark_completed':
        $new_status = 'Completed'; // This is the final status
        break;
    default:
        header("location: ../public/dashboard.php?error=invalid_action");
        exit();
}

// --- Prepare and execute the update ---
$mysqli->begin_transaction();
try {
    // 1. Update the job status
    $sql_update = "UPDATE jobs SET status = ? WHERE id = ?";
    $stmt_update = $mysqli->prepare($sql_update);
    $stmt_update->bind_param("si", $new_status, $job_id);
    $stmt_update->execute();
    $stmt_update->close();

    // 2. If the job is being marked as completed, log a final timestamp
    if ($action === 'mark_completed') {
        $sql_log = "INSERT INTO job_timestamps (job_id, status) VALUES (?, ?)";
        $stmt_log = $mysqli->prepare($sql_log);
        $stmt_log->bind_param("is", $job_id, $new_status);
        $stmt_log->execute();
        $stmt_log->close();
    }
    
    $mysqli->commit();

} catch (Exception $e) {
    $mysqli->rollback();
    // In production, log the error
    // error_log($e->getMessage());
    header("location: ../public/dashboard.php?error=db_error");
    exit();
}

// Redirect back to the admin dashboard
header("location: ../public/dashboard.php?success=status_updated");
exit();
?>
