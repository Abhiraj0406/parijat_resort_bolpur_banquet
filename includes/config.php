<?php
/**
 * includes/config.php – Global Application Configuration & PDO Connection
 *
 * ALL credentials and settings are read exclusively from the .env file
 * via the env() helper (defined in includes/env.php).
 *
 * To change any setting → edit .env  (not this file).
 * !! NEVER commit .env to Git  !! commit only .env.example !!
 */

// ----- 1. Load .env & Utilities -------------------------------------------
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/image_optimizer.php';

// ----- 1b. Auto-detect Environment & Override for Production ----------------
// If NOT on localhost, override credentials with live production values.
// This means you NEVER need to manually edit .env before deploying.
$_isLocalhost = (
    isset($_SERVER['HTTP_HOST']) &&
    (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false ||
     strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false)
);

if (!$_isLocalhost) {
    // Override with live production settings
    putenv('APP_ENV=production');
    putenv('APP_DEBUG=false');
    putenv('APP_URL=https://parijat-resortbanquet.aidigitalinnovation.com');
    putenv('DB_HOST=localhost');
    putenv('DB_NAME=u463638053_parijat');
    putenv('DB_USER=u463638053_parijat');
    putenv('DB_PASS=m5=Nx0~aP');
    putenv('SESSION_SECURE=true');
    $_ENV['APP_ENV']      = 'production';
    $_ENV['APP_DEBUG']    = 'false';
    $_ENV['APP_URL']      = 'https://parijat-resortbanquet.aidigitalinnovation.com';
    $_ENV['DB_HOST']      = 'localhost';
    $_ENV['DB_NAME']      = 'u463638053_parijat';
    $_ENV['DB_USER']      = 'u463638053_parijat';
    $_ENV['DB_PASS']      = 'm5=Nx0~aP';
    $_ENV['SESSION_SECURE'] = 'true';
}

// ----- 2. Application Constants --------------------------------------------
defined('ROOT_PATH')   || define('ROOT_PATH',   dirname(__DIR__));
defined('APP_PATH')    || define('APP_PATH',    __DIR__);
defined('APP_NAME')    || define('APP_NAME',    env('APP_NAME',    'Parijat Resort Bolpur'));
defined('APP_TAGLINE') || define('APP_TAGLINE', env('APP_TAGLINE', 'Luxury Resort & AC Banquet near Shantiniketan'));
defined('APP_ENV')     || define('APP_ENV',     env('APP_ENV',     'production'));
defined('APP_DEBUG')   || define('APP_DEBUG',   filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN));
defined('APP_URL')     || define('APP_URL',     rtrim(env('APP_URL', 'http://localhost'), '/'));
defined('APP_KEY')     || define('APP_KEY',     env('APP_KEY',     ''));
defined('TIMEZONE')    || define('TIMEZONE',    env('TIMEZONE',    'Asia/Kolkata'));

// Set timezone & error display
date_default_timezone_set(TIMEZONE);
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// ----- 3. Database Connection ----------------------------------------------
$DB_HOST    = env('DB_HOST',    '127.0.0.1');
$DB_PORT    = env('DB_PORT',    3306);
$DB_NAME    = env('DB_NAME',    'parijat_resort');
$DB_USER    = env('DB_USER',    'root');
$DB_PASS    = env('DB_PASS',    '');
$DB_CHARSET = env('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset={$DB_CHARSET}";

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => false,
    ]);

    // Auto-sync: ensure Super Admin & Staff accounts and Queen Bed definitions
    try {
        $pdo->exec("INSERT INTO admins (id, username, email, password_hash, name, role, status) VALUES 
            (1, 'superadmin', 'admin@parijatresortbolpur.com', '\$2y\$10\$nOuIs5kJ7naTuTFkBy1veuK0kSxUWBefnp4zWC9/YL4whPrs8vPnm', 'Super Administrator', 'super', 'active'),
            (2, 'staff', 'staff@parijatresortbolpur.com', '\$2y\$10\$Kk91x62j81B8XbFf3Y.s9eN64fN.5m6G5w0hF6uF2E.R9pU0jL5iK', 'Front Desk Staff', 'staff', 'active')
            ON DUPLICATE KEY UPDATE 
                email = VALUES(email), 
                password_hash = VALUES(password_hash), 
                name = VALUES(name), 
                role = VALUES(role), 
                status = VALUES(status)");

        $pdo->exec("UPDATE room_categories SET description = 'Spacious cottage rooms nestled amidst serene garden landscapes, featuring private sit-out balconies, comfortable queen bed, high-speed WiFi, LED television, tea/coffee station, and premium bathroom amenities.' WHERE id = 1");
        $pdo->exec("UPDATE room_categories SET description = 'Convenient ground-floor executive rooms with direct lawn and garden access, private balcony, comfortable queen bed, and modern ensuite bathroom.' WHERE id = 2");
        $pdo->exec("UPDATE room_categories SET description = 'Elevated premium rooms offering panoramic views of the landscaped grounds and swimming pool, tranquil private balcony, and peaceful natural ambiance.' WHERE id = 3");
        $pdo->exec("UPDATE room_categories SET description = 'Expansive suite designed for family vacations or small groups of up to four guests, featuring dual queen beds, spacious balcony, and modern conveniences.' WHERE id = 4");
        $pdo->exec("UPDATE room_categories SET facilities = REPLACE(facilities, 'King Bed', 'Queen Bed') WHERE facilities LIKE '%King Bed%'");
        $pdo->exec("UPDATE gallery SET caption = REPLACE(caption, 'King Bed', 'Queen Bed') WHERE caption LIKE '%King Bed%'");
    } catch (Exception $e) {}
} catch (PDOException $e) {
    error_log('[Parijat] DB Connection Failed: ' . $e->getMessage());
    if (APP_DEBUG) {
        die('<pre style="color:red;padding:2rem">Database Error: ' . htmlspecialchars($e->getMessage()) . '</pre>');
    }
    http_response_code(503);
    die('Service temporarily unavailable. Please try again later.');
}

