<?php
/**
 * Empty State Component
 * Displays user-friendly empty states for cart, wishlist, search, etc.
 */

function renderEmptyState($type = 'cart', $customMessage = null) {
    $states = [
        'cart' => [
            'icon' => 'shopping-bag',
            'title' => 'Your Cart is Empty',
            'message' => 'Discover our curated collection of premium furniture',
            'button_text' => 'Browse Products',
            'button_link' => 'shop.php'
        ],
        'wishlist' => [
            'icon' => 'heart',
            'title' => 'Your Wishlist is Empty',
            'message' => 'Save your favorite pieces for later',
            'button_text' => 'Explore Collection',
            'button_link' => 'shop.php'
        ],
        'search' => [
            'icon' => 'search',
            'title' => 'No Results Found',
            'message' => 'Try adjusting your search or browse our categories',
            'button_text' => 'View All Products',
            'button_link' => 'shop.php'
        ],
        'orders' => [
            'icon' => 'package',
            'title' => 'No Orders Yet',
            'message' => 'Start your journey with our exclusive collection',
            'button_text' => 'Start Shopping',
            'button_link' => 'shop.php'
        ],
        'reviews' => [
            'icon' => 'star',
            'title' => 'No Reviews Yet',
            'message' => 'Be the first to share your experience',
            'button_text' => 'Write a Review',
            'button_link' => '#'
        ]
    ];
    
    $state = $states[$type] ?? $states['cart'];
    
    if ($customMessage) {
        $state['message'] = $customMessage;
    }
    
    ?>
    <div class="empty-state py-16 px-4">
        <div class="max-w-md mx-auto text-center">
            <!-- Icon -->
            <div class="empty-state-icon mb-6">
                <i data-lucide="<?php echo $state['icon']; ?>" class="w-16 h-16 mx-auto text-charcoal/20"></i>
            </div>
            
            <!-- Title -->
            <h3 class="text-2xl font-bold text-charcoal mb-3 uppercase tracking-wider">
                <?php echo $state['title']; ?>
            </h3>
            
            <!-- Message -->
            <p class="text-charcoal/60 mb-8 leading-relaxed">
                <?php echo $state['message']; ?>
            </p>
            
            <!-- Action Button -->
            <?php if ($state['button_link'] !== '#'): ?>
                <a href="<?php echo $state['button_link']; ?>" class="btn-premium inline-block px-8 py-4">
                    <?php echo $state['button_text']; ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
?>
