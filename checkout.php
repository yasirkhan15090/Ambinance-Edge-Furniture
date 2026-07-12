<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Ensure cart is not empty
if (empty($_SESSION['cart'])) {
    redirect('shop.php');
}

$error = '';
$loading = false;

// Handle Order Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security verification failed. Please refresh the page and try again.";
    } else {
        $customerName = $_POST['customerName'] ?? '';
    $customerEmail = $_POST['customerEmail'] ?? '';
    $customerPhone = $_POST['customerPhone'] ?? '';
    $line1 = $_POST['line1'] ?? '';
    $line2 = $_POST['line2'] ?? '';
    $city = $_POST['city'] ?? '';
    $county = $_POST['county'] ?? '';
    $postcode = $_POST['postcode'] ?? '';
    $country = 'United Kingdom'; // Forced UK-only
    $paymentMethod = 'cash_on_delivery'; // Forced COD-only

    if ($customerName && $customerEmail && $line1 && $city) {
        try {
            // Pre-Transaction Stock Validation
            foreach ($_SESSION['cart'] as $item) {
                $pId = $item['product_id'];
                $sName = $item['size'] ?? null;
                $reqQty = $item['quantity'];

                if ($sName) {
                    $stCheck = $pdo->prepare("SELECT stock_quantity FROM product_sizes WHERE product_id = ? AND size_name = ?");
                    $stCheck->execute([$pId, $sName]);
                    $stRow = $stCheck->fetch();
                    if (!$stRow || $stRow['stock_quantity'] < $reqQty) {
                        throw new Exception("Insufficient stock for " . h($item['name']) . ($sName ? " ($sName)" : ""));
                    }
                }
            }

            $pdo->beginTransaction();
            
            $orderNumber = 'ORD-' . strtoupper(uniqid());
            
            $addressData = json_encode([
                'line1' => $line1,
                'line2' => $line2,
                'city' => $city,
                'state' => $county,
                'postalCode' => $postcode,
                'country' => $country
            ]);

            $cartItems = array_values($_SESSION['cart']);
            $totalAmount = getCartTotal();
            $shippingFee = $totalAmount > 500 ? 0 : 50;
            $finalTotal = $totalAmount + $shippingFee;

            // Updated INSERT to match unified_database.sql schema
            $stmt = $pdo->prepare("INSERT INTO orders (
                order_number, user_id, total_amount, status, payment_status, payment_method, 
                shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city, shipping_postcode, shipping_fee
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $orderNumber,
                $_SESSION['user_id'] ?? null,
                $finalTotal,
                'pending',
                'pending',
                $paymentMethod,
                $customerName,
                $customerEmail,
                $customerPhone,
                $line1 . ($line2 ? ', ' . $line2 : ''),
                $city,
                $postcode,
                $shippingFee
            ]);

            $orderId = $pdo->lastInsertId();

            // Insert into order_items
            $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, color, size) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($cartItems as $item) {
                $stmtItem->execute([
                    $orderId,
                    $item['product_id'],
                    $item['name'],
                    $item['quantity'],
                    $item['price'],
                    $item['color'] ?? null,
                    $item['size'] ?? null
                ]);
            }

            // Stock Management
            foreach ($cartItems as $item) {
                $productId = $item['product_id'];
                $quantity = $item['quantity'];
                $sizeName = $item['size'] ?? null;

                if ($sizeName) {
                    $upd = $pdo->prepare("UPDATE product_sizes SET stock_quantity = stock_quantity - ?, is_available = CASE WHEN stock_quantity - ? <= 0 THEN 0 ELSE 1 END WHERE product_id = ? AND size_name = ?");
                    $upd->execute([$quantity, $quantity, $productId, $sizeName]);
                }

                $stmtStock = $pdo->prepare("SELECT SUM(stock_quantity) as total_stock FROM product_sizes WHERE product_id = ?");
                $stmtStock->execute([$productId]);
                $stockRow = $stmtStock->fetch();
                
                if ($stockRow && $stockRow['total_stock'] <= 0) {
                    $pdo->prepare("UPDATE products SET stock_status = 'out_of_stock', is_available = 0 WHERE id = ?")->execute([$productId]);
                }
            }

            $pdo->commit();
            unset($_SESSION['cart']);
            redirect("success.php?order=" . $orderNumber);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Order processing error: " . $e->getMessage();
        }
    } else {
        $error = "Please provide all essential delivery details.";
    }
}
}

