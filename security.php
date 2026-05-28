<?php
/**
 * Security utility functions
 */

/**
 * Escape HTML special characters for XML output
 * Safe for use in XML content, attributes, and CDATA
 * @param mixed $value The value to escape
 * @return string Escaped value
 */
function xml_escape($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_XML1 | ENT_QUOTES,
        'UTF-8'
    );
}

/**
 * Validate and sanitize incoming POST data
 * @param array $data The data to validate
 * @param array $required Required field names
 * @return array|bool Validated data array or false on failure
 */
function validate_post_data($data, $required = []) {
    if (!is_array($data)) {
        return false;
    }

    foreach ($required as $field) {
        if (empty($data[$field])) {
            return false;
        }
    }

    return $data;
}

/**
 * Constant-time string comparison for timing attack prevention
 * @param string $known The expected value
 * @param string $user The user-provided value
 * @return bool True if strings match
 */
function secure_compare($known, $user) {
    if (!is_string($known) || !is_string($user)) {
        return false;
    }
    return hash_equals($known, $user);
}

/**
 * Rate limiter using file-based token bucket
 * @param string $identifier Unique identifier (e.g., IP address)
 * @param int $max_requests Maximum requests allowed
 * @param int $window_minutes Time window in minutes
 * @return bool True if request is allowed
 */
function rate_limit($identifier, $max_requests = RATE_LIMIT_REQUESTS_PER_MINUTE, $window_minutes = 1) {
    $dir = sys_get_temp_dir() . '/rss_feed_rate_limit';
    
    // Create directory if it doesn't exist
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }

    $file = $dir . '/' . hash('sha256', $identifier) . '.json';
    $now = time();
    $window_seconds = $window_minutes * 60;
    $requests = [];

    // Read existing requests
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        $requests = is_array($data) ? $data : [];
        
        // Remove old requests outside the window
        $requests = array_filter($requests, function($timestamp) use ($now, $window_seconds) {
            return ($now - $timestamp) < $window_seconds;
        });
    }

    // Check if limit exceeded
    if (count($requests) >= $max_requests) {
        return false;
    }

    // Add current request
    $requests[] = $now;
    file_put_contents($file, json_encode(array_values($requests)), LOCK_EX);

    return true;
}

/**
 * Get client IP address safely
 * Handles proxies and load balancers
 * @return string Client IP address
 */
function get_client_ip() {
    // Check for IP from shared internet
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }
    // Check for IP passed from proxy
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // Handle multiple IPs (take the first one)
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    }
    // Default to REMOTE_ADDR
    else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    }

    // Validate IP format
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }

    return 'INVALID';
}

/**
 * Log security events
 * @param string $event Event type
 * @param array $context Additional context data
 * @return void
 */
function log_security_event($event, $context = []) {
    if (!DEBUG_MODE) {
        return;
    }

    $logFile = __DIR__ . '/security.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = get_client_ip();
    $message = "[$timestamp] IP: $ip | Event: $event";

    if (!empty($context)) {
        $message .= ' | ' . json_encode($context);
    }

    error_log($message . PHP_EOL, 3, $logFile);
}
