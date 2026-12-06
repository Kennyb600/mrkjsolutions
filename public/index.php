<?php

declare(strict_types=1);

/**
 * Front Controller for MRKJ Solutions Client Software Support Portal.
 * Initializes sessions, safe error handling, core utilities, and dispatches routes.
 */

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoloadPath)) {
    require_once $autoloadPath;
}

require_once __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');

// Safe error handling defaults (avoid leaking stack traces in production)
$isDev = (Env::get('APP_ENV', 'development') === 'development');
ini_set('display_errors', $isDev ? '1' : '0');
error_reporting($isDev ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_STRICT);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
    } else {
        session_set_cookie_params(0, '/', '', $isHttps, true);
    }
    session_start();
}

require_once __DIR__ . '/../app/Core/Helpers.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Core/Flash.php';
require_once __DIR__ . '/../app/Core/Validator.php';
require_once __DIR__ . '/../app/Core/UploadHandler.php';
require_once __DIR__ . '/../app/Core/Mailer.php';
require_once __DIR__ . '/../app/Core/View.php';
require_once __DIR__ . '/../app/Models/ClientModel.php';
require_once __DIR__ . '/../app/Models/CategoryModel.php';
require_once __DIR__ . '/../app/Models/CommentModel.php';
require_once __DIR__ . '/../app/Models/ActivityLogModel.php';
require_once __DIR__ . '/../app/Models/UserModel.php';
require_once __DIR__ . '/../app/Models/TicketRepository.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Controllers/CategoryController.php';
require_once __DIR__ . '/../app/Controllers/AdminController.php';
require_once __DIR__ . '/../app/Controllers/HomeController.php';
require_once __DIR__ . '/../app/Controllers/TicketController.php';

try {
    $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    $parentBase = rtrim(str_replace('\\', '/', dirname($basePath)), '/');

    if ($basePath !== '' && $basePath !== '/' && strpos($requestUri, $basePath) === 0) {
        $route = substr($requestUri, strlen($basePath));
    } elseif ($parentBase !== '' && $parentBase !== '/' && strpos($requestUri, $parentBase) === 0) {
        $route = substr($requestUri, strlen($parentBase));
    } else {
        $route = $requestUri;
    }
    $route = '/' . trim((string) $route, '/');

    switch ($route) {
        case '/':
        case '/index.php':
            (new HomeController())->index();
            break;

        case '/login':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                (new AuthController())->login();
            } else {
                (new AuthController())->showLogin();
            }
            break;

        case '/register':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                (new AuthController())->register();
            } else {
                (new AuthController())->showRegister();
            }
            break;

        case '/logout':
            (new AuthController())->logout();
            break;

        case '/tickets':
            (new TicketController())->index();
            break;

        case '/tickets/create':
            (new TicketController())->create();
            break;

        case '/tickets/store':
            (new TicketController())->store();
            break;

        case '/tickets/show':
            (new TicketController())->show();
            break;

        case '/tickets/update-status':
            (new TicketController())->updateStatus();
            break;

        case '/tickets/comment':
            (new TicketController())->addComment();
            break;

        case '/tickets/edit':
            (new TicketController())->edit();
            break;

        case '/tickets/update':
            (new TicketController())->update();
            break;

        case '/tickets/delete':
            (new TicketController())->delete();
            break;

        case '/tickets/export':
            (new TicketController())->exportCsv();
            break;

        case '/tickets/feed':
            (new TicketController())->feed();
            break;

        case '/tickets/detail-feed':
            (new TicketController())->detailFeed();
            break;

        case '/categories':
            (new CategoryController())->index();
            break;

        case '/categories/store':
            (new CategoryController())->store();
            break;

        case '/categories/delete':
            (new CategoryController())->delete();
            break;

        case '/admin/users':
            (new AdminController())->users();
            break;

        case '/admin/users/store':
            (new AdminController())->storeUser();
            break;

        case '/admin/users/role':
            (new AdminController())->updateUserRole();
            break;

        case '/admin/users/toggle-active':
            (new AdminController())->toggleUserActive();
            break;

        case '/admin/users/delete':
            (new AdminController())->deleteUser();
            break;

        case '/admin/activity-log':
            (new AdminController())->activityLog();
            break;

        case '/admin/activity-log/feed':
            (new AdminController())->activityLogFeed();
            break;

        case '/admin/import':
            (new AdminController())->showImport();
            break;

        case '/admin/import/store':
            (new AdminController())->importCsv();
            break;

        case '/admin/import/sample':
            (new AdminController())->downloadSampleCsv();
            break;

        default:
            http_response_code(404);
            View::render('errors/404', [
                'pageTitle' => 'Page Not Found',
                'activeNav' => '',
            ]);
            break;
    }
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo 'An unexpected application error occurred. Please try again later.';
}
