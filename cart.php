<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Handle Actions (Add/Remove)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $id = $_POST['id'] ?? 0;
    $qty = (int)($_POST['qty'] ?? 1);
    $color = $_POST['color'] ?? '';
    $size = $_POST['size'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrfToken)) {
        $error = "Security check failed. Please try again.";
    } elseif ($qty < 1) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Invalid quantity.']);
            exit;
        }
        $error = "Invalid quantity.";
    } else {
        if ($action == 'add') {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
            
            // Generating a unique key for the cart item including variations
            $cartKey = $id . '_' . md5($color . $size);
            
            // Calculate final price with size adjustment
            $finalPrice = (float)$product['price'];
            if ($size) {
                $stmtSize = $pdo->prepare("SELECT price_adjustment FROM product_sizes WHERE product_id = ? AND size_name = ?");
                $stmtSize->execute([$id, $size]);
                $sizeData = $stmtSize->fetch();
                if ($sizeData) {
                    $finalPrice += (float)$sizeData['price_adjustment'];
                }
            }
            
            if (isset($_SESSION['cart'][$cartKey])) {
                $_SESSION['cart'][$cartKey]['quantity'] += $qty;
                $_SESSION['cart'][$cartKey]['price'] = $finalPrice; // Update to latest price
            } else {
                $_SESSION['cart'][$cartKey] = [
                    'product_id' => $id,
                    'name' => $product['name'],
                    'price' => $finalPrice,
                    'quantity' => $qty,
                    'color' => $color,
                    'size' => $size,
                    'image' => $product['featured_image'] ?: (json_decode($product['images'], true)[0] ?? '')
                ];
            }
        }
    } elseif ($action == 'remove') {
        $key = $_POST['key'] ?? '';
        unset($_SESSION['cart'][$key]);
    }
    
    // Ajax response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['count' => getCartCount(), 'total' => formatPrice(getCartTotal())]);
        exit;
    }
    }
}

$pageTitle = "Shopping Cart";
require_once 'includes/header.php';
require_once 'includes/empty-state.php';
?>

<div class="bg-cream min-h-screen">
    <div class="container-custom">
        <p class="text-center text-charcoal/60 mb-12 text-[10px] uppercase tracking-[0.3em]">Shopping Cart</p>

        <h1 class="text-3xl md:text-5xl font-playfair font-bold text-center mb-2 uppercase tracking-tight">Shopping Cart</h1>
        
        <?php if (getCartCount() == 0): ?>
            <?php renderEmptyState('cart'); ?>
        <?php else: ?>
        <div class="flex flex-col lg:flex-row gap-8 lg:gap-16">
            <!-- Cart Items -->
            <div class="flex-1 space-y-6">
                <?php foreach ($_SESSION['cart'] as $key => $item): ?>
                <div class="bg-white p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-6 sm:gap-8 shadow-luxury group overflow-hidden" data-aos="fade-up">
                    <div class="w-full sm:w-32 aspect-square flex-shrink-0 bg-platinum-100 overflow-hidden">
                        <img src="<?php echo h($item['image']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-1000">
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="text-[9px] font-bold text-bronze uppercase tracking-[0.3em]">Product</span>
                        <h3 class="text-sm sm:text-lg font-bold uppercase tracking-widest mt-1 truncate">
                            <a href="product.php?id=<?php echo $item['product_id']; ?>" class="hover:text-bronze transition-colors"><?php echo h($item['name']); ?></a>
                        </h3>
                        
                        <!-- Variations -->
                        <div class="flex flex-wrap items-center gap-6 mt-4">
                            <?php if (!empty($item['color'])): ?>
                                <div class="flex items-center gap-2.5 bg-platinum-50 px-3 py-1.5 rounded-full border border-platinum-100">
                                    <span class="text-[8px] uppercase tracking-widest text-neutral-400 font-bold">Finish:</span>
                                    <div class="w-3.5 h-3.5 rounded-full border border-charcoal/10 shadow-sm" style="background-color: <?php echo $item['color']; ?>;" title="<?php echo h($item['color']); ?>"></div>
                                    <span class="text-[9px] font-bold text-charcoal uppercase tracking-widest hidden sm:inline"><?php echo h($item['color']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($item['size'])): ?>
                                <div class="flex items-center gap-2.5 bg-platinum-50 px-3 py-1.5 rounded-full border border-platinum-100">
                                    <span class="text-[8px] uppercase tracking-widest text-neutral-400 font-bold">Scale:</span>
                                    <span class="text-[10px] font-bold text-charcoal tracking-widest uppercase"><?php echo h($item['size']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <p class="text-bronze text-sm mt-3 font-bold"><?php echo formatPrice($item['price']); ?></p>
                        
                        <div class="flex items-center justify-between sm:justify-start gap-4 sm:gap-8 mt-6 border-t border-neutral-50 pt-6 sm:border-0 sm:pt-0">
                            <div class="flex items-center gap-3">
                                <span class="text-[9px] font-bold uppercase text-neutral-400 tracking-[0.2em]">Qty</span>
                                <span class="text-sm font-bold text-charcoal"><?php echo $item['quantity']; ?></span>
                            </div>
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="key" value="<?php echo $key; ?>">
                                <?php csrfField(); ?>
                                <button type="submit" class="text-[10px] font-bold uppercase tracking-[0.3em] text-red-500/70 hover:text-red-600 transition-colors flex items-center gap-2 group/btn">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    <span class="border-b border-transparent group-hover/btn:border-red-600/30 pb-0.5">Discard</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="w-full sm:w-auto text-right sm:text-right pt-4 sm:pt-0 border-t sm:border-0 border-neutral-50 flex sm:block justify-between items-baseline">
                        <span class="text-[9px] font-bold text-neutral-400 uppercase tracking-widest sm:hidden">Subtotal:</span>
                        <p class="text-lg sm:text-xl font-playfair text-charcoal"><?php echo formatPrice($item['price'] * $item['quantity']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Order Summary -->
            <div class="w-full lg:w-1/3" data-aos="fade-left">
                <div class="bg-charcoal text-cream p-10 space-y-12">
                    <h3 class="text-xs font-bold uppercase tracking-[0.3em] text-bronze border-b border-cream/10 pb-4">Order Summary</h3>
                    
                    <div class="space-y-6">
                        <div class="flex justify-between text-sm font-light">
                            <span class="text-cream/60">Subtotal</span>
                            <span><?php echo formatPrice(getCartTotal()); ?></span>
                        </div>
                        <div class="flex justify-between text-sm font-light">
                            <span class="text-cream/60">Delivery</span>
                            <span class="text-bronze uppercase text-[10px] font-bold tracking-widest">Complimentary</span>
                        </div>
                        <div class="pt-6 border-t border-cream/10 flex justify-between items-baseline">
                            <span class="text-xs font-bold uppercase tracking-[0.2em]">Total Amount</span>
                            <span class="text-3xl font-playfair"><?php echo formatPrice(getCartTotal()); ?></span>
                        </div>
                    </div>

                    <div class="pt-8">
                        <a href="checkout.php" class="w-full btn-premium py-6 bg-bronze border-none text-center block">Continue to Checkout</a>
                        <p class="text-[9px] text-center text-cream/30 uppercase tracking-[0.2em] mt-8">Secure Cash on Delivery Only</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
