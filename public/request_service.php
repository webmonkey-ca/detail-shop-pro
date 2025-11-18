<?php
// public/request_service.php
include_once __DIR__ . '/../includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
// Correctly pass arguments to get_user_role
$user_role = get_user_role($user_id, $mysqli); 
$is_finance_or_admin = ($user_role === 'Finance' || $user_role === 'Admin');

// --- Fetch Data ---
$all_vehicles_raw = [];
$all_customers = [];
$all_dealerships = [];

if ($is_finance_or_admin) {
    // Finance/Admin sees all vehicles, grouped by dealership or customer
    $vehicles_sql = "
        SELECT v.*, d.name as dealership_name, u.username as owner_name
        FROM vehicles v
        LEFT JOIN dealerships d ON v.dealership_id = d.id
        JOIN users u ON v.customer_id = u.id
        ORDER BY d.name, u.username, v.make
    ";
    $all_vehicles_raw = $mysqli->query($vehicles_sql)->fetch_all(MYSQLI_ASSOC);

    // They also need lists of customers and dealerships for new vehicle creation
    $customers_sql = "SELECT id, username FROM users WHERE role_id = 3 ORDER BY username ASC";
    $all_customers = $mysqli->query($customers_sql)->fetch_all(MYSQLI_ASSOC);
    $dealerships_sql = "SELECT id, name FROM dealerships ORDER BY name ASC";
    $all_dealerships = $mysqli->query($dealerships_sql)->fetch_all(MYSQLI_ASSOC);

} else {
    // Customer sees only their own vehicles
    $vehicles_sql = "SELECT id, make, model, year, license_plate, stock_number FROM vehicles WHERE customer_id = ?";
    $stmt_vehicles = $mysqli->prepare($vehicles_sql);
    $stmt_vehicles->bind_param("i", $user_id);
    $stmt_vehicles->execute();
    $all_vehicles_raw = $stmt_vehicles->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_vehicles->close();
}

// --- Group vehicles for the dropdown ---
$grouped_vehicles = [];
foreach ($all_vehicles_raw as $vehicle) {
    // Group by dealership name, or by customer name if no dealership
    $group_name = $vehicle['dealership_name'] ?? ('Customer: ' . ($vehicle['owner_name'] ?? 'N/A'));
    $grouped_vehicles[$group_name][] = $vehicle;
}


// --- Fetch services and group them by category ---
$services_sql = "SELECT id, name, description, price, category FROM services ORDER BY category, name ASC";
$services_result = $mysqli->query($services_sql);
$available_services_raw = $services_result->fetch_all(MYSQLI_ASSOC);
$services_by_category = [];
foreach ($available_services_raw as $service) {
    $services_by_category[$service['category']][] = $service;
}
?>

