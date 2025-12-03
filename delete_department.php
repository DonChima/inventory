<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['dept_id'])) {
    
    $dept_id = filter_var(trim($_POST['dept_id']), FILTER_SANITIZE_NUMBER_INT);

    if (empty($dept_id) || !is_numeric($dept_id)) {
        $_SESSION['flash_message'] = "Invalid department ID provided.";
        $_SESSION['flash_type'] = "danger";
        header("location: manage_departments.php");
        exit;
    }

    // --- 1. Check for associated inventory items (Foreign Key Check) ---
    $sql_count = "SELECT COUNT(item_id) AS item_count FROM inventory WHERE dept_id = :dept_id";
    $item_count = 0;
    
    if ($stmt_count = $pdo->prepare($sql_count)) {
        $stmt_count->bindParam(':dept_id', $dept_id, PDO::PARAM_INT);
        
        if ($stmt_count->execute()) {
            $result = $stmt_count->fetch(PDO::FETCH_ASSOC);
            $item_count = $result['item_count'];
        }
        unset($stmt_count);
    }
    
    // --- 2. Enforce Deletion Rule (Prevent deletion if items exist) ---
    if ($item_count > 0) {
        // Fetch department name for better error message
        $dept_name = "Department ID " . $dept_id;
        $sql_name = "SELECT dept_name FROM departments WHERE dept_id = :dept_id";
        if ($stmt_name = $pdo->prepare($sql_name)) {
            $stmt_name->bindParam(':dept_id', $dept_id, PDO::PARAM_INT);
            if ($stmt_name->execute()) {
                $name_result = $stmt_name->fetch(PDO::FETCH_ASSOC);
                if ($name_result) {
                    $dept_name = htmlspecialchars($name_result['dept_name']);
                }
            }
            unset($stmt_name);
        }

        // Set error message and redirect
        $_SESSION['flash_message'] = "Cannot delete **{$dept_name}**. It currently has **{$item_count}** associated inventory item(s). Please reassign or delete those items first.";
        $_SESSION['flash_type'] = "warning";
        header("location: manage_departments.php");
        exit;
    }

    // --- 3. Execute Deletion ---
    $sql_delete = "DELETE FROM departments WHERE dept_id = :dept_id";

    if ($stmt_delete = $pdo->prepare($sql_delete)) {
        $stmt_delete->bindParam(':dept_id', $dept_id, PDO::PARAM_INT);
        
        if ($stmt_delete->execute()) {
            $_SESSION['flash_message'] = "Department (ID: {$dept_id}) was successfully deleted.";
            $_SESSION['flash_type'] = "success";
        } else {
            // Log PDO error for debugging
            error_log("Department Deletion Error: " . print_r($stmt_delete->errorInfo(), true));
            $_SESSION['flash_message'] = "Error deleting department: Database operation failed.";
            $_SESSION['flash_type'] = "danger";
        }
        unset($stmt_delete);
    } else {
        $_SESSION['flash_message'] = "Error preparing delete statement.";
        $_SESSION['flash_type'] = "danger";
    }

} else {
    // If accessed directly or without POST data
    $_SESSION['flash_message'] = "Invalid request method or missing data.";
    $_SESSION['flash_type'] = "danger";
}

unset($pdo);
// Redirect back to the department list page
header("location: manage_departments.php");
exit;
?>