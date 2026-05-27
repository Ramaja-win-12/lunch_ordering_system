<?php
session_start();  
require_once 'config/database.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // Validate input
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = 'Username and password are required';
        header('Location: index.html');
        exit();
    }
    
    try {
        // Query database for user
        $stmt = $pdo->prepare("SELECT id, username,department,phone_number, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verify password
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department'] = $user['department'];
            // Update last_activity so user appears online
            try {
                $u = $pdo->prepare('UPDATE users SET last_activity = NOW() WHERE id = ?');
                $u->execute([$user['id']]);
            } catch (PDOException $e) {
                // non-fatal: continue login even if update fails
            }
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: adminpage.php');
            } else {
                header('Location: userpage.php');
            }
            exit();
        } else {
            // Login failed
            $_SESSION['error'] = 'Invalid username or password';
            header('Location: index.html');
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Database error: ' . $e->getMessage();
        header('Location: index.html');
        exit();
    }
} else {
    // If not POST request, redirect to homepage
    header('Location: index.html');
    exit();
}
?>
