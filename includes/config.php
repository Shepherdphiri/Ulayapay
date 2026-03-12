<?php
// =====================================================
// ULAyAPAY CONFIGURATION FILE
// =====================================================

// Environment detection
$isLocalhost = ($_SERVER['SERVER_NAME'] ?? '') === 'localhost' || 
               ($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1' ||
               strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false;

// Define environment
define('ENVIRONMENT', $isLocalhost ? 'development' : 'production');

// =====================================================
// DATABASE CONFIGURATION
// =====================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ulayapay');
define('DB_PORT', '3306');
define('DB_CHARSET', 'utf8mb4');

// =====================================================
// APPLICATION CONFIGURATION
// =====================================================
define('APP_NAME', 'UlayaPay');
define('APP_VERSION', '1.0.0');
define('APP_TIMEZONE', 'Africa/Blantyre');
define('APP_CURRENCY', 'MWK');

// Dynamic site URL detection
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('SITE_URL', $protocol . $host . '/ulayapay');
define('SITE_NAME', APP_NAME);
define('ADMIN_EMAIL', 'admin@ulayapay.com');
define('SUPPORT_EMAIL', 'support@ulayapay.com');
define('NOREPLY_EMAIL', 'noreply@ulayapay.com');

// =====================================================
// CURRENCY SETTINGS
// =====================================================
define('BASE_CURRENCY', 'MWK');
define('SUPPORTED_CURRENCIES', serialize(['MWK', 'USD', 'ZAR', 'KES', 'TZS', 'UGX', 'GBP']));

// Currency symbols
define('CURRENCY_SYMBOLS', serialize([
    'MWK' => 'MK',
    'USD' => '$',
    'ZAR' => 'R',
    'KES' => 'KSh',
    'TZS' => 'TSh',
    'UGX' => 'USh',
    'GBP' => '£'
]));

// =====================================================
// SECURITY CONFIGURATION
// =====================================================

// Session configuration - These must be set BEFORE session_start()
// We'll store them as defines and apply them in a separate session config file
define('SESSION_NAME', 'ulayapay_session');
define('SESSION_HTTPONLY', true);
define('SESSION_SECURE', ENVIRONMENT === 'production');
define('SESSION_SAMESITE', 'Strict');
define('SESSION_LIFETIME', 7200); // 2 hours

// Security keys (change these in production)
define('SECRET_KEY', 'your-secret-key-here-change-in-production');
define('CSRF_KEY', 'your-csrf-key-here-change-in-production');
define('ENCRYPTION_KEY', 'your-encryption-key-here-change-in-production');

// Password settings
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_MIXED_CASE', true);
define('PASSWORD_REQUIRE_NUMBERS', true);
define('PASSWORD_REQUIRE_SYMBOLS', true);

// Login security
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT_MINUTES', 15);
define('SESSION_TIMEOUT_MINUTES', 120);

// =====================================================
// EMAIL CONFIGURATION
// =====================================================

// SMTP Configuration (update with your email settings)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_FROM_ADDRESS', NOREPLY_EMAIL);
define('MAIL_FROM_NAME', APP_NAME);

// =====================================================
// MOBILE MONEY API CONFIGURATION (SIMULATED)
// =====================================================

define('AIRTEL_API_KEY', ENVIRONMENT === 'production' ? 'live_airtel_key_here' : 'sandbox_airtel_key');
define('TNM_API_KEY', ENVIRONMENT === 'production' ? 'live_tnm_key_here' : 'sandbox_tnm_key');
define('MPESA_API_KEY', ENVIRONMENT === 'production' ? 'live_mpesa_key_here' : 'sandbox_mpesa_key');

// API endpoints
define('AIRTEL_API_URL', ENVIRONMENT === 'production' ? 'https://api.airtel.com/v1' : 'https://sandbox.airtel.com/v1');
define('TNM_API_URL', ENVIRONMENT === 'production' ? 'https://api.tnm.com/v1' : 'https://sandbox.tnm.com/v1');
define('MPESA_API_URL', ENVIRONMENT === 'production' ? 'https://api.safaricom.com/v1' : 'https://sandbox.safaricom.com/v1');

// =====================================================
// TRANSACTION LIMITS
// =====================================================

define('MIN_DEPOSIT_MWK', 1000);
define('MAX_DEPOSIT_MWK', 10000000);
define('MIN_DEPOSIT_USD', 5);
define('MAX_DEPOSIT_USD', 5000);

define('MIN_WITHDRAWAL_MWK', 1000);
define('MAX_WITHDRAWAL_MWK', 1000000);
define('MIN_WITHDRAWAL_USD', 10);
define('MAX_WITHDRAWAL_USD', 2000);

define('DAILY_TRANSACTION_LIMIT_MWK', 5000000);
define('DAILY_TRANSACTION_LIMIT_USD', 10000);

// =====================================================
// FEE CONFIGURATION
// =====================================================

define('TRANSACTION_FEE_PERCENTAGE', 1.0); // 1%
define('MIN_TRANSACTION_FEE_MWK', 500);
define('MAX_TRANSACTION_FEE_MWK', 5000);
define('MIN_TRANSACTION_FEE_USD', 1);
define('MAX_TRANSACTION_FEE_USD', 50);

define('EXCHANGE_FEE_PERCENTAGE', 0.5); // 0.5%

// =====================================================
// CACHE CONFIGURATION
// =====================================================

define('CACHE_ENABLED', ENVIRONMENT === 'production');
define('CACHE_DIR', __DIR__ . '/../cache/');
define('CACHE_LIFETIME', 3600); // 1 hour

// =====================================================
// FILE UPLOAD CONFIGURATION
// =====================================================

define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', serialize(['jpg', 'jpeg', 'png', 'pdf']));
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// =====================================================
// ERROR REPORTING & LOGGING
// =====================================================

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Error reporting based on environment
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/error.log');
}

