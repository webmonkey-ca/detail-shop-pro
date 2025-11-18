<?php
// public/job_view.php
include_once __DIR__ . '/../includes/header.php';
// A detailer or an admin can view job details
if (!has_role('Detailer') && !has_role('Admin')) {
    require_login(); // Fallback for any other role
    header('Location: dashboard.php?error=unauthorized');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = get_user_role();

// --- Get Job ID from URL and validate ---
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: dashboard.php?error=invalid_job');
    exit();
}
$job_id = $_GET['id'];

// --- Fetch Job Details (which includes the vehicle_id) ---
$job_sql = "
    SELECT j.*, v.id as vehicle_id, v.make, v.model, v.year, v.license_plate, u.username as customer_name
    FROM jobs j
    JOIN vehicles v ON j.vehicle_id = v.id
    JOIN users u ON j.customer_id = u.id
    WHERE j.id = ?
";
// Detailers can only see jobs assigned to them
if ($user_role === 'Detailer') {
    $job_sql .= " AND j.detailer_id = ?";
}

$stmt_job = $mysqli->prepare($job_sql);
if ($user_role === 'Detailer') {
    $stmt_job->bind_param("ii", $job_id, $user_id);
} else {
    $stmt_job->bind_param("i", $job_id);
}
$stmt_job->execute();
$job = $stmt_job->get_result()->fetch_assoc();
$stmt_job->close();

if (!$job) {
    // Job not found or not assigned to this detailer
    header('Location: dashboard.php?error=unauthorized');
    exit();
}

// --- Fetch Services for this Job ---
$services_sql = "SELECT s.name, s.price FROM services s JOIN job_services js ON s.id = js.service_id WHERE js.job_id = ?";
$stmt_services = $mysqli->prepare($services_sql);
$stmt_services->bind_param("i", $job_id);
$stmt_services->execute();
$services = $stmt_services->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_services->close();

// --- Fetch Timestamps for this Job ---
$timestamps_sql = "SELECT status, timestamp FROM job_timestamps WHERE job_id = ? ORDER BY timestamp ASC";
$stmt_ts = $mysqli->prepare($timestamps_sql);
$stmt_ts->bind_param("i", $job_id);
$stmt_ts->execute();
$timestamps = $stmt_ts->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_ts->close();

// --- CORRECTED: Fetch Checklist and Photos using vehicle_id from the job ---
$vehicle_id = $job['vehicle_id'];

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

?>

<div class="container">
    <h2 class="mb-4">Job Details #<?php echo $job_id; ?></h2>
    <div class="row">
        <!-- Left Column: Job Info -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">Vehicle & Customer Information</div>
                <div class="card-body">
                    <h5><?php echo htmlspecialchars($job['year'] . ' ' . $job['make'] . ' ' . $job['model']); ?></h5>
                    <p class="mb-1"><strong>License Plate:</strong> <?php echo htmlspecialchars($job['license_plate']); ?></p>
                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($job['customer_name']); ?></p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">Services to Perform</div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($services as $service): ?>
                        <li class="list-group-item"><?php echo htmlspecialchars($service['name']); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Check-In Details Section -->
            <div class="card mb-4">
                <div class="card-header">Vehicle Check-In Details</div>
                <div class="card-body">
                    <h5>Condition Checklist</h5>
                    <?php if (empty($checklist_items)): ?>
                        <p class="text-muted">No checklist has been completed for this vehicle yet.</p>
                    <?php else: ?>
                        <table class="table table-sm table-bordered">
                            <thead><tr><th>Item</th><th>Status</th><th>Notes</th></tr></thead>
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
                    <?php endif; ?>
                    
                    <h5 class="mt-4">Check-In Photos</h5>
                    <?php if (empty($photos)): ?>
                        <p class="text-muted">No photos were uploaded during check-in.</p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($photos as $photo): ?>
                                <a href="<?php echo BASE_URL . 'assets/uploads/' . htmlspecialchars($photo['filename']); ?>" target="_blank">
                                    <img src="<?php echo BASE_URL . 'assets/uploads/' . htmlspecialchars($photo['filename']); ?>" class="img-thumbnail" style="width: 150px; height: 150px; object-fit: cover;">
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Actions & History -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">Job Actions</div>
                <div class="card-body">
                    <p><strong>Current Status:</strong> <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($job['status']); ?></span></p>
                    <?php if ($user_role === 'Detailer'): ?>
                    <div class="d-grid gap-2">
                        <?php if ($job['status'] == 'Assigned' || $job['status'] == 'Paused'): ?>
                            <a href="../scripts/job_action_script.php?job_id=<?php echo $job['id']; ?>&action=start" class="btn btn-success">Start Job</a>
                        <?php endif; ?>
                        <?php if ($job['status'] == 'In Progress'): ?>
                            <a href="../scripts/job_action_script.php?job_id=<?php echo $job['id']; ?>&action=pause" class="btn btn-warning">Pause Job</a>
                            <a href="../scripts/job_action_script.php?job_id=<?php echo $job['id']; ?>&action=finish" class="btn btn-danger">Finish Job</a>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                        <p class="text-muted">Actions are available for assigned detailers.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card">
                <div class="card-header">Job History</div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($timestamps as $ts): ?>
                            <li class="list-group-item">
                                <strong><?php echo htmlspecialchars($ts['status']); ?></strong> at <?php echo date('Y-m-d H:i', strtotime($ts['timestamp'])); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
