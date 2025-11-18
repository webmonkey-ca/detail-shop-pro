<?php
// public/suggestion_response.php
include_once __DIR__ . '/../includes/header.php';

$suggestion_id = $_GET['suggestion_id'] ?? 0;
$action = $_GET['action'] ?? '';
$message = '';
$message_type = 'danger';

if ($suggestion_id > 0 && ($action === 'approve' || $action === 'deny')) {
    // Find the specific suggestion
    $sql_find = "
        SELECT ss.job_id, ss.service_id, ss.suggester_id, s.name as service_name
        FROM suggested_services ss
        JOIN services s ON ss.service_id = s.id
        WHERE ss.id = ? AND ss.status = 'pending'
    ";
    $stmt_find = $mysqli->prepare($sql_find);
    $stmt_find->bind_param("i", $suggestion_id);
    $stmt_find->execute();
    $suggestion = $stmt_find->get_result()->fetch_assoc();
    $stmt_find->close();

    if ($suggestion) {
        $mysqli->begin_transaction();
        try {
            $new_status = ($action === 'approve') ? 'approved' : 'denied';
            $job_id = $suggestion['job_id'];
            $suggester_id = $suggestion['suggester_id'];
            $service_name = $suggestion['service_name'];

            // Update the status of this specific suggestion
            $sql_update = "UPDATE suggested_services SET status = ? WHERE id = ?";
            $stmt_update = $mysqli->prepare($sql_update);
            $stmt_update->bind_param("si", $new_status, $suggestion_id);
            $stmt_update->execute();
            $stmt_update->close();

            if ($new_status === 'approved') {
                // If approved, add the service to the actual job
                $sql_add = "INSERT INTO job_services (job_id, service_id) VALUES (?, ?)";
                $stmt_add = $mysqli->prepare($sql_add);
                $stmt_add->bind_param("ii", $job_id, $suggestion['service_id']);
                $stmt_add->execute();
                $stmt_add->close();
            }

            // Notify the admin/manager who made the suggestion
            $job_info = $mysqli->query("SELECT customer_id FROM jobs WHERE id = {$job_id}")->fetch_assoc();
            $customer_id_from_job = $job_info['customer_id'];
            
            $notification_subject = "Response for Job #{$job_id}";
            $notification_body = "The customer has {$new_status} the suggested service: '{$service_name}'.";
            
            $sql_thread = "INSERT INTO message_threads (subject) VALUES (?)";
            $stmt_thread = $mysqli->prepare($sql_thread);
            $stmt_thread->bind_param("s", $notification_subject);
            $stmt_thread->execute();
            $thread_id = $stmt_thread->insert_id;
            $stmt_thread->close();

            $sql_msg = "INSERT INTO messages (thread_id, sender_id, body) VALUES (?, ?, ?)";
            $stmt_msg = $mysqli->prepare($sql_msg);
            $stmt_msg->bind_param("iis", $thread_id, $customer_id_from_job, $notification_body);
            $stmt_msg->execute();
            $stmt_msg->close();

            $mysqli->query("INSERT INTO message_recipients (thread_id, user_id, is_read) VALUES ({$thread_id}, {$suggester_id}, 0)");

            $mysqli->commit();
            $message = "Thank you! Your response for '{$service_name}' has been recorded.";
            $message_type = 'success';

        } catch (Exception $e) {
            $mysqli->rollback();
            $message = "Database Error: " . $e->getMessage();
        }
    } else {
        $message = "This suggestion is invalid or has already been addressed.";
    }
} else {
    $message = "Invalid request.";
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                    <!-- Redirect back to the list of remaining suggestions -->
                    <a href="display_email_links.php?job_id=<?php echo $job_id ?? 0; ?>" class="btn btn-primary">Back to Suggestions</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
