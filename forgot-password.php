<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security check failed. Please try again.";
    } else {
        $email = $_POST['email'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $token);
            $expiry = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            // Check if column exists, if not add it (Emergency Fix)
            try {
                $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?")->execute([$hashedToken, $expiry, $user['id']]);
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'reset_token') !== false) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) DEFAULT NULL, ADD COLUMN reset_expires DATETIME DEFAULT NULL");
                    $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?")->execute([$hashedToken, $expiry, $user['id']]);
                } else {
                    throw $e;
                }
            }

            // Construct reset link
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
            $resetLink = $protocol . $_SERVER['HTTP_HOST'] . "/reset-password.php?token=" . $token;
            
            // In a real staging environment, we'd log the link for testing
            error_log("Password reset link for " . $email . ": " . $resetLink);
            
            $message = "If an account exists for " . h($email) . ", a restoration link has been dispatched to your inbox.";
        } else {
            $message = "If an account exists for " . h($email) . ", a restoration link has been dispatched to your inbox.";
        }
    } catch (Exception $e) {
        $error = "System error during restoration process. Please try again later.";
        error_log("Forgot Password Error: " . $e->getMessage());
    }
    } // end else (CSRF passed)
}

$pageTitle = "Restore Credentials | Ambiance Edge Furniture";
require_once 'includes/header.php';
?>

<div class="bg-cream min-h-screen flex items-center justify-center py-24 px-4 overflow-hidden relative">
    <div class="absolute inset-0 pointer-events-none opacity-20">
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[800px] bg-bronze/5 rounded-full blur-[150px]"></div>
    </div>

    <div class="max-w-md w-full relative z-10" data-aos="fade-up">
        <div class="text-center mb-12">
            <span class="text-bronze font-bold text-[10px] uppercase tracking-[0.6em] block mb-4">Security Portal</span>
            <h1 class="text-4xl md:text-5xl font-playfair text-charcoal mb-4">Restore Access</h1>
            <p class="text-charcoal/60 text-xs uppercase tracking-[0.2em]">Recover your luxury credentials</p>
        </div>

        <div class="bg-white p-12 shadow-luxury border border-charcoal/5 relative group">
            <div class="absolute inset-0 border border-bronze/0 group-hover:border-bronze/20 transition-all duration-700 pointer-events-none"></div>

            <?php if ($message): ?>
                <div class="bg-bronze/[0.03] text-bronze p-8 text-[11px] font-bold uppercase tracking-widest mb-10 border-l-2 border-bronze leading-relaxed italic">
                    <?php echo h($message); ?>
                </div>
                <div class="text-center">
                    <a href="login.php" class="text-[10px] font-bold uppercase tracking-[0.4em] text-charcoal hover:text-bronze transition-colors">Return to Sanctuary</a>
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-10">
                    <?php csrfField(); ?>
                    <p class="text-[11px] text-neutral-400 leading-relaxed font-light text-center mb-8">
                        Enter the electronic mail associated with your membership to receive restoration instructions.
                    </p>

                    <div class="space-y-2 group/input">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Email Address</label>
                        <div class="relative">
                            <input type="email" name="email" required class="w-full bg-transparent border-b border-charcoal/10 py-4 focus:outline-none focus:border-bronze transition-colors text-sm font-light placeholder:customer@ambianceedge.com">
                            <i data-lucide="mail" class="absolute right-0 top-1/2 -translate-y-1/2 w-4 h-4 text-charcoal/10 group-focus-within/input:text-bronze transition-colors"></i>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full py-5 bg-charcoal text-cream hover:bg-bronze transition-all duration-500 text-[10px] font-bold uppercase tracking-[0.4em] shadow-luxury">
                            Dispatch Link
                        </button>
                    </div>
                </form>

                <div class="mt-12 pt-8 border-t border-platinum-50 text-center">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40">
                        Remembered your details? <a href="login.php" class="text-bronze hover:text-charcoal transition-colors underline underline-offset-4">Sign In</a>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
