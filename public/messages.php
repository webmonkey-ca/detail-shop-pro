<?php
// public/messages.php
include_once __DIR__ . '/../includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];
$selected_thread_id = $_GET['thread_id'] ?? null;

// --- Fetch all message threads for the current user ---
$threads_sql = "
    SELECT 
        t.id, t.subject,
        (SELECT u.username FROM users u JOIN messages m ON u.id = m.sender_id WHERE m.thread_id = t.id ORDER BY m.sent_at DESC LIMIT 1) as last_sender,
        (SELECT m.sent_at FROM messages m WHERE m.thread_id = t.id ORDER BY m.sent_at DESC LIMIT 1) as last_message_time,
        r.is_read
    FROM message_threads t
    JOIN message_recipients r ON t.id = r.thread_id
    WHERE r.user_id = ?
    ORDER BY last_message_time DESC
";
$stmt_threads = $mysqli->prepare($threads_sql);
$stmt_threads->bind_param("i", $user_id);
$stmt_threads->execute();
$all_threads = $stmt_threads->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_threads->close();

// --- Separate threads into unread and read, and group read by sender ---
$unread_threads = [];
$read_threads_by_sender = [];
foreach ($all_threads as $thread) {
    if (!$thread['is_read']) {
        $unread_threads[] = $thread;
    } else {
        $read_threads_by_sender[$thread['last_sender']][] = $thread;
    }
}

// --- If a thread is selected, fetch its messages and mark as read ---
$messages = [];
$thread_subject = "Select a conversation";
if ($selected_thread_id) {
    // Mark as read
    $mysqli->query("UPDATE message_recipients SET is_read = 1 WHERE thread_id = $selected_thread_id AND user_id = $user_id");

    // Fetch messages
    $messages_sql = "
        SELECT m.body, m.sent_at, u.username as sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.thread_id = ?
        ORDER BY m.sent_at ASC
    ";
    $stmt_messages = $mysqli->prepare($messages_sql);
    $stmt_messages->bind_param("i", $selected_thread_id);
    $stmt_messages->execute();
    $messages = $stmt_messages->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_messages->close();
    
    // Get subject for display
    $thread_subject = $mysqli->query("SELECT subject FROM message_threads WHERE id = $selected_thread_id")->fetch_assoc()['subject'];
}
?>

<div class="container-fluid">
    <div class="row">
        <!-- Threads List (Inbox) -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    Conversations
                    <a href="new_message.php" class="btn btn-primary btn-sm">New Message</a>
                </div>
                <div class="card-body p-0">
                    <!-- Unread Section -->
                    <div class="p-2 border-bottom">
                        <h6 class="text-muted">Unread</h6>
                        <div class="list-group list-group-flush">
                            <?php if (empty($unread_threads)): ?>
                                <p class="text-muted p-2 small">No unread messages.</p>
                            <?php else: ?>
                                <?php foreach ($unread_threads as $thread): ?>
                                    <a href="messages.php?thread_id=<?php echo $thread['id']; ?>" 
                                       class="list-group-item list-group-item-action fw-bold <?php echo ($selected_thread_id == $thread['id']) ? 'active' : ''; ?>">
                                        <?php echo htmlspecialchars($thread['subject']); ?>
                                        <small class="d-block text-muted">From: <?php echo htmlspecialchars($thread['last_sender']); ?></small>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- Read Section (Accordion) -->
                    <div class="p-2">
                        <h6 class="text-muted">Read</h6>
                        <div class="accordion accordion-flush" id="readMessagesAccordion">
                            <?php foreach ($read_threads_by_sender as $sender => $threads): ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo md5($sender); ?>">
                                            From: <?php echo htmlspecialchars($sender); ?> (<?php echo count($threads); ?>)
                                        </button>
                                    </h2>
                                    <div id="collapse-<?php echo md5($sender); ?>" class="accordion-collapse collapse" data-bs-parent="#readMessagesAccordion">
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($threads as $thread): ?>
                                                <a href="messages.php?thread_id=<?php echo $thread['id']; ?>" class="list-group-item list-group-item-action <?php echo ($selected_thread_id == $thread['id']) ? 'active' : ''; ?>">
                                                    <?php echo htmlspecialchars($thread['subject']); ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message View -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5><?php echo htmlspecialchars($thread_subject); ?></h5>
                </div>
                <div class="card-body" style="height: 50vh; overflow-y: auto;">
                    <?php foreach ($messages as $message): ?>
                        <div class="mb-3">
                            <strong><?php echo htmlspecialchars($message['sender_name']); ?></strong> <small class="text-muted"><?php echo date('M d, H:i', strtotime($message['sent_at'])); ?></small>
                            <div class="p-2 bg-light rounded">
                                <?php echo nl2br(htmlspecialchars($message['body'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($selected_thread_id): ?>
                <div class="card-footer">
                    <form action="../scripts/message_script.php" method="POST">
                        <input type="hidden" name="action" value="reply">
                        <input type="hidden" name="thread_id" value="<?php echo $selected_thread_id; ?>">
                        <div class="input-group">
                            <textarea name="body" class="form-control" placeholder="Type your reply..." rows="2" required></textarea>
                            <button class="btn btn-primary" type="submit">Send</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
