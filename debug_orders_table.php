<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo "Not logged in";
    exit();
}

require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Debug</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table { border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>

<h2>Order Debug Information</h2>

<h3>Current User Info</h3>
<p>User ID: <?php echo htmlspecialchars($user_id); ?></p>
<p>Username: <?php echo htmlspecialchars($_SESSION['username'] ?? 'N/A'); ?></p>

<h3>Database Orders Table Check</h3>
<?php
try {
    // Check total orders in database
    $totalStmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $totalOrders = $totalStmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Total orders in database:</strong> " . $totalOrders['total'] . "</p>";
    
    // Check orders for this user
    $userStmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
    $userStmt->execute([$user_id]);
    $userOrdersCount = $userStmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Your orders in database:</strong> " . $userOrdersCount['total'] . "</p>";
    
    // Show all orders in database
    echo "<h3>All Orders in Database</h3>";
    $allStmt = $pdo->query("SELECT o.*, u.username, m.menu_name FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN menu m ON o.menu_id = m.id ORDER BY o.id DESC LIMIT 20");
    $allOrders = $allStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($allOrders) > 0) {
        echo "<table>";
        echo "<tr><th>Order ID</th><th>User ID</th><th>Username</th><th>Menu ID</th><th>Menu Name</th><th>Status</th><th>Date</th></tr>";
        foreach ($allOrders as $order) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($order['id']) . "</td>";
            echo "<td>" . htmlspecialchars($order['user_id']) . "</td>";
            echo "<td>" . htmlspecialchars($order['username'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($order['menu_id']) . "</td>";
            echo "<td>" . htmlspecialchars($order['menu_name'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($order['order_status']) . "</td>";
            echo "<td>" . htmlspecialchars($order['order_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>No orders found in database!</p>";
    }
    
    // Show user's orders
    echo "<h3>Your Orders</h3>";
    $userOrdersStmt = $pdo->prepare("SELECT o.*, m.menu_name, m.meal_type FROM orders o LEFT JOIN menu m ON o.menu_id = m.id WHERE o.user_id = ? ORDER BY o.id DESC");
    $userOrdersStmt->execute([$user_id]);
    $userOrders = $userOrdersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($userOrders) > 0) {
        echo "<table>";
        echo "<tr><th>Order ID</th><th>Menu ID</th><th>Menu Name</th><th>Meal Type</th><th>Status</th><th>Date</th></tr>";
        foreach ($userOrders as $order) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($order['id']) . "</td>";
            echo "<td>" . htmlspecialchars($order['menu_id']) . "</td>";
            echo "<td>" . htmlspecialchars($order['menu_name'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($order['meal_type'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($order['order_status']) . "</td>";
            echo "<td>" . htmlspecialchars($order['order_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>No orders found for this user!</p>";
    }

    // Check menu table
    echo "<h3>Available Menus (First 10)</h3>";
    $menuStmt = $pdo->query("SELECT * FROM menu ORDER BY id DESC LIMIT 10");
    $menus = $menuStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($menus) > 0) {
        echo "<table>";
        echo "<tr><th>Menu ID</th><th>Menu Name</th><th>Day</th><th>Meal Type</th><th>Date</th></tr>";
        foreach ($menus as $menu) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($menu['id']) . "</td>";
            echo "<td>" . htmlspecialchars($menu['menu_name']) . "</td>";
            echo "<td>" . htmlspecialchars($menu['day']) . "</td>";
            echo "<td>" . htmlspecialchars($menu['meal_type']) . "</td>";
            echo "<td>" . htmlspecialchars($menu['menu_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>No menus found in database!</p>";
    }

} catch (Exception $e) {
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<h3>Test Insert</h3>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_insert'])) {
    try {
        // Get first available menu
        $menuStmt = $pdo->query("SELECT id FROM menu LIMIT 1");
        $menu = $menuStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($menu) {
            $insertStmt = $pdo->prepare("INSERT INTO orders (user_id, menu_id, menu_name, order_status) VALUES (?, ?, ?, 'pending')");
            
            // Get menu name
            $getMenuStmt = $pdo->prepare("SELECT menu_name FROM menu WHERE id = ?");
            $getMenuStmt->execute([$menu['id']]);
            $menuData = $getMenuStmt->fetch(PDO::FETCH_ASSOC);
            
            $insertStmt->execute([$user_id, $menu['id'], $menuData['menu_name']]);
            echo "<p class='success'>✓ Test order inserted successfully! Order ID: " . $pdo->lastInsertId() . "</p>";
        } else {
            echo "<p class='error'>No menu available to insert order</p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>Insert Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}
?>

<form method="POST">
    <button type="submit" name="test_insert" value="1">Insert Test Order</button>
</form>

<p><a href="userpage.php">Back to User Page</a></p>

</body>
</html>
