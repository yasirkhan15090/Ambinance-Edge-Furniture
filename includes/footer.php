    </main>

    <!-- Quick View Modal -->
<div id="quick-view-modal" class="fixed inset-0 z-[1000] opacity-0 invisible transition-all duration-500 overflow-y-auto">
    <div class="fixed inset-0 bg-charcoal/80 backdrop-blur-sm z-[1000]" onclick="closeQuickView()"></div>
    <div class="relative min-h-screen flex items-center justify-center p-4 z-[1001]">
        <div id="quick-view-content" class="bg-white w-full max-w-5xl shadow-2xl relative translate-y-20 transition-all duration-500 opacity-0 group">
            <!-- Content loaded via AJAX -->
            <button onclick="closeQuickView()" class="absolute top-4 right-4 p-4 z-10 text-charcoal/40 hover:text-charcoal transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
            <div id="quick-view-loader" class="py-32 flex flex-col items-center justify-center space-y-4">
                <div class="w-12 h-12 border-2 border-bronze border-t-transparent rounded-full animate-spin"></div>
                <span class="text-[10px] uppercase tracking-widest font-bold text-bronze">Fetching Detail...</span>
            </div>
        </div>
    </div>
</div>

    <!-- Footer -->
    <footer class="bg-charcoal text-white pt-32 pb-16 overflow-hidden relative">
        <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-bronze/5 rounded-full -translate-y-1/2 translate-x-1/2 blur-[120px]"></div>
        
        <div class="container-custom relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-16 mb-24">
                <div class="lg:col-span-5 space-y-10">
                    <a href="index.php" class="inline-block group">
                        <h2 class="text-4xl font-playfair font-bold tracking-tighter uppercase leading-none text-white">
                            <?php 
                            $siteName = getSetting('site_name', 'AE Furniture');
                            echo str_replace(' ', '<br><span class="text-bronze italic font-normal tracking-[0.2em] text-2xl">', h($siteName)) . '</span>';
                            ?>
                        </h2>
                    </a>
                    <p class="text-white/40 font-light leading-relaxed text-lg max-w-sm">
                        Defining the pinnacle of artisanal craftsmanship for the worlds most exceptional living spaces.
                    </p>
                    <div class="flex space-x-8">
                        <a href="#" class="text-white/30 hover:text-bronze transition-all duration-500 transform hover:scale-110">
                            <i data-lucide="instagram" class="w-6 h-6"></i>
                        </a>
                        <a href="#" class="text-white/30 hover:text-bronze transition-all duration-500 transform hover:scale-110">
                            <i data-lucide="facebook" class="w-6 h-6"></i>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-8">
                    <h4 class="text-[11px] font-bold uppercase tracking-[0.5em] text-bronze">Collections</h4>
                    <ul class="space-y-4">
                        <?php foreach ($footerCategories as $fCat): ?>
                        <li><a href="shop.php?category=<?php echo $fCat['slug']; ?>" class="text-[13px] text-white/40 hover:text-white transition-all duration-500 flex items-center gap-4 group">
                            <span class="w-2 h-[1px] bg-bronze transform scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></span>
                            <?php echo h($fCat['name']); ?>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="lg:col-span-2 space-y-8">
                    <h4 class="text-[11px] font-bold uppercase tracking-[0.5em] text-bronze">The Studio</h4>
                    <ul class="space-y-4">
                        <li><a href="#" class="text-[13px] text-white/40 hover:text-white transition-all">Heritage</a></li>
                        <li><a href="#" class="text-[13px] text-white/40 hover:text-white transition-all">Bespoke Service</a></li>
                        <li><a href="#" class="text-[13px] text-white/40 hover:text-white transition-all">Showroom</a></li>
                        <li><a href="#" class="text-[13px] text-white/40 hover:text-white transition-all">Journal</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-3 space-y-10">
                    <h4 class="text-[11px] font-bold uppercase tracking-[0.5em] text-bronze">Contact</h4>
                    <div class="space-y-6">
                        <p class="text-[13px] text-white/40 leading-relaxed italic"><?php echo nl2br(h(getSetting('contact_address', 'London Design District'))); ?></p>
                        <a href="mailto:hello@aefurniture.co.uk" class="block text-xl font-playfair hover:text-bronze transition-all">hello@aefurniture.co.uk</a>
                    </div>
                </div>
            </div>

            <div class="pt-16 border-t border-white/5 flex flex-col md:flex-row justify-between items-center gap-10">
                <p class="text-[11px] text-white/20 font-bold uppercase tracking-[0.3em]">
                    © 2026 AE Furniture. All Rights Reserved.
                </p>
                <div class="flex space-x-10 text-[11px] font-bold uppercase tracking-[0.3em] text-white/20">
                    <a href="#" class="hover:text-bronze transition-colors">Privacy</a>
                    <a href="#" class="hover:text-bronze transition-colors">Terms</a>
                    <a href="#" class="hover:text-bronze transition-colors">Cookies</a>
                </div>
            </div>
        </div>

        <!-- Mobile Bottom Nav refreshed -->
        <div class="lg:hidden fixed bottom-0 left-0 right-0 z-[1000] bg-white/90 backdrop-blur-2xl border-t border-platinum-100 px-8 py-4 shadow-luxury transition-transform duration-700" id="mobile-bottom-nav">
            <div class="flex items-center justify-between">
                <a href="index.php" class="flex flex-col items-center gap-1.5 group">
                    <i data-lucide="home" class="w-6 h-6 text-charcoal/40 group-active:text-bronze transition-colors"></i>
                    <span class="text-[9px] font-black uppercase tracking-widest text-charcoal/30">Home</span>
                </a>
                <a href="shop.php" class="flex flex-col items-center gap-1.5 group">
                    <i data-lucide="search" class="w-6 h-6 text-charcoal/40 group-active:text-bronze transition-colors"></i>
                    <span class="text-[9px] font-black uppercase tracking-widest text-charcoal/30">Explore</span>
                </a>
                <a href="cart.php" class="flex flex-col items-center gap-1.5 group relative">
                    <i data-lucide="shopping-bag" class="w-6 h-6 text-charcoal/40 group-active:text-bronze transition-colors"></i>
                    <span class="text-[9px] font-black uppercase tracking-widest text-charcoal/30">Bag</span>
                </a>
                <a href="login.php" class="flex flex-col items-center gap-1.5 group">
                    <i data-lucide="user" class="w-6 h-6 text-charcoal/40 group-active:text-bronze transition-colors"></i>
                    <span class="text-[9px] font-black uppercase tracking-widest text-charcoal/30">Client</span>
                </a>
            </div>
        </div>
    </footer>
    
    </footer>

    <?php include_once 'whatsapp-widget.php'; ?>

    <!-- Scripts -->
    <!-- Utility Modules -->
    <script src="assets/js/utils/loading.js"></script>
    <script src="assets/js/utils/notifications.js"></script>
    <script src="assets/js/utils/api.js"></script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- AOS Animations -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
        
        // Initialize AOS Animations
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100,
            easing: 'ease-out-quart'
        });
    </script>
</body>
</html>
