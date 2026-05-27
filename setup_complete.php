<?php
/**
 * Complete Database Setup - Run once to initialize everything
 * Access: http://localhost/setup_complete.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'lunch_ordering_system';

echo "<h2>🔧 Complete Database Setup</h2>";

try {
    // Step 1: Connect without database
    $pdo = new PDO("mysql:host=$dbHost", $dbUser, $dbPass);
    echo "<p>✓ Connected to MySQL</p>";

    // Step 2: Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbName");
    echo "<p>✓ Database created/exists</p>";

    // Step 3: Select database
    $pdo->exec("USE $dbName");
    echo "<p>✓ Database selected</p>";

    // Step 4: Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('employee', 'student', 'admin') DEFAULT 'employee',
            department VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "<p>✓ Users table created</p>";

    // Step 5: Create menu table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS menu (
            id INT PRIMARY KEY AUTO_INCREMENT,
            menu_name VARCHAR(100) NOT NULL,
            description TEXT,
            menu_date DATE NOT NULL,
            day ENUM('monday','tuesday','wednesday','thursday','friday','saturday','sunday') DEFAULT 'monday',
            meal_type ENUM('breakfast','lunch','dinner') DEFAULT 'lunch',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "<p>✓ Menu table created</p>";

    // Step 6: Create orders table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            menu_id INT NOT NULL,
            quantity INT DEFAULT 1,
            order_status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
            order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (menu_id) REFERENCES menu(id)
        )
    ");
    echo "<p>✓ Orders table created</p>";

    // Step 7: Clear existing data (optional)
    $pdo->exec("DELETE FROM orders");
    $pdo->exec("DELETE FROM menu");
    $pdo->exec("DELETE FROM users");
    echo "<p>✓ Cleared existing data</p>";

    // Step 8: Insert admin user
    $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
    $pdo->exec("INSERT INTO users (username, email, password, role, department) 
               VALUES ('admin', 'admin@example.com', '$adminPass', 'admin', 'Management')");
    echo "<p>✓ Admin user created (username: admin, password: admin123)</p>";

    // Step 9: Insert sample users
    $johnPass = password_hash('john123', PASSWORD_BCRYPT);
    $pdo->exec("INSERT INTO users (username, email, password, role, department) 
               VALUES ('john', 'john@example.com', '$johnPass', 'employee', 'IT')");
    echo "<p>✓ User 'john' created (password: john123)</p>";

    $sarahPass = password_hash('sarah123', PASSWORD_BCRYPT);
    $pdo->exec("INSERT INTO users (username, email, password, role, department) 
               VALUES ('sarah', 'sarah@example.com', '$sarahPass', 'student', 'Engineering')");
    echo "<p>✓ User 'sarah' created (password: sarah123)</p>";

    // Step 10: Insert sample menus for this week
    $today = new DateTime();
    $monday = (clone $today)->modify('Monday this week');
    
    $menus = [
        ['Monday', 'breakfast', 'Eggs & Toast', 'Scrambled eggs with buttered toast'],
        ['Monday', 'lunch', 'Grilled Chicken', 'Grilled chicken with rice and vegetables'],
        ['Monday', 'dinner', 'Beef Stew', 'Beef stew with potatoes and carrots'],
        
        ['Tuesday', 'breakfast', 'Pancakes', 'Fluffy pancakes with syrup and butter'],
        ['Tuesday', 'lunch', 'Fish & Chips', 'Fried fish with potato chips and coleslaw'],
        ['Tuesday', 'dinner', 'Pasta Carbonara', 'Creamy pasta with eggs and bacon'],
        
        ['Wednesday', 'breakfast', 'Oatmeal', 'Oatmeal with fruits and honey'],
        ['Wednesday', 'lunch', 'Vegetable Stir Fry', 'Mixed vegetables stir-fried with tofu'],
        ['Wednesday', 'dinner', 'Grilled Fish', 'Grilled fish with lemon and herbs'],
        
        ['Thursday', 'breakfast', 'Bacon & Eggs', 'Bacon and fried eggs with toast'],
        ['Thursday', 'lunch', 'Chicken Biryani', 'Spiced chicken rice with yogurt'],
        ['Thursday', 'dinner', 'Vegetable Curry', 'Mixed vegetables in curry sauce'],
        
        ['Friday', 'breakfast', 'French Toast', 'French toast with maple syrup'],
        ['Friday', 'lunch', 'Roasted Lamb', 'Roasted lamb with garlic and herbs'],
        ['Friday', 'dinner', 'Spaghetti Bolognese', 'Spaghetti with meat sauce'],
    ];

    $dayMap = ['Monday' => 'monday', 'Tuesday' => 'tuesday', 'Wednesday' => 'wednesday', 'Thursday' => 'thursday', 'Friday' => 'friday'];
    $menuCount = 0;

    foreach ($menus as $menu) {
        list($dayName, $mealType, $menuName, $desc) = $menu;
        $dayDate = (clone $monday)->modify("+{$dayMap[$dayName]}");
        if ($dayName !== 'Monday') {
            $dayDate = (clone $monday)->modify("+" . (array_search($dayName, array_keys($dayMap))) . " days");
        }
        $dateStr = $dayDate->format('Y-m-d');
        $dayLower = strtolower($dayName);

        $pdo->exec("INSERT INTO menu (menu_name, description, menu_date, day, meal_type) 
                   VALUES ('$menuName', '$desc', '$dateStr', '$dayLower', '$mealType')");
        $menuCount++;
    }
    echo "<p>✓ Inserted $menuCount sample menus</p>";

    // Step 11: Insert sample orders
    $pdo->exec("INSERT INTO orders (user_id, menu_id, quantity, order_status) 
               VALUES (2, 1, 1, 'pending')");
    $pdo->exec("INSERT INTO orders (user_id, menu_id, quantity, order_status) 
               VALUES (2, 2, 1, 'pending')");
    $pdo->exec("INSERT INTO orders (user_id, menu_id, quantity, order_status) 
               VALUES (3, 5, 2, 'completed')");
    echo "<p>✓ Inserted sample orders</p>";

    echo "<hr>";
    echo "<h3 style='color: green;'>✅ Setup Complete!</h3>";
    echo "<p><strong>Test Users:</strong></p>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> username: <code>admin</code> | password: <code>admin123</code></li>";
    echo "<li><strong>Employee:</strong> username: <code>john</code> | password: <code>john123</code></li>";
    echo "<li><strong>Student:</strong> username: <code>sarah</code> | password: <code>sarah123</code></li>";
    echo "</ul>";
    echo "<p><a href='homepage.html' style='font-size:16px; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>Go to Login →</a></p>";

} catch (PDOException $e) {
    echo "<h3 style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
    echo "<p>Make sure:</p>";
    echo "<ul>";
    echo "<li>MySQL is running</li>";
    echo "<li>Your credentials (root/blank) are correct</li>";
    echo "<li>Check <code>config/database.php</code> for connection settings</li>";
    echo "</ul>";
}
?>
