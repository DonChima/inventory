<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

// --- 1. Initialization and Setup ---
$item_id = $_GET['id'] ?? null;
$item_data = null;
$departments = []; 
$errors = [];
$success_message = "";
$allowed_conditions = ['New', 'Good', 'Bad'];

// Check if item_id is provided
if (empty($item_id) || !is_numeric($item_id)) {
    die("Error: Invalid or missing Item ID for update.");
}


// --- 2. Fetch Departments for Dropdown ---
$sql_dept = "SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC";
try {
    $stmt_dept = $pdo->query($sql_dept);
    $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("DB ERROR fetching departments: " . $e->getMessage());
    die("ERROR: The list of departments could not be loaded.");
}


// --- 3. Fetch Existing Item Data ---
$sql_fetch = "
    SELECT 
        item_id, dept_id, description, quantity, price, item_condition, 
        date_acquired, dept_location, remarks, action_required
    FROM inventory 
    WHERE item_id = :item_id
";
try {
    $stmt_fetch = $pdo->prepare($sql_fetch);
    $stmt_fetch->bindParam(':item_id', $item_id, PDO::PARAM_INT);
    $stmt_fetch->execute();
    
    if ($stmt_fetch->rowCount() == 1) {
        $item_data = $stmt_fetch->fetch(PDO::FETCH_ASSOC);
        // If GET request, initialize form input with fetched data
        $input = $item_data;
    } else {
        die("Error: Inventory item not found.");
    }
} catch (PDOException $e) {
    error_log("DB ERROR fetching item data: " . $e->getMessage());
    die("ERROR: Could not load item details.");
}


