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

// Prevent blocking self
if ($id === (int)$_SESSION['user_id']) {
    $_SESSION['message'] = 'You cannot block yourself';
    header('Location: admin-user.php');
    exit();
}

try {
    // check existing value
    $stmt = $pdo->prepare('SELECT is_blocked FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $_SESSION['message'] = 'User not found';
        header('Location: admin-user.php');
        exit();
    }
    $new = $row['is_blocked'] ? 0 : 1;
    $u = $pdo->prepare('UPDATE users SET is_blocked = ? WHERE id = ?');
    $u->execute([$new, $id]);
    $_SESSION['message'] = $new ? 'User blocked' : 'User unblocked';
} catch (PDOException $e) {
    $_SESSION['message'] = 'Database error: ' . $e->getMessage();
}

header('Location: admin-user.php');
exit();
?>