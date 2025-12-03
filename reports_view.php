<?php
// Start session and check for login status
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Database connection file

$inventory_data = [];
$departments = [];
$error_message = null;

// Array of valid conditions based on your ENUM definition
$valid_conditions = ['New', 'Good', 'Bad']; 

// --- 1. Fetch All Departments for Filter Dropdown ---
try {
    $stmt_dept = $pdo->query("SELECT dept_id, dept_name FROM departments ORDER BY dept_name");
    $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Department Fetch Error: " . $e->getMessage());
    $error_message = "Could not load departments for filters.";
}

// --- 2. Initialize Filter Variables ---
$filter_dept_id = $_GET['dept_id'] ?? '';
$filter_condition = $_GET['condition'] ?? '';
$filter_date_start = $_GET['date_start'] ?? '';
$filter_date_end = $_GET['date_end'] ?? '';


// --- 3. Comprehensive Database Query with Filters (COLUMNS CORRECTED) ---
$sql = "
    SELECT 
        d.dept_name, 
        i.description, 
        i.quantity, 
        i.item_condition, 
        i.date_acquired, 
        i.dept_location,       -- CORRECTED COLUMN NAME
        i.remarks, 
        i.action_required, 
        i.item_id
    FROM 
        inventory i
    JOIN 
        departments d ON i.dept_id = d.dept_id
    WHERE 1=1 
";

$params = [];

// Apply Department Filter
if (!empty($filter_dept_id)) {
    $sql .= " AND i.dept_id = :dept_id";
    $params[':dept_id'] = $filter_dept_id;
}

// Apply Condition Filter
if (!empty($filter_condition) && in_array($filter_condition, $valid_conditions)) {
    $sql .= " AND i.item_condition = :condition";
    $params[':condition'] = $filter_condition;
}

// Apply Date Range Filter (Start Date)
if (!empty($filter_date_start)) {
    $sql .= " AND i.date_acquired >= :date_start";
    $params[':date_start'] = $filter_date_start;
}

// Apply Date Range Filter (End Date)
if (!empty($filter_date_end)) {
    $sql .= " AND i.date_acquired <= :date_end";
    $params[':date_end'] = $filter_date_end;
}

// Final Ordering
$sql .= " ORDER BY d.dept_name, i.description";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $inventory_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Report Data Error: " . $e->getMessage());
    // Display only a generic error to the user for security
    $error_message = "Could not load filtered inventory data. Please check logs for details.";
}

unset($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprehensive Inventory Report</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.22/css/jquery.dataTables.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/1.6.5/css/buttons.dataTables.min.css">

    <style>
        body { background-color: #f8f9fa; }
        .container-fluid { padding-top: 30px; }
        .table-responsive { margin-top: 20px; }
        /* Style for DataTables elements */
        #inventoryReport_wrapper { margin-top: 20px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom">
        <h2><i class="fas fa-file-invoice"></i> Comprehensive Inventory Report</h2>
        <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo $error_message; ?>
        </div>
    <?php else: ?>
        
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter"></i> Filter Report Data</h6>
            </div>
            <div class="card-body">
                <form method="GET" action="reports_view.php" class="form-row align-items-end">
                    
                    <div class="form-group col-md-3">
                        <label for="dept_id">Department</label>
                        <select id="dept_id" name="dept_id" class="form-control">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['dept_id']); ?>" 
                                    <?php echo ($filter_dept_id == $dept['dept_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['dept_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group col-md-2">
                        <label for="condition">Condition</label>
                        <select id="condition" name="condition" class="form-control">
                            <option value="">All Conditions</option>
                            <?php foreach ($valid_conditions as $cond): ?>
                                <option value="<?php echo htmlspecialchars($cond); ?>" 
                                    <?php echo ($filter_condition == $cond) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cond); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group col-md-2">
                        <label for="date_start">Date Acquired (Start)</label>
                        <input type="date" id="date_start" name="date_start" class="form-control" 
                            value="<?php echo htmlspecialchars($filter_date_start); ?>">
                    </div>

                    <div class="form-group col-md-2">
                        <label for="date_end">Date Acquired (End)</label>
                        <input type="date" id="date_end" name="date_end" class="form-control" 
                            value="<?php echo htmlspecialchars($filter_date_end); ?>">
                    </div>

                    <div class="form-group col-md-3">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Apply Filters</button>
                        <a href="reports_view.php" class="btn btn-secondary ml-2"><i class="fas fa-sync-alt"></i> Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($inventory_data)): ?>
            <div class="alert alert-warning" role="alert">
                <i class="fas fa-exclamation-triangle"></i> No inventory items found matching the current filter criteria.
            </div>
        <?php else: ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Filtered Asset Details (<?php echo count($inventory_data); ?> Records)</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="inventoryReport" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Dept/Location</th>
                                    <th>Item Description</th>
                                    <th>Quantity</th>
                                    <th>Condition</th>
                                    <th>Date Acquired</th>
                                    <th>Location Detail</th> <th>Remarks</th>
                                    <th>Action Required</th>
                                    <th>Item ID</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory_data as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['dept_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($item['description'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($item['quantity'] ?? 0); ?></td>
                                        <td>
                                            <?php 
                                                $condition_class = 'badge-secondary';
                                                if ($item['item_condition'] == 'Good' || $item['item_condition'] == 'New') {
                                                    $condition_class = 'badge-success';
                                                } elseif ($item['item_condition'] == 'Bad') {
                                                    $condition_class = 'badge-danger';
                                                }
                                            ?>
                                            <span class="badge <?php echo $condition_class; ?>"><?php echo htmlspecialchars($item['item_condition'] ?? 'N/A'); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($item['date_acquired'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($item['dept_location'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($item['remarks'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($item['action_required'] ?? 'None'); ?></td>
                                        <td><?php echo htmlspecialchars($item['item_id'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <?php 
                        $export_params = http_build_query([
                            'action' => 'generate',
                            'dept_id' => $filter_dept_id,
                            'condition' => $filter_condition,
                            'date_start' => $filter_date_start,
                            'date_end' => $filter_date_end
                        ]);
                        ?>
                        <a href="export.php?<?php echo $export_params; ?>" class="btn btn-success" onclick="return confirm('Generate an Excel/CSV file with the CURRENTLY FILTERED data?');">
                            <i class="fas fa-file-excel"></i> Export Filtered Data to Excel (CSV)
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.10.22/js/jquery.dataTables.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/1.6.5/js/dataTables.buttons.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/1.6.5/js/buttons.html5.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/1.6.5/js/buttons.print.min.js"></script>


<script>
$(document).ready( function () {
    $('#inventoryReport').DataTable({
        "scrollX": true, 
        "pageLength": 25,
        dom: 'lBfrtip',
        buttons: [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ]
    });
} );
</script>

</body>
</html>