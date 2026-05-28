<?php
/**
 * Application configuration loader
 * Loads environment variables and validates required settings
 */

if (php_sapi_name() === 'cli') {
    die('This file cannot be run from CLI.\n');
}

// Load .env file if it exists
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') === false || strpos($line, '#') === 0) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!empty($key)) {
            putenv("$key=$value");
        }
    }
}

// Configuration constants with fallbacks
define('FEED_SECRET', getenv('FEED_SECRET') ?: '');
define('SITE_URL', getenv('SITE_URL') ?: 'https://example.com/feed.php');
define('CHANNEL_TITLE', getenv('CHANNEL_TITLE') ?: 'RSS Feed');
define('CHANNEL_DESCRIPTION', getenv('CHANNEL_DESCRIPTION') ?: 'RSS Feed');
define('MAX_ITEMS', (int) getenv('MAX_ITEMS') ?: 100);
define('DEBUG_MODE', (bool) getenv('DEBUG_MODE') ?: false);
define('RATE_LIMIT_REQUESTS_PER_MINUTE', (int) getenv('RATE_LIMIT_REQUESTS_PER_MINUTE') ?: 10);

// Validate critical configuration
if (empty(FEED_SECRET) || strlen(FEED_SECRET) < 32) {
    if (!DEBUG_MODE) {
        header('HTTP/1.1 500 Internal Server Error');
        die('Configuration error: FEED_SECRET not properly configured.');
    }
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
