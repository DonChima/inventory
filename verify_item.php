<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Recommended: Enable PDO error mode for easier debugging (Add this to config.php for production use)
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

require_once "config.php"; // Include database configuration

$item_details = null;
$error_message = "";
$success_message = "";
$item_id = $_GET['id'] ?? null;
$current_user = $_SESSION["username"]; // Get the username of the logged-in auditor

// --- Helper Function to Fetch Item Details ---
function fetch_item_details($pdo, $item_id) {
    $sql_fetch = "
        SELECT 
            i.*,
            d.dept_name,
            d.officer_in_charge
        FROM inventory i
        JOIN departments d ON i.dept_id = d.dept_id
        WHERE i.item_id = :item_id
    ";
    
    // Using try-catch block for robust error handling
    try {
        if ($stmt_fetch = $pdo->prepare($sql_fetch)) {
            $stmt_fetch->bindParam(':item_id', $item_id, PDO::PARAM_INT);
            if ($stmt_fetch->execute() && $stmt_fetch->rowCount() == 1) {
                return $stmt_fetch->fetch(PDO::FETCH_ASSOC);
            }
        }
    } catch (PDOException $e) {
        // Log or display database error
        error_log("Database Error in fetch_item_details: " . $e->getMessage());
    }
    return null;
}

// Ensure a valid item ID is provided
if (!$item_id || !is_numeric($item_id)) {
    $error_message = "Invalid or missing inventory item ID. Please ensure the URL contains ?id=X.";
} else {
    // Cast ID to integer for safety, although PDO handles binding
    $item_id = (int)$item_id; 
    
    // Fetch details before POST attempt
    $item_details = fetch_item_details($pdo, $item_id);

    if (!$item_details) {
        $error_message = "Inventory item not found or associated department is missing.";
    }
}

// --- Handle Form Submission (POST Request for Verification) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($error_message) && $item_details) {
    
    // The NOW() function is correct if verification_date is DATETIME (recommended fix)
    $sql_update = "
        UPDATE inventory SET 
            verified_by = :verified_by, 
            verification_date = NOW() 
        WHERE item_id = :item_id
    ";

    try {
        if ($stmt = $pdo->prepare($sql_update)) {
            $stmt->bindParam(':verified_by', $current_user, PDO::PARAM_STR);
            $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $success_message = "Item **#{$item_id}** successfully verified by **{$current_user}** on " . date("Y-m-d H:i:s") . ".";
                
                // Re-fetch details to show the updated status immediately
                $item_details = fetch_item_details($pdo, $item_id); 
            } else {
                $error_message = "Database Error: Failed to execute verification update. (Check config.php and column type)";
            }
            unset($stmt);
        }
    } catch (PDOException $e) {
        $error_message = "Verification failed due to a database error: " . $e->getMessage();
    }
}

unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Inventory Item - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 600px; padding: 30px; margin: 50px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
        .detail-row { border-bottom: 1px solid #eee; padding: 8px 0; }
        .detail-label { font-weight: bold; color: #555; }
        .verified-text { color: #28a745; font-weight: bold; }
        .unverified-text { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4"><i class="fas fa-clipboard-check"></i> Physical Verification Audit</h3>
        
        <?php 
        if(!empty($success_message)){
            echo '<div class="alert alert-success" role="alert">' . $success_message . '</div>';
        }
        if(!empty($error_message)){
            echo '<div class="alert alert-danger" role="alert">' . $error_message . '</div>';
        }
        ?>

        <?php if ($item_details && empty($error_message)): ?>
            
            <h5 class="mb-3">Item Details (ID #<?php echo htmlspecialchars($item_id); ?>)</h5>
            
            <div class="card p-3 mb-4 border-primary">
                <div class="detail-row">
                    <span class="detail-label">Description:</span>
                    <?php echo htmlspecialchars($item_details['description']); ?>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Quantity:</span>
                    <?php echo htmlspecialchars($item_details['quantity']); ?>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Condition:</span>
                    <?php echo htmlspecialchars($item_details['item_condition']); ?>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Department:</span>
                    <?php echo htmlspecialchars($item_details['dept_name']); ?>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Location Detail:</span>
                    <?php echo htmlspecialchars($item_details['dept_location'] ?? 'N/A'); ?>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Action Required:</span>
                    <?php echo htmlspecialchars($item_details['action_required'] ?? 'None'); ?>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Last Verified:</span>
                    <?php if ($item_details['verified_by']): ?>
                        <span class="verified-text">
                            Yes, by **<?php echo htmlspecialchars($item_details['verified_by']); ?>** on <?php echo htmlspecialchars($item_details['verification_date']); ?>
                        </span>
                    <?php else: ?>
                        <span class="unverified-text">
                            No (Needs Verification)
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <?php 
            // Check if item is currently verified or was just successfully verified
            $is_verified = !empty($item_details['verified_by']); 
            ?>
            
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . htmlspecialchars($item_id); ?>" method="post" class="mt-4">
                <input type="hidden" name="confirm_verification" value="1">

                <?php if (!$is_verified): ?>
                    <div class="alert alert-warning">
                        Clicking the button below confirms you have physically verified this item's quantity and condition match the details above. Your username (**<?php echo htmlspecialchars($current_user); ?>**) and the current time will be recorded.
                    </div>
                    <button type="submit" class="btn btn-warning btn-lg btn-block"><i class="fas fa-check-circle"></i> Confirm Verification Now</button>
                <?php else: ?>
                    <div class="alert alert-info">
                        This item was last verified by **<?php echo htmlspecialchars($item_details['verified_by']); ?>**. If you need to re-verify it now, use the button below.
                    </div>
                    <button type="submit" class="btn btn-outline-warning btn-lg btn-block"><i class="fas fa-redo"></i> Force Re-Verification</button>
                <?php endif; ?>

            </form>
            
            <a href="view_inventory.php" class="btn btn-secondary mt-3 btn-block"><i class="fas fa-arrow-left"></i> Back to Inventory List</a>
        
        <?php endif; ?>

    </div>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>