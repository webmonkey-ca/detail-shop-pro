<?php
// public/reports.php
include_once __DIR__ . '/../includes/header.php';
require_role('Admin');

// --- Handle Filters ---
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$selected_customer_id = $_GET['customer_id'] ?? '';
$end_date_for_query = $end_date . ' 23:59:59';
$customers = $mysqli->query("SELECT id, username FROM users WHERE role_id = (SELECT id FROM roles WHERE name = 'Customer') ORDER BY username ASC")->fetch_all(MYSQLI_ASSOC);

// --- Build base queries and params ---
$base_where = " WHERE j.date_created BETWEEN ? AND ?";
$params = [$start_date, $end_date_for_query];
$types = "ss";
if (!empty($selected_customer_id)) {
    $base_where .= " AND j.customer_id = ?";
    $params[] = $selected_customer_id;
    $types .= "i";
}

// --- Report 1: Service Popularity ---
$service_popularity_sql = "SELECT s.name, COUNT(js.service_id) as times_requested FROM job_services js JOIN services s ON js.service_id = s.id JOIN jobs j ON js.job_id = j.id " . $base_where . " GROUP BY js.service_id ORDER BY times_requested DESC";
$stmt1 = $mysqli->prepare($service_popularity_sql);
$stmt1->bind_param($types, ...$params);
$stmt1->execute();
$service_popularity = $stmt1->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt1->close();

// --- Report 2: Financial Report ---
$financial_sql = "SELECT SUM(s.price) as total_revenue FROM job_services js JOIN services s ON js.service_id = s.id JOIN jobs j ON js.job_id = j.id " . $base_where . " AND j.status = 'Completed'";
$stmt2 = $mysqli->prepare($financial_sql);
$stmt2->bind_param($types, ...$params);
$stmt2->execute();
$total_revenue = $stmt2->get_result()->fetch_assoc()['total_revenue'] ?? 0;
$stmt2->close();

// --- Report 3: Detailer Performance ---
$detailer_sql = "SELECT u.username, COUNT(j.id) as jobs_completed, AVG(TIMESTAMPDIFF(MINUTE, start_time.timestamp, end_time.timestamp)) as avg_minutes_per_job FROM jobs j JOIN users u ON j.detailer_id = u.id LEFT JOIN job_timestamps start_time ON j.id = start_time.job_id AND start_time.status = 'In Progress' LEFT JOIN job_timestamps end_time ON j.id = end_time.job_id AND end_time.status = 'Pending Inspection'" . $base_where . " AND j.status = 'Completed' GROUP BY j.detailer_id ORDER BY jobs_completed DESC";
$stmt3 = $mysqli->prepare($detailer_sql);
$stmt3->bind_param($types, ...$params);
$stmt3->execute();
$detailer_performance = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt3->close();

// --- Report 4: Vehicle Turnaround Time ---
$turnaround_sql = "
    SELECT
        v.make, v.model, v.stock_number,
        TIMESTAMPDIFF(HOUR, j.date_created, completed_time.timestamp) as total_hours
    FROM jobs j
    JOIN vehicles v ON j.vehicle_id = v.id
    JOIN job_timestamps completed_time ON j.id = completed_time.job_id AND completed_time.status = 'Completed'
    " . $base_where . " AND j.status = 'Completed'
    ORDER BY total_hours DESC
";
$stmt4 = $mysqli->prepare($turnaround_sql);
$stmt4->bind_param($types, ...$params);
$stmt4->execute();
$turnaround_times = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt4->close();

?>
<div class="container">
    <h2 class="mb-4">Advanced Shop Reports</h2>
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="reports.php" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <label for="start_date" class="form-label">From:</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label">To:</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4">
                    <label for="customer_id" class="form-label">Customer:</label>
                    <select class="form-select" id="customer_id" name="customer_id">
                        <option value="">All Customers</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>" <?php echo ($selected_customer_id == $customer['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($customer['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>
    <!-- Financial and Service Charts -->
    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header">Total Revenue</div>
                <div class="card-body text-center">
                    <h3 class="display-4 text-success">$<?php echo number_format($total_revenue, 2); ?></h3>
                    <p class="text-muted">For selected filters</p>
                </div>
            </div>
        </div>
        <div class="col-lg-8 mb-4">
            <div class="card h-100">
                <div class="card-header">Service Popularity</div>
                <div class="card-body">
                    <canvas id="servicePopularityChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <!-- Detailer Performance Table -->
    <div class="card mb-4">
        <div class="card-header">Detailer Performance</div>
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Detailer</th>
                        <th>Jobs Completed</th>
                        <th>Avg. Time per Job (Minutes)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detailer_performance as $detailer): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($detailer['username']); ?></td>
                            <td><?php echo $detailer['jobs_completed']; ?></td>
                            <td><?php echo number_format($detailer['avg_minutes_per_job'], 1); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Turnaround Time Report Table -->
    <div class="card">
        <div class="card-header">Total Vehicle Turnaround Time</div>
        <div class="card-body">
            <p class="text-muted small">Shows the total time from when a job was created until it was marked as 'Completed'.</p>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Stock #</th>
                        <th>Total Time (Hours)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($turnaround_times as $vehicle): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></td>
                            <td><?php echo htmlspecialchars($vehicle['stock_number']); ?></td>
                            <td><?php echo number_format($vehicle['total_hours'], 1); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Service Popularity Chart ---
    const serviceCtx = document.getElementById('servicePopularityChart').getContext('2d');
    const serviceData = <?php echo json_encode($service_popularity); ?>;
    
    new Chart(serviceCtx, {
        type: 'bar',
        data: {
            labels: serviceData.map(row => row.name),
            datasets: [{
                label: 'Times Requested',
                data: serviceData.map(row => row.times_requested),
                backgroundColor: 'rgba(0, 123, 255, 0.5)',
                borderColor: 'rgba(0, 123, 255, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
