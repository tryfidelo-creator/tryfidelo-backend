<?php
// Test database connection
require_once __DIR__ . '/.env.local';

$lines = file(__DIR__ . '/.env.local', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$env = [];
foreach ($lines as $line) {
    if (strpos($line, '=') !== false && $line[0] !== '#') {
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value);
    }
}

echo "Database Configuration:\n";
echo "Host: " . $env['DB_HOST'] . "\n";
echo "Port: " . $env['DB_PORT'] . "\n";
echo "User: " . $env['DB_USER'] . "\n";
echo "Database: " . $env['DB_NAME'] . "\n\n";

$dsn = "pgsql:host=" . $env['DB_HOST'] . ";port=" . $env['DB_PORT'] . ";dbname=" . $env['DB_NAME'];
echo "DSN: " . $dsn . "\n\n";

try {
    $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "✅ Database connection successful!\n";
} catch (PDOException $e) {
    echo "❌ Connection failed: " . $e->getMessage() . "\n";
}
?>
