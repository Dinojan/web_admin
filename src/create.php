<?php
// create.php
/**
 * Usage:
 *   php create.php model User
 *   php create.php controller Dashboard
 *   php create.php view dashboard/index
 *   php create.php db example_db
 */

$argv = $_SERVER['argv'];

if (count($argv) < 3 && ($argv[1] ?? '') !== 'db') {
    die("❌ Usage: php create.php [model|controller|view|db|table] [Name]\n");
}

$type = strtolower($argv[1]);
$name = $argv[2] ?? null;

function createFile($path, $content)
{
    $dir = dirname($path);
    if (!file_exists($dir)) mkdir($dir, 0777, true);
    if (file_exists($path)) {
        echo "⚠️ File already exists: $path\n";
        return;
    }
    file_put_contents($path, $content);
    echo "✅ Created: $path\n";
}

// ✅ MODEL CREATION
// ✅ ADVANCED MODEL CREATION
if ($type === 'model') {
    $className = ucfirst($name);
    $filePath = "models/{$className}.php";

    // Ask for table name
    echo "Enter table name (default: " . strtolower($className) . "s): ";
    $handle = fopen("php://stdin", "r");
    $tableInput = trim(fgets($handle));
    $tableName = $tableInput ?: strtolower($className) . "s";

    // Ask for required fields
    echo "Enter required fields (comma separated, e.g. name,email,password): ";
    $fieldsInput = trim(fgets($handle));
    $fieldsArray = array_filter(array_map('trim', explode(',', $fieldsInput)));

    $fieldsExport = var_export($fieldsArray, true);

    $content = <<<PHP
<?php
// {$className}.php
class {$className} extends Model {
    protected \$table = '{$tableName}';
    protected \$required = {$fieldsExport};

    public function __construct() {
        parent::__construct();
    }

    // ✅ Get all records
    public function all() {
        \$this->db->query("SELECT * FROM {\$this->table} ORDER BY id DESC");
        return \$this->db->resultSet();
    }

    // ✅ Find record by ID
    public function find(\$id) {
        \$this->db->query("SELECT * FROM {\$this->table} WHERE id = :id");
        \$this->db->bind(':id', \$id);
        return \$this->db->single();
    }

    // ✅ Create new record
    public function create(\$data) {
        // Validate required fields
        foreach (\$this->required as \$field) {
            if (!isset(\$data[\$field])) {
                throw new Exception("Missing required field: {\$field}");
            }
        }

        \$columns = implode(', ', array_keys(\$data));
        \$placeholders = ':' . implode(', :', array_keys(\$data));
        \$this->db->query("INSERT INTO {\$this->table} ({\$columns}) VALUES ({\$placeholders})");
        foreach (\$data as \$key => \$value) {
            \$this->db->bind(':' . \$key, \$value);
        }
        return \$this->db->execute();
    }

    // ✅ Update record
    public function update(\$id, \$data) {
        \$set = '';
        foreach (\$data as \$key => \$value) {
            \$set .= "{\$key} = :{\$key}, ";
        }
        \$set = rtrim(\$set, ', ');

        \$this->db->query("UPDATE {\$this->table} SET {\$set} WHERE id = :id");
        foreach (\$data as \$key => \$value) {
            \$this->db->bind(':' . \$key, \$value);
        }
        \$this->db->bind(':id', \$id);
        return \$this->db->execute();
    }

    // ✅ Delete record
    public function delete(\$id) {
        \$this->db->query("DELETE FROM {\$this->table} WHERE id = :id");
        \$this->db->bind(':id', \$id);
        return \$this->db->execute();
    }

    // ✅ Get all records matching condition
    public function where(\$column, \$value) {
        \$this->db->query("SELECT * FROM {\$this->table} WHERE {\$column} = :value");
        \$this->db->bind(':value', \$value);
        return \$this->db->resultSet();
    }

    // ✅ Get single record matching condition
    public function get(\$column, \$value) {
        \$this->db->query("SELECT * FROM {\$this->table} WHERE {\$column} = :value LIMIT 1");
        \$this->db->bind(':value', \$value);
        return \$this->db->single();
    }

    // ✅ Count total records
    public function count() {
        \$this->db->query("SELECT COUNT(*) AS total FROM {\$this->table}");
        \$result = \$this->db->single();
        return \$result['total'] ?? 0;
    }
}
PHP;

    createFile($filePath, $content);
    exit;
}


