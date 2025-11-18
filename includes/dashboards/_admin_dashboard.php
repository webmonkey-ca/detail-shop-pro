<?php
// includes/dashboards/_admin_dashboard.php
require_role('Admin');

// --- Fetch data for the dashboard ---
$unread_messages = get_unread_message_count($mysqli, $_SESSION['user_id']);
$date_approval_jobs = $mysqli->query("SELECT j.id, j.requested_completion_date, v.make, v.model, v.stock_number FROM jobs j JOIN vehicles v ON j.vehicle_id = v.id WHERE j.status = 'Pending Date Approval' ORDER BY j.requested_completion_date ASC")->fetch_all(MYSQLI_ASSOC);
$inspection_jobs = $mysqli->query("SELECT j.id, v.make, v.model, v.year, u.username as detailer_name FROM jobs j JOIN vehicles v ON j.vehicle_id = v.id LEFT JOIN users u ON j.detailer_id = u.id WHERE j.status = 'Pending Inspection' ORDER BY j.date_created ASC")->fetch_all(MYSQLI_ASSOC);
$pickup_jobs = $mysqli->query("SELECT j.id, v.make, v.model, v.year, u.username as customer_name FROM jobs j JOIN vehicles v ON j.vehicle_id = v.id JOIN users u ON j.customer_id = u.id WHERE j.status = 'Ready for Pickup' ORDER BY j.date_created ASC")->fetch_all(MYSQLI_ASSOC);
$all_jobs = $mysqli->query("SELECT j.id, j.status, v.id as vehicle_id, v.make, v.model, v.year, cust.username AS customer_name, det.username AS detailer_name FROM jobs j JOIN vehicles v ON j.vehicle_id = v.id JOIN users cust ON j.customer_id = cust.id LEFT JOIN users det ON j.detailer_id = det.id WHERE j.status IN ('Pending Approval', 'Assigned', 'In Progress', 'Paused') ORDER BY j.date_created DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Admin Dashboard</h2>
        <!-- NEW: AI Helper Button for the Dashboard -->
        <button id="dashboard-ai-btn" class="btn btn-outline-primary"><i class="bi bi-robot"></i> Get AI Summary</button>
    </div>

    <!-- NEW: AI Response Area -->
    <div id="ai-response-area" class="alert alert-secondary" style="display:none;">
        <h6 class="alert-heading">Gemini AI Summary:</h6>
        <div id="ai-response-content"></div>
    </div>

    <!-- Unread Message Notification -->
    <?php if ($unread_messages > 0): ?>
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            You have <?php echo $unread_messages; ?> unread message(s).
            <a href="messages.php" class="btn btn-primary btn-sm">View Messages</a>
        </div>
    <?php endif; ?>

    <!-- Reactivation Requests Queue -->
    <?php if (!empty($date_approval_jobs)): ?>
        <div class="card border-danger mb-4">
            <div class="card-header bg-danger text-white">Reactivation Date Approvals</div>
            <div class="card-body">
                <ul class="list-group">
                    <?php foreach ($date_approval_jobs as $job): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?> (Stock #: <?php echo htmlspecialchars($job['stock_number']); ?>)</strong>
                                <small class="d-block">Requested for: <?php echo htmlspecialchars($job['requested_completion_date']); ?></small>
                            </div>
                            <div>
                                <a href="../scripts/admin_job_action.php?job_id=<?php echo $job['id']; ?>&action=approve_date" class="btn btn-sm btn-success">Approve Date</a>
                                <a href="new_message.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline-secondary">Request Change</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>
    <!-- Workflow Queues -->
    <div class="row">
        <div class="col-md-6">
            <div class="card border-success mb-4">
                <div class="card-header bg-success text-white">Ready for Pickup</div>
                <div class="card-body">
                     <?php if (empty($pickup_jobs)): ?>
                        <p class="text-muted">No vehicles are currently ready for pickup.</p>
                    <?php else: ?>
                        <ul class="list-group">
                            <?php foreach ($pickup_jobs as $job): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?></strong>
                                        <small class="d-block text-muted">Customer: <?php echo htmlspecialchars($job['customer_name']); ?></small>
                                    </div>
                                    <a href="../scripts/admin_job_action.php?job_id=<?php echo $job['id']; ?>&action=mark_completed" class="btn btn-sm btn-primary" onclick="return confirm('Confirm this vehicle has been received by the shop? This will start the detailing process.');">Picked Up</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-warning mb-4">
                <div class="card-header bg-warning text-dark">Pending Inspection</div>
                <div class="card-body">
                    <?php if (empty($inspection_jobs)): ?>
                        <p class="text-muted">No jobs are currently awaiting inspection.</p>
                    <?php else: ?>
                        <ul class="list-group">
                            <?php foreach ($inspection_jobs as $job): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?></strong>
                                        <small class="d-block text-muted">Finished by: <?php echo htmlspecialchars($job['detailer_name']); ?></small>
                                    </div>
                                    <a href="../scripts/admin_job_action.php?job_id=<?php echo $job['id']; ?>&action=approve_inspection" class="btn btn-sm btn-success">Approve</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <hr>
    <!-- Main Job Management Table -->
    <h3 class="mt-4">All Active Jobs</h3>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Job ID</th>
                            <th>Vehicle</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Assigned To</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($all_jobs)): ?>
                            <tr><td colspan="6" class="text-center">No active jobs found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($all_jobs as $job): ?>
                                <tr>
                                    <td><?php echo $job['id']; ?></td>
                                    <td>
                                        <a href="vehicle_details.php?id=<?php echo $job['vehicle_id']; ?>">
                                            <?php echo htmlspecialchars($job['year'] . ' ' . $job['make'] . ' ' . $job['model']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($job['customer_name']); ?></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($job['status']); ?></span></td>
                                    <td><?php echo htmlspecialchars($job['detailer_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <a href="job_assign.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm btn-secondary">Manage Job</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- NEW: JavaScript for the Dashboard AI Helper -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const aiBtn = document.getElementById('dashboard-ai-btn');
    const aiResponseArea = document.getElementById('ai-response-area');
    const aiResponseContent = document.getElementById('ai-response-content');

    aiBtn.addEventListener('click', function() {
        aiResponseArea.style.display = 'block';
        aiResponseContent.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';

        fetch('../scripts/gemini_helper_script.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                context: 'dashboard_admin', 
                action: 'summarize_status' 
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                aiResponseContent.innerText = data.response;
            } else {
                aiResponseContent.innerText = 'Error: Could not get AI response.';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            aiResponseContent.innerText = 'Error: Failed to communicate with the server.';
        });
    });
});
</script>
