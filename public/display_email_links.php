<?php
// public/display_email_links.php
include_once __DIR__ . '/../includes/header.php';
// This page can be viewed by anyone with the correct link, so no role check is needed.

// Get the Job ID from the URL parameter. This is the new method.
$job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;
$pending_suggestions = [];

if ($job_id > 0) {
    // Fetch all pending suggestions for this specific job
    $sql = "
        SELECT ss.id as suggestion_id, s.name, s.price
        FROM suggested_services ss
        JOIN services s ON ss.service_id = s.id
        WHERE ss.job_id = ? AND ss.status = 'pending'
    ";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $job_id);
    $stmt->execute();
    $pending_suggestions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h4 class="card-title">Respond to Suggested Services</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>For Testing Purposes Only:</strong> In a real application, this page would be accessed via a secure link sent to the customer's email.
                    </div>

                    <?php if (!empty($pending_suggestions)): ?>
                        <h5>Suggested Services:</h5>
                        <p>Please approve or deny each of the following suggested services for your vehicle.</p>
                        <ul class="list-group">
                            <?php foreach ($pending_suggestions as $suggestion): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($suggestion['name']); ?></strong>
                                        <small class="d-block text-muted">$<?php echo number_format($suggestion['price'], 2); ?></small>
                                    </div>
                                    <div>
                                        <a href="suggestion_response.php?suggestion_id=<?php echo $suggestion['suggestion_id']; ?>&action=approve" class="btn btn-sm btn-success">Approve</a>
                                        <a href="suggestion_response.php?suggestion_id=<?php echo $suggestion['suggestion_id']; ?>&action=deny" class="btn btn-sm btn-danger">Deny</a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            There are no pending suggestions for this job, or they have already been addressed.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
