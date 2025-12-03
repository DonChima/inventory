<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$item_details = [];
$departments = [];
$error_message = "";
$success_message = "";

// IMPORTANT FIX: Get the ID from the URL parameter 'id' but assign it to the variable 
// $item_id to match the database column name, 'item_id'.
$item_id = $_GET['id'] ?? null; 

// --- 1. Fetch Item Details and Departments ---

/**
 * Fetches item details from the inventory table using the correct primary key 'item_id'.
 */
function fetch_item_details($pdo, $item_id) {
    // This SQL query MUST use the actual column name 'item_id' for the SELECT and WHERE clauses.
    // This is the source of the "Unknown column 'id'" error in older versions of this file.
    $sql_fetch = "
        SELECT 
            item_id, dept_id, description, quantity, item_condition, date_acquired, 
            dept_location, remarks, action_required, price
        FROM inventory
        WHERE item_id = :item_id
    ";
    
    try {
        if ($stmt_fetch = $pdo->prepare($sql_fetch)) {
            $stmt_fetch->bindParam(':item_id', $item_id, PDO::PARAM_INT);
            if ($stmt_fetch->execute()) {
                if ($stmt_fetch->rowCount() == 1) {
                    return $stmt_fetch->fetch(PDO::FETCH_ASSOC);
                } else {
                    error_log("Item ID {$item_id} not found or query returned multiple rows.");
                    return false;
                }
            } else {
                error_log("SQL Execution failed for item ID {$item_id}.");
            }
        }
    } catch (PDOException $e) {
        // Log the exact error for debugging
        error_log("Database Error in fetch_item_details: " . $e->getMessage());
        return null;
    }
    return null;
}

// Function to fetch all departments
function fetch_departments($pdo) {
    // NOTE: Using schema columns: dept_id and dept_name
    $sql_dept = "SELECT dept_id, dept_name FROM departments ORDER BY dept_name";
    try {
        $stmt = $pdo->query($sql_dept);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database Error in fetch_departments: " . $e->getMessage());
        return [];
    }
}

// Initial check for item ID
if (!$item_id || !is_numeric($item_id)) {
    $error_message = "Invalid or missing inventory item ID for editing.";
} else {
    $item_id = (int)$item_id;
    $item_details = fetch_item_details($pdo, $item_id);
    $departments = fetch_departments($pdo);

    if ($item_details === false) {
        $error_message = "Inventory item ID #{$item_id} not found.";
    } elseif ($item_details === null) {
        $error_message = "A database error occurred while fetching item #{$item_id}. See server logs for details.";
    }
}


// --- 2. Handle Form Submission (Update) ---

if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($error_message) && $item_details) {
    
    // Validate and sanitize inputs
    $input_description = trim($_POST["description"] ?? '');
    $input_dept_id = (int)($_POST["dept_id"] ?? 0);
    $input_quantity = (int)($_POST["quantity"] ?? 1);
    $input_condition = $_POST["item_condition"] ?? 'Good';
    $input_date_acquired = trim($_POST["date_acquired"] ?? date('Y-m-d'));
    $input_dept_location = trim($_POST["dept_location"] ?? '');
    $input_remarks = trim($_POST["remarks"] ?? '');
    $input_action_required = trim($_POST["action_required"] ?? '');
    $input_price = floatval($_POST["price"] ?? 0.00);


    // Basic validation
    if (empty($input_description)) {
        $error_message = "Description/Asset Name is required.";
    } elseif ($input_quantity <= 0) {
        $error_message = "Quantity must be greater than zero.";
    }

    if (empty($error_message)) {
        // The SQL query uses the correct schema columns:
        $sql_update = "
            UPDATE inventory SET 
                description = :description,
                dept_id = :dept_id,
                quantity = :quantity,
                item_condition = :item_condition,
                date_acquired = :date_acquired,
                dept_location = :dept_location,
                remarks = :remarks,
                action_required = :action_required,
                price = :price
            WHERE item_id = :item_id 
        ";

        try {
            if ($stmt = $pdo->prepare($sql_update)) {
                // Bind parameters
                $stmt->bindParam(':description', $input_description, PDO::PARAM_STR);
                $stmt->bindParam(':dept_id', $input_dept_id, PDO::PARAM_INT);
                $stmt->bindParam(':quantity', $input_quantity, PDO::PARAM_INT);
                $stmt->bindParam(':item_condition', $input_condition, PDO::PARAM_STR);
                $stmt->bindParam(':date_acquired', $input_date_acquired, PDO::PARAM_STR);
                $stmt->bindParam(':dept_location', $input_dept_location, PDO::PARAM_STR);
                $stmt->bindParam(':remarks', $input_remarks, PDO::PARAM_STR);
                $stmt->bindParam(':action_required', $input_action_required, PDO::PARAM_STR);
                $stmt->bindParam(':price', $input_price); 
                $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT); // Uses item_id

                if ($stmt->execute()) { 
                    // SUCCESS: Redirect back to the main inventory view after a successful update.
                    header("location: inventory_view.php?status=updated&id={$item_id}");
                    exit;
                } else {
                    $error_message = "Update failed. Database error.";
                }
                unset($stmt);
            }
        } catch (PDOException $e) {
            $error_message = "Update failed due to database error: " . $e->getMessage();
        }
    }
}

