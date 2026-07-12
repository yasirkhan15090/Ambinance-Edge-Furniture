<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if (empty($name) || empty($email)) {
        $error = "Name and email are required.";
    } else {
        // Verify CSRF token
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $error = "Security check failed. Please try again.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $address, $userId]);
                $message = "Profile updated successfully.";
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
            } catch (PDOException $e) {
                $error = "Error updating profile: " . $e->getMessage();
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security check failed. Please try again.";
    } else {
        $currentPassword = trim($_POST['current_password'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = "All password fields are required.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "New passwords do not match.";
        } else {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (password_verify($currentPassword, $user['password']) || $currentPassword === $user['password']) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $userId]);
                $message = "Password changed successfully.";
            } else {
                $error = "Current password is incorrect.";
            }
        }
    }
}

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Fetch user orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$pageTitle = "My Profile";
include 'includes/header.php';
?>

<div class="min-h-screen bg-cream py-20">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-4xl md:text-5xl font-playfair font-bold text-charcoal mb-12 uppercase tracking-tight">My Profile</h1>
        
        <?php if ($message): ?>
            <div class="bg-green-50 text-green-600 p-6 mb-8 border-l-4 border-green-600">
                <p class="text-sm font-bold uppercase tracking-widest"><?php echo h($message); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="bg-red-50 text-red-600 p-6 mb-8 border-l-4 border-red-600">
                <p class="text-sm font-bold uppercase tracking-widest"><?php echo h($error); ?></p>
            </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Profile Information -->
            <div class="lg:col-span-2 space-y-8">
                <div class="bg-white p-8 shadow-luxury">
                    <h2 class="text-2xl font-playfair font-bold text-charcoal mb-6 uppercase tracking-tight">Account Information</h2>
                    <form method="POST" class="space-y-6">
                        <?php csrfField(); ?>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-charcoal/60 mb-2">Full Name</label>
                            <input type="text" name="name" value="<?php echo h($user['name']); ?>" required class="w-full border-b-2 border-neutral-200 py-3 focus:outline-none focus:border-bronze text-sm transition-colors">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-charcoal/60 mb-2">Email Address</label>
                            <input type="email" name="email" value="<?php echo h($user['email']); ?>" required class="w-full border-b-2 border-neutral-200 py-3 focus:outline-none focus:border-bronze text-sm transition-colors">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-charcoal/60 mb-2">Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo h($user['phone'] ?? ''); ?>" class="w-full border-b-2 border-neutral-200 py-3 focus:outline-none focus:border-bronze text-sm transition-colors">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-charcoal/60 mb-2">Address</label>
                            <textarea name="address" rows="3" class="w-full border-b-2 border-neutral-200 py-3 focus:outline-none focus:border-bronze text-sm transition-colors"><?php echo h($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" name="update_profile" class="px-8 py-4 bg-charcoal text-cream hover:bg-bronze text-xs font-bold uppercase tracking-widest transition-all shadow-luxury">
                            Update Profile
                        </button>
                    </form>
                </div>
                
                <div class="bg-white p-8 shadow-luxury">
                    <h2 class="text-2xl font-playfair font-bold text-charcoal mb-6 uppercase tracking-tight">Change Password</h2>
                    <form method="POST" class="space-y-6">
                        <?php csrfField(); ?>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-charcoal/60 mb-2">Current Password</label>
                            <div class="pw-wrap">
                                <input type="password" name="current_password" id="cur-password" required class="w-full border-b-2 border-neutral-200 py-3 focus:outline-none focus:border-bronze text-sm transition-colors">
                                <button type="button" class="pw-toggle" onclick="togglePassword('cur-password', this)" aria-label="Toggle password visibility">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-charcoal/60 mb-2">New Password</label>
                            <div class="pw-wrap">
                                <input type="password" name="new_password" id="new-password" required class="w-full border-b-2 border-neutral-200 py-3 focus:outline-none focus:border-bronze text-sm transition-colors">
                                <button type="button" class="pw-toggle" onclick="togglePassword('new-password', this)" aria-label="Toggle password visibility">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-charcoal/60 mb-2">Confirm New Password</label>
                            <div class="pw-wrap">
                                <input type="password" name="confirm_password" id="conf-password" required class="w-full border-b-2 border-neutral-200 py-3 focus:outline-none focus:border-bronze text-sm transition-colors">
                                <button type="button" class="pw-toggle" onclick="togglePassword('conf-password', this)" aria-label="Toggle password visibility">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        
                        <button type="submit" name="change_password" class="px-8 py-4 bg-charcoal text-cream hover:bg-bronze text-xs font-bold uppercase tracking-widest transition-all shadow-luxury">
                            Change Password
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="lg:col-span-1">
                <div class="bg-white p-8 shadow-luxury">
                    <h2 class="text-2xl font-playfair font-bold text-charcoal mb-6 uppercase tracking-tight">Recent Orders</h2>
                    <?php if (count($orders) > 0): ?>
                        <div class="space-y-4">
                            <?php foreach ($orders as $order): ?>
                                <div class="border-b border-neutral-100 pb-4 last:border-0">
                                    <p class="font-bold text-sm text-charcoal uppercase tracking-tight"><?php echo h($order['order_number']); ?></p>
                                    <p class="text-xs text-charcoal/60 mt-1"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                    <p class="text-sm font-bold text-bronze mt-2"><?php echo formatPrice($order['total_amount']); ?></p>
                                    <span class="inline-block mt-2 px-3 py-1 bg-neutral-100 text-charcoal text-xs font-bold uppercase tracking-widest">
                                        <?php echo h($order['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="orders.php" class="block mt-6 text-center text-xs font-bold uppercase tracking-widest text-bronze hover:text-charcoal transition-colors">
                            View All Orders →
                        </a>
                    <?php else: ?>
                        <p class="text-sm text-charcoal/60">No orders yet.</p>
                        <a href="index.php" class="block mt-4 text-xs font-bold uppercase tracking-widest text-bronze hover:text-charcoal transition-colors">
                            Start Shopping →
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
