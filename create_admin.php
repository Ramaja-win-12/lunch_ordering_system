<?php
require_once 'config/database.php'; // hii ndio connection yako

// Create or update admin account with desired credentials
$desiredUsername = 'admin';
$desiredEmail = 'admin@gmail.com';
$desiredPasswordPlain = 'admin2025';
$desiredRole = 'admin';

// Check if a user with this username exists
$check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$check_stmt->execute([$desiredUsername]);
$existing = $check_stmt->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    // update the existing user
    $hashed = password_hash($desiredPasswordPlain, PASSWORD_BCRYPT);
    $upd = $pdo->prepare("UPDATE users SET email = ?, password = ?, role = ? WHERE id = ?");
    $upd->execute([$desiredEmail, $hashed, $desiredRole, $existing['id']]);
    echo "Existing user updated to admin successfully.";
} else {
    // insert new admin
    $hashed = password_hash($desiredPasswordPlain, PASSWORD_BCRYPT);
    $insert_stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, department) VALUES (?, ?, ?, ?, ?)");
    $insert_stmt->execute([$desiredUsername, $desiredEmail, $hashed, $desiredRole, 'IT']);
    echo "Admin user created successfully.";
}
?>
