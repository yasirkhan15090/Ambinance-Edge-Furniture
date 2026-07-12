<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// In a real app, you'd verify a token from the URL
$token = $_GET['token'] ?? '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security verification failed. Please try again.";
    } else {
        $password = trim($_POST['password'] ?? '');
        $confirm = trim($_POST['confirm'] ?? '');
    
    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Membership credentials must be at least 8 characters.";
    } else {
        $hashedToken = hash('sha256', $token);
        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
        $stmt->execute([$hashedToken]);
        $user = $stmt->fetch();

        if ($user) {
            $newHashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            $stmt->execute([$newHashedPassword, $user['id']]);
            $success = true;
        } else {
            $error = "The restoration link is invalid or has expired.";
        }
    }
    }
}

$pageTitle = "Redefine Credentials | Ambiance Edge Furniture";
require_once 'includes/header.php';
?>

<div class="bg-cream min-h-screen flex items-center justify-center py-24 px-4 overflow-hidden relative">
    <div class="absolute inset-0 pointer-events-none opacity-20">
        <div class="absolute bottom-0 right-0 w-[600px] h-[600px] bg-bronze/5 rounded-full blur-[120px]"></div>
    </div>

    <div class="max-w-md w-full relative z-10" data-aos="fade-up">
        <div class="text-center mb-12">
            <span class="text-bronze font-bold text-[10px] uppercase tracking-[0.6em] block mb-4">Security Portal</span>
            <h1 class="text-4xl md:text-5xl font-playfair text-charcoal mb-4">Redefine Access</h1>
            <p class="text-charcoal/60 text-xs uppercase tracking-[0.2em]">Set your new luxury credentials</p>
        </div>

        <div class="bg-white p-12 shadow-luxury border border-charcoal/5 relative group">
            <div class="absolute inset-0 border border-bronze/0 group-hover:border-bronze/20 transition-all duration-700 pointer-events-none"></div>

            <?php if ($success): ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-8">
                        <i data-lucide="check" class="w-8 h-8 text-green-600"></i>
                    </div>
                    <h2 class="text-xl font-playfair text-charcoal mb-4">Credentials Redefined</h2>
                    <p class="text-[11px] text-neutral-400 uppercase tracking-widest mb-10 font-bold">Your new access keys have been secured.</p>
                    <a href="login.php" class="btn-premium px-10 py-4 inline-block bg-charcoal text-cream hover:bg-bronze transition-all text-[10px] font-bold uppercase tracking-widest">Sign In Now</a>
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-10">
                    <?php csrfField(); ?>
                    <?php if ($error): ?>
                        <div class="bg-red-50 text-red-600 p-4 text-[10px] font-bold uppercase tracking-widest border-l-2 border-red-600">
                            <?php echo h($error); ?>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-2 group/input">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">New Password</label>
                        <div class="relative">
                            <input type="password" name="password" required class="w-full bg-transparent border-b border-charcoal/10 py-4 focus:outline-none focus:border-bronze transition-colors text-sm font-light placeholder:••••••••">
                            <i data-lucide="lock" class="absolute right-0 top-1/2 -translate-y-1/2 w-4 h-4 text-charcoal/10 group-focus-within/input:text-bronze transition-colors"></i>
                        </div>
                    </div>

                    <div class="space-y-2 group/input">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Confirm New Password</label>
                        <div class="relative">
                            <input type="password" name="confirm" required class="w-full bg-transparent border-b border-charcoal/10 py-4 focus:outline-none focus:border-bronze transition-colors text-sm font-light placeholder:••••••••">
                            <i data-lucide="shield-check" class="absolute right-0 top-1/2 -translate-y-1/2 w-4 h-4 text-charcoal/10 group-focus-within/input:text-bronze transition-colors"></i>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full py-5 bg-charcoal text-cream hover:bg-bronze transition-all duration-500 text-[10px] font-bold uppercase tracking-[0.4em] shadow-luxury">
                            Update Credentials
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
