<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    redirect('orders.php');
}

// Fetch Items with Images
$stmt = $pdo->prepare("SELECT oi.*, p.featured_image as image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

ob_start();
?>
<div class="mb-8 lg:mb-10 flex flex-col sm:flex-row sm:items-center gap-4">
    <div class="flex items-center gap-4">
        <a href="orders.php" class="p-2 bg-white border border-neutral-200 text-neutral-400 hover:text-charcoal transition-all">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h2 class="text-xl lg:text-3xl font-playfair font-bold text-charcoal uppercase tracking-widest whitespace-nowrap">Order Details</h2>
    </div>
    <span class="text-[10px] sm:text-xs font-mono text-neutral-400 break-all bg-neutral-50 px-3 py-1 border border-neutral-100 italic">#<?php echo h($order['order_number']); ?></span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">
    <!-- Order Info -->
    <div class="lg:col-span-2 space-y-6 lg:space-y-8">
        <div class="bg-white p-6 lg:p-10 border border-neutral-100 shadow-luxury overflow-hidden">
            <h3 class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-8 pb-4 border-b border-neutral-50">Items Ordered</h3>
            <div class="space-y-8">
                <?php foreach($items as $item): ?>
                <div class="flex flex-col sm:flex-row gap-6 pb-8 border-b border-neutral-50 last:border-0 last:pb-0">
                    <div class="w-full sm:w-24 h-48 sm:h-24 bg-neutral-50 border border-neutral-100 overflow-hidden flex-shrink-0">
                        <?php 
                        $img = $item['image'] ?? '';
                        if (strpos($img, 'http') !== false) {
                            $display_img = $img;
                        } else {
                            // Extract the path starting from uploads/ or assets/
                            $display_img = '../' . ltrim(preg_replace('/.*?(uploads|assets)/i', '$1', $img), './\\');
                        }
                        ?>
                        <img src="<?php echo h($display_img); ?>" class="w-full h-full object-cover">
                    </div>
                    <div class="flex-1 flex flex-col justify-between">
                        <div>
                            <h4 class="font-bold text-charcoal text-sm uppercase tracking-widest line-clamp-2"><?php echo h($item['product_name']); ?></h4>
                            <div class="flex flex-wrap items-center gap-3 mt-2">
                                <div class="flex items-center gap-2 bg-neutral-50 px-2.5 py-1 border border-neutral-100">
                                    <span class="text-[7px] font-bold uppercase tracking-[0.2em] text-neutral-400">Scale:</span>
                                    <span class="text-[9px] font-bold text-charcoal uppercase tracking-widest"><?php echo h($item['size'] ?? 'Standard'); ?></span>
                                </div>
                                <?php if (!empty($item['color'])): ?>
                                    <div class="flex items-center gap-2 bg-neutral-50 px-2.5 py-1 border border-neutral-100">
                                        <span class="text-[7px] font-bold uppercase tracking-[0.2em] text-neutral-400">Finish:</span>
                                        <div class="w-2.5 h-2.5 rounded-full border border-neutral-200" style="background-color: <?php echo $item['color']; ?>;"></div>
                                        <span class="text-[9px] font-bold text-charcoal uppercase tracking-widest"><?php echo h($item['color']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="text-[11px] font-bold text-neutral-400 mt-4 italic"><?php echo formatPrice($item['price']); ?> x <?php echo $item['quantity']; ?></p>
                    </div>
                    <div class="text-right sm:self-center">
                        <p class="font-bold text-charcoal text-base sm:text-sm"><?php echo formatPrice($item['price'] * $item['quantity']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="mt-10 pt-10 border-t-2 border-neutral-50 space-y-4">
                <div class="flex justify-between items-center text-[10px] font-bold uppercase tracking-widest text-neutral-400">
                    <span>Subtotal</span>
                    <span><?php echo formatPrice($order['total_amount'] - ($order['shipping_fee'] ?? 0)); ?></span>
                </div>
                <div class="flex justify-between items-center text-[10px] font-bold uppercase tracking-widest text-neutral-400">
                    <span>Delivery Fee</span>
                    <span><?php echo formatPrice($order['shipping_fee'] ?? 0); ?></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center pt-6 border-t border-neutral-50 gap-2">
                    <span class="text-[11px] font-black uppercase tracking-[0.3em] text-charcoal italic opacity-50">Total Investment</span>
                    <span class="text-3xl lg:text-4xl font-playfair font-bold text-charcoal"><?php echo formatPrice($order['total_amount']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Info -->
    <div class="space-y-6 lg:space-y-8">
        <div class="bg-[#1A1A1A] text-white p-6 lg:p-8 shadow-2xl overflow-hidden">
            <h3 class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-500 mb-6">Customer Profile</h3>
            <div class="space-y-5">
                <div>
                    <p class="text-[9px] uppercase text-neutral-500 font-bold tracking-widest mb-1.5 opacity-60 italic">Name</p>
                    <p class="text-[11px] font-bold tracking-widest uppercase hover:text-bronze transition-colors"><?php echo h($order['shipping_name']); ?></p>
                </div>
                <div>
                    <p class="text-[9px] uppercase text-neutral-500 font-bold tracking-widest mb-1.5 opacity-60 italic">Electronic Mail</p>
                    <p class="text-[11px] font-mono text-bronze break-all"><?php echo h($order['shipping_email']); ?></p>
                </div>
                <div>
                    <p class="text-[9px] uppercase text-neutral-500 font-bold tracking-widest mb-1.5 opacity-60 italic">Contact Line</p>
                    <p class="text-[11px] tracking-widest"><?php echo h($order['shipping_phone']); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 lg:p-8 border border-neutral-100 shadow-luxury">
            <h3 class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400 mb-6">Delivery Address</h3>
            <p class="text-[11px] leading-relaxed text-neutral-600 tracking-wide font-medium"><?php echo nl2br(h($order['shipping_address'])); ?></p>
        </div>

        <div class="bg-neutral-50 p-6 lg:p-8 border border-neutral-100">
            <h3 class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400 mb-6">Order Status</h3>
            <form method="POST" action="orders.php">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <input type="hidden" name="update_status" value="1">
                <?php csrfField(); ?>
                <select name="status" onchange="this.form.submit()" class="w-full bg-white border border-neutral-200 p-4 text-[10px] font-bold uppercase tracking-[0.2em] outline-none focus:border-bronze cursor-pointer transition-all hover:bg-neutral-100">
                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                    <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>In Synthesis</option>
                    <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Dispatching</option>
                    <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Handed Over</option>
                    <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Neutralized</option>
                </select>
                <p class="text-[8px] text-neutral-400 mt-4 uppercase tracking-tighter italic">State changes trigger automated synchronizations.</p>
            </form>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
renderAdminLayout($content, "View Order");
?>