// If POST failed or it's a GET request, ensure $item_details is used to display the form.
// If item_details is null (DB error), we avoid trying to access it in the form.
$display_details = $_SERVER["REQUEST_METHOD"] == "POST" && $error_message ? $_POST : $item_details;

unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Item #<?php echo htmlspecialchars($item_id); ?></title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 700px; padding: 30px; margin: 50px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
        /* Keeping the original look of the previous working version */
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4"><i class="fas fa-edit"></i> Edit Inventory Item #<?php echo htmlspecialchars($item_id); ?></h3>
        
        <?php 
        // Display any messages (from error, warning, or success via redirect query string if implemented)
        if(!empty($success_message)){
            echo '<div class="alert alert-success" role="alert">' . $success_message . '</div>';
        }
        if(!empty($error_message)){
            echo '<div class="alert alert-danger" role="alert">' . $error_message . '</div>';
        }
        ?>

        <?php if ($item_details && empty($error_message) || ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($error_message)) ): ?>
            
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . htmlspecialchars($item_id); ?>" method="post">
                
                <div class="form-row">
                    <!-- Description (Used as Asset Name) -->
                    <div class="form-group col-md-8">
                        <label>Description (Asset Name)</label>
                        <!-- Using $display_details to hold current values or post-back values -->
                        <input type="text" name="description" class="form-control" 
                               value="<?php echo htmlspecialchars($display_details['description'] ?? ''); ?>" required>
                    </div>

                    <!-- Quantity -->
                    <div class="form-group col-md-4">
                        <label>Quantity</label>
                        <input type="number" name="quantity" class="form-control" 
                               value="<?php echo htmlspecialchars($display_details['quantity'] ?? 1); ?>" min="1" required>
                    </div>
                </div>

                <div class="form-row">
                    <!-- Department -->
                    <div class="form-group col-md-6">
                        <label>Department</label>
                        <select name="dept_id" class="form-control" required>
                            <option value="">Select Department</option>
                            <?php 
                            $current_dept_id = $display_details['dept_id'] ?? null;
                            foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['dept_id']); ?>" 
                                    <?php echo ($current_dept_id == $dept['dept_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['dept_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Location -->
                    <div class="form-group col-md-6">
                        <label>Location (Specific to Dept)</label>
                        <input type="text" name="dept_location" class="form-control" 
                               value="<?php echo htmlspecialchars($display_details['dept_location'] ?? ''); ?>" placeholder="e.g., Room 301, Server Rack B">
                    </div>
                </div>

                <div class="form-row">
                    <!-- Condition -->
                    <div class="form-group col-md-4">
                        <label>Condition</label>
                        <?php $current_condition = $display_details['item_condition'] ?? 'Good'; ?>
                        <select name="item_condition" class="form-control" required>
                            <option value="New" <?php echo ($current_condition == 'New') ? 'selected' : ''; ?>>New</option>
                            <option value="Good" <?php echo ($current_condition == 'Good') ? 'selected' : ''; ?>>Good</option>
                            <option value="Bad" <?php echo ($current_condition == 'Bad') ? 'selected' : ''; ?>>Bad</option>
                        </select>
                    </div>

                    <!-- Date Acquired -->
                    <div class="form-group col-md-4">
                        <label>Date Acquired</label>
                        <input type="date" name="date_acquired" class="form-control" 
                               value="<?php echo htmlspecialchars($display_details['date_acquired'] ?? date('Y-m-d')); ?>" required>
                    </div>
                    
                    <!-- Price -->
                    <div class="form-group col-md-4">
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price" class="form-control" 
                               value="<?php echo htmlspecialchars(number_format($display_details['price'] ?? 0.00, 2, '.', '')); ?>" min="0.00" required>
                    </div>
                </div>

                <!-- Remarks -->
                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2" placeholder="General notes on the asset..."><?php echo htmlspecialchars($display_details['remarks'] ?? ''); ?></textarea>
                </div>

                <!-- Action Required -->
                <div class="form-group">
                    <label>Action Required (e.g., Repair, Replacement)</label>
                    <textarea name="action_required" class="form-control" rows="2" placeholder="Specific action needed for this asset..."><?php echo htmlspecialchars($display_details['action_required'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group pt-3">
                    <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($item_id); ?>">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Changes</button>
                    <a href="inventory_view.php" class="btn btn-secondary btn-lg ml-2">Cancel</a>
                </div>
            </form>
            
        <?php else: ?>
             <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle"></i> Cannot display item details. Please check the ID or database connection.
            </div>
        <?php endif; ?>

    </div>
    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>