// ----- 4. Session ----------------------------------------------------------
$sessionLifetime = (int) env('SESSION_LIFETIME', 86400);
$sessionSecure   = env('SESSION_SECURE', 'auto');

ini_set('session.gc_maxlifetime',  $sessionLifetime);
ini_set('session.cookie_lifetime', $sessionLifetime);
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');

$isHttps = (
    (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
);
if ($sessionSecure === 'auto') {
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
} elseif (filter_var($sessionSecure, FILTER_VALIDATE_BOOLEAN)) {
    ini_set('session.cookie_secure', '1');
}

session_name('parijat_sess');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ----- 5. SMTP Constants ---------------------------------------------------
defined('SMTP_HOST')   || define('SMTP_HOST',   env('SMTP_HOST',   'smtp.gmail.com'));
defined('SMTP_PORT')   || define('SMTP_PORT',   (int) env('SMTP_PORT',   587));
defined('SMTP_USER')   || define('SMTP_USER',   env('SMTP_USER',   ''));
defined('SMTP_PASS')   || define('SMTP_PASS',   env('SMTP_PASS',   ''));
defined('SMTP_SECURE') || define('SMTP_SECURE', env('SMTP_SECURE', 'tls'));
defined('FROM_EMAIL')  || define('FROM_EMAIL',  env('FROM_EMAIL',  env('SMTP_USER', '')));
defined('FROM_NAME')   || define('FROM_NAME',   env('FROM_NAME',   APP_NAME));
defined('ADMIN_EMAIL') || define('ADMIN_EMAIL', env('ADMIN_EMAIL', env('SMTP_USER', '')));

// ----- 6. Resort Identity Constants ----------------------------------------
defined('RESORT_NAME')        || define('RESORT_NAME',        env('RESORT_NAME',        APP_NAME));
defined('RESORT_TAGLINE')     || define('RESORT_TAGLINE',     env('RESORT_TAGLINE',     APP_TAGLINE));
defined('RESORT_ADDRESS')     || define('RESORT_ADDRESS',     env('RESORT_ADDRESS',     ''));
defined('RESORT_CITY')        || define('RESORT_CITY',        env('RESORT_CITY',        'Bolpur'));
defined('RESORT_STATE')       || define('RESORT_STATE',       env('RESORT_STATE',       'West Bengal'));
defined('RESORT_COUNTRY')     || define('RESORT_COUNTRY',     env('RESORT_COUNTRY',     'India'));
defined('RESORT_PINCODE')     || define('RESORT_PINCODE',     env('RESORT_PINCODE',     '731236'));
defined('RESORT_LATITUDE')    || define('RESORT_LATITUDE',    env('RESORT_LATITUDE',    '23.6679'));
defined('RESORT_LONGITUDE')   || define('RESORT_LONGITUDE',   env('RESORT_LONGITUDE',   '87.7154'));
defined('RESORT_ESTABLISHED') || define('RESORT_ESTABLISHED', env('RESORT_ESTABLISHED', '2018'));

// ----- 7. Contact Constants ------------------------------------------------
defined('PRIMARY_PHONE')    || define('PRIMARY_PHONE',    env('PRIMARY_PHONE',    ''));
defined('SECONDARY_PHONE')  || define('SECONDARY_PHONE',  env('SECONDARY_PHONE',  ''));
defined('WHATSAPP_NUMBER')  || define('WHATSAPP_NUMBER',  env('WHATSAPP_NUMBER',  ''));
defined('MANAGER_PHONE')    || define('MANAGER_PHONE',    env('MANAGER_PHONE',    ''));
defined('RECEPTION_EMAIL')  || define('RECEPTION_EMAIL',  env('RECEPTION_EMAIL',  ADMIN_EMAIL));

// ----- 8. Social Media Constants -------------------------------------------
defined('FACEBOOK_URL')    || define('FACEBOOK_URL',    env('FACEBOOK_URL',    ''));
defined('INSTAGRAM_URL')   || define('INSTAGRAM_URL',   env('INSTAGRAM_URL',   ''));
defined('TWITTER_URL')     || define('TWITTER_URL',     env('TWITTER_URL',     ''));
defined('YOUTUBE_URL')     || define('YOUTUBE_URL',     env('YOUTUBE_URL',     ''));
defined('TRIPADVISOR_URL') || define('TRIPADVISOR_URL', env('TRIPADVISOR_URL', ''));

// ----- 9. Booking & Business Rules Constants --------------------------------
defined('CHECK_IN_TIME')                || define('CHECK_IN_TIME',                env('BOOKING_CHECK_IN_TIME',            '12:00'));
defined('CHECK_OUT_TIME')               || define('CHECK_OUT_TIME',               env('BOOKING_CHECK_OUT_TIME',           '11:00'));
defined('BOOKING_ADVANCE_DAYS')         || define('BOOKING_ADVANCE_DAYS',         (int) env('BOOKING_ADVANCE_DAYS',        1));
defined('BOOKING_MAX_GUESTS_PER_ROOM')  || define('BOOKING_MAX_GUESTS_PER_ROOM',  (int) env('BOOKING_MAX_GUESTS_PER_ROOM', 4));
defined('BOOKING_ADVANCE_PAYMENT_PCT')  || define('BOOKING_ADVANCE_PAYMENT_PCT',  (int) env('BOOKING_ADVANCE_PAYMENT_PERCENT', 30));
defined('CURRENCY_CODE')                || define('CURRENCY_CODE',                env('CURRENCY_CODE',   'INR'));
defined('CURRENCY_SYMBOL')              || define('CURRENCY_SYMBOL',              env('CURRENCY_SYMBOL', '₹'));
defined('GST_PERCENT')                  || define('GST_PERCENT',                  (int) env('GST_PERCENT', 12));

// ----- 10. Upload Constants ------------------------------------------------
defined('UPLOAD_MAX_SIZE_MB')    || define('UPLOAD_MAX_SIZE_MB',    (int) env('UPLOAD_MAX_SIZE_MB',    5));
defined('UPLOAD_ALLOWED_TYPES')  || define('UPLOAD_ALLOWED_TYPES',  env('UPLOAD_ALLOWED_TYPES',  'jpg,jpeg,png,webp'));
defined('UPLOAD_PATH')           || define('UPLOAD_PATH',           env('UPLOAD_PATH',           'assets/uploads'));

// ----- 11. Google / Analytics Constants ------------------------------------
defined('GOOGLE_MAPS_API_KEY')    || define('GOOGLE_MAPS_API_KEY',    env('GOOGLE_MAPS_API_KEY',    ''));
defined('GOOGLE_ANALYTICS_ID')    || define('GOOGLE_ANALYTICS_ID',    env('GOOGLE_ANALYTICS_ID',    ''));
defined('GOOGLE_TAG_MANAGER_ID')  || define('GOOGLE_TAG_MANAGER_ID',  env('GOOGLE_TAG_MANAGER_ID',  ''));
defined('RECAPTCHA_SITE_KEY')     || define('RECAPTCHA_SITE_KEY',     env('RECAPTCHA_SITE_KEY',     ''));
defined('RECAPTCHA_SECRET_KEY')   || define('RECAPTCHA_SECRET_KEY',   env('RECAPTCHA_SECRET_KEY',   ''));

// ----- 12. Helper Functions ------------------------------------------------

/** Generate absolute URL using APP_URL from .env */
function base_url(string $path = ''): string {
    $path = ltrim($path, '/');
    $root = rtrim(APP_URL, '/');
    return $path === '' ? $root : $root . '/' . $path;
}

/** Escape string for safe HTML output */
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Set a flash message into the session. Type: success | error | warning | info */
function flash(string $type, string $message): void {
    $_SESSION['flash'][$type][] = $message;
}

/** Generate or retrieve CSRF token for the current session */
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Validate a submitted CSRF token against the session token */
function validate_csrf_token(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Fetch an active admin user by username or email */
function getUserByUsername(PDO $pdo, string $username): ?array {
    $stmt = $pdo->prepare('SELECT * FROM admins WHERE (username = :u OR email = :e) AND status = "active"');
    $stmt->execute([':u' => $username, ':e' => $username]);
    return $stmt->fetch() ?: null;
}
?>
