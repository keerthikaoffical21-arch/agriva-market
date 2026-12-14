<?php
/**
 * AGRIVA - Master Routing and Bootstrap Entry Point
 */

// If requested URI is a static file that exists on disk, let built-in server handle it directly
if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $fullPath = __DIR__ . $path;
    if ($path !== '/' && file_exists($fullPath) && !is_dir($fullPath)) {
        return false;
    }
}

require_once __DIR__ . '/config/config.php';

// PSR-4 style autoloader for Agriva namespace
spl_autoload_register(function ($class) {
    $prefix = 'Agriva\\';
    $baseDir = __DIR__ . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use Agriva\Core\Router;
use Agriva\Core\Response;
use Agriva\Core\Auth;
use Agriva\Controllers\AuthController;
use Agriva\Controllers\ProductController;
use Agriva\Controllers\CartController;
use Agriva\Controllers\OrderController;
use Agriva\Controllers\DeliveryController;
use Agriva\Controllers\FarmerController;
use Agriva\Controllers\StaffController;
use Agriva\Controllers\AdminController;
use Agriva\Controllers\ReviewController;
use Agriva\Controllers\NotificationController;
use Agriva\Controllers\PaymentController;

// ==========================================
// 1. Web Page Routes
// ==========================================

// Public & Customer Pages
Router::get('/', 'home');
Router::get('/products', 'catalog');
Router::get('/catalog', 'catalog');
Router::get('/product/{id}', 'product-detail');
Router::get('/cart', 'checkout', ['auth' => true]);
Router::get('/checkout', 'checkout', ['auth' => true]);
Router::get('/payment', [PaymentController::class, 'showPayment'], ['auth' => true]);
Router::get('/login', 'auth/login');
Router::get('/register', 'auth/register');
Router::get('/logout', [AuthController::class, 'logout']);

Router::get('/customer/dashboard', 'customer/dashboard', ['auth' => true, 'role' => 'customer']);
Router::get('/customer/orders', 'customer/orders', ['auth' => true, 'role' => 'customer']);
Router::get('/orders/{id}/receipt-pdf', [OrderController::class, 'downloadReceiptPdf'], ['auth' => true]);
Router::get('/orders/{id}', 'customer/order-detail', ['auth' => true]);

// Farmer Pages
Router::get('/farmer/dashboard', [FarmerController::class, 'dashboard'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);
Router::get('/farmer/daily-availability', [FarmerController::class, 'dailyAvailability'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);
Router::get('/farmer/products', [FarmerController::class, 'products'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);
Router::get('/farmer/orders', [FarmerController::class, 'orders'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);
Router::get('/farmer/settlements', [FarmerController::class, 'settlements'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);

// Delivery Partner Pages
Router::get('/delivery/dashboard', 'delivery/dashboard', ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);
Router::get('/delivery/tasks', 'delivery/tasks', ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);
Router::get('/delivery/earnings', 'delivery/earnings', ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);

// Staff Pages
Router::get('/staff/dashboard', [StaffController::class, 'dashboard'], ['auth' => true, 'role' => ['staff', 'super_admin']]);

// Super Admin Pages
Router::get('/admin/dashboard', [AdminController::class, 'dashboard'], ['auth' => true, 'role' => 'super_admin']);

// ==========================================
// 2. REST API Routes
// ==========================================

// Auth API
Router::post('/api/auth/login', [AuthController::class, 'login']);
Router::post('/api/auth/quick-login', [AuthController::class, 'quickLogin']);
Router::post('/api/auth/register-customer', [AuthController::class, 'registerCustomer']);
Router::post('/api/auth/register-farmer', [AuthController::class, 'registerFarmer']);
Router::post('/api/auth/switch-lang', [AuthController::class, 'switchLanguage']);

// Products & Catalog API
Router::get('/api/products', [ProductController::class, 'listApi']);
Router::get('/api/products/{id}', [ProductController::class, 'detailApi']);
Router::post('/api/products/daily-availability', [ProductController::class, 'updateDailyAvailability'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);
Router::post('/api/products/create', [ProductController::class, 'createProduct'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);

// Cart & Orders API
Router::post('/api/cart/validate', [CartController::class, 'validateCart'], ['auth' => true]);
Router::post('/api/orders/checkout', [OrderController::class, 'checkout'], ['auth' => true]);
Router::get('/api/orders/{id}', [OrderController::class, 'detail'], ['auth' => true]);
Router::post('/api/farmer/orders/{id}/status', [OrderController::class, 'updateFarmerStatus'], ['auth' => true, 'role' => ['farmer', 'super_admin']]);

// Delivery Partner API
Router::post('/api/delivery/toggle-online', [DeliveryController::class, 'toggleOnline'], ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);
Router::get('/api/delivery/active-tasks', [DeliveryController::class, 'activeTasks'], ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);
Router::post('/api/delivery/accept', [DeliveryController::class, 'accept'], ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);
Router::post('/api/delivery/mark-picked-up', [DeliveryController::class, 'markPickedUp'], ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);
Router::post('/api/delivery/complete', [DeliveryController::class, 'complete'], ['auth' => true, 'role' => ['delivery_partner', 'super_admin']]);

// Staff Operations API
Router::post('/api/staff/verify-farmer', [StaffController::class, 'verifyFarmer'], ['auth' => true]);
Router::post('/api/staff/process-settlement', [StaffController::class, 'processSettlement'], ['auth' => true]);
Router::post('/api/staff/manual-dispatch', [StaffController::class, 'manualDispatch'], ['auth' => true]);

// Super Admin API
Router::post('/api/admin/setting', [AdminController::class, 'updateSetting'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/user-status', [AdminController::class, 'updateUserStatus'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/user-role', [AdminController::class, 'updateUserRole'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/user-create', [AdminController::class, 'createUser'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/user-delete', [AdminController::class, 'deleteUser'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/farmer-verify', [AdminController::class, 'verifyFarmer'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/category-save', [AdminController::class, 'saveCategory'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/category-delete', [AdminController::class, 'deleteCategory'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/product-save', [AdminController::class, 'saveProduct'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/product-delete', [AdminController::class, 'deleteProduct'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/order-update', [AdminController::class, 'updateOrder'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/delivery-assign', [AdminController::class, 'assignDelivery'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/partner-toggle', [AdminController::class, 'togglePartner'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/review-delete', [AdminController::class, 'deleteReview'], ['auth' => true, 'role' => 'super_admin']);
Router::post('/api/admin/test-email', [AdminController::class, 'sendTestEmail'], ['auth' => true, 'role' => 'super_admin']);
Router::get('/api/admin/backup', [AdminController::class, 'downloadBackup'], ['auth' => true, 'role' => 'super_admin']);

// Reviews & Notifications API
Router::post('/api/reviews/submit', [ReviewController::class, 'submit'], ['auth' => true, 'role' => 'customer']);
Router::get('/api/notifications', [NotificationController::class, 'listApi']);
Router::post('/api/notifications/{id}/read', [NotificationController::class, 'markAsRead'], ['auth' => true]);
Router::post('/api/notifications/read-all', [NotificationController::class, 'markAllAsRead'], ['auth' => true]);

// Payment & Financial Ledger API
Router::get('/api/payment/{id}/status', [PaymentController::class, 'getStatusApi'], ['auth' => true]);
Router::post('/api/payment/verify-upi', [PaymentController::class, 'submitUpiVerification'], ['auth' => true]);
Router::post('/api/payment/simulate-gateway', [PaymentController::class, 'simulateGateway'], ['auth' => true]);
Router::post('/api/payment/admin-verify', [PaymentController::class, 'adminVerify'], ['auth' => true]);
Router::get('/api/payment/list', [PaymentController::class, 'listApi'], ['auth' => true]);

// Dispatch incoming HTTP Request
Router::dispatch();
