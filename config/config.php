<?php
/**
 * AGRIVA Configuration
 */

define('APP_NAME', 'AGRIVA');
define('APP_TAGLINE_EN', 'Direct from Nature to Your Doorstep');
define('APP_TAGLINE_TA', 'இயற்கையின் மடியிலிருந்து உங்கள் இல்லத்திற்கு');
// Auto-detect URL so it works both locally and on Vercel
$_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host   = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
define('APP_URL', $_scheme . '://' . $_host);

// Database Configuration (supports both local XAMPP and Vercel environment variables)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'agriva_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Business & Operational Constants
define('PLATFORM_COMMISSION_PCT', 5.0); // 5%
define('BASE_DELIVERY_FEE', 35.00);     // ₹35 base
define('DELIVERY_FEE_PER_KM', 7.00);    // ₹7 per km
define('DELIVERY_PARTNER_SHARE_PCT', 80.0); // 80% of delivery fee to driver
define('PLATFORM_SERVICE_FEE', 10.00);  // ₹10 platform convenience fee

// Security & Sessions
define('SESSION_LIFETIME', 86400 * 7); // 7 days
define('CSRF_TOKEN_KEY', '_agriva_csrf_token');

// Directory paths
define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', ROOT_PATH . '/src');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('UPLOADS_PATH', ROOT_PATH . '/public/uploads');

// Default Language
if (!defined('DEFAULT_LANG')) {
    define('DEFAULT_LANG', 'en');
}

// Payment & UPI Configuration
define('AGRIVA_UPI_ID', getenv('AGRIVA_UPI_ID') ?: 'agriva.harvest@okaxis');
define('AGRIVA_UPI_PAYEE_NAME', getenv('AGRIVA_UPI_PAYEE_NAME') ?: 'AGRIVA Marketplace');
define('AGRIVA_MERCHANT_CODE', getenv('AGRIVA_MERCHANT_CODE') ?: 'AGRIVA5499');
define('PAYMENT_GATEWAY_MODE', getenv('PAYMENT_GATEWAY_MODE') ?: 'sandbox'); // 'sandbox' (test/demo) or 'live'
define('PAYMENT_SESSION_TIMEOUT_MINS', 20);
