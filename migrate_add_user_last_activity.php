<?php
/**
 * Migration: add `last_activity` column to `users` table if it doesn't exist
 * Run: php migrate_add_user_last_activity.php  OR visit http://localhost/migrate_add_user_last_activity.php
 */
require_once __DIR__ . '/config/database.php';

$col = 'last_activity';
$messages = [];
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = ?");
    $stmt->execute([DB_NAME, $col]);
    $exists = (bool) $stmt->fetchColumn();

    if ($exists) {
        $messages[] = "Column '$col' already exists.";
    } else {
        $sql = "ALTER TABLE `users` ADD COLUMN `$col` TIMESTAMP NULL DEFAULT NULL AFTER `updated_at`";
        $pdo->exec($sql);
        $messages[] = "Added column '$col'.";
    }

    $messages[] = 'Migration completed.';
} catch (PDOException $e) {
    $messages[] = 'Migration failed: ' . $e->getMessage();
}

header('Content-Type: text/plain; charset=utf-8');
echo implode("\n", $messages);

?>