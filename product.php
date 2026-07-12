<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$id = $_GET['id'] ?? 0;

// Fetch Product with Category
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('shop.php');
}

// Fetch Extra Media
$stmt = $pdo->prepare("SELECT * FROM product_media WHERE product_id = ? ORDER BY display_order ASC");
$stmt->execute([$id]);
$extraMedia = $stmt->fetchAll();

// Fetch Sizes
$stmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ? AND is_available = 1");
$stmt->execute([$id]);
$sizes = $stmt->fetchAll();

// Fetch Reviews
$stmt = $pdo->prepare("SELECT * FROM product_reviews WHERE product_id = ? AND status = 'approved' ORDER BY created_at DESC");
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();

$avgRating = 0;
if (count($reviews) > 0) {
    $avgRating = array_sum(array_column($reviews, 'rating')) / count($reviews);
}

$images = json_decode($product['images'] ?? '[]');
$colors = json_decode($product['colors'] ?? '[]');
$specifications = json_decode($product['specifications'] ?? '[]', true);

// Fetch Related Products
$stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND is_available = 1 LIMIT 4");
$stmt->execute([$product['category_id'], $id]);
$relatedProducts = $stmt->fetchAll();

$pageTitle = h($product['name']);
require_once 'includes/header.php';

// Prepare SEO Data for Schema
$product['avg_rating'] = $avgRating;
$product['review_count'] = count($reviews);
$product['reviews'] = $reviews;

// Inject Individual Product Schema
generateProductSchema($product);
?>

