<?php
// Controller.php
class Controller {
    public function model($model) {
        require_once "models/{$model}.php";
        return new $model();
    }

    public function view($view, $data = []) {
        require_once "views/layout/header.php";
        require_once "views/{$view}.php";
        require_once "views/layout/footer.php";
    }

    public function redirect($url) {
        header("Location: " . BASE_URL . $url);
        exit;
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function isAdmin() {
        return isset($_SESSION['group_id']) && $_SESSION['group_id'] == 1;
    }
}