<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$departments = [];
$error_message = "";

// --- 1. Query to Fetch Departments and Associated Item Count ---
$sql_fetch = "
    SELECT 
        d.dept_id, 
        d.dept_name, 
        d.officer_in_charge, 
        COUNT(i.item_id) AS item_count
    FROM departments d
    LEFT JOIN inventory i ON d.dept_id = i.dept_id
    GROUP BY d.dept_id, d.dept_name, d.officer_in_charge
    ORDER BY d.dept_name ASC
";

try {
    $stmt = $pdo->query($sql_fetch);
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database Error: Could not retrieve department list.";
    error_log("Department Fetch Error: " . $e->getMessage());
}

unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Departments - Inventory System</title>
    <!-- Bootstrap 4 and Font Awesome for professional UI/UX -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 16px sans-serif; background-color: #f8f9fa; }
        .main-container { width: 90%; max-width: 1200px; padding: 20px; margin: 30px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
        .table-responsive { overflow-x: auto; }
        .item-count-badge { font-size: 0.9em; font-weight: bold; }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
            <h2 class="mb-0"><i class="fas fa-map-marked-alt"></i> Department & Location Management</h2>
            <a href="add_department.php" class="btn btn-success"><i class="fas fa-plus"></i> Add New Department</a>
        </div>
        
        <?php 
        if(!empty($error_message)){
            echo '<div class="alert alert-danger" role="alert">' . $error_message . '</div>';
        }
        // Check for success/error messages from redirect (e.g., after deletion)
        if(isset($_SESSION['flash_message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['flash_message']; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <?php 
            // Clear the session flash message after displaying
            unset($_SESSION['flash_message']);
            unset($_SESSION['flash_type']);
        endif; 
        ?>

        <?php if (empty($departments)): ?>
            <div class="alert alert-info text-center mt-3">
                No departments have been registered yet. Click "Add New Department" to begin.
            </div>
        <?php else: ?>
            <p class="text-muted">Showing **<?php echo count($departments); ?>** registered departments/locations.</p>
            <div class="table-responsive shadow-sm bg-white p-3 rounded">
                <table class="table table-striped table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th>ID</th>
                            <th>Department / Location Name</th>
                            <th>Officer in Charge</th>
                            <th>Associated Items</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dept): ?>
                        <tr>
                            <td><?php echo $dept['dept_id']; ?></td>
                            <td><?php echo htmlspecialchars($dept['dept_name']); ?></td>
                            <td><?php echo htmlspecialchars($dept['officer_in_charge']); ?></td>
                            <td>
                                <?php 
                                $count = (int)$dept['item_count'];
                                $badge_class = $count > 0 ? 'badge-primary' : 'badge-secondary';
                                ?>
                                <span class="badge <?php echo $badge_class; ?> item-count-badge">
                                    <?php echo $count; ?>
                                </span>
                            </td>
                            <td>
                                <!-- Edit Link (Future File) -->
                                <a href="edit_department.php?id=<?php echo $dept['dept_id']; ?>" class="btn btn-sm btn-outline-info" title="Edit Department"><i class="fas fa-edit"></i> Edit</a>
                                
                                <!-- Delete Button (Triggers Modal for Confirmation) -->
                                <button type="button" 
                                    class="btn btn-sm btn-outline-danger ml-1" 
                                    data-toggle="modal" 
                                    data-target="#deleteModal"
                                    data-dept-id="<?php echo $dept['dept_id']; ?>"
                                    data-dept-name="<?php echo htmlspecialchars($dept['dept_name']); ?>"
                                    data-item-count="<?php echo $count; ?>"
                                    title="Delete Department">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <a href="dashboard.php" class="btn btn-secondary mt-4"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <!-- --- Delete Confirmation Modal --- -->
    <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title text-danger" id="deleteModalLabel"><i class="fas fa-exclamation-triangle"></i> Confirm Department Deletion</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          </div>
          <div class="modal-body">
            <p>Are you sure you want to permanently delete the department: <strong id="modalDeptName"></strong>?</p>
            <div id="modalWarning" class="alert alert-warning d-none">
                <strong>WARNING:</strong> This department has <strong id="modalItemCount"></strong> associated inventory items. If you delete this department, these items will lose their location reference, which may cause database issues or data loss depending on foreign key constraints.
            </div>
            <p class="text-danger">This action cannot be undone.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <!-- Form to handle deletion (will point to delete_department.php) -->
            <form id="deleteForm" method="POST" action="delete_department.php" style="display:inline;">
                <input type="hidden" name="dept_id" id="modalDeptId">
                <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Delete Department</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
    // JavaScript to populate the modal with correct data before showing it
    $('#deleteModal').on('show.bs.modal', function (event) {
      const button = $(event.relatedTarget); // Button that triggered the modal
      const deptId = button.data('dept-id');
      const deptName = button.data('dept-name');
      const itemCount = button.data('item-count');
      
      const modal = $(this);
      
      // Update modal text fields
      modal.find('#modalDeptName').text(deptName);
      modal.find('#modalItemCount').text(itemCount);
      modal.find('#modalDeptId').val(deptId);
      
      // Show warning if items are associated
      const warningDiv = modal.find('#modalWarning');
      if (itemCount > 0) {
          warningDiv.removeClass('d-none');
      } else {
          warningDiv.addClass('d-none');
      }
    });
    </script>
</body>
</html>