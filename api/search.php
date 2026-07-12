<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$query = Validator::sanitize($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode(['products' => []]);
    exit;
}

try {
    $searchTerm = "%$query%";
    
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.name,
            p.slug,
            p.price,
            p.featured_image as image,
            c.name as category
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE 
            p.is_available = 1
            AND (
                p.name LIKE ? 
                OR p.description LIKE ? 
                OR p.material LIKE ?
                OR p.short_description LIKE ?
            )
        ORDER BY 
            CASE 
                WHEN p.name LIKE ? THEN 1
                WHEN p.short_description LIKE ? THEN 2
                ELSE 3
            END,
            p.is_featured DESC,
            p.created_at DESC
        LIMIT 12
    ");
    
    $stmt->execute([
        $searchTerm, 
        $searchTerm, 
        $searchTerm, 
        $searchTerm,
        $searchTerm,
        $searchTerm
    ]);
    
    $products = $stmt->fetchAll();
    
    echo json_encode(['products' => $products]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Search failed', 'products' => []]);
}
