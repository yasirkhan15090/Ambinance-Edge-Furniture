<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$orderNumber = $_GET['order'] ?? '';

if (!$orderNumber) {
    redirect('index.php');
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    redirect('index.php');
}

// Fetch Items with Images
$stmtItems = $pdo->prepare("SELECT oi.*, p.featured_image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$stmtItems->execute([$order['id']]);
$items = $stmtItems->fetchAll();

$pageTitle = "Order Confirmed";
require_once 'includes/header.php';
?>

<div class="bg-white min-h-screen py-24">
    <div class="container-custom">
        <div class="max-w-5xl mx-auto">
            
            <!-- Success Hero -->
            <div class="text-center mb-24" data-aos="zoom-in">
                <div class="w-24 h-24 bg-bronze/10 rounded-full flex items-center justify-center mx-auto mb-12 relative">
                    <i data-lucide="check" class="w-12 h-12 text-bronze animate-pulse"></i>
                    <div class="absolute inset-0 border border-bronze/20 rounded-full animate-ping"></div>
                </div>
                <span class="text-bronze font-bold text-[10px] uppercase tracking-[0.5em] block mb-6">Order Successful</span>
                <h1 class="text-5xl md:text-7xl font-playfair font-medium text-charcoal mb-8 leading-tight">
                    A product is on its <span class="italic">way</span>.
                </h1>
                <p class="text-neutral-400 font-light text-lg max-w-2xl mx-auto leading-relaxed">
                    Thank you for choosing Ambiance Edge Furniture. Our team has received your order and is preparing for delivery.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-16">
                <!-- Order Details -->
                <div class="lg:col-span-7 space-y-12" data-aos="fade-up">
                    <div class="bg-platinum-50 border border-platinum-100 p-10">
                        <h2 class="text-xs font-bold uppercase tracking-[0.3em] text-charcoal mb-10 border-b border-platinum-200 pb-4">Order Composition</h2>
                        <div class="space-y-8">
                            <?php foreach ($items as $item): ?>
                            <div class="flex items-start gap-8">
                                <div class="w-20 h-24 bg-white overflow-hidden border border-platinum-100 flex-shrink-0">
                                    <img src="<?php echo h($item['featured_image'] ?? 'assets/images/placeholder.jpg'); ?>" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1">
                                    <h4 class="text-[11px] font-bold uppercase tracking-widest text-charcoal"><?php echo h($item['product_name']); ?></h4>
                                    <div class="flex flex-wrap items-center gap-4 mt-2.5">
                                        <?php if (!empty($item['color'])): ?>
                                            <div class="flex items-center gap-1.5 bg-white px-2 py-0.5 border border-platinum-100 rounded">
                                                <span class="text-[7px] font-bold uppercase tracking-widest text-neutral-400">Finish:</span>
                                                <div class="w-2.5 h-2.5 rounded-full border border-platinum-200" style="background-color: <?php echo h($item['color']); ?>;"></div>
                                                <span class="text-[8px] font-bold text-charcoal uppercase tracking-widest"><?php echo h($item['color']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['size'])): ?>
                                            <div class="flex items-center gap-1.5 bg-white px-2 py-0.5 border border-platinum-100 rounded">
                                                <span class="text-[7px] font-bold uppercase tracking-widest text-neutral-400">Scale:</span>
                                                <span class="text-[8px] font-bold text-charcoal uppercase tracking-widest"><?php echo h($item['size']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-[10px] text-bronze font-bold mt-4">
                                        <?php echo formatPrice($item['price']); ?> 
                                        <span class="text-neutral-300 mx-2">&times;</span> 
                                        <?php echo h($item['quantity']); ?>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold text-charcoal"><?php echo formatPrice($item['price'] * $item['quantity']); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-12 pt-8 border-t border-platinum-200 flex justify-between items-baseline">
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-400">Grand Total</span>
                            <span class="text-4xl font-playfair text-charcoal"><?php echo formatPrice($order['total_amount']); ?></span>
                        </div>
                    </div>

                    <!-- Next Steps -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="p-8 border border-platinum-100 flex gap-6">
                            <i data-lucide="truck" class="w-6 h-6 text-bronze flex-shrink-0"></i>
                            <div>
                                <h4 class="text-[10px] font-bold uppercase tracking-widest mb-2">Delivery Verification</h4>
                                <p class="text-[11px] text-neutral-500 leading-relaxed font-light">Our team will contact you within 24 hours to schedule the delivery.</p>
                            </div>
                        </div>
                        <div class="p-8 border border-platinum-100 flex gap-6">
                            <i data-lucide="shield-check" class="w-6 h-6 text-bronze flex-shrink-0"></i>
                            <div>
                                <h4 class="text-[10px] font-bold uppercase tracking-widest mb-2">Quality Guarantee</h4>
                                <p class="text-[11px] text-neutral-500 leading-relaxed font-light">Your products are covered by our lifetime structural warranty.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Logistics Overview -->
                <div class="lg:col-span-5 space-y-12" data-aos="fade-left">
                    <div class="bg-charcoal text-cream p-10 space-y-12 shadow-luxury">
                        <div>
                            <h3 class="text-[9px] font-bold uppercase tracking-[0.4em] text-bronze mb-6">Order Status</h3>
                            <div class="flex items-center gap-4">
                                <span class="w-2.5 h-2.5 rounded-full bg-bronze animate-pulse"></span>
                                <span class="text-xs font-bold uppercase tracking-widest">Processing Order</span>
                            </div>
                        </div>

                        <div class="space-y-8">
                            <div>
                                <h3 class="text-[9px] font-bold uppercase tracking-[0.4em] text-bronze mb-4">Delivery Recipient</h3>
                                <p class="text-sm font-bold tracking-widest uppercase"><?php echo h($order['shipping_name']); ?></p>
                                <p class="text-xs text-cream/60 mt-2"><?php echo h($order['shipping_email']); ?></p>
                                <p class="text-xs text-cream/60 mt-1"><?php echo h($order['shipping_phone']); ?></p>
                            </div>

                            <div>
                                <h3 class="text-[9px] font-bold uppercase tracking-[0.4em] text-bronze mb-4">Destination</h3>
                                <p class="text-xs text-cream/60 leading-relaxed">
                                    <?php echo h($order['shipping_address']); ?>,<br>
                                    <?php echo h($order['shipping_city']); ?>, United Kingdom
                                </p>
                            </div>

                            <div>
                                <h3 class="text-[9px] font-bold uppercase tracking-[0.4em] text-bronze mb-4">Payment Method</h3>
                                <div class="flex items-center gap-3">
                                    <i data-lucide="hand-coins" class="w-4 h-4 text-bronze"></i>
                                    <span class="text-xs font-bold uppercase tracking-widest italic">Cash on Delivery</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-8 border-t border-cream/10">
                            <button onclick="window.print()" class="text-[10px] font-bold uppercase tracking-[0.3em] text-cream/40 hover:text-bronze transition-colors flex items-center gap-3">
                                <i data-lucide="printer" class="w-4 h-4"></i>
                                Save Manifest (PDF)
                            </button>
                        </div>
                    </div>

                    <div class="pt-12 text-center">
                        <a href="shop.php" class="btn-premium px-16 py-6 bg-transparent border border-charcoal text-charcoal hover:bg-charcoal hover:text-cream block">Continue Shopping</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
