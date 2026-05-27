<?php
require_once 'config/database.php';
header('Content-Type: application/json');

$type = strtolower(trim($_GET['type'] ?? 'daily'));

try {
	switch ($type) {
		case 'daily':
			$where = "DATE(o.order_date) = CURDATE()";
			break;
		case 'weekly':
			$where = "o.order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
			break;
		case 'monthly':
			$where = "MONTH(o.order_date) = MONTH(CURDATE()) AND YEAR(o.order_date) = YEAR(CURDATE())";
			break;
		case 'quarterly':
			$where = "QUARTER(o.order_date) = QUARTER(CURDATE()) AND YEAR(o.order_date) = YEAR(CURDATE())";
			break;
		case 'semi annually':
		case 'semi-annually':
		case 'semiannually':
			$where = "o.order_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
			break;
		case 'annually':
		case 'annual':
			$where = "YEAR(o.order_date) = YEAR(CURDATE())";
			break;
		default:
			$where = "DATE(o.order_date) = CURDATE()";
	}

	$sql = "SELECT u.username AS name, m.menu_name, o.order_date
			FROM orders o
			LEFT JOIN users u ON o.user_id = u.id
			LEFT JOIN menu m ON o.menu_id = m.id
			WHERE " . $where . "
			ORDER BY o.order_date DESC";

	$stmt = $pdo->query($sql);
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	echo json_encode($rows);

} catch (PDOException $e) {
	http_response_code(500);
	echo json_encode(['error' => 'Server error', 'details' => $e->getMessage()]);
}

?>
   