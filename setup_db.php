<?php
/**
 * Database Setup Script - Run this once to initialize the database
 * Access via: http://localhost/setup_db.php
 */

// Read the SQL setup file
$sqlFile = __DIR__ . '/database_setup.sql';
if (!file_exists($sqlFile)) {
    die('Error: database_setup.sql not found!');
}

$sql = file_get_contents($sqlFile);

// Connection without specifying database first
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    echo "<h2>Running Database Setup...</h2>";
    
    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $count = 0;
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        try {
            $pdo->exec($statement);
            $count++;
            echo "<p style='color:green;'>✓ Executed statement $count</p>";
        } catch (PDOException $e) {
            // Ignore "already exists" errors
            if (strpos($e->getMessage(), 'already exists') === false) {
                echo "<p style='color:orange;'>Warning: " . htmlspecialchars($e->getMessage()) . "</p>";
            } else {
                echo "<p style='color:green;'>✓ Skipped (already exists)</p>";
            }
        }
    }
    
    echo "<hr>";
    echo "<h3 style='color:green;'>Database setup completed successfully!</h3>";
    echo "<p>You can now log in with:</p>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> username: <code>admin</code>, password: (check the setup file)</li>";
    echo "<li><strong>Employee:</strong> username: <code>john</code>, password: (check the setup file)</li>";
    echo "</ul>";
    echo "<p><a href='homepage.html'>Go to Login Page</a></p>";
    
} catch (PDOException $e) {
    die('<h2 style="color:red;">Database Connection Error</h2><p>' . htmlspecialchars($e->getMessage()) . '</p><p>Make sure MySQL is running and check config/database.php</p>');
}
?>
