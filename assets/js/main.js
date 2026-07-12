/**
 * Ambiance Edge Furniture - Tier-1 Interaction Architecture.
 * Sovereignty established in 2026.
 */

const LuxuryApp = {
    // === 1. State ===
    qvSelectedColor: '',
    qvSelectedSize: '',

    // === 2. Core Utilities ===
    setProgress: function (percent) {
        const progress = document.getElementById('top-progress');
        if (progress) {
            progress.style.width = percent + '%';
            if (percent >= 100) {
                setTimeout(() => {
                    progress.style.opacity = '0';
                    setTimeout(() => {
                        progress.style.width = '0';
                        progress.style.opacity = '1';
                    }, 500);
                }, 500);
            } else {
                progress.style.opacity = '1';
            }
        }
    },

    showNotification: function (message) {
        let container = document.getElementById('luxury-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'luxury-toast-container';
            container.className = 'fixed bottom-8 right-8 flex flex-col gap-3 z-[200]';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = 'bg-charcoal text-white px-8 py-4 text-[10px] font-bold uppercase tracking-[0.3em] shadow-2xl transition-all duration-700 translate-y-10 opacity-0 border-l-2 border-bronze min-w-[300px] pointer-events-none transform translate-x-10';
        toast.textContent = message;
        container.appendChild(toast);

        requestAnimationFrame(() => {
            toast.classList.remove('translate-y-10', 'opacity-0', 'translate-x-10');
        });

        setTimeout(() => {
            toast.classList.add('translate-y-[-10px]', 'opacity-0');
            setTimeout(() => toast.remove(), 700);
        }, 4000);
    },

    // === 3. Commerce Engine ===
    addToCart: function (id, qty = 1, color = '', size = '', redirect = false) {
        return new Promise((resolve, reject) => {
            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('id', id);
            formData.append('qty', qty);
            formData.append('color', color);
            formData.append('size', size);

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (csrfToken) formData.append('csrf_token', csrfToken);

            this.setProgress(30);
            fetch('cart.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(res => res.json())
                .then(data => {
                    this.setProgress(100);
                    const cartBadge = document.getElementById('cart-badge');
                    if (cartBadge) {
                        cartBadge.textContent = data.count;
                        if (data.count > 0) cartBadge.classList.remove('hidden');
                        cartBadge.classList.add('scale-125');
                        setTimeout(() => cartBadge.classList.remove('scale-125'), 300);
                    }

                    const mobileCartBadge = document.getElementById('mobile-cart-badge');
                    if (mobileCartBadge) {
                        mobileCartBadge.textContent = data.count;
                        if (data.count > 0) mobileCartBadge.classList.remove('hidden');
                        else mobileCartBadge.classList.add('hidden');
                    }
                    const mobileBottomCartBadge = document.getElementById('mobile-bottom-cart-badge');
                    if (mobileBottomCartBadge) {
                        mobileBottomCartBadge.textContent = data.count;
                        if (data.count > 0) mobileBottomCartBadge.classList.remove('hidden');
                        else mobileBottomCartBadge.classList.add('hidden');
                    }

                    if (redirect) {
                        window.location.href = 'checkout.php';
                    } else {
                        this.showNotification('Product added to your cart');
                    }
                    resolve(data);
                })
                .catch(error => {
                    console.error('LuxuryApp Commerce Error:', error);
                    this.showNotification('Order failed. Please verify connection.');
                    reject(error);
                });
        });
    },

    // === Password Visibility Toggle ===
    togglePassword: function (inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input || !btn) return;
        const icon = btn.querySelector('i[data-lucide]');
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) { icon.setAttribute('data-lucide', 'eye-off'); lucide.createIcons(); }
        } else {
            input.type = 'password';
            if (icon) { icon.setAttribute('data-lucide', 'eye'); lucide.createIcons(); }
        }
    },

    instantCheckout: function (id, color, size) {
        this.showNotification('Preparing your order...');
        this.addToCart(id, 1, color, size, true);
    },

    toggleWishlist: function (id, btn) {
        if (!btn) return;
        const formData = new FormData();
        formData.append('action', 'toggle');
        formData.append('id', id);

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) formData.append('csrf_token', csrfToken);

        fetch('ajax-wishlist.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const allProductButtons = document.querySelectorAll(`button.wishlist-btn[data-product-id="${id}"]`);
                    allProductButtons.forEach(productBtn => {
                        const icon = productBtn.querySelector('i');
                        const svg = productBtn.querySelector('svg');

                        if (data.inWishlist) {
                            productBtn.classList.remove('text-charcoal/40');
                            productBtn.classList.add('text-red-500', 'active');
                            productBtn.setAttribute('data-in-wishlist', '1');
                            if (icon) icon.setAttribute('fill', 'currentColor');
                            if (svg) svg.setAttribute('fill', 'currentColor');
                        } else {
                            productBtn.classList.remove('text-red-500', 'active');
                            productBtn.classList.add('text-charcoal/40');
                            productBtn.setAttribute('data-in-wishlist', '0');
                            if (icon) icon.setAttribute('fill', 'none');
                            if (svg) svg.setAttribute('fill', 'none');
                        }
                    });

                    const badge = document.getElementById('wishlist-badge');
                    if (badge) {
                        badge.textContent = data.count;
                        if (data.count > 0) badge.classList.remove('hidden');
                        else badge.classList.add('hidden');
                        badge.classList.add('scale-125');
                        setTimeout(() => badge.classList.remove('scale-125'), 300);
                    }

                    const mobileBottomWishlistBadge = document.getElementById('mobile-bottom-wishlist-badge');
                    if (mobileBottomWishlistBadge) {
                        mobileBottomWishlistBadge.textContent = data.count;
                        if (data.count > 0) mobileBottomWishlistBadge.classList.remove('hidden');
                        else mobileBottomWishlistBadge.classList.add('hidden');
                    }

                    this.showNotification(data.inWishlist ? 'Piece added to your favorites' : 'Removed from favorites');
                    if (typeof lucide !== 'undefined') lucide.createIcons();
                }
            })
            .catch(error => {
                console.error('LuxuryApp Wishlist Error:', error);
                this.showNotification('Wishlist sync failed.');
            });
    },

    // === 4. Discovery ===
    openQuickView: function (id) {
        const modal = document.getElementById('quick-view-modal');
        const content = document.getElementById('quick-view-content');
        const loader = document.getElementById('quick-view-loader');

        if (!modal || !content) return;

        modal.classList.remove('invisible', 'opacity-0');
        content.classList.remove('translate-y-20', 'opacity-0');

        const existing = content.querySelector('.grid');
        if (existing) existing.remove();
        loader.classList.remove('hidden');

        this.qvSelectedColor = '';
        this.qvSelectedSize = '';

        fetch(`quick-view.php?id=${id}`)
            .then(res => res.text())
            .then(html => {
                loader.classList.add('hidden');
                content.insertAdjacentHTML('beforeend', html);
                if (typeof lucide !== 'undefined') lucide.createIcons();

                const firstColor = content.querySelector('.qv-color-btn');
                if (firstColor) firstColor.click();
                const firstSize = content.querySelector('.qv-size-btn');
                if (firstSize) firstSize.click();
            })
            .catch(error => {
                console.error('LuxuryApp QuickView Error:', error);
                loader.classList.add('hidden');
                this.showNotification('Product detail fetch failed.');
            });
    },

    closeQuickView: function () {
        const modal = document.getElementById('quick-view-modal');
        const content = document.getElementById('quick-view-content');
        if (!modal || !content) return;
        modal.classList.add('opacity-0');
        content.classList.add('translate-y-20', 'opacity-0');
        setTimeout(() => modal.classList.add('invisible'), 500);
    },

    selectQVColor: function (btn, color) {
        document.querySelectorAll('.qv-color-btn').forEach(b => b.classList.remove('ring-1', 'ring-bronze', 'ring-offset-2'));
        btn.classList.add('ring-1', 'ring-bronze', 'ring-offset-2');
        this.qvSelectedColor = color;
    },

    selectQVSize: function (btn, name) {
        document.querySelectorAll('.qv-size-btn').forEach(b => {
            b.classList.remove('bg-charcoal', 'text-white', 'border-charcoal');
            b.classList.add('text-charcoal/60', 'border-platinum-200');
        });
        btn.classList.add('bg-charcoal', 'text-white', 'border-charcoal');
        btn.classList.remove('text-charcoal/60', 'border-platinum-200');
        this.qvSelectedSize = name;
    },

    handleQVAddToCart: function (id) {
        this.addToCart(id, 1, this.qvSelectedColor, this.qvSelectedSize);
        this.closeQuickView();
    },

    handleQVInstantCheckout: function (id) {
        this.instantCheckout(id, this.qvSelectedColor, this.qvSelectedSize);
        this.closeQuickView();
    },

    // === 5. Orchestration ===
    initRevealObserver: function () {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    // Once revealed, no need to keep observing
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        document.querySelectorAll('.reveal-content').forEach(el => observer.observe(el));
    },

    initMenus: function () {
        // Mega Menus
        const triggers = document.querySelectorAll('.mega-menu-trigger');
        triggers.forEach(trigger => {
            const menu = trigger.querySelector('.mega-menu');
            if (!menu) return;

            let timeout;
            trigger.addEventListener('mouseenter', () => {
                clearTimeout(timeout);
                menu.classList.add('opacity-100', 'scale-100', 'pointer-events-auto');
                menu.classList.remove('opacity-0', 'scale-95', 'pointer-events-none');
            });

            trigger.addEventListener('mouseleave', (e) => {
                if (e.relatedTarget && (menu.contains(e.relatedTarget) || trigger.contains(e.relatedTarget))) return;

                timeout = setTimeout(() => {
                    menu.classList.remove('opacity-100', 'scale-100', 'pointer-events-auto', 'is-expanded');
                    menu.classList.add('opacity-0', 'scale-95', 'pointer-events-none');
                }, 200);
            });

            menu.addEventListener('mouseenter', () => clearTimeout(timeout));
            menu.addEventListener('mouseleave', (e) => {
                if (e.relatedTarget && trigger.contains(e.relatedTarget)) return;
                timeout = setTimeout(() => {
                    menu.classList.remove('opacity-100', 'scale-100', 'pointer-events-auto', 'is-expanded');
                    menu.classList.add('opacity-0', 'scale-95', 'pointer-events-none');
                }, 200);
            });

            // Subcategory Dynamic Staging
            const subLinks = menu.querySelectorAll('.subcategory-link');
            const pPanel = menu.querySelector('.products-panel');
            const pContent = menu.querySelector('.products-panel-content');
            const pTitle = menu.querySelector('.products-panel-title');

            subLinks.forEach(link => {
                link.addEventListener('mouseenter', () => {
                    subLinks.forEach(l => l.classList.remove('bg-neutral-50', 'text-bronze', 'pl-6'));
                    link.classList.add('bg-neutral-50', 'text-bronze', 'pl-6');

                    menu.classList.add('is-expanded');
                    pPanel?.classList.remove('pointer-events-none');
                    pPanel?.classList.add('pointer-events-auto');

                    const slug = link.dataset.subcategorySlug;
                    const name = link.querySelector('span').textContent;
                    if (pTitle) pTitle.textContent = `Shop ${name}`;

                    pContent.innerHTML = `
                        <div class="flex flex-col gap-4 py-8">
                            ${Array(4).fill(0).map(() => `
                                <div class="flex items-center justify-between px-4 py-3 border-b border-neutral-50">
                                    <div class="flex flex-col gap-2 w-full">
                                        <div class="shimmer h-3 w-3/4"></div>
                                        <div class="shimmer h-1 w-12"></div>
                                    </div>
                                    <div class="shimmer h-3 w-16"></div>
                                </div>
                            `).join('')}
                        </div>`;

                    fetch(`api/mega-menu-products.php?subcategory=${slug}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.products && data.products.length > 0) {
                                pContent.innerHTML = `
                                    <div class="flex flex-col gap-1 max-h-[450px] overflow-y-auto pr-2 custom-scrollbar border-t border-neutral-100 pt-8">
                                        ${data.products.map(p => `
                                            <a href="product.php?id=${p.id}" class="group flex items-center justify-between py-3 px-4 hover:bg-neutral-50 border-b border-neutral-50 transition-all duration-300">
                                                <div class="flex flex-col gap-1">
                                                    <h5 class="text-[11px] font-bold text-charcoal/80 group-hover:text-bronze transition-colors uppercase tracking-[0.2em]">${p.name}</h5>
                                                    <div class="w-0 group-hover:w-12 h-[1px] bg-bronze transition-all duration-500"></div>
                                                </div>
                                                <p class="text-[10px] text-bronze font-bold opacity-60 group-hover:opacity-100 transition-opacity">${window.siteSettings.currencySymbol}${parseFloat(p.price).toLocaleString()}</p>
                                            </a>
                                        `).join('')}
                                        <a href="shop.php?subcategory=${slug}" class="block px-4 py-4 text-[11px] font-bold uppercase tracking-[0.2em] text-bronze hover:text-charcoal transition-all duration-300">View Collection</a>
                                    </div>`;
                            } else {
                                pContent.innerHTML = `<p class="text-[10px] text-center py-12 text-charcoal/40 uppercase tracking-widest">No pieces currently listed</p>`;
                            }
                        });
                });
            });
        });

        // Mobile Menu
        const mobileOpen = document.getElementById('mobile-menu-open');
        const mobileClose = document.getElementById('mobile-menu-close');
        const mobileMenu = document.getElementById('mobile-menu');
        const mobileBackdrop = document.getElementById('mobile-menu-backdrop');

        mobileOpen?.addEventListener('click', () => {
            mobileMenu?.classList.remove('-translate-x-full');
            mobileBackdrop?.classList.remove('opacity-0');
            document.body.style.overflow = 'hidden';
        });

        const closeMobile = () => {
            mobileMenu?.classList.add('-translate-x-full');
            mobileBackdrop?.classList.add('opacity-0');
            document.body.style.overflow = 'auto';
        };

        mobileClose?.addEventListener('click', closeMobile);
        mobileBackdrop?.addEventListener('click', closeMobile);
    },

    initUserMenu: function () {
        const trigger = document.getElementById('user-menu-trigger');
        const dropdown = document.getElementById('user-menu-dropdown');
        if (!trigger || !dropdown) return;

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = !dropdown.classList.contains('opacity-0');
            if (isOpen) {
                dropdown.classList.add('opacity-0', 'translate-y-2', 'pointer-events-none');
            } else {
                dropdown.classList.remove('opacity-0', 'translate-y-2', 'pointer-events-none');
            }
        });

        document.addEventListener('click', (e) => {
            if (!trigger.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('opacity-0', 'translate-y-2', 'pointer-events-none');
            }
        });
    },

    initWhatsApp: function () {
        const trigger = document.getElementById('whatsapp-trigger');
        const windowEl = document.getElementById('whatsapp-chat-window');
        const closeBtn = document.getElementById('close-whatsapp');
        const sendBtn = document.getElementById('send-whatsapp');
        const input = document.getElementById('whatsapp-message');

        if (!trigger || !windowEl) return;

        trigger.addEventListener('click', () => {
            windowEl.classList.toggle('active');
        });

        closeBtn?.addEventListener('click', () => {
            windowEl.classList.remove('active');
        });

        const handleSend = () => {
            const msg = input.value.trim();
            if (msg) {
                const phone = trigger.dataset.phone || '923000000000';
                window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
                input.value = '';
                windowEl.classList.remove('active');
            }
        };

        sendBtn?.addEventListener('click', handleSend);
        input?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') handleSend();
        });
    },

    // === 6. Home Page ===
    switchCategoryTab: function (id) {
        document.querySelectorAll('.category-tab').forEach(t => {
            t.classList.remove('text-charcoal', 'border-bronze', 'font-bold');
            t.classList.add('border-transparent');
        });
        document.getElementById(`cat-tab-${id}`)?.classList.add('text-charcoal', 'border-bronze', 'font-bold');
        document.getElementById(`cat-tab-${id}`)?.classList.remove('border-transparent');

        document.querySelectorAll('.category-grid').forEach(g => {
            g.classList.add('hidden', 'opacity-0');
        });
        const activeGrid = document.getElementById(`cat-grid-${id}`);
        if (activeGrid) {
            activeGrid.classList.remove('hidden');
            setTimeout(() => activeGrid.classList.remove('opacity-0'), 10);
        }

        document.querySelectorAll('.category-view-all').forEach(v => v.classList.add('hidden'));
        document.getElementById(`cat-view-all-${id}`)?.classList.remove('hidden');
    },

    currentGlobalPage: 0,
    updateGlobalFeedback: function () {
        const pages = document.querySelectorAll('.global-feedback-page');
        const dots = document.querySelectorAll('.global-feedback-dot');
        pages.forEach((p, i) => {
            if (i === this.currentGlobalPage) {
                p.classList.remove('hidden');
                requestAnimationFrame(() => {
                    p.classList.add('opacity-100');
                    p.classList.remove('opacity-0', 'translate-y-4');
                });
            } else {
                p.classList.add('hidden', 'opacity-0', 'translate-y-4');
                p.classList.remove('opacity-100');
            }
        });
        dots.forEach((d, i) => {
            if (i === this.currentGlobalPage) {
                d.classList.add('bg-bronze', 'w-6');
                d.classList.remove('bg-neutral-300', 'w-1.5');
            } else {
                d.classList.remove('bg-bronze', 'w-6');
                d.classList.add('bg-neutral-300', 'w-1.5');
            }
        });
    },
    nextGlobalFeedback: function () {
        const pages = document.querySelectorAll('.global-feedback-page');
        if (!pages.length) return;
        this.currentGlobalPage = (this.currentGlobalPage + 1) % pages.length;
        this.updateGlobalFeedback();
    },
    prevGlobalFeedback: function () {
        const pages = document.querySelectorAll('.global-feedback-page');
        if (!pages.length) return;
        this.currentGlobalPage = (this.currentGlobalPage - 1 + pages.length) % pages.length;
        this.updateGlobalFeedback();
    },
    goToGlobalFeedback: function (i) {
        this.currentGlobalPage = i;
        this.updateGlobalFeedback();
    },

    currentCustomerPage: 0,
    updateCustomerFeedback: function () {
        const pages = document.querySelectorAll('.customer-feedback-page');
        const dots = document.querySelectorAll('.customer-feedback-dot');
        pages.forEach((p, i) => {
            if (i === this.currentCustomerPage) {
                p.classList.remove('hidden');
                requestAnimationFrame(() => {
                    p.classList.add('opacity-100');
                    p.classList.remove('opacity-0', 'translate-y-4');
                });
            } else {
                p.classList.add('hidden', 'opacity-0', 'translate-y-4');
                p.classList.remove('opacity-100');
            }
        });
        dots.forEach((d, i) => {
            if (i === this.currentCustomerPage) {
                d.classList.add('bg-bronze', 'w-6');
                d.classList.remove('bg-neutral-300', 'w-1.5');
            } else {
                d.classList.remove('bg-bronze', 'w-6');
                d.classList.add('bg-neutral-300', 'w-1.5');
            }
        });
    },
    nextCustomerFeedback: function () {
        const pages = document.querySelectorAll('.customer-feedback-page');
        if (!pages.length) return;
        this.currentCustomerPage = (this.currentCustomerPage + 1) % pages.length;
        this.updateCustomerFeedback();
    },
    prevCustomerFeedback: function () {
        const pages = document.querySelectorAll('.customer-feedback-page');
        if (!pages.length) return;
        this.currentCustomerPage = (this.currentCustomerPage - 1 + pages.length) % pages.length;
        this.updateCustomerFeedback();
    },
    goToCustomerFeedback: function (i) {
        this.currentCustomerPage = i;
        this.updateCustomerFeedback();
    },

    initScroll: function () {
        const header = document.getElementById('header-container');
        const topBar = document.getElementById('top-bar');
        const logo = document.getElementById('header-logo-img');

        window.addEventListener('scroll', () => {
            const currentScroll = window.scrollY;
            const mainHeader = document.getElementById('main-header');

            if (currentScroll > 10) {
                header?.classList.add('bg-white', 'shadow-luxury-lg', 'py-1', 'md:py-1.5');
                header?.classList.remove('py-1.5', 'md:py-2', 'glass-premium');
                mainHeader?.classList.add('-translate-y-8');
                topBar?.classList.add('opacity-0');
                logo?.classList.add('scale-90');

                mainHeader.classList.add('header-scrolled');
            } else {
                header?.classList.remove('bg-white', 'shadow-luxury-lg', 'py-1', 'md:py-1.5', 'header-scrolled');
                header?.classList.add('py-1.5', 'md:py-2', 'glass-premium');
                mainHeader?.classList.remove('-translate-y-8');
                topBar?.classList.remove('opacity-0');
                logo?.classList.remove('scale-90');

                mainHeader.classList.remove('header-scrolled');
            }

            // Hide/Show Bottom Nav on scroll for immersive experience
            const bottomNav = document.getElementById('mobile-bottom-nav');
            if (bottomNav) {
                if (window.scrollY > 100 && window.scrollY < (document.documentElement.scrollHeight - window.innerHeight - 100)) {
                    // bottomNav.classList.add('translate-y-full'); // Optional: hide on scroll down
                } else {
                    // bottomNav.classList.remove('translate-y-full');
                }
            }
        });

        // Set active state for Bottom Nav
        const currentPath = window.location.pathname.split('/').pop() || 'index.php';
        document.querySelectorAll('#mobile-bottom-nav a').forEach(link => {
            if (link.getAttribute('href') === currentPath) {
                link.classList.add('active');
            }
        });
    },

    initNews: function () {
        const form = document.getElementById('newsletter-form');
        form?.addEventListener('submit', (e) => {
            e.preventDefault();
            const email = form.querySelector('input').value;
            this.showNotification('Subscribing...');
            const formData = new FormData();
            formData.append('email', email);
            fetch('ajax-newsletter.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    this.showNotification(data.message);
                    if (data.success) form.reset();
                });
        });
    },

    initHero: function () {
        const slides = document.querySelectorAll('#hero-slider .slide');
        const indicators = document.querySelectorAll('#hero-slider .h-1');
        if (!slides.length) return;

        let current = 0;
        const nextSlide = () => {
            slides[current].classList.remove('opacity-100', 'z-10', 'active');
            slides[current].classList.add('opacity-0', 'z-0');
            indicators[current]?.classList.remove('bg-bronze', 'w-12');
            indicators[current]?.classList.add('bg-cream/30', 'w-4');

            current = (current + 1) % slides.length;

            slides[current].classList.add('opacity-100', 'z-10', 'active');
            slides[current].classList.remove('opacity-0', 'z-0');
            indicators[current]?.classList.add('bg-bronze', 'w-12');
            indicators[current]?.classList.remove('bg-cream/30', 'w-4');
        };

        setInterval(nextSlide, 8000);
    },

    initFeedbackRotation: function () {
        // Global Feedback Rotation (10s)
        setInterval(() => {
            this.nextGlobalFeedback();
        }, 10000);

        // Customer Feedback Rotation (10s)
        setInterval(() => {
            this.nextCustomerFeedback();
        }, 10000);
    },

    initRipple: function () {
        document.addEventListener('mousedown', (e) => {
            const target = e.target.closest('.btn-premium, .wishlist-btn, .quick-view-btn, .mobile-bottom-nav a, button');
            if (target) {
                const ripple = document.createElement('span');
                ripple.classList.add('ripple');
                target.appendChild(ripple);

                const rect = target.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                ripple.style.width = ripple.style.height = `${size}px`;
                ripple.style.left = `${e.clientX - rect.left - size / 2}px`;
                ripple.style.top = `${e.clientY - rect.top - size / 2}px`;

                setTimeout(() => ripple.remove(), 600);
            }
        });
    },

    initWaterfall: function () {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.classList.add('show');
                    }, index * 100);
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.waterfall-item').forEach(el => observer.observe(el));
    },

    // === 6. Authentication ===

    init: function () {
        this.initMenus();
        this.initHero();
        this.initFeedbackRotation();
        this.initUserMenu();
        this.initWhatsApp();
        this.initScroll();
        this.initNews();
        this.initRipple();
        this.initWaterfall();
        this.initRevealObserver();
        this.initImageFallbacks();
        if (typeof lucide !== 'undefined') lucide.createIcons();
    },

    initImageFallbacks: function () {
        // High-end luxury furniture placeholder from Unsplash
        const LUXURY_PLACEHOLDER = 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&q=80&w=1200';

        window.addEventListener('error', (e) => {
            if (e.target.tagName === 'IMG') {
                const img = e.target;
                if (!img.dataset.fallbackApplied) {
                    img.dataset.fallbackApplied = 'true';
                    img.src = LUXURY_PLACEHOLDER;
                    img.classList.add('opacity-0');
                    img.onload = () => {
                        img.classList.remove('opacity-0');
                        img.classList.add('transition-opacity', 'duration-1000', 'opacity-100');
                    };
                    console.warn(`LuxuryApp: Fixed broken image -> ${img.src}`);
                }
            }
        }, true);

        // Pre-check existing images
        document.querySelectorAll('img').forEach(img => {
            if (img.naturalWidth === 0 && img.src !== '') {
                img.dispatchEvent(new Event('error'));
            }
        });
    }
};

// === 6. Global Exposure (Safe Interaction Layer) ===
window.LuxuryApp = LuxuryApp;
window.setProgress = (pct) => LuxuryApp.setProgress(pct);
window.addToCart = (...args) => LuxuryApp.addToCart(...args);
window.showNotification = (msg) => LuxuryApp.showNotification(msg);
window.toggleWishlist = (id, btn) => LuxuryApp.toggleWishlist(id, btn);
window.openQuickView = (id) => LuxuryApp.openQuickView(id);
window.closeQuickView = () => LuxuryApp.closeQuickView();
window.selectQVColor = (btn, color) => LuxuryApp.selectQVColor(btn, color);
window.selectQVSize = (btn, name) => LuxuryApp.selectQVSize(btn, name);
window.handleQVAddToCart = (id) => LuxuryApp.handleQVAddToCart(id);
window.handleQVInstantCheckout = (id) => LuxuryApp.handleQVInstantCheckout(id);
window.switchCategoryTab = (id) => LuxuryApp.switchCategoryTab(id);
window.nextGlobalFeedback = () => LuxuryApp.nextGlobalFeedback();
window.prevGlobalFeedback = () => LuxuryApp.prevGlobalFeedback();
window.goToGlobalFeedback = (i) => LuxuryApp.goToGlobalFeedback(i);
window.nextCustomerFeedback = () => LuxuryApp.nextCustomerFeedback();
window.prevCustomerFeedback = () => LuxuryApp.prevCustomerFeedback();
window.goToCustomerFeedback = (i) => LuxuryApp.goToCustomerFeedback(i);
window.instantCheckout = (...args) => LuxuryApp.instantCheckout(...args);

document.addEventListener('DOMContentLoaded', () => LuxuryApp.init());
