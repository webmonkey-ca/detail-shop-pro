<?php
// public/register.php
include_once __DIR__ . '/../includes/header.php';

// If user is already logged in, redirect them to their dashboard
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit();
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="card-title text-center mb-4">Create an Account</h2>

                <!-- Display registration errors -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">
                        <?php 
                            if ($_GET['error'] == 'password_mismatch') echo "Passwords do not match.";
                            elseif ($_GET['error'] == 'email_exists') echo "An account with that email already exists.";
                            else echo "An error occurred during registration.";
                        ?>
                    </div>
                <?php endif; ?>

                <form action="../scripts/register_script.php" method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Register</button>
                    </div>
                </form>
                 <div class="text-center mt-3">
                    <p>Already have an account? <a href="index.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
