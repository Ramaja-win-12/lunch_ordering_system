<?php
require 'config/database.php';
try {
    $pdo->exec('ALTER TABLE orders DROP INDEX unique_user_menu');
    echo "Dropped unique_user_menu index\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
