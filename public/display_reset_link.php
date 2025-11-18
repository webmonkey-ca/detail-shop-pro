<?php
// public/display_reset_link.php
include_once __DIR__ . '/../includes/header.php';

// Get the reset link from the URL parameter
$reset_link = isset($_GET['link']) ? urldecode($_GET['link']) : '';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h2 class="card-title">Password Reset Link</h2>
                <div class="alert alert-info">
                    <strong>For Testing Purposes Only:</strong> In a real application, this link would be sent to the user's email address.
                </div>
                <p>Please click the link below to reset your password:</p>
                <?php if (!empty($reset_link)): ?>
                    <a href="<?php echo htmlspecialchars($reset_link); ?>" class="btn btn-primary"><?php echo htmlspecialchars($reset_link); ?></a>
                <?php else: ?>
                    <p class="text-danger">No reset link was provided.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
