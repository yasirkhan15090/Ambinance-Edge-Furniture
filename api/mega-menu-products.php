<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$subcategorySlug = $_GET['subcategory'] ?? '';

if (empty($subcategorySlug)) {
    echo json_encode(['products' => []]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.name,
            p.slug,
            p.price,
            p.featured_image
        FROM products p
        JOIN subcategories s ON p.subcategory_id = s.id
        WHERE 
            s.slug = ?
            AND p.is_available = 1
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT 6
    ");
    
    $stmt->execute([$subcategorySlug]);
    $products = $stmt->fetchAll();
    
    echo json_encode(['products' => $products]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch products', 'products' => []]);
}
