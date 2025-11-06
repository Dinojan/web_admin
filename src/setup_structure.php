<?php
/**
 * Auto PHP MVC Project Setup
 * Creates directory structure and essential MVC files with default content
 */

// Detect project folder name for BASE_URL
$projectName = basename(getcwd());
$baseUrl = "http://localhost/{$projectName}/";

// Project structure definition
$structure = [
    "index.php",
    ".htaccess",
    "app" => [
        "config" => [
            "database.php"
        ],
        "core" => [
            "Controller.php",
            "Model.php",
            "Database.php",
            "Router.php"
        ],
        "controllers" => [
            "DashboardController.php",
        ],
        "models" => [
        ],
        "database" => [
            "table" => [

            ],
            "seeds.php",
        ],
    ],
    "views" => [
        "layout" => [
            "header.php",
            "footer.php",
            "sidebar.php"
        ],
    ],
    "assets" => [
        "css" => [
            "style.css"
        ],
        "js" => [
            "main.js"
        ],
        "img" => []
    ]
];

// Recursive creation function
function createStructure($base, $items, $baseUrl)
{
    foreach ($items as $key => $value) {
        if (is_array($value)) {
            $dir = is_string($key) ? "$base/$key" : "$base/$value";
            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
                echo "📁 Created folder: $dir\n";
            }
            if (is_string($key))
                createStructure($dir, $value, $baseUrl);
        } else {
            $filePath = "$base/$value";

            // Skip if file exists
            if (file_exists($filePath))
                continue;

            $content = "<?php\n// $value";

            switch ($value) {
                case ".htaccess":
                    $content = <<<HTACCESS
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?url=\$1 [QSA,L]
HTACCESS;
                    break;

                case "index.php":
                    $content = <<<PHP
<?php
// index.php
session_start();

// Load all files from the core directory dynamically
foreach (glob(__DIR__ . '/app/core/*.php') as \$file) {
    require_once \$file;
}

// Load database config
require_once __DIR__ . '/app/config/database.php';

// Initialize and run the router
\$router = new Router();
\$router->route();
PHP;
                    break;

                case "database.php":
                    $content = <<<PHP
<?php
// database.php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'dbr');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '{$baseUrl}');
PHP;
                    break;

                case "Controller.php":
                    $content = <<<PHP
<?php
// Controller.php
class Controller {
    public function model(\$model) {
        require_once "models/{\$model}.php";
        return new \$model();
    }

    public function view(\$view, \$data = []) {
        require_once "views/layout/header.php";
        require_once "views/{\$view}.php";
        require_once "views/layout/footer.php";
    }

    public function redirect(\$url) {
        header("Location: " . BASE_URL . \$url);
        exit;
    }

    public function isLoggedIn() {
        return isset(\$_SESSION['user_id']);
    }

    public function isAdmin() {
        return isset(\$_SESSION['group_id']) && \$_SESSION['group_id'] == 1;
    }
}
PHP;
                    break;

                case "Database.php":
                    $content = <<<PHP
<?php
// Database.php
class Database {
    private \$host = DB_HOST;
    private \$dbname = DB_NAME;
    private \$user = DB_USER;
    private \$pass = DB_PASS;
    private \$dbh;
    private \$stmt;

    public function __construct() {
        \$dsn = "mysql:host={\$this->host};dbname={\$this->dbname};charset=utf8";
        try {
            \$this->dbh = new PDO(\$dsn, \$this->user, \$this->pass);
            \$this->dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException \$e) {
            die("Database Connection Failed: " . \$e->getMessage());
        }
    }

    public function query(\$sql) {
        \$this->stmt = \$this->dbh->prepare(\$sql);
    }

    public function bind(\$param, \$value, \$type = null) {
        if (is_null(\$type)) {
            switch (true) {
                case is_int(\$value): \$type = PDO::PARAM_INT; break;
                case is_bool(\$value): \$type = PDO::PARAM_BOOL; break;
                case is_null(\$value): \$type = PDO::PARAM_NULL; break;
                default: \$type = PDO::PARAM_STR;
            }
        }
        \$this->stmt->bindValue(\$param, \$value, \$type);
    }

    public function execute() {
        return \$this->stmt->execute();
    }

    public function resultSet() {
        \$this->execute();
        return \$this->stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function single() {
        \$this->execute();
        return \$this->stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function rowCount() {
        return \$this->stmt->rowCount();
    }

    public function lastInsertId() {
        return \$this->dbh->lastInsertId();
    }

    public function beginTransaction() {
        return \$this->dbh->beginTransaction();
    }

    public function commit() {
        return \$this->dbh->commit();
    }

    public function rollback() {
        return \$this->dbh->rollBack();
    }
}
PHP;
                    break;

                case "Model.php":
                    $content = <<<PHP
<?php
// Model.php
class Model {
    protected \$db;
    protected \$table;
    protected \$primaryKey = 'id';

    public function __construct() {
        \$this->db = new Database();
    }

    public function all() {
        \$this->db->query("SELECT * FROM {\$this->table} ORDER BY {\$this->primaryKey} DESC");
        return \$this->db->resultSet();
    }

    public function find(\$id) {
        \$this->db->query("SELECT * FROM {\$this->table} WHERE {\$this->primaryKey} = :id");
        \$this->db->bind(':id', \$id);
        return \$this->db->single();
    }

    public function create(\$data) {
        \$columns = implode(', ', array_keys(\$data));
        \$placeholders = ':' . implode(', :', array_keys(\$data));
        \$this->db->query("INSERT INTO {\$this->table} ({\$columns}) VALUES ({\$placeholders})");
        foreach (\$data as \$key => \$value) {
            \$this->db->bind(':' . \$key, \$value);
        }
        return \$this->db->execute();
    }

    public function update(\$id, \$data) {
        \$setClause = '';
        foreach (\$data as \$key => \$value) {
            \$setClause .= "{\$key} = :{\$key}, ";
        }
        \$setClause = rtrim(\$setClause, ', ');
        \$this->db->query("UPDATE {\$this->table} SET {\$setClause} WHERE {\$this->primaryKey} = :id");
        foreach (\$data as \$key => \$value) {
            \$this->db->bind(':' . \$key, \$value);
        }
        \$this->db->bind(':id', \$id);
        return \$this->db->execute();
    }

    public function delete(\$id) {
        \$this->db->query("DELETE FROM {\$this->table} WHERE {\$this->primaryKey} = :id");
        \$this->db->bind(':id', \$id);
        return \$this->db->execute();
    }

    public function count(\$conditions = []) {
        \$where = '';
        if (!empty(\$conditions)) {
            \$clauses = [];
            foreach (\$conditions as \$key => \$value) {
                \$clauses[] = "{\$key} = :{\$key}";
            }
            \$where = "WHERE " . implode(' AND ', \$clauses);
        }
        \$this->db->query("SELECT COUNT(*) as total FROM {\$this->table} {\$where}");
        foreach (\$conditions as \$key => \$value) {
            \$this->db->bind(':' . \$key, \$value);
        }
        \$result = \$this->db->single();
        return \$result['total'];
    }
}
PHP;
                    break;

                               case "Router.php":
                    $content = <<<PHP
<?php
// Router.php
class Router {
    private \$controller = 'Dashboard';
    private \$method = 'index';
    private \$params = [];

    public function __construct() {
        // Constructor stays empty now
    }

    public function route() {
        \$url = \$this->getUrl();

        if (empty(\$url[0])) {
            \$url[0] = \$this->controller;
        }

        if (file_exists("app/controllers/{\$url[0]}Controller.php")) {
            \$this->controller = \$url[0];
            unset(\$url[0]);
        }

        require_once "app/controllers/{\$this->controller}Controller.php";

        \$className = \$this->controller . 'Controller';
        \$this->controller = new \$className();

        if (isset(\$url[1]) && method_exists(\$this->controller, \$url[1])) {
            \$this->method = \$url[1];
            unset(\$url[1]);
        }

        \$this->params = \$url ? array_values(\$url) : [];

        if (\$this->method != 'login' && method_exists(\$this->controller, 'isLoggedIn') && !\$this->controller->isLoggedIn()) {
            \$this->redirect('auth/login');
            return;
        }

        call_user_func_array([\$this->controller, \$this->method], \$this->params);
    }

    private function getUrl() {
        if (isset(\$_GET['url'])) {
            \$url = rtrim(\$_GET['url'], '/');
            \$url = filter_var(\$url, FILTER_SANITIZE_URL);
            return explode('/', \$url);
        }
        return [];
    }

    private function redirect(\$path) {
        header("Location: " . BASE_URL . \$path);
        exit;
    }
}
PHP;
                    break;

                case "seeds.php":
                    $content = <<<PHP
<?php
// app/database/seeds.php

return [
    'users' => [
        [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d H:i:s'),
        ],
    ],
];
PHP;
                    break;
                                 case "DashboardController.php":
                    $content = <<<PHP
<?php
// app/controllers/DashboardController.php
class DashboardController extends Controller
{
    public function __construct()
    {
        // Optional: enforce login check
       // if (!\$this->isLoggedIn()) {
         //   \$this->redirect('auth/login');
        //}
    }

    public function index()
    {
        \$data = [
            'title' => 'Dashboard',
            'message' => 'Welcome to your dashboard!'
        ];

        \$this->view('dashboard/index', \$data);
    }

    public function profile()
    {
        \$data = [
            'title' => 'Profile',
            'user' => [
                'name' => 'John Doe',
                'email' => 'john@example.com'
            ]
        ];

        \$this->view('dashboard/profile', \$data);
    }
}
PHP;
                    break;


                    break;
            }

            file_put_contents($filePath, $content);
            echo "📝 Created file: $filePath\n";
        }
    }
}

// Run setup
createStructure('.', $structure, $baseUrl);
echo "\n✅ Folder structure and core files created successfully for project: {$projectName}\n";
?>