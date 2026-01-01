<?php
/**
 * Database Connection Test
 */

require_once 'vendor/autoload.php';
require_once 'bootstrap.php';

echo "\n=== Fidelo Backend - Database Test ===\n\n";

try {
    $conn = \App\Config\Database::connect();
    
    if ($conn) {
        echo "✓ Connected to database successfully!\n";
        echo "  Host: " . getenv('DB_HOST') . "\n";
        echo "  Database: " . getenv('DB_NAME') . "\n";
        echo "  User: " . getenv('DB_USER') . "\n";
    } else {
        echo "✗ Failed to connect to database\n";
    }
} catch (\Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "  Code: " . $e->getCode() . "\n";
}

echo "\n=== Testing Environment Variables ===\n\n";

$required = [
    'APP_NAME',
    'DB_HOST',
    'DB_USER',
    'DB_PASS',
    'DB_NAME',
    'JWT_SECRET'
];

foreach ($required as $var) {
    $value = getenv($var);
    if ($value) {
        $display = strlen($value) > 20 ? substr($value, 0, 20) . '...' : $value;
        echo "✓ $var = $display\n";
    } else {
        echo "✗ $var not set\n";
    }
}

echo "\n";

?>