// ✅ CONTROLLER CREATION
if ($type === 'controller') {
    $className = ucfirst($name) . "Controller";
    $filePath = "controllers/{$className}.php";

    $content = <<<PHP
<?php
// {$className}.php
class {$className} extends Controller {
    public function index() {
        \$this->view(strtolower('{$name}') . "/index");
    }
}
PHP;

    createFile($filePath, $content);

    $viewDir = "views/" . strtolower($name);
    if (!file_exists($viewDir)) {
        mkdir($viewDir, 0777, true);
        file_put_contents("$viewDir/index.php", "<h1>{$className} Loaded Successfully</h1>");
        echo "🧩 Created default view: $viewDir/index.php\n";
    }
    exit;
}

// ✅ VIEW CREATION
if ($type === 'view') {
    $path = "views/" . strtolower($name) . ".php";
    createFile($path, "<h1>View: {$name}</h1>");
    exit;
}

// ✅ DATABASE CREATION & AUTO-CONFIG UPDATE
if ($type === 'db') {
    if (empty($name)) {
        die("❌ Please provide a database name. Example: php create.php db example_db\n");
    }

    $configPath = 'config/database.php';
    if (!file_exists($configPath)) {
        die("❌ config/database.php not found.\n");
    }

    require $configPath;

    echo "🔌 Connecting to MySQL...\n";

    try {
        $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "✅ Database '$name' created successfully.\n";

        // Update DB_NAME in config file
        $config = file_get_contents($configPath);
        $updatedConfig = preg_replace(
            "/define\('DB_NAME',\s*'[^']*'\);/",
            "define('DB_NAME', '{$name}');",
            $config
        );

        if ($updatedConfig !== null) {
            file_put_contents($configPath, $updatedConfig);
            echo "⚙️ Updated config/database.php → DB_NAME = '{$name}'\n";
        } else {
            echo "⚠️ Could not update DB_NAME automatically.\n";
        }

    } catch (PDOException $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }

    exit;
}
/* ------------------ TABLE CREATION (FILE) ------------------ */
if ($type === 'table') {
    $tableDir = "database/tables";
    if (!file_exists($tableDir)) mkdir($tableDir, 0777, true);

    $filePath = "{$tableDir}/{$name}.php";

    // If user provides custom columns
    if ($columns) {
        $columnsArray = [];
        $defs = explode(',', $columns);
        foreach ($defs as $def) {
            $parts = explode(' ', trim($def), 2);
            if (count($parts) == 2) {
                $colName = trim($parts[0]);
                $colType = trim($parts[1]);
                $columnsArray[$colName] = $colType;
            }
        }

        // Always ensure "id" and "created_at" exist
        if (!isset($columnsArray['id'])) {
            $columnsArray = array_merge(['id' => 'INT AUTO_INCREMENT PRIMARY KEY'], $columnsArray);
        }
        if (!isset($columnsArray['created_at'])) {
            $columnsArray['created_at'] = 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP';
        }
    } else {
        // No columns provided → use default
        $columnsArray = [
            'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
        ];
    }

    // Build PHP file content
    $cols = "";
    foreach ($columnsArray as $col => $typeDef) {
        $cols .= "        '{$col}' => '{$typeDef}',\n";
    }

    $content = <<<PHP
<?php
// {$name}.php

return [
    'table' => '{$name}',
    'columns' => [
{$cols}    ]
];
PHP;

    if (file_exists($filePath)) {
        echo "⚠️ Table definition already exists: $filePath\n";
    } else {
        file_put_contents($filePath, $content);
        echo "✅ Created table definition file: $filePath\n";
    }

    exit;
}


echo "❌ Unknown type: $type\n";
