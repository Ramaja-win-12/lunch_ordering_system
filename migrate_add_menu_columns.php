<?php
/**
 * Migration: add `day` and `meal_type` columns to `menu` table if they don't exist
 * Run: php migrate_add_menu_columns.php  OR visit http://localhost/migrate_add_menu_columns.php
 */
require_once __DIR__ . '/config/database.php';

$checks = [
    'day' => "ENUM('monday','tuesday','wednesday','thursday','friday','saturday','sunday') DEFAULT 'monday'",
    'meal_type' => "ENUM('breakfast','lunch','dinner') DEFAULT 'lunch'",
];

$messages = [];
try {
    foreach ($checks as $col => $definition) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'menu' AND COLUMN_NAME = ?");
        $stmt->execute([DB_NAME, $col]);
        $exists = (bool) $stmt->fetchColumn();

        if ($exists) {
            $messages[] = "Column '$col' already exists.";
            continue;
        }

        // Add column after menu_date
        $sql = "ALTER TABLE `menu` ADD COLUMN `$col` $definition AFTER `menu_date`";
        $pdo->exec($sql);
        $messages[] = "Added column '$col'.";
    }

    $messages[] = 'Migration completed.';
} catch (PDOException $e) {
    $messages[] = 'Migration failed: ' . $e->getMessage();
}

// Output results (plain text)
header('Content-Type: text/plain; charset=utf-8');
echo implode("\n", $messages);

?>
