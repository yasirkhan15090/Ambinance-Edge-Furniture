<?php
/**
 * Admin Authentication & Role Authorization Check
 * Enforces admin visibility and granular role-based access.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_logged_in'])) {
    // If it's an AJAX request (like api-upload), return JSON instead of redirecting
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    // Check if we are already in the admin root (where index.php is the login page)
    $current_dir = basename(dirname($_SERVER['PHP_SELF']));
    if ($current_dir === 'admin') {
        // No redirect needed if we are on index.php (the login page)
        if (basename($_SERVER['PHP_SELF']) !== 'index.php') {
            header("Location: index.php");
            exit;
        }
    } else {
        header("Location: /admin/index.php");
        exit;
    }
}

// Granular Role Access Control
$role = $_SESSION['role'] ?? 'guest';
$current_page = basename($_SERVER['PHP_SELF']);

$restricted_for_staff = [
    'users.php',
    'settings.php',
    'subcategories.php',
    'categories.php'
];

if ($role === 'staff' && in_array($current_page, $restricted_for_staff)) {
    $_SESSION['admin_message'] = "Your rank (Staff) does not permit access to this sector.";
    header("Location: index.php");
    exit;
}
