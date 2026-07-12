<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo getCSRFToken(); ?>">
    
    <?php
    // Determine current page for SEO
    $currentPage = basename($_SERVER['PHP_SELF'], '.php');
    $seoData = [];
    
    // Add product-specific data if on product page
    if ($currentPage === 'product' && isset($product)) {
        $desc = $product['short_description'] ?? substr(strip_tags($product['description'] ?? ''), 0, 160);
        // SEO Boost: Append category and intent to description
        $desc = "Shop " . h($product['name']) . " from our " . h($product['category_name']) . " collection. " . h($desc);
        
        $seoData = [
            'product_name' => $product['name'],
            'product_description' => $desc,
            'og_image' => $product['featured_image'] ?? '',
            'url' => 'product.php?id=' . $product['id']
        ];
    }
    ?>
    
    <!-- Title & Description -->
    <title><?php echo getSEOTitle($currentPage, $seoData); ?></title>
    <meta name="description" content="<?php echo getSEODescription($currentPage, $seoData); ?>">
    <link rel="canonical" href="<?php echo getCanonicalURL(); ?>">
    
    <!-- Local SEO Geo Tags -->
    <meta name="geo.region" content="GB-ENG" />
    <meta name="geo.placename" content="London" />
    <meta name="geo.position" content="51.509865;-0.118092" />
    <meta name="ICBM" content="51.509865, -0.118092" />
    
    <!-- PWA Primary Tags -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1A1A1A">
    <link rel="apple-touch-icon" href="assets/images/icons/icon-192x192.png">
    
    <!-- Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js');
            });
        }
    </script>

    <!-- Open Graph & Twitter Cards -->
    <?php generateOGTags($currentPage, $seoData); ?>

    <!-- Structured Data -->
    <?php 
    if ($currentPage === 'home') {
        generateOrganizationSchema();
    }
    if ($currentPage === 'contact' || $currentPage === 'index') {
        generateLocalBusinessSchema();
    }
    ?>


    <!-- Google Analytics (GA4) -->
    <!--
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'G-XXXXXXXXXX');
    </script>
    -->
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" as="style">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Global JS Settings -->
    <?php $oauth = include 'config/oauth-config.php'; ?>
    <script>
        window.siteSettings = {
            siteName: <?php echo escapeJS(getSetting("site_name", SITE_NAME)); ?>,
            currencySymbol: <?php echo escapeJS(getSetting("currency_symbol", "€")); ?>,
            whatsappNumber: <?php echo escapeJS(preg_replace("/[^0-9]/", "", getSetting("whatsapp_number", "923000000000"))); ?>
        };
    </script>
    
    <!-- Custom JS - Load early with defer to prevent race conditions -->
    <script src="assets/js/main.js" defer></script>
    
    <!-- Design System & Mobile Optimizations -->
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="assets/css/mobile-optimizations.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom Tailwind Configuration -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        bronze: '#CD7F32',
                        charcoal: '#1A1A1A',
                        cream: '#F9F6F2',
                        platinum: {
                            100: '#F5F5F5',
                            200: '#E5E5E5',
                        }
                    },
                    fontFamily: {
                        inter: ['Inter', 'sans-serif'],
                        playfair: ['Playfair Display', 'serif'],
                    },
                    boxShadow: {
                        'luxury': '0 10px 40px -10px rgba(0,0,0,0.05)',
                        'luxury-xl': '0 20px 60px -15px rgba(0,0,0,0.08)',
                    }
                }
            }
        }
    </script>
    
    <style type="text/tailwindcss">
        @layer base {
            body {
                @apply bg-cream text-charcoal font-inter antialiased overflow-x-hidden text-[15px] md:text-[16px];
                scroll-behavior: smooth;
                letter-spacing: -0.025em;
                line-height: 1.7;
            }
            h1, h2, h3, h4, h5, h6 {
                @apply font-playfair tracking-tighter leading-[1.05];
            }
            /* Mega Menu Dynamic Staging */
            .mega-menu {
                width: 320px;
                min-width: 320px;
                height: auto;
                min-height: 450px;
                max-height: 80vh;
                transition: width 0.8s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.5s ease-in-out, transform 0.5s ease-in-out !important;
            }
            .mega-menu.is-expanded {
                width: 200px;
                min-width: 700px;
            }
            .products-panel {
                width: 0;
                min-width: 0;
                opacity: 0;
                overflow: hidden;
                transition: width 0.8s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.6s ease-in-out !important;
            }
            .mega-menu.is-expanded .products-panel {
                width: 100px;
                min-width: 400px;
                opacity: 1;
            }
            
            section, div, a, button, input {
                @apply scroll-mt-24 md:scroll-mt-32;
            }
            a, button {
                @apply transition-all duration-700 ease-in-out;
            }
        }
        @layer components {
            .glass-premium {
                @apply bg-white/70 backdrop-blur-xl border-b border-white/20 shadow-luxury relative;
            }
            @keyframes marquee {
                0% { transform: translateX(0); }
                100% { transform: translateX(-50%); }
            }
            .top-bar-ticker {
                display: flex;
                white-space: nowrap;
                animation: marquee 25s linear infinite;
            }
            @media (min-width: 768px) {
                .top-bar-ticker {
                    animation: none;
                    justify-content: center;
                    width: 100%;
                }
            }
            .glass-premium::after {
                content: '';
                @apply absolute bottom-0 left-0 w-full h-[1px] bg-gradient-to-r from-transparent via-bronze/30 to-transparent transform scale-x-0 transition-transform duration-1000 origin-center;
            }
            .glass-premium:hover::after {
                @apply scale-x-100;
            }
            .container-custom {
                @apply max-w-[1440px] mx-auto px-4 sm:px-8 lg:px-10;
            }
            .btn-premium {
                @apply inline-flex items-center justify-center px-8 py-3.5 bg-charcoal text-cream hover:bg-bronze transition-all duration-700 uppercase tracking-[0.4em] text-[10px] font-bold shadow-luxury active:translate-y-0.5 relative overflow-hidden;
            }
            .btn-premium::before {
                content: '';
                position: absolute;
                top: 0;
                left: -100%;
                width: 100%;
                height: 100%;
                background: linear-gradient(
                    120deg,
                    transparent,
                    rgba(255, 255, 255, 0.1),
                    transparent
                );
                transition: all 0.7s;
            }
            .btn-premium:hover::before {
                left: 100%;
            }
            .card-luxury {
                @apply bg-white border border-platinum-200/50 shadow-luxury hover:shadow-luxury-xl transition-all duration-1000 hover:-translate-y-2;
            }
            .input-premium {
                @apply w-full bg-transparent border-b border-charcoal/10 py-3.5 focus:outline-none focus:border-bronze transition-all duration-700 text-sm font-light placeholder:text-charcoal/30 tracking-wide;
            }
            
            /* Slide specific animations */
            .slide.active .slide-badge { @apply opacity-100 translate-y-0; }
            .slide.active .slide-title { @apply opacity-100 translate-y-0; }
            .slide.active .slide-subtitle { @apply opacity-80 translate-y-0; }
            .slide.active .slide-cta { @apply opacity-100 scale-100; }

            /* Custom Transitions */
            .reveal-text {
                @apply opacity-0 translate-y-4 transition-all duration-1000 ease-out;
            }
            .reveal-text.active {
                @apply opacity-100 translate-y-0;
            }
        }
    </style>

    <!-- Password Toggle: Inline CSS + JS (must NOT be deferred) -->
    <style>
        .pw-wrap {
            position: relative;
            display: block;
        }
        .pw-wrap input {
            display: block;
            width: 100%;
            padding-right: 2.5rem !important;
        }
        .pw-toggle {
            position: absolute !important;
            right: 0 !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            max-width: none !important;
            width: auto !important;
            height: auto !important;
            background: none;
            border: none;
            cursor: pointer;
            padding: 6px 4px;
            color: rgba(26,26,26,0.25);
            line-height: 0;
            transition: color 0.3s ease;
            z-index: 10;
        }
        .pw-toggle:hover { color: #CD7F32; }
        .pw-toggle svg { width: 16px; height: 16px; display: block; }
    </style>
    <script>
        function togglePassword(inputId, btn) {
            var input = document.getElementById(inputId);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
            }
        }
    </script>

    <style>
        /* Standard CSS for non-Tailwind rules */
        @keyframes shimmer {
            0% { background-position: -468px 0; }
            100% { background-position: 468px 0; }
        }
        .shimmer {
            background: #f6f7f8;
            background-image: linear-gradient(to right, #f6f7f8 0%, #edeef1 20%, #f6f7f8 40%, #f6f7f8 100%);
            background-repeat: no-repeat;
            background-size: 800px 104px;
            display: inline-block;
            position: relative;
            animation: shimmer 1.2s linear infinite forwards;
        }
        
        /* Cinema-Grade Motion */
        .ken-burns-img img {
            transition: transform 12s linear !important;
            transform: scale(1);
        }
        .active .ken-burns-img img {
            transform: scale(1.15);
        }
        .skeleton-box {
            background: #f1f1f1;
            position: relative;
            overflow: hidden;
        }
        .skeleton-box::after {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            transform: translateX(-100%);
            background-image: linear-gradient(
                90deg,
                rgba(255, 255, 255, 0) 0,
                rgba(255, 255, 255, 0.2) 20%,
                rgba(255, 255, 255, 0.5) 60%,
                rgba(255, 255, 255, 0)
            );
            animation: shimmer 2s infinite;
        }
        img.fade-in {
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }
        img.fade-in.loaded {
            opacity: 1;
        }
        #top-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 2px;
            background: #CD7F32;
            z-index: 1000;
            width: 0;
            transition: width 0.3s ease;
        }

        /* Standardized Image Fit Utilities */
        .img-fit { width: 100%; height: 100%; object-fit: cover; }
        .img-contain { width: 100%; height: 100%; object-fit: contain; }
        
        @keyframes ken-burns {
            0% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        .ken-burns-img img {
            transform: scale(1.1);
            transition: transform 10s linear;
        }
        .ken-burns-img.active img {
            animation: ken-burns 10s linear forwards;
        }
        
        /* Ripple Effect */
        .ripple {
            position: absolute;
            background: rgba(255, 255, 255, 0.4);
            border-radius: 50%;
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        /* Waterfall / Staggered reveals */
        .waterfall-item {
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .waterfall-item.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* Wishlist Heart Fill Fix */
        .wishlist-btn.active i svg,
        .wishlist-btn.text-red-500 i svg {
            fill: currentColor !important;
        }
    </style>
    <style>
        /* Mobile Header Refinements */
        @media (max-width: 768px) {
            .mobile-cart-highlight {
                background: transparent;
                border-radius: 999px;
                padding: 10px !important;
                margin-right: -4px;
                transition: all 0.3s ease;
            }
            .mobile-cart-highlight i,
            .mobile-cart-highlight svg {
                color: var(--charcoal, #2D2D2D) !important;
                width: 20px !important;
                height: 20px !important;
                transition: all 0.3s ease;
            }
            .mobile-cart-highlight:hover,
            .mobile-cart-highlight:active {
                background: rgba(191, 155, 106, 0.08);
            }
            .mobile-cart-highlight:hover i,
            .mobile-cart-highlight:hover svg,
            .mobile-cart-highlight:active i,
            .mobile-cart-highlight:active svg {
                color: var(--bronze, #BF9B6A) !important;
                transform: scale(1.1);
            }
        }
    </style>
</head>
<body>
    <div id="top-progress"></div>
    <!-- Navigation -->
    <header id="main-header" class="fixed top-0 z-[150] w-full font-inter transition-all duration-700 min-h-[70px]">
    <!-- Top Notification Bar -->
    <div id="top-bar" class="bg-charcoal text-cream h-8 flex items-center text-[8px] md:text-[10px] font-bold uppercase tracking-[0.3em] border-b border-white/5 transition-all duration-700 relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-bronze/5 via-transparent to-bronze/5 opacity-30 z-0"></div>
        <div class="top-bar-ticker relative z-10 w-full px-4">
            <span class="flex-shrink-0">Complimentary UK Shipping on All Orders • Shop the New 2026 Collection • Premium Quality Guaranteed • </span>
            <span class="flex-shrink-0 md:hidden">Complimentary UK Shipping on All Orders • Shop the New 2026 Collection • Premium Quality Guaranteed • </span>
        </div>
    </div>

    <div id="header-container" class="glass-premium py-1.5 md:py-2 transition-all duration-700">
        <div class="container-custom">
            <div class="flex items-center justify-between">
                <!-- Left: Site Identity -->
                <div class="flex-1 lg:flex-none">
                    <a href="index.php" class="flex items-center gap-4 group h-full py-1">
                        <div id="header-logo-img" class="h-7 md:h-9 w-auto transition-all duration-500 overflow-hidden flex items-center">
                            <img src="<?php echo h(getSetting('site_logo', 'assets/images/logo.svg')); ?>" alt="<?php echo h(getSetting('site_name', 'Ambiance Edge Furniture')); ?>" class="h-full w-auto object-contain">
                        </div>
                        <?php 
                        $siteName = getSetting('site_name', 'Ambiance Edge Furniture');
                        $nameParts = explode(' ', $siteName);
                        $firstName = $nameParts[0] ?? 'Luxury';
                        $secondName = implode(' ', array_slice($nameParts, 1)) ?: 'Furniture';
                        ?>
                        <div class="flex flex-col justify-center">
                            <h1 class="text-[14px] sm:text-xl md:text-3xl font-playfair font-black text-charcoal tracking-tighter uppercase leading-none">
                                <?php echo h($firstName); ?>
                            </h1>
                            <span class="text-bronze font-bold tracking-[0.25em] uppercase text-[9px] sm:text-[12px] md:text-[14px] mt-0.5 sm:mt-1">
                                <?php echo h($secondName); ?>
                            </span>
                        </div>
                    </a>
                </div>

                <!-- Center: Navigation (Desktop) -->
                <nav class="hidden lg:flex items-center justify-center gap-10 font-bold text-[10px] uppercase tracking-[0.2em] text-charcoal/60 h-full">
                    <?php
                    // Fetch categories with subcategories for navigation
                    $stmt = $pdo->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC");
                    $stmt->execute();
                    $navCategories = $stmt->fetchAll();
                    
                    // Fetch subcategories for each category
                    foreach ($navCategories as &$cat) {
                        $stmt = $pdo->prepare("SELECT * FROM subcategories WHERE category_id = ? AND is_active = 1 ORDER BY name ASC");
                        $stmt->execute([$cat['id']]);
                        $cat['subcategories'] = $stmt->fetchAll();
                    }
                    unset($cat);
                    
                    // Limit to first 4 categories for main nav
                    $mainNavCategories = array_slice($navCategories, 0, 4);
                    $moreNavCategories = array_slice($navCategories, 4);
                    ?>
                    
                    <!-- Home Link -->
                    <a href="index.php" class="hover:text-bronze transition-colors relative py-2 h-full flex items-center group <?php echo !isset($_GET['category']) && basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-bronze' : ''; ?>">
                        Home
                        <span class="absolute bottom-4 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-bronze transition-all duration-500 <?php echo !isset($_GET['category']) && basename($_SERVER['PHP_SELF']) == 'index.php' ? 'scale-100 opacity-100' : 'scale-0 opacity-0 group-hover:scale-100 group-hover:opacity-50'; ?>"></span>
                    </a>
                    
                    <!-- Shop Link -->
                    <a href="shop.php" class="hover:text-bronze transition-colors relative py-2 h-full flex items-center group <?php echo !isset($_GET['category']) && basename($_SERVER['PHP_SELF']) == 'shop.php' ? 'text-bronze' : ''; ?>">
                        Shop
                        <span class="absolute bottom-4 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-bronze transition-all duration-500 <?php echo !isset($_GET['category']) && basename($_SERVER['PHP_SELF']) == 'shop.php' ? 'scale-100 opacity-100' : 'scale-0 opacity-0 group-hover:scale-100 group-hover:opacity-50'; ?>"></span>
                    </a>
                    
                    <!-- Dynamic Category Links with Mega Menu -->
                    <?php foreach ($mainNavCategories as $category): ?>
                    <div class="relative h-full flex items-center mega-menu-trigger" data-category-id="<?php echo $category['id']; ?>">
                        <a href="shop.php?category=<?php echo $category['slug']; ?>" class="hover:text-bronze transition-colors relative py-2 h-full flex items-center group <?php echo (isset($_GET['category']) && $_GET['category'] == $category['slug']) ? 'text-bronze' : ''; ?>">
                            <?php echo h($category['name']); ?>
                            <span class="absolute bottom-4 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-bronze transition-all duration-500 <?php echo (isset($_GET['category']) && $_GET['category'] == $category['slug']) ? 'scale-100 opacity-100' : 'scale-0 opacity-0 group-hover:scale-100 group-hover:opacity-50'; ?>"></span>
                        </a>
                        
                        <!-- Mega Menu Bridge (to prevent hover loss) -->
                        <div class="absolute top-full left-0 w-full h-8 -mt-2 z-[-1]"></div>
                        
                        <!-- Mega Menu -->
                        <?php if (!empty($category['subcategories'])): ?>
                        <div class="mega-menu absolute top-full -left-40 mt-0 bg-white shadow-[0_40px_120px_rgba(0,0,0,0.2)] border border-platinum-200/50 z-[150] opacity-0 scale-95 pointer-events-none flex rounded-b-[2.5rem] overflow-hidden transition-all duration-500">
                            <!-- Subcategories List -->
                            <div class="w-[320px] bg-white py-12 border-r border-platinum-100/50 flex-shrink-0">
                                <div class="px-8 py-4 mb-4 border-b border-platinum-50">
                                    <h3 class="text-[12px] font-black uppercase tracking-[0.3em] text-bronze">
                                        <?php echo h($category['name']); ?>
                                    </h3>
                                    <p class="text-[9px] text-charcoal/40 uppercase tracking-widest mt-1">Explore Collections</p>
                                </div>
                                <div class="space-y-1">
                                    <?php foreach ($category['subcategories'] as $subcategory): ?>
                                    <a
                                        href="shop.php?category=<?php echo $category['slug']; ?>&subcategory=<?php echo $subcategory['slug']; ?>"
                                        class="subcategory-link flex items-center justify-between px-8 py-4 text-[13px] font-medium transition-all duration-500 group relative text-charcoal/70 hover:bg-neutral-50 hover:text-bronze"
                                        data-subcategory-slug="<?php echo $subcategory['slug']; ?>"
                                    >
                                        <span class="relative z-10"><?php echo h($subcategory['name']); ?></span>
                                        <i data-lucide="chevron-right" class="w-4 h-4 transition-all duration-500 -translate-x-4 opacity-0 group-hover:translate-x-0 group-hover:opacity-100"></i>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <!-- Products Panel (will be populated via AJAX) -->
                            <div class="products-panel bg-[#FDFCFB] p-12 border-l border-platinum-50 flex flex-col flex-shrink-0 pointer-events-none">
                                <div class="flex items-center justify-between mb-8 border-b border-platinum-100 pb-4">
                                    <h4 class="text-[11px] font-black uppercase tracking-[0.3em] text-charcoal products-panel-title">
                                        Featured Products
                                    </h4>
                                    <span class="text-[9px] text-bronze font-bold uppercase tracking-widest">Hand-Selected</span>
                                </div>
                                <div class="products-panel-content flex-1">
                                    <!-- AJAX loaded content -->
                                    <div class="flex flex-col items-center justify-center h-full py-12">
                                        <div class="relative w-12 h-12">
                                            <div class="absolute inset-0 border-2 border-bronze/10 rounded-full"></div>
                                            <div class="absolute inset-0 border-2 border-t-bronze rounded-full animate-spin"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-8 pt-6 border-t border-platinum-100">
                                    <p class="text-[9px] text-charcoal/40 uppercase tracking-[0.2em] italic">"The essence of timeless luxury is in the details."</p>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    
                    <!-- More Categories Dropdown -->
                    <?php if (!empty($moreNavCategories)): ?>
                    <div class="relative h-full flex items-center more-menu-trigger">
                        <button class="text-[10px] font-bold uppercase tracking-[0.3em] text-charcoal/60 hover:text-bronze transition-colors py-2">
                            Collections
                        </button>
                        <div class="more-menu absolute top-full left-0 mt-0 w-72 bg-white shadow-[0_30px_80px_rgba(0,0,0,0.12)] border border-platinum-100 py-6 z-50 overflow-hidden hidden opacity-0 scale-95 transition-all duration-500 rounded-b-2xl flex-shrink-0 min-w-[280px]">
                            <div class="px-4 py-2 border-b border-neutral-100 mb-2 flex-shrink-0">
                                <h3 class="text-[9px] font-bold uppercase tracking-[0.2em] text-bronze">More Spaces</h3>
                            </div>
                            <?php foreach ($moreNavCategories as $category): ?>
                            <a
                                href="shop.php?category=<?php echo $category['slug']; ?>"
                                class="block px-4 py-3 text-[12px] text-charcoal/80 hover:bg-neutral-50 hover:text-bronze transition-all duration-300 border-b border-neutral-50 last:border-0"
                            >
                                <?php echo h($category['name']); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </nav>

                <!-- Right: Icons & Actions -->
                <div class="flex items-center justify-end space-x-1 sm:space-x-3 md:space-x-4 flex-none">
                    <button onclick="openSearch()" class="p-2 hover:text-bronze transition-colors group">
                        <i data-lucide="search" class="w-5 h-5 group-hover:scale-110 transition-transform"></i>
                    </button>
                    
                    <a href="wishlist.php" class="p-2 relative group hidden sm:block">
                        <i data-lucide="heart" class="w-5 h-5 group-hover:text-bronze transition-colors"></i>
                        <span id="wishlist-badge" class="absolute -top-1 -right-1 bg-bronze text-white text-[8px] font-bold w-4 h-4 flex items-center justify-center rounded-full scale-75 group-hover:scale-100 transition-all font-inter <?php echo getWishlistCount() > 0 ? '' : 'hidden'; ?>"><?php echo getWishlistCount(); ?></span>
                    </a>

                    <a href="cart.php" class="p-2 relative group mobile-cart-highlight hidden md:flex">
                        <i data-lucide="shopping-bag" class="w-5 h-5 group-hover:text-bronze transition-colors"></i>
                        <span id="cart-badge" class="absolute -top-1 -right-1 bg-bronze text-white text-[8px] font-bold w-4 h-4 flex items-center justify-center rounded-full scale-75 group-hover:scale-100 transition-all font-inter <?php echo getCartCount() > 0 ? '' : 'hidden'; ?>"><?php echo getCartCount(); ?></span>
                    </a>


                    <!-- User Account Dropdown -->
                    <div class="relative ml-2 md:ml-4 md:pl-4 md:border-l border-charcoal/5">
                        <button id="user-menu-trigger" class="p-2 hover:text-bronze transition-colors flex items-center gap-2">
                            <i data-lucide="user" class="w-5 h-5 pointer-events-none"></i>
                            <?php if (isset($_SESSION['user_id'])): 
                                // Robustness fallback
                                if (empty($_SESSION['user_name'])) {
                                    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    $u = $stmt->fetch();
                                    $_SESSION['user_name'] = $u['name'] ?? 'Member';
                                }
                            ?>
                                <span class="text-[9px] font-bold uppercase tracking-widest text-charcoal md:block pointer-events-none"><?php echo h($_SESSION['user_name']); ?></span>
                            <?php endif; ?>
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <div id="user-menu-dropdown" class="absolute right-0 top-full mt-4 w-[280px] sm:w-64 bg-white shadow-[0_40px_100px_rgba(0,0,0,0.2)] border border-neutral-100 py-3 z-[300] opacity-0 translate-y-2 pointer-events-none transition-all duration-300 backdrop-blur-xl rounded-xl" style="max-width: none !important;">
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <div class="px-5 py-3 border-b border-neutral-50 mb-2 flex items-center justify-between">
                                    <p class="text-[9px] text-neutral-400 font-bold uppercase tracking-widest">Account</p>
                                    <?php if (strpos($_SESSION['user_email'] ?? '', '_guest@') !== false): ?>
                                        <span class="flex items-center gap-1.5 text-[7px] font-black uppercase tracking-tighter text-blue-500 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-100/50">
                                            <i data-lucide="shield-check" class="w-2.5 h-2.5"></i> Verified Identity
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="px-5 py-3 border-b border-neutral-50 mb-2">
                                    <p class="text-[10px] text-charcoal/60 font-bold uppercase tracking-widest">Welcome, <span class="text-bronze"><?php echo h($_SESSION['user_name'] ?? 'Member'); ?></span></p>
                                </div>
                                 <a href="profile.php" class="flex items-center gap-4 px-5 py-3 text-[11px] font-bold uppercase tracking-[0.2em] text-charcoal hover:bg-neutral-50 hover:text-bronze transition-all">
                                    <i data-lucide="user-cog" class="w-3.5 h-3.5"></i> Profile
                                </a>
                                <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'staff')): ?>
                                    <a href="admin/index.php" class="flex items-center gap-3 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-[#CD7F32] bg-neutral-50/50 hover:bg-neutral-100 transition-all border-l-2 border-bronze">
                                        <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i> Admin Panel
                                    </a>
                                <?php endif; ?>
                                <div class="border-t border-neutral-50 mt-2 pt-2">
                                    <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-red-500 hover:bg-red-50 transition-all">
                                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i> Logout
                                    </a>
                                </div>
                            <?php else: ?>
                                <a href="login.php" class="flex items-center gap-3 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-charcoal hover:bg-neutral-50 hover:text-bronze transition-all">
                                    <i data-lucide="log-in" class="w-3.5 h-3.5"></i> Login
                                </a>
                                <a href="register.php" class="flex items-center gap-3 px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-charcoal hover:bg-neutral-50 hover:text-bronze transition-all">
                                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i> Create Account
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Mobile Burger -->
                    <button id="mobile-menu-open" class="lg:hidden p-2 ml-2 text-charcoal hover:text-bronze transition-colors">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>
<?php include_once 'includes/search-overlay.php'; ?>

    <!-- Mobile Slide-out Menu with Category Grid -->
    <div id="mobile-menu" class="fixed inset-0 z-[200] transform -translate-x-full transition-transform duration-500 lg:hidden">
        <!-- Backdrop -->
        <div id="mobile-menu-backdrop" class="absolute inset-0 bg-black/50 opacity-0 transition-opacity duration-500" onclick="closeMobileMenu()"></div>
        
        <!-- Sidebar Content -->
        <div class="relative w-[85%] max-w-[400px] h-full bg-white flex flex-col shadow-2xl overflow-y-auto">
            <!-- Header -->
            <div class="sticky top-0 z-20 bg-white px-6 py-6 flex justify-between items-center border-b border-gray-100">
                <span class="text-charcoal font-bold uppercase tracking-wider text-sm">Shop by Category</span>
                <button id="mobile-menu-close" class="p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <?php
            // Fetch categories with subcategories for mobile menu
            // Use GROUP BY to avoid duplicate categories in UI if data is noisy
            $stmt = $pdo->prepare("SELECT * FROM categories WHERE is_active = 1 GROUP BY slug ORDER BY display_order ASC");
            $stmt->execute();
            $mobileCategories = $stmt->fetchAll();
            foreach ($mobileCategories as &$mCat) {
                $stmt = $pdo->prepare("SELECT * FROM subcategories WHERE category_id = ? AND is_active = 1");
                $stmt->execute([$mCat['id']]);
                $mCat['subs'] = $stmt->fetchAll();
            }
            ?>

            <!-- Category Navigation -->
            <div class="p-6">
                <div class="flex items-center justify-between mb-8">
                    <h3 class="text-[10px] font-bold uppercase tracking-[0.3em] text-bronze">Collections</h3>
                    <a href="shop.php" class="text-[9px] font-bold uppercase tracking-widest text-charcoal/40 hover:text-bronze transition-colors flex items-center gap-2">
                        View All <i data-lucide="arrow-right" class="w-3 h-3"></i>
                    </a>
                </div>

                <!-- Expandable Subcategories -->
                <div class="space-y-3 border-t border-gray-100 pt-6">
                    <?php foreach ($mobileCategories as $mCat): ?>
                    <div class="border-b border-gray-50 pb-2">
                        <button class="w-full px-4 py-4 flex items-center justify-between text-left hover:bg-gray-50 transition-colors group rounded-sm"
                                onclick="this.nextElementSibling.classList.toggle('hidden'); this.querySelector('.chevron').classList.toggle('rotate-180');">
                            <span class="text-xs font-bold uppercase tracking-wide text-charcoal"><?php echo h($mCat['name']); ?></span>
                            <i data-lucide="chevron-down" class="chevron w-4 h-4 text-gray-400 transition-transform duration-300"></i>
                        </button>
                        <div class="hidden px-2 py-6">
                            <div class="grid grid-cols-2 gap-4">
                                <!-- View All Category Link -->
                                <a href="shop.php?category=<?php echo $mCat['slug']; ?>" 
                                   class="col-span-2 block p-4 bg-cream/30 border border-platinum-100 text-center rounded-sm transition-all hover:border-bronze">
                                    <span class="text-[9px] font-bold uppercase tracking-[0.3em] text-bronze">Explore All <?php echo h($mCat['name']); ?></span>
                                </a>
                                
                                <?php foreach ($mCat['subs'] as $sub): ?>
                                <a href="shop.php?category=<?php echo $mCat['slug']; ?>&subcategory=<?php echo $sub['slug']; ?>" 
                                   class="group block relative aspect-square overflow-hidden rounded-sm bg-platinum-100">
                                    <img src="<?php echo !empty($sub['image_url']) ? h($sub['image_url']) : 'assets/images/placeholder.jpg'; ?>" 
                                         alt="<?php echo h($sub['name']); ?>"
                                         class="w-full h-full object-cover transition-transform duration-1000 ease-out group-hover:scale-110">
                                    <div class="absolute inset-0 bg-charcoal/20 group-hover:bg-charcoal/40 transition-all duration-500"></div>
                                    <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-charcoal/60 to-transparent">
                                        <span class="text-[8px] font-black uppercase tracking-[0.3em] text-white leading-tight break-words">
                                            <?php echo h($sub['name']); ?>
                                        </span>
                                    </div>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Quick Links -->
                <div class="mt-8 pt-6 border-t border-gray-100 space-y-4">
                    <a href="index.php" class="flex items-center gap-3 text-xs font-bold uppercase tracking-wide text-gray-600 hover:text-bronze transition-colors">
                        <i data-lucide="home" class="w-4 h-4"></i> Home
                    </a>
                    <a href="wishlist.php" class="flex items-center gap-3 text-xs font-bold uppercase tracking-wide text-gray-600 hover:text-bronze transition-colors">
                        <i data-lucide="heart" class="w-4 h-4"></i> Wishlist
                    </a>
                    <a href="cart.php" class="flex items-center justify-between text-xs font-bold uppercase tracking-wide text-gray-600 hover:text-bronze transition-colors group">
                        <div class="flex items-center gap-3">
                            <i data-lucide="shopping-bag" class="w-4 h-4"></i> Shopping Bag
                        </div>
                        <span id="mobile-cart-badge" class="bg-bronze text-white text-[9px] font-bold px-2 py-0.5 rounded-full <?php echo getCartCount() > 0 ? '' : 'hidden'; ?>">
                            <?php echo getCartCount(); ?>
                        </span>
                    </a>
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-auto p-6 bg-gray-50 border-t border-gray-100">
                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-3">Need Help?</p>
                <a href="tel:<?php echo h(getSetting('whatsapp_number')); ?>" class="flex items-center gap-2 text-xs text-charcoal hover:text-bronze transition-colors mb-2">
                    <i data-lucide="phone" class="w-3 h-3"></i>
                    <?php echo h(getSetting('whatsapp_number')); ?>
                </a>
                <a href="mailto:<?php echo h(getSetting('contact_email')); ?>" class="flex items-center gap-2 text-xs text-charcoal hover:text-bronze transition-colors">
                    <i data-lucide="mail" class="w-3 h-3"></i>
                    Email Support
                </a>
            </div>
        </div>
    </div>

    <div id="top-progress"></div>
    <main class="transition-all duration-500 pt-[80px] md:pt-[100px]">
