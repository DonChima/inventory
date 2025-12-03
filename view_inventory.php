<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

$inventory_items = [];
$departments = [];
$search_term = $_GET['search'] ?? '';
$dept_filter = $_GET['dept_filter'] ?? '';
$status_filter = $_GET['status_filter'] ?? '';

// --- 1. Fetch Departments for Filter Dropdown ---
try {
    $stmt_dept = $pdo->query("SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC");
    $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching departments: " . $e->getMessage());
}

// --- 2. Build Dynamic Inventory Query ---
$sql_inventory = "
    SELECT 
        i.item_id, 
        i.description, 
        i.quantity, 
        i.item_condition, 
        i.date_acquired,
        i.dept_location,
        i.action_required,
        i.verified_by,
        i.verification_date,
        d.dept_name,
        d.officer_in_charge
    FROM inventory i
    JOIN departments d ON i.dept_id = d.dept_id
    WHERE 1=1
";
$params = [];

// Apply Search Filter
if (!empty($search_term)) {
    $sql_inventory .= " AND (i.description LIKE :search OR d.dept_name LIKE :search)";
    $params[':search'] = '%' . $search_term . '%';
}

// Apply Department Filter
if (!empty($dept_filter) && is_numeric($dept_filter)) {
    $sql_inventory .= " AND i.dept_id = :dept_id";
    $params[':dept_id'] = (int)$dept_filter;
}

// Apply Condition/Status Filter
if (!empty($status_filter)) {
    if ($status_filter === 'UNVERIFIED') {
        $sql_inventory .= " AND i.verified_by IS NULL";
    } else {
        // Filter by item condition (New, Good, Bad)
        $sql_inventory .= " AND i.item_condition = :condition";
        $params[':condition'] = $status_filter;
    }
}

$sql_inventory .= " ORDER BY d.dept_name ASC, i.item_id DESC";

// --- 3. Execute Query and Fetch Data ---
try {
    $stmt_inventory = $pdo->prepare($sql_inventory);
    $stmt_inventory->execute($params);
    $inventory_items = $stmt_inventory->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching inventory items: " . $e->getMessage());
}

unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Listing - Inventory Management System</title>
    <!-- Bootstrap 4 and Font Awesome for professional UI/UX -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 16px sans-serif; background-color: #f8f9fa; }
        .main-container { padding: 20px; }
        /* Style for better visibility of table overflow on small screens */
        .table-responsive { overflow-x: auto; }
        .verified-badge { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 4px; }
        .unverified-badge { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 4px; }
    </style>
</head>
<body>
    <?php include 'nav_menu.php'; // Placeholder for sidebar/top nav ?>
    
    <div class="main-container">
        <h2 class="mb-4"><i class="fas fa-list-alt"></i> Audit & Verification</h2>
        
        <!-- --- Filter and Search Bar --- -->
        <div class="card shadow mb-4">
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="GET">
                    <div class="form-row align-items-end">
                        
                        <!-- Search Input -->
                        <div class="form-group col-md-4">
                            <label for="search">Search Description/Department</label>
                            <input type="text" name="search" id="search" class="form-control" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Enter item name or department">
                        </div>
                        
                        <!-- Department Filter -->
                        <div class="form-group col-md-3">
                            <label for="dept_filter">Filter by Department</label>
                            <select name="dept_filter" id="dept_filter" class="form-control">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['dept_id']; ?>" <?php echo ($dept_filter == $dept['dept_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['dept_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Status/Condition Filter -->
                        <div class="form-group col-md-3">
                            <label for="status_filter">Filter by Status</label>
                            <?php $conditions = ['New', 'Good', 'Bad', 'UNVERIFIED']; ?>
                            <select name="status_filter" id="status_filter" class="form-control">
                                <option value="">All Statuses</option>
                                <?php foreach ($conditions as $cond): ?>
                                    <option value="<?php echo $cond; ?>" <?php echo ($status_filter == $cond) ? 'selected' : ''; ?>>
                                        <?php echo ($cond === 'UNVERIFIED' ? 'Needs Verification' : $cond . ' Condition'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="form-group col-md-2">
                            <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-filter"></i> Filter</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- --- Inventory Table --- -->
        <?php if (empty($inventory_items)): ?>
            <div class="alert alert-info text-center">
                No inventory items found matching your criteria.
            </div>
        <?php else: ?>
            <p class="text-muted">Showing **<?php echo count($inventory_items); ?>** item(s) found.</p>
            <div class="table-responsive shadow-sm bg-white p-3 rounded">
                <table class="table table-striped table-hover table-sm">
                    <thead class="thead-dark">
                        <tr>
                            <th>ID</th>
                            <th>Description</th>
                            <th>Qty</th>
                            <th>Condition</th>
                            <th>Department</th>
                            <th>Location</th>
                            <th>Acquired</th>
                            <th>Verification Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventory_items as $item): 
                            // Determine badge style based on condition
                            $condition_class = '';
                            if ($item['item_condition'] == 'New') $condition_class = 'badge-success';
                            else if ($item['item_condition'] == 'Good') $condition_class = 'badge-info';
                            else $condition_class = 'badge-danger';
                        ?>
                        <tr>
                            <td><?php echo $item['item_id']; ?></td>
                            <td><?php echo htmlspecialchars($item['description']); ?></td>
                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                            <td><span class="badge <?php echo $condition_class; ?>"><?php echo htmlspecialchars($item['item_condition']); ?></span></td>
                            <td><?php echo htmlspecialchars($item['dept_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['dept_location'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($item['date_acquired']); ?></td>
                            <td>
                                <?php if ($item['verified_by']): ?>
                                    <span class="verified-badge" title="Verified by <?php echo htmlspecialchars($item['verified_by']); ?> on <?php echo htmlspecialchars($item['verification_date']); ?>">
                                        <i class="fas fa-check-circle"></i> Verified
                                    </span>
                                <?php else: ?>
                                    <span class="unverified-badge">
                                        <i class="fas fa-times-circle"></i> Unverified
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <!-- Edit Link (WIP) -->
                                <a href="edit_inventory.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Item Details"><i class="fas fa-edit"></i></a>
                                
                                <!-- Verification/Audit Link (WIP) -->
                                <a href="verify_item.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-outline-warning ml-1" title="Mark as Verified"><i class="fas fa-clipboard-check"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>