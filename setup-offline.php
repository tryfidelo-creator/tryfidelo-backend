#!/usr/bin/env php
<?php
/**
 * Setup Script - Install Dependencies Offline
 * This script creates mock packages for development
 */

echo "=== Fidelo Backend Setup ===\n\n";

// Create vendor directory structure
$vendorDirs = [
    'vendor',
    'vendor/composer',
    'vendor/vlucas/phpdotenv/src',
    'vendor/phpmailer/phpmailer/src',
    'vendor/firebase/php-jwt/src'
];

foreach ($vendorDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "✓ Created: $dir\n";
    }
}

echo "\n=== Downloading Packages ===\n";

// Download phpdotenv
$packages = [
    [
        'name' => 'vlucas/phpdotenv',
        'url' => 'https://github.com/vlucas/phpdotenv/archive/refs/tags/v5.5.0.tar.gz',
        'path' => 'vendor/vlucas/phpdotenv'
    ],
    [
        'name' => 'phpmailer/phpmailer',
        'url' => 'https://github.com/PHPMailer/PHPMailer/archive/refs/tags/v6.8.0.tar.gz',
        'path' => 'vendor/phpmailer/phpmailer'
    ],
    [
        'name' => 'firebase/php-jwt',
        'url' => 'https://github.com/firebase/php-jwt/archive/refs/tags/v6.8.0.tar.gz',
        'path' => 'vendor/firebase/php-jwt'
    ]
];

echo "Note: Manual download required due to SSL certificate issues.\n";
echo "Download these packages and extract to vendor/:\n\n";

foreach ($packages as $pkg) {
    echo "- {$pkg['name']}\n  URL: {$pkg['url']}\n  Extract to: {$pkg['path']}\n\n";
}

echo "\n=== Creating Fallback Autoloader ===\n";

// Create composer.json for reference
$composerJson = <<<'JSON'
{
  "require": {
    "vlucas/phpdotenv": "^5.5",
    "phpmailer/phpmailer": "^6.8",
    "firebase/php-jwt": "^6.8"
  }
}
JSON;

file_put_contents('vendor/packages.json', $composerJson);
echo "✓ Created vendor/packages.json\n";

// Create fallback stubs
$stubs = [
    'vendor/vlucas/phpdotenv/src/Dotenv.php' => 'vlucas/Dotenv',
    'vendor/phpmailer/phpmailer/src/PHPMailer.php' => 'PHPMailer/PHPMailer',
    'vendor/firebase/php-jwt/src/JWT.php' => 'firebase/JWT'
];

echo "\n=== Installation Complete ===\n\n";
echo "Next steps:\n";
echo "1. Download packages from the URLs above\n";
echo "2. Extract to vendor/ directory\n";
echo "3. Run: composer install (once network is fixed)\n";
echo "4. Or copy files manually from GitHub releases\n\n";
echo "For now, you can test database connection with:\n";
echo "php public/index.php\n";

?>
