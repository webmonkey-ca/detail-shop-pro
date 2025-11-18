<?php
// scripts/suggest_service_script.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('Admin');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $job_id = $_POST['job_id'];
    $customer_id = $_POST['customer_id'];
    $suggester_id = $_SESSION['user_id'];
    $suggested_services_ids = $_POST['suggested_services'] ?? [];

    if (empty($suggested_services_ids)) {
        header("Location: ../public/job_assign.php?job_id={$job_id}&error=no_suggestion");
        exit();
    }

    $mysqli->begin_transaction();
    try {
        // Insert each suggested service. The token is no longer needed here.
        $sql_suggest = "INSERT INTO suggested_services (job_id, service_id, suggester_id) VALUES (?, ?, ?)";
        $stmt_suggest = $mysqli->prepare($sql_suggest);
        foreach ($suggested_services_ids as $service_id) {
            $stmt_suggest->bind_param("iii", $job_id, $service_id, $suggester_id);
            $stmt_suggest->execute();
        }
        $stmt_suggest->close();
        
        // Create a link to the page where the customer can respond.
        $response_link = BASE_URL . "display_email_links.php?job_id=" . $job_id;

        // Create a new message thread for the customer.
        $subject = "New Service Suggestions for Job #{$job_id}";
        $message_body = "We have some recommended services for your vehicle. Please review and respond by clicking the link below:\n\n"
                      . $response_link;

        $sql_thread = "INSERT INTO message_threads (subject, vehicle_id) SELECT '{$subject}', vehicle_id FROM jobs WHERE id = {$job_id}";
        $mysqli->query($sql_thread);
        $thread_id = $mysqli->insert_id;

        $sql_msg = "INSERT INTO messages (thread_id, sender_id, body) VALUES (?, ?, ?)";
        $stmt_msg = $mysqli->prepare($sql_msg);
        $stmt_msg->bind_param("iis", $thread_id, $suggester_id, $message_body);
        $stmt_msg->execute();
        $stmt_msg->close();

        // Add both customer and suggester to the thread
        $mysqli->query("INSERT INTO message_recipients (thread_id, user_id, is_read) VALUES ({$thread_id}, {$customer_id}, 0)");
        $mysqli->query("INSERT INTO message_recipients (thread_id, user_id, is_read) VALUES ({$thread_id}, {$suggester_id}, 1)");

        // SIMULATE SENDING EMAIL by redirecting the admin to the customer's response page.
        $mysqli->commit();
        header("Location: " . $response_link);
        exit();

    } catch (Exception $e) {
        $mysqli->rollback();
        // For debugging: die("Error: " . $e->getMessage());
        header("Location: ../public/job_assign.php?job_id={$job_id}&error=dberror");
        exit();
    }
}
?>
