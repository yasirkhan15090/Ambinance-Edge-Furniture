<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$wishlistIds = $_SESSION['wishlist'] ?? [];
$wishlistProducts = [];

if (!empty($wishlistIds)) {
    $placeholders = str_repeat('?,', count($wishlistIds) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($wishlistIds);
    $wishlistProducts = $stmt->fetchAll();
}

$pageTitle = "Your Wishlist";
require_once 'includes/header.php';
require_once 'includes/empty-state.php';
?>

<div class="min-h-screen bg-cream pb-20 pt-4">
    <div class="container-custom">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-16 gap-8">
            <div>
                <h1 class="text-4xl md:text-6xl font-playfair font-bold text-charcoal uppercase tracking-tighter mb-4">
                    Your <span class="text-bronze italic">Collection</span>
                </h1>
                <p class="text-charcoal/60 text-xs font-bold uppercase tracking-[0.2em]">
                    Your Wishlist
                </p>
            </div>

            <?php if (count($wishlistProducts) > 0): ?>
                <form action="ajax-wishlist.php" method="POST" class="flex items-center">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="group flex items-center gap-4 text-charcoal/40 hover:text-red-500 transition-all">
                        <span class="text-[10px] font-bold uppercase tracking-widest">Clear All Items</span>
                        <div class="w-8 h-[1px] bg-charcoal/20 group-hover:bg-red-500 transition-colors"></div>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($wishlistProducts)): ?>
            <div class="py-32 bg-white border border-platinum-200 text-center flex flex-col items-center justify-center shadow-luxury">
                <div class="w-20 h-20 rounded-full bg-cream flex items-center justify-center mb-8 border border-platinum-100">
                    <i data-lucide="heart" class="w-8 h-8 text-neutral-300"></i>
                </div>
                <h2 class="text-2xl font-playfair font-medium text-charcoal mb-4 uppercase tracking-widest">Your collection is empty</h2>
                <p class="text-charcoal/60 font-light max-w-sm mb-12 italic leading-relaxed">
                    Explore our timeless pieces and save them here to curate your dream sanctuary.
                </p>
                <a href="shop.php" class="btn-premium px-12 py-5 text-[10px] inline-flex items-center gap-4">
                    Explore the Catalog <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
            
            <!-- Inspiration Section -->
            <div class="mt-32 border-t border-platinum-200 pt-24">
                <div class="text-center mb-16">
                    <h2 class="text-3xl font-playfair font-medium text-charcoal uppercase tracking-widest">Recommended for You</h2>
                </div>
                <div class="flex justify-center">
                    <a href="shop.php?category=living-room" class="text-bronze font-bold uppercase tracking-[0.3em] text-[10px] hover:underline underline-offset-[12px] group flex items-center gap-4 transition-all">
                        Browse Living Room Excellence
                        <i data-lucide="chevron-right" class="w-4 h-4 group-hover:translate-x-2 transition-transform"></i>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-12">
                <?php foreach ($wishlistProducts as $product): ?>
                    <?php include 'includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
