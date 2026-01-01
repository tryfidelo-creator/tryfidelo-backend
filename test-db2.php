<?php
$env = parse_ini_file(__DIR__ . '/.env.local');

$host = $env['DB_HOST'];
$port = $env['DB_PORT'];
$user = $env['DB_USER'];
$pass = $env['DB_PASS'];
$db = $env['DB_NAME'];

echo "Testing connection with IPv6...\n\n";

// Try with IPv6 specific notation
$dsn = "pgsql:host=[$host];port=$port;dbname=$db;sslmode=require";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 10,
    ]);
    echo "✅ Connection successful with IPv6!\n";
} catch (Exception $e) {
    echo "❌ IPv6 failed: " . $e->getMessage() . "\n\n";
    
    echo "Trying with standard connection...\n";
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require";
    
    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10,
        ]);
        echo "✅ Connection successful with standard format!\n";
    } catch (Exception $e2) {
        echo "❌ Standard failed: " . $e2->getMessage() . "\n";
    }
}
?>
