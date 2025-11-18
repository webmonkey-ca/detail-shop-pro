<?php
// public/my_account.php
include_once __DIR__ . '/../includes/header.php';
require_login();
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h4>My Account Settings</h4>
                </div>
                <div class="card-body">
                    <h5>Change Password</h5>
                    <hr>
                    
                    <!-- Display any success or error messages -->
                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success">Password updated successfully!</div>
                    <?php endif; ?>
                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger">
                            <?php 
                                if ($_GET['error'] == 'mismatch') echo "New passwords do not match.";
                                elseif ($_GET['error'] == 'incorrect') echo "Current password is incorrect.";
                                else echo "An unknown error occurred.";
                            ?>
                        </div>
                    <?php endif; ?>

                    <form action="../scripts/account_script.php" method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_new_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
