<?php
// Start session and ensure user is logged in
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    // Optionally redirect back to dashboard or login, but since this is an export script, 
    // a simple error and exit might be cleaner if headers haven't been sent.
    if (headers_sent()) {
        echo "Error: You must be logged in to download data.";
    } else {
        header("location: login.php");
    }
    exit;
}

require_once "config.php"; // Include database configuration

// --- 1. Set CSV Headers for Download ---
// Prevent caching
header('Pragma: public');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Cache-Control: private', false); 

// Set the content type to CSV
header('Content-Type: text/csv');

// Set the filename
$filename = 'inventory_export_' . date('Ymd_His') . '.csv';
header('Content-Disposition: attachment; filename="' . $filename . '";');

// --- 2. Query Data ---
$sql_export = "
    SELECT 
        i.item_id, 
        i.description, 
        i.quantity, 
        i.item_condition, 
        i.date_acquired,
        d.dept_name,
        i.dept_location,
        i.remarks,
        i.action_required,
        i.verified_by,
        i.verification_date
    FROM inventory i
    JOIN departments d ON i.dept_id = d.dept_id
    ORDER BY d.dept_name ASC, i.item_id ASC
";

try {
    $stmt = $pdo->prepare($sql_export);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // --- 3. Open Output Stream and Generate CSV ---
    $output = fopen('php://output', 'w');

    if (!empty($results)) {
        // Output CSV Headers (Column Names)
        $headers = array_keys($results[0]);
        // Clean up column names for readability (optional step)
        $display_headers = array_map(function($header) {
            return ucwords(str_replace('_', ' ', $header));
        }, $headers);
        
        // Write the header row
        fputcsv($output, $display_headers);

        // Output Data Rows
        foreach ($results as $row) {
            // fputcsv handles escaping and quotes automatically
            fputcsv($output, $row);
        }
    } else {
        // Handle case where no data is found
        fputcsv($output, ['Status']);
        fputcsv($output, ['No inventory data found to export.']);
    }

    // Close the file stream
    fclose($output);

} catch (PDOException $e) {
    // Output an error message instead of the CSV file
    echo "Database Error: Failed to retrieve data for export.";
    error_log("Export Error: " . $e->getMessage());
}

// Ensure no other output is sent
unset($pdo);
exit; 
?>