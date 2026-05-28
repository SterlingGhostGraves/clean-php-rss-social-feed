<?php
/**
 * add-item.php
 * Secure endpoint for receiving new RSS feed items
 * Validates requests via secret header and applies rate limiting
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

header('Content-Type: application/json; charset=utf-8');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method Not Allowed'
    ]);
    exit;
}

// Get client IP for rate limiting and logging
$clientIp = get_client_ip();

// Apply rate limiting
if (!rate_limit($clientIp, RATE_LIMIT_REQUESTS_PER_MINUTE, 1)) {
    log_security_event('RATE_LIMIT_EXCEEDED', ['ip' => $clientIp]);
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'error' => 'Too Many Requests'
    ]);
    exit;
}

// Validate secret header
$incomingSecret = $_SERVER['HTTP_X_FEED_SECRET'] ?? '';

if (empty(FEED_SECRET)) {
    log_security_event('CONFIGURATION_ERROR', ['message' => 'FEED_SECRET not configured']);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server Configuration Error'
    ]);
    exit;
}

if (!secure_compare(FEED_SECRET, $incomingSecret)) {
    log_security_event('AUTHENTICATION_FAILED', ['ip' => $clientIp]);
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Forbidden'
    ]);
    exit;
}

// Read and validate JSON body
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || !is_array($data)) {
    log_security_event('INVALID_JSON', ['ip' => $clientIp]);
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Invalid JSON body'
    ]);
    exit;
}

// Validate required fields
$required = ['title', 'caption', 'guid'];
if (!validate_post_data($data, $required)) {
    $missing = [];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $missing[] = $field;
        }
    }
    log_security_event('MISSING_FIELDS', ['ip' => $clientIp, 'missing' => $missing]);
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Missing required fields: ' . implode(', ', $missing)
    ]);
    exit;
}

// Get items file path
$file = __DIR__ . '/items.json';

// Initialize items file if it doesn't exist
if (!file_exists($file)) {
    if (!file_put_contents($file, json_encode([]), LOCK_EX)) {
        log_security_event('FILE_CREATION_FAILED', ['ip' => $clientIp, 'file' => $file]);
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Could not create items.json',
            'file_path' => $file
        ]);
        exit;
    }
}

// Read existing items
$items = json_decode(file_get_contents($file), true);
if (!is_array($items)) {
    $items = [];
}

// Extract and validate GUID
$guid = trim((string) ($data['guid'] ?? ''));
if (empty($guid)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'GUID cannot be empty'
    ]);
    exit;
}

// Remove existing item with same GUID to prevent duplicates
$items = array_values(array_filter($items, function ($item) use ($guid) {
    return ($item['guid'] ?? '') !== $guid;
}));

// Create new item with safe field extraction
$newItem = [
    'title' => trim((string) ($data['title'] ?? '')),
    'caption' => trim((string) ($data['caption'] ?? '')),
    'image_url' => trim((string) ($data['image_url'] ?? '')),
    'alt_text' => trim((string) ($data['alt_text'] ?? '')),
    'source_url' => trim((string) ($data['source_url'] ?? '')),
    'pexels_credit' => trim((string) ($data['pexels_credit'] ?? '')),
    'pexels_page_url' => trim((string) ($data['pexels_page_url'] ?? '')),
    'guid' => $guid,
    'pubDate' => $data['pubDate'] ?? date(DATE_RSS),
    'created_at' => date('c')
];

// Add new item to the beginning
array_unshift($items, $newItem);

// Keep only the latest MAX_ITEMS items
$items = array_slice($items, 0, MAX_ITEMS);

// Prepare JSON for saving
$jsonToSave = json_encode(
    $items,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);

if ($jsonToSave === false) {
    log_security_event('JSON_ENCODE_FAILED', ['ip' => $clientIp]);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Could not encode items data'
    ]);
    exit;
}

// Write to file with exclusive lock
$saved = file_put_contents($file, $jsonToSave, LOCK_EX);

if ($saved === false) {
    log_security_event('FILE_WRITE_FAILED', ['ip' => $clientIp, 'file' => $file]);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Could not write to items.json',
        'file_path' => $file
    ]);
    exit;
}

// Clear stat cache and verify write
clearstatcache(true, $file);

log_security_event('ITEM_ADDED', ['ip' => $clientIp, 'guid' => $guid]);

echo json_encode([
    'success' => true,
    'message' => 'Item added to RSS feed',
    'guid' => $guid,
    'total_items' => count($items),
    'bytes_written' => $saved
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
