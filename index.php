<?php
/**
 * SchoolRun NG front controller. Every request comes through here.
 *   XAMPP:  copy the folder into htdocs and open http://localhost/schoolrun-ng/
 *   No XAMPP:  php -S localhost:8000 index.php   then open http://localhost:8000/
 */
if (PHP_SAPI === 'cli-server') {
    $uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (str_starts_with($uri, '/assets/') && is_file(__DIR__ . $uri)) return false;   // let PHP serve css, js, fonts
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}

require __DIR__ . '/app/helpers.php';
date_default_timezone_set(cfg('timezone'));
require __DIR__ . '/app/db.php';
require __DIR__ . '/app/geo.php';
require __DIR__ . '/app/tracker.php';
require __DIR__ . '/app/sim.php';
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/api.php';
require __DIR__ . '/app/admin.php';

session_name('schoolrun');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function route_path(): string
{
    static $p = null;
    if ($p === null) {
        $uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $b = base();
        if ($b !== '' && str_starts_with($uri, $b)) $uri = substr($uri, strlen($b));
        $p = trim(preg_replace('#^/index\.php#', '', $uri), '/');
    }
    return $p;
}

try {
    DB::pdo();
    $path = route_path();
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';

    if (str_starts_with($path, 'api/')) api_dispatch($path);
    if ($path === 'admin' || str_starts_with($path, 'admin/')) { admin_dispatch($path); exit; }

    switch ($path) {
        case '':
            view('landing', ['stats' => [
                'schools' => (int) DB::val('SELECT COUNT(*) FROM School'), 'buses' => (int) DB::val('SELECT COUNT(*) FROM Bus'),
                'pupils' => (int) DB::val('SELECT COUNT(*) FROM Student'),
            ], 'schools' => DB::all('SELECT Name, City, State, Zone, Lat, Lng FROM School ORDER BY SchoolID')]);
            break;

        case 'login':
            if (user()) redirect(home_for(user()));
            $error = null;
            if ($post) {
                csrf_check();
                $u = attempt_login($_POST['email'] ?? '', $_POST['password'] ?? '');
                if ($u) redirect(home_for($u));
                $error = 'That email and password do not match an account. Check both and try again.';
            }
            view('login', ['error' => $error, 'email' => $_POST['email'] ?? '']);
            break;

        case 'logout':
            $_SESSION = [];
            session_destroy();
            redirect('');

        case 'parent':
            $u = require_role('parent');
            view('parent', ['u' => $u, 'school' => DB::one('SELECT * FROM School WHERE SchoolID = ?', [$u['school']])]);
            break;

        case 'driver':
            $u = require_role('driver');
            view('driver', ['u' => $u, 'bus' => driver_bus($u)]);
            break;

        default:
            http_response_code(404);
            view('notfound');
    }
} catch (Throwable $e) {
    http_response_code(500);
    if (str_starts_with(route_path(), 'api/')) json_out(['error' => 'Something went wrong on the server. Try again.'], 500);
    echo '<pre style="font:14px/1.5 monospace;padding:24px">SchoolRun NG hit an error:' . "\n" . e($e->getMessage()) . "\n" . e($e->getFile()) . ':' . $e->getLine() . '</pre>';
}
