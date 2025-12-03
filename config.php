<?php
// Load environment variables from .env file
require __DIR__ . '/vendor/autoload.php'; // Composer autoloader is needed here

// Use Dotenv to load the file
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad(); 

// Define constants using environment variables
define('DB_SERVER', $_ENV['DB_HOST']);
define('DB_USERNAME', $_ENV['DB_USER']);
define('DB_PASSWORD', $_ENV['DB_PASS']);
define('DB_NAME', $_ENV['DB_NAME']);
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8mb4'); 

// Connection string
$dsn = "mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

try {
    $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD);
    // Set PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Log the error securely and stop execution
    error_log("Connection failed: " . $e->getMessage());
    // NOTE: For security, avoid displaying database error messages to users.
    die("ERROR: Could not connect to the database. Check system logs for details."); 
}
?>