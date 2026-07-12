<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    redirect('wishlist.php');
}

$_SESSION['wishlist'] = [];
redirect('wishlist.php');
?>
