<?php
// index.php
session_start();

// Load all files from the core directory dynamically
foreach (glob(__DIR__ . '/app/core/*.php') as $file) {
    require_once $file;
}

// Load database config
require_once __DIR__ . '/app/config/database.php';

// Initialize and run the router
$router = new Router();
$router->route();