<?php
// public/forgot_password.php
include_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="card-title text-center mb-4">Reset Password</h2>
                <p class="text-center text-muted">Enter your email address and we will send you a link to reset your password.</p>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">
                        If an account with that email exists, a password reset link has been sent.
                    </div>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">
                        An error occurred. Please try again.
                    </div>
                <?php endif; ?>

                <form action="../scripts/forgot_password_script.php" method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Send Reset Link</button>
                    </div>
                </form>
                <div class="text-center mt-3">
                    <a href="index.php">Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
