<?php
// ==============================================================================
// PARIJAT RESORT BOLPUR & BANQUET - FRONT CONTROLLER
// index.php
// ==============================================================================

// ROOT_PATH = true project root
defined('ROOT_PATH') || define('ROOT_PATH', __DIR__);

// 1. Initialize Bootstrap (defines constants, autoloaders, and PDO)
require_once ROOT_PATH . '/includes/bootstrap.php';

// 2. Initialize Router
require_once ROOT_PATH . '/includes/router.php';

// 3. Dispatch the request
Router::dispatch($pdo);
