<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

header("Content-Type: application/xml; charset=utf-8");

$siteUrl = rtrim(getSetting('site_url', 'https://aefurniture.co.uk'), '/');

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Static Pages -->
    <url>
        <loc><?php echo $siteUrl; ?>/</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?php echo $siteUrl; ?>/shop.php</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?php echo $siteUrl; ?>/index.php</loc>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>

    <!-- Categories -->
    <?php
    $stmt = $pdo->query("SELECT slug FROM categories WHERE is_active = 1");
    while ($row = $stmt->fetch()) {
        echo "<url>
            <loc>$siteUrl/shop.php?category=" . h($row['slug']) . "</loc>
            <changefreq>weekly</changefreq>
            <priority>0.8</priority>
        </url>";
    }
    ?>

    <!-- Products -->
    <?php
    $stmt = $pdo->query("SELECT slug, id FROM products WHERE is_available = 1");
    while ($row = $stmt->fetch()) {
        echo "<url>
            <loc>$siteUrl/product.php?id=" . $row['id'] . "</loc>
            <lastmod>" . date('Y-m-d') . "</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.7</priority>
        </url>";
    }
    ?>
</urlset>
