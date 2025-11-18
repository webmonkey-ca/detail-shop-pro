<?php
// scripts/job_action_script.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('Detailer');

// --- Validate input ---
if (!isset($_GET['job_id'], $_GET['action']) || !is_numeric($_GET['job_id'])) {
    header("location: ../public/dashboard.php?error=invalid_request");
    exit();
}

$job_id = $_GET['job_id'];
$action = $_GET['action'];
$detailer_id = $_SESSION['user_id'];
$new_status = '';

// --- Determine the new status based on the action ---
switch ($action) {
    case 'start':
        $new_status = 'In Progress';
        break;
    case 'pause':
        $new_status = 'Paused';
        break;
    case 'finish':
        $new_status = 'Pending Inspection';
        break;
    default:
        // Invalid action
        header("location: ../public/dashboard.php?error=invalid_action");
        exit();
}

// --- Security Check: Verify the job is assigned to this detailer ---
$sql_verify = "SELECT id FROM jobs WHERE id = ? AND detailer_id = ?";
$stmt_verify = $mysqli->prepare($sql_verify);
$stmt_verify->bind_param("ii", $job_id, $detailer_id);
$stmt_verify->execute();
$stmt_verify->store_result();

if ($stmt_verify->num_rows == 1) {
    // --- Job is verified, proceed with update ---
    $mysqli->begin_transaction();
    try {
        // 1. Update the job status
        $sql_update = "UPDATE jobs SET status = ? WHERE id = ?";
        $stmt_update = $mysqli->prepare($sql_update);
        $stmt_update->bind_param("si", $new_status, $job_id);
        $stmt_update->execute();
        $stmt_update->close();

        // 2. Log the timestamp for this action
        $sql_log = "INSERT INTO job_timestamps (job_id, status) VALUES (?, ?)";
        $stmt_log = $mysqli->prepare($sql_log);
        $stmt_log->bind_param("is", $job_id, $new_status);
        $stmt_log->execute();
        $stmt_log->close();

        $mysqli->commit();
    } catch (Exception $e) {
        $mysqli->rollback();
        // In production, log the error: error_log($e->getMessage());
        header("location: ../public/job_view.php?id={$job_id}&error=db_error");
        exit();
    }
}
$stmt_verify->close();

// UPDATED: Redirect back to the job view page for immediate feedback
header("location: ../public/job_view.php?id={$job_id}&success=status_updated");
exit();
?>
