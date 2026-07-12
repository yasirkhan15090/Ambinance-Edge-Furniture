<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

$response = ['success' => false, 'inWishlist' => false, 'count' => 0];

// Verify CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Security check failed']);
        exit;
    }
}

$action = $_POST['action'] ?? 'toggle';
$productId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($action === 'clear') {
    $_SESSION['wishlist'] = [];
    $response['success'] = true;
    $response['count'] = 0;
} elseif ($productId > 0) {
    if (!isset($_SESSION['wishlist'])) {
        $_SESSION['wishlist'] = [];
    }

    $index = array_search($productId, $_SESSION['wishlist']);

    if ($index !== false) {
        // Remove from wishlist
        array_splice($_SESSION['wishlist'], $index, 1);
        $response['inWishlist'] = false;
    } else {
        // Add to wishlist
        $_SESSION['wishlist'][] = $productId;
        $response['inWishlist'] = true;
    }

    $response['success'] = true;
    $response['count'] = count($_SESSION['wishlist']);
}

// Handle non-AJAX form submission
if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Location: wishlist.php');
    exit;
}

echo json_encode($response);
exit;
