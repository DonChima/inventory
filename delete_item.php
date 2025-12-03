<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$redirect_page = "view_inventory.php";

// Check if the item ID was submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["item_id"])) {
    
    // Sanitize and validate the ID
    $item_id = filter_var(trim($_POST["item_id"]), FILTER_SANITIZE_NUMBER_INT);

    if (empty($item_id) || !is_numeric($item_id)) {
        $_SESSION['flash_message'] = "Invalid or missing inventory item ID for deletion.";
        $_SESSION['flash_type'] = "danger";
        header("location: " . $redirect_page);
        exit;
    }

    // Prepare a delete statement
    $sql = "DELETE FROM inventory WHERE item_id = :item_id";
    
    if ($stmt = $pdo->prepare($sql)) {
        // Bind parameters
        $stmt->bindParam(":item_id", $item_id, PDO::PARAM_INT);
        
        // Attempt to execute the prepared statement
        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                // Success
                $_SESSION['flash_message'] = "Inventory item **ID {$item_id}** was successfully deleted.";
                $_SESSION['flash_type'] = "success";
            } else {
                // Item not found (e.g., already deleted)
                $_SESSION['flash_message'] = "Item ID {$item_id} not found or already deleted.";
                $_SESSION['flash_type'] = "warning";
            }
        } else {
            // Execution failure
            $_SESSION['flash_message'] = "Database Error: Could not execute the deletion operation.";
            $_SESSION['flash_type'] = "danger";
            error_log("Delete Item Error: " . $stmt->errorInfo()[2]);
        }
        unset($stmt);
    } else {
        // Prepare statement failure
        $_SESSION['flash_message'] = "Database Error: Failed to prepare the deletion statement.";
        $_SESSION['flash_type'] = "danger";
    }
} else {
    // If accessed directly without POST data
    $_SESSION['flash_message'] = "Invalid request method or missing item ID.";
    $_SESSION['flash_type'] = "danger";
}

// Close connection and redirect
unset($pdo);
header("location: " . $redirect_page);
exit;
?>