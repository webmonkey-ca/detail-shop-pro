<?php
// public/vehicle_details.php
include_once __DIR__ . '/../includes/header.php';
require_role('Admin');

// --- Get Vehicle ID from URL and validate ---
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: dashboard.php?error=invalid_vehicle');
    exit();
}
$vehicle_id = $_GET['id'];

// --- Fetch Vehicle Details ---
$vehicle_sql = "SELECT v.*, u.username as owner_name FROM vehicles v JOIN users u ON v.customer_id = u.id WHERE v.id = ?";
$stmt_vehicle = $mysqli->prepare($vehicle_sql);
$stmt_vehicle->bind_param("i", $vehicle_id);
$stmt_vehicle->execute();
$vehicle = $stmt_vehicle->get_result()->fetch_assoc();
$stmt_vehicle->close();

// --- Fetch Check-In Details for the VEHICLE ---
$checklist_sql = "SELECT item_name, item_status, notes FROM vehicle_checklist WHERE vehicle_id = ?";
$stmt_checklist = $mysqli->prepare($checklist_sql);
$stmt_checklist->bind_param("i", $vehicle_id);
$stmt_checklist->execute();
$checklist_items = $stmt_checklist->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_checklist->close();

$photos_sql = "SELECT filename FROM photos WHERE vehicle_id = ?";
$stmt_photos = $mysqli->prepare($photos_sql);
$stmt_photos->bind_param("i", $vehicle_id);
$stmt_photos->execute();
$photos = $stmt_photos->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_photos->close();

// --- Fetch all jobs associated with this vehicle ---
$history_sql = "
    SELECT j.id, j.status, j.date_created, u.username as detailer_name
    FROM jobs j
    LEFT JOIN users u ON j.detailer_id = u.id
    WHERE j.vehicle_id = ?
    ORDER BY j.date_created DESC
";
$stmt_history = $mysqli->prepare($history_sql);
$stmt_history->bind_param("i", $vehicle_id);
$stmt_history->execute();
$job_history = $stmt_history->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_history->close();

?>
<div class="container">
    <?php if (!$vehicle): ?>
        <div class="alert alert-danger">Vehicle not found.</div>
    <?php else: ?>
        <h2 class="mb-2">Vehicle History</h2>
        <p class="lead"><?php echo htmlspecialchars($vehicle['year'] . ' ' . $vehicle['make'] . ' ' . $vehicle['model']); ?></p>
        <p><strong>Owner:</strong> <?php echo htmlspecialchars($vehicle['owner_name']); ?> | <strong>License Plate:</strong> <?php echo htmlspecialchars($vehicle['license_plate']); ?></p>

        <!-- Vehicle Check-In Info Section -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                Vehicle Check-In Information
                <a href="vehicle_checkin.php?vehicle_id=<?php echo $vehicle_id; ?>" class="btn btn-sm btn-outline-secondary">Edit Check-In</a>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-7">
                        <h6>Checklist</h6>
                        <?php if (empty($checklist_items)): ?>
                            <p class="text-muted small">No checklist has been completed for this vehicle.</p>
                        <?php else: ?>
                            <div style="max-height: 250px; overflow-y: auto;">
                                <table class="table table-sm table-bordered">
                                    <tbody>
                                        <?php foreach ($checklist_items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                <td><?php echo htmlspecialchars($item['item_status']); ?></td>
                                                <td><?php echo htmlspecialchars($item['notes']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <h6>Photos</h6>
                        <?php if (empty($photos)): ?>
                            <p class="text-muted small">No photos were uploaded.</p>
                        <?php else: ?>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($photos as $photo): ?>
                                    <a href="<?php echo BASE_URL . 'assets/uploads/' . htmlspecialchars($photo['filename']); ?>" target="_blank">
                                        <img src="<?php echo BASE_URL . 'assets/uploads/' . htmlspecialchars($photo['filename']); ?>" class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;">
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Job History Section -->
        <hr>
        <h3 class="mt-4">Job History</h3>
        <?php if (empty($job_history)): ?>
            <p class="text-muted">No job history found for this vehicle.</p>
        <?php else: ?>
            <div class="list-group">
                <?php foreach ($job_history as $job): ?>
                    <a href="job_assign.php?job_id=<?php echo $job['id']; ?>" class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h5 class="mb-1">Job #<?php echo $job['id']; ?></h5>
                            <small><?php echo date('Y-m-d', strtotime($job['date_created'])); ?></small>
                        </div>
                        <p class="mb-1">
                            Status: <span class="badge bg-info"><?php echo htmlspecialchars($job['status']); ?></span> | 
                            Assigned To: <span class="badge bg-secondary"><?php echo htmlspecialchars($job['detailer_name'] ?? 'N/A'); ?></span>
                        </p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
