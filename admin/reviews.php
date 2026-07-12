<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && isset($_POST['id'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die("Security verification failed.");
    }
    
    $id = (int)$_POST['id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE product_reviews SET status = 'approved' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['msg'] = "Review approved.";
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE product_reviews SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['msg'] = "Review rejected.";
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM product_reviews WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['msg'] = "Review deleted.";
    } elseif ($action === 'toggle_global') {
        $stmt = $pdo->prepare("UPDATE product_reviews SET is_global = 1 - is_global WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['msg'] = "Review type toggled.";
    }
    redirect('reviews.php');
}

// Fetch Reviews
$stmt = $pdo->query("SELECT r.*, p.name as product_name FROM product_reviews r JOIN products p ON r.product_id = p.id ORDER BY r.created_at DESC");
$reviews = $stmt->fetchAll();

ob_start();
?>

<?php if (isset($_SESSION['msg'])): ?>
    <div class="mb-8 bg-green-50 text-green-700 px-6 py-4 border-l-4 border-green-500 text-[10px] font-bold uppercase tracking-widest animate-fade-in">
        <?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?>
    </div>
<?php endif; ?>

<div class="bg-white shadow-[0_20px_60px_rgba(0,0,0,0.03)] border border-neutral-100 overflow-hidden">
    <div class="p-10 border-b border-neutral-50 flex justify-between items-center bg-neutral-50/30">
        <div>
            <h2 class="text-2xl font-playfair font-bold text-charcoal">Customer Reviews</h2>
            <p class="text-[10px] text-neutral-400 font-bold uppercase tracking-[0.2em] mt-1">Moderation Queue</p>
        </div>
        <div class="flex gap-4">
            <span class="px-4 py-2 bg-charcoal text-white text-[9px] font-bold uppercase tracking-widest"><?php echo count($reviews); ?> Total</span>
        </div>
    </div>

    <!-- Desktop Table View -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-neutral-50/50">
                    <th class="px-10 py-6 text-[10px] font-black uppercase tracking-widest text-neutral-400 border-b border-neutral-100">Customer & Product</th>
                    <th class="px-10 py-6 text-[10px] font-black uppercase tracking-widest text-neutral-400 border-b border-neutral-100">Testimonial</th>
                    <th class="px-10 py-6 text-[10px] font-black uppercase tracking-widest text-neutral-400 border-b border-neutral-100">Rating</th>
                    <th class="px-10 py-6 text-[10px] font-black uppercase tracking-widest text-neutral-400 border-b border-neutral-100">Type</th>
                    <th class="px-10 py-6 text-[10px] font-black uppercase tracking-widest text-neutral-400 border-b border-neutral-100">Status</th>
                    <th class="px-10 py-6 text-right text-[10px] font-black uppercase tracking-widest text-neutral-400 border-b border-neutral-100">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-50">
                <?php foreach ($reviews as $review): ?>
                <tr class="group hover:bg-neutral-50/50 transition-all duration-300">
                    <td class="px-10 py-8">
                        <div class="space-y-1">
                            <span class="block text-sm font-bold text-charcoal"><?php echo h($review['user_name']); ?></span>
                            <span class="block text-[10px] text-bronze font-bold uppercase tracking-widest">On: <?php echo h($review['product_name']); ?></span>
                            <span class="block text-[9px] text-neutral-400 italic"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                        </div>
                    </td>
                    <td class="px-10 py-8 max-w-md">
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold text-charcoal uppercase tracking-wide">"<?php echo h($review['title']); ?>"</h4>
                            <p class="text-xs text-neutral-500 leading-relaxed line-clamp-3 italic"><?php echo h($review['review_text']); ?></p>
                        </div>
                    </td>
                    <td class="px-10 py-8">
                        <div class="flex gap-0.5 text-bronze">
                            <?php for($i=0; $i<$review['rating']; $i++): ?>
                                <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                            <?php endfor; ?>
                        </div>
                    </td>
                    <td class="px-10 py-8">
                        <span class="px-3 py-1 text-[9px] font-bold uppercase tracking-widest <?php echo $review['is_global'] ? 'bg-bronze text-white' : 'bg-charcoal text-white'; ?>">
                            <?php echo $review['is_global'] ? 'Global' : 'Customer'; ?>
                        </span>
                    </td>
                    <td class="px-10 py-8">
                        <span class="px-3 py-1 text-[9px] font-bold uppercase tracking-widest <?php 
                            echo match($review['status']) {
                                'approved' => 'bg-green-100 text-green-700',
                                'pending' => 'bg-orange-100 text-orange-700',
                                'rejected' => 'bg-red-100 text-red-700',
                                default => 'bg-neutral-100 text-neutral-600'
                            };
                        ?>">
                            <?php echo $review['status']; ?>
                        </span>
                    </td>
                    <td class="px-10 py-8 text-right">
                        <div class="flex justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                            <?php if ($review['status'] !== 'approved'): ?>
                                <form method="POST" class="inline">
                                    <?php csrfField(); ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                    <button type="submit" class="p-2 bg-green-50 text-green-600 hover:bg-green-600 hover:text-white transition-all shadow-sm" title="Approve">
                                        <i data-lucide="check" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if ($review['status'] !== 'rejected'): ?>
                                <form method="POST" class="inline">
                                    <?php csrfField(); ?>
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                    <button type="submit" class="p-2 bg-orange-50 text-orange-600 hover:bg-orange-600 hover:text-white transition-all shadow-sm" title="Reject">
                                        <i data-lucide="slash" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" class="inline">
                                <?php csrfField(); ?>
                                <input type="hidden" name="action" value="toggle_global">
                                <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                <button type="submit" class="p-2 bg-neutral-100 text-neutral-600 hover:bg-bronze hover:text-white transition-all shadow-sm" title="Toggle Global/Customer">
                                    <i data-lucide="<?php echo $review['is_global'] ? 'globe' : 'user'; ?>" class="w-4 h-4"></i>
                                </button>
                            </form>
                            <form method="POST" class="inline" onsubmit="return confirm('Excise this testimonial?')">
                                <?php csrfField(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                <button type="submit" class="p-2 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all shadow-sm" title="Delete">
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
        <?php foreach ($reviews as $review): ?>
        <div class="p-6 bg-white space-y-4">
            <div class="flex justify-between items-start">
                <div class="min-w-0">
                    <h3 class="text-[11px] font-bold text-charcoal uppercase tracking-widest truncate"><?php echo h($review['user_name']); ?></h3>
                    <p class="text-[9px] text-bronze mt-0.5 font-bold uppercase tracking-tighter">On: <?php echo h($review['product_name']); ?></p>
                </div>
                <div class="flex gap-0.5 text-bronze">
                    <?php for($i=0; $i<$review['rating']; $i++): ?>
                        <i data-lucide="star" class="w-2.5 h-2.5 fill-current"></i>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="p-4 bg-neutral-50/50 border border-neutral-100 rounded-2xl">
                <h4 class="text-[10px] font-bold text-charcoal uppercase mb-2">"<?php echo h($review['title']); ?>"</h4>
                <p class="text-[10px] text-neutral-500 leading-relaxed italic line-clamp-3"><?php echo h($review['review_text']); ?></p>
            </div>

            <div class="flex items-center justify-between pt-1">
                <div class="flex gap-2">
                    <span class="px-2 py-0.5 text-[7px] font-black uppercase tracking-widest <?php echo $review['is_global'] ? 'bg-bronze text-white' : 'bg-charcoal text-white'; ?>">
                        <?php echo $review['is_global'] ? 'Global' : 'Customer'; ?>
                    </span>
                    <span class="px-2 py-0.5 text-[7px] font-black uppercase tracking-widest <?php 
                        echo match($review['status']) {
                            'approved' => 'bg-green-100 text-green-700',
                            'pending' => 'bg-orange-100 text-orange-700',
                            'rejected' => 'bg-red-100 text-red-700',
                            default => 'bg-neutral-100 text-neutral-600'
                        };
                    ?>"><?php echo $review['status']; ?></span>
                </div>
                
                <div class="flex items-center gap-2">
                    <?php if ($review['status'] !== 'approved'): ?>
                        <form method="POST" class="inline">
                            <?php csrfField(); ?>
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                            <button type="submit" class="p-2.5 bg-green-50 text-green-600 rounded-xl" title="Approve">
                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if ($review['status'] !== 'rejected'): ?>
                        <form method="POST" class="inline">
                            <?php csrfField(); ?>
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                            <button type="submit" class="p-2.5 bg-orange-50 text-orange-600 rounded-xl" title="Reject">
                                <i data-lucide="slash" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" class="inline">
                        <?php csrfField(); ?>
                        <input type="hidden" name="action" value="toggle_global">
                        <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                        <button type="submit" class="p-2.5 bg-neutral-50 text-neutral-400 rounded-xl" title="Toggle Type">
                            <i data-lucide="<?php echo $review['is_global'] ? 'globe' : 'user'; ?>" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                    <form method="POST" class="inline" onsubmit="return confirm('Delete?')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                        <button type="submit" class="p-2.5 bg-red-50 text-red-400 rounded-xl" title="Delete">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="p-20 text-center">
            <i data-lucide="message-square" class="w-12 h-12 text-neutral-100 mx-auto mb-4"></i>
            <p class="text-sm text-neutral-400 font-playfair italic">History is silent. No testimonials detected.</p>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderAdminLayout($content, "Moderation");
?>
