<?php
// Clears the persistent department ID from the session and redirects back.
session_start();

if (isset($_SESSION['last_dept_id'])) {
    unset($_SESSION['last_dept_id']);
}

// Redirect back to the inventory form (assuming your file is named add_inventory.php)
header("location: add_inventory.php"); 
exit;
?>