$pageTitle = "Secure Checkout";
require_once 'includes/header.php';

$subtotal = getCartTotal();
$shippingFee = $subtotal > 500 ? 0 : 50;
$finalTotal = $subtotal + $shippingFee;
?>

<div class="min-h-screen bg-cream">
    <div class="container-custom max-w-6xl">
        <!-- Header Section -->
        <div class="text-center mb-12 space-y-3" data-aos="fade-up">
            <h1 class="text-3xl md:text-5xl font-playfair font-bold text-charcoal uppercase tracking-tighter">
                Secure <span class="italic text-bronze">Checkout</span>
            </h1>
            <p class="text-neutral-500 font-inter uppercase tracking-[0.3em] text-[10px] font-bold">
                Free Premium White-Glove Delivery on orders over <?php echo formatPrice(500); ?>
            </p>
        </div>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="bg-white border border-platinum-200 p-8 mb-12 flex flex-col md:flex-row items-center justify-between gap-6 shadow-luxury-sm" data-aos="fade-up">
                <div class="flex items-center gap-6 text-left">
                    <div class="w-12 h-12 bg-bronze/10 rounded-full flex items-center justify-center text-bronze">
                        <i data-lucide="user" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="font-playfair font-bold text-lg text-charcoal">Returning Customer?</h3>
                        <p class="text-xs text-neutral-500 uppercase tracking-widest mt-1">Sign in for faster checkout and order tracking.</p>
                    </div>
                </div>
                <a href="login.php" class="px-10 py-4 border border-charcoal/20 hover:border-bronze hover:bg-bronze hover:text-white transition-all text-[10px] font-bold uppercase tracking-widest">
                    Sign In
                </a>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-16 items-start">
            <!-- Left Column: Form Sections -->
            <div class="lg:col-span-7 space-y-12">
                <form id="checkout-form" method="POST" class="space-y-12">
                    <?php csrfField(); ?>
                    <?php if ($error): ?>
                        <div class="bg-red-50 text-red-500 p-6 text-xs font-bold uppercase tracking-widest border-l-4 border-red-500 mb-8" data-aos="shake">
                            <?php echo h($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Step 1: Delivery Details -->
                    <section class="space-y-8" data-aos="fade-up">
                        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-bronze border-b border-bronze pb-1">01</span>
                                <h2 class="text-2xl font-playfair font-bold text-charcoal">Delivery Details</h2>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 bg-white p-6 md:p-10 border border-platinum-100 shadow-luxury-sm">
                            <div class="md:col-span-2 space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">Full Legal Name</label>
                                <input type="text" name="customerName" required value="<?php echo h($_SESSION['user_name'] ?? ''); ?>" placeholder="e.g. Alexander Hamilton" class="input-premium">
                            </div>
                            
                            <div class="space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">Electronic Mail</label>
                                <input type="email" name="customerEmail" required value="<?php echo h($_SESSION['user_email'] ?? ''); ?>" placeholder="customer@ambianceedge.com" class="input-premium">
                            </div>
                            
                            <div class="space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">Contact Number</label>
                                <input type="tel" name="customerPhone" required placeholder="+44 7... (UK Only)" class="input-premium">
                            </div>

                            <div class="md:col-span-2 space-y-6 md:space-y-8 pt-4 border-t border-platinum-50 mt-4">
                                <div class="space-y-2">
                                    <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">Address Line 1</label>
                                    <input type="text" name="line1" required placeholder="House name/number and street name" class="input-premium">
                                </div>
                                <div class="space-y-2">
                                    <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">Address Line 2 (Optional)</label>
                                    <input type="text" name="line2" placeholder="Apartment, suite, unit, etc." class="input-premium">
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">Town / City</label>
                                <input type="text" name="city" required placeholder="London, Manchester..." class="input-premium">
                            </div>

                            <div class="space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">County / Region (Optional)</label>
                                <input type="text" name="county" placeholder="Greater London, Yorkshire..." class="input-premium">
                            </div>

                            <div class="space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">UK Postcode (Optional)</label>
                                <input type="text" name="postcode" placeholder="SW1A 1AA" class="input-premium">
                            </div>

                            <div class="space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-[0.3em] text-neutral-400">Country (Restricted)</label>
                                <div class="w-full border-b border-platinum-200 py-4 flex items-center gap-3">
                                    <span class="text-2xl">🇬🇧</span>
                                    <span class="text-sm font-medium text-charcoal">United Kingdom</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Step 2: Payment Options -->
                    <section class="space-y-8" data-aos="fade-up">
                        <div class="flex items-center gap-4">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-bronze border-b border-bronze pb-1">02</span>
                            <h2 class="text-2xl font-playfair font-bold text-charcoal">Payment Method</h2>
                        </div>

                        <div class="bg-white p-10 border border-platinum-100 shadow-luxury-sm space-y-6">
                            <div class="flex items-center gap-6 p-8 border border-bronze bg-bronze/[0.03] relative group">
                                <div class="w-5 h-5 rounded-full border-2 border-bronze flex items-center justify-center">
                                    <div class="w-2.5 h-2.5 rounded-full bg-bronze"></div>
                                </div>
                                <i data-lucide="hand-coins" class="w-8 h-8 text-bronze"></i>
                                <div class="flex-1">
                                    <p class="text-[11px] font-bold uppercase tracking-widest text-charcoal">Payment on Delivery</p>
                                    <p class="text-[10px] text-neutral-400 mt-1 italic">Our delivery team will contact you to confirm your order details.</p>
                                </div>
                                <div class="absolute top-4 right-4 bg-bronze text-white text-[7px] font-bold uppercase tracking-widest px-2 py-1">Recommended</div>
                            </div>
                            <p class="text-[9px] text-neutral-400 text-center uppercase tracking-widest">Digital payment methods are currently unavailable for high-value orders.</p>
                        </div>
                    </section>
                </form>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="lg:col-span-5 space-y-8 lg:sticky lg:top-32" data-aos="fade-left">
                <div class="bg-white p-10 border border-platinum-200 shadow-luxury">
                    <h3 class="text-xl font-playfair font-bold text-charcoal mb-8 pb-4 border-b border-platinum-100 uppercase tracking-tight">
                        Order <span class="italic text-bronze">Summary</span>
                    </h3>

                    <div class="space-y-6 mb-10 max-h-[400px] overflow-y-auto pr-4 custom-scrollbar">
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <div class="flex gap-6 group">
                                <div class="w-20 h-24 bg-platinum-100 flex-shrink-0 relative overflow-hidden">
                                    <img src="<?php echo h($item['image']); ?>" alt="<?php echo h($item['name']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                                    <span class="absolute -top-2 -right-2 bg-charcoal text-white text-[9px] w-6 h-6 rounded-full flex items-center justify-center font-bold shadow-lg">
                                        <?php echo $item['quantity']; ?>
                                    </span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-[10px] font-bold uppercase tracking-widest text-charcoal truncate"><?php echo h($item['name']); ?></h4>
                                    <div class="flex flex-wrap gap-x-4 gap-y-1.5 mt-2.5 items-center">
                                        <?php if (!empty($item['color'])): ?>
                                            <div class="flex items-center gap-2 bg-platinum-50 px-2 py-0.5 rounded border border-platinum-100">
                                                <div class="w-2.5 h-2.5 rounded-full border border-charcoal/10" style="background-color: <?php echo h($item['color']); ?>;"></div>
                                                <span class="text-[7px] uppercase tracking-widest text-charcoal font-bold"><?php echo h($item['color']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['size'])): ?>
                                            <div class="bg-platinum-50 px-2 py-0.5 rounded border border-platinum-100">
                                                <span class="text-[7px] uppercase tracking-widest text-neutral-400 font-bold">Scale: <span class="text-charcoal"><?php echo h($item['size']); ?></span></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs font-bold text-charcoal mt-3"><?php echo formatPrice($item['price'] * $item['quantity']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="space-y-5 pt-8 border-t border-platinum-100">
                        <div class="flex justify-between text-[10px] font-bold text-neutral-400 uppercase tracking-widest">
                            <span>Subtotal</span>
                            <span class="text-charcoal"><?php echo formatPrice($subtotal); ?></span>
                        </div>
                        <div class="flex justify-between text-[10px] font-bold text-neutral-400 uppercase tracking-widest">
                            <span>Delivery Fee</span>
                            <span class="<?php echo $shippingFee === 0 ? 'text-green-600' : 'text-charcoal'; ?>">
                                <?php echo $shippingFee === 0 ? 'COMPLIMENTARY' : formatPrice($shippingFee); ?>
                            </span>
                        </div>
                        <div class="flex justify-between text-2xl font-bold text-charcoal pt-6 border-t border-platinum-50">
                            <span class="font-playfair font-medium uppercase tracking-tighter">Investment</span>
                            <span class="text-bronze"><?php echo formatPrice($finalTotal); ?></span>
                        </div>
                    </div>

                    <button type="submit" form="checkout-form" class="w-full mt-10 py-7 bg-charcoal text-cream hover:bg-bronze transition-all duration-500 text-[11px] font-bold uppercase tracking-[0.4em] shadow-luxury group">
                        Complete Order
                        <i data-lucide="arrow-right" class="inline-block w-4 h-4 ml-2 group-hover:translate-x-2 transition-transform"></i>
                    </button>

                    <div class="mt-10 grid grid-cols-2 gap-4">
                        <div class="flex flex-col items-center gap-3 p-4 bg-platinum-50 border border-platinum-100 hover:border-bronze/20 transition-colors">
                            <i data-lucide="shield-check" class="w-5 h-5 text-bronze"></i>
                            <span class="text-[8px] font-bold uppercase tracking-widest text-neutral-400 text-center">Elite Security</span>
                        </div>
                        <div class="flex flex-col items-center gap-3 p-4 bg-platinum-50 border border-platinum-100 hover:border-bronze/20 transition-colors">
                            <i data-lucide="truck" class="w-5 h-5 text-bronze"></i>
                            <span class="text-[8px] font-bold uppercase tracking-widest text-neutral-400 text-center">UK Exclusive</span>
                        </div>
                    </div>
                </div>

                <!-- Assistance -->
                <div class="bg-charcoal p-10 text-center text-cream relative overflow-hidden shadow-luxury">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-bronze/10 rounded-full -mr-12 -mt-12"></div>
                    <i data-lucide="heart" class="w-8 h-8 text-bronze mx-auto mb-6"></i>
                    <h3 class="text-[10px] font-bold uppercase tracking-[0.3em] text-bronze mb-3">Premium Support</h3>
                    <p class="text-xl font-playfair font-bold mb-8">Need bespoke assistance with your order?</p>
                    <a href="https://wa.me/<?php echo h(preg_replace('/[^0-9]/', '', getSetting('whatsapp_number', '447000000000'))); ?>" target="_blank" class="inline-block text-[10px] font-bold uppercase tracking-widest border-b-2 border-bronze pb-1 hover:text-bronze transition-all">
                        Speak with a Specialist
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
