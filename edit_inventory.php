<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$input = [];
$departments = [];
$errors = [];
$success_message = "";
$item_id = $_GET['id'] ?? null;

// Ensure an item ID is provided via the URL
if (!$item_id || !is_numeric($item_id)) {
    header("location: view_inventory.php"); // Redirect if ID is missing or invalid
    exit;
}

// --- 1. Fetch Departments for Dropdown (Required for both GET and POST) ---
try {
    $stmt_dept = $pdo->query("SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC");
    $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("ERROR: Could not fetch departments. " . $e->getMessage());
}

// --- 2. Fetch Existing Item Data ---
$sql_fetch = "
    SELECT dept_id, description, quantity, item_condition, date_acquired, dept_location, remarks, action_required
    FROM inventory WHERE item_id = :item_id
";

if ($stmt_fetch = $pdo->prepare($sql_fetch)) {
    $stmt_fetch->bindParam(':item_id', $item_id, PDO::PARAM_INT);
    
    if ($stmt_fetch->execute()) {
        if ($stmt_fetch->rowCount() == 1) {
            // Populate $input array with existing data
            $input = $stmt_fetch->fetch(PDO::FETCH_ASSOC);
        } else {
            // Item ID not found
            header("location: view_inventory.php");
            exit;
        }
    } else {
        $errors['db_error'] = "Database Error: Could not fetch item details.";
    }
    unset($stmt_fetch);
}

