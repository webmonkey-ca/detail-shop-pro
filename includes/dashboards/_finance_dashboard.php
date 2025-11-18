<?php
// includes/dashboards/_finance_dashboard.php
require_role('Finance');

$unread_messages = get_unread_message_count($mysqli, $_SESSION['user_id']);
// --- Fetch all reactivated jobs for the table ---
$reactivated_jobs_sql = "
    SELECT 
        j.id, j.status, j.requested_completion_date,
        v.id as vehicle_id, v.make, v.model, v.year, v.stock_number,
        u.username as customer_name -- Get the customer's name as the 'booker'
    FROM jobs j
    JOIN vehicles v ON j.vehicle_id = v.id
    JOIN users u ON j.customer_id = u.id -- Join with users to get the customer name
    WHERE j.is_reactivated = 1
    ORDER BY j.date_created DESC
";
$reactivated_jobs = $mysqli->query($reactivated_jobs_sql)->fetch_all(MYSQLI_ASSOC);

?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Finance Dashboard</h2>
        <a href="request_service.php?reactivate=true" class="btn btn-primary">Reactivate a Vehicle</a>
    </div>

    <!-- Unread Message Notification -->
    <?php if ($unread_messages > 0): ?>
        <div class="alert alert-info d-flex justify-content-between align-items-center mb-4">
            You have <?php echo $unread_messages; ?> unread message(s).
            <a href="messages.php" class="btn btn-primary btn-sm">View Messages</a>
        </div>
    <?php endif; ?>

    <!-- Reactivated Jobs Table -->
    <h4>Reactivated Vehicle Status</h4>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Stock #</th>
                            <th>Vehicle</th>
                            <th>Booked By</th>
                            <th>Requested Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reactivated_jobs)): ?>
                            <tr><td colspan="5" class="text-center">No vehicles have been reactivated.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reactivated_jobs as $job): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($job['stock_number']); ?></td>
                                    <td><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?></td>
                                    <td><?php echo htmlspecialchars($job['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($job['requested_completion_date']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($job['status']); ?></span>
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

<?php include_once __DIR__ . '/../footer.php'; ?>
