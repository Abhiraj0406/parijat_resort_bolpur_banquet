<?php
/**
 * includes/router.php – Front Controller Router Engine
 *
 * Resolves clean URLs, handles HTTP methods, dispatches to page views
 * and form processors, performs canonical 301 redirects for legacy .php URLs,
 * and renders the 404 page for unmatched routes.
 */

class Router {
    /**
     * Normalize the current request URI relative to script base directory.
     *
     * @return string Normalized relative route (e.g. '', 'about', 'contact')
     */
    public static function getRequestPath(): string {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Strip query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        $uri = rawurldecode($uri);

        // Detect base directory if project is in a subdirectory (e.g. /parijat_resort_bolpur_banquet/)
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $baseDir    = str_replace('\\', '/', dirname($scriptName));
        
        if ($baseDir !== '/' && $baseDir !== '.' && $baseDir !== '') {
            if (strpos($uri, $baseDir) === 0) {
                $uri = substr($uri, strlen($baseDir));
            } else {
                $parentBase = preg_replace('#/public_html$#', '', $baseDir);
                if ($parentBase !== '' && $parentBase !== '/' && strpos($uri, $parentBase) === 0) {
                    $uri = substr($uri, strlen($parentBase));
                }
            }
        }

        if (strpos($uri, '/public_html') === 0) {
            $uri = substr($uri, 12);
        }

        return trim($uri, '/');
    }

    /**
     * Dispatch the current request to the appropriate handler.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public static function dispatch(PDO $pdo): void {
        $path   = self::getRequestPath();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // 0. Direct Admin Module Dispatcher (Handles both /admin/bookings and /admin/bookings.php)
        if ($path === 'admin' || strpos($path, 'admin/') === 0) {
            $adminSub = ($path === 'admin') ? 'index.php' : substr($path, 6);
            $adminSub = trim($adminSub, '/');
            if ($adminSub === '' || $adminSub === 'index') {
                $adminSub = 'index.php';
            }
            if (substr($adminSub, -4) !== '.php') {
                $adminSub .= '.php';
            }
            $targetAdminPath = ROOT_PATH . '/public_html/admin/' . $adminSub;
            if (file_exists($targetAdminPath)) {
                require $targetAdminPath;
                exit;
            }
        }

        // Canonical 301 redirect for legacy .php URLs (e.g. /about.php -> /about)
        if (preg_match('/^([a-zA-Z0-9_-]+)\.php$/i', $path, $matches)) {
            $cleanRoute = $matches[1];
            if ($cleanRoute === 'index') {
                $cleanRoute = '';
            }
            $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
            $baseDir    = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            $baseDir    = preg_replace('#/public_html$#', '', $baseDir);
            if (function_exists('base_url') && getenv('APP_URL')) {
                $targetUrl = base_url($cleanRoute);
            } else {
                $targetUrl = $baseDir . ($cleanRoute !== '' ? '/' . $cleanRoute : '/');
            }
            if (!empty($_SERVER['QUERY_STRING'])) {
                $targetUrl .= '?' . $_SERVER['QUERY_STRING'];
            }
            header("HTTP/1.1 301 Moved Permanently");
            header("Location: " . $targetUrl);
            exit;
        }

        // Global variables for page views
        global $site_settings;

        // Route Table Mapping – All views load from views/ directory
        switch ($path) {
            case '':
            case 'home':
            case 'index':
                $current_page = 'home';
                require ROOT_PATH . '/views/user/home/index.php';
                break;

            case 'about':
            case 'about-us':
                $current_page = 'about';
                require ROOT_PATH . '/views/user/about/index.php';
                break;

            case 'accomodation':
            case 'accommodation':
            case 'rooms':
                $current_page = 'accomodation';
                require ROOT_PATH . '/views/user/accommodation/index.php';
                break;

            case 'dining':
            case 'restaurant':
                $current_page = 'dining';
                require ROOT_PATH . '/views/user/dining/index.php';
                break;

            case 'banquet':
            case 'events':
            case 'hall':
                $current_page = 'banquet';
                require ROOT_PATH . '/views/user/banquet/index.php';
                break;

            case 'gallery':
            case 'photos':
                $current_page = 'gallery';
                require ROOT_PATH . '/views/user/gallery/index.php';
                break;

            case 'rules':
            case 'policies':
            case 'terms':
                $current_page = 'rules';
                require ROOT_PATH . '/views/user/rules/index.php';
                break;

            case 'contact':
            case 'contact-us':
                $current_page = 'contact';
                require ROOT_PATH . '/views/user/contact/index.php';
                break;

            case 'booking':
            case 'book':
            case 'enquiry':
                $current_page = 'booking';
                require ROOT_PATH . '/views/user/booking/index.php';
                break;

            case 'book_process':
            case 'book-process':
                require ROOT_PATH . '/public_html/book_process.php';
                break;

            case 'contact_process':
            case 'contact-process':
                require ROOT_PATH . '/public_html/contact_process.php';
                break;

            case 'confirmation':
                $current_page = 'confirmation';
                require ROOT_PATH . '/views/user/booking/confirmation.php';
                break;

            default:
                // 404 Not Found
                http_response_code(404);
                $current_page = '404';
                require ROOT_PATH . '/views/user/errors/404.php';
                break;
        }
    }
}
