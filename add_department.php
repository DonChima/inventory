<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$dept_name = $officer_in_charge = "";
$errors = [];
$success_message = "";

// --- Handle Form Submission (POST Request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Validate Department Name
    $dept_name = trim($_POST["dept_name"] ?? '');
    if (empty($dept_name)) {
        $errors['dept_name'] = "Department name is required.";
    } elseif (strlen($dept_name) > 100) {
        $errors['dept_name'] = "Name cannot exceed 100 characters.";
    }

    // 2. Validate Officer in Charge
    $officer_in_charge = trim($_POST["officer_in_charge"] ?? '');
    if (empty($officer_in_charge)) {
        $errors['officer_in_charge'] = "Officer name is required.";
    } elseif (strlen($officer_in_charge) > 100) {
        $errors['officer_in_charge'] = "Officer name cannot exceed 100 characters.";
    }

    // 3. Check for Existing Department Name
    if (empty($errors)) {
        $sql_check = "SELECT dept_id FROM departments WHERE dept_name = :dept_name";
        
        if ($stmt_check = $pdo->prepare($sql_check)) {
            $stmt_check->bindParam(':dept_name', $dept_name, PDO::PARAM_STR);
            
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

    // 4. Insert New Department if no errors
    if (empty($errors)) {
        $sql_insert = "INSERT INTO departments (dept_name, officer_in_charge) VALUES (:dept_name, :officer_in_charge)";

        if ($stmt = $pdo->prepare($sql_insert)) {
            $stmt->bindParam(':dept_name', $dept_name, PDO::PARAM_STR);
            $stmt->bindParam(':officer_in_charge', $officer_in_charge, PDO::PARAM_STR);

            if ($stmt->execute()) {
                $success_message = "New department **" . htmlspecialchars($dept_name) . "** successfully added!";
                // Clear inputs after successful submission
                $dept_name = $officer_in_charge = ""; 
            } else {
                $errors['db_error'] = "Database Error: Could not execute insert.";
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
    <title>Add Department - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 500px; padding: 30px; margin: 50px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4">➕ Register New Department</h3>
        
        <?php 
        if(!empty($success_message)){
            echo '<div class="alert alert-success" role="alert">' . $success_message . '</div>';
        }
        if(!empty($errors['db_error'])){
            echo '<div class="alert alert-danger" role="alert">' . $errors['db_error'] . '</div>';
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            
            <!-- Department Name -->
            <div class="form-group">
                <label for="dept_name"><i class="fas fa-sitemap"></i> Department Name / Location</label>
                <input type="text" name="dept_name" id="dept_name" class="form-control <?php echo (isset($errors['dept_name'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($dept_name); ?>">
                <span class="invalid-feedback"><?php echo $errors['dept_name'] ?? ''; ?></span>
                <small class="form-text text-muted">e.g., IT Server Room, Marketing Office, Warehouse A</small>
            </div>

            <!-- Officer in Charge -->
            <div class="form-group">
                <label for="officer_in_charge"><i class="fas fa-user-tie"></i> Officer in Charge</label>
                <input type="text" name="officer_in_charge" id="officer_in_charge" class="form-control <?php echo (isset($errors['officer_in_charge'])) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($officer_in_charge); ?>">
                <span class="invalid-feedback"><?php echo $errors['officer_in_charge'] ?? ''; ?></span>
                <small class="form-text text-muted">Name of the person responsible for this location's assets.</small>
            </div>

            <div class="form-group mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Department</button>
                <a href="dashboard.php" class="btn btn-secondary ml-2">Back to Dashboard</a>
            </div>
        </form>
    </div>
    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>