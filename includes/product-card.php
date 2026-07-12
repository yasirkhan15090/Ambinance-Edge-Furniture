<?php
$images = json_decode($product['images'] ?? '[]');
$imgSrc = !empty($product['featured_image']) ? $product['featured_image'] : ($images[0] ?? LUXURY_FALLBACK_IMAGE);

// Ensure local paths exist, otherwise use placeholder
if (!empty($imgSrc) && !filter_var($imgSrc, FILTER_VALIDATE_URL) && !file_exists($imgSrc)) {
    $imgSrc = LUXURY_FALLBACK_IMAGE;
}
$inWishlist = in_array($product['id'], $_SESSION['wishlist'] ?? []);
?>
<div class="product-card group waterfall-item" data-aos="fade-up">
    <div class="relative bg-platinum-50 overflow-hidden aspect-[4/5] mb-6 shadow-luxury-sm hover:shadow-luxury transition-all duration-700">
        <a href="product.php?id=<?php echo (int)$product['id']; ?>" class="block h-full skeleton-box">
            <img src="<?php echo h($imgSrc); ?>" 
                 class="w-full h-full object-cover transition-transform duration-[2s] group-hover:scale-110 fade-in" 
                 alt="<?php echo h($product['name']); ?> | Luxury <?php echo h($product['category_name'] ?? 'Furniture'); ?> UK | AE Furniture" 
                 loading="lazy"
                 onload="this.classList.add('loaded'); this.parentElement.classList.remove('skeleton-box')">
            <div class="absolute inset-0 border border-bronze/0 group-hover:border-bronze/10 transition-all duration-700 pointer-events-none"></div>
        </a>
        
        <!-- Action Buttons -->
        <div class="absolute top-4 right-4 lg:translate-x-12 lg:opacity-0 group-hover:translate-x-0 group-hover:opacity-100 transition-all duration-700 z-20 flex flex-col space-y-2">
            <button 
                onclick="event.stopPropagation(); toggleWishlist(<?php echo (int)$product['id']; ?>, this)" 
                data-product-id="<?php echo (int)$product['id']; ?>"
                data-in-wishlist="<?php echo $inWishlist ? '1' : '0'; ?>"
                class="wishlist-btn p-3.5 bg-white/95 backdrop-blur-md <?php echo $inWishlist ? 'text-red-500 active' : 'text-charcoal/40'; ?> hover:text-red-500 transition-all duration-300 shadow-luxury-sm hover:scale-105 active:scale-95">
                <i data-lucide="heart" class="w-4 h-4 pointer-events-none" <?php echo $inWishlist ? 'fill="currentColor"' : ''; ?>></i>
            </button>
            <button onclick="event.stopPropagation(); openQuickView(<?php echo (int)$product['id']; ?>)" class="p-3.5 bg-white/95 backdrop-blur-md text-charcoal/40 hover:text-bronze transition-all duration-300 shadow-luxury-sm hover:scale-105 active:scale-95">
                <i data-lucide="maximize-2" class="w-4 h-4 pointer-events-none"></i>
            </button>
        </div>

        <!-- Add to Cart Overlay -->
        <div class="absolute inset-x-4 bottom-4 lg:translate-y-20 lg:opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-700 z-20">
            <button onclick="event.stopPropagation(); addToCart(<?php echo (int)$product['id']; ?>)" class="w-full py-4 bg-charcoal text-cream hover:bg-bronze border-none text-[9px] font-bold uppercase tracking-[0.3em] shadow-luxury transition-all active:scale-95">Add to Cart</button>
        </div>

        <div class="absolute top-4 left-4 flex flex-col gap-2 z-10 transition-transform duration-700">
            <?php if ($product['is_new']): ?>
                <span class="bg-charcoal text-white text-[8px] font-bold uppercase tracking-[0.3em] px-3 py-1.5 shadow-sm">New Arrival</span>
            <?php endif; ?>
            <?php if ($product['is_featured']): ?>
                <span class="bg-bronze text-white text-[8px] font-bold uppercase tracking-[0.3em] px-3 py-1.5 shadow-sm">Featured</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="space-y-2 text-center transform transition-transform duration-700 group-hover:-translate-y-1">
        <h4 class="text-[10px] md:text-xs font-bold tracking-[0.2em] uppercase text-charcoal/80 group-hover:text-bronze transition-colors duration-500">
            <a href="product.php?id=<?php echo (int)$product['id']; ?>"><?php echo h($product['name']); ?></a>
        </h4>
        <div class="flex items-center justify-center gap-3">
            <span class="w-4 h-[1px] bg-bronze/20"></span>
            <div class="flex items-center gap-2">
                <p class="text-bronze font-bold text-xs md:text-sm tracking-wider"><?php echo formatPrice($product['price']); ?></p>
                <?php if (!empty($product['compare_at_price']) && $product['compare_at_price'] > $product['price']): ?>
                    <p class="text-[10px] text-charcoal/30 line-through font-light"><?php echo formatPrice($product['compare_at_price']); ?></p>
                <?php endif; ?>
            </div>
            <span class="w-4 h-[1px] bg-bronze/20"></span>
        </div>
    </div>
</div>
