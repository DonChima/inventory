<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$dept_id = $dept_name = $officer_in_charge = "";
$original_dept_name = ""; // Store the name before editing for uniqueness check
$errors = [];
$success_message = "";

// --- 1. Validate ID and Fetch Existing Data (GET) ---
if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    $dept_id = filter_var(trim($_GET["id"]), FILTER_SANITIZE_NUMBER_INT);

    // Prepare a select statement to fetch the current department details
    $sql_fetch = "SELECT dept_name, officer_in_charge FROM departments WHERE dept_id = :dept_id";
    
    if ($stmt_fetch = $pdo->prepare($sql_fetch)) {
        $stmt_fetch->bindParam(':dept_id', $dept_id, PDO::PARAM_INT);
        
        if ($stmt_fetch->execute()) {
            if ($stmt_fetch->rowCount() == 1) {
                $row = $stmt_fetch->fetch(PDO::FETCH_ASSOC);
                
                // Retrieve initial field values
                $dept_name = $row["dept_name"];
                $officer_in_charge = $row["officer_in_charge"];
                $original_dept_name = $dept_name; // Store original name for uniqueness validation
            } else {
                // ID is valid but no record found
                $_SESSION['flash_message'] = "Error: Department record not found.";
                $_SESSION['flash_type'] = "danger";
                header("location: manage_departments.php");
                exit();
            }
        } else {
            $errors['db_error'] = "Database error: Could not fetch record.";
        }
        unset($stmt_fetch);
    }
} else {
    // ID parameter missing
    $_SESSION['flash_message'] = "Error: Department ID parameter is missing.";
    $_SESSION['flash_type'] = "danger";
    header("location: manage_departments.php");
    exit();
}


// --- 2. Handle Form Submission (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ensure we are operating on the correct ID
    $dept_id = filter_var(trim($_POST['dept_id'] ?? ''), FILTER_SANITIZE_NUMBER_INT);
    $original_dept_name = trim($_POST['original_dept_name'] ?? '');

    // a. Validate Department Name
    $dept_name = trim($_POST["dept_name"] ?? '');
    if (empty($dept_name)) {
        $errors['dept_name'] = "Department name is required.";
    } elseif (strlen($dept_name) > 100) {
        $errors['dept_name'] = "Name cannot exceed 100 characters.";
    }

    // b. Validate Officer in Charge
    $officer_in_charge = trim($_POST["officer_in_charge"] ?? '');
    if (empty($officer_in_charge)) {
        $errors['officer_in_charge'] = "Officer name is required.";
    } elseif (strlen($officer_in_charge) > 100) {
        $errors['officer_in_charge'] = "Officer name cannot exceed 100 characters.";
    }

    // c. Check for Existing Department Name (Only if name was changed)
    if (empty($errors) && strtolower($dept_name) !== strtolower($original_dept_name)) {
        $sql_check = "SELECT dept_id FROM departments WHERE dept_name = :dept_name AND dept_id != :dept_id_exclude";
        
        if ($stmt_check = $pdo->prepare($sql_check)) {
            $stmt_check->bindParam(':dept_name', $dept_name, PDO::PARAM_STR);
            $stmt_check->bindParam(':dept_id_exclude', $dept_id, PDO::PARAM_INT);
            
            if ($stmt_check->execute()) {
                if ($stmt_check->rowCount() > 0) {
                    $errors['dept_name'] = "This department name already exists.";
                }
            } else {
                $errors['db_error'] = "Database error during name check.";
            }
            unset($stmt_check);
        }
    }

    // d. Execute Update if no errors
    if (empty($errors)) {
        $sql_update = "UPDATE departments SET dept_name = :dept_name, officer_in_charge = :officer_in_charge WHERE dept_id = :dept_id";

        if ($stmt_update = $pdo->prepare($sql_update)) {
            $stmt_update->bindParam(':dept_name', $dept_name, PDO::PARAM_STR);
            $stmt_update->bindParam(':officer_in_charge', $officer_in_charge, PDO::PARAM_STR);
            $stmt_update->bindParam(':dept_id', $dept_id, PDO::PARAM_INT);

            if ($stmt_update->execute()) {
                $_SESSION['flash_message'] = "Department **" . htmlspecialchars($dept_name) . "** successfully updated!";
                $_SESSION['flash_type'] = "success";
                header("location: manage_departments.php");
                exit;
            } else {
                $errors['db_error'] = "Database Error: Could not execute update.";
            }
            unset($stmt_update);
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
    <title>Edit Department - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 500px; padding: 30px; margin: 50px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4"><i class="fas fa-edit"></i> Edit Department: #<?php echo htmlspecialchars($dept_id); ?></h3>
        
        <?php 
        if(!empty($errors['db_error'])){
            echo '<div class="alert alert-danger" role="alert">' . $errors['db_error'] . '</div>';
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?id=" . htmlspecialchars($dept_id); ?>" method="post">
            
            <!-- Hidden Fields for ID and Original Name -->
            <input type="hidden" name="dept_id" value="<?php echo htmlspecialchars($dept_id); ?>">
            <input type="hidden" name="original_dept_name" value="<?php echo htmlspecialchars($original_dept_name); ?>">

            <!-- Department Name -->
            <div class="form-group">
                <label for="dept_name"><i class="fas fa-sitemap"></i> Department Name / Location</label>
                <input type="text" name="dept_name" id="dept_name" class="form-control <?php echo (isset($errors['dept_name'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($dept_name); ?>">
                <span class="invalid-feedback"><?php echo $errors['dept_name'] ?? ''; ?></span>
                <small class="form-text text-muted">Original Name: <?php echo htmlspecialchars($original_dept_name); ?></small>
            </div>

            <!-- Officer in Charge -->
            <div class="form-group">
                <label for="officer_in_charge"><i class="fas fa-user-tie"></i> Officer in Charge</label>
                <input type="text" name="officer_in_charge" id="officer_in_charge" class="form-control <?php echo (isset($errors['officer_in_charge'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($officer_in_charge); ?>">
                <span class="invalid-feedback"><?php echo $errors['officer_in_charge'] ?? ''; ?></span>
            </div>

            <div class="form-group mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                <a href="view_departments.php" class="btn btn-secondary ml-2">Cancel</a>
            </div>
        </form>
    </div>
    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>