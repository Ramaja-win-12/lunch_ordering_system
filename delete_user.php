<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['message'] = 'Invalid user id';
    header('Location: admin-user.php');
    exit();
}

// Prevent deleting self
if ($id === (int)$_SESSION['user_id']) {
    $_SESSION['message'] = 'You cannot delete yourself';
    header('Location: admin-user.php');
    exit();
}

try {
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $_SESSION['message'] = 'User deleted';
} catch (PDOException $e) {
    $_SESSION['message'] = 'Database error: ' . $e->getMessage();
}

header('Location: admin-user.php');
exit();
?>