// Create logs directory if it doesn't exist
if (!file_exists(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}

// =====================================================
// TIME CONSTANTS
// =====================================================

define('ONE_MINUTE', 60);
define('ONE_HOUR', 3600);
define('ONE_DAY', 86400);
define('ONE_WEEK', 604800);
define('ONE_MONTH', 2592000);

// =====================================================
// API RESPONSE CODES
// =====================================================

define('HTTP_OK', 200);
define('HTTP_CREATED', 201);
define('HTTP_BAD_REQUEST', 400);
define('HTTP_UNAUTHORIZED', 401);
define('HTTP_FORBIDDEN', 403);
define('HTTP_NOT_FOUND', 404);
define('HTTP_SERVER_ERROR', 500);

// =====================================================
// MAINTENANCE MODE
// =====================================================

define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'System is under maintenance. Please check back later.');

// =====================================================
// FEATURE FLAGS
// =====================================================

define('ENABLE_2FA', true);
define('ENABLE_SOCIAL_LOGIN', true);
define('ENABLE_QR_PAYMENTS', false);
define('ENABLE_API_ACCESS', false);

// =====================================================
// BOOTSTRAP FUNCTIONS
// =====================================================

/**
 * Get supported currencies as array
 */
function getSupportedCurrencies() {
    return unserialize(SUPPORTED_CURRENCIES);
}

/**
 * Get currency symbol
 */
function getCurrencySymbol($currency) {
    $symbols = unserialize(CURRENCY_SYMBOLS);
    return $symbols[$currency] ?? $currency;
}

/**
 * Check if site is in maintenance mode
 */
function isMaintenanceMode() {
    return MAINTENANCE_MODE && ENVIRONMENT === 'production';
}

/**
 * Get environment-specific configuration
 */
function getConfig($key, $default = null) {
    $config = [
        'app_name' => APP_NAME,
        'app_version' => APP_VERSION,
        'environment' => ENVIRONMENT,
        'debug' => ENVIRONMENT === 'development',
    ];
    
    return $config[$key] ?? $default;
}

// DO NOT start session here - sessions should be started in individual pages
// DO NOT set session ini settings here - they must be set before session_start()

// CSRF Protection functions - but don't generate token here
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verifyCSRFToken')) {
    function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
?>