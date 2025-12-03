<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$inventory_items = [];
$error_message = "";

// SQL query to fetch all inventory items along with department details
// FIX APPLIED HERE: Changed 'd.dept_location' to 'i.dept_location'
$sql = "
    SELECT 
        i.item_id, 
        i.description, 
        i.quantity, 
        i.item_condition,
        i.verified_by,
        i.verification_date,
        i.dept_location,       -- CORRECTED: Getting location from inventory table
        d.dept_name
    FROM inventory i
    LEFT JOIN departments d ON i.dept_id = d.dept_id
    ORDER BY i.item_id DESC
";

if ($result = $pdo->query($sql)) {
    if ($result->rowCount() > 0) {
        $inventory_items = $result->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error_message = "No inventory items found in the database.";
    }
    unset($result);
} else {
    // You should add error logging here for real applications
    $error_message = "Database Error: Could not execute query to retrieve inventory. (Check SQL syntax and table structure)";
}

unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Dashboard - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .container-fluid { padding-top: 30px; padding-bottom: 30px; }
        .card { box-shadow: 0 4px 8px rgba(0,0,0,.05); border-radius: 8px; }
        .table-responsive { border-radius: 8px; }
        .table thead th { background-color: #007bff; color: white; border: none; }
        .status-verified { color: #28a745; font-weight: bold; }
        .status-unverified { color: #dc3545; font-weight: bold; }
        .btn-action { margin: 2px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><i class="fas fa-warehouse"></i> View  and Verify Iterms</h2>
            <div>
                <a href="dashboard.php" class="btn btn-outline-info mr-2"><i class="fas fa-building"></i>Back to Dashboard</a>
                <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
            </div>
        </div>

        <div class="alert alert-primary mb-4">
            Welcome, **<?php echo htmlspecialchars($_SESSION["username"]); ?>**! This table shows all assets. Click **Verify** to perform a physical audit.
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Asset Description</th>
                                <th>Quantity</th>
                                <th>Condition</th>
                                <th>Department</th>
                                <th>Location</th>
                                <th>Verification Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($inventory_items)): ?>
                                <?php foreach ($inventory_items as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['item_id']); ?></td>
                                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                        <td><?php echo htmlspecialchars($item['item_condition']); ?></td>
                                        <td><?php echo htmlspecialchars($item['dept_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($item['dept_location'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php if ($item['verified_by']): ?>
                                                <span class="status-verified" title="Last verified by <?php echo htmlspecialchars($item['verified_by']); ?> on <?php echo htmlspecialchars($item['verification_date']); ?>">
                                                    <i class="fas fa-check-circle"></i> Verified
                                                </span>
                                            <?php else: ?>
                                                <span class="status-unverified">
                                                    <i class="fas fa-times-circle"></i> Unverified
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <!-- Assuming your verify page is named verify.php (or verify_item.php) -->
                                            <a href="verify_item.php?id=<?php echo htmlspecialchars($item['item_id']); ?>" class="btn btn-warning btn-sm btn-action">
                                                <i class="fas fa-clipboard-check"></i> Verify
                                            </a>
                                            <!-- Placeholder for other actions like Edit/View Detail -->
                                            
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No inventory records available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>