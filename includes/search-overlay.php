<!-- Search Overlay -->
<div id="search-overlay" class="fixed inset-0 z-[1000] hidden">
    <!-- Backdrop -->
    <div id="search-backdrop" class="absolute inset-0 bg-charcoal/40 backdrop-blur-sm opacity-0 transition-opacity duration-300" onclick="closeSearch()"></div>
    
    <!-- Search Drawer -->
    <div id="search-drawer" class="relative w-full glass-premium shadow-2xl overflow-y-auto transform -translate-y-full transition-transform duration-500 max-h-[95vh] border-b-bronze/20">
        <div class="max-w-4xl mx-auto px-6 py-6 md:py-10 flex flex-col">
            <!-- Header Section (Centered) -->
            <div class="text-center mb-4">
                <div class="flex justify-center items-center mb-4 relative pr-10 md:pr-0">
                    <h2 class="text-2xl md:text-5xl font-playfair font-medium text-charcoal leading-tight">What are you looking for?</h2>
                    <button onclick="closeSearch()" class="absolute right-0 md:-right-2 top-0 p-2 hover:bg-neutral-50 rounded-full transition-colors z-20">
                        <i data-lucide="x" class="w-5 h-5 text-charcoal/20 hover:text-charcoal transition-colors"></i>
                    </button>
                </div>
                
                <form onsubmit="handleSearchSubmit(event)" class="relative max-w-xl mx-auto mt-6 md:mt-10">
                    <input
                        type="text"
                        id="search-input"
                        placeholder="Search our products..."
                        class="w-full bg-transparent border-b border-charcoal/10 py-3 md:py-5 text-lg md:text-2xl font-light focus:outline-none focus:border-bronze/40 transition-all placeholder:text-charcoal/20 text-center"
                        autocomplete="off"
                    />
                    <div class="absolute right-0 top-1/2 -translate-y-1/2 flex items-center gap-4">
                        <i data-lucide="loader-2" id="search-loader" class="w-5 h-5 animate-spin text-bronze hidden"></i>
                        <button type="submit" class="p-1.5 hover:bg-neutral-50 rounded-full transition-colors">
                            <i data-lucide="search" class="w-5 h-5 text-charcoal/40 hover:text-bronze transition-colors"></i>
                        </button>
                    </div>
                </form>

                <!-- Centered Suggestions (Hidden on very small screens to save space if needed, or just tight) -->
                <div class="flex flex-col items-center justify-center mt-6 space-y-3">
                    <div class="flex items-center gap-3 text-[9px] uppercase tracking-[0.2em] text-charcoal/40 font-bold">
                        <span class="hidden xs:inline">Popular:</span>
                        <div class="flex gap-3" id="search-suggestions">
                            <?php
                            $stmt = $pdo->prepare("SELECT name FROM categories WHERE is_active = 1 ORDER BY display_order LIMIT 3");
                            $stmt->execute();
                            $suggestions = $stmt->fetchAll();
                            foreach ($suggestions as $suggestion):
                            ?>
                            <button
                                onclick="setSearchQuery('<?php echo h($suggestion['name']); ?>')"
                                class="text-charcoal/60 hover:text-bronze transition-colors border-b border-transparent hover:border-bronze"
                            >
                                <?php echo h($suggestion['name']); ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results Section (Matches Input Width Area) -->
            <div id="search-results-container" class="flex-1 max-w-4xl mx-auto w-full">
                <!-- Empty State -->
                <div id="search-empty-state" class="text-center py-12">
                    <p class="text-[10px] font-bold text-bronze uppercase tracking-[0.4em] animate-pulse">Start typing to search products</p>
                </div>

                <!-- Results Grid (Stable Width) -->
                <div id="search-results" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-10 hidden pb-20"></div>

                <!-- No Results State -->
                <div id="search-no-results" class="text-center py-20 hidden">
                    <p class="text-charcoal/40 uppercase tracking-[0.3em] text-xs font-bold italic">No products match that query</p>
                    <p class="text-[10px] text-neutral-400 mt-4 uppercase tracking-widest">Try searching for materials like "Silk", "Oak", or "Velvet"</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Search Overlay Functions
function openSearch() {
    const overlay = document.getElementById('search-overlay');
    const backdrop = document.getElementById('search-backdrop');
    const drawer = document.getElementById('search-drawer');
    const input = document.getElementById('search-input');
    
    overlay.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    setTimeout(() => {
        backdrop.classList.remove('opacity-0');
        backdrop.classList.add('opacity-100');
        drawer.classList.remove('-translate-y-full');
        drawer.classList.add('translate-y-0');
        input.focus();
    }, 10);
}

