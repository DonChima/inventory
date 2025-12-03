<?php
// Start session and check for login status
session_start();
// Check if the user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// NOTE: Ensure 'config.php' establishes a PDO connection named $pdo.
require_once "config.php"; 

$total_departments = null;
$total_items = null;
$items_bad_condition = null;
$condition_data_json = '[]'; 
$error_in_stats = false; // Flag to check if any major error occurred

/**
 * Function to safely execute a query and return a scalar value using PDO.
 * @param PDO $pdo The PDO database connection object.
 * @param string $sql The SQL query to execute.
 * @return int|null The fetched count as an integer, or null on error.
 */
function get_count($pdo, $sql) {
    global $error_in_stats;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetchColumn();
        // Use 0 if the query is valid but returns no rows/sum (i.e., table is empty)
        return $result !== false ? (int)$result : 0; 
    } catch (PDOException $e) {
        error_log("Database Error in get_count: " . $e->getMessage());
        $error_in_stats = true; // Set flag on error
        return null; // Return null to indicate a connection/query error
    }
}

// --- 1. Fetch Dashboard Statistics ---
$total_departments = get_count($pdo, "SELECT COUNT(*) FROM departments");
$total_items = get_count($pdo, "SELECT COALESCE(SUM(quantity), 0) FROM inventory"); 
$items_bad_condition = get_count($pdo, "SELECT COALESCE(SUM(quantity), 0) FROM inventory WHERE item_condition = 'Bad'");


// --- 2. Fetch Item Condition Breakdown for Chart ---
$item_conditions = [];
$sql_conditions = "SELECT item_condition, SUM(quantity) as count FROM inventory GROUP BY item_condition";
try {
    $stmt_cond = $pdo->prepare($sql_conditions);
    $stmt_cond->execute();
    $item_conditions = $stmt_cond->fetchAll(PDO::FETCH_ASSOC);
    
    $condition_data_json = json_encode($item_conditions);

} catch (PDOException $e) {
    error_log("Database Error: Could not fetch conditions for chart. " . $e->getMessage());
    $error_in_stats = true;
    $condition_data_json = '[]'; 
}


// --- 3. Fetch the 5 Most Recent Items Added ---
$recent_items = [];
$sql_recent = "
    SELECT 
        i.description, 
        i.quantity, 
        i.date_acquired, 
        d.dept_name 
    FROM inventory i
    JOIN departments d ON i.dept_id = d.dept_id
    ORDER BY i.item_id DESC
    LIMIT 5
";
try {
    $stmt_recent = $pdo->prepare($sql_recent);
    $stmt_recent->execute();
    $recent_items = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database Error: Could not fetch recent items. " . $e->getMessage());
    $error_in_stats = true;
}

