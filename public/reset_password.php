<?php
// public/reset_password.php
include_once __DIR__ . '/../includes/header.php';

// Get token from URL and validate it
$token = $_GET['token'] ?? '';
$is_token_valid = false;
$error_message = '';

if (empty($token)) {
    $error_message = "No reset token provided.";
} else {
    $token_hash = hash('sha256', $token);
    $sql = "SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()";
    
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("s", $token_hash);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows == 1) {
            $is_token_valid = true;
        } else {
            $error_message = "This password reset link is invalid or has expired.";
        }
        $stmt->close();
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="card-title text-center mb-4">Set New Password</h2>

                <?php if ($is_token_valid): ?>
                    <form action="../scripts/reset_password_script.php" method="POST">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                        <div class="mb-3">
                            <label for="password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Update Password</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <a href="forgot_password.php">Request a new link</a>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
