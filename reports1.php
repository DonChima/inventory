<?php
// Start session and check for login status
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php"; // Database connection file

$chart_data = [];
$dept_summary_data = [];
$total_inventory_value = 0.00;
$total_quantity = 0;
$error_in_reports = false;

// --- 1. Fetch Item Condition Breakdown ---
// Uses the 'New', 'Good', 'Bad' conditions from your schema
$sql_conditions = "
    SELECT 
        item_condition, 
        SUM(quantity) AS count
    FROM 
        inventory 
    GROUP BY 
        item_condition
";
try {
    $stmt_cond = $pdo->prepare($sql_conditions);
    $stmt_cond->execute();
    $chart_data['conditions'] = $stmt_cond->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Interactive Report Error (Conditions): " . $e->getMessage());
    $error_in_reports = true;
}

// --- 2. Fetch Department Summary (Quantity and Value) ---
// Calculates the total value by multiplying quantity by price
$sql_dept_summary = "
    SELECT 
        d.dept_name, 
        SUM(i.quantity) AS total_items,
        SUM(i.quantity * i.price) AS total_value
    FROM 
        inventory i
    JOIN 
        departments d ON i.dept_id = d.dept_id
    GROUP BY 
        d.dept_name
    ORDER BY 
        total_value DESC
";
try {
    $stmt_dept = $pdo->prepare($sql_dept_summary);
    $stmt_dept->execute();
    $dept_summary_data = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);

    // Calculate Grand Totals
    foreach ($dept_summary_data as $row) {
        $total_inventory_value += $row['total_value'];
        $total_quantity += $row['total_items'];
    }

} catch (PDOException $e) {
    error_log("Interactive Report Error (Department Summary): " . $e->getMessage());
    $error_in_reports = true;
}

unset($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Inventory Report</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>

    <style>
        body { background-color: #f8f9fa; }
        .container-fluid { padding-top: 30px; }
        .stat-card { border-left: 5px solid #007bff; }
        .chart-container { height: 400px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom">
        <h2><i class="fas fa-chart-line"></i> Interactive Inventory Report</h2>
        <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php if ($error_in_reports): ?>
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-triangle"></i> An error occurred while fetching some report data. Please check the logs.
        </div>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6 mb-4">
            <div class="card shadow h-100 py-2 stat-card">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Assets in Inventory (Units)</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?php echo number_format($total_quantity); ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card shadow h-100 py-2 stat-card border-left-success">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Estimated Total Inventory Value</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?php echo 'N' . number_format($total_inventory_value, 2); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-pie"></i> Asset Condition Breakdown</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="conditionPieChart"></canvas>
                        

[Inventory Condition Pie Chart]

                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-bar"></i> Inventory Value by Department</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="deptValueBarChart"></canvas>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-table"></i> Department Inventory Summary</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Department Name</th>
                                    <th>Total Items (Units)</th>
                                    <th>Total Value (N)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dept_summary_data)): ?>
                                    <tr><td colspan="3" class="text-center text-muted">No department data found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($dept_summary_data as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['dept_name']); ?></td>
                                            <td><?php echo number_format($row['total_items']); ?></td>
                                            <td><?php echo 'N' . number_format($row['total_value'], 2); ?></td>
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

</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
<script>
document.addEventListener('DOMContentLoaded', function() {

    // --- 1. Asset Condition Pie Chart ---
    const conditionData = <?php echo json_encode($chart_data['conditions'] ?? []); ?>;
    if (conditionData.length > 0) {
        const labels = conditionData.map(item => item.item_condition);
        const counts = conditionData.map(item => item.count);
        
        // Define colors based on the limited enum: 'New', 'Good', 'Bad'
        const colors = {
            'Good': '#28a745',     // Success
            'New': '#007bff',      // Primary
            'Bad': '#dc3545'       // Danger
        };

        const backgroundColors = labels.map(label => colors[label] || '#6c757d');

        const ctxPie = document.getElementById('conditionPieChart').getContext('2d');
        new Chart(ctxPie, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: counts,
                    backgroundColor: backgroundColors,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'bottom' },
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
    }

    // --- 2. Department Value Bar Chart ---
    const deptSummaryData = <?php echo json_encode($dept_summary_data); ?>;
    if (deptSummaryData.length > 0) {
        const labels = deptSummaryData.map(item => item.dept_name);
        const values = deptSummaryData.map(item => item.total_value);
        
        const ctxBar = document.getElementById('deptValueBarChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Total Value ($)',
                    data: values,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true,
                            callback: function(value, index, values) {
                                return '$' + value.toLocaleString(); // Format Y-axis ticks as currency
                            }
                        }
                    }]
                },
                tooltips: {
                    callbacks: {
                        label: function(tooltipItem, data) {
                            const label = data.datasets[tooltipItem.datasetIndex].label || '';
                            return label + ': $' + tooltipItem.yLabel.toLocaleString();
                        }
                    }
                }
            }
        });
    }

});
</script>

</body>
</html>