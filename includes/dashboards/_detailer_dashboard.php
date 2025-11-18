<?php
// includes/dashboards/_detailer_dashboard.php
require_role('Detailer');

$detailer_id = $_SESSION['user_id'];
$unread_messages = get_unread_message_count();

// --- Fetch jobs assigned to this detailer ---
$sql = "SELECT j.id, j.status, j.priority, v.make, v.model, v.year FROM jobs j JOIN vehicles v ON j.vehicle_id = v.id WHERE j.detailer_id = ? AND j.status NOT IN ('Finished', 'Picked Up', 'Completed') ORDER BY j.priority ASC, j.date_created ASC";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $detailer_id);
$stmt->execute();
$assigned_jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<div class="container">
    <h2 class="mb-4">My Assigned Jobs</h2>

    <!-- Unread Message Notification -->
    <?php if ($unread_messages > 0): ?>
        <div class="alert alert-info d-flex justify-content-between align-items-center mb-4">
            You have <?php echo $unread_messages; ?> unread message(s).
            <a href="messages.php" class="btn btn-primary btn-sm">View Messages</a>
        </div>
    <?php endif; ?>

    <?php if (empty($assigned_jobs)): ?>
        <div class="alert alert-info">You have no active jobs assigned to you.</div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($assigned_jobs as $job): ?>
                <?php
                    // Determine badge color based on status
                    $badge_class = 'bg-secondary'; // Default
                    switch ($job['status']) {
                        case 'Assigned': $badge_class = 'bg-primary'; break;
                        case 'In Progress': $badge_class = 'bg-success'; break;
                        case 'Paused': $badge_class = 'bg-warning text-dark'; break;
                    }
                ?>
                <div class="list-group-item list-group-item-action">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1"><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?> (<?php echo htmlspecialchars($job['year']); ?>)</h5>
                        <small>Priority: <?php echo htmlspecialchars($job['priority']); ?></small>
                    </div>
                    <p class="mb-1">Status: <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($job['status']); ?></span></p>
                    
                    <div class="mt-2">
                        <a href="job_view.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-info">View Details</a>
                        
                        <?php if ($job['status'] == 'Assigned' || $job['status'] == 'Paused'): ?>
                            <a href="../scripts/job_action_script.php?job_id=<?php echo $job['id']; ?>&action=start" class="btn btn-sm btn-success">Start</a>
                        <?php endif; ?>

                        <?php if ($job['status'] == 'In Progress'): ?>
                            <a href="../scripts/job_action_script.php?job_id=<?php echo $job['id']; ?>&action=pause" class="btn btn-sm btn-warning">Pause</a>
                            <a href="../scripts/job_action_script.php?job_id=<?php echo $job['id']; ?>&action=finish" class="btn btn-sm btn-danger">Finish</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
