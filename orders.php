<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$pageTitle = "My Orders | Ambiance Edge Furniture";
require_once 'includes/header.php';
?>

<div class="bg-cream min-h-screen py-24">
    <div class="container-custom">
        <header class="mb-16 px-4">
            <span class="text-bronze font-bold text-[10px] uppercase tracking-[0.4em] block mb-4">Order History</span>
            <h1 class="text-4xl md:text-6xl font-playfair font-medium text-charcoal">Your Orders</h1>
        </header>

        <?php if (empty($orders)): ?>
            <div class="bg-white border border-charcoal/5 py-32 text-center flex flex-col items-center justify-center px-4" data-aos="fade-up">
                <i data-lucide="shopping-bag" class="w-12 h-12 text-charcoal/10 mb-8"></i>
                <h2 class="text-2xl font-playfair italic text-charcoal mb-4">No orders yet</h2>
                <p class="text-charcoal/60 font-light max-w-sm mb-12">Your collection is waiting for its first item.</p>
                <a href="shop.php" class="btn-premium px-12">Explore Catalog</a>
            </div>
        <?php else: ?>
            <div class="space-y-8 px-4">
                <?php foreach ($orders as $order): ?>
                    <div class="bg-white p-8 md:p-12 shadow-luxury border border-charcoal/5" data-aos="fade-up">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-8 mb-12 pb-12 border-b border-charcoal/5">
                            <div>
                                <p class="text-[9px] font-bold uppercase tracking-[0.3em] text-charcoal/40 mb-2">Order Tracking Identification</p>
                                <h3 class="text-xl font-bold text-charcoal tracking-widest"><?php echo h($order['order_number']); ?></h3>
                            </div>
                            <div class="flex flex-wrap gap-4">
                                <div class="px-6 py-2 bg-cream text-[9px] font-bold uppercase tracking-widest text-charcoal border border-charcoal/5">
                                    Placed: <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                </div>
                                <div class="px-6 py-2 bg-bronze/10 text-[9px] font-bold uppercase tracking-widest text-bronze border border-bronze/20">
                                    Status: <?php echo h(ucwords($order['status'])); ?>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16">
                            <div>
                                <h4 class="text-[10px] font-bold uppercase tracking-widest text-charcoal mb-8">Selected Pieces</h4>
                                <ul class="space-y-6">
                                    <?php 
                                    // Fetch order items from order_items table
                                    $stmtItems = $pdo->prepare("SELECT oi.*, p.featured_image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                                    $stmtItems->execute([$order['id']]);
                                    $items = $stmtItems->fetchAll();
                                    
                                    foreach ($items as $item): 
                                    ?>
                                        <li class="flex items-center space-x-6">
                                            <div class="w-20 h-20 bg-cream overflow-hidden border border-charcoal/5">
                                                <img src="<?php echo h($item['featured_image'] ?: 'assets/images/placeholder.jpg'); ?>" class="w-full h-full object-cover">
                                            </div>
                                            <div class="flex-1">
                                                <p class="text-xs font-bold uppercase tracking-widest text-charcoal"><?php echo h($item['product_name']); ?></p>
                                                <div class="flex items-center gap-2 mt-1 text-[8px] uppercase tracking-widest text-charcoal/40">
                                                    <span>Qty: <?php echo $item['quantity']; ?></span>
                                                    <?php if(!empty($item['color'])): ?>
                                                        <span class="w-2 h-2 rounded-full border border-gray-100" style="background-color: <?php echo h($item['color']); ?>;"></span>
                                                    <?php endif; ?>
                                                    <?php if(!empty($item['size'])): ?>
                                                        <span class="font-bold text-gray-600"><?php echo h($item['size']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <div class="bg-cream/50 p-8 border border-charcoal/5">
                                <h4 class="text-[10px] font-bold uppercase tracking-widest text-charcoal mb-8">Delivery Details</h4>
                                <div class="text-sm font-light text-charcoal/60 leading-relaxed mb-8">
                                    <p class="font-bold text-charcoal/80 mb-1"><?php echo h($order['shipping_name']); ?></p>
                                    <p><?php echo h($order['shipping_address']); ?></p>
                                    <p><?php echo h($order['shipping_city']) . ($order['shipping_postcode'] ? ', ' . h($order['shipping_postcode']) : ''); ?></p>
                                    <p>United Kingdom</p>
                                    <p class="mt-4 italic">Contact: <?php echo h($order['shipping_phone']); ?></p>
                                </div>
                                <div class="flex justify-between items-center pt-8 border-t border-charcoal/10">
                                    <div class="flex flex-col">
                                        <span class="text-[10px] font-bold uppercase tracking-widest text-charcoal">Total Investment</span>
                                        <?php if($order['shipping_fee'] > 0): ?>
                                            <span class="text-[8px] text-charcoal/40 uppercase tracking-widest">(Incl. <?php echo formatPrice($order['shipping_fee']); ?> delivery)</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-xl font-bold text-bronze"><?php echo formatPrice($order['total_amount']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
