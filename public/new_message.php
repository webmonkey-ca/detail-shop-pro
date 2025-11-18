<?php
// public/new_message.php
include_once __DIR__ . '/../includes/header.php';
require_login();

$user_id = $_SESSION['user_id'];

// --- Fetch all users to populate the recipients list (excluding the current user) ---
$users_sql = "SELECT id, username, (SELECT name FROM roles WHERE id = role_id) as role_name FROM users WHERE id != ? ORDER BY username ASC";
$stmt_users = $mysqli->prepare($users_sql);
$stmt_users->bind_param("i", $user_id);
$stmt_users->execute();
$all_users = $stmt_users->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_users->close();

// --- Fetch all vehicles with a stock number ---
$vehicles_sql = "SELECT id, make, model, stock_number FROM vehicles WHERE stock_number IS NOT NULL AND stock_number != '' ORDER BY stock_number ASC";
$all_vehicles = $mysqli->query($vehicles_sql)->fetch_all(MYSQLI_ASSOC);
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>Compose New Message</h4>
                </div>
                <div class="card-body">
                    <form action="../scripts/message_script.php" method="POST">
                        <input type="hidden" name="action" value="new_thread">

                        <!-- Recipients -->
                        <div class="mb-3">
                            <label for="recipients" class="form-label">To:</label>
                            <select name="recipients[]" id="recipients" class="form-select" multiple required>
                                <?php foreach ($all_users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['username'] . ' (' . $user['role_name'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple people.</small>
                        </div>

                        <!-- Subject -->
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject:</label>
                            <input type="text" name="subject" id="subject" class="form-control" required>
                        </div>

                        <!-- Link to Vehicle -->
                        <div class="mb-3">
                            <label for="vehicle_id" class="form-label">Link to Vehicle (Optional):</label>
                            <select name="vehicle_id" id="vehicle_id" class="form-select">
                                <option value="">-- None --</option>
                                <?php foreach ($all_vehicles as $vehicle): ?>
                                    <option value="<?php echo $vehicle['id']; ?>">
                                        <?php echo htmlspecialchars($vehicle['stock_number'] . ' - ' . $vehicle['make'] . ' ' . $vehicle['model']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Message Body -->
                        <div class="mb-3">
                            <label for="body" class="form-label">Message:</label>
                            <textarea name="body" id="body" class="form-control" rows="6" required></textarea>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
