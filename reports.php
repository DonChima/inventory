<?php
session_start();
// Load Composer Autoloader for modern dependency management (e.g., phpdotenv)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

require_once "config.php";

// Check if the user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Initialize report variables
$global_summary = [
    'total_skus' => 0,
    'total_quantity' => 0,
    // total_value removed
];
$department_summary = [];
$condition_summary = []; 
$low_stock_items = [];
$error_message = "";

try {
    // --- 1. Global Summary: Calculate total SKUs and Quantity (VALUE REMOVED) ---
    $sql_global = "SELECT 
        COUNT(item_id) AS total_skus, 
        SUM(quantity) AS total_quantity
        FROM inventory";
    
    $stmt_global = $pdo->query($sql_global);
    if ($stmt_global->rowCount() > 0) {
        $summary_raw = $stmt_global->fetch(PDO::FETCH_ASSOC);
        $global_summary['total_skus'] = (int)($summary_raw['total_skus'] ?? 0);
        $global_summary['total_quantity'] = (int)($summary_raw['total_quantity'] ?? 0);
        // total_value retrieval removed
    }
    unset($stmt_global);

    // --- 2. Breakdown by Department: Quantity and SKUs per department ---
    $sql_dept = "SELECT 
        d.dept_name AS department_name, 
        COUNT(i.item_id) AS department_skus,
        SUM(i.quantity) AS department_quantity
        FROM inventory i
        LEFT JOIN departments d ON i.dept_id = d.dept_id
        GROUP BY d.dept_name
        ORDER BY department_quantity DESC"; 
    
    $stmt_dept = $pdo->query($sql_dept);
    $department_summary = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
    unset($stmt_dept);

    // --- 3. Condition Breakdown: Count SKUs by condition ---
    $sql_condition = "SELECT 
        item_condition, 
        COUNT(item_id) AS count_skus
        FROM inventory
        GROUP BY item_condition";

    $stmt_condition = $pdo->query($sql_condition);
    $conditions = ['New' => 0, 'Good' => 0, 'Bad' => 0];
    
    while ($row = $stmt_condition->fetch(PDO::FETCH_ASSOC)) {
        if (isset($conditions[$row['item_condition']])) {
             $conditions[$row['item_condition']] = (int)$row['count_skus'];
        }
    }
    $condition_summary = $conditions;
    unset($stmt_condition);

    // --- 4. Low Stock Items: Identify items below the threshold (< 5) ---
    // NOTE: Price field removed from selection
    $sql_low = "SELECT 
        i.item_id, i.description, i.quantity, d.dept_name AS department_name 
        FROM inventory i
        LEFT JOIN departments d ON i.dept_id = d.dept_id
        WHERE i.quantity < 5
        ORDER BY i.quantity ASC, i.description ASC";
    
    $stmt_low = $pdo->query($sql_low);
    $low_stock_items = $stmt_low->fetchAll(PDO::FETCH_ASSOC);
    unset($stmt_low);

} catch (PDOException $e) {
    error_log("Inventory Report Database Error: " . $e->getMessage());
    $error_message = "A system error occurred while generating the report. Check logs for details.";
}

unset($pdo);

// Helper function for condition badge color mapping
function get_condition_class($condition) {
    switch ($condition) {
        case 'New':
            return 'primary';
        case 'Good':
            return 'success';
        case 'Bad':
            return 'danger';
        default:
            return 'secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Reports - Summary</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
        body { font: 16px sans-serif; background-color: #f8f9fa; }
        .main-container { padding: 30px; max-width: 1300px; margin: auto; }
        .card-summary { text-align: center; }
        .summary-value { font-size: 2rem; font-weight: 700; }
        .summary-title { font-size: 0.9rem; text-transform: uppercase; color: #6c757d; }
    </style>
</head>
<body>
    <div class="main-container">
        
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
            <h1 class="mb-0"><i class="fas fa-chart-line"></i> Inventory Report</h1>
            <div>
                <a href="dashboard.php" class="btn btn-primary me-2"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                <a href="logout.php" class="btn btn-warning"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger shadow-sm" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="row mb-5 justify-content-center">
            
            <div class="col-md-6 mb-3">
                <div class="card shadow card-summary h-100 border-info border-2">
                    <div class="card-body">
                        <p class="summary-title">Total Units in Stock</p>
                        <p class="summary-value text-info">
                            <?php echo number_format($global_summary['total_quantity']); ?>
                        </p>
                        <small class="text-muted">The aggregate number of all physical inventory units.</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <div class="card shadow card-summary h-100 border-primary border-2">
                    <div class="card-body">
                        <p class="summary-title">Unique Inventory Items (SKUs)</p>
                        <p class="summary-value text-primary">
                            <?php echo number_format($global_summary['total_skus']); ?>
                        </p>
                        <small class="text-muted">The number of different item records managed.</small>
                    </div>
                </div>
            </div>
            
            </div>

        <div class="row mb-4">
            
            <div class="col-md-7 mb-4">
                <div class="card shadow h-100">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-sitemap"></i> Units & SKUs by Department</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($department_summary)): ?>
                            <p class="p-3 text-muted">No departments with inventory found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Department</th>
                                            <th class="text-end">Units (Quantity)</th>
                                            <th class="text-end">Unique SKUs</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($department_summary as $dept): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($dept['department_name'] ?? 'Unassigned'); ?></td>
                                                <td class="text-end"><?php echo number_format($dept['department_quantity']); ?></td>
                                                <td class="text-end"><?php echo number_format($dept['department_skus']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-5 mb-4">
                <div class="card shadow h-100">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-heartbeat"></i> Inventory Health (SKUs by Condition)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Condition</th>
                                        <th class="text-end">Unique Items (SKUs)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    foreach ($condition_summary as $condition => $count): 
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-<?php echo get_condition_class($condition); ?>"><?php echo $condition; ?></span>
                                            </td>
                                            <td class="text-end"><?php echo number_format($count); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Low Stock Warning (Threshold < 5)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($low_stock_items)): ?>
                            <div class="alert alert-success mb-0 rounded-0 border-0">
                                <i class="fas fa-check-circle"></i> **Great news!** No items are currently below the critical stock threshold.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Item Name</th>
                                            <th>Department</th>
                                            <th class="text-end">Quantity</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($low_stock_items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['description']); ?></td>
                                                <td><?php echo htmlspecialchars($item['department_name'] ?? 'N/A'); ?></td>
                                                <td class="text-end font-weight-bold text-danger"><?php echo number_format($item['quantity']); ?></td>
                                                <td class="text-end">
                                                    <a href="edit_item.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-outline-info" title="Edit">
                                                        <i class="fas fa-box"></i> Edit
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>