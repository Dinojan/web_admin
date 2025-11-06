<?php
// Router.php
class Router {
    private $controller = 'Dashboard';
    private $method = 'index';
    private $params = [];

    public function __construct() {
        // Constructor stays empty now
    }

    public function route() {
        $url = $this->getUrl();

        if (empty($url[0])) {
            $url[0] = $this->controller;
        }

        if (file_exists("app/controllers/{$url[0]}Controller.php")) {
            $this->controller = $url[0];
            unset($url[0]);
        }

        require_once "app/controllers/{$this->controller}Controller.php";

        $className = $this->controller . 'Controller';
        $this->controller = new $className();

        if (isset($url[1]) && method_exists($this->controller, $url[1])) {
            $this->method = $url[1];
            unset($url[1]);
        }

        $this->params = $url ? array_values($url) : [];

        // if ($this->method != 'login' && method_exists($this->controller, 'isLoggedIn') && !$this->controller->isLoggedIn()) {
        //     $this->redirect('auth/login');
        //     return;
        // }

        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    private function getUrl() {
        if (isset($_GET['url'])) {
            $url = rtrim($_GET['url'], '/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
            return explode('/', $url);
        }
        return [];
    }

    private function redirect($path) {
        header("Location: " . BASE_URL . $path);
        exit;
    }
}