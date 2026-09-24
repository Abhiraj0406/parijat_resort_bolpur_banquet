<?php
/**
 * includes/bootstrap.php – Application Bootstrap for Front Controller
 *
 * Single entry-point that loads the full application stack:
 *   1. Core path constants
 *   2. Config (.env → DB → Session → Constants → Helpers)
 *   3. HTTP security headers
 *   4. Router
 *
 * Loaded by: index.php (front controller)
 */

// 1. Define ROOT_PATH before loading config (config also defines it as a safeguard)
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));

// 2. Load full application config (env + DB + session + helpers)
require_once __DIR__ . '/config.php';

// 3. Emit HTTP Security Headers
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    // Content-Security-Policy (adjust for your CDN/font sources)
    header(
        "Content-Security-Policy: " .
        "default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://unpkg.com https://fonts.googleapis.com; " .
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://unpkg.com; " .
        "font-src 'self' https://fonts.gstatic.com data:; " .
        "img-src 'self' data: https: blob:; " .
        "connect-src 'self';"
    );
}

// 4. Load the Router class (loaded here, dispatched from index.php)
require_once __DIR__ . '/router.php';
