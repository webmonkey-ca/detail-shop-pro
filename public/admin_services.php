<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || !is_admin($_SESSION['user_id'], $mysqli)) {
    header("location: " . BASE_URL . "index.php");
    exit;
}

// Fetch all services to display
$services_sql = "SELECT * FROM services ORDER BY category, name";
$services_result = $mysqli->query($services_sql);

$page_title = "Manage Services";
include_once '../includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4"><?php echo $page_title; ?></h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-plus me-1"></i>
            Add New Service
        </div>
        <div class="card-body">
            <form action="<?php echo BASE_URL; ?>scripts/service_manager_script.php" method="POST">
                <input type="hidden" name="action" value="add">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="name" class="form-label">Service Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="price" class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="category" class="form-label">Category</label>
                        <input type="text" class="form-control" id="category" name="category" placeholder="e.g., Exterior, Interior" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="audience" class="form-label">Visible To</label>
                        <select class="form-select" id="audience" name="audience" required>
                            <option value="Everyone" selected>Everyone</option>
                            <option value="Finance">Finance Only</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Add Service</button>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-concierge-bell me-1"></i>
            Existing Services
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Audience</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($service = $services_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($service['name']); ?></td>
                            <td><?php echo htmlspecialchars($service['category']); ?></td>
                            <td>$<?php echo number_format($service['price'], 2); ?></td>
                            <td><span class="badge <?php echo $service['audience'] == 'Finance' ? 'bg-info' : 'bg-secondary'; ?>"><?php echo htmlspecialchars($service['audience']); ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-warning edit-btn"
                                        data-id="<?php echo $service['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($service['name']); ?>"
                                        data-description="<?php echo htmlspecialchars($service['description']); ?>"
                                        data-price="<?php echo $service['price']; ?>"
                                        data-category="<?php echo htmlspecialchars($service['category']); ?>"
                                        data-audience="<?php echo $service['audience']; ?>"
                                        data-bs-toggle="modal" data-bs-target="#editServiceModal">
                                    Edit
                                </button>
                                <a href="<?php echo BASE_URL; ?>scripts/service_manager_script.php?action=delete&id=<?php echo $service['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this service?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Service Modal -->
<div class="modal fade" id="editServiceModal" tabindex="-1" aria-labelledby="editServiceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editServiceModalLabel">Edit Service</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="<?php echo BASE_URL; ?>scripts/service_manager_script.php" method="POST">
          <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_service_id" name="service_id">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="edit_name" class="form-label">Service Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="edit_price" class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                    </div>
                </div>
                 <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="edit_category" class="form-label">Category</label>
                        <input type="text" class="form-control" id="edit_category" name="category" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="edit_audience" class="form-label">Visible To</label>
                        <select class="form-select" id="edit_audience" name="audience" required>
                            <option value="Everyone">Everyone</option>
                            <option value="Finance">Finance Only</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="edit_description" class="form-label">Description</label>
                    <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php include_once '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var editModal = document.getElementById('editServiceModal');
    editModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        
        // Extract info from data-* attributes
        var id = button.getAttribute('data-id');
        var name = button.getAttribute('data-name');
        var description = button.getAttribute('data-description');
        var price = button.getAttribute('data-price');
        var category = button.getAttribute('data-category');
        var audience = button.getAttribute('data-audience');
        
        // Update the modal's content.
        var modalTitle = editModal.querySelector('.modal-title');
        var serviceIdInput = editModal.querySelector('#edit_service_id');
        var nameInput = editModal.querySelector('#edit_name');
        var descriptionInput = editModal.querySelector('#edit_description');
        var priceInput = editModal.querySelector('#edit_price');
        var categoryInput = editModal.querySelector('#edit_category');
        var audienceSelect = editModal.querySelector('#edit_audience');
        
        modalTitle.textContent = 'Edit Service: ' + name;
        serviceIdInput.value = id;
        nameInput.value = name;
        descriptionInput.value = description;
        priceInput.value = price;
        categoryInput.value = category;
        audienceSelect.value = audience;
    });
});
</script>
