<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Fetch Featured Products
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE is_featured = 1 LIMIT 8");
    $stmt->execute();
    $featuredProducts = $stmt->fetchAll();
} catch (PDOException $e) { $featuredProducts = []; }

// Fetch Latest Products
try {
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT 6");
    $stmt->execute();
    $newArrivals = $stmt->fetchAll();
} catch (PDOException $e) { $newArrivals = []; }

try {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC");
    $stmt->execute();
    $categories = $stmt->fetchAll();

    $categoryIds = array_column($categories, 'id');
    if (!empty($categoryIds)) {
        $inQuery = implode(',', array_fill(0, count($categoryIds), '?'));
        $stmt = $pdo->prepare("SELECT * FROM subcategories WHERE category_id IN ($inQuery) AND is_active = 1");
        $stmt->execute($categoryIds);
        $allSubcategories = $stmt->fetchAll();
        
        $subByCat = [];
        foreach ($allSubcategories as $sub) {
            $subByCat[$sub['category_id']][] = $sub;
        }

        foreach ($categories as &$cat) {
            $cat['subcategories'] = array_slice($subByCat[$cat['id']] ?? [], 0, 4);
        }
    }
} catch (PDOException $e) { $categories = []; }


// Fetch Global Reviews (is_global = 1) - Static display of excellence
try {
    $stmt = $pdo->prepare("SELECT user_name, title, rating, review_text FROM product_reviews WHERE status = 'approved' AND is_global = 1 ORDER BY created_at DESC LIMIT 21");
    $stmt->execute();
    $globalReviews = $stmt->fetchAll();
} catch (PDOException $e) { $globalReviews = []; }

// Fetch Customer Reviews (is_global = 0)
try {
    $stmt = $pdo->prepare("SELECT r.*, p.name as product_name, p.id as product_id FROM product_reviews r JOIN products p ON r.product_id = p.id WHERE r.status = 'approved' AND r.is_global = 0 ORDER BY r.created_at DESC LIMIT 12");
    $stmt->execute();
    $customerReviews = $stmt->fetchAll();
} catch (PDOException $e) { $customerReviews = []; }

$pageTitle = "Exquisite Craftsmanship for Elegant Living";
require_once 'includes/header.php';
?>

<script>
// Hero Slider Navigation (Fix for home-page specific indicators)
function goToHeroSlide(index) {
    const slides = document.querySelectorAll('#hero-slider .slide');
    const indicators = document.querySelectorAll('#hero-slider .h-1');
    if (!slides[index]) return;

    slides.forEach((s, i) => {
        s.classList.remove('opacity-100', 'z-10', 'active');
        s.classList.add('opacity-0', 'z-0');
        if (indicators[i]) {
            indicators[i].classList.remove('bg-bronze', 'w-16');
            indicators[i].classList.add('bg-white/20', 'w-6');
        }
    });

    slides[index].classList.add('opacity-100', 'z-10', 'active');
    slides[index].classList.remove('opacity-0', 'z-0');
    if (indicators[index]) {
        indicators[index].classList.add('bg-bronze', 'w-16');
        indicators[index].classList.remove('bg-white/20', 'w-6');
    }
}
</script>

