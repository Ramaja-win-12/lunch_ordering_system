<?php
/**
 * Debug Script - Check database orders and admin table query
 * Access: http://localhost/debug_orders.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h2>🔍 Database & Admin Table Debug</h2>";

try {
    // Check 1: Count orders
    echo "<h3>1. Orders in Database</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM orders");
    $orderCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    echo "<p><strong>Total orders:</strong> $orderCount</p>";

    if ($orderCount > 0) {
        echo "<h4>Sample Orders (Raw Data):</h4>";
        $stmt = $pdo->query("SELECT * FROM orders LIMIT 5");
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>";
        print_r($orders);
        echo "</pre>";
    } else {
        echo "<p style='color:orange;'><strong>⚠️ No orders found!</strong> Run <a href='setup_complete.php'>setup_complete.php</a> first.</p>";
    }

    // Check 2: Test the admin query
    echo "<h3>2. Admin Table Query Test</h3>";
    echo "<p>Testing the exact query used in adminpage.php:</p>";
    
    $stmt = $pdo->query("SELECT o.id as order_id, o.user_id, o.menu_id, o.quantity, o.order_status, o.order_date,
        u.username, u.department, m.menu_name, m.meal_type
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN menu m ON o.menu_id = m.id
        ORDER BY o.order_date DESC");
    $adminOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Results from admin query:</strong> " . count($adminOrders) . " rows</p>";
    
    if (!empty($adminOrders)) {
        echo "<table border='1' cellpadding='10' style='width:100%; border-collapse: collapse;'>";
        echo "<thead style='background:#28a745; color:white;'>";
        echo "<tr><th>Order ID</th><th>User ID</th><th>Username</th><th>Department</th><th>Menu ID</th><th>Menu Name</th><th>Meal Type</th><th>Status</th><th>Order Date</th></tr>";
        echo "</thead>";
        echo "<tbody>";
        foreach ($adminOrders as $o) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($o['order_id']) . "</td>";
            echo "<td>" . htmlspecialchars($o['user_id']) . "</td>";
            echo "<td>" . htmlspecialchars($o['username'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($o['department'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($o['menu_id']) . "</td>";
            echo "<td>" . htmlspecialchars($o['menu_name'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($o['meal_type'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($o['order_status']) . "</td>";
            echo "<td>" . htmlspecialchars($o['order_date']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody>";
        echo "</table>";
    } else {
        echo "<p style='color:red;'><strong>❌ Admin query returned 0 rows!</strong></p>";
    }

    // Check 3: Verify users exist
    echo "<h3>3. Users in Database</h3>";
    $stmt = $pdo->query("SELECT id, username, department, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p><strong>Total users:</strong> " . count($users) . "</p>";
    if (!empty($users)) {
        echo "<table border='1' cellpadding='5'>";
        foreach ($users as $u) {
            echo "<tr><td>" . htmlspecialchars($u['id']) . "</td><td>" . htmlspecialchars($u['username']) . "</td><td>" . htmlspecialchars($u['department'] ?? '-') . "</td><td>" . htmlspecialchars($u['role']) . "</td></tr>";
        }
        echo "</table>";
    }

    // Check 4: Verify menus exist
    echo "<h3>4. Menus in Database</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM menu");
    $menuCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    echo "<p><strong>Total menus:</strong> $menuCount</p>";

    // Check 5: API endpoint test
    echo "<h3>5. Test API Endpoint</h3>";
    echo "<p>Try calling the API directly:</p>";
    echo "<code>GET /api/orders.php?action=get_all_orders</code>";
    echo "<p><a href='api/orders.php?action=get_all_orders' target='_blank' style='padding:8px 15px; background:#007bff; color:white; text-decoration:none; border-radius:4px;'>Test API →</a></p>";

    echo "<hr>";
    echo "<h3>📝 Summary</h3>";
    if ($orderCount > 0 && !empty($adminOrders)) {
        echo "<p style='color:green;'><strong>✅ Everything looks good!</strong></p>";
        echo "<p>Orders are in the database and the query works. Check the admin page with fresh login.</p>";
    } else {
        echo "<p style='color:red;'><strong>❌ Issues found:</strong></p>";
        echo "<ul>";
        if ($orderCount == 0) echo "<li>No orders in database - run <a href='setup_complete.php'>setup_complete.php</a></li>";
        if (empty($adminOrders)) echo "<li>Admin query not returning results - check database connection</li>";
        echo "</ul>";
    }

} catch (PDOException $e) {
    echo "<h3 style='color:red;'>❌ Database Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
