<?php
// ==============================================================================
// PARIJAT RESORT BOLPUR & BANQUET - ROOT FRONT CONTROLLER FALLBACK
// ==============================================================================
// If the web server / subdomain DocumentRoot points to this repository root
// instead of public_html/, this file seamlessly boots into public_html/index.php.
// ==============================================================================

defined('ROOT_PATH') || define('ROOT_PATH', __DIR__);
require_once __DIR__ . '/public_html/index.php';