// --- 4. Process Form Submission (Update) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Helper function to validate and capture input
    $validate_input = function($field, $required = true, $numeric = false) use (&$input, &$errors) {
        // Filter input for security
        $value = trim(filter_input(INPUT_POST, $field, FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '');
        $input[$field] = $value;
        if ($required && empty($value)) {
            $errors[$field] = "This field is required.";
        } elseif ($numeric && !is_numeric($value)) {
            $errors[$field] = "Must be a valid number.";
        }
        return $value;
    };

    // Capture and Validate Inputs
    $validate_input('dept_id', true, true);
    $validate_input('description');
    $validate_input('quantity', true, true);
    $validate_input('price', true, true); 
    $validate_input('item_condition'); 
    $validate_input('date_acquired');
    $validate_input('dept_location', false);
    $validate_input('remarks', false);
    $validate_input('action_required', false);

    // Specific Validation Checks
    if (isset($input['quantity']) && is_numeric($input['quantity']) && (int)$input['quantity'] <= 0) {
        $errors['quantity'] = "Quantity must be a positive whole number.";
    }
    if (isset($input['price']) && is_numeric($input['price']) && (float)$input['price'] < 0) {
        $errors['price'] = "Price cannot be negative.";
    }
    if (empty($input['item_condition']) || !in_array($input['item_condition'], $allowed_conditions)) {
        $errors['item_condition'] = "Invalid condition selected. Must be New, Good, or Bad.";
    }
    
    // Check if there are no validation errors
    if (empty($errors)) {
        
        // SQL Update Query
        $sql_update = "
            UPDATE inventory SET
                dept_id = :dept_id, 
                description = :description, 
                quantity = :quantity, 
                price = :price,
                item_condition = :condition, 
                date_acquired = :date_acquired, 
                dept_location = :dept_location, 
                remarks = :remarks, 
                action_required = :action_required
            WHERE item_id = :item_id
        ";

        try {
            if ($stmt = $pdo->prepare($sql_update)) {
                // Bind parameters
                $stmt->bindParam(':dept_id', $input['dept_id'], PDO::PARAM_INT);
                $stmt->bindParam(':description', $input['description'], PDO::PARAM_STR);
                $stmt->bindParam(':quantity', $input['quantity'], PDO::PARAM_INT);
                $stmt->bindParam(':price', $input['price'], PDO::PARAM_STR);
                $stmt->bindParam(':condition', $input['item_condition'], PDO::PARAM_STR); 
                $stmt->bindParam(':date_acquired', $input['date_acquired'], PDO::PARAM_STR);
                $stmt->bindParam(':dept_location', $input['dept_location'], PDO::PARAM_STR);
                $stmt->bindParam(':remarks', $input['remarks'], PDO::PARAM_STR);
                $stmt->bindParam(':action_required', $input['action_required'], PDO::PARAM_STR);
                $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT); // WHERE clause bind

                if ($stmt->execute()) {
                    $success_message = "Inventory item **ID {$item_id}** updated successfully!";
                } else {
                    $errors['db_error'] = "Database Error: Could not update the item. Check server logs.";
                }
                unset($stmt);
            }
        } catch (PDOException $e) {
            error_log("DB ERROR executing update: " . $e->getMessage());
            $errors['db_error'] = "An unexpected database error occurred. Please contact support.";
        }
    }
}
unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Item ID: <?php echo htmlspecialchars($item_id); ?> - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 600px; padding: 30px; margin: 50px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4"><i class="fas fa-edit"></i> Edit Inventory Item: ID #<?php echo htmlspecialchars($item_id); ?></h3>
        
        <?php 
        // Display status messages
        if(!empty($success_message)){
            echo '<div class="alert alert-success" role="alert">' . $success_message . '</div>';
        }
        if(!empty($errors['db_error'])){
            echo '<div class="alert alert-danger" role="alert">' . $errors['db_error'] . '</div>';
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?id=" . htmlspecialchars($item_id); ?>" method="post">
            
            <!-- Department/Location -->
            <div class="form-group">
                <label>Department/Location</label>
                <select name="dept_id" class="form-control <?php echo (isset($errors['dept_id'])) ? 'is-invalid' : ''; ?>">
                    <option value="">-- Select Department --</option>
                    <?php 
                    foreach ($departments as $dept) {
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
                
                <!-- Unit Price -->
                <div class="form-group col-md-6">
                    <label>Unit Price ($)</label>
                    <input type="text" name="price" class="form-control <?php echo (isset($errors['price'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($input['price'] ?? ''); ?>" placeholder="e.g., 19.99">
                    <span class="invalid-feedback"><?php echo $errors['price'] ?? ''; ?></span>
                </div>
            </div>

            <div class="form-row">
                <!-- Condition -->
                <div class="form-group col-md-6">
                    <label>Condition</label>
                    <select name="item_condition" class="form-control <?php echo (isset($errors['item_condition'])) ? 'is-invalid' : ''; ?>">
                        <option value="">-- Select Condition --</option>
                        <?php foreach ($allowed_conditions as $cond): ?>
                            <option value="<?php echo $cond; ?>" <?php echo (($input['item_condition'] ?? '') == $cond) ? 'selected' : ''; ?>>
                                <?php echo $cond; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="invalid-feedback"><?php echo $errors['item_condition'] ?? ''; ?></span>
                </div>
                
                <!-- Date Acquired -->
                <div class="form-group col-md-6">
                    <label>Date Acquired</label>
                    <input type="date" name="date_acquired" class="form-control <?php echo (isset($errors['date_acquired'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($input['date_acquired'] ?? ''); ?>">
                    <span class="invalid-feedback"><?php echo $errors['date_acquired'] ?? ''; ?></span>
                </div>
            </div>

            <!-- Location within Department -->
            <div class="form-group">
                <label>Location within Department (Optional)</label>
                <input type="text" name="dept_location" class="form-control" value="<?php echo htmlspecialchars($input['dept_location'] ?? ''); ?>">
            </div>

            <!-- Remarks -->
            <div class="form-group">
                <label>Remarks (Optional)</label>
                <textarea name="remarks" class="form-control" rows="3"><?php echo htmlspecialchars($input['remarks'] ?? ''); ?></textarea>
            </div>

            <!-- Action Required -->
            <div class="form-group">
                <label>Action Required (Optional)</label>
                <textarea name="action_required" class="form-control" rows="3"><?php echo htmlspecialchars($input['action_required'] ?? ''); ?></textarea>
            </div>

            <div class="form-group mt-4">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Changes</button>
                <a href="reports_view1.php" class="btn btn-secondary ml-2">Cancel & Back to Reports</a>
            </div>
        </form>
    </div>
</body>
</html>