// Close the database connection
unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>

    <style>
        body { font: 16px sans-serif; background-color: #f8f9fa; }
        .text-primary-brand { color: #007bff !important; } 

        .sidebar { 
            position: fixed; 
            top: 0; 
            bottom: 0; 
            left: 0; 
            z-index: 1000; 
            padding: 48px 0 0; 
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1); 
            background-color: #343a40; 
            color: white;
        }
        .sidebar-sticky { position: relative; top: 0; height: calc(100vh - 48px); padding-top: .5rem; overflow-x: hidden; overflow-y: auto; }
        .sidebar .nav-link { font-weight: 500; color: #adb5bd; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { color: #ffffff; background-color: rgba(255, 255, 255, 0.1); border-radius: 5px; }
        .main-content { padding-top: 20px; }
        
        /* Dashboard Card Styles */
        .stat-card { transition: transform 0.2s; cursor: pointer; border-left: 5px solid; } 
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 16px rgba(0,0,0,.1); }

        /* Custom Card Border Styles - Adjusted warning to danger for 'Bad' items */
        .border-left-primary { border-left-color: #007bff !important; }
        .border-left-success { border-left-color: #28a745 !important; }
        .border-left-danger { border-left-color: #dc3545 !important; } 
        
        /* Style for the Generate Report button within the sidebar */
        .sidebar .nav-item .btn {
            width: 90%; 
            margin: 5px auto 10px auto; 
            display: block;
            text-align: left;
        }

        /* Responsive adjustments for mobile/smaller screens */
        @media (max-width: 768px) {
            .sidebar { position: relative; padding: 0; height: auto; margin-bottom: 20px; box-shadow: none; }
            .sidebar-header { display: none; } 
            .col-md-2 { flex: 0 0 100%; max-width: 100%; }
            .col-md-10 { margin-left: 0 !important; }
            .main-content { padding-left: 15px; padding-right: 15px; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-box"></i> Inventory</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#topNav" aria-controls="topNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <span class="navbar-text mr-3">
                        Welcome, <strong><?php echo htmlspecialchars($_SESSION["username"]); ?></strong>!
                    </span>
                </li>
                <li class="nav-item">
                    <a class="btn btn-outline-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-2 d-none d-md-block sidebar">
                <div class="sidebar-sticky">
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>MANAGEMENT</span>
                    </h6>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="view_inventory.php">
                                <i class="fas fa-list-alt"></i>Search and Verify 
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="add_inventory.php">
                                <i class="fas fa-plus-circle"></i> Add New Item
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory_view.php">
                                <i class="fas fa-search"></i> View and Verify Item
                            </a>
                        </li>
						<li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-search"></i>Search by items and departments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports_view1.php">
                                <i class="fas fa-search"></i> Inventory Management
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>LOCATIONS & PEOPLE</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link" href="add_department.php">
                                <i class="fas fa-sitemap"></i> Add Department
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_departments.php">
                                <i class="fas fa-sitemap"></i> Manage Department
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="user_management.php">
                                <i class="fas fa-users"></i> Manage User 
                            </a>
                        </li>
                    </ul>
                    
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>REPORTS</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php"> 
                                <i class="fas fa-chart-bar"></i> Brief Report
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports1.php"> 
                                <i class="fas fa-chart-bar"></i> Interactive Report
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports_view.php"> 
                                <i class="fas fa-file-invoice"></i> Comprehensive Report
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="export.php?action=generate" class="btn btn-info" 
                               onclick="return confirmReportGeneration();">
                               <i class="fas fa-file-export"></i> Generate CSV/Excel
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            <main role="main" class="col-md-9 ml-sm-auto col-lg-10 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Inventory Overview</h1>
                    <?php if ($error_in_stats): ?>
                        <div class="alert alert-danger p-2 m-0" role="alert">
                           <i class="fas fa-exclamation-circle"></i> Error fetching some data. Check logs.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2 stat-card bg-white">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            <a href="view_inventory.php"> Total Assets in Stock </a>
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php 
                                            echo $total_items !== null ? number_format($total_items) : 'N/A'; 
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-boxes fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2 stat-card bg-white">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            <a href="manage_departments.php"> Registered Locations/Departments </a>
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?php 
                                            echo $total_departments !== null ? number_format($total_departments) : 'N/A'; 
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-sitemap fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6 mb-4">
                        <a href="inventory_conditions.php?condition=Bad" class="text-decoration-none">
                            <div class="card border-left-danger shadow h-100 py-2 stat-card bg-white">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                                Items in "**Bad**" Condition (Urgent)
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php 
                                                echo $items_bad_condition !== null ? number_format($items_bad_condition) : 'N/A'; 
                                                ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-lg-4 mb-4">
                        <a href="inventory_conditions.php" class="text-decoration-none">
                            <div class="card shadow h-100 stat-card">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary-brand">
                                        <i class="fas fa-chart-pie"></i> Asset Condition Breakdown 
                                        <small class="text-muted">(Click for Detail)</small>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="chart-area" style="height: 300px;">
                                        <canvas id="conditionPieChart"></canvas>
                                        

[Inventory Condition Pie Chart]

                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-lg-8 mb-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary-brand"><i class="fas fa-clock"></i> Recent Inventory Activity (Last 5)</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm">
                                        <thead>
                                            <tr>
                                                <th>Description</th>
                                                <th>Quantity</th>
                                                <th>Department</th>
                                                <th>Acquired Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($recent_items) && !$error_in_stats): ?>
                                                <tr><td colspan="4" class="text-center text-muted">No inventory items added yet.</td></tr>
                                            <?php elseif ($error_in_stats): ?>
                                                <tr><td colspan="4" class="text-center text-danger">Error fetching recent activity.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($recent_items as $item): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                                                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                                        <td><?php echo htmlspecialchars($item['dept_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($item['date_acquired']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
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
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary-brand"><i class="fas fa-bolt"></i> Quick Actions</h6>
                            </div>
                            <div class="card-body d-flex flex-wrap justify-content-start">
                                <a href="add_inventory.php" class="btn btn-primary mr-3 mb-2"><i class="fas fa-plus"></i> Add New Item</a>
                                <a href="reports_view.php" class="btn btn-success mr-3 mb-2"><i class="fas fa-file-invoice"></i> View Comprehensive Report</a>
                                <a href="view_inventory.php" class="btn btn-warning mr-3 mb-2"><i class="fas fa-check"></i> Verification Audit</a>
                                 <a href="reports.php" class="btn btn-primary mr-3 mb-2"><i class="fas fa-plus"></i>Brief Report</a>
                                <a href="reports1.php" class="btn btn-danger mr-3 mb-2"><i class="fas fa-check"></i>Interactive Report</a>
                                <a href="add_department.php" class="btn btn-info mr-3 mb-2"><i class="fas fa-map-marked-alt"></i> Register New Location</a>
                                <a href="export.php?action=generate" class="btn btn-secondary mr-3 mb-2" 
                                   onclick="return confirmReportGeneration();">
                                   <i class="fas fa-download"></i> Download Full Report (CSV)
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        /**
         * Prompts the user for confirmation before generating a large report.
         * @returns {boolean} True if the user confirms, false otherwise.
         */
        function confirmReportGeneration() {
            return confirm("Are you sure you want to generate the full inventory report? This may take a moment.");
        }

        document.addEventListener('DOMContentLoaded', function() {
            // PHP data is securely embedded here
            const rawData = <?php echo $condition_data_json; ?>;
            
            // Check if there is data to display
            if (rawData.length > 0) {
                const labels = rawData.map(item => item.item_condition);
                const counts = rawData.map(item => item.count);
                
                // Define colors for consistency: using Bootstrap colors
                const colors = {
                    'Good': '#28a745',     // Success
                    'Fair': '#ffc107',     // Warning
                    'Bad': '#dc3545',      // Danger
                    'Unknown': '#6c757d',  // Secondary
                    'New': '#007bff'       // Primary
                };

                const backgroundColors = labels.map(label => colors[label] || colors['Unknown']);

                const ctx = document.getElementById('conditionPieChart').getContext('2d');
                new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: counts,
                            backgroundColor: backgroundColors,
                            hoverBackgroundColor: backgroundColors.map(c => c + 'CC'), // Subtle hover effect
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        legend: {
                            position: 'bottom',
                            labels: {
                                fontColor: '#343a40'
                            }
                        },
                        tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {
                                    const dataset = data.datasets[tooltipItem.datasetIndex];
                                    const total = dataset.data.reduce((a, b) => Number(a) + Number(b), 0);
                                    const currentValue = dataset.data[tooltipItem.index];
                                    const percentage = Math.round((currentValue/total) * 100);
                                    return `${data.labels[tooltipItem.index]}: ${currentValue} (${percentage}%)`;
                                }
                            }
                        }
                    }
                });
            } else {
                // If no data, replace the chart area with a message
                const chartContainer = document.getElementById('conditionPieChart').parentElement;
                chartContainer.innerHTML = `
                    <div class="d-flex align-items-center justify-content-center" style="height: 300px;">
                        <p class="text-center text-muted m-0 p-3">
                            <i class="fas fa-exclamation-circle"></i> No inventory data to display conditions.
                            ${<?php echo $error_in_stats ? ' " (Database error)" ' : ' "" ' ?>}
                        </p>
                    </div>
                `;
            }
        });
    </script>
</body>
</html>