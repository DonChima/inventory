<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

// CORRECTION 1: Changed check from $_SESSION["dept_id"] to $_SESSION["user_id"] 
// for the Super Admin check, using null coalescing (?? 0) to prevent warnings.
$is_admin = (($_SESSION["user_id"] ?? 0) == 1); 

$message = $message_type = "";
$dept_name = $dept_name_err = "";

// --- Pagination Setup ---
$limit = 8; // Number of departments per page
$page = (isset($_GET['page']) && is_numeric($_GET['page'])) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// --- Helper function for input validation ---
function validate_dept_name($pdo, $name, $exclude_id = null) {
    global $dept_name_err;
    $dept_name_err = "";

    if (empty(trim($name))) {
        return "Please enter a department name.";
    } elseif (strlen(trim($name)) > 100) {
        return "Department name must be 100 characters or less.";
    } else {
        // CORRECTION 2: Changed column name 'name' to 'dept_name' in SQL
        $sql = "SELECT dept_id FROM departments WHERE dept_name = :dept_name";
        if ($exclude_id !== null) {
            $sql .= " AND dept_id != :exclude_id";
        }
        
        if ($stmt = $pdo->prepare($sql)) {
            // CORRECTION 3: Changed bind parameter ':name' to ':dept_name'
            $stmt->bindParam(":dept_name", $param_name, PDO::PARAM_STR);
            $param_name = trim($name);
            
            if ($exclude_id !== null) {
                $stmt->bindParam(":exclude_id", $exclude_id, PDO::PARAM_INT);
            }

            if ($stmt->execute()) {
                if ($stmt->rowCount() > 0) {
                    $dept_name_err = "This department name already exists.";
                }
            } else {
                return "Database error during name check.";
            }
            unset($stmt);
        }
    }
    return $dept_name_err;
}

// --- 1. Handle CRUD Operations (Add, Edit, Delete) ---

// Handle Add Department (Create)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_department']) && $is_admin) {
    $dept_name = trim($_POST["dept_name"]);
    $dept_name_err = validate_dept_name($pdo, $dept_name);
    
    if (empty($dept_name_err)) {
        // CORRECTION 4: Changed column name 'name' to 'dept_name' in INSERT
        $sql = "INSERT INTO departments (dept_name) VALUES (:dept_name)";
          
        if ($stmt = $pdo->prepare($sql)) {
            // CORRECTION 5: Changed bind parameter ':name' to ':dept_name'
            $stmt->bindParam(":dept_name", $param_name, PDO::PARAM_STR);
            $param_name = $dept_name;
            
            if ($stmt->execute()) {
                $message = "Department '{$dept_name}' added successfully!";
                $message_type = "success";
                $dept_name = ""; // Clear input field
            } else {
                $message = "Error: Could not add the department.";
                $message_type = "danger";
            }
            unset($stmt);
        }
    } else {
         $message = "Adding department failed. " . $dept_name_err;
         $message_type = "warning";
    }
}

// Handle Edit Department (Update)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_department']) && $is_admin) {
    $edit_id = filter_var(trim($_POST["edit_dept_id"]), FILTER_SANITIZE_NUMBER_INT);
    $new_name = trim($_POST["new_dept_name"]);
    
    $dept_name_err = validate_dept_name($pdo, $new_name, $edit_id);
    
    if (empty($dept_name_err)) {
        // CORRECTION 6: Changed column name 'name' to 'dept_name' in UPDATE
        $sql = "UPDATE departments SET dept_name = :dept_name WHERE dept_id = :dept_id";
          
        if ($stmt = $pdo->prepare($sql)) {
            // CORRECTION 7: Changed bind parameter ':name' to ':dept_name'
            $stmt->bindParam(":dept_name", $param_name, PDO::PARAM_STR);
            $stmt->bindParam(":dept_id", $param_id, PDO::PARAM_INT);
            
            $param_name = $new_name;
            $param_id = $edit_id;
            
            if ($stmt->execute()) {
                $message = "Department ID {$edit_id} updated to '{$new_name}' successfully!";
                $message_type = "success";
            } else {
                $message = "Error: Could not update the department.";
                $message_type = "danger";
            }
            unset($stmt);
        }
    } else {
         $message = "Editing department failed. " . $dept_name_err;
         $message_type = "warning";
    }
}

