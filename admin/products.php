<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

// Handle Deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_product'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die("Security verification failed.");
    }
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    redirect('products.php');
}

$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
$products = $stmt->fetchAll();

ob_start();
?>
<div class="flex items-center justify-between mb-10">
    <p class="text-sm text-neutral-500 uppercase tracking-widest font-bold"><?php echo count($products); ?> Total Products</p>
    <a href="edit-product.php" class="flex items-center gap-2 px-6 py-3 bg-[#CD7F32] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#1A1A1A] transition-all shadow-lg rounded-none">
        <i data-lucide="plus" class="w-4 h-4"></i>
        Add New Product
    </a>
</div>

<div class="bg-white shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 overflow-hidden">
    <!-- Desktop Table View -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b border-neutral-100 italic">
                    <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Image</th>
                    <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Product Name</th>
                    <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Category</th>
                    <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Price</th>
                    <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Status</th>
                    <th class="p-6 text-right text-[10px] font-black uppercase tracking-widest text-neutral-400">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-50">
                <?php foreach ($products as $p): ?>
                <tr class="group hover:bg-neutral-50/50 transition-all">
                    <td class="p-6 w-24">
                        <div class="w-16 h-16 bg-neutral-50 border border-neutral-100 overflow-hidden group-hover:scale-105 transition-transform duration-500">
                            <?php 
                            $img = !empty($p['featured_image']) ? $p['featured_image'] : (json_decode($p['images'] ?? '[]')[0] ?? '');
                            if ($img): ?>
                                <img src="../<?php echo $img; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-[8px] uppercase tracking-tighter text-neutral-400">No Visual</div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="p-6">
                        <span class="block font-bold text-[#1A1A1A] text-sm uppercase"><?php echo h($p['name']); ?></span>
                        <span class="text-[10px] text-neutral-400 font-mono"><?php echo h($p['sku']); ?></span>
                    </td>
                    <td class="p-6">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-500"><?php echo h($p['category_name']); ?></span>
                    </td>
                    <td class="p-6 font-bold text-[#1A1A1A] text-sm"><?php echo formatPrice($p['price']); ?></td>
                    <td class="p-6">
                        <span class="px-3 py-1 text-[9px] font-bold uppercase tracking-widest <?php echo $p['is_available'] ? 'text-green-600 bg-green-50' : 'text-red-600 bg-red-50'; ?>">
                            <?php echo $p['is_available'] ? 'Available' : 'Unavailable'; ?>
                        </span>
                    </td>
                    <td class="p-6 text-right">
                        <div class="flex items-center justify-end gap-4">
                            <a href="edit-product.php?id=<?php echo $p['id']; ?>" class="p-2 text-neutral-400 hover:text-[#CD7F32] transition-colors" title="Edit Product">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </a>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this product?')">
                                <?php csrfField(); ?>
                                <input type="hidden" name="delete_product" value="1">
                                <input type="hidden" name="delete_id" value="<?php echo $p['id']; ?>">
                                <button type="submit" class="p-2 text-neutral-400 hover:text-red-600 transition-colors" title="Delete Product">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card View -->
    <div class="lg:hidden divide-y divide-neutral-50">
        <?php foreach ($products as $p): ?>
        <div class="p-5 flex gap-4 bg-white hover:bg-neutral-50/50 transition-all">
            <div class="w-20 h-20 bg-neutral-50 border border-neutral-100 flex-shrink-0 overflow-hidden">
                <?php 
                $img = !empty($p['featured_image']) ? $p['featured_image'] : (json_decode($p['images'] ?? '[]')[0] ?? '');
                if ($img): ?>
                    <img src="../<?php echo $img; ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-[7px] uppercase tracking-tighter text-neutral-300">No View</div>
                <?php endif; ?>
            </div>
            <div class="flex-1 min-w-0 flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-charcoal text-[11px] uppercase tracking-widest truncate"><?php echo h($p['name']); ?></h3>
                    <p class="text-[9px] text-neutral-400 mt-0.5 line-clamp-1 italic"><?php echo h($p['category_name']); ?></p>
                </div>
                <div class="flex items-center justify-between mt-2">
                    <p class="font-bold text-bronze text-sm"><?php echo formatPrice($p['price']); ?></p>
                    <div class="flex items-center gap-2">
                        <a href="edit-product.php?id=<?php echo $p['id']; ?>" class="p-2 bg-neutral-50 text-neutral-400 rounded-lg hover:text-bronze transition-all">
                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                        </a>
                        <form method="POST" class="inline">
                            <?php csrfField(); ?>
                            <input type="hidden" name="delete_product" value="1">
                            <input type="hidden" name="delete_id" value="<?php echo $p['id']; ?>">
                            <button type="submit" class="p-2 bg-neutral-50 text-neutral-400 rounded-lg hover:text-red-500 transition-all" onclick="return confirm('Delete?')">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($products)): ?>
        <div class="p-20 text-center text-neutral-400 text-sm font-medium italic">No products found.</div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
renderAdminLayout($content, "Products");
?>