function closeSearch() {
    const overlay = document.getElementById('search-overlay');
    const backdrop = document.getElementById('search-backdrop');
    const drawer = document.getElementById('search-drawer');
    
    backdrop.classList.remove('opacity-100');
    backdrop.classList.add('opacity-0');
    drawer.classList.remove('translate-y-0');
    drawer.classList.add('-translate-y-full');
    
    setTimeout(() => {
        overlay.classList.add('hidden');
        document.body.style.overflow = 'auto';
        document.getElementById('search-input').value = '';
        document.getElementById('search-results').innerHTML = '';
        document.getElementById('search-results').classList.add('hidden');
        document.getElementById('search-empty-state').classList.remove('hidden');
    }, 300);
}

function setSearchQuery(query) {
    document.getElementById('search-input').value = query;
    document.getElementById('search-input').dispatchEvent(new Event('input'));
}

function handleSearchSubmit(e) {
    e.preventDefault();
    const query = document.getElementById('search-input').value.trim();
    if (query) {
        window.location.href = `shop.php?search=${encodeURIComponent(query)}`;
    }
}

// Live Search with Debounce
let searchTimeout;
document.getElementById('search-input')?.addEventListener('input', function(e) {
    const query = e.target.value.trim();
    
    clearTimeout(searchTimeout);
    
    if (query.length < 2) {
        document.getElementById('search-results').classList.add('hidden');
        document.getElementById('search-empty-state').classList.remove('hidden');
        document.getElementById('search-no-results').classList.add('hidden');
        return;
    }
    
    document.getElementById('search-loader').classList.remove('hidden');
    
    searchTimeout = setTimeout(() => {
        fetch(`api/search.php?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                document.getElementById('search-loader').classList.add('hidden');
                displaySearchResults(data.products || []);
            })
            .catch(error => {
                console.error('Search error:', error);
                document.getElementById('search-loader').classList.add('hidden');
            });
    }, 300);
});

function displaySearchResults(products) {
    const resultsContainer = document.getElementById('search-results');
    const emptyState = document.getElementById('search-empty-state');
    const noResults = document.getElementById('search-no-results');
    
    emptyState.classList.add('hidden');
    
    if (products.length === 0) {
        resultsContainer.classList.add('hidden');
        noResults.classList.remove('hidden');
        return;
    }
    
    noResults.classList.add('hidden');
    resultsContainer.classList.remove('hidden');
    resultsContainer.classList.add('grid-cols-2'); // Force 2 columns on mobile
    
    const escapeHTML = (str) => String(str).replace(/[&<>"']/g, m => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[m]));
    const currencySymbol = window.siteSettings?.currencySymbol || '€';

    resultsContainer.innerHTML = products.map(product => `
        <a href="product.php?id=${parseInt(product.id)}" class="flex flex-col gap-3 p-2 transition-all duration-700 group waterfall-item" onclick="closeSearch()">
            <div class="relative aspect-square bg-neutral-100 overflow-hidden flex-shrink-0 shadow-sm group-hover:shadow-luxury transition-all duration-700 rounded-sm">
                <img src="${escapeHTML(product.image || 'assets/images/placeholder.jpg')}" alt="${escapeHTML(product.name)}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-1000 ease-out" />
                <div class="absolute inset-0 bg-charcoal/5 group-hover:bg-transparent transition-all duration-700"></div>
                <div class="absolute inset-0 border border-bronze/0 group-hover:border-bronze/10 transition-all duration-700"></div>
            </div>
            <div class="flex flex-col">
                <p class="text-[9px] uppercase tracking-[0.3em] text-bronze font-bold mb-2 opacity-60">${escapeHTML(product.category || 'Product')}</p>
                <h3 class="text-[11px] font-bold text-charcoal uppercase tracking-[0.2em] leading-[1.4] group-hover:text-bronze transition-colors line-clamp-1 mb-2">${escapeHTML(product.name)}</h3>
                <p class="text-[11px] font-bold text-charcoal/80 ">${currencySymbol}${parseFloat(product.price).toLocaleString('en-GB', {minimumFractionDigits: 2})}</p>
            </div>
        </a>
    `).join('');

    // Trigger intersection observer for new items
    if (window.LuxuryApp && window.LuxuryApp.initWaterfall) {
        window.LuxuryApp.initWaterfall();
    }
}

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !document.getElementById('search-overlay').classList.contains('hidden')) {
        closeSearch();
    }
});
</script>
