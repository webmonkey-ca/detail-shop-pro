<?php
// scripts/gemini_helper_script.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

header('Content-Type: application/json');

// Get the request data from the frontend
$request_data = json_decode(file_get_contents('php://input'), true);
$context = $request_data['context'] ?? ''; // e.g., 'messages', 'dashboard'
$action = $request_data['action'] ?? '';   // e.g., 'summarize', 'suggest_reply'
$data_id = $request_data['id'] ?? 0;        // e.g., a thread_id or a user_id

$prompt = "";
$ai_response = "Invalid request or context.";
$success = false;

// --- Main Logic Switch ---
switch ($context) {
    case 'messages':
        if ($data_id > 0 && !empty($action)) {
            // Fetch message history for the given thread ID
            $messages_sql = "SELECT u.username as sender_name, m.body FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.thread_id = ? ORDER BY m.sent_at ASC";
            $stmt = $mysqli->prepare($messages_sql);
            $stmt->bind_param("i", $data_id);
            $stmt->execute();
            $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $conversation_history = "";
            foreach ($messages as $message) {
                $conversation_history .= $message['sender_name'] . ": " . $message['body'] . "\n\n";
            }

            if ($action === 'summarize') {
                $prompt = "Please provide a concise, one-sentence summary of the following conversation:\n\n" . $conversation_history;
            } elseif ($action === 'suggest_reply') {
                $prompt = "Based on the following conversation, suggest a professional and friendly reply from the perspective of the shop. Keep it brief.\n\n" . $conversation_history;
            }
        }
        break;

    case 'dashboard_admin':
        // NEW: AI functionality for the Admin Dashboard
        if ($action === 'summarize_status') {
            // Fetch current shop status data
            $pending_inspection_count = $mysqli->query("SELECT COUNT(*) as count FROM jobs WHERE status = 'Pending Inspection'")->fetch_assoc()['count'];
            $pending_approval_count = $mysqli->query("SELECT COUNT(*) as count FROM jobs WHERE status = 'Pending Approval'")->fetch_assoc()['count'];
            
            $shop_data = "Current Shop Status:\n"
                       . "- Jobs Pending Inspection: {$pending_inspection_count}\n"
                       . "- Jobs Pending Approval: {$pending_approval_count}\n";

            $prompt = "You are an assistant for a detail shop manager. Based on the following data, provide a brief, actionable summary of the current shop status. Highlight any potential bottlenecks.\n\n" . $shop_data;
        }
        break;
    
    // You can add more cases here for 'reports', 'schedule', etc.
}


// --- API Call Section ---
if (!empty($prompt)) {
    // This is where you would call the real Gemini API with the generated prompt.
    // For now, we will continue to simulate the response.

    // SIMULATED RESPONSE:
    $simulated_response = "This is a simulated AI response for the context '{$context}' and action '{$action}'. In a live environment, this text would come from the Gemini API.";
    
    // Simulate a delay
    sleep(1);

    $ai_response = $simulated_response;
    $success = true;
}

// --- Return JSON response ---
echo json_encode(['success' => $success, 'response' => $ai_response]);
exit();
?>
