<?php
// admin/guests.php - Redirected to Bookings
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 2));
require_once ROOT_PATH . '/includes/config.php';
header("Location: bookings.php", true, 301);
exit;