// --- 3. Handle Form Submission (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Helper function to validate and capture input
    $validate_input = function($field, $required = true, $numeric = false) use (&$input, &$errors) {
        $value = trim($_POST[$field] ?? '');
        $input[$field] = $value; // Overwrite $input with new posted values
        if ($required && empty($value)) {
            $errors[$field] = "This field is required.";
        } elseif ($numeric && !is_numeric($value)) {
            $errors[$field] = "Must be a number.";
        }
        return $value;
    };

    // Capture and Validate Inputs
    $validate_input('dept_id', true, true);
    $validate_input('description');
    $validate_input('quantity', true, true);
    $validate_input('item_condition');
    $validate_input('date_acquired');
    $validate_input('dept_location', false);
    $validate_input('remarks', false);
    $validate_input('action_required', false);

    // Specific validation for Quantity
    if (isset($input['quantity']) && is_numeric($input['quantity']) && $input['quantity'] <= 0) {
        $errors['quantity'] = "Quantity must be a positive number.";
    }
    
    // Check if there are no validation errors
    if (empty($errors)) {
        
        // SQL Update Query
        $sql_update = "
            UPDATE inventory SET 
                dept_id = :dept_id, 
                description = :description, 
                quantity = :quantity, 
                item_condition = :condition, 
                date_acquired = :date_acquired, 
                dept_location = :dept_location, 
                remarks = :remarks, 
                action_required = :action_required
            WHERE item_id = :item_id
        ";

        if ($stmt = $pdo->prepare($sql_update)) {
            // Bind parameters
            $stmt->bindParam(':dept_id', $input['dept_id'], PDO::PARAM_INT);
            $stmt->bindParam(':description', $input['description'], PDO::PARAM_STR);
            $stmt->bindParam(':quantity', $input['quantity'], PDO::PARAM_INT);
            $stmt->bindParam(':condition', $input['item_condition'], PDO::PARAM_STR);
            $stmt->bindParam(':date_acquired', $input['date_acquired'], PDO::PARAM_STR);
            
            // Optional fields
            $stmt->bindParam(':dept_location', $input['dept_location'], PDO::PARAM_STR);
            $stmt->bindParam(':remarks', $input['remarks'], PDO::PARAM_STR);
            $stmt->bindParam(':action_required', $input['action_required'], PDO::PARAM_STR);
            $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $success_message = "Inventory item **ID {$item_id}** successfully updated!";
            } else {
                $errors['db_error'] = "Database Error: Could not execute update.";
            }
            unset($stmt);
        }
    }
}
unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Inventory Item - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 600px; padding: 30px; margin: 50px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4">📝 Edit Inventory Item #<?php echo htmlspecialchars($item_id); ?></h3>
        
        <?php 
        if(!empty($success_message)){
            echo '<div class="alert alert-success" role="alert">' . $success_message . '</div>';
        }
        if(!empty($errors['db_error'])){
            echo '<div class="alert alert-danger" role="alert">' . $errors['db_error'] . '</div>';
        }
        ?>

        <!-- Note: We use $_SERVER["PHP_SELF"] for the action and keep the ID in the URL for consistent editing -->
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . htmlspecialchars($item_id); ?>" method="post">
            
            <!-- Department/Location Selection -->
            <div class="form-group">
                <label>Department/Location</label>
                <select name="dept_id" class="form-control <?php echo (isset($errors['dept_id'])) ? 'is-invalid' : ''; ?>">
                    <option value="">-- Select Department --</option>
                    <?php 
                    // Populate dropdown with departments
                    foreach ($departments as $dept) {
                        // Check against the value stored in $input['dept_id']
                        $selected = ($input['dept_id'] == $dept['dept_id']) ? 'selected' : '';
                        echo '<option value="' . $dept['dept_id'] . '" ' . $selected . '>' . htmlspecialchars($dept['dept_name']) . '</option>';
                    }
                    ?>
                </select>
                <span class="invalid-feedback"><?php echo $errors['dept_id'] ?? ''; ?></span>
            </div>

            <!-- Item Description -->
            <div class="form-group">
                <label>Item Description</label>
                <input type="text" name="description" class="form-control <?php echo (isset($errors['description'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($input['description'] ?? ''); ?>">
                <span class="invalid-feedback"><?php echo $errors['description'] ?? ''; ?></span>
            </div>

            <div class="form-row">
                <!-- Quantity -->
                <div class="form-group col-md-6">
                    <label>Quantity</label>
                    <input type="number" name="quantity" class="form-control <?php echo (isset($errors['quantity'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($input['quantity'] ?? ''); ?>" min="1">
                    <span class="invalid-feedback"><?php echo $errors['quantity'] ?? ''; ?></span>
                </div>
                
                <!-- Condition -->
                <div class="form-group col-md-6">
                    <label>Condition</label>
                    <?php $conditions = ['New', 'Good', 'Bad']; ?>
                    <select name="item_condition" class="form-control <?php echo (isset($errors['item_condition'])) ? 'is-invalid' : ''; ?>">
                        <option value="">-- Select Condition --</option>
                        <?php foreach ($conditions as $cond): ?>
                            <option value="<?php echo $cond; ?>" <?php echo (($input['item_condition'] ?? '') == $cond) ? 'selected' : ''; ?>>
                                <?php echo $cond; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="invalid-feedback"><?php echo $errors['item_condition'] ?? ''; ?></span>
                </div>
            </div>

            <div class="form-row">
                <!-- Date Acquired -->
                <div class="form-group col-md-6">
                    <label>Date Acquired</label>
                    <input type="date" name="date_acquired" class="form-control <?php echo (isset($errors['date_acquired'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($input['date_acquired'] ?? ''); ?>">
                    <span class="invalid-feedback"><?php echo $errors['date_acquired'] ?? ''; ?></span>
                </div>

                <!-- Location within Department (Optional) -->
                <div class="form-group col-md-6">
                    <label>Location within Department (Optional)</label>
                    <input type="text" name="dept_location" class="form-control" value="<?php echo htmlspecialchars($input['dept_location'] ?? ''); ?>">
                </div>
            </div>

            <!-- Remarks (Optional) -->
            <div class="form-group">
                <label>Remarks (Optional)</label>
                <textarea name="remarks" class="form-control" rows="3"><?php echo htmlspecialchars($input['remarks'] ?? ''); ?></textarea>
            </div>

            <!-- Action Required (Optional) -->
            <div class="form-group">
                <label>Action Required (Optional)</label>
                <textarea name="action_required" class="form-control" rows="3"><?php echo htmlspecialchars($input['action_required'] ?? ''); ?></textarea>
            </div>

            <div class="form-group mt-4">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Changes</button>
                <a href="view_inventory.php" class="btn btn-secondary ml-2">Cancel / View List</a>
            </div>
        </form>
    </div>
    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>