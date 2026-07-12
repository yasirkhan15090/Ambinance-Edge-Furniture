<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

// Authentication Check
if (!isset($_SESSION['admin_logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $login_error = "Security verification failed. Please try again.";
        } else {
            $email = trim($_POST['email'] ?? '');
            $pass = trim($_POST['password'] ?? '');
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND (role = 'admin' OR role = 'staff')");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            // SECURITY: Support both hashed and legacy plaintext
            $is_authenticated = false;
            if ($user) {
                // Remove any debugging/logging and just do the work
                if (password_verify($pass, $user['password'])) {
                    $is_authenticated = true;
                } elseif ($pass === $user['password']) {
                    // LEGACY: Auto-migrate plaintext to hash
                    $is_authenticated = true;
                    $hashed = password_hash($pass, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user['id']]);
                }
            }

            if ($is_authenticated) {
                // Set admin session variables
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                
                // Also set user session variables so admin can view storefront without logging out
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                
                session_write_close();
                redirect('index.php');
            } else {
                $login_error = "Incorrect email or password.";
            }
        }
    }
}

// Render Login Page if not authenticated
if (!isset($_SESSION['admin_logged_in'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-[#FBFBF9] min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-md bg-white p-12 shadow-[0_20px_50px_rgba(0,0,0,0.05)] border border-neutral-100">
        <h1 class="text-3xl font-bold uppercase tracking-tighter mb-8 text-center text-[#1A1A1A]">Admin<span class="text-[#CD7F32] italic ml-1">Panel</span></h1>
        
        <?php if (isset($login_error)): ?>
            <div class="bg-red-50 text-red-600 p-4 text-[10px] font-bold uppercase tracking-widest mb-8 border-l-2 border-red-600"><?php echo $login_error; ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-8">
            <?php csrfField(); ?>
            <input type="hidden" name="login" value="1">
            <div class="space-y-2">
                <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Email Address</label>
                <input type="email" name="email" required class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm">
            </div>
            <div class="space-y-2">
                <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Password</label>
                <input type="password" name="password" required class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm">
            </div>
            <button type="submit" class="w-full py-5 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#CD7F32] transition-all duration-300 shadow-xl">Login</button>
        </form>
    </div>
</body>
</html>
<?php exit; endif; ?>

<?php
// Dashboard Data Fetching (Mirrored from next-app logic)
$stmt = $pdo->query("SELECT count(*) FROM orders");
$totalOrders = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT sum(total_amount) FROM orders");
$totalRevenue = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT count(*) FROM orders WHERE status = 'pending'");
$pendingOrders = $stmt->fetchColumn();

$avgOrderValue = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0;

$stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
$recentOrders = $stmt->fetchAll();

// Main Dashboard Content
ob_start();
?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 mb-12">
    <!-- Total Orders -->
    <div class="bg-white p-5 lg:p-8 shadow-[0_10px_30px_rgba(0,0,0,0.02)] border border-neutral-50 group hover:border-bronze/20 transition-all rounded-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-[8px] lg:text-[10px] font-bold uppercase tracking-widest text-neutral-400">Total Orders</h3>
            <i data-lucide="package" class="w-5 h-5 lg:w-6 lg:h-6 text-bronze"></i>
        </div>
        <p class="text-xl lg:text-3xl font-bold text-charcoal"><?php echo $totalOrders; ?></p>
    </div>

    <!-- Total Revenue -->
    <div class="bg-white p-5 lg:p-8 shadow-[0_10px_30px_rgba(0,0,0,0.02)] border border-neutral-50 group hover:border-bronze/20 transition-all rounded-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-[8px] lg:text-[10px] font-bold uppercase tracking-widest text-neutral-400">Revenue</h3>
            <i data-lucide="euro" class="w-5 h-5 lg:w-6 lg:h-6 text-green-600"></i>
        </div>
        <p class="text-xl lg:text-3xl font-bold text-charcoal truncate"><?php echo formatPrice($totalRevenue); ?></p>
    </div>

    <!-- Pending Orders -->
    <div class="bg-white p-5 lg:p-8 shadow-[0_10px_30px_rgba(0,0,0,0.02)] border border-neutral-50 group hover:border-bronze/20 transition-all rounded-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-[8px] lg:text-[10px] font-bold uppercase tracking-widest text-neutral-400">Pending</h3>
            <i data-lucide="shopping-cart" class="w-5 h-5 lg:w-6 lg:h-6 text-orange-600"></i>
        </div>
        <p class="text-xl lg:text-3xl font-bold text-charcoal"><?php echo $pendingOrders; ?></p>
    </div>

    <!-- Avg Order Value -->
    <div class="bg-white p-5 lg:p-8 shadow-[0_10px_30px_rgba(0,0,0,0.02)] border border-neutral-50 group hover:border-bronze/20 transition-all rounded-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-[8px] lg:text-[10px] font-bold uppercase tracking-widest text-neutral-400">Avg Value</h3>
            <i data-lucide="trending-up" class="w-5 h-5 lg:w-6 lg:h-6 text-blue-600"></i>
        </div>
        <p class="text-xl lg:text-3xl font-bold text-charcoal truncate"><?php echo formatPrice($avgOrderValue); ?></p>
    </div>
</div>

<!-- Recent Orders Section -->
<div class="bg-white p-6 lg:p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 rounded-3xl overflow-hidden">
    <div class="flex items-center justify-between mb-8 lg:mb-10 px-2 lg:px-0">
        <h2 class="text-xl lg:text-2xl font-playfair font-bold text-charcoal">Recent Orders</h2>
        <a href="orders.php" class="text-[9px] lg:text-[10px] font-bold uppercase tracking-widest text-bronze hover:text-charcoal transition-colors border-b border-bronze/20 pb-1">View All Orders</a>
    </div>

    <!-- Desktop Table (Hidden on Mobile) -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left min-w-[800px]">
            <thead>
                <tr class="border-b border-neutral-50">
                    <th class="pb-6 text-[10px] font-bold uppercase tracking-widest text-neutral-400 italic">Order No.</th>
                    <th class="pb-6 text-[10px] font-bold uppercase tracking-widest text-neutral-400 italic">Customer</th>
                    <th class="pb-6 text-[10px] font-bold uppercase tracking-widest text-neutral-400 italic">Total</th>
                    <th class="pb-6 text-[10px] font-bold uppercase tracking-widest text-neutral-400 italic">Status</th>
                    <th class="pb-6 text-[10px] font-bold uppercase tracking-widest text-neutral-400 italic text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-50">
                <?php foreach ($recentOrders as $order): ?>
                <tr class="group hover:bg-neutral-50/50 transition-colors">
                    <td class="py-6 font-mono text-xs font-bold text-charcoal whitespace-nowrap"><?php echo h($order['order_number']); ?></td>
                    <td class="py-6 whitespace-nowrap">
                        <p class="text-xs font-bold text-charcoal"><?php echo h($order['shipping_name']); ?></p>
                        <p class="text-[9px] text-neutral-400 font-medium"><?php echo h($order['shipping_email']); ?></p>
                        <p class="text-[8px] text-bronze font-bold mt-0.5"><?php echo h($order['shipping_phone']); ?></p>
                    </td>
                    <td class="py-6 text-xs font-bold text-bronze whitespace-nowrap"><?php echo formatPrice($order['total_amount']); ?></td>
                    <td class="py-6 whitespace-nowrap">
                        <span class="px-3 py-1 text-[8px] font-bold uppercase tracking-tighter rounded-full border <?php 
                            echo match($order['status']) {
                                'delivered' => 'bg-green-50 text-green-600 border-green-100',
                                'shipped' => 'bg-blue-50 text-blue-600 border-blue-100',
                                'processing' => 'bg-orange-50 text-orange-600 border-orange-100',
                                'pending' => 'bg-neutral-50 text-neutral-600 border-neutral-100',
                                'cancelled' => 'bg-red-50 text-red-600 border-red-100',
                                default => 'bg-neutral-50 text-neutral-600 border-neutral-100'
                            };
                        ?>"><?php echo $order['status']; ?></span>
                    </td>
                    <td class="py-6 text-right text-charcoal whitespace-nowrap">
                        <a href="view-order.php?id=<?php echo $order['id']; ?>" class="p-2 hover:text-bronze transition-colors">
                            <i data-lucide="eye" class="w-4 h-4 inline"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recentOrders)): ?>
                <tr>
                    <td colspan="5" class="py-20 text-center text-neutral-400 text-[10px] font-bold uppercase tracking-widest italic">No recent orders found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card List (Hidden on Desktop) -->
    <div class="lg:hidden space-y-4">
        <?php foreach ($recentOrders as $order): ?>
        <div class="p-5 bg-neutral-50/50 border border-neutral-100 rounded-2xl space-y-4">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-[8px] font-bold uppercase tracking-widest text-neutral-400 mb-1">ID: <?php echo h($order['order_number']); ?></p>
                    <p class="text-sm font-bold text-charcoal font-playfair"><?php echo h($order['shipping_name']); ?></p>
                </div>
                <span class="px-2.5 py-1 text-[7px] font-black uppercase tracking-widest rounded-full border <?php 
                    echo match($order['status']) {
                        'completed' => 'bg-green-50 text-green-600 border-green-100',
                        'pending' => 'bg-orange-50 text-orange-600 border-orange-100',
                        'cancelled' => 'bg-red-50 text-red-600 border-red-100',
                        default => 'bg-neutral-50 text-neutral-600 border-neutral-100'
                    };
                ?>"><?php echo $order['status']; ?></span>
            </div>
            <div class="flex justify-between items-center pt-4 border-t border-white">
                <p class="text-sm font-bold text-bronze"><?php echo formatPrice($order['total_amount']); ?></p>
                <a href="view-order.php?id=<?php echo $order['id']; ?>" class="flex items-center gap-2 px-4 py-2 bg-[#CD7F32] text-white text-[8px] font-bold uppercase tracking-widest rounded-xl shadow-lg">
                    Manage
                    <i data-lucide="chevron-right" class="w-3 h-3"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($recentOrders)): ?>
            <p class="py-10 text-center text-neutral-400 text-[10px] font-bold uppercase tracking-widest">No recent activations.</p>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
renderAdminLayout($content, "Dashboard");
?>
