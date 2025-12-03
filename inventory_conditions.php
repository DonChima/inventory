<?php
// Start session and check for login status
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Include database configuration

// --- Pagination Constants ---
$items_per_page = 20;

// Get the current page number from the URL, default to 1
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $items_per_page;

// Define all specific conditions
$conditions = ['New', 'Good', 'Bad']; 

// Get the condition from the URL parameter. If invalid, default to 'Good'.
$active_condition = isset($_GET['condition']) && in_array($_GET['condition'], $conditions) 
    ? htmlspecialchars($_GET['condition']) 
    : 'Good';


// --- 1. Fetch ALL condition counts for the tab labels (Counting RECORDS/STOCK ITEMS) ---
// We count the number of rows/records (item_id), not the sum of quantity.
$condition_counts = [];
$total_items_in_active_condition = 0;

// Query to get counts for all conditions (for tabs)
$sql_counts = "SELECT item_condition, COUNT(item_id) as count FROM inventory GROUP BY item_condition";

try {
    $stmt_counts = $pdo->query($sql_counts);
    $results = $stmt_counts->fetchAll(PDO::FETCH_ASSOC);
    foreach ($results as $row) {
        $condition_counts[$row['item_condition']] = $row['count'];
    }
} catch (PDOException $e) {
    error_log("Database Error: Could not fetch condition counts. " . $e->getMessage());
}

// Initialize counts for conditions that might not have inventory (to display '0')
foreach ($conditions as $c) {
    if (!isset($condition_counts[$c])) {
        $condition_counts[$c] = 0;
    }
}

// Set the total count for the active condition
$total_items_in_active_condition = $condition_counts[$active_condition];

// Calculate total pages for the active condition
$total_pages = ceil($total_items_in_active_condition / $items_per_page);

// Handle page overshoot
if ($current_page > $total_pages && $total_pages > 0) {
    // If the user tries to access a page that doesn't exist, we reset offset to 0 
    // to prevent errors, though a redirect might be better in a full production app.
    $current_page = 1;
    $offset = 0;
}


// --- 2. Fetch PAGINATED inventory data for the ACTIVE tab (Detailed records) ---
$inventory_items = [];
// NOTE: The detailed selection query remains the same as it needs the item's quantity for the table.
$sql = "
    SELECT 
        i.item_id, 
        i.description, 
        i.quantity, 
        i.date_acquired, 
        i.item_condition,
        d.dept_name
    FROM inventory i
    JOIN departments d ON i.dept_id = d.dept_id
    WHERE i.item_condition = :condition
    ORDER BY i.date_acquired DESC
    LIMIT :limit OFFSET :offset
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":condition", $active_condition, PDO::PARAM_STR);
    $stmt->bindParam(":limit", $items_per_page, PDO::PARAM_INT);
    $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    $inventory_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database Error: Could not fetch paginated inventory items. " . $e->getMessage());
    $error_message = "An error occurred while fetching data.";
}

// Function to determine CSS class for the condition tab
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

// Close connection
unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory by Condition</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 16px sans-serif; background-color: #f8f9fa; }
        .tab-content { border: 1px solid #dee2e6; border-top: none; padding: 15px; background-color: white; }
        .nav-link.active { font-weight: bold; }
        .text-primary-brand { color: #17a2b8 !important; } 
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-box"></i> Inventory Manager</a>
        <span class="navbar-text ml-auto">
            Welcome, <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong>!
        </span>
    </nav>

    <div class="container mt-5">
        <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 pb-2 mb-4 border-bottom">
            <h1 class="h2">Inventory Details by Condition</h1>
            <a href="dashboard.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>

        <ul class="nav nav-tabs" id="conditionTabs" role="tablist">
            <?php foreach ($conditions as $condition): ?>
                <?php 
                    $is_active = ($condition === $active_condition);
                    $count = $condition_counts[$condition]; 
                ?>
                <li class="nav-item">
                    <a class="nav-link 
                        <?php echo $is_active ? 'active' : ''; ?> 
                        text-<?php echo get_condition_class($condition); ?>"
                        href="inventory_conditions.php?condition=<?php echo $condition; ?>&page=1"
                        >
                        <i class="fas fa-circle" style="font-size: 0.7em;"></i>
                        **<?php echo $condition; ?>** (<?php echo number_format($count); ?>)
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" role="tabpanel">
                <h3 class="mt-3 mb-4 text-<?php echo get_condition_class($active_condition); ?>">
                    Items in "**<?php echo $active_condition; ?>**" Condition 
                    <small class="text-muted">(Page <?php echo $current_page; ?> of <?php echo $total_pages > 0 ? $total_pages : 1; ?>)</small>
                </h3>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php elseif ($total_items_in_active_condition == 0): ?>
                    <div class="alert alert-info text-center">No inventory items found in the "**<?php echo $active_condition; ?>**" condition.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Description</th>
                                    <th>Quantity</th>
                                    <th>Department</th>
                                    <th>Acquired Date</th>
                                    <th>Condition</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory_items as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['item_id']); ?></td>
                                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                        <td><?php echo htmlspecialchars($item['dept_name']); ?></td>
                                        <td><?php echo htmlspecialchars($item['date_acquired']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo get_condition_class($item['item_condition']); ?>">
                                                <?php echo htmlspecialchars($item['item_condition']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <nav aria-label="Inventory Pagination">
                        <ul class="pagination justify-content-center">
                            
                            <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" 
                                   href="inventory_conditions.php?condition=<?php echo $active_condition; ?>&page=<?php echo $current_page - 1; ?>">
                                   Previous
                                </a>
                            </li>
                            
                            <?php 
                            $start_page = max(1, $current_page - 2);
                            $end_page = min($total_pages, $current_page + 2);
                            
                            if ($start_page > 1) { echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; }
                            
                            for ($p = $start_page; $p <= $end_page; $p++): ?>
                                <li class="page-item <?php echo ($p == $current_page) ? 'active' : ''; ?>">
                                    <a class="page-link" 
                                       href="inventory_conditions.php?condition=<?php echo $active_condition; ?>&page=<?php echo $p; ?>">
                                       <?php echo $p; ?>
                                    </a>
                                </li>
                            <?php endfor; 
                            
                            if ($end_page < $total_pages) { echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; }
                            ?>

                            <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" 
                                   href="inventory_conditions.php?condition=<?php echo $active_condition; ?>&page=<?php echo $current_page + 1; ?>">
                                   Next
                                </a>
                            </li>
                        </ul>
                    </nav>

                <?php endif; ?>
            </div>
        </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>