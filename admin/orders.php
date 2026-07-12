<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

// Handle Order Status Updates
if (isset($_POST['update_status'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['admin_message'] = "Security verification failed.";
    } else {
        $orderId = $_POST['order_id'];
        $status = $_POST['status'];
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
        $_SESSION['admin_message'] = "Order #{$orderId} status updated to " . strtoupper($status);
    }
}

$stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
$orders = $stmt->fetchAll();

ob_start();
?>
<div class="flex items-center justify-between mb-10">
    <p class="text-sm text-neutral-500 uppercase tracking-widest font-bold"><?php echo count($orders); ?> Total Orders</p>
</div>

<?php if (isset($_SESSION['admin_message'])): ?>
    <div class="bg-green-50 text-green-600 p-6 text-[10px] font-bold uppercase tracking-widest mb-10 border-l-2 border-green-600">
        <?php echo $_SESSION['admin_message']; unset($_SESSION['admin_message']); ?>
    </div>
<?php endif; ?>

<div class="bg-white shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 overflow-hidden rounded-3xl">
    <!-- Desktop Table View -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-neutral-100 italic">
                    <th class="px-6 py-8 text-[10px] font-black uppercase tracking-widest text-neutral-400 whitespace-nowrap">Order #</th>
                    <th class="px-6 py-8 text-[10px] font-black uppercase tracking-widest text-neutral-400 whitespace-nowrap">Customer</th>
                    <th class="px-6 py-8 text-[10px] font-black uppercase tracking-widest text-neutral-400 whitespace-nowrap">Items</th>
                    <th class="px-6 py-8 text-[10px] font-black uppercase tracking-widest text-neutral-400 whitespace-nowrap">Total</th>
                    <th class="px-6 py-8 text-[10px] font-black uppercase tracking-widest text-neutral-400 whitespace-nowrap">Status</th>
                    <th class="px-6 py-8 text-right text-[10px] font-black uppercase tracking-widest text-neutral-400 text-bronze whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-50">
                <?php foreach ($orders as $order): ?>
                <tr class="group hover:bg-neutral-50/50 transition-all">
                    <td class="px-6 py-8 whitespace-nowrap">
                        <span class="block font-bold text-[#1A1A1A] text-sm uppercase tracking-tighter"><?php echo $order['order_number']; ?></span>
                        <span class="text-[9px] text-neutral-400 font-mono mt-1 block"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                    </td>
                    <td class="px-6 py-8 whitespace-nowrap">
                        <div class="space-y-1">
                            <p class="font-bold text-[#1A1A1A] text-[11px] uppercase tracking-widest"><?php echo h($order['shipping_name']); ?></p>
                            <p class="text-[10px] text-neutral-400 lowercase font-mono"><?php echo h($order['shipping_email']); ?></p>
                            <p class="text-[9px] text-[#CD7F32] font-bold"><?php echo h($order['shipping_phone']); ?></p>
                        </div>
                    </td>
                    <td class="px-6 py-8">
                        <div class="space-y-3 min-w-[200px]">
                            <?php 
                            $stmtItems = $pdo->prepare("SELECT oi.*, p.featured_image as image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                            $stmtItems->execute([$order['id']]);
                            $items = $stmtItems->fetchAll();
                            foreach($items as $item): ?>
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-neutral-50 border border-neutral-100 flex-shrink-0 overflow-hidden">
                                        <?php 
                                        $img = $item['image'] ?? '';
                                        if (strpos($img, 'http') !== false) {
                                            $display_img = $img;
                                        } else {
                                            // Extract the path starting from uploads/ or assets/
                                            $display_img = '../' . ltrim(preg_replace('/.*?(uploads|assets)/i', '$1', $img), './\\');
                                        }
                                        ?>
                                        <img src="<?php echo h($display_img); ?>" class="w-full h-full object-cover grayscale group-hover:grayscale-0 transition-all">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#1A1A1A] truncate text-[9px] uppercase tracking-widest"><?php echo h($item['product_name']); ?></p>
                                        <span class="text-[8px] text-neutral-400 uppercase tracking-tighter">Qty: <?php echo $item['quantity']; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td class="px-6 py-8 whitespace-nowrap">
                        <p class="font-bold text-[#1A1A1A] text-sm"><?php echo formatPrice($order['total_amount']); ?></p>
                        <p class="text-[9px] text-neutral-400 uppercase tracking-widest mt-1"><?php echo h($order['payment_method']); ?></p>
                    </td>
                    <td class="px-6 py-8 whitespace-nowrap">
                        <form method="POST" class="flex items-center gap-2">
                            <?php csrfField(); ?>
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <select name="status" onchange="this.form.submit()" class="bg-neutral-50 border border-neutral-100 text-[9px] font-bold uppercase tracking-widest p-2 focus:ring-1 focus:ring-bronze outline-none cursor-pointer">
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                            <input type="hidden" name="update_status" value="1">
                        </form>
                    </td>
                    <td class="px-6 py-8 text-right whitespace-nowrap">
                        <a href="view-order.php?id=<?php echo $order['id']; ?>" class="inline-flex items-center gap-2 px-4 py-2 bg-[#CD7F32] text-white text-[9px] font-bold uppercase tracking-widest hover:bg-charcoal transition-all shadow-lg shadow-bronze/10">
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                            Details
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card View -->
    <div class="lg:hidden divide-y divide-neutral-50">
        <?php foreach ($orders as $order): ?>
        <div class="p-6 bg-white space-y-6">
            <div class="flex justify-between items-start">
                <div>
                    <h3 class="font-bold text-charcoal text-[11px] uppercase tracking-widest">Order <span class="text-bronze italic">#<?php echo $order['order_number']; ?></span></h3>
                    <p class="text-[9px] text-neutral-400 mt-1 font-mono uppercase"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                </div>
                <div class="text-right">
                    <p class="font-bold text-charcoal text-[12px]"><?php echo formatPrice($order['total_amount']); ?></p>
                    <p class="text-[8px] text-neutral-400 uppercase tracking-widest"><?php echo h($order['payment_method']); ?></p>
                </div>
            </div>

            <div class="flex items-center gap-3 p-4 bg-neutral-50/50 border border-neutral-100 rounded-2xl">
                <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center border border-neutral-100 flex-shrink-0">
                    <i data-lucide="user" class="w-4 h-4 text-neutral-400"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-charcoal uppercase tracking-widest truncate"><?php echo h($order['shipping_name']); ?></p>
                    <p class="text-[9px] text-neutral-400 font-mono truncate"><?php echo h($order['shipping_email']); ?></p>
                    <p class="text-[8px] text-bronze font-bold mt-0.5"><?php echo h($order['shipping_phone']); ?></p>
                </div>
            </div>

            <div class="flex items-center justify-between gap-4">
                <form method="POST" class="flex-1">
                    <?php csrfField(); ?>
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <select name="status" onchange="this.form.submit()" class="w-full bg-neutral-100 border-none text-[8px] font-black uppercase tracking-[0.2em] px-4 py-3 rounded-xl focus:ring-1 focus:ring-bronze outline-none cursor-pointer text-center">
                        <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                        <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>In Synthesis</option>
                        <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Dispatching</option>
                        <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Handed Over</option>
                        <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Neutralized</option>
                    </select>
                    <input type="hidden" name="update_status" value="1">
                </form>
                <a href="view-order.php?id=<?php echo $order['id']; ?>" class="p-3 bg-[#CD7F32] text-white rounded-xl shadow-lg shadow-bronze/20">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($orders)): ?>
        <div class="p-20 text-center text-neutral-400 text-sm font-medium italic">The registry is empty. No commerce detected.</div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
renderAdminLayout($content, "Orders");
?>

