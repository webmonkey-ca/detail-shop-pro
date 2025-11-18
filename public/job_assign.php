<?php
// public/job_assign.php
include_once __DIR__ . '/../includes/header.php';
require_role('Admin');

// --- Get Job ID from URL and validate ---
if (!isset($_GET['job_id']) || !is_numeric($_GET['job_id'])) {
    header('Location: dashboard.php?error=invalid_job');
    exit();
}
$job_id = $_GET['job_id'];

// --- Fetch Job Details ---
$job_sql = "
    SELECT j.*, v.id as vehicle_id, v.make, v.model, v.year, v.license_plate, u.id as customer_id, u.username as customer_name
    FROM jobs j
    JOIN vehicles v ON j.vehicle_id = v.id
    JOIN users u ON j.customer_id = u.id
    WHERE j.id = ?
";
$stmt_job = $mysqli->prepare($job_sql);
$stmt_job->bind_param("i", $job_id);
$stmt_job->execute();
$job = $stmt_job->get_result()->fetch_assoc();
$stmt_job->close();

if (!$job) {
    header('Location: dashboard.php?error=job_not_found');
    exit();
}

// --- Fetch Services already part of the job ---
$current_services_sql = "SELECT service_id FROM job_services WHERE job_id = ?";
$stmt_current = $mysqli->prepare($current_services_sql);
$stmt_current->bind_param("i", $job_id);
$stmt_current->execute();
$current_service_ids = array_column($stmt_current->get_result()->fetch_all(MYSQLI_ASSOC), 'service_id');
$stmt_current->close();

// --- Fetch all services that are NOT already part of the job ---
$available_services_sql = "SELECT id, name, price FROM services";
if (!empty($current_service_ids)) {
    $placeholders = implode(',', array_fill(0, count($current_service_ids), '?'));
    $available_services_sql .= " WHERE id NOT IN ($placeholders)";
}
$stmt_avail = $mysqli->prepare($available_services_sql);
if (!empty($current_service_ids)) {
    $stmt_avail->bind_param(str_repeat('i', count($current_service_ids)), ...$current_service_ids);
}
$stmt_avail->execute();
$available_services = $stmt_avail->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_avail->close();

// --- Fetch all available Detailers AND their current workload ---
$detailers_sql = "
    SELECT 
        u.id, 
        u.username,
        (SELECT COUNT(*) FROM jobs WHERE detailer_id = u.id AND status IN ('Assigned', 'In Progress', 'Paused')) as active_jobs
    FROM users u
    WHERE u.role_id = (SELECT id FROM roles WHERE name = 'Detailer')
";
$detailers = $mysqli->query($detailers_sql)->fetch_all(MYSQLI_ASSOC);

?>

<div class="container">
    <h2 class="mb-4">Manage Job #<?php echo $job_id; ?></h2>
    <div class="row">
        <!-- Left Column: Job Details & Suggestions -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">Job Details</div>
                <div class="card-body">
                    <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($job['year'] . ' ' . $job['make'] . ' ' . $job['model']); ?></p>
                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($job['customer_name']); ?></p>
                    <p><strong>Current Status:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($job['status']); ?></span></p>
                </div>
            </div>
            
            <!-- RESTORED: Vehicle Check-In Section -->
            <div class="card mb-4">
                 <div class="card-header">Vehicle Check-In</div>
                 <div class="card-body">
                    <p>Document the vehicle's condition before work begins.</p>
                    <a href="vehicle_checkin.php?vehicle_id=<?php echo $job['vehicle_id']; ?>" class="btn btn-success">Go to Vehicle Check-In</a>
                 </div>
            </div>

            <div class="card">
                <div class="card-header">Suggest Additional Services</div>
                <div class="card-body">
                    <form action="../scripts/suggest_service_script.php" method="POST">
                        <input type="hidden" name="job_id" value="<?php echo $job_id; ?>">
                        <input type="hidden" name="customer_id" value="<?php echo $job['customer_id']; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Select services to suggest:</label>
                            <?php foreach ($available_services as $service): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="suggested_services[]" value="<?php echo $service['id']; ?>" id="service-<?php echo $service['id']; ?>">
                                    <label class="form-check-label" for="service-<?php echo $service['id']; ?>">
                                        <?php echo htmlspecialchars($service['name']); ?> ($<?php echo number_format($service['price'], 2); ?>)
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-info">Send Suggestions to Customer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column: Assignment Form -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Assign Job</div>
                <div class="card-body">
                    <form action="../scripts/job_assign_script.php" method="POST">
                        <input type="hidden" name="job_id" value="<?php echo $job_id; ?>">
                        
                        <div class="mb-3">
                            <label for="detailer_id" class="form-label">Assign to Detailer</label>
                            <select class="form-select" id="detailer_id" name="detailer_id" required>
                                <option value="">-- Select a Detailer --</option>
                                <?php foreach ($detailers as $detailer): ?>
                                    <option value="<?php echo $detailer['id']; ?>" <?php echo ($job['detailer_id'] == $detailer['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($detailer['username']); ?> (<?php echo $detailer['active_jobs']; ?> active)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                             <label for="priority" class="form-label">Set Priority</label>
                             <select class="form-select" id="priority" name="priority" required>
                                 <option value="1" <?php echo ($job['priority'] == 1) ? 'selected' : ''; ?>>High</option>
                                 <option value="2" <?php echo ($job['priority'] == 2) ? 'selected' : ''; ?>>Medium</option>
                                 <option value="3" <?php echo ($job['priority'] == 3) ? 'selected' : ''; ?>>Low</option>
                             </select>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Update & Assign Job</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