<div class="min-h-screen bg-white">
    <!-- Breadcrumb -->
    <div class="border-b border-platinum-100">
        <div class="container-custom py-4">
            <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400">
                <a href="index.php" class="hover:text-charcoal transition-colors">Home</a>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
                <a href="shop.php" class="hover:text-charcoal transition-colors">Shop</a>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
                <span class="text-charcoal"><?php echo h($product['name']); ?></span>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['review_submitted'])): ?>
        <div class="container-custom mt-8 px-4">
            <div class="bg-green-50 text-green-600 p-6 text-[10px] font-bold uppercase tracking-widest border border-green-100 flex items-center gap-4 animate-fade-in">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
                Review received. It will be reviewed by our team before being published.
            </div>
        </div>
    <?php endif; ?>

    <div class="container-custom py-4 md:py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 md:gap-12">
            
            <!-- Left: Product Gallery (Vertical Thumbnails) -->
            <div class="lg:col-span-7 flex flex-col md:flex-row gap-6">
                <!-- Thumbnails -->
                <div class="flex md:flex-col gap-4 order-2 md:order-1 overflow-x-auto md:overflow-y-auto no-scrollbar md:max-h-[600px] pb-4">
                    <?php 
                    $allMedia = array_map(function($img) { return ['type' => 'image', 'url' => $img]; }, $images);
                    foreach($extraMedia as $m) $allMedia[] = ['type' => $m['media_type'], 'url' => $m['media_url']];
                    
                    foreach ($allMedia as $index => $media): 
                        $mediaUrl = $media['url'];
                        if ($media['type'] === 'image' && !empty($mediaUrl) && !filter_var($mediaUrl, FILTER_VALIDATE_URL) && !file_exists($mediaUrl)) {
                            $mediaUrl = LUXURY_FALLBACK_IMAGE;
                        }
                    ?>
                        <button onclick="updateMainMedia(<?php echo (int)$index; ?>, '<?php echo h($media['type']); ?>', '<?php echo h($mediaUrl); ?>')" 
                            class="thumbnail-btn relative w-20 h-20 md:w-24 md:h-24 flex-shrink-0 overflow-hidden transition-all duration-500 border <?php echo $index === 0 ? 'border-bronze scale-95 shadow-lg' : 'border-platinum-200 opacity-60 hover:opacity-100'; ?>">
                            <?php if ($media['type'] === 'image'): ?>
                                <img src="<?php echo $mediaUrl; ?>" class="w-full h-full object-cover">
                            <?php elseif ($media['type'] === 'video'): ?>
                                <div class="w-full h-full bg-charcoal flex items-center justify-center text-white">
                                    <i data-lucide="play" class="w-6 h-6"></i>
                                </div>
                            <?php else: ?>
                                <div class="w-full h-full bg-neutral-200 flex items-center justify-center text-[10px] font-bold">3D</div>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Main Display -->
                <div class="flex-1 order-1 md:order-2">
                    <div id="main-media-container" class="relative aspect-[4/5] bg-platinum-50 overflow-hidden shadow-luxury-lg cursor-zoom-in">
                        <?php 
                        $mainImg = !empty($product['featured_image']) ? $product['featured_image'] : ($images[0] ?? LUXURY_FALLBACK_IMAGE);
                        if (!empty($mainImg) && !filter_var($mainImg, FILTER_VALIDATE_URL) && !file_exists($mainImg)) {
                            $mainImg = LUXURY_FALLBACK_IMAGE;
                        }
                        ?>
                        <img id="main-display-img" src="<?php echo $mainImg; ?>" 
                            class="w-full h-full object-cover transition-transform duration-700">
                        
                        <div id="main-display-video-container" class="hidden absolute inset-0 bg-black">
                             <video id="main-display-video" controls muted loop class="w-full h-full object-cover"></video>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Product Information -->
            <div class="lg:col-span-5 space-y-10 relative z-10">
                <div class="space-y-4">
                    <div class="flex items-center gap-4">
                        <span class="text-[10px] font-bold uppercase tracking-[0.4em] text-bronze"><?php echo h($product['category_name']); ?></span>
                        <?php if ($product['is_new']): ?>
                            <span class="bg-charcoal text-white text-[8px] font-bold uppercase tracking-[0.4em] px-3 py-1 ml-2">New Arrival</span>
                        <?php endif; ?>
                        <div class="h-px flex-1 bg-platinum-100"></div>
                        <?php if ($product['stock_status'] == 'in_stock'): ?>
                            <span class="text-[9px] font-bold uppercase tracking-widest text-green-600 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span> Available
                            </span>
                        <?php endif; ?>
                    </div>
                    <h1 class="text-3xl md:text-5xl font-playfair font-medium text-charcoal leading-tight"><?php echo h($product['name']); ?></h1>
                    <?php if ($product['sku']): ?>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400">SKU: <?php echo h($product['sku']); ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex items-baseline gap-6 border-b border-platinum-100 pb-8">
                    <span id="display-price" class="text-2xl md:text-3xl font-bold text-charcoal"><?php echo formatPrice($product['price']); ?></span>
                    <?php if ($product['compare_at_price'] > $product['price']): ?>
                        <span class="text-xl text-neutral-400 line-through"><?php echo formatPrice($product['compare_at_price']); ?></span>
                        <span class="bg-bronze/10 text-bronze text-[10px] font-bold px-3 py-1 uppercase tracking-widest italic">Seasonal Price</span>
                    <?php endif; ?>
                </div>

                <!-- Short Description -->
                <?php if ($product['short_description']): ?>
                    <p class="text-neutral-600 leading-relaxed font-light italic text-sm md:text-base"><?php echo h($product['short_description']); ?></p>
                <?php endif; ?>

                <!-- Finish Selector (Colors) -->
                <?php if (!empty($colors)): ?>
                    <div class="space-y-4">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400">Select Finish</p>
                        <div class="flex flex-wrap gap-3">
                            <?php foreach ($colors as $color): ?>
                                <button onclick="selectColor(this, '<?php echo h($color); ?>')" 
                                    class="color-btn w-7 h-7 rounded-full border-2 border-platinum-200 p-0.5 transition-all hover:scale-110" 
                                    style="background-color: <?php echo $color; ?>;"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Dimensions Selector (Sizes) -->
                <?php if (!empty($sizes)): ?>
                    <div class="space-y-4">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400">Select Dimension</p>
                        <div class="grid grid-cols-2 gap-4">
                            <?php foreach ($sizes as $size): ?>
                                <button onclick="selectSize(this, <?php echo (int)$size['id']; ?>, '<?php echo h($size['size_name']); ?>', <?php echo (float)$size['price_adjustment']; ?>)" 
                                    class="size-btn border border-platinum-200 py-3 px-4 text-[9px] md:text-[10px] font-bold uppercase tracking-widest hover:border-bronze transition-all text-charcoal/60">
                                    <?php echo h($size['size_name']); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Purchase Actions -->
                <div class="space-y-4 pt-2">
                    <div class="flex flex-col gap-3">
                        <button onclick="instantProductCheckout(<?php echo $product['id']; ?>)" 
                            class="w-full btn-premium py-4 bg-bronze text-white text-[10px] md:text-[11px] font-bold uppercase tracking-[0.3em] shadow-luxury rounded-lg hover:bg-charcoal transition-all">Checkout Now</button>
                        
                        <div class="flex gap-3">
                            <?php $inWishlist = in_array($product['id'], $_SESSION['wishlist'] ?? []); ?>
                            <button onclick="handleAddToCart(<?php echo $product['id']; ?>)" 
                                class="flex-1 btn-premium py-3.5 bg-charcoal text-white text-[10px] md:text-[11px] font-bold uppercase tracking-[0.3em] shadow-luxury">Add to Cart</button>
                            <button 
                                onclick="toggleWishlist(<?php echo (int)$product['id']; ?>, this)" 
                                data-product-id="<?php echo h($product['id']); ?>"
                                data-in-wishlist="<?php echo $inWishlist ? '1' : '0'; ?>"
                                class="wishlist-btn w-12 h-12 md:w-14 md:h-14 border border-platinum-200 flex items-center justify-center hover:border-bronze transition-colors <?php echo $inWishlist ? 'text-red-500' : 'text-neutral-400'; ?>">
                                <i data-lucide="heart" class="w-5 h-5 md:w-6 md:h-6 pointer-events-none" <?php echo $inWishlist ? 'fill="currentColor"' : ''; ?>></i>
                            </button>
                        </div>
                    </div>
                    
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', getSetting('whatsapp_number', '923000000000')); ?>" 
                        class="flex items-center justify-center gap-4 py-5 border border-green-500/20 text-green-600 text-[10px] font-bold uppercase tracking-[0.2em] hover:bg-green-50 transition-all">
                        <i data-lucide="message-circle" class="w-5 h-5"></i>
                        Contact Us via WhatsApp
                    </a>
                </div>

                <!-- Trust Badges -->
                <div class="grid grid-cols-3 gap-6 pt-8 border-t border-platinum-100">
                    <div class="text-center group">
                        <div class="w-10 h-10 bg-platinum-100 rounded-full flex items-center justify-center mx-auto mb-3 group-hover:bg-bronze transition-all duration-500">
                            <i data-lucide="truck" class="w-4 h-4 text-bronze group-hover:text-white transition-all"></i>
                        </div>
                        <p class="text-[8px] font-bold uppercase tracking-widest text-charcoal">Global Delivery</p>
                    </div>
                    <div class="text-center group">
                        <div class="w-10 h-10 bg-platinum-100 rounded-full flex items-center justify-center mx-auto mb-3 group-hover:bg-bronze transition-all duration-500">
                            <i data-lucide="shield-check" class="w-4 h-4 text-bronze group-hover:text-white transition-all"></i>
                        </div>
                        <p class="text-[8px] font-bold uppercase tracking-widest text-charcoal">Quality Build</p>
                    </div>
                    <div class="text-center group">
                        <div class="w-10 h-10 bg-platinum-100 rounded-full flex items-center justify-center mx-auto mb-3 group-hover:bg-bronze transition-all duration-500">
                            <i data-lucide="refresh-cw" class="w-4 h-4 text-bronze group-hover:text-white transition-all"></i>
                        </div>
                        <p class="text-[8px] font-bold uppercase tracking-widest text-charcoal">7-Day Return</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Tabs Section -->
        <div class="mt-8 border-t border-platinum-100 pt-8">
            <div class="flex gap-10 border-b border-platinum-100 mb-6 overflow-x-auto no-scrollbar">
                <button onclick="switchProductTab('details')" id="p-tab-btn-details" class="p-tab-active pb-6 text-[11px] font-bold uppercase tracking-[0.2em] transition-all relative text-charcoal">
                    Product Details
                    <div class="absolute bottom-0 left-0 w-full h-[3px] bg-bronze transition-all"></div>
                </button>
                <button onclick="switchProductTab('shipping')" id="p-tab-btn-shipping" class="pb-6 text-[11px] font-bold uppercase tracking-[0.2em] transition-all relative text-neutral-400 hover:text-charcoal border-b-[3px] border-transparent">
                    Shipping & Returns
                </button>
                <button onclick="switchProductTab('reviews')" id="p-tab-btn-reviews" class="pb-6 text-[11px] font-bold uppercase tracking-[0.2em] transition-all relative text-neutral-400 hover:text-charcoal border-b-[3px] border-transparent">
                    Reviews (<?php echo count($reviews); ?>)
                </button>
            </div>

            <div id="p-tab-details" class="animate-fade-in">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 md:gap-16">
                    <div class="lg:col-span-8 space-y-12 text-neutral-600 leading-relaxed font-light">
                        <div class="prose prose-neutral max-w-none">
                            <?php echo nl2br(h($product['description'])); ?>
                        </div>
                        
                        <?php if (!empty($specifications)): ?>
                            <div class="pt-8">
                                <h3 class="text-sm font-bold uppercase tracking-widest text-charcoal mb-8 border-l-2 border-bronze pl-4">Metrology & Specifications</h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
                                    <?php foreach ($specifications as $key => $value): ?>
                                        <div class="flex justify-between border-b border-platinum-50 pb-3 text-sm">
                                            <span class="text-neutral-400 capitalize"><?php echo h(str_replace('_', ' ', $key)); ?>:</span>
                                            <span class="font-medium text-charcoal"><?php echo h($value); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="lg:col-span-4 bg-platinum-50/50 p-6 md:p-8 h-fit space-y-6">
                        <h3 class="text-[10px] font-bold uppercase tracking-[0.2em] text-charcoal mb-4">Core Attributes</h3>
                        <div class="space-y-6">
                            <?php if ($product['material']): ?>
                                <div>
                                    <p class="text-[10px] uppercase tracking-widest text-neutral-400 mb-1">Material</p>
                                    <p class="text-sm font-medium text-charcoal"><?php echo h($product['material']); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if (isset($product['dimensions']) && $product['dimensions']): ?>
                                <div>
                                    <p class="text-[10px] uppercase tracking-widest text-neutral-400 mb-1">Standard Scale</p>
                                    <p class="text-sm font-medium text-charcoal"><?php echo h($product['dimensions']); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if (isset($product['weight']) && $product['weight']): ?>
                                <div>
                                    <p class="text-[10px] uppercase tracking-widest text-neutral-400 mb-1">Net Mass</p>
                                    <p class="text-sm font-medium text-charcoal"><?php echo h($product['weight']); ?> kg</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div id="p-tab-shipping" class="hidden animate-fade-in">
                 <div class="grid grid-cols-1 lg:grid-cols-12 gap-24">
                     <div class="lg:col-span-8 space-y-12 text-sm text-neutral-600 leading-relaxed group">
                         <section class="space-y-4">
                            <h3 class="text-sm font-bold uppercase tracking-widest text-charcoal border-l-2 border-bronze pl-4">Returns Philosophy</h3>
                            <p>Ambiance Edge Furniture provides exceptional products. If dissatisfied, items can be exchanged within 7 working days, provided they are in original condition. Return and exchange is not applicable on bespoke or made-to-order items.</p>
                         </section>
                         <section class="space-y-4">
                            <h3 class="text-sm font-bold uppercase tracking-widest text-charcoal border-l-2 border-bronze pl-4">Dispatch Timeline</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="p-6 bg-platinum-50 border border-platinum-100">
                                    <p class="text-[9px] font-bold uppercase tracking-widest text-bronze mb-2">Decor & Accessories</p>
                                    <p class="text-charcoal font-medium">5-7 Solar Days</p>
                                </div>
                                <div class="p-6 bg-platinum-50 border border-platinum-100">
                                    <p class="text-[9px] font-bold uppercase tracking-widest text-bronze mb-2">Premium Furniture</p>
                                    <p class="text-charcoal font-medium">22-25 Solar Days</p>
                                </div>
                            </div>
                         </section>
                     </div>
                 </div>
            </div>

            <div id="p-tab-reviews" class="hidden animate-fade-in">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-24">
                    <!-- Reviews List -->
                    <div class="lg:col-span-8 space-y-12">
                        <?php if (empty($reviews)): ?>
                            <div class="py-12 text-center bg-platinum-50 border border-dashed border-platinum-200">
                                <p class="text-sm italic text-neutral-400">No reviews yet for this product.</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-10">
                                <?php foreach ($reviews as $review): ?>
                                    <div class="border-b border-platinum-100 pb-10 group">
                                        <div class="flex justify-between items-start mb-4">
                                            <div>
                                                <div class="flex gap-1 text-bronze mb-2">
                                                    <?php for($i=1; $i<=5; $i++): ?>
                                                        <i data-lucide="star" class="w-3 h-3 <?php echo $i <= $review['rating'] ? 'fill-bronze' : 'text-platinum-300'; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-300"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                                        </div>
                                        <p class="text-sm text-neutral-600 leading-relaxed italic mb-4">"<?php echo h($review['review_text']); ?>"</p>
                                        <div class="flex items-center gap-3">
                                            <div class="w-1.5 h-1.5 rounded-full bg-bronze"></div>
                                            <span class="text-[10px] font-bold uppercase tracking-widest text-charcoal"><?php echo h($review['user_name']); ?></span>
                                            <span class="text-[8px] text-neutral-400"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Review Sidebar / Summary -->
                    <div class="lg:col-span-4 space-y-12">
                        <div class="bg-charcoal text-white p-10 space-y-8">
                            <h3 class="text-[10px] font-bold uppercase tracking-[0.2em] text-bronze mb-4">Customer Sentiment</h3>
                            <div class="flex items-baseline gap-4">
                                <span class="text-6xl font-playfair"><?php echo number_format($avgRating, 1); ?></span>
                                <div class="space-y-1">
                                    <div class="flex gap-1 text-bronze">
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <i data-lucide="star" class="w-3 h-3 <?php echo $i <= round($avgRating) ? 'fill-bronze' : 'text-charcoal/30'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-white/40">Based on <?php echo count($reviews); ?> Reviews</p>
                                </div>
                            </div>
                            
                            <button onclick="document.getElementById('review-form-modal').classList.remove('hidden')" 
                                class="w-full py-4 border border-bronze/30 text-bronze text-[10px] font-bold uppercase tracking-widest hover:bg-bronze hover:text-white transition-all">
                                Write a Review
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products Section -->
        <?php if (!empty($relatedProducts)): ?>
        <section class="mt-12 pt-10 border-t border-platinum-100">
            <div class="flex items-end justify-between mb-8 px-4">
                <div class="space-y-4">
                    <span class="text-xs font-bold text-bronze uppercase tracking-[0.4em]">Related Products</span>
                    <h2 class="text-4xl font-playfair font-medium text-charcoal">YOU MAY ALSO LIKE</h2>
                </div>
                <a href="shop.php?category=<?php echo h($product['category_slug']); ?>" class="group flex items-center gap-4 text-[10px] font-bold uppercase tracking-widest text-charcoal hover:text-bronze transition-colors">
                    Explore Collection
                    <div class="w-10 h-px bg-charcoal group-hover:bg-bronze group-hover:w-16 transition-all"></div>
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <?php 
                $mainProduct = $product;
                foreach ($relatedProducts as $related): 
                    $product = $related;
                    include 'includes/product-card.php'; 
                endforeach; 
                $product = $mainProduct;
                ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Recently Viewed Section -->
        <section id="recently-viewed-section" class="mt-12 pt-10 border-t border-platinum-100 hidden">
            <div class="text-center mb-8">
                <span class="text-xs font-bold text-bronze uppercase block mb-4 tracking-[0.4em]">Customer Reviews</span>
                <h2 class="text-4xl font-playfair font-medium text-charcoal tracking-widest">RECENTLY EXPLORED</h2>
            </div>
            <div id="recently-viewed-list" class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <!-- Populated by JS -->
            </div>
        </section>
    </div>

    <!-- Review Submission Modal -->
    <div id="review-form-modal" class="hidden fixed inset-0 z-[2000] flex items-center justify-center px-4">
        <div class="absolute inset-0 bg-charcoal/80 backdrop-blur-sm" onclick="this.parentElement.classList.add('hidden')"></div>
        <div class="bg-white max-w-md w-full p-8 md:p-10 relative z-10 shadow-luxury" data-aos="zoom-in">
            <button onclick="document.getElementById('review-form-modal').classList.add('hidden')" class="absolute top-4 right-4 md:top-6 md:right-6 text-neutral-400 hover:text-charcoal transition-colors p-2 z-20">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
            <h3 class="text-2xl font-playfair text-charcoal mb-2 pr-10 md:pr-0">Share Your Experience</h3>
            <p class="text-[9px] font-bold uppercase tracking-widest text-neutral-400 mb-6 pb-6 border-b border-platinum-100">Share your feedback</p>
            
            <form id="review-form" action="post-review.php" method="POST" class="space-y-5">
                <?php csrfField(); ?>
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-bold uppercase tracking-widest text-neutral-400">Your Name</label>
                        <input type="text" name="customer_name" required value="<?php echo $_SESSION['user_name'] ?? ''; ?>" 
                            class="w-full border-b border-platinum-200 py-2.5 text-xs focus:outline-none focus:border-bronze transition-colors">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-bold uppercase tracking-widest text-neutral-400">Email Address</label>
                        <input type="email" name="customer_email" required value="<?php echo $_SESSION['user_email'] ?? ''; ?>"
                            class="w-full border-b border-platinum-200 py-2.5 text-xs focus:outline-none focus:border-bronze transition-colors">
                    </div>
                </div>

                <div class="space-y-3">
                    <label class="text-[8px] font-bold uppercase tracking-widest text-neutral-400">Rating of Excellence</label>
                    <div class="flex gap-3">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <label class="cursor-pointer group">
                                <input type="radio" name="rating" value="<?php echo $i; ?>" class="hidden" <?php echo $i == 5 ? 'checked' : ''; ?>>
                                <i data-lucide="star" class="w-5 h-5 text-platinum-200 group-hover:text-bronze transition-colors star-icon <?php echo $i == 5 ? 'fill-bronze text-bronze' : ''; ?>"></i>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[8px] font-bold uppercase tracking-widest text-neutral-400">Statement Title</label>
                    <input type="text" name="title" required placeholder="Summarize your experience..." 
                        class="w-full border-b border-platinum-200 py-2.5 text-xs focus:outline-none focus:border-bronze transition-colors">
                </div>

                <div class="space-y-1.5">
                    <label class="text-[8px] font-bold uppercase tracking-widest text-neutral-400">Your Detailed Analysis</label>
                    <textarea name="comment" required rows="4" placeholder="Share your experience with this product..." class="w-full border-b border-platinum-200 py-2.5 text-xs focus:outline-none focus:border-bronze resize-none transition-colors"></textarea>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full py-4 bg-charcoal text-white text-[9px] font-bold uppercase tracking-[0.3em] hover:bg-bronze transition-all shadow-lg">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Rating star logic
    document.querySelectorAll('#review-form input[name="rating"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const val = parseInt(this.value);
            const stars = document.querySelectorAll('.star-icon');
            stars.forEach((s, i) => {
                if (i < val) {
                    s.classList.add('fill-bronze', 'text-bronze');
                    s.classList.remove('text-platinum-200');
                } else {
                    s.classList.remove('fill-bronze', 'text-bronze');
                    s.classList.add('text-platinum-200');
                }
            });
        });
    });
    // Trigger initial state
