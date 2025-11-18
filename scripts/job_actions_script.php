<?php
// scripts/job_assign_script.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('Admin');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // --- Validate input ---
    if (!isset($_POST['job_id'], $_POST['detailer_id'], $_POST['priority']) || 
        !is_numeric($_POST['job_id']) || !is_numeric($_POST['detailer_id']) || !is_numeric($_POST['priority'])) {
        
        header("location: ../public/dashboard.php?error=invalid_input");
        exit();
    }

    $job_id = $_POST['job_id'];
    $detailer_id = $_POST['detailer_id'];
    $priority = $_POST['priority'];
    
    // When a job is assigned, its status should change from 'Pending Approval' to 'Assigned'
    $new_status = 'Assigned';

    // --- Prepare update statement ---
    $sql = "UPDATE jobs SET detailer_id = ?, priority = ?, status = ? WHERE id = ?";
    
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("iisi", $detailer_id, $priority, $new_status, $job_id);
        
        if ($stmt->execute()) {
            // Success
            header("location: ../public/dashboard.php?success=job_assigned");
            exit();
        } else {
            // Database execution error
            header("location: ../public/job_assign.php?job_id={$job_id}&error=db_error");
            exit();
        }
        $stmt->close();
    }
    $mysqli->close();
} else {
    // Redirect if not a POST request
    header("location: ../public/dashboard.php");
    exit();
}
?>
