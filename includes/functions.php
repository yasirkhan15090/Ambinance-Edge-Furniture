<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/security.php';

// Define Site URL
define('SITE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . str_replace('/includes', '', dirname($_SERVER['SCRIPT_NAME'])));

// Include SEO functions
require_once __DIR__ . '/seo.php';

// Include image helpers
require_once __DIR__ . '/image-helpers.php';

// Configure Session Security and Expiration
// Set session cookie parameters
$isSecure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '', 
    'secure' => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Set server-side session data to persist for 24 hours (cleanup only)
ini_set('session.gc_maxlifetime', 86400);
ini_set('session.use_only_cookies', 1);

session_start();

// Enforce hard 24-hour expiration from last activity
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 86400)) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

/**
 * Get Site Setting
 */
$siteSettings = null;
function getSetting($key, $default = '') {
    global $pdo, $siteSettings;
    
    if ($siteSettings === null) {
        try {
            $stmt = $pdo->query("SELECT `key`, `value` FROM settings");
            $siteSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $e) {
            $siteSettings = [];
            error_log("Settings table query failed: " . $e->getMessage());
        }
    }
    
    return $siteSettings[$key] ?? $default;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Clean data for output
 */
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Format price
 */
function formatPrice($price) {
    $symbol = getSetting('currency_symbol', CURRENCY_DEFAULT);
    return $symbol . number_format($price, 2, '.', ',');
}

/**
 * Redirect helper
 */
function redirect($url) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header("Location: " . $url);
    exit;
}

/**
 * Get Cart Total
 */
function getCartTotal() {
    $total = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }
    }
    return $total;
}

/**
 * Get Cart/Wishlist Counts
 */
function getCartCount() {
    $count = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) $count += $item['quantity'];
    }
    return $count;
}

function getWishlistCount() {
    return isset($_SESSION['wishlist']) ? count($_SESSION['wishlist']) : 0;
}

/**
 * Intelligent Asset Fetcher
 * Returns WebP if available, otherwise fallback
 */
function getAsset($path) {
    // In production, this would check file_exists for .webp version
    // For now, it returns the original path but provides the architectural hook
    return $path;
}

/**
 * Slugify a string
 */
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    if (empty($text)) return 'n-a';
    return $text;
}
