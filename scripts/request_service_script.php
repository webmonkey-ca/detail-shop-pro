<?php
// scripts/request_service_script.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $is_finance_request = $_POST['is_finance_request'] == '1';
    $user_id = $_SESSION['user_id'];
    $vehicle_id = $_POST['vehicle_id'];
    $selected_services = isset($_POST['services']) ? $_POST['services'] : [];

    if (empty($selected_services)) {
        header("location: ../public/request_service.php?error=no_services");
        exit();
    }

    $mysqli->begin_transaction();

    try {
        $customer_id = $is_finance_request ? $_POST['customer_id'] : $user_id;

        if ($vehicle_id === 'new_vehicle') {
            // Logic to create a new vehicle
            $make = trim($_POST['make']);
            $model = trim($_POST['model']);
            $year = trim($_POST['year']);
            $license_plate = trim($_POST['license_plate']);
            $stock_number = trim($_POST['stock_number']);
            // NEW: Get optional dealership ID
            $dealership_id = !empty($_POST['dealership_id']) ? $_POST['dealership_id'] : null;

            if (empty($make) || empty($model) || empty($year) || empty($license_plate) || ($is_finance_request && empty($customer_id))) {
                throw new Exception("New vehicle information is incomplete.");
            }

            $sql_vehicle = "INSERT INTO vehicles (customer_id, dealership_id, make, model, year, license_plate, stock_number) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_vehicle = $mysqli->prepare($sql_vehicle);
            // Note the new 'i' for integer dealership_id
            $stmt_vehicle->bind_param("iisssss", $customer_id, $dealership_id, $make, $model, $year, $license_plate, $stock_number);
            $stmt_vehicle->execute();
            $vehicle_id = $stmt_vehicle->insert_id;
            $stmt_vehicle->close();
        }

        // --- Job Creation Logic (remains the same) ---
        if ($is_finance_request) {
            $requested_date = $_POST['requested_completion_date'];
            $owner_id_result = $mysqli->query("SELECT customer_id FROM vehicles WHERE id = $vehicle_id")->fetch_assoc();
            $customer_id = $owner_id_result['customer_id'];
            $is_reactivated = $mysqli->query("SELECT COUNT(*) as count FROM jobs WHERE vehicle_id = $vehicle_id AND status = 'Completed'")->fetch_assoc()['count'] > 0;
            $sql_job = "INSERT INTO jobs (vehicle_id, customer_id, status, is_reactivated, requested_completion_date) VALUES (?, ?, 'Pending Date Approval', ?, ?)";
            $stmt_job = $mysqli->prepare($sql_job);
            $stmt_job->bind_param("iiss", $vehicle_id, $customer_id, $is_reactivated, $requested_date);
        } else {
            $sql_job = "INSERT INTO jobs (vehicle_id, customer_id, status) VALUES (?, ?, 'Ready for Pickup')";
            $stmt_job = $mysqli->prepare($sql_job);
            $stmt_job->bind_param("ii", $vehicle_id, $customer_id);
        }

        $stmt_job->execute();
        $job_id = $stmt_job->insert_id;
        $stmt_job->close();

        // Link services to the job
        $sql_job_services = "INSERT INTO job_services (job_id, service_id) VALUES (?, ?)";
        $stmt_job_services = $mysqli->prepare($sql_job_services);
        foreach ($selected_services as $service_id) {
            $stmt_job_services->bind_param("ii", $job_id, $service_id);
            $stmt_job_services->execute();
        }
        $stmt_job_services->close();

        $mysqli->commit();
        header("location: ../public/dashboard.php?success=request_submitted");
        exit();

    } catch (Exception $e) {
        $mysqli->rollback();
        // For debugging: die("Error: " . $e->getMessage());
        header("location: ../public/request_service.php?error=dberror");
        exit();
    }
}
?>
