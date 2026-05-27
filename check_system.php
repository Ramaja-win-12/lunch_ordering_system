<?php
// System Status Check
echo "<h1>Lunch Ordering System - System Check</h1>";

// Check PHP version
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";

// Check if PDO is enabled
echo "<p><strong>PDO MySQL Extension:</strong> ";
echo extension_loaded('pdo_mysql') ? '<span style="color: green;">✓ Enabled</span>' : '<span style="color: red;">✗ Disabled</span>';
echo "</p>";

// Try database connection
require_once 'config/database.php';
echo "<p><strong>Database Connection:</strong>";
try {
    $test = $pdo->query("SELECT 1");
    echo ' <span style="color: green;">✓ Connected</span></p>';
    
    // Check tables
    echo "<p><strong>Database Tables:</strong></p>";
    $tables = $pdo->query("SHOW TABLES FROM lunch_ordering_system");
    $table_list = $tables->fetchAll(PDO::FETCH_COLUMN);
    
    if (!empty($table_list)) {
        echo "<ul>";
        foreach ($table_list as $table) {
            echo "<li>✓ " . htmlspecialchars($table) . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>No tables found. Please run database_setup.sql</p>";
    }
} catch (Exception $e) {
    echo ' <span style="color: red;">✗ Connection Failed</span></p>';
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<h3>Setup Instructions:</h3>";
echo "<ol>";
echo "<li>Open <strong>database_setup.sql</strong> in phpMyAdmin and execute it</li>";
echo "<li>Update config/database.php with your database credentials if needed</li>";
echo "<li>Go to <strong>homepage.html</strong> and test the login</li>";
echo "</ol>";
?>
