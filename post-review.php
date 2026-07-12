<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die("Security check failed.");
    }
    
    $productId = (int)($_POST['product_id'] ?? 0);
    $customerName = Validator::sanitize($_POST['customer_name'] ?? '');
    $customerEmail = Validator::sanitize($_POST['customer_email'] ?? '');
    $rating = (int)($_POST['rating'] ?? 5);
    $title = Validator::sanitize($_POST['title'] ?? '');
    $comment = Validator::sanitize($_POST['comment'] ?? '');
    
    // Safety checks
    if ($productId && $customerName && $comment) {
        try {
            // Reviews are pending by default and approved by admin
            $stmt = $pdo->prepare("INSERT INTO product_reviews (product_id, user_name, title, rating, review_text, status, is_global) VALUES (?, ?, ?, ?, ?, 'pending', 0)");
            $stmt->execute([
                $productId,
                $customerName,
                $title,
                $rating,
                $comment
            ]);

            // Set a session message for the user
            $_SESSION['review_pending'] = true;
            
            redirect("product.php?id=$productId&review_submitted=1");
        } catch (Exception $e) {
            die("Error submitting review: " . h($e->getMessage()));
        }
    } else {
        redirect("product.php?id=$productId&error=missing_fields");
    }
} else {
    redirect('index.php');
}
?>
