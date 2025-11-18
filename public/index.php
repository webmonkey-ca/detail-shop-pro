<?php




// public/index.php

// The header already starts the session and includes db.php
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
                <h2 class="card-title text-center mb-4">Welcome Back</h2>
                
                <!-- Display any login errors -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">
                        <?php 
                            if ($_GET['error'] == 'invalid_credentials') {
                                echo "Invalid email or password.";
                            } else {
                                echo "An unknown error occurred.";
                            }
                        ?>
                    </div>
                <?php endif; ?>

                <form action="../scripts/login_script.php" method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <!-- In a real app, you would add remember me functionality -->
                            <!-- <input type="checkbox" class="form-check-input" id="rememberMe"> -->
                            <!-- <label class="form-check-label" for="rememberMe">Remember me</label> -->
                        </div>
                        <a href="forgot_password.php">Forgot password?</a>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Login</button>
                    </div>
                </form>
                <div class="text-center mt-3">
                    <p>Don't have an account? <a href="register.php">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
