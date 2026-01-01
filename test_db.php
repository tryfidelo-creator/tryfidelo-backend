<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Config\Config;
use App\Config\Database;

Config::load();

// Test 1: Try to fetch all users
echo "=== Test 1: Fetch all users ===\n";
$users = Database::query('users');
echo json_encode($users, JSON_PRETTY_PRINT) . "\n\n";

// Test 2: Try to fetch specific user
echo "=== Test 2: Fetch customer@demo.com ===\n";
$user = Database::fetchOne(
    "SELECT * FROM users WHERE email = ? LIMIT 1",
    ['customer@demo.com']
);
echo json_encode($user, JSON_PRETTY_PRINT) . "\n\n";

// Test 3: Try direct REST API call
echo "=== Test 3: Direct REST API select ===\n";
$api = \App\Config\SupabaseAPI::getInstance();
$result = $api->select('users', ['*'], ['email' => 'customer@demo.com']);
echo json_encode($result, JSON_PRETTY_PRINT) . "\n\n";
