<?php

/**
 * Fidelo Application Bootstrap
 * Loads environment variables and initializes the application
 */

require_once __DIR__ . '/vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Enable error reporting in development
if ($_ENV['APP_ENV'] === 'development' && $_ENV['APP_DEBUG']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

// Set default timezone
date_default_timezone_set('UTC');

// Create storage directories if they don't exist
$storagePath = __DIR__ . '/storage';
$logsPath = $storagePath . '/logs';

if (!is_dir($logsPath)) {
    mkdir($logsPath, 0755, true);
}

// Set error and exception handlers
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    $error = [
        'type' => $errno,
        'message' => $errstr,
        'file' => $errfile,
        'line' => $errline,
        'timestamp' => date('Y-m-d H:i:s'),
    ];
    
    error_log(json_encode($error), 3, getenv('LOG_PATH') . '/errors.log');
    
    return false;
});

set_exception_handler(function ($exception) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal Server Error',
        'message' => $_ENV['APP_DEBUG'] ? $exception->getMessage() : 'An error occurred'
    ]);
    
    error_log($exception->__toString(), 3, getenv('LOG_PATH') . '/exceptions.log');
});

// CORS headers
header('Access-Control-Allow-Origin: ' . ($_ENV['FRONTEND_URL'] ?? '*'));
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

return true;
