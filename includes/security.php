<?php
/**
 * Security Helper Functions
 * CSRF protection, input validation, XSS prevention
 */

// ===== CSRF Protection =====

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool True if valid
 */
function verifyCSRFToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Output CSRF token input field
 */
function csrfField() {
    $token = generateCSRFToken();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Get CSRF token for AJAX requests
 * @return string CSRF token
 */
function getCSRFToken() {
    return generateCSRFToken();
}

// ===== Input Validation =====

class Validator {
    /**
     * Validate email address
     */
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Check if value is not empty
     */
    public static function required($value) {
        return !empty(trim($value));
    }
    
    /**
     * Check minimum length
     */
    public static function minLength($value, $min) {
        return strlen(trim($value)) >= $min;
    }
    
    /**
     * Check maximum length
     */
    public static function maxLength($value, $max) {
        return strlen(trim($value)) <= $max;
    }
    
    /**
     * Check if numeric
     */
    public static function numeric($value) {
        return is_numeric($value);
    }
    
    /**
     * Check if integer
     */
    public static function integer($value) {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }
    
    /**
     * Check if positive number
     */
    public static function positive($value) {
        return is_numeric($value) && $value > 0;
    }
    
    /**
     * Validate phone number (basic)
     */
    public static function phone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        return strlen($phone) >= 10 && strlen($phone) <= 15;
    }
    
    /**
     * Validate URL
     */
    public static function url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Check if value matches pattern
     */
    public static function pattern($value, $pattern) {
        return preg_match($pattern, $value) === 1;
    }
    
    /**
     * Sanitize string (remove HTML tags and trim)
     */
    public static function sanitize($value) {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Sanitize for database (prevent SQL injection)
     */
    public static function sanitizeSQL($value, $pdo) {
        return $pdo->quote($value);
    }
}

// ===== XSS Prevention =====

/**
 * Escape output (shorthand for htmlspecialchars)
 * @param string $string String to escape
 * @return string Escaped string
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Escape for JavaScript
 * @param string $string String to escape
 * @return string Escaped string
 */
function escapeJS($string) {
    return json_encode($string, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/**
 * Escape for URL
 * @param string $string String to escape
 * @return string Escaped string
 */
function escapeURL($string) {
    return urlencode($string);
}

// ===== Error Logging =====

/**
 * Log error to file
 * @param string $message Error message
 * @param array $context Additional context
 */
function logError($message, $context = []) {
    $logDir = __DIR__ . '/../logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/app-errors.log';
    $timestamp = date('[Y-m-d H:i:s]');
    $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
    $logMessage = "$timestamp $message$contextStr" . PHP_EOL;
    
    error_log($logMessage, 3, $logFile);
}

/**
 * Log security event
 * @param string $event Event description
 * @param array $context Additional context
 */
function logSecurityEvent($event, $context = []) {
    $logDir = __DIR__ . '/../logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/security.log';
    $timestamp = date('[Y-m-d H:i:s]');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
    $logMessage = "$timestamp [$ip] $event$contextStr" . PHP_EOL;
    
    error_log($logMessage, 3, $logFile);
}

// ===== Rate Limiting =====

/**
 * Simple rate limiting
 * @param string $key Unique key for this action
 * @param int $maxAttempts Maximum attempts allowed
 * @param int $timeWindow Time window in seconds
 * @return bool True if allowed, false if rate limited
 */
function checkRateLimit($key, $maxAttempts = 5, $timeWindow = 60) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $rateLimitKey = 'rate_limit_' . $key;
    $now = time();
    
    if (!isset($_SESSION[$rateLimitKey])) {
        $_SESSION[$rateLimitKey] = [];
    }
    
    // Remove old attempts
    $_SESSION[$rateLimitKey] = array_filter($_SESSION[$rateLimitKey], function($timestamp) use ($now, $timeWindow) {
        return ($now - $timestamp) < $timeWindow;
    });
    
    // Check if limit exceeded
    if (count($_SESSION[$rateLimitKey]) >= $maxAttempts) {
        logSecurityEvent("Rate limit exceeded for key: $key", [
            'attempts' => count($_SESSION[$rateLimitKey]),
            'max_attempts' => $maxAttempts,
            'time_window' => $timeWindow
        ]);
        return false;
    }
    
    // Add current attempt
    $_SESSION[$rateLimitKey][] = $now;
    
    return true;
}

// ===== Password Hashing =====

/**
 * Hash password securely
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 * @param string $password Plain text password
 * @param string $hash Hashed password
 * @return bool True if password matches
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Check if password needs rehashing
 * @param string $hash Hashed password
 * @return bool True if needs rehashing
 */
function passwordNeedsRehash($hash) {
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
}
