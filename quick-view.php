<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                      FROM products p 
                      JOIN categories c ON p.category_id = c.id 
                      WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    echo "Product not found.";
    exit;
}

$images = json_decode($product['images'], true) ?: [];
$featuredImage = $product['featured_image'] ?: ($images[0] ?? '');
$colors = json_decode($product['colors'], true) ?: [];

// Fetch Sizes
$stmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ? AND is_available = 1");
$stmt->execute([$id]);
$sizes = $stmt->fetchAll();
?>

<div class="grid grid-cols-1 lg:grid-cols-2 max-h-[90vh] lg:max-h-none overflow-y-auto lg:overflow-visible">
    <!-- Image Gallery -->
    <div class="aspect-[4/5] bg-platinum-50 relative overflow-hidden h-[400px] lg:h-auto">
        <img id="qv-main-img" src="<?php echo $featuredImage; ?>" class="w-full h-full object-cover" alt="<?php echo h($product['name']); ?>">
        <?php if (count($images) > 1): ?>
        <div class="absolute bottom-6 left-6 flex space-x-2">
            <?php foreach (array_slice($images, 0, 4) as $index => $img): ?>
            <button onclick="document.getElementById('qv-main-img').src='<?php echo $img; ?>'" class="w-10 h-10 border border-charcoal/10 bg-white p-1 hover:border-bronze transition-all shadow-sm">
                <img src="<?php echo $img; ?>" class="w-full h-full object-cover">
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Info -->
    <div class="p-6 lg:p-10 flex flex-col justify-center bg-white">
        <div class="mb-4 flex items-center justify-between">
            <span class="text-bronze font-bold text-[9px] uppercase tracking-[0.4em]"><?php echo $product['category_name']; ?></span>
            <?php if ($product['sku']): ?>
                <span class="text-[8px] font-bold text-neutral-300 tracking-widest uppercase">SKU: <?php echo h($product['sku']); ?></span>
            <?php endif; ?>
        </div>
        
        <h2 class="text-2xl lg:text-3xl font-playfair mb-4"><?php echo h($product['name']); ?></h2>
        <div class="text-xl font-bold text-charcoal mb-6"><?php echo formatPrice($product['price']); ?></div>
        
        <p class="text-charcoal/60 font-light text-xs leading-relaxed mb-8 line-clamp-2 lg:line-clamp-3">
            <?php echo h($product['short_description'] ?: substr(strip_tags($product['description']), 0, 120) . '...'); ?>
        </p>

        <!-- Variations -->
        <div class="space-y-6 mb-10">
            <?php if (!empty($colors)): ?>
            <div class="space-y-3">
                <p class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Selected Finish</p>
                <div class="flex flex-wrap gap-3">
                    <?php foreach ($colors as $index => $color): ?>
                        <button onclick="selectQVColor(this, '<?php echo h($color); ?>')" 
                            class="qv-color-btn w-6 h-6 rounded-full border border-platinum-200 p-0.5 transition-all <?php echo $index === 0 ? 'ring-1 ring-bronze ring-offset-2' : ''; ?>" 
                            style="background-color: <?php echo $color; ?>;"></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($sizes)): ?>
            <div class="space-y-3">
                <p class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Selected Scale</p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($sizes as $index => $size): ?>
                        <button onclick="selectQVSize(this, '<?php echo h($size['size_name']); ?>')" 
                            class="qv-size-btn border border-platinum-200 py-1.5 px-3 text-[9px] font-bold uppercase tracking-widest hover:border-bronze transition-all <?php echo $index === 0 ? 'bg-charcoal text-white border-charcoal' : 'text-charcoal/60'; ?>">
                            <?php echo h($size['size_name']); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="flex flex-col gap-3 mb-8">
            <button class="w-full btn-premium py-3.5 bg-bronze text-white text-[10px] font-bold uppercase tracking-widest hover:bg-charcoal transition-all" onclick="handleQVInstantCheckout(<?php echo $product['id']; ?>)">Checkout Now</button>
            <div class="flex items-center space-x-3">
                <button class="flex-1 btn-premium py-3.5 text-[10px] bg-charcoal text-white font-black uppercase tracking-widest" onclick="handleQVAddToCart(<?php echo $product['id']; ?>)">Add to Cart</button>
                <a href="product.php?id=<?php echo $product['id']; ?>" class="w-10 h-10 flex items-center justify-center border border-charcoal/10 hover:border-bronze transition-colors text-charcoal/40 hover:text-bronze">
                    <i data-lucide="external-link" class="w-4 h-4 pointer-events-none"></i>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 text-[8px] font-bold uppercase tracking-[0.2em] text-neutral-300">
            <div class="flex items-center space-x-3">
                <i data-lucide="truck" class="w-3.5 h-3.5 text-bronze"></i>
                <span>UK Home Delivery</span>
            </div>
            <div class="flex items-center space-x-3">
                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-bronze"></i>
                <span>Quality Warranty</span>
            </div>
        </div>
    </div>
</div>
