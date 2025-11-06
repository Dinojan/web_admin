<?php
// migrate.php
/**
 * Usage:
 *   php migrate.php
 *
 * Reads all table definitions in database/tables/*.php
 * and creates them in the database defined in config/database.php
 */

echo "🔍 Loading configuration...\n";

$configPath = __DIR__ . '/config/database.php';
if (!file_exists($configPath)) {
    die("❌ config/database.php not found.\n");
}
require $configPath;

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database: " . DB_NAME . "\n\n";
} catch (PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage() . "\n");
}

$tablesDir = __DIR__ . '/database/tables';
if (!file_exists($tablesDir)) {
    die("❌ No tables directory found at database/tables\n");
}

$tableFiles = glob($tablesDir . '/*.php');
if (empty($tableFiles)) {
    die("⚠️ No table definition files found in database/tables\n");
}

foreach ($tableFiles as $file) {
    $table = include $file;

    if (!isset($table['table'], $table['columns'])) {
        echo "⚠️ Skipping invalid file: $file\n";
        continue;
    }

    $tableName = $table['table'];
    $columns = $table['columns'];

    $colsSql = [];
    foreach ($columns as $name => $definition) {
        $colsSql[] = "`{$name}` {$definition}";
    }
    $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (" . implode(", ", $colsSql) . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    echo "🛠️ Creating table: {$tableName}...\n";

    try {
        $pdo->exec($sql);
        echo "✅ Table '{$tableName}' migrated successfully.\n\n";
    } catch (PDOException $e) {
        echo "❌ Error creating table '{$tableName}': " . $e->getMessage() . "\n";
    }
}

echo "🎉 Migration complete!\n";
