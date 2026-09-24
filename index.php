<?php
// ==============================================================================
// PARIJAT RESORT BOLPUR & BANQUET - FRONT CONTROLLER
// ==============================================================================

// 1. Initialize Bootstrap (defines constants, autoloaders, and PDO)
require_once __DIR__ . '/includes/bootstrap.php';

// 2. Initialize Router
require_once __DIR__ . '/includes/router.php';

// 3. Dispatch the request
Router::dispatch($pdo);
