<?php
// includes/dashboards/_customer_dashboard.php
require_role('Customer');

$customer_id = $_SESSION['user_id'];
$unread_messages = get_unread_message_count();

// --- Fetch this customer's ACTIVE jobs ---
$active_jobs_sql = "SELECT v.make, v.model, v.year, v.license_plate, j.status FROM jobs j JOIN vehicles v ON j.vehicle_id = v.id WHERE j.customer_id = ? AND j.status != 'Completed' ORDER BY j.date_created DESC";
$stmt_active = $mysqli->prepare($active_jobs_sql);
$stmt_active->bind_param("i", $customer_id);
$stmt_active->execute();
$active_jobs = $stmt_active->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_active->close();

// --- Fetch this customer's COMPLETED jobs for history ---
$history_sql = "SELECT v.make, v.model, v.year, j.id as job_id, j.date_created FROM jobs j JOIN vehicles v ON j.vehicle_id = v.id WHERE j.customer_id = ? AND j.status = 'Completed' ORDER BY j.date_created DESC";
$stmt_history = $mysqli->prepare($history_sql);
$stmt_history->bind_param("i", $customer_id);
$stmt_history->execute();
$job_history = $stmt_history->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_history->close();
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Dashboard</h2>
        <a href="request_service.php" class="btn btn-primary">Request New Service</a>
    </div>

    <!-- Unread Message Notification -->
    <?php if ($unread_messages > 0): ?>
        <div class="alert alert-info d-flex justify-content-between align-items-center mb-4">
            You have <?php echo $unread_messages; ?> unread message(s).
            <a href="messages.php" class="btn btn-primary btn-sm">View Messages</a>
        </div>
    <?php endif; ?>

    <!-- Active Jobs Section -->
    <h4>Active Jobs</h4>
    <?php if (empty($active_jobs)): ?>
        <div class="alert alert-info">You have no active jobs.</div>
    <?php else: ?>
        <div class="card mb-4">
            <ul class="list-group list-group-flush">
                <?php foreach ($active_jobs as $job): ?>
                    <?php
                        // Determine badge color and text for status
                        $badge_class = 'bg-secondary';
                        $status_text = htmlspecialchars($job['status']);
                        switch ($job['status']) {
                            case 'Pending Approval': $badge_class = 'bg-warning text-dark'; break;
                            case 'Assigned': $badge_class = 'bg-info'; break;
                            case 'In Progress': $badge_class = 'bg-primary'; break;
                            case 'Pending Inspection': $badge_class = 'bg-dark'; break;
                            case 'Ready for Pickup': $badge_class = 'bg-success'; break;
                        }
                    ?>
                    <li class="list-group-item">
                        <h5><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?> (<?php echo htmlspecialchars($job['year']); ?>)</h5>
                        <p>License Plate: <?php echo htmlspecialchars($job['license_plate']); ?></p>
                        <p>Current Status: <span class="badge <?php echo $badge_class; ?>"><?php echo $status_text; ?></span></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Job History Section -->
    <hr>
    <h4 class="mt-4">Job History</h4>
    <?php if (empty($job_history)): ?>
        <div class="alert alert-light">You have no completed job history.</div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($job_history as $job): ?>
                <div class="list-group-item">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1"><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?></h5>
                        <small>Completed on: <?php echo date('Y-m-d', strtotime($job['date_created'])); ?></small>
                    </div>
                    <p class="mb-1">Reference Job #<?php echo $job['job_id']; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
