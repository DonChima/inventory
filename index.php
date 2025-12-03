<?php
// Start session and include configuration
session_start();
require_once "config.php";

// Check if the user is logged in, if not then redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// --- Flash Message Handling ---
$message = "";
$message_type = "";
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $message_type = $_SESSION['flash_type'] ?? 'success'; // Default to success
    
    // Clear the session variables immediately
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
}

// --- Search and Filtering Setup ---
$search_term = '';
$search_param = '';
$where_clause = '';

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    // Sanitize and store the search term
    $search_term = trim($_GET['search']);
    
    // Create the parameter for the SQL query (wrap in wildcards)
    $search_param = '%' . $search_term . '%';

    // *** CORRECTION: Use d.dept_name for searching department name ***
    $where_clause = " WHERE i.description LIKE :search_param OR d.dept_name LIKE :search_param ";
}

// --- Pagination Setup ---
$limit = 10; // Items per page
// Ensure the page number is set, is numeric, and defaults to 1
$page = (isset($_GET['page']) && is_numeric($_GET['page'])) ? (int)$_GET['page'] : 1;

// Calculate offset for the current page
$offset = ($page - 1) * $limit;

// --- Fetch Total Records Count (Filtered by search if applicable) ---
$total_records = 0;
try {
    // *** CORRECTION: Use d.dept_id for the JOIN condition ***
    $sql_count = "SELECT COUNT(i.item_id) 
                  FROM inventory i 
                  JOIN departments d ON i.dept_id = d.dept_id"
                  . $where_clause;

    if ($stmt_count = $pdo->prepare($sql_count)) {
        // Bind search parameter if a search is active
        if (!empty($where_clause)) {
            $stmt_count->bindParam(':search_param', $search_param, PDO::PARAM_STR);
        }

        if ($stmt_count->execute()) {
            $total_records = $stmt_count->fetchColumn();
        }
        unset($stmt_count);
    }
} catch (PDOException $e) {
    // Handle error during count query
    $message = "Error fetching total records count: " . $e->getMessage();
    $message_type = "danger";
    $total_records = 0; // Ensure records are 0 on error
}


$total_pages = ceil($total_records / $limit);
$current_page = $page;

// --- Fetch Inventory Data for Current Page (Filtered) ---
$inventory_items = [];
try {
    // *** CORRECTION: Use d.dept_id for JOIN and d.dept_name for department name ***
    $sql_items = "SELECT i.item_id AS id, i.description AS name, i.quantity, i.date_acquired, i.dept_id, i.price, d.dept_name AS department_name 
                  FROM inventory i
                  JOIN departments d ON i.dept_id = d.dept_id"
                  . $where_clause . 
                  " ORDER BY i.description ASC 
                  LIMIT :limit OFFSET :offset";
    
    $stmt_items = $pdo->prepare($sql_items);
    
    // Bind all necessary parameters
    if (!empty($where_clause)) {
        // Must bind the search parameter twice if used in WHERE clause
        $stmt_items->bindParam(':search_param', $search_param, PDO::PARAM_STR);
    }
    // Bind limit and offset as integers
    $stmt_items->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt_items->bindParam(':offset', $offset, PDO::PARAM_INT);

    if ($stmt_items->execute()) {
        $inventory_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($stmt_items);

} catch (PDOException $e) {
    // Handle error during data fetch query
    $message = "Error fetching inventory items: " . $e->getMessage();
    $message_type = "danger";
    $inventory_items = []; // Ensure the array is empty on error
}

// Close connection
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
        body { font: 16px sans-serif; background-color: #e9ecef; }
        .main-container { padding: 30px; max-width: 1200px; margin: auto; }
        .card-header-primary { background-color: #007bff; color: white; }
        .price-col { min-width: 120px; }
        .search-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="main-container">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0"><i class="fas fa-warehouse"></i> Search Item</h1>
            <div>
                <a href="add_inventory.php" class="btn btn-success mr-2"><i class="fas fa-plus"></i> Add New Item</a>
               
                <a href="dashboard.php" class="btn btn-info mr-2"><i class="fas fa-building"></i> Back to Dashboard</a>
                <a href="logout.php" class="btn btn-warning"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <p class="mb-4">Hello, <b><?php echo htmlspecialchars($_SESSION["username"]); ?></b>. Welcome to your inventory management system.</p>

        <?php 
        // Display Flash Messages
        if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-info-circle"></i> <?php echo $message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        <?php endif; ?>

        <div class="search-row">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="get" class="form-inline w-100">
                <div class="input-group w-100">
                    <input type="text" name="search" class="form-control form-control-lg shadow-sm" placeholder="Search by Item Name or Department..." value="<?php echo htmlspecialchars($search_term); ?>">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-primary shadow-sm"><i class="fas fa-search"></i> Search</button>
                        <?php if (!empty($search_term)): ?>
                            <a href="index.php" class="btn btn-secondary shadow-sm" title="Clear Search">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>


        <div class="card shadow">
            <div class="card-header card-header-primary d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    Current Stock Items 
                    <?php if (!empty($search_term)): ?>
                        <span class="badge badge-light ml-2">Filtered: "<?php echo htmlspecialchars($search_term); ?>"</span>
                    <?php endif; ?>
                    (Total Results: <?php echo $total_records; ?>)
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if ($total_records == 0 && empty($search_term)): ?>
                    <div class="alert alert-info m-3">
                        No inventory items found. Add a new item to get started.
                    </div>
                <?php elseif ($total_records == 0 && !empty($search_term)): ?>
                     <div class="alert alert-info m-3">
                        No inventory items found matching your search term "<?php echo htmlspecialchars($search_term); ?>".
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Description</th>
                                    <th>Department</th>
                                    <th>Quantity</th>
                                    <th class="price-col">Unit Price</th>
                                    <th>Date Acquired</th>
                                    <th style="min-width: 130px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory_items as $item): ?>
                                <tr>
                                    <td><?php echo $item['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($item['department_name']); ?></td>
                                    <td>
                                        <?php 
                                        echo number_format($item['quantity']);
                                        if ($item['quantity'] < 5) {
                                            echo ' <span class="badge badge-danger">LOW</span>';
                                        }
                                        ?>
                                    </td>
                                    <td class="price-col">$<?php echo number_format($item['price'], 2); ?></td>
                                    <td><?php echo date("Y-m-d", strtotime($item['date_acquired'])); ?></td>
                                    <td>
                                        <a href="edit_item.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary mr-1" title="Edit Item">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete_item.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger" title="Delete Item" onclick="return confirm('Are you sure you want to permanently delete item: <?php echo htmlspecialchars($item['name']); ?> (ID: <?php echo $item['id']; ?>)? This action cannot be undone.');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="card-footer py-3">
                <nav aria-label="Inventory Pagination">
                    <ul class="pagination justify-content-center mb-0">
                        <?php 
                        // Preserve search term in pagination links
                        $search_query = !empty($search_term) ? "&search=" . urlencode($search_term) : "";
                        ?>
                        <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $current_page - 1; ?><?php echo $search_query; ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span> Previous
                            </a>
                        </li>
                        
                        <?php 
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);
                        
                        if ($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?page=1' . $search_query . '">1</a></li>';
                            if ($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search_query; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; 
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . $search_query . '">' . $total_pages . '</a></li>';
                        }
                        ?>

                        <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $current_page + 1; ?><?php echo $search_query; ?>" aria-label="Next">
                                Next <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>

        </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>