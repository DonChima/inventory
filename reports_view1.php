<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

// --- 1. Filter and Data Initialization ---
$filter_dept_id = $_GET['dept_id'] ?? '';
$filter_condition = $_GET['condition'] ?? '';
$filter_date_start = $_GET['date_start'] ?? '';
$filter_date_end = $_GET['date_end'] ?? '';
$valid_conditions = ['New', 'Good', 'Bad'];

$departments = []; // For dropdown
$inventory_items = []; // For table display
$total_rows = 0;
$query_error = '';

// --- 2. Fetch Departments for Filter Dropdown ---
$sql_dept = "SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC";
try {
    $stmt_dept = $pdo->query($sql_dept);
    $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("DB ERROR fetching departments: " . $e->getMessage());
}


// --- 3. Construct and Execute Filtered Query ---

$sql_select = "
    SELECT 
        i.item_id, 
        i.description, 
        i.quantity, 
        i.price,
        i.item_condition, 
        i.date_acquired,
        d.dept_name,
        i.dept_location,
        i.remarks
    FROM inventory i
    JOIN departments d ON i.dept_id = d.dept_id
    WHERE 1=1 
";

$params = [];

// Apply Department Filter
if (!empty($filter_dept_id)) {
    $sql_select .= " AND i.dept_id = :dept_id";
    $params[':dept_id'] = $filter_dept_id;
}

// Apply Condition Filter
if (!empty($filter_condition) && in_array($filter_condition, $valid_conditions)) {
    $sql_select .= " AND i.item_condition = :condition";
    $params[':condition'] = $filter_condition;
}

// Apply Date Range Filter (Start Date)
if (!empty($filter_date_start)) {
    $sql_select .= " AND i.date_acquired >= :date_start";
    $params[':date_start'] = $filter_date_start;
}

// Apply Date Range Filter (End Date)
if (!empty($filter_date_end)) {
    $sql_select .= " AND i.date_acquired <= :date_end";
    $params[':date_end'] = $filter_date_end;
}

// Order the results
$sql_select .= " ORDER BY d.dept_name ASC, i.item_id ASC";


try {
    $stmt = $pdo->prepare($sql_select);
    $stmt->execute($params);
    $inventory_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total_rows = count($inventory_items);
} catch (PDOException $e) {
    $query_error = "Database Error: Failed to execute query. Check server logs.";
    error_log("Reports View Query Error: " . $e->getMessage());
}
unset($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Filtered Inventory Report - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 14px sans-serif; background-color: #f4f7f6; }
        .wrapper { width: 95%; max-width: 1400px; padding: 20px; margin: 20px auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,.05); }
        .table-responsive { overflow-x: auto; }
        .table th, .table td { white-space: nowrap; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h3 class="mb-4">📋 Filtered Inventory Report (<?php echo $total_rows; ?> Items)</h3>

        <!-- Navigation -->
        <div class="d-flex justify-content-between mb-4">
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-home"></i> Dashboard</a>
            <a href="reports.php" class="btn btn-info"><i class="fas fa-chart-bar"></i> View Interactive Report</a>
        </div>

        <!-- Session Status Message Display -->
        <?php 
        if (isset($_SESSION['status_message'])) {
            $alert_class = ($_SESSION['status_type'] === 'success') ? 'alert-success' : 'alert-danger';
            echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($_SESSION['status_message']);
            echo '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>';
            echo '</div>';
            // Clear the session variables after display
            unset($_SESSION['status_message']);
            unset($_SESSION['status_type']);
        }
        ?>

        <?php if (!empty($query_error)): ?>
            <div class="alert alert-danger"><?php echo $query_error; ?></div>
        <?php endif; ?>

        <!-- Filter Form -->
        <form method="get" class="mb-4 p-3 bg-light rounded shadow-sm">
            <div class="form-row">
                <!-- Department Filter -->
                <div class="form-group col-md-3">
                    <label>Department</label>
                    <select name="dept_id" class="form-control">
                        <option value="">All Departments</option>
                        <?php 
                        foreach ($departments as $dept) {
                            $selected = ($filter_dept_id == $dept['dept_id']) ? 'selected' : '';
                            echo '<option value="' . $dept['dept_id'] . '" ' . $selected . '>' . htmlspecialchars($dept['dept_name']) . '</option>';
                        }
                        ?>
                    </select>
                </div>

                <!-- Condition Filter -->
                <div class="form-group col-md-3">
                    <label>Condition</label>
                    <select name="condition" class="form-control">
                        <option value="">All Conditions</option>
                        <?php foreach ($valid_conditions as $cond): ?>
                            <option value="<?php echo $cond; ?>" <?php echo ($filter_condition == $cond) ? 'selected' : ''; ?>>
                                <?php echo $cond; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date Start Filter -->
                <div class="form-group col-md-2">
                    <label>Date Acquired (Start)</label>
                    <input type="date" name="date_start" class="form-control" value="<?php echo htmlspecialchars($filter_date_start); ?>">
                </div>

                <!-- Date End Filter -->
                <div class="form-group col-md-2">
                    <label>Date Acquired (End)</label>
                    <input type="date" name="date_end" class="form-control" value="<?php echo htmlspecialchars($filter_date_end); ?>">
                </div>
                
                <!-- Submit Button -->
                <div class="form-group col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-search"></i> Apply Filters</button>
                </div>
            </div>
        </form>

        <!-- Export Link -->
        <?php if ($total_rows > 0): ?>
            <div class="text-right mb-3">
                <?php 
                    // Pass current filters to the export script
                    $export_url = 'export.php?' . http_build_query($_GET);
                ?>
                <a href="<?php echo htmlspecialchars($export_url); ?>" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Download CSV Export (<?php echo $total_rows; ?> Items)
                </a>
            </div>
        <?php endif; ?>

        <!-- Inventory Table -->
        <div class="table-responsive">
            <?php if (!empty($inventory_items)): ?>
                <table class="table table-bordered table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th>ID</th>
                            <th>Description</th>
                            <th>Dept.</th>
                            <th>Location</th>
                            <th>Qty</th>
                            <th>Unit Price</th>
                            <th>Value</th>
                            <th>Condition</th>
                            <th>Acquired</th>
                            <th>Remarks</th>
                            <th>Actions</th> <!-- NEW ACTIONS COLUMN -->
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventory_items as $item): 
                            $value = $item['quantity'] * $item['price'];
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_id']); ?></td>
                                <td><?php echo htmlspecialchars($item['description']); ?></td>
                                <td><?php echo htmlspecialchars($item['dept_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['dept_location']); ?></td>
                                <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                <td>$<?php echo number_format($value, 2); ?></td>
                                <td><?php echo htmlspecialchars($item['item_condition']); ?></td>
                                <td><?php echo htmlspecialchars($item['date_acquired']); ?></td>
                                <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($item['remarks']); ?></td>
                                
                                <!-- ACTION BUTTONS -->
                                <td>
                                    <!-- Edit Button -->
                                    <a href="update_inventory.php?id=<?php echo $item['item_id']; ?>" 
                                       class="btn btn-sm btn-warning mb-1" 
                                       title="Edit Item">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <!-- Delete Button -->
                                    <a href="delete_inventory.php?id=<?php echo $item['item_id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       title="Delete Item">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-warning">No inventory items found matching the current filters.</div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Required JS for Bootstrap alerts (specifically the close button) -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>