<div class="bg-cream">
    <!-- Semantic H1 for SEO -->
    <h1 class="sr-only">AE Furniture (aefurniture) | Bespoke Luxury Furniture & Artisanal Home Collections</h1>
    
    <!-- Hero Slider -->
    <section class="relative h-[95vh] min-h-[700px] overflow-hidden bg-charcoal group" id="hero-slider">
        <div class="slider-container h-full relative">
            <?php
            // Prepare dynamic slides from categories
            $heroSlides = [];
            foreach ($categories as $cat) {
                $heroSlides[] = [
                    'title' => h($cat['name']),
                    'subtitle' => !empty($cat['description']) ? h($cat['description']) : "Discover our exclusive " . h(strtolower($cat['name'])) . " collection.",
                    'image' => !empty($cat['image_url']) ? h($cat['image_url']) : 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&q=80&w=2000',
                    'cta' => 'Discover ' . h($cat['name']),
                    'href' => 'shop.php?category=' . h($cat['slug'])
                ];
            }

            if (empty($heroSlides)) {
                $heroSlides[] = [
                    'title' => 'Luxury Furniture',
                    'subtitle' => 'Handcrafted excellence for modern living. Discover our artisanal collections.',
                    'image' => 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&q=80&w=2000',
                    'cta' => 'Shop Collection',
                    'href' => 'shop.php'
                ];
            }

            foreach ($heroSlides as $index => $slide):
            ?>
            <div class="slide absolute inset-0 transition-opacity duration-1000 <?php echo $index === 0 ? 'opacity-100 z-10 active' : 'opacity-0 z-0'; ?>" data-index="<?php echo $index; ?>">
                <!-- Background Image with Cinematic Ken Burns -->
                <div class="absolute inset-0 ken-burns-img <?php echo $index === 0 ? 'active' : ''; ?>">
                    <img src="<?php echo h($slide['image']); ?>" class="w-full h-full object-cover opacity-60 transition-transform duration-[10000ms] group-hover:scale-110" alt="<?php echo h($slide['title']); ?>">
                </div>

                <div class="absolute inset-0 bg-gradient-to-b from-charcoal/30 via-transparent to-charcoal/70"></div>

                <!-- Content with Staggered Animations -->
                <div class="relative h-full container-custom flex flex-col items-center justify-center text-center text-white px-6">
                    <div class="max-w-5xl space-y-10">
                        <span class="slide-badge text-[11px] font-bold uppercase tracking-[0.5em] mb-4 block text-bronze transform transition-all duration-1000 translate-y-4 opacity-0">
                            Collection 2026
                        </span>

                        <h2 class="slide-title text-5xl md:text-9xl font-playfair font-bold leading-none transform transition-all duration-1000 translate-y-8 opacity-0 uppercase tracking-tighter">
                            <?php 
                            $words = explode(' ', $slide['title']);
                            foreach ($words as $i => $word) {
                                $class = ($i % 2 === 1) ? 'text-bronze italic' : '';
                                echo "<span class=\"$class\">" . h($word) . " </span>";
                            }
                            ?>
                        </h2>

                        <p class="slide-subtitle text-[15px] md:text-xl text-white/70 max-w-2xl mx-auto font-light leading-relaxed transform transition-all duration-1000 translate-y-12 opacity-0">
                            <?php echo h($slide['subtitle']); ?>
                        </p>

                        <div class="slide-cta pt-10 flex items-center justify-center transform transition-all duration-1000 translate-y-16 opacity-0">
                            <a href="<?php echo h($slide['href']); ?>" class="btn-luxury px-12 py-5 bg-white text-charcoal hover:bg-bronze hover:text-white border-none shadow-luxury tracking-[0.4em] text-[10px]">
                                <?php echo h($slide['cta']); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Navigation Indicators (Simplified & Premium) -->
        <div class="absolute bottom-16 left-1/2 -translate-x-1/2 flex space-x-4 z-30">
            <?php foreach ($heroSlides as $i => $slide): ?>
                <button onclick="goToHeroSlide(<?php echo $i; ?>)" class="h-1 <?php echo $i === 0 ? 'w-16 bg-bronze' : 'w-6 bg-white/20'; ?> rounded-full transition-all duration-700 hover:bg-bronze/50"></button>
            <?php endforeach; ?>
        </div>
    </section>


    <!-- Introduction -->
    <section class="py-24 md:py-32 bg-cream reveal-content">
        <div class="container-custom">
            <div class="max-w-4xl mx-auto text-center px-6">
                <span class="text-[11px] font-bold text-bronze uppercase tracking-[0.5em] mb-8 block">Artisanal Heritage</span>
                <h2 class="text-4xl md:text-7xl font-playfair font-medium text-charcoal leading-[1.1] mb-12">
                    Redefining the art of living through <span class="text-bronze italic">exceptional</span> craftsmanship.
                </h2>
                <div class="w-16 h-[1px] bg-bronze/30 mx-auto mb-12"></div>
                <p class="text-charcoal/50 font-light leading-relaxed text-lg md:text-2xl max-w-3xl mx-auto">
                    Since our inception, we have traveled the globe to source materials of the highest pedigree and partner with craftsmen who share our unwavering commitment to quality.
                </p>
            </div>
        </div>
    </section>


    <!-- Dynamic Categories Section (Explore Collections) -->
    <section class="py-16 md:py-20 bg-white">
        <div class="container-custom">
            <div class="text-center mb-12 px-4">
                <div class="relative inline-block mb-8" data-aos="fade-up">
                    <h2 class="text-3xl md:text-5xl font-playfair tracking-[0.1em] text-charcoal uppercase py-4">
                        Explore Collections
                    </h2>
                    <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-16 h-[1px] bg-bronze"></div>
                </div>

                <!-- Tabs Navigation -->
                <div class="flex flex-wrap justify-center gap-6 md:gap-10 text-[14px] font-medium uppercase tracking-[0.2em] text-neutral-400" data-aos="fade-up" data-aos-delay="100">
                    <?php foreach ($categories as $index => $cat): ?>
                    <button
                        onclick="switchCategoryTab('<?php echo h($cat['id']); ?>')"
                        id="cat-tab-<?php echo h($cat['id']); ?>"
                        class="category-tab transition-all duration-300 border-b-2 pb-1 <?php echo $index === 0 ? 'text-charcoal border-bronze font-bold' : 'border-transparent hover:text-charcoal'; ?>"
                    >
                        <?php echo h($cat['name']); ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Categories Grid with Animation -->
            <div class="px-4">
                <div id="category-grids-container">
                    <?php foreach ($categories as $index => $cat): ?>
                    <div 
                        id="cat-grid-<?php echo h($cat['id']); ?>" 
                        class="category-grid transition-all duration-500 <?php echo $index === 0 ? 'opacity-100' : 'hidden opacity-0 translate-y-4'; ?> grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-6"
                    >
                        <?php if (!empty($cat['subcategories'])): ?>
                            <?php foreach ($cat['subcategories'] as $sub): ?>
                                <a
                                    href="shop.php?category=<?php echo h($cat['slug']); ?>&subcategory=<?php echo h($sub['slug']); ?>"
                                    class="group relative aspect-[4/5] overflow-hidden bg-neutral-100 shadow-luxury"
                                >
                                    <img
                                        src="<?php echo h($sub['image_url'] ?: 'assets/images/placeholder.jpg'); ?>"
                                        alt="<?php echo h($sub['name']); ?>"
                                        class="absolute inset-0 w-full h-full object-cover transition-transform duration-1000 group-hover:scale-110"
                                    />
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent opacity-90 transition-opacity duration-500 group-hover:opacity-100"></div>

                                    <div class="absolute inset-0 flex flex-col items-center justify-end p-8 text-center">
                                        <span class="text-[10px] font-bold text-bronze uppercase tracking-[0.3em] mb-2 translate-y-4 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-500">
                                            <?php echo h($cat['name']); ?>
                                        </span>
                                        <h3 class="text-[10px] sm:text-lg md:text-2xl font-playfair font-medium text-white uppercase tracking-[0.1em] mb-4 truncate w-full px-4">
                                            <?php echo h($sub['name']); ?>
                                        </h3>
                                        <div class="w-8 h-[1px] bg-white transform origin-center scale-x-0 group-hover:scale-x-100 transition-transform duration-700"></div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-span-full py-20 text-center text-neutral-400 font-light italic">
                                No collections found in this category.
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- View All Link (Updates based on active tab) -->
                <?php foreach ($categories as $index => $cat): ?>
                <div id="cat-view-all-<?php echo h($cat['id']); ?>" class="category-view-all mt-16 text-center <?php echo $index === 0 ? '' : 'hidden'; ?>">
                    <a href="shop.php?category=<?php echo h($cat['slug']); ?>" class="text-[10px] font-bold uppercase tracking-[0.4em] text-charcoal hover:text-bronze transition-colors flex items-center gap-4 mx-auto w-max group">
                        View all <?php echo h($cat['name']); ?> pieces
                        <div class="w-12 h-[1px] bg-charcoal group-hover:bg-bronze transition-colors"></div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- New Arrivals -->
    <section class="py-24 bg-white overflow-hidden">
        <div class="container-custom">
            <div class="text-center mb-20">
                <span class="text-xs font-bold text-bronze uppercase block mb-4 tracking-[0.4em]">The New Season</span>
                <h2 class="text-4xl md:text-6xl font-playfair font-medium text-charcoal uppercase tracking-widest">Latest Additions</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-12 px-4">
                <?php foreach ($newArrivals as $product): ?>
                    <?php include 'includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-32 bg-cream">
        <div class="container-custom">
            <div class="text-center mb-24">
                <span class="text-xs font-bold text-bronze uppercase block mb-4 tracking-[0.4em]">The Selection</span>
                <h2 class="text-4xl md:text-6xl font-playfair font-medium text-charcoal uppercase tracking-widest">Iconic Pieces</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-10 gap-y-20 px-4">
                <?php foreach ($featuredProducts as $product): ?>
                    <?php include 'includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <div class="mt-32 text-center">
                <a href="shop.php" class="btn-premium px-16 py-6 border border-charcoal/10 bg-transparent text-charcoal hover:bg-charcoal hover:text-cream tracking-[0.3em] font-bold text-[10px] uppercase">Browse Full Catalog</a>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="py-32 bg-charcoal text-cream overflow-hidden relative">
        <div class="absolute top-0 right-0 w-1/3 h-full bg-bronze/5"></div>
        <div class="container-custom relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-24">
                <div class="space-y-6" data-aos="fade-up">
                    <div class="w-16 h-16 rounded-full border border-bronze/30 flex items-center justify-center">
                        <i data-lucide="truck" class="w-6 h-6 text-bronze"></i>
                    </div>
                    <h3 class="text-xl font-playfair font-bold tracking-wide uppercase">Elite Logistics</h3>
                    <p class="text-cream/60 font-light leading-relaxed">White-glove delivery service tailored to your schedule, ensuring your pieces arrive in pristine condition.</p>
                </div>
                <div class="space-y-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="w-16 h-16 rounded-full border border-bronze/30 flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-6 h-6 text-bronze"></i>
                    </div>
                    <h3 class="text-xl font-playfair font-bold tracking-wide uppercase">Legacy Quality</h3>
                    <p class="text-cream/60 font-light leading-relaxed">Sourced from the world's most reputable craftsmen, our pieces are built to be tomorrow's heirlooms.</p>
                </div>
                <div class="space-y-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="w-16 h-16 rounded-full border border-bronze/30 flex items-center justify-center">
                        <i data-lucide="star" class="w-6 h-6 text-bronze"></i>
                    </div>
                    <h3 class="text-xl font-playfair font-bold tracking-wide uppercase">Personalized Service</h3>
                    <p class="text-cream/60 font-light leading-relaxed">Our design associates are available to provide personalized consultations for your unique space.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Global Feedback -->
    <!-- Global Heritage Reviews -->
    <section class="py-24 bg-cream relative overflow-hidden border-b border-platinum-100">
        <div class="container-custom relative z-10">
            <div class="text-center mb-16">
                <span class="text-xs font-bold text-bronze uppercase tracking-[0.4em] mb-4 block">Our Legacy</span>
                <h2 class="text-4xl md:text-5xl font-playfair font-medium text-charcoal uppercase">Global Reviews</h2>
                <div class="w-12 h-[1px] bg-bronze mx-auto mt-6"></div>
            </div>
            <div class="relative px-4 md:px-12">
                <div id="global-feedback-grid">
                    <?php 
                    $globalPages = array_chunk($globalReviews, 3);
                    if (empty($globalPages)): ?>
                        <div class="text-center py-12 text-charcoal/40 font-playfair italic underline decoration-bronze/20 underline-offset-8">Whispers of excellence coming soon...</div>
                    <?php else: ?>
                        <?php foreach ($globalPages as $pageIndex => $pageReviews): ?>
                        <div class="global-feedback-page <?php echo $pageIndex > 0 ? 'hidden' : ''; ?> grid grid-cols-1 md:grid-cols-3 gap-8">
                            <?php foreach ($pageReviews as $review): ?>
                            <div class="bg-white p-8 md:p-10 shadow-luxury group transition-all duration-500 h-full relative border border-charcoal/5">
                                <i data-lucide="quote" class="absolute top-6 right-8 w-12 h-12 text-bronze/5"></i>
                                <div class="flex space-x-1 mb-6 text-bronze">
                                    <?php for($i=0;$i<$review['rating'];$i++) echo '<i data-lucide="star" class="w-3 md:w-4 h-3 md:h-4 fill-current"></i>'; ?>
                                </div>
                                <h4 class="font-semibold text-charcoal mb-4 text-base md:text-lg italic">"<?php echo h($review['title']); ?>"</h4>
                                <p class="text-charcoal/60 italic leading-relaxed mb-8 text-sm md:text-base line-clamp-4">
                                    <?php echo h($review['review_text']); ?>
                                </p>
                                <div class="flex items-center gap-3">
                                    <div class="w-1.5 h-1.5 rounded-full bg-bronze"></div>
                                    <span class="text-[10px] md:text-[11px] font-bold uppercase tracking-widest text-charcoal"><?php echo h($review['user_name']); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <!-- Nav Arrows -->
                <button onclick="prevGlobalFeedback()" class="absolute -left-2 md:left-0 top-1/2 -translate-y-1/2 p-2 md:p-4 text-charcoal/10 hover:text-bronze transition-colors">
                    <i data-lucide="chevron-left" class="w-8 h-8 md:w-12 md:h-12"></i>
                </button>
                <button onclick="nextGlobalFeedback()" class="absolute -right-2 md:right-0 top-1/2 -translate-y-1/2 p-2 md:p-4 text-charcoal/10 hover:text-bronze transition-colors">
                    <i data-lucide="chevron-right" class="w-8 h-8 md:w-12 md:h-12"></i>
                </button>

                <!-- Dots -->
                <div class="flex justify-center gap-3 mt-12" id="global-feedback-dots">
                    <?php if (isset($globalPages)): foreach ($globalPages as $i => $page): ?>
                        <button onclick="goToGlobalFeedback(<?php echo $i; ?>)" class="global-feedback-dot h-1 rounded-full transition-all duration-500 <?php echo $i === 0 ? 'bg-bronze w-6' : 'bg-neutral-300 w-1.5'; ?>"></button>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Customer Voices Reviews -->
    <?php if (!empty($customerReviews)): ?>
    <section class="py-24 bg-white relative overflow-hidden">
        <div class="container-custom relative z-10">
            <div class="text-center mb-16">
                <span class="text-xs font-bold text-bronze uppercase tracking-[0.4em] mb-4 block">Community Gallery</span>
                <h2 class="text-4xl md:text-5xl font-playfair font-medium text-charcoal uppercase">Customer Voices</h2>
                <div class="w-12 h-[1px] bg-bronze mx-auto mt-6"></div>
            </div>
            <div class="relative px-4 md:px-12">
                <div id="patron-feedback-grid">
                    <?php 
                    $customerPages = array_chunk($customerReviews, 3);
                    foreach ($customerPages as $pageIndex => $pageReviews): ?>
                    <div class="customer-feedback-page <?php echo $pageIndex > 0 ? 'hidden' : ''; ?> grid grid-cols-1 md:grid-cols-3 gap-8">
                        <?php foreach ($pageReviews as $review): ?>
                        <a href="product.php?id=<?php echo h($review['product_id']); ?>" class="bg-cream/30 p-8 md:p-10 shadow-sm group hover:-translate-y-2 transition-all duration-500 h-full relative border border-platinum-100 block">
                            <i data-lucide="message-square" class="absolute top-6 right-8 w-10 h-10 text-bronze/5"></i>
                            <div class="flex space-x-1 mb-6 text-bronze">
                                <?php for($i=0;$i<$review['rating'];$i++) echo '<i data-lucide="star" class="w-3 md:w-4 h-3 md:h-4 fill-current"></i>'; ?>
                            </div>
                            <h4 class="font-semibold text-charcoal mb-4 text-base md:text-lg line-clamp-1 italic group-hover:text-bronze transition-colors">"<?php echo h($review['title']); ?>"</h4>
                            <p class="text-charcoal/60 italic leading-relaxed mb-8 text-sm md:text-base line-clamp-4">
                                <?php echo h($review['review_text']); ?>
                            </p>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-1.5 h-1.5 rounded-full bg-bronze"></div>
                                    <span class="text-[10px] md:text-[11px] font-bold uppercase tracking-widest text-charcoal"><?php echo h($review['user_name']); ?></span>
                                </div>
                                <span class="text-[8px] md:text-[9px] uppercase tracking-widest text-charcoal/30 group-hover:text-bronze transition-colors font-bold"><?php echo h($review['product_name']); ?></span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($customerPages) > 1): ?>
                <!-- Nav Arrows -->
                <button onclick="prevCustomerFeedback()" class="absolute -left-2 md:left-0 top-1/2 -translate-y-1/2 p-2 md:p-4 text-charcoal/10 hover:text-bronze transition-colors">
                    <i data-lucide="chevron-left" class="w-8 h-8 md:w-12 md:h-12"></i>
                </button>
                <button onclick="nextCustomerFeedback()" class="absolute -right-2 md:right-0 top-1/2 -translate-y-1/2 p-2 md:p-4 text-charcoal/10 hover:text-bronze transition-colors">
                    <i data-lucide="chevron-right" class="w-8 h-8 md:w-12 md:h-12"></i>
                </button>

                <!-- Dots -->
                <div class="flex justify-center gap-3 mt-12" id="customer-feedback-dots">
                    <?php foreach ($customerPages as $i => $page): ?>
                        <button onclick="goToCustomerFeedback(<?php echo $i; ?>)" class="customer-feedback-dot h-1 rounded-full transition-all duration-500 <?php echo $i === 0 ? 'bg-bronze w-6' : 'bg-neutral-300 w-1.5'; ?>"></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- SEO Editorial Section -->
    <section class="py-24 bg-cream border-t border-platinum-100">
        <div class="container-custom">
            <div class="max-w-4xl mx-auto space-y-12">
                <div class="text-center space-y-4">
                    <h2 class="text-[10px] font-bold text-bronze uppercase tracking-[0.5em]">The Art of Living</h2>
                    <h3 class="text-3xl md:text-5xl font-playfair font-medium text-charcoal leading-tight">Your Premium UK Furniture Store</h3>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-12 text-charcoal/60 font-light leading-relaxed">
                    <div class="space-y-6">
                        <p>
                            Welcoming you to the pinnacle of <strong>luxury furniture in the UK</strong>. At AE Furniture, we believe your home should be a sanctuary of style and comfort. Our curated collection of <strong>high-end furniture</strong> is designed for those who seek more than just standard flat-pack solutions. We are the ultimate <strong>IKEA alternative in the UK</strong>, offering artisanal pieces that last a lifetime.
                        </p>
                        <p>
                            From our <strong>designer sofas</strong> to <strong>bespoke dining tables</strong>, every item is a testament to <strong>British craftsmanship</strong>. Whether you are searching for <strong>modern furniture in the UK</strong> or traditional <strong>handcrafted furniture</strong>, our boutique store brings you're the finest <strong>exclusive furniture</strong> selections.
                        </p>
                    </div>
                    <div class="space-y-6">
                        <p>
                            Explore our range of <strong>premium home furniture</strong>, including <strong>luxury beds</strong>, <strong>minimalist furniture</strong>, and <strong>elegant office furniture</strong>. We specialize in <strong>custom furniture</strong> that fits your unique lifestyle. Our <strong>online furniture shop UK</strong> ensures that luxury is just a click away, with white-glove delivery across the nation.
                        </p>
                        <p>
                            Named the <strong>best furniture store in the UK</strong> for quality and service, we pride ourselves on delivering <strong>exquisite home decor</strong> and <strong>designer interior furniture</strong>. Discover why discerning designers choose AE Furniture for <strong>luxury home furniture</strong> projects worldwide.
                        </p>
                    </div>
                </div>
                
                <!-- Quick Tags for SEO Crawlers -->
                <div class="pt-12 border-t border-platinum-100 flex flex-wrap justify-center gap-4 text-[9px] font-bold uppercase tracking-widest text-charcoal/30">
                    <span>Modern Luxury Sofa</span>
                    <span class="text-bronze">•</span>
                    <span>Handcrafted Tables</span>
                    <span class="text-bronze">•</span>
                    <span>Designer Bedroom Furniture</span>
                    <span class="text-bronze">•</span>
                    <span>Bespoke Office Solutions</span>
                    <span class="text-bronze">•</span>
                    <span>Premium Home Decor UK</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Expertise & Advice Preview -->
    <section class="py-24 bg-white relative">
        <div class="container-custom">
            <div class="flex flex-col md:flex-row items-end justify-between mb-16 gap-8 px-4">
                <div class="space-y-4">
                    <span class="text-xs font-bold text-bronze uppercase tracking-[0.4em]">Design Excellence</span>
                    <h2 class="text-4xl md:text-5xl font-playfair font-medium text-charcoal">Expert Interior Advice</h2>
                </div>
                <div class="max-w-md text-charcoal/50 text-sm italic border-l border-bronze pl-6">
                    "Luxury is not just about what you buy, but how it defines your narrative." 
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-12 px-4">
                <div class="group cursor-pointer">
                    <div class="aspect-video overflow-hidden mb-6 shadow-luxury">
                        <img src="https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&q=80&w=1000" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="IKEA Alternative UK Luxury Interiors">
                    </div>
                    <h4 class="text-xs font-bold uppercase tracking-widest mb-3 group-hover:text-bronze transition-colors">Why AE is the Best IKEA Alternative in the UK</h4>
                    <p class="text-xs text-charcoal/60 leading-relaxed line-clamp-2">Discover why artisanal craftsmanship and bespoke design outweigh disposable furniture in long-term value...</p>
                </div>
                <div class="group cursor-pointer">
                    <div class="aspect-video overflow-hidden mb-6 shadow-luxury">
                        <img src="https://images.unsplash.com/photo-1631679706909-1844bbd07221?auto=format&fit=crop&q=80&w=1000" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="Modern Minimalist Furniture UK">
                    </div>
                    <h4 class="text-xs font-bold uppercase tracking-widest mb-3 group-hover:text-bronze transition-colors">10 Principles of Modern Minimalist Decor</h4>
                    <p class="text-xs text-charcoal/60 leading-relaxed line-clamp-2">How to curate a premium space using high-end furniture without overwhelming your interior aesthetic...</p>
                </div>
                <div class="group cursor-pointer">
                    <div class="aspect-video overflow-hidden mb-6 shadow-luxury">
                        <img src="https://images.unsplash.com/photo-1556228453-efd6c1ff04f6?auto=format&fit=crop&q=80&w=1000" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="Luxury Sofa UK Buying Guide">
                    </div>
                    <h4 class="text-xs font-bold uppercase tracking-widest mb-3 group-hover:text-bronze transition-colors">The Ultimate Luxury Sofa Buying Guide</h4>
                    <p class="text-xs text-charcoal/60 leading-relaxed line-clamp-2">What to look for in a designer sofa, from frame integrity to the feel of premium British fabrics...</p>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
@keyframes ken-burns {
    0% { transform: scale(1.15); }
    100% { transform: scale(1); }
}
.animate-ken-burns {
    animation: ken-burns 15s linear infinite alternate;
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in-up {
    animation: fadeInUp 1s ease-out forwards;
    opacity: 0;
}
/* Fix for feedback dots being forced to min-size by global styles */
.global-feedback-dot, .customer-feedback-dot {
    min-width: 0 !important;
    min-height: 0 !important;
    padding: 0 !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>
