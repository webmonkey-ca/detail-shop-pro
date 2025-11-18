<?php
// scripts/message_script.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$action = $_POST['action'] ?? '';
$sender_id = $_SESSION['user_id'];

$mysqli->begin_transaction();

try {
    switch ($action) {
        case 'new_thread':
            $recipients = $_POST['recipients'];
            $subject = trim($_POST['subject']);
            $body = trim($_POST['body']);
            $vehicle_id = !empty($_POST['vehicle_id']) ? $_POST['vehicle_id'] : null;

            // 1. Create the message thread
            $sql_thread = "INSERT INTO message_threads (subject, vehicle_id) VALUES (?, ?)";
            $stmt_thread = $mysqli->prepare($sql_thread);
            $stmt_thread->bind_param("si", $subject, $vehicle_id);
            $stmt_thread->execute();
            $thread_id = $stmt_thread->insert_id;
            $stmt_thread->close();

            // 2. Add the first message to the thread
            $sql_message = "INSERT INTO messages (thread_id, sender_id, body) VALUES (?, ?, ?)";
            $stmt_message = $mysqli->prepare($sql_message);
            $stmt_message->bind_param("iis", $thread_id, $sender_id, $body);
            $stmt_message->execute();
            $stmt_message->close();

            // 3. Add all recipients (including the sender) to the thread
            $all_participants = array_merge($recipients, [$sender_id]);
            $all_participants = array_unique($all_participants); // Remove duplicates

            $sql_recipient = "INSERT INTO message_recipients (thread_id, user_id, is_read) VALUES (?, ?, ?)";
            $stmt_recipient = $mysqli->prepare($sql_recipient);
            foreach ($all_participants as $user_id) {
                // The sender's message is automatically "read"
                $is_read = ($user_id == $sender_id) ? 1 : 0;
                $stmt_recipient->bind_param("iii", $thread_id, $user_id, $is_read);
                $stmt_recipient->execute();
            }
            $stmt_recipient->close();
            
            // Redirect to the newly created thread
            header("Location: ../public/messages.php?thread_id=" . $thread_id);
            break;

        case 'reply':
            $thread_id = $_POST['thread_id'];
            $body = trim($_POST['body']);

            // 1. Add the new message to the thread
            $sql_reply = "INSERT INTO messages (thread_id, sender_id, body) VALUES (?, ?, ?)";
            $stmt_reply = $mysqli->prepare($sql_reply);
            $stmt_reply->bind_param("iis", $thread_id, $sender_id, $body);
            $stmt_reply->execute();
            $stmt_reply->close();

            // 2. Mark the message as unread for all other recipients in the thread
            $sql_unread = "UPDATE message_recipients SET is_read = 0 WHERE thread_id = ? AND user_id != ?";
            $stmt_unread = $mysqli->prepare($sql_unread);
            $stmt_unread->bind_param("ii", $thread_id, $sender_id);
            $stmt_unread->execute();
            $stmt_unread->close();

            // Redirect back to the same thread
            header("Location: ../public/messages.php?thread_id=" . $thread_id);
            break;
    }

    $mysqli->commit();
    exit();

} catch (Exception $e) {
    $mysqli->rollback();
    // In a real app, log this error
    // error_log($e->getMessage());
    header("Location: ../public/messages.php?error=send_failed");
    exit();
}
