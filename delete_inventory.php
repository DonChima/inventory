<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

// --- 1. Initialization ---
$item_id = $_GET['id'] ?? null;
$item_description = "N/A";
$delete_error = "";
$delete_success = "";

// Check if item_id is provided and is numeric
if (empty($item_id) || !is_numeric($item_id)) {
    die("Error: Invalid or missing Item ID.");
}

// --- 2. Fetch Item Details for Confirmation ---
// We fetch the description so the user knows exactly what they are deleting.
$sql_fetch = "SELECT description FROM inventory WHERE item_id = :item_id";
try {
    $stmt_fetch = $pdo->prepare($sql_fetch);
    $stmt_fetch->bindParam(':item_id', $item_id, PDO::PARAM_INT);
    $stmt_fetch->execute();
    
    if ($stmt_fetch->rowCount() == 1) {
        $item_description = $stmt_fetch->fetchColumn();
    } else {
        $delete_error = "Error: Inventory item with ID #{$item_id} not found.";
    }
} catch (PDOException $e) {
    error_log("DB ERROR fetching item for delete confirmation: " . $e->getMessage());
    $delete_error = "An error occurred while preparing the deletion.";
}

// --- 3. Handle POST Request (Confirmed Deletion) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($delete_error)) {
    
    // Check for confirmation flag (a simple security measure)
    if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes') {
        
        $sql_delete = "DELETE FROM inventory WHERE item_id = :item_id";

        try {
            $stmt_delete = $pdo->prepare($sql_delete);
            $stmt_delete->bindParam(':item_id', $item_id, PDO::PARAM_INT);
            
            if ($stmt_delete->execute()) {
                // Deletion successful, redirect back to the report view
                $delete_success = "Inventory item '{$item_description}' (ID #{$item_id}) has been successfully deleted.";
                // Store success message in session before redirecting
                $_SESSION['status_message'] = $delete_success;
                $_SESSION['status_type'] = 'success';
                header("location: reports_view.php");
                exit;
            } else {
                $delete_error = "Database Error: Could not delete the item.";
            }
            unset($stmt_delete);
        } catch (PDOException $e) {
            error_log("DB ERROR executing deletion: " . $e->getMessage());
            $delete_error = "An unexpected database error occurred during deletion.";
        }
    } else {
        $delete_error = "Deletion confirmation required.";
    }
}
unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Item ID: <?php echo htmlspecialchars($item_id); ?> - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 450px; padding: 30px; margin: 100px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.1); }
        .card-danger { border-left: 5px solid #dc3545; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4 text-danger"><i class="fas fa-trash-alt"></i> Confirm Deletion</h3>
        
        <?php 
        // Display error messages
        if(!empty($delete_error)){
            echo '<div class="alert alert-danger" role="alert">' . $delete_error . '</div>';
            echo '<a href="reports_view.php" class="btn btn-secondary">Back to Reports</a>';
            exit; // Stop execution if there's a fatal error
        }
        ?>

        <div class="card card-danger mb-4">
            <div class="card-body">
                <p class="card-text">
                    You are about to permanently delete the following inventory item:
                </p>
                <p class="h5 text-primary">
                    <strong>ID #<?php echo htmlspecialchars($item_id); ?>:</strong> <?php echo htmlspecialchars($item_description); ?>
                </p>
                <hr>
                <p class="text-danger font-weight-bold">
                    This action cannot be undone. Are you sure you want to proceed?
                </p>
            </div>
        </div>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?id=" . htmlspecialchars($item_id); ?>" method="post">
            <input type="hidden" name="confirm_delete" value="yes">
            <div class="form-group">
                <button type="submit" class="btn btn-danger"><i class="fas fa-check-circle"></i> Yes, Delete Item</button>
                <a href="reports_view.php" class="btn btn-secondary ml-2">Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>