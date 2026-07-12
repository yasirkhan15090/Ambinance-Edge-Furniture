<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die("Security verification failed. Please try again.");
    }
    $id = $_POST['id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $short_description = trim($_POST['short_description'] ?? '');
    $price = $_POST['price'] ?? 0;
    $compare_at_price = !empty($_POST['compare_at_price']) ? $_POST['compare_at_price'] : null;
    $category_id = $_POST['category_id'] ?? 0;
    $subcategory_id = !empty($_POST['subcategory_id']) ? $_POST['subcategory_id'] : null;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $stock_status = $_POST['stock_status'] ?? 'in_stock';
    $video_url = trim($_POST['video_url'] ?? '');
    $model_3d_url = trim($_POST['model_3d_url'] ?? '');
    $material = trim($_POST['material'] ?? '');
    $dimensions = trim($_POST['dimensions'] ?? '');
    $weight = trim($_POST['weight'] ?? '');

    // Handle Specifications
    $specKeys = $_POST['spec_key'] ?? [];
    $specValues = $_POST['spec_value'] ?? [];
    $specs = [];
    foreach ($specKeys as $index => $key) {
        if (!empty($key)) {
            $specs[$key] = $specValues[$index] ?? '';
        }
    }
    $specificationsJson = json_encode($specs);
    
    // Handle Gallery Images
    $galleryImages = $_POST['gallery_images'] ?? [];
    $imagesJson = json_encode($galleryImages);
    $featured_image = !empty($galleryImages) ? $galleryImages[0] : '';

    // Handle Colors
    $colors = $_POST['colors'] ?? [];
    $colorsJson = json_encode($colors);

    try {
        $pdo->beginTransaction();

        if ($id) {
            // Update existing product
            $stmt = $pdo->prepare("UPDATE products SET 
                name = ?, sku = ?, slug = ?, description = ?, 
                short_description = ?, price = ?, compare_at_price = ?,
                category_id = ?, subcategory_id = ?, is_featured = ?, 
                is_new = ?, is_available = ?, stock_status = ?,
                featured_image = ?, images = ?, colors = ?, video_url = ?, model_3d_url = ?,
                material = ?, dimensions = ?, weight = ?, specifications = ?
                WHERE id = ?");
            $stmt->execute([
                $name, $sku, $slug, $description, 
                $short_description, $price, $compare_at_price, 
                $category_id, $subcategory_id, $is_featured, 
                $is_new, $is_available, $stock_status,
                $featured_image, $imagesJson, $colorsJson, $video_url, $model_3d_url,
                $material, $dimensions, $weight, $specificationsJson, $id
            ]);
            $productId = $id;
        } else {
            // Register new product
            $stmt = $pdo->prepare("INSERT INTO products 
                (name, sku, slug, description, short_description, price, compare_at_price, category_id, subcategory_id, is_featured, is_new, is_available, stock_status, featured_image, images, colors, video_url, model_3d_url, material, dimensions, weight, specifications) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $name, $sku, $slug, $description, $short_description, 
                $price, $compare_at_price, $category_id, $subcategory_id, $is_featured, 
                $is_new, $is_available, $stock_status, $featured_image, $imagesJson, $colorsJson, $video_url, $model_3d_url,
                $material, $dimensions, $weight, $specificationsJson
            ]);
            $productId = $pdo->lastInsertId();
        }

        // --- Handle Sizes/Variations ---
        $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?")->execute([$productId]);

        if (isset($_POST['size_name'])) {
            $stmtSize = $pdo->prepare("INSERT INTO product_sizes (product_id, size_name, size_value, price_adjustment, stock_quantity) VALUES (?, ?, ?, ?, ?)");
            foreach ($_POST['size_name'] as $index => $sizeName) {
                if (!empty($sizeName)) {
                    $stmtSize->execute([
                        $productId,
                        $sizeName,
                        $sizeName,
                        $_POST['size_price'][$index] ?? 0,
                        $_POST['size_stock'][$index] ?? 1
                    ]);
                }
            }
        }

        $pdo->commit();
        $_SESSION['admin_message'] = "Product saved successfully.";
        redirect('products.php');

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error saving product: " . $e->getMessage());
    }
}
