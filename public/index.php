<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CreditController;
use App\Controllers\InvoiceController;
use App\Controllers\NotificationController;
use App\Controllers\OrderController;
use App\Controllers\PaymentController;
use App\Controllers\ProductController;
use App\Controllers\RetailerController;
use App\Controllers\WarehouseController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Router;
use App\Core\View;

$rootPath = dirname(__DIR__);

// Allow PHP built-in server to serve static files from /public directly
if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $staticFile = __DIR__ . $reqPath;
    if ($reqPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

$autoloadPath = $rootPath . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (is_file($autoloadPath)) {
    require_once $autoloadPath;
} else {
    // Minimal PSR-4 fallback for App\* before Composer install; Dompdf requires composer install
    spl_autoload_register(static function (string $class) use ($rootPath): void {
        if (!str_starts_with($class, 'App\\')) {
            return;
        }
        $rel = substr($class, 4);
        $file = $rootPath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
            . str_replace('\\', DIRECTORY_SEPARATOR, $rel) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}

$config = require $rootPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

Logger::init($config['app']['logs_path']);
Database::configure($config['db']);
Auth::initSession((int) ($config['security']['session_idle_timeout'] ?? 1800));

$router = new Router($config);

// Public & Auth Routes
$router->get('/', [AuthController::class, 'home']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/auth/login', [AuthController::class, 'login'], ['csrf']);
$router->post('/login', [AuthController::class, 'login'], ['csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);
$router->get('/change-password', [AuthController::class, 'showChangePassword'], ['auth']);
$router->post('/change-password', [AuthController::class, 'updatePassword'], ['auth', 'csrf']);

// Common Notification Routes
$router->get('/notifications', [NotificationController::class, 'index'], ['auth']);
$router->get('/notifications/unread', [NotificationController::class, 'unread'], ['auth']);
$router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], ['auth', 'csrf']);
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], ['auth', 'csrf']);

// Admin Routes (A1 - A10)
$router->get('/admin/dashboard', [AdminController::class, 'dashboard'], ['auth', 'role:admin']);
$router->get('/admin/users', [AdminController::class, 'users'], ['auth', 'role:admin']);
$router->get('/admin/users/create', [AdminController::class, 'createUser'], ['auth', 'role:admin']);
$router->post('/admin/users/store', [AdminController::class, 'storeUser'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/users/{id}/edit', [AdminController::class, 'editUser'], ['auth', 'role:admin']);
$router->post('/admin/users/{id}/update', [AdminController::class, 'updateUser'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUserStatus'], ['auth', 'role:admin', 'csrf']);

$router->get('/admin/products', [ProductController::class, 'index'], ['auth', 'role:admin']);
$router->get('/admin/products/create', [ProductController::class, 'create'], ['auth', 'role:admin']);
$router->post('/admin/products/store', [ProductController::class, 'store'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/products/{id}/edit', [ProductController::class, 'edit'], ['auth', 'role:admin']);
$router->post('/admin/products/{id}/update', [ProductController::class, 'update'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/products/{id}/delete', [ProductController::class, 'delete'], ['auth', 'role:admin', 'csrf']);

$router->get('/admin/tier-pricing', [ProductController::class, 'tierPricing'], ['auth', 'role:admin']);
$router->post('/admin/tier-pricing/store', [ProductController::class, 'storeTierPricing'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/tier-pricing/{id}/delete', [ProductController::class, 'deleteTierPricing'], ['auth', 'role:admin', 'csrf']);

$router->get('/admin/retailers', [RetailerController::class, 'adminIndex'], ['auth', 'role:admin']);
$router->get('/admin/retailers/create', [RetailerController::class, 'create'], ['auth', 'role:admin']);
$router->post('/admin/retailers/store', [RetailerController::class, 'store'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/retailers/{id}/edit', [RetailerController::class, 'edit'], ['auth', 'role:admin']);
$router->post('/admin/retailers/{id}/update', [RetailerController::class, 'update'], ['auth', 'role:admin', 'csrf']);

$router->get('/admin/orders', [AdminController::class, 'orders'], ['auth', 'role:admin']);
$router->get('/admin/orders/{id}', [AdminController::class, 'showOrder'], ['auth', 'role:admin']);
$router->post('/admin/orders/{id}/cancel', [AdminController::class, 'cancelOrder'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/reports', [AdminController::class, 'reports'], ['auth', 'role:admin']);

// Sales Representative Routes (S1 - S8)
$router->get('/sales/dashboard', [OrderController::class, 'salesDashboard'], ['auth', 'role:sales_rep']);
$router->get('/sales/retailers', [RetailerController::class, 'salesIndex'], ['auth', 'role:sales_rep']);
$router->get('/sales/retailers/{id}/statement', [RetailerController::class, 'salesStatement'], ['auth', 'role:sales_rep']);
$router->get('/sales/orders/create', [OrderController::class, 'create'], ['auth', 'role:sales_rep']);
$router->post('/orders/store', [OrderController::class, 'store'], ['auth', 'role:sales_rep', 'csrf']);
$router->get('/sales/orders', [OrderController::class, 'salesIndex'], ['auth', 'role:sales_rep']);
$router->get('/sales/orders/{id}', [OrderController::class, 'salesShow'], ['auth', 'role:sales_rep']);
$router->get('/sales/payments/create', [PaymentController::class, 'create'], ['auth', 'role:sales_rep']);

// Shared AJAX & Payment Endpoints
$router->get('/ajax/retailer/{id}/credit', [RetailerController::class, 'ajaxCredit'], ['auth', 'role:sales_rep,credit_manager,admin']);
$router->get('/ajax/retailer/{id}/unpaid-orders', [PaymentController::class, 'ajaxUnpaidOrders'], ['auth', 'role:sales_rep,credit_manager']);
$router->get('/ajax/products/search', [ProductController::class, 'ajaxSearch'], ['auth', 'role:sales_rep,admin']);
$router->get('/ajax/pricing', [ProductController::class, 'ajaxPricing'], ['auth', 'role:sales_rep,admin']);
$router->post('/payments/store', [PaymentController::class, 'store'], ['auth', 'role:sales_rep,credit_manager', 'csrf']);

// Credit Manager Routes (M1 - M6)
$router->get('/credit/dashboard', [CreditController::class, 'dashboard'], ['auth', 'role:credit_manager']);
$router->get('/credit/holds', [CreditController::class, 'holds'], ['auth', 'role:credit_manager']);
$router->get('/credit/holds/{id}', [CreditController::class, 'showHold'], ['auth', 'role:credit_manager']);
$router->post('/credit/holds/{id}/approve', [CreditController::class, 'approve'], ['auth', 'role:credit_manager', 'csrf']);
$router->post('/credit/holds/{id}/reject', [CreditController::class, 'reject'], ['auth', 'role:credit_manager', 'csrf']);
$router->get('/credit/overdue', [CreditController::class, 'overdue'], ['auth', 'role:credit_manager']);
$router->get('/credit/retailers/{id}/statement', [CreditController::class, 'statement'], ['auth', 'role:credit_manager']);
$router->get('/credit/overrides', [CreditController::class, 'overrides'], ['auth', 'role:credit_manager']);
$router->get('/credit/orders/{id}', [CreditController::class, 'showOrder'], ['auth', 'role:credit_manager']);
$router->post('/credit/orders/{id}/cancel', [CreditController::class, 'cancelOrder'], ['auth', 'role:credit_manager', 'csrf']);
$router->get('/credit/payments/create', [PaymentController::class, 'create'], ['auth', 'role:credit_manager']);
$router->get('/credit/reports', [CreditController::class, 'reports'], ['auth', 'role:credit_manager']);

// Warehouse Dispatcher Routes (W1 - W5)
$router->get('/warehouse/dashboard', [WarehouseController::class, 'dashboard'], ['auth', 'role:warehouse']);
$router->get('/warehouse/orders', [WarehouseController::class, 'confirmed'], ['auth', 'role:warehouse']);
$router->get('/warehouse/orders/{id}', [WarehouseController::class, 'showDispatch'], ['auth', 'role:warehouse']);
$router->post('/warehouse/orders/{id}/dispatch', [WarehouseController::class, 'dispatchOrder'], ['auth', 'role:warehouse', 'csrf']);
$router->post('/warehouse/orders/{id}/deliver', [WarehouseController::class, 'markDelivered'], ['auth', 'role:warehouse', 'csrf']);
$router->get('/warehouse/history', [WarehouseController::class, 'history'], ['auth', 'role:warehouse']);

// GST Invoice Routes (W4 + view/download)
$router->get('/invoices/{orderId}/view', [InvoiceController::class, 'view'], ['auth', 'role:warehouse,admin,credit_manager,sales_rep']);
$router->get('/invoices/{orderId}/pdf', [InvoiceController::class, 'pdf'], ['auth', 'role:warehouse,admin,credit_manager,sales_rep']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (\Throwable $e) {
    Logger::error('Unhandled exception: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
    ]);

    http_response_code(500);
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $config['app']['debug'] ? $e->getMessage() : 'An unexpected server error occurred.',
            'data' => (object) [],
        ]);
        exit;
    }

    echo View::render('errors/500', [
        'title' => 'Server Error',
        'message' => $config['app']['debug'] ? $e->getMessage() : 'An unexpected error occurred. Please check the application logs.',
        'config' => $config,
        'currentUser' => Auth::user(),
        'flashes' => [],
    ], Auth::check() ? 'app' : 'guest');
}
