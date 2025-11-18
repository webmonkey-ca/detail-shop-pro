<?php
// scripts/checkin_script.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('Admin');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $vehicle_id = $_POST['vehicle_id'];
    $checklist_data = $_POST['checklist'];
    
    $upload_dir = __DIR__ . '/../public/assets/uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $mysqli->begin_transaction();
    try {
        // --- Clear old check-in data for this vehicle before inserting new data ---
        $mysqli->query("DELETE FROM vehicle_checklist WHERE vehicle_id = $vehicle_id");
        // You might also want to delete old photos from the server here

        // --- Process Checklist Data ---
        $sql_checklist = "INSERT INTO vehicle_checklist (vehicle_id, item_name, item_status, notes) VALUES (?, ?, ?, ?)";
        $stmt_checklist = $mysqli->prepare($sql_checklist);
        foreach ($checklist_data as $item_name => $data) {
            $stmt_checklist->bind_param("isss", $vehicle_id, $item_name, $data['status'], $data['notes']);
            $stmt_checklist->execute();
        }
        $stmt_checklist->close();

        // --- Process Photo Uploads ---
        $sql_photo = "INSERT INTO photos (vehicle_id, filename) VALUES (?, ?)";
        $stmt_photo = $mysqli->prepare($sql_photo);
        if (isset($_FILES['photos'])) {
            foreach ($_FILES['photos']['tmp_name'] as $i => $tmp_name) {
                if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_OK) {
                    $filename = uniqid('vehicle' . $vehicle_id . '_') . '-' . basename($_FILES['photos']['name'][$i]);
                    if (move_uploaded_file($tmp_name, $upload_dir . $filename)) {
                        $stmt_photo->bind_param("is", $vehicle_id, $filename);
                        $stmt_photo->execute();
                    }
                }
            }
        }
        $stmt_photo->close();

        $mysqli->commit();
        header("location: ../public/vehicle_details.php?id={$vehicle_id}&success=checkin_complete");
        exit();

    } catch (Exception $e) {
        $mysqli->rollback();
        header("location: ../public/vehicle_checkin.php?vehicle_id={$vehicle_id}&error=db_error");
        exit();
    }
}
?>