<div class="container">
    <h2 class="mb-4"><?php echo $is_finance_or_admin ? 'Create or Reactivate Service Job' : 'Request a New Detailing Service'; ?></h2>
    <div class="card shadow-sm">
        <div class="card-body">
            <form action="../scripts/request_service_script.php" method="POST">
                <input type="hidden" name="is_finance_request" value="<?php echo $is_finance_or_admin ? '1' : '0'; ?>">

                <h4>Step 1: Select or Add a Vehicle</h4>
                <div class="mb-3">
                    <label for="vehicle_id" class="form-label">Select an Existing Vehicle</label>
                    <select class="form-select" id="vehicle_id" name="vehicle_id">
                        <option value="new_vehicle" selected>-- Add a New Vehicle --</option>
                        <!-- Grouped dropdown -->
                        <?php foreach ($grouped_vehicles as $group_name => $vehicles): ?>
                            <optgroup label="<?php echo htmlspecialchars($group_name); ?>">
                                <?php foreach ($vehicles as $vehicle): ?>
                                    <option value="<?php echo $vehicle['id']; ?>">
                                        <?php echo htmlspecialchars($vehicle['year'] . ' ' . $vehicle['make'] . ' ' . $vehicle['model'] . ' (' . ($vehicle['stock_number'] ?? $vehicle['license_plate']) . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="new_vehicle_fields">
                    <!-- Customer and Dealership selection for Finance/Admin -->
                    <?php if ($is_finance_or_admin): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_id" class="form-label">Assign to Customer</label>
                                <select class="form-select" id="customer_id" name="customer_id">
                                    <option value="">-- Select a Customer --</option>
                                    <?php foreach ($all_customers as $customer): ?>
                                        <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['username']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="dealership_id" class="form-label">Assign to Dealership (Optional)</label>
                                <select class="form-select" id="dealership_id" name="dealership_id">
                                    <option value="">-- None --</option>
                                    <?php foreach ($all_dealerships as $dealership): ?>
                                        <option value="<?php echo $dealership['id']; ?>"><?php echo htmlspecialchars($dealership['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    <?php endif; ?>
                    <!-- Standard new vehicle fields -->
                    <div class="row">
                        <div class="col-md-6 mb-3"><label for="make" class="form-label">Make</label><input type="text" class="form-control" id="make" name="make"></div>
                        <div class="col-md-6 mb-3"><label for="model" class="form-label">Model</label><input type="text" class="form-control" id="model" name="model"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label for="year" class="form-label">Year</label><input type="number" class="form-control" id="year" name="year"></div>
                        <div class="col-md-4 mb-3"><label for="license_plate" class="form-label">License Plate</label><input type="text" class="form-control" id="license_plate" name="license_plate"></div>
                        <div class="col-md-4 mb-3"><label for="stock_number" class="form-label">Stock Number</label><input type="text" class="form-control" id="stock_number" name="stock_number"></div>
                    </div>
                </div>
                <hr>

                <!-- Requested Completion Date for Finance/Admin -->
                <?php if ($is_finance_or_admin): ?>
                    <h4>Step 2: Set Requested Completion Date</h4>
                    <div class="mb-3">
                        <label for="requested_completion_date" class="form-label">Requested Completion Date</label>
                        <input type="date" class="form-control" id="requested_completion_date" name="requested_completion_date" required>
                    </div>
                <?php endif; ?>

                <h4><?php echo $is_finance_or_admin ? 'Step 3' : 'Step 2'; ?>: Choose Services</h4>
                <div class="accordion" id="servicesAccordion">
                    <?php foreach ($services_by_category as $category => $services): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading-<?php echo str_replace(' ', '', $category); ?>">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo str_replace(' ', '', $category); ?>">
                                    <?php echo htmlspecialchars($category); ?>
                                </button>
                            </h2>
                            <div id="collapse-<?php echo str_replace(' ', '', $category); ?>" class="accordion-collapse collapse" data-bs-parent="#servicesAccordion">
                                <div class="accordion-body">
                                    <div class="list-group">
                                        <?php foreach ($services as $service): ?>
                                            <label class="list-group-item">
                                                <input class="form-check-input me-1" type="checkbox" name="services[]" value="<?php echo $service['id']; ?>">
                                                <strong><?php echo htmlspecialchars($service['name']); ?></strong> - $<?php echo htmlspecialchars(number_format($service['price'], 2)); ?>
                                                <small class="d-block text-muted"><?php echo htmlspecialchars($service['description']); ?></small>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('vehicle_id').addEventListener('change', function() {
    var newVehicleFields = document.getElementById('new_vehicle_fields');
    if (newVehicleFields) {
        if (this.value === 'new_vehicle') {
            newVehicleFields.style.display = 'block';
        } else {
            newVehicleFields.style.display = 'none';
        }
    }
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>

    $stmt_vehicles = $mysqli->prepare($vehicles_sql);
    $stmt_vehicles->bind_param("i", $user_id);
    $stmt_vehicles->execute();
    $all_vehicles = $stmt_vehicles->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_vehicles->close();
}
// All users need to see the services list
$services_sql = "SELECT id, name, description, price, category FROM services ORDER BY category, name ASC";
$services_result = $mysqli->query($services_sql);
$available_services_raw = $services_result->fetch_all(MYSQLI_ASSOC);

// Group services by category
$services_by_category = [];
foreach ($available_services_raw as $service) {
    $services_by_category[$service['category']][] = $service;
}
?><?php
// public/request_service.php
include_once __DIR__ . '/../includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = get_user_role();
$is_finance_or_admin = ($user_role === 'Finance' || $user_role === 'Admin');

// --- Fetch Data ---
if ($is_finance_or_admin) {
    // Finance/Admin sees all vehicles
    $vehicles_sql = "SELECT id, make, model, year, license_plate, stock_number FROM vehicles ORDER BY make, model";
    $all_vehicles = $mysqli->query($vehicles_sql)->fetch_all(MYSQLI_ASSOC);
    // They also need a list of customers to assign new vehicles to
    $customers_sql = "SELECT id, username FROM users WHERE role_id = 3 ORDER BY username ASC";
    $all_customers = $mysqli->query($customers_sql)->fetch_all(MYSQLI_ASSOC);
} else {
    // Customer sees only their own vehicles
    $vehicles_sql = "SELECT id, make, model, year, license_plate FROM vehicles WHERE customer_id = ?";
    $stmt_vehicles = $mysqli->prepare($vehicles_sql);
    $stmt_vehicles->bind_param("i", $user_id);
    $stmt_vehicles->execute();
    $all_vehicles = $stmt_vehicles->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_vehicles->close();
}
// All users need to see the services list
$services_sql = "SELECT id, name, description, price, category FROM services ORDER BY category, name ASC";
$services_result = $mysqli->query($services_sql);

// --- Start of Diagnostic Block ---
echo '<div class="alert alert-warning"><strong>Diagnostic Info:</strong><br>';
if ($services_result) {
    $available_services_raw = $services_result->fetch_all(MYSQLI_ASSOC);
    echo "1. Database query for services was successful.<br>";
    echo "2. Found <strong>" . count($available_services_raw) . "</strong> services in the database.<br>";
} else {
    $available_services_raw = [];
    echo "1. Error: Database query for services failed.<br>";
    echo "2. MySQL Error: " . $mysqli->error . "<br>";
}
echo '</div>';
// --- End of Diagnostic Block ---


// Group services by category
$services_by_category = [];
foreach ($available_services_raw as $service) {
    $services_by_category[$service['category']][] = $service;
}
?>

<div class="container">
    <h2 class="mb-4"><?php echo $is_finance_or_admin ? 'Create or Reactivate Service Job' : 'Request a New Detailing Service'; ?></h2>
    <div class="card shadow-sm">
        <div class="card-body">
            <form action="../scripts/request_service_script.php" method="POST">
                <input type="hidden" name="is_finance_request" value="<?php echo $is_finance_or_admin ? '1' : '0'; ?>">

                <h4>Step 1: Select or Add a Vehicle</h4>
                <div class="mb-3">
                    <label for="vehicle_id" class="form-label">Select an Existing Vehicle</label>
                    <select class="form-select" id="vehicle_id" name="vehicle_id">
                        <option value="new_vehicle" selected>-- Add a New Vehicle --</option>
                        <?php foreach ($all_vehicles as $vehicle): ?>
                            <option value="<?php echo $vehicle['id']; ?>">
                                <?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . ($vehicle['stock_number'] ?? $vehicle['license_plate']) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="new_vehicle_fields">
                    <!-- Customer selection for Finance/Admin -->
                    <?php if ($is_finance_or_admin): ?>
                        <div class="mb-3">
                            <label for="customer_id" class="form-label">Assign to Customer</label>
                            <select class="form-select" id="customer_id" name="customer_id">
                                <option value="">-- Select a Customer --</option>
                                <?php foreach ($all_customers as $customer): ?>
                                    <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['username']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <!-- Standard new vehicle fields -->
                    <div class="row">
                        <div class="col-md-6 mb-3"><label for="make" class="form-label">Make</label><input type="text" class="form-control" id="make" name="make"></div>
                        <div class="col-md-6 mb-3"><label for="model" class="form-label">Model</label><input type="text" class="form-control" id="model" name="model"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label for="year" class="form-label">Year</label><input type="number" class="form-control" id="year" name="year"></div>
                        <div class="col-md-4 mb-3"><label for="license_plate" class="form-label">License Plate</label><input type="text" class="form-control" id="license_plate" name="license_plate"></div>
                        <div class="col-md-4 mb-3"><label for="stock_number" class="form-label">Stock Number</label><input type="text" class="form-control" id="stock_number" name="stock_number"></div>
                    </div>
                </div>
                <hr>

                <!-- Requested Completion Date for Finance/Admin -->
                <?php if ($is_finance_or_admin): ?>
                    <h4>Step 2: Set Requested Completion Date</h4>
                    <div class="mb-3">
                        <label for="requested_completion_date" class="form-label">Requested Completion Date</label>
                        <input type="date" class="form-control" id="requested_completion_date" name="requested_completion_date" required>
                    </div>
                <?php endif; ?>

                <h4><?php echo $is_finance_or_admin ? 'Step 3' : 'Step 2'; ?>: Choose Services</h4>
                <?php if (empty($available_services_raw)): ?>
                    <div class="alert alert-secondary">No services are currently available to select.</div>
                <?php else: ?>
                    <div class="accordion" id="servicesAccordion">
                        <?php foreach ($services_by_category as $category => $services): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading-<?php echo str_replace(' ', '', $category); ?>">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo str_replace(' ', '', $category); ?>">
                                        <?php echo htmlspecialchars($category); ?>
                                    </button>
                                </h2>
                                <div id="collapse-<?php echo str_replace(' ', '', $category); ?>" class="accordion-collapse collapse" data-bs-parent="#servicesAccordion">
                                    <div class="accordion-body">
                                        <div class="list-group">
                                            <?php foreach ($services as $service): ?>
                                                <label class="list-group-item">
                                                    <input class="form-check-input me-1" type="checkbox" name="services[]" value="<?php echo $service['id']; ?>">
                                                    <strong><?php echo htmlspecialchars($service['name']); ?></strong> - $<?php echo htmlspecialchars(number_format($service['price'], 2)); ?>
                                                    <small class="d-block text-muted"><?php echo htmlspecialchars($service['description']); ?></small>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('vehicle_id').addEventListener('change', function() {
    var newVehicleFields = document.getElementById('new_vehicle_fields');
    if (newVehicleFields) {
        if (this.value === 'new_vehicle') {
            newVehicleFields.style.display = 'block';
        } else {
            newVehicleFields.style.display = 'none';
        }
    }
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>


<div class="container">
    <h2 class="mb-4"><?php echo $is_finance_or_admin ? 'Create or Reactivate Service Job' : 'Request a New Detailing Service'; ?></h2>
    <div class="card shadow-sm">
        <div class="card-body">
            <form action="../scripts/request_service_script.php" method="POST">
                <input type="hidden" name="is_finance_request" value="<?php echo $is_finance_or_admin ? '1' : '0'; ?>">

                <h4>Step 1: Select or Add a Vehicle</h4>
                <div class="mb-3">
                    <label for="vehicle_id" class="form-label">Select an Existing Vehicle</label>
                    <select class="form-select" id="vehicle_id" name="vehicle_id">
                        <option value="new_vehicle" selected>-- Add a New Vehicle --</option>
                        <?php foreach ($all_vehicles as $vehicle): ?>
                            <option value="<?php echo $vehicle['id']; ?>">
                                <?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . ($vehicle['stock_number'] ?? $vehicle['license_plate']) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="new_vehicle_fields">
                    <!-- Customer selection for Finance/Admin -->
                    <?php if ($is_finance_or_admin): ?>
                        <div class="mb-3">
                            <label for="customer_id" class="form-label">Assign to Customer</label>
                            <select class="form-select" id="customer_id" name="customer_id">
                                <option value="">-- Select a Customer --</option>
                                <?php foreach ($all_customers as $customer): ?>
                                    <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['username']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <!-- Standard new vehicle fields -->
                    <div class="row">
                        <div class="col-md-6 mb-3"><label for="make" class="form-label">Make</label><input type="text" class="form-control" id="make" name="make"></div>
                        <div class="col-md-6 mb-3"><label for="model" class="form-label">Model</label><input type="text" class="form-control" id="model" name="model"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label for="year" class="form-label">Year</label><input type="number" class="form-control" id="year" name="year"></div>
                        <div class="col-md-4 mb-3"><label for="license_plate" class="form-label">License Plate</label><input type="text" class="form-control" id="license_plate" name="license_plate"></div>
                        <div class="col-md-4 mb-3"><label for="stock_number" class="form-label">Stock Number</label><input type="text" class="form-control" id="stock_number" name="stock_number"></div>
                    </div>
                </div>
                <hr>

                <!-- Requested Completion Date for Finance/Admin -->
                <?php if ($is_finance_or_admin): ?>
                    <h4>Step 2: Set Requested Completion Date</h4>
                    <div class="mb-3">
                        <label for="requested_completion_date" class="form-label">Requested Completion Date</label>
                        <input type="date" class="form-control" id="requested_completion_date" name="requested_completion_date" required>
                    </div>
                <?php endif; ?>

                <h4><?php echo $is_finance_or_admin ? 'Step 3' : 'Step 2'; ?>: Choose Services</h4>
                <!-- ... (Services accordion remains the same) ... -->

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('vehicle_id').addEventListener('change', function() {
    var newVehicleFields = document.getElementById('new_vehicle_fields');
    if (newVehicleFields) {
        if (this.value === 'new_vehicle') {
            newVehicleFields.style.display = 'block';
        } else {
            newVehicleFields.style.display = 'none';
        }
    }
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
