<?php
// use.php
/**
 * Usage:
 *   php use.php auth
 * Automatically creates basic authentication scaffolding:
 *   - model/User.php
 *   - controllers/AuthController.php
 *   - views/auth/login.php
 *   - views/auth/register.php
 *   - views/auth/password.php
 */

$argv = $_SERVER['argv'];

if (count($argv) < 2) {
    die("❌ Usage: php use.php [auth]\n");
}

$feature = strtolower($argv[1]);

function createFile($path, $content) {
    $dir = dirname($path);
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
        echo "📁 Created folder: $dir\n";
    }
    if (!file_exists($path)) {
        file_put_contents($path, $content);
        echo "✅ Created file: $path\n";
    } else {
        echo "⚠️ Skipped (already exists): $path\n";
    }
}

switch ($feature) {
    case 'auth':
        echo "🚀 Generating authentication scaffolding...\n";

        // 1️⃣ User Model
        $modelPath = "models/User.php";
        $modelContent = <<<PHP
<?php
// User.php
class User extends Model {
    protected \$table = 'users';

    public function __construct() {
        parent::__construct();
    }

    public function findByEmail(\$email) {
        return \$this->first(['email' => \$email]);
    }

    public function register(\$data) {
        return \$this->create(\$data);
    }
}
PHP;
        createFile($modelPath, $modelContent);

        // 2️⃣ Auth Controller
        $controllerPath = "controllers/AuthController.php";
        $controllerContent = <<<PHP
<?php
// AuthController.php
class AuthController extends Controller {

    public function __construct() {
        \$this->userModel = \$this->model('User');
    }

    public function login() {
        if (\$_SERVER['REQUEST_METHOD'] === 'POST') {
            \$email = \$_POST['email'] ?? '';
            \$password = \$_POST['password'] ?? '';

            \$user = \$this->userModel->findByEmail(\$email);
            if (\$user && password_verify(\$password, \$user['password'])) {
                \$_SESSION['user_id'] = \$user['id'];
                \$this->redirect('dashboard');
            } else {
                \$error = "Invalid email or password";
                \$this->view('auth/login', compact('error'));
                return;
            }
        }
        \$this->view('auth/login');
    }

    public function register() {
        if (\$_SERVER['REQUEST_METHOD'] === 'POST') {
            \$name = \$_POST['name'] ?? '';
            \$email = \$_POST['email'] ?? '';
            \$password = password_hash(\$_POST['password'], PASSWORD_DEFAULT);

            \$this->userModel->register([
                'name' => \$name,
                'email' => \$email,
                'password' => \$password
            ]);

            \$this->redirect('auth/login');
        }
        \$this->view('auth/register');
    }

    public function password() {
        if (\$_SERVER['REQUEST_METHOD'] === 'POST') {
            \$email = \$_POST['email'] ?? '';
            \$user = \$this->userModel->findByEmail(\$email);
            if (\$user) {
                \$message = "Password reset instructions sent to " . \$email;
                \$this->view('auth/password', compact('message'));
                return;
            } else {
                \$error = "No account found for that email.";
                \$this->view('auth/password', compact('error'));
                return;
            }
        }
        \$this->view('auth/password');
    }

    public function logout() {
        session_destroy();
        \$this->redirect('auth/login');
    }
}
PHP;
        createFile($controllerPath, $controllerContent);

        // 3️⃣ Views: login, register, password
        $views = [
            "views/auth/login.php" => <<<HTML
<h2>Login</h2>
<?php if (!empty(\$error)): ?><p style="color:red;"><?= \$error ?></p><?php endif; ?>
<form method="POST">
    <label>Email:</label><br>
    <input type="email" name="email" required><br>
    <label>Password:</label><br>
    <input type="password" name="password" required><br>
    <button type="submit">Login</button>
</form>
<p><a href="<?= BASE_URL ?>auth/register">Register</a> | <a href="<?= BASE_URL ?>auth/password">Forgot Password?</a></p>
HTML,

            "views/auth/register.php" => <<<HTML
<h2>Register</h2>
<form method="POST">
    <label>Name:</label><br>
    <input type="text" name="name" required><br>
    <label>Email:</label><br>
    <input type="email" name="email" required><br>
    <label>Password:</label><br>
    <input type="password" name="password" required><br>
    <button type="submit">Register</button>
</form>
<p><a href="<?= BASE_URL ?>auth/login">Back to Login</a></p>
HTML,

            "views/auth/password.php" => <<<HTML
<h2>Reset Password</h2>
<?php if (!empty(\$message)): ?><p style="color:green;"><?= \$message ?></p><?php endif; ?>
<?php if (!empty(\$error)): ?><p style="color:red;"><?= \$error ?></p><?php endif; ?>
<form method="POST">
    <label>Email:</label><br>
    <input type="email" name="email" required><br>
    <button type="submit">Send Reset Link</button>
</form>
<p><a href="<?= BASE_URL ?>auth/login">Back to Login</a></p>
HTML
        ];

        foreach ($views as $path => $html) {
            createFile($path, $html);
        }

        echo "\n✅ Authentication module generated successfully!\n";
        break;

    default:
        echo "❌ Unknown feature: $feature\n";
        break;
}
