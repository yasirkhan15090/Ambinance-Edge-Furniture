<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Pagination & Filtering
$categorySlug = $_GET['category'] ?? '';
$subcategorySlug = $_GET['subcategory'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$searchQuery = $_GET['q'] ?? '';
$minPrice = $_GET['min_price'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$material = $_GET['material'] ?? '';
$color = $_GET['color'] ?? '';

$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.is_available = 1";

$params = [];

if ($categorySlug) {
    $sql .= " AND c.slug = ?";
    $params[] = $categorySlug;
}

if ($subcategorySlug) {
    $sql .= " AND p.subcategory_id = (SELECT id FROM subcategories WHERE slug = ?)";
    $params[] = $subcategorySlug;
}

if ($searchQuery) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

if ($minPrice) {
    $sql .= " AND p.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice) {
    $sql .= " AND p.price <= ?";
    $params[] = $maxPrice;
}

if ($material) {
    $sql .= " AND p.material = ?";
    $params[] = $material;
}

if ($color) {
    // colors is stored as JSON array: ["#FFFFFF", "#000000"]
    $sql .= " AND JSON_CONTAINS(p.colors, ?)";
    $params[] = json_encode($color);
}

switch ($sort) {
    case 'price_low': $sql .= " ORDER BY p.price ASC"; break;
    case 'price_high': $sql .= " ORDER BY p.price DESC"; break;
    case 'oldest': $sql .= " ORDER BY p.created_at ASC"; break;
    default: $sql .= " ORDER BY p.created_at DESC"; break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch Unique Materials for Filters
$materialsStmt = $pdo->query("SELECT DISTINCT material FROM products WHERE material IS NOT NULL AND material != '' ORDER BY material ASC");
$allMaterials = $materialsStmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch Unique Colors for Filters (requires manual Extraction from JSON)
$colorsStmt = $pdo->query("SELECT colors FROM products WHERE colors IS NOT NULL");
$allProductColors = $colorsStmt->fetchAll(PDO::FETCH_COLUMN);
$uniqueColors = [];
foreach ($allProductColors as $colorJson) {
    $colors = json_decode($colorJson, true);
    if (is_array($colors)) {
        foreach ($colors as $c) {
            if (!in_array($c, $uniqueColors)) $uniqueColors[] = $c;
        }
    }
}

// Fetch Categories with their Subcategories
$stmt = $pdo->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC");
$stmt->execute();
$allCategories = $stmt->fetchAll();

foreach ($allCategories as &$cat) {
    $stmt = $pdo->prepare("SELECT * FROM subcategories WHERE category_id = ? AND is_active = 1");
    $stmt->execute([$cat['id']]);
    $cat['subs'] = $stmt->fetchAll();
}

$pageTitle = "Shop";

// AJAX check for partial refresh
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    if (empty($products)) {
        echo '<div class="col-span-full py-32 text-center bg-platinum-50/30 border border-dashed border-platinum-200">
                <i data-lucide="archive-x" class="w-12 h-12 text-neutral-200 mx-auto mb-6"></i>
                <h3 class="text-xl font-playfair italic text-neutral-400">No matching products found.</h3>
                <a href="shop.php" class="mt-8 inline-block text-[10px] font-bold uppercase tracking-widest border-b border-bronze pb-1">Reset Filters</a>
              </div>';
    } else {
        foreach ($products as $product) {
            include 'includes/product-card.php';
        }
    }
    exit;
}

require_once 'includes/header.php';
?>

<section class="bg-white min-h-screen">
    <!-- Collections Header -->
    <?php
    $activeCategory = null;
    if ($categorySlug) {
        foreach ($allCategories as $c) {
            if ($c['slug'] === $categorySlug) {
                $activeCategory = $c;
                break;
            }
        }
    }
    ?>
    
    <div class="relative overflow-hidden bg-charcoal <?php echo $searchQuery ? 'py-12' : 'h-[350px] md:h-[400px]'; ?>">
        <?php 
        $defaultHero = 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&q=80&w=2000';
        $headerBg = ($activeCategory && !empty($activeCategory['image_url']) && !$searchQuery) 
                    ? $activeCategory['image_url'] 
                    : getSetting('shop_hero_image', $defaultHero);
        
        // Ensure path is relative to root if it starts with uploads/
        if (strpos($headerBg, 'uploads/') === 0) {
            $headerBg = '' . $headerBg;
        }
        ?>
        <img src="<?php echo h($headerBg); ?>" class="absolute inset-0 w-full h-full object-cover opacity-60" alt="The Collection">
        <div class="absolute inset-0 bg-gradient-to-b from-charcoal/60 via-charcoal/20 to-charcoal/80"></div>
        
        <div class="container-custom relative h-full flex flex-col justify-center items-center text-center text-cream">
            <nav class="flex mb-8 text-[10px] uppercase tracking-[0.4em] font-bold text-bronze/80">
                <a href="index.php" class="hover:text-white transition-colors">Home</a>
                <span class="mx-6 text-white/20">/</span>
                <span class="text-white">
                    <?php 
                    if ($searchQuery) echo 'Search Results';
                    elseif ($subcategorySlug) echo h(ucwords(str_replace('-', ' ', $subcategorySlug)));
                    else echo $categorySlug ? h(ucwords(str_replace('-', ' ', $categorySlug))) : 'Gallery';
                    ?>
                </span>
            </nav>
            
            <h1 class="text-5xl md:text-7xl lg:text-8xl font-playfair font-medium leading-tight mb-8 truncate w-full px-4">
                <?php 
                if ($searchQuery) echo 'Search Results for "' . h($searchQuery) . '"';
                elseif ($subcategorySlug) echo 'AE ' . h(ucwords(str_replace('-', ' ', $subcategorySlug))) . ' Collection';
                else echo $categorySlug ? 'Premium ' . h(ucwords(str_replace('-', ' ', $categorySlug))) : 'Bespoke Furniture Collection'; 
                ?>
            </h1>
            <div class="w-16 h-[1px] bg-bronze mb-8"></div>
            <?php if (!$searchQuery): ?>
                <p class="text-cream/80 font-light text-lg max-w-2xl leading-relaxed mx-auto px-4">
                    <?php echo $activeCategory ? h($activeCategory['description']) : 'Curating the world\'s finest furniture pieces to define your exceptional lifestyle.'; ?>
                </p>
            <?php else: ?>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-bronze">
                    Found <?php echo count($products); ?> Products for "<?php echo h($searchQuery); ?>"
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div id="shop-content-area" class="container-custom py-12 md:py-24">
        <div class="flex flex-col lg:flex-row gap-24">
            
            <!-- Sidebar (Desktop) -->
            <aside class="hidden lg:block w-[280px] flex-shrink-0 space-y-10">
                <!-- Search within results -->
                <div class="space-y-4">
                    <h3 class="text-[10px] font-black font-inter uppercase tracking-[0.2em] text-charcoal/40">SEARCH</h3>
                    <div class="relative group">
                        <form id="shop-search-form" action="shop.php" method="GET">
                            <input type="text" name="q" placeholder="Search by name, SKU..." value="<?php echo h($searchQuery); ?>" 
                                class="w-full px-0 py-3 bg-transparent border-b border-platinum-200 outline-none focus:border-bronze transition-all text-sm font-light placeholder:text-charcoal/30">
                            <button type="submit" class="absolute right-0 top-1/2 -translate-y-1/2 text-charcoal/20 group-focus-within:text-bronze transition-colors">
                                <i data-lucide="search" class="w-4 h-4"></i>
                            </button>
                            <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?php echo h($categorySlug); ?>"><?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Categories -->
                <div class="space-y-4">
                    <h3 class="text-[10px] font-black font-inter uppercase tracking-[0.2em] text-charcoal/40">CATEGORIES</h3>
                    <ul class="space-y-4">
                        <li>
                            <a href="shop.php" class="text-[11px] font-bold uppercase tracking-widest hover:text-bronze transition-all <?php echo !$categorySlug && !$subcategorySlug ? 'text-bronze' : 'text-neutral-400'; ?>">
                                All Products
                            </a>
                        </li>
                        <?php foreach ($allCategories as $cat): ?>
                        <li class="space-y-3">
                            <a href="shop.php?category=<?php echo h($cat['slug']); ?>" class="ajax-filter text-[11px] font-bold uppercase tracking-widest hover:text-bronze transition-all <?php echo $categorySlug == $cat['slug'] ? 'text-bronze' : 'text-charcoal/60'; ?>">
                                <?php echo h($cat['name']); ?>
                            </a>
                            <?php if ($categorySlug == $cat['slug'] && !empty($cat['subs'])): ?>
                            <ul class="pl-4 space-y-2 border-l border-platinum-100 ml-1">
                                <?php foreach ($cat['subs'] as $sub): ?>
                                <li>
                                    <a href="shop.php?category=<?php echo h($cat['slug']); ?>&subcategory=<?php echo h($sub['slug']); ?>" class="ajax-filter text-[10px] font-medium hover:text-bronze transition-all flex items-center <?php echo $subcategorySlug == $sub['slug'] ? 'text-bronze font-bold' : 'text-neutral-400'; ?>">
                                        <?php echo h($sub['name']); ?>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Sort By -->
                <div class="space-y-4">
                    <h3 class="text-[10px] font-black font-inter uppercase tracking-[0.2em] text-charcoal/40">SORT BY</h3>
                    <div class="grid grid-cols-1 gap-2">
                        <?php 
                        $sortOptions = [
                            'newest' => 'Newest',
                            'price_low' => 'Price: Ascending',
                            'price_high' => 'Price: Descending',
                            'oldest' => 'Oldest'
                        ];
                        foreach($sortOptions as $val => $label): ?>
                            <a href="shop.php?category=<?php echo h($categorySlug); ?>&sort=<?php echo h($val); ?>&q=<?php echo h($searchQuery); ?>&min_price=<?php echo h($minPrice); ?>&max_price=<?php echo h($maxPrice); ?>&material=<?php echo h($material); ?>&color=<?php echo urlencode($color); ?>" 
                                class="ajax-filter text-[10px] uppercase tracking-widest py-2 px-3 border border-platinum-100 hover:border-bronze transition-all <?php echo $sort == $val ? 'bg-bronze text-white border-bronze font-bold' : 'text-neutral-400'; ?>">
                                <?php echo h($label); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Price Range -->
                <div class="space-y-4">
                    <h3 class="text-[10px] font-black font-inter uppercase tracking-[0.2em] text-charcoal/40">PRICE RANGE</h3>
                    <form id="shop-filter-form" action="shop.php" method="GET" class="space-y-3">
                        <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?php echo h($categorySlug); ?>"><?php endif; ?>
                        <?php if ($sort): ?><input type="hidden" name="sort" value="<?php echo h($sort); ?>"><?php endif; ?>
                        <?php if ($searchQuery): ?><input type="hidden" name="q" value="<?php echo h($searchQuery); ?>"><?php endif; ?>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min_price" placeholder="Min" value="<?php echo h($minPrice); ?>" class="w-full px-4 py-3 border border-platinum-100 bg-white text-xs outline-none focus:border-bronze transition-colors">
                            <span class="text-neutral-300">-</span>
                            <input type="number" name="max_price" placeholder="Max" value="<?php echo h($maxPrice); ?>" class="w-full px-4 py-3 border border-platinum-100 bg-white text-xs outline-none focus:border-bronze transition-colors">
                        </div>
                        <button type="submit" class="w-full py-3 bg-charcoal text-white text-[9px] font-bold uppercase tracking-widest hover:bg-bronze transition-colors">Apply Range</button>
                    </form>
                </div>

                <!-- Color Filter -->
                <?php if (!empty($uniqueColors)): ?>
                <div class="space-y-4">
                    <h3 class="text-[10px] font-black font-inter uppercase tracking-[0.2em] text-charcoal/40">COLOR PALETTE</h3>
                    <div class="flex flex-wrap gap-3">
                        <?php foreach ($uniqueColors as $c): ?>
                            <a href="shop.php?category=<?php echo h($categorySlug); ?>&color=<?php echo urlencode($color === $c ? '' : $c); ?>&q=<?php echo h($searchQuery); ?>&min_price=<?php echo h($minPrice); ?>&max_price=<?php echo h($maxPrice); ?>&material=<?php echo h($material); ?>" 
                                class="ajax-filter w-6 h-6 rounded-full border border-platinum-200 transition-all hover:scale-110 relative group <?php echo $color === $c ? 'ring-2 ring-bronze ring-offset-2' : ''; ?>"
                                style="background-color: <?php echo h($c); ?>;">
                                <span class="absolute -top-8 left-1/2 -translate-x-1/2 bg-charcoal text-white text-[8px] px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap pointer-events-none"><?php echo h(str_replace('#', '', $c)); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Material Filter -->
                <?php if (!empty($allMaterials)): ?>
                <div class="space-y-4">
                    <h3 class="text-[10px] font-black font-inter uppercase tracking-[0.2em] text-charcoal/40">MATERIAL</h3>
                    <div class="flex flex-col gap-2">
                        <?php foreach ($allMaterials as $m): ?>
                            <a href="shop.php?category=<?php echo h($categorySlug); ?>&material=<?php echo urlencode($material === $m ? '' : $m); ?>&q=<?php echo h($searchQuery); ?>&min_price=<?php echo h($minPrice); ?>&max_price=<?php echo h($maxPrice); ?>&color=<?php echo urlencode($color); ?>" 
                                class="ajax-filter text-[11px] font-bold uppercase tracking-[0.1em] transition-all <?php echo $material === $m ? 'text-bronze translate-x-1' : 'text-charcoal/60 hover:text-charcoal hover:translate-x-1'; ?>">
                                <?php echo h($m); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Reset Button -->
                <div class="pt-8 border-t border-platinum-100">
                    <a href="shop.php" class="block w-full py-4 border border-platinum-200 text-center text-[10px] font-bold uppercase tracking-[0.2em] text-bronze hover:bg-bronze hover:text-white transition-all duration-500">Reset Filters</a>
                </div>
            </aside>

            <!-- Product Grid -->
            <div class="flex-1">
                <div class="flex items-center justify-between mb-16 pb-8 border-b border-platinum-50">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">
                        Displaying <span id="product-count" class="text-charcoal font-black"><?php echo count($products); ?></span> products
                    </p>
                    
                    <!-- Mobile Filter Trigger -->
                    <button id="mobile-filter-open" class="lg:hidden flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.3em] text-bronze">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                        Filter
                    </button>
                </div>

                <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-8 gap-y-12 transition-all duration-500">
                    <?php if (empty($products)): ?>
                    <div class="col-span-full py-32 text-center bg-platinum-50/30 border border-dashed border-platinum-200" data-aos="fade-up">
                        <i data-lucide="archive-x" class="w-12 h-12 text-neutral-200 mx-auto mb-6"></i>
                        <h3 class="text-xl font-playfair italic text-neutral-400">No matching products found.</h3>
                        <a href="shop.php" class="mt-8 inline-block text-[10px] font-bold uppercase tracking-widest border-b border-bronze pb-1">Reset Filters</a>
                    </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <?php include 'includes/product-card.php'; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mobile Filter Drawer -->
<div id="mobile-filter-drawer" class="fixed inset-0 z-[1100] invisible pointer-events-none transition-all duration-500">
    <div id="mobile-filter-backdrop" class="absolute inset-0 bg-charcoal/80 backdrop-blur-sm opacity-0 transition-opacity duration-500 cursor-pointer"></div>
    <div id="mobile-filter-content" class="fixed inset-y-0 right-0 h-full w-[85%] max-w-sm bg-white translate-x-full transition-transform duration-500 flex flex-col pointer-events-auto pb-20 md:pb-0">
        <div class="p-8 border-b border-platinum-100 flex items-center justify-between">
            <h3 class="text-xs font-bold uppercase tracking-[0.3em]">Filter Products</h3>
            <button id="mobile-filter-close" class="text-charcoal hover:text-bronze transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div class="flex-1 overflow-y-auto p-8 space-y-12">
            <!-- Search -->
            <div class="space-y-4">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-neutral-400">Search Products</h3>
                <form id="mobile-search-form" action="shop.php" method="GET" class="relative">
                    <input type="text" name="q" placeholder="Enter keyword..." value="<?php echo h($searchQuery); ?>" 
                        class="w-full border-b border-platinum-200 py-3 text-sm focus:border-bronze outline-none transition-colors">
                    <button type="submit" class="absolute right-0 top-1/2 -translate-y-1/2 text-bronze">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </button>
                    <!-- Carry over other filters -->
                    <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?php echo h($categorySlug); ?>"><?php endif; ?>
                    <?php if ($sort): ?><input type="hidden" name="sort" value="<?php echo h($sort); ?>"><?php endif; ?>
                </form>
            </div>

            <!-- Categories -->
            <div class="space-y-4">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-neutral-400">Collections</h3>
                <div class="space-y-3">
                    <a href="shop.php" class="ajax-filter block text-xs uppercase tracking-widest <?php echo !$categorySlug ? 'text-bronze' : 'text-charcoal'; ?>">All Pieces</a>
                    <?php foreach ($allCategories as $cat): ?>
                        <div class="space-y-2">
                            <a href="shop.php?category=<?php echo h($cat['slug']); ?>" class="ajax-filter block text-[10px] uppercase tracking-widest <?php echo $categorySlug == $cat['slug'] ? 'text-bronze font-bold' : 'text-charcoal'; ?>">
                                <?php echo h($cat['name']); ?>
                            </a>
                            <?php if ($categorySlug == $cat['slug'] && !empty($cat['subs'])): ?>
                                <div class="pl-3 space-y-1.5 border-l border-platinum-100 ml-1">
                                    <?php foreach ($cat['subs'] as $sub): ?>
                                        <a href="shop.php?category=<?php echo h($cat['slug']); ?>&subcategory=<?php echo h($sub['slug']); ?>" class="ajax-filter block text-[9px] uppercase tracking-widest leading-tight truncate <?php echo $subcategorySlug == $sub['slug'] ? 'text-bronze font-bold' : 'text-neutral-400'; ?>">
                                            <?php echo h($sub['name']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Sorting -->
            <div class="space-y-4">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-neutral-400">Sequence</h3>
                <div class="grid grid-cols-1 gap-2">
                    <?php foreach($sortOptions as $val => $label): ?>
                        <a href="shop.php?category=<?php echo h($categorySlug); ?>&sort=<?php echo h($val); ?>&q=<?php echo h($searchQuery); ?>" 
                            class="ajax-filter text-[10px] uppercase tracking-widest py-3 px-4 border border-platinum-100 <?php echo $sort == $val ? 'bg-charcoal text-white' : 'text-charcoal'; ?>">
                            <?php echo h($label); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Price -->
            <div class="space-y-4 text-xs">
                <h3 class="text-[10px] font-black uppercase tracking-widest text-neutral-400">Price</h3>
                <form action="shop.php" method="GET" class="flex items-center gap-4">
                    <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?php echo h($categorySlug); ?>"><?php endif; ?>
                    <input type="number" name="min_price" placeholder="Min" value="<?php echo h($minPrice); ?>" class="w-full border border-platinum-100 p-3">
                    <input type="number" name="max_price" placeholder="Max" value="<?php echo h($maxPrice); ?>" class="w-full border border-platinum-100 p-3">
                    <button type="submit" class="p-3 bg-bronze text-white"><i data-lucide="check" class="w-4 h-4"></i></button>
                </form>
            </div>
        </div>

        <div class="p-8 border-t border-platinum-100 mt-auto">
            <a href="shop.php" class="block w-full py-4 border border-charcoal text-center text-[10px] font-bold uppercase tracking-widest hover:bg-charcoal hover:text-white transition-all">Reset All Filters</a>
        </div>
    </div>
</div>

<!-- Dynamic Category SEO Content (Authority Section) -->
<section class="bg-white py-24 border-t border-platinum-100">
    <div class="container-custom max-w-4xl">
        <?php 
        $seoSectionTitle = "Premium UK Furniture Collections";
        $seoSectionText = "Discover the finest selection of luxury furniture in the UK. From designer living room sets to bespoke bedroom arrangements, AE Furniture curates pieces that define modern elegance and timeless craftsmanship.";
        
        if ($categorySlug === 'sofas') {
            $seoSectionTitle = "Luxury Sofas & Designer Upholstery UK";
            $seoSectionText = "Our collection of <strong>luxury sofas</strong> is handcrafted for those who refuse to compromise on comfort or style. Whether you are looking for a <strong>modern velvet sofa</strong> or a <strong>minimalist designer settee</strong>, our UK-based furniture store offers bespoke solutions to elevate your living space. As a premium <strong>IKEA alternative</strong>, we focus on durability and exclusive British design.";
        } elseif ($categorySlug === 'dining') {
            $seoSectionTitle = "Bespoke Dining Tables & Designer Chairs";
            $seoSectionText = "Create an unforgettable hosting experience with our <strong>premium dining room furniture</strong>. Featuring <strong>handcrafted dining tables</strong> and <strong>designer chairs</strong>, each piece is engineered for both aesthetics and stability. Experience the best of <strong>high-end interior furniture</strong> with AE Furniture's exclusive UK collection.";
        } elseif ($categorySlug === 'bedroom') {
            $seoSectionTitle = "Premium Bedroom Furniture & Luxury Beds";
            $seoSectionText = "Transform your sleeping quarters into a sanctuary with our <strong>luxury bedroom furniture</strong>. From <strong>designer bed frames</strong> to <strong>bespoke wardrobes</strong>, discover how <strong>modern furniture in the UK</strong> can redefine your rest. Our pieces combine contemporary silhouettes with handcrafted legacy quality.";
        }
        ?>
        <div class="space-y-8" data-aos="fade-up">
            <h3 class="text-3xl md:text-4xl font-playfair font-medium text-charcoal"><?php echo $seoSectionTitle; ?></h3>
            <div class="text-charcoal/50 text-sm md:text-base leading-relaxed font-light space-y-4">
                <p><?php echo $seoSectionText; ?></p>
                <p>
                    Every piece in our <strong>online furniture shop UK</strong> is vetted for material pedigree and artisanal excellence. We pride ourselves on being the <strong>best furniture store in the UK</strong> for discerning clients who value <strong>bespoke craftsmanship</strong> and <strong>exclusive interior design</strong>.
                </p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // === Mobile Filter Drawer Logic ===
    const openBtn = document.getElementById('mobile-filter-open');
    const closeBtn = document.getElementById('mobile-filter-close');
    const drawer = document.getElementById('mobile-filter-drawer');
    const backdrop = document.getElementById('mobile-filter-backdrop');
    const content = document.getElementById('mobile-filter-content');

    const openDrawer = () => {
        drawer.classList.remove('invisible', 'pointer-events-none');
        drawer.classList.add('pointer-events-auto');
        backdrop.classList.add('opacity-100');
        content.classList.remove('translate-x-full');
        document.body.style.overflow = 'hidden';
    };

    const closeDrawer = () => {
        backdrop.classList.remove('opacity-100');
        content.classList.add('translate-x-full');
        document.body.style.overflow = '';
        setTimeout(() => {
            drawer.classList.add('invisible', 'pointer-events-none');
            drawer.classList.remove('pointer-events-auto');
        }, 500);
    };

    openBtn?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);

    // === AJAX Filter Handling ===
    const grid = document.getElementById('product-grid');
    const countDisplay = document.getElementById('product-count');

    const updateGrid = async (url) => {
        if (!grid) return;
        
        // Show loading state
        grid.style.opacity = '0.5';
        LuxuryApp.setProgress(30);

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const html = await response.text();
            
            grid.innerHTML = html;
            grid.style.opacity = '1';
            LuxuryApp.setProgress(100);

            // Re-initialize Lucide icons in the new content
            if (typeof lucide !== 'undefined') lucide.createIcons();
            
            // Update item count (rough estimate from HTML results)
            const cardCount = grid.querySelectorAll('.product-card').length;
            if (countDisplay) countDisplay.textContent = cardCount;

            // Update URL without reloading
            window.history.pushState({}, '', url);

        } catch (error) {
            console.error('Filtering failed:', error);
            LuxuryApp.showNotification('Failed to update products.');
            grid.style.opacity = '1';
            LuxuryApp.setProgress(100);
        }
    };

    // Intercept Links
    document.addEventListener('click', (e) => {
        const link = e.target.closest('.ajax-filter');
        if (link) {
            e.preventDefault();
            const url = link.getAttribute('href');
            updateGrid(url);
            if (!drawer.classList.contains('invisible')) closeDrawer();
        }
    });

    // Intercept Forms
    const filterForms = [
        document.getElementById('shop-search-form'),
        document.getElementById('mobile-search-form'),
        document.getElementById('shop-filter-form')
    ];

    filterForms.forEach(form => {
        form?.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            const params = new URLSearchParams(formData).toString();
            const url = `${form.getAttribute('action')}?${params}`;
            updateGrid(url);
            if (!drawer.classList.contains('invisible')) closeDrawer();
        });
    });
});
</script>
