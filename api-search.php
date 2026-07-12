<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

$q = $_GET['q'] ?? '';

if (strlen($q) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, price, slug, featured_image, images FROM products WHERE name LIKE ? OR description LIKE ? LIMIT 5");
$stmt->execute(["%$q%", "%$q%"]);
$products = $stmt->fetchAll();

$results = [];
foreach ($products as $p) {
    $images = json_decode($p['images'] ?? '[]', true);
    $img = !empty($p['featured_image']) ? $p['featured_image'] : ($images[0] ?? 'assets/images/placeholder.jpg');
    $results[] = [
        'id' => $p['id'],
        'name' => $p['name'],
        'price' => formatPrice($p['price']),
        'url' => 'product.php?id=' . $p['id'],
        'image' => $img
    ];
}

echo json_encode(['results' => $results]);
?>
