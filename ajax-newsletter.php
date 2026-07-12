<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Security check failed.']);
        exit;
    }

    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a valid email address.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO newsletter (email) VALUES (?)");
        $stmt->execute([$email]);
        
        echo json_encode(['success' => true, 'message' => 'Welcome to the inner circle of excellence.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Our system is currently busy. Please try later.']);
    }
}
