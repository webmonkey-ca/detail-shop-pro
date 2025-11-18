<?php
// public/vehicle_checkin.php
include_once __DIR__ . '/../includes/header.php';
require_role('Admin');

// --- Get Vehicle ID from URL and validate ---
if (!isset($_GET['vehicle_id']) || !is_numeric($_GET['vehicle_id'])) {
    header('Location: dashboard.php?error=invalid_vehicle');
    exit();
}
$vehicle_id = $_GET['vehicle_id'];

// --- Fetch basic vehicle info to display ---
$vehicle_sql = "SELECT make, model, year FROM vehicles WHERE id = ?";
$stmt_vehicle = $mysqli->prepare($vehicle_sql);
$stmt_vehicle->bind_param("i", $vehicle_id);
$stmt_vehicle->execute();
$vehicle = $stmt_vehicle->get_result()->fetch_assoc();
$stmt_vehicle->close();

if (!$vehicle) {
    header('Location: dashboard.php?error=vehicle_not_found');
    exit();
}

// Define the checklist items
$checklist_items = [
    'Front Bumper', 'Rear Bumper', 'Hood', 'Roof', 'Trunk',
    'Driver Door', 'Passenger Door', 'Driver Rear Door', 'Passenger Rear Door',
    'Front Windshield', 'Rear Windshield', 'Interior Condition'
];
?>

<div class="container">
    <h2 class="mb-4">Vehicle Check-In</h2>
    <p class="lead">Vehicle: <?php echo htmlspecialchars($vehicle['year'] . ' ' . $vehicle['make'] . ' ' . $vehicle['model']); ?></p>

    <div class="card">
        <div class="card-body">
            <form action="../scripts/checkin_script.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="vehicle_id" value="<?php echo $vehicle_id; ?>">
                <!-- The rest of the form remains the same as the camera version -->
                 <!-- ... form content ... -->
            </form>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