</script>
<script>
    let selectedColor = <?php echo escapeJS($colors[0] ?? ""); ?>;
    let selectedSizeId = null;
    let selectedSizeName = '';
    let priceAdjustment = 0;
    const basePrice = <?php echo (float)$product['price']; ?>;

    window.selectColor = function(btn, color) {
        document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('border-bronze', 'scale-110'));
        btn.classList.add('border-bronze', 'scale-110');
        selectedColor = color;
    }

    window.selectSize = function(btn, id, name, adj) {
        document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('border-bronze', 'bg-charcoal', 'text-white'));
        btn.classList.add('border-bronze', 'bg-charcoal', 'text-white');
        selectedSizeId = id;
        selectedSizeName = name;
        priceAdjustment = parseFloat(adj);
        updateDisplayPrice();
    }

    window.updateDisplayPrice = function() {
        const displayPrice = document.getElementById('display-price');
        const finalPrice = basePrice + priceAdjustment;
        const symbol = '<?php echo getSetting("currency_symbol", "$"); ?>';
        if (displayPrice) {
            displayPrice.textContent = symbol + finalPrice.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    }

    window.updateMainMedia = function(index, type, url) {
        const img = document.getElementById('main-display-img');
        const videoContainer = document.getElementById('main-display-video-container');
        const video = document.getElementById('main-display-video');
        const btns = document.querySelectorAll('.thumbnail-btn');
        
        btns.forEach(b => b.classList.remove('border-bronze', 'scale-95', 'shadow-lg'));
        btns.forEach(b => b.classList.add('border-platinum-200', 'opacity-60'));
        if (btns[index]) {
            btns[index].classList.add('border-bronze', 'scale-95', 'shadow-lg');
            btns[index].classList.remove('border-platinum-200', 'opacity-60');
        }

        if (type === 'image') {
            if (img) {
                img.src = url;
                img.classList.remove('hidden');
            }
            if (videoContainer) videoContainer.classList.add('hidden');
            if (video) video.pause();
        } else if (type === 'video') {
            if (img) img.classList.add('hidden');
            if (videoContainer) {
                videoContainer.classList.remove('hidden');
                if (video) {
                    video.src = url;
                    video.play();
                }
            }
        }
    }

    window.switchProductTab = function(tab) {
        const tabs = ['details', 'shipping', 'reviews'];
        tabs.forEach(t => {
            const el = document.getElementById('p-tab-' + t);
            if (el) el.classList.add('hidden');
        });
        
        const activeTab = document.getElementById('p-tab-' + tab);
        if (activeTab) activeTab.classList.remove('hidden');
        
        document.querySelectorAll('[id^="p-tab-btn-"]').forEach(b => {
             b.classList.remove('text-charcoal');
             b.classList.add('text-neutral-400');
             b.querySelector('div')?.remove();
        });
        
        const activeBtn = document.getElementById('p-tab-btn-' + tab);
        if (activeBtn) {
            activeBtn.classList.add('text-charcoal');
            activeBtn.classList.remove('text-neutral-400');
            activeBtn.innerHTML += '<div class="absolute bottom-0 left-0 w-full h-[3px] bg-bronze transition-all"></div>';
        }
    }

    // Zoom Logic
    const container = document.getElementById('main-media-container');
    const mainImg = document.getElementById('main-display-img');
    container.addEventListener('mousemove', (e) => {
        if (!mainImg.classList.contains('hidden')) {
            const { left, top, width, height } = container.getBoundingClientRect();
            const x = ((e.pageX - left - window.scrollX) / width) * 100;
            const y = ((e.pageY - top - window.scrollY) / height) * 100;
            mainImg.style.transformOrigin = `${x}% ${y}%`;
            mainImg.style.transform = 'scale(2.5)';
        }
    });
    container.addEventListener('mouseleave', () => {
        mainImg.style.transform = 'scale(1)';
    });

    function handleAddToCart(id) {
        LuxuryApp.addToCart(id, 1, selectedColor, selectedSizeName);
    }

    function instantProductCheckout(id) {
        instantCheckout(id, selectedColor, selectedSizeName);
    }

    document.addEventListener('DOMContentLoaded', () => {
        trackRecentlyViewed(
            <?php echo (int)$product['id']; ?>, 
            <?php echo escapeJS($product['name']); ?>, 
            <?php echo escapeJS(formatPrice($product['price'])); ?>, 
            <?php echo escapeJS(!empty($product['featured_image']) ? $product['featured_image'] : ($images[0] ?? '')); ?>,
            'product.php?id=<?php echo (int)$product['id']; ?>'
        );
        displayRecentlyViewed();
    });
</script>

<!-- Mobile Sticky Cart (80% of users are mobile) -->
<div class="mobile-sticky-cart visible md:hidden">
    <div class="flex items-center gap-3">
        <div class="flex-1">
            <p class="text-xs text-charcoal/60 uppercase tracking-wider font-bold mb-1">Price</p>
            <p class="text-xl font-bold text-bronze"><?php echo formatPrice($product['price']); ?></p>
        </div>
        <button onclick="addToCart(<?php echo $product['id']; ?>)" 
                class="flex-1 btn-premium py-4 text-xs">
            Add to Cart
        </button>
    </div>
</div>

<script>
// Show/hide mobile sticky cart based on scroll
if (window.innerWidth < 768) {
    const stickyCart = document.querySelector('.mobile-sticky-cart');
    const productActions = document.querySelector('.product-actions');
    
    if (stickyCart && productActions) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    stickyCart.classList.remove('visible');
                } else {
                    stickyCart.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });
        
        observer.observe(productActions);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