// Handle Delete Department (Delete)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_dept_id']) && $is_admin) {
    $delete_id = filter_var(trim($_POST["delete_dept_id"]), FILTER_SANITIZE_NUMBER_INT);

    // IMPORTANT: Check if any inventory items rely on this department (Prevent orphaned records)
    // CORRECTION 8: Changed column name 'id' to 'dept_id' for COUNT and WHERE
    $check_sql = "SELECT COUNT(dept_id) FROM inventory WHERE dept_id = :dept_id";
    if ($check_stmt = $pdo->prepare($check_sql)) {
        $check_stmt->bindParam(":dept_id", $delete_id, PDO::PARAM_INT);
        $check_stmt->execute();
        $item_count = $check_stmt->fetchColumn();
        unset($check_stmt);
    } else {
        $item_count = 1; // Assume failure, block deletion
    }
    
    if ($item_count > 0) {
        $message = "Deletion failed. Cannot delete Department ID {$delete_id}. {$item_count} inventory item(s) are currently assigned to it. Please reassign or delete those items first.";
        $message_type = "danger";
    } else {
        // CORRECTION 9: Changed column name 'id' to 'dept_id' in DELETE SQL
        $sql = "DELETE FROM departments WHERE dept_id = :dept_id";
        
        if ($stmt = $pdo->prepare($sql)) {
            // CORRECTION 10: Changed bind parameter ':id' to ':dept_id'
            $stmt->bindParam(":dept_id", $delete_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                if ($stmt->rowCount() > 0) {
                    $message = "Department ID {$delete_id} successfully deleted.";
                    $message_type = "success";
                } else {
                    $message = "Department ID {$delete_id} not found.";
                    $message_type = "warning";
                }
            } else {
                $message = "Database error: Could not delete the department.";
                $message_type = "danger";
            }
            unset($stmt);
        }
    }
}

// --- 2. Fetch Total Records Count ---
$total_records = 0;
// CORRECTION 11: Changed column name 'id' to 'dept_id' in COUNT
$sql_count = "SELECT COUNT(dept_id) FROM departments";
if ($stmt_count = $pdo->query($sql_count)) {
    $total_records = $stmt_count->fetchColumn();
    unset($stmt_count);
}
$total_pages = ceil($total_records / $limit);
$current_page = $page;

// --- 3. Fetch Departments Data for Current Page ---
$departments = [];
try {
    // CORRECTION 12: Selects correct DB columns and uses aliases for PHP array keys
    $sql_depts = "SELECT dept_id AS id, dept_name AS name, date_created FROM departments ORDER BY dept_name ASC LIMIT :limit OFFSET :offset";
    $stmt_depts = $pdo->prepare($sql_depts);
    $stmt_depts->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt_depts->bindParam(':offset', $offset, PDO::PARAM_INT);

    if ($stmt_depts->execute()) {
        $departments = $stmt_depts->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $message = "Error fetching departments for pagination.";
        $message_type = "danger";
    }
    unset($stmt_depts);

} catch (PDOException $e) {
    $message = "Error fetching departments: " . $e->getMessage();
    $message_type = "danger";
}

unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Departments - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 16px sans-serif; background-color: #f8f9fa; }
        .main-container { padding: 20px; max-width: 1000px; margin: auto; }
        .card-header-custom { background-color: #007bff; color: white; }
    </style>
</head>
<body>
    
    <div class="main-container">
        <h2 class="mb-4"><i class="fas fa-boxes"></i> Department Management</h2>
        
        <a href="dashboard.php" class="btn btn-outline-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <?php 
        if (!$is_admin): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-lock"></i> **Access Denied**: You must be logged in as the Super Admin (User ID 1) to manage departments.
            </div>
        <?php endif; ?>
        
        <?php 
        // Display Flash Messages (from POST operations)
        if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        <?php endif; ?>

        <?php if ($is_admin): ?>
        <div class="card shadow mb-5">
            <div class="card-header card-header-custom">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Add New Department</h5>
            </div>
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <input type="hidden" name="add_department" value="1">
                    <div class="form-row align-items-center">
                        <div class="col-sm-8 my-1">
                            <label class="sr-only" for="dept_name">Department Name</label>
                            <input type="text" name="dept_name" id="dept_name" class="form-control <?php echo (!empty($dept_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($dept_name); ?>" placeholder="E.g., IT, Sales, Warehouse" required>
                            <span class="invalid-feedback"><?php echo $dept_name_err; ?></span>
                        </div>
                        <div class="col-sm-4 my-1">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Save Department</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="card shadow">
            <div class="card-header card-header-custom">
                <h5 class="mb-0"><i class="fas fa-list-alt"></i> Existing Departments (Total: <?php echo $total_records; ?>)</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($departments)): ?>
                    <div class="alert alert-info m-3">
                        No departments have been added to the system yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Date Created</th>
                                    <th style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($departments as $dept): ?>
                                <tr>
                                    <td><?php echo $dept['id']; ?></td> 
                                    <td><strong><?php echo htmlspecialchars($dept['name']); ?></strong></td>
                                    <td><?php echo date("Y-m-d", strtotime($dept['date_created'])); ?></td>
                                    <td>
                                        <?php if ($is_admin): ?>
                                            <button type="button" 
                                                class="btn btn-sm btn-outline-info mr-1" 
                                                data-toggle="modal" 
                                                data-target="#editDepartmentModal"
                                                data-dept-id="<?php echo $dept['id']; ?>"
                                                data-dept-name="<?php echo htmlspecialchars($dept['name']); ?>"
                                                title="Edit Department">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <button type="button" 
                                                class="btn btn-sm btn-outline-danger" 
                                                data-toggle="modal" 
                                                data-target="#deleteDepartmentModal"
                                                data-dept-id="<?php echo $dept['id']; ?>"
                                                data-dept-name="<?php echo htmlspecialchars($dept['name']); ?>"
                                                title="Delete Department">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">Read Only</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="card-footer py-3">
                <nav aria-label="Department Pagination">
                    <ul class="pagination justify-content-center mb-0">
                        <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $current_page - 1; ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span> Previous
                            </a>
                        </li>
                        
                        <?php 
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);
                        
                        if ($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?page=1">1</a></li>';
                            if ($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; 
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '">' . $total_pages . '</a></li>';
                        }
                        ?>

                        <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $current_page + 1; ?>" aria-label="Next">
                                Next <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>

        </div>

    </div>

    <!-- Edit Department Modal -->
    <div class="modal fade" id="editDepartmentModal" tabindex="-1" role="dialog" aria-labelledby="editDepartmentModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="editDepartmentModalLabel"><i class="fas fa-edit"></i> Edit Department Name</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="editDepartmentForm" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="modal-body">
                        <input type="hidden" name="edit_department" value="1">
                        <input type="hidden" name="edit_dept_id" id="editDeptIdInput">
                        <div class="form-group">
                            <label for="new_dept_name">Current Name: <strong class="text-info" id="currentDeptNameDisplay"></strong></label>
                            <input type="text" name="new_dept_name" id="newDeptNameInput" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-info"><i class="fas fa-save"></i> Apply Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Department Modal -->
    <div class="modal fade" id="deleteDepartmentModal" tabindex="-1" role="dialog" aria-labelledby="deleteDepartmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteDepartmentModalLabel"><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="deleteDepartmentForm" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="modal-body">
                        <input type="hidden" name="delete_dept_id" id="deleteDeptIdInput">
                        <p>Are you sure you want to delete department: <br><strong class="text-danger" id="deleteDeptNameDisplay"></strong>?</p>
                        <p class="text-muted"><small>This action cannot be undone. Deletion will be blocked if inventory items are assigned here.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger"><i class="fas fa-trash-alt"></i> Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
    // JavaScript to populate the Edit Department Modal fields
    $('#editDepartmentModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); // Button that triggered the modal
        var deptId = button.data('dept-id');
        var deptName = button.data('dept-name');
        
        var modal = $(this);
        modal.find('#editDeptIdInput').val(deptId);
        modal.find('#currentDeptNameDisplay').text(deptName);
        modal.find('#newDeptNameInput').val(deptName).focus(); // Set current value and focus
    });

    // JavaScript to populate the Delete Department Modal fields
    $('#deleteDepartmentModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); // Button that triggered the modal
        var deptId = button.data('dept-id');
        var deptName = button.data('dept-name');
        
        var modal = $(this);
        modal.find('#deleteDeptIdInput').val(deptId);
        modal.find('#deleteDeptNameDisplay').html('<strong>' + deptName + '</strong> (ID: ' + deptId + ')');
    });
    </script>
</body>
</html>