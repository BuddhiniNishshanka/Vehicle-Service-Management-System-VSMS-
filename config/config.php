<?php
/**
 * Vehicle Service Management System - Configuration
 * Enterprise-grade VSMS
 */

declare(strict_types=1);

// Environment
define('APP_ENV', 'development'); // development | production
define('APP_NAME', 'VSMS - Vehicle Service Management');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/vsms'); // Change in production

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'vsms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Security
define('SESSION_NAME', 'VSMS_SESSION');
define('SESSION_LIFETIME', 7200); // 2 hours
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_COST', 12);

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('LOG_PATH', ROOT_PATH . '/logs');

// Pagination
define('ITEMS_PER_PAGE', 15);

// Timezone
date_default_timezone_set('Asia/Colombo');

// Error handling
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Autoload simple classes
spl_autoload_register(function (string $class): void {
    $paths = [
        ROOT_PATH . '/includes/' . $class . '.php',
        ROOT_PATH . '/includes/classes/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

