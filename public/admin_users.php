<?php
// public/admin_users.php
include_once __DIR__ . '/../includes/header.php';
require_role('Admin');

// --- Fetch all users and their roles ---
$users_sql = "
    SELECT u.id, u.username, u.email, u.role_id, r.name as role_name 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    ORDER BY u.username ASC
";
$users_result = $mysqli->query($users_sql);
$all_users = $users_result->fetch_all(MYSQLI_ASSOC);

// --- Fetch all roles for the dropdown ---
$roles_sql = "SELECT id, name FROM roles";
$roles_result = $mysqli->query($roles_sql);
$all_roles = $roles_result->fetch_all(MYSQLI_ASSOC);

$current_user_id = $_SESSION['user_id'];
?>

<div class="container">
    <h2 class="mb-4">Manage Users</h2>
    <div class="row">
        <!-- Add User Form Column -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Add New User</h5>
                </div>
                <div class="card-body">
                    <form action="../scripts/user_manager_script.php" method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="role_id" class="form-label">Role</label>
                            <select class="form-select" id="role_id" name="role_id" required>
                                <?php foreach ($all_roles as $role): ?>
                                    <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Add User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- User List Column -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5>Existing Users</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars($user['role_name']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-secondary edit-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editUserModal"
                                                    data-id="<?php echo $user['id']; ?>"
                                                    data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                    data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                    data-roleid="<?php echo $user['role_id']; ?>">
                                                Edit
                                            </button>
                                            <?php if ($user['id'] != $current_user_id): ?>
                                                <a href="../scripts/user_manager_script.php?action=delete&id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Are you sure you want to delete this user? This is irreversible.');">
                                                   Delete
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="../scripts/user_manager_script.php" method="POST">
        <div class="modal-body">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" id="edit-user-id">
            
            <div class="mb-3">
                <label for="edit-username" class="form-label">Username</label>
                <input type="text" class="form-control" id="edit-username" name="username" required>
            </div>
            <div class="mb-3">
                <label for="edit-email" class="form-label">Email</label>
                <input type="email" class="form-control" id="edit-email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="edit-role-id" class="form-label">Role</label>
                <select class="form-select" id="edit-role-id" name="role_id" required>
                    <?php foreach ($all_roles as $role): ?>
                        <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <p class="text-muted small">Note: Password cannot be changed from this screen.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// JavaScript to populate the edit modal with user data
document.addEventListener('DOMContentLoaded', function() {
    var editUserModal = document.getElementById('editUserModal');
    editUserModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget; // Button that triggered the modal
        // Extract info from data-* attributes
        var userId = button.getAttribute('data-id');
        var username = button.getAttribute('data-username');
        var email = button.getAttribute('data-email');
        var roleId = button.getAttribute('data-roleid');

        // Update the modal's content.
        var modalTitle = editUserModal.querySelector('.modal-title');
        var inputUserId = editUserModal.querySelector('#edit-user-id');
        var inputUsername = editUserModal.querySelector('#edit-username');
        var inputEmail = editUserModal.querySelector('#edit-email');
        var selectRole = editUserModal.querySelector('#edit-role-id');

        modalTitle.textContent = 'Edit User: ' + username;
        inputUserId.value = userId;
        inputUsername.value = username;
        inputEmail.value = email;
        selectRole.value = roleId;
    });
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
