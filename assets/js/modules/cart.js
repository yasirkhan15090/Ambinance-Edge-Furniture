/**
 * Enhanced addToCart with Loading States
 */
window.addToCart = async function (id, qty = 1, color = '', size = '', redirect = false) {
    try {
        // Show loading
        LoadingOverlay.show('Adding to cart...');

        // Make API request
        const data = await API.post('cart.php', {
            action: 'add',
            id: id,
            qty: qty,
            color: color,
            size: size
        });

        // Update cart badge
        const cartBadge = document.getElementById('cart-badge');
        if (cartBadge && data.count !== undefined) {
            cartBadge.textContent = data.count;
            if (data.count > 0) cartBadge.classList.remove('hidden');
            cartBadge.classList.add('scale-125');
            setTimeout(() => cartBadge.classList.remove('scale-125'), 300);
        }

        // Show success notification
        if (redirect) {
            Notification.success('Redirecting to checkout...', { duration: 1500 });
            setTimeout(() => window.location.href = 'checkout.php', 1500);
        } else {
            Notification.success('Added to cart', {
                action: {
                    text: 'View Cart',
                    href: 'cart.php'
                }
            });
        }

        return data;

    } catch (error) {
        console.error('Cart error:', error);
        Notification.error('Unable to add item. Please try again.');
        throw error;
    } finally {
        LoadingOverlay.hide();
    }
};

/**
 * Enhanced toggleWishlist with Loading States
 */
window.toggleWishlist = async function (id, btn) {
    if (!btn) {
        console.error('toggleWishlist called with null button');
        return;
    }

    try {
        // Show loading (subtle, no overlay for wishlist)
        const icon = btn.querySelector('[data-lucide]');
        if (icon) {
            icon.classList.add('animate-spin');
        }

        // Make API request
        const data = await API.post('ajax-wishlist.php', {
            action: 'toggle',
            id: id
        });

        if (data.success) {
            // Update ALL buttons for this product
            const allProductButtons = document.querySelectorAll(`button.wishlist-btn[data-product-id="${id}"]`);

            allProductButtons.forEach(button => {
                const heartIcon = button.querySelector('[data-lucide="heart"]');

                if (data.in_wishlist) {
                    button.classList.add('text-red-500', 'active');
                    button.classList.remove('text-charcoal/40');
                    button.dataset.inWishlist = '1';
                    if (heartIcon) {
                        heartIcon.setAttribute('fill', 'currentColor');
                    }
                } else {
                    button.classList.remove('text-red-500', 'active');
                    button.classList.add('text-charcoal/40');
                    button.dataset.inWishlist = '0';
                    if (heartIcon) {
                        heartIcon.removeAttribute('fill');
                    }
                }
            });

            // Update wishlist badge
            const wishlistBadge = document.getElementById('wishlist-badge');
            if (wishlistBadge && data.count !== undefined) {
                wishlistBadge.textContent = data.count;
                if (data.count > 0) {
                    wishlistBadge.classList.remove('hidden');
                } else {
                    wishlistBadge.classList.add('hidden');
                }
            }

            // Re-initialize Lucide icons
            if (typeof lucide !== 'undefined') {
                setTimeout(() => lucide.createIcons(), 100);
            }

            // Show notification
            Notification.success(
                data.in_wishlist ? 'Added to wishlist' : 'Removed from wishlist',
                { duration: 2000 }
            );
        }

    } catch (error) {
        console.error('Wishlist error:', error);
        Notification.error('Unable to update wishlist. Please try again.');
    } finally {
        // Remove loading animation
        const icon = btn.querySelector('[data-lucide]');
        if (icon) {
            icon.classList.remove('animate-spin');
        }
    }
};

/**
 * Enhanced instantCheckout
 */
window.instantCheckout = async function (id, color, size) {
    await addToCart(id, 1, color, size, true);
};

// Keep backward compatibility
// Cart compatibility aliases
// window.addToCuration = window.addToCart;
