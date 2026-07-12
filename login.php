<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF Token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security check failed. Please try again.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $is_authenticated = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $is_authenticated = true;
            } elseif ($password === $user['password']) {
                // LEGACY: Auto-migrate plaintext to hash
                $is_authenticated = true;
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user['id']]);
            }
        }

        if ($is_authenticated) {
            // Shared session variables for all roles
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin' || $user['role'] === 'staff') {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
            }
            session_write_close();
            redirect('index.php');
        } else {
            $error = "Invalid credentials or account does not exist.";
        }
    }
}

$pageTitle = "Login | Ambiance Edge Furniture";
require_once 'includes/header.php';
?>

<div class="bg-cream min-h-screen flex items-center justify-center py-12 px-4 overflow-hidden relative">
    <!-- Background Decorative Elements -->
    <div class="absolute top-0 left-0 w-full h-full pointer-events-none opacity-20">
        <div class="absolute -top-24 -left-24 w-96 h-96 bg-bronze/10 rounded-full blur-[100px]"></div>
        <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-bronze/10 rounded-full blur-[100px]"></div>
    </div>

    <div class="max-w-md w-full relative z-10" data-aos="fade-up">
        <div class="text-center mb-12">
            <span class="text-bronze font-bold text-[10px] uppercase tracking-[0.6em] block mb-4">The Collection</span>
            <h1 class="text-4xl md:text-5xl font-playfair text-charcoal mb-4">Sign In</h1>
            <p class="text-charcoal/60 text-xs uppercase tracking-[0.2em]">Access your account</p>
        </div>

        <div class="bg-white p-12 shadow-luxury border border-charcoal/5 relative group">
            <div class="absolute inset-0 border border-bronze/0 group-hover:border-bronze/20 transition-all duration-700 pointer-events-none"></div>
            
            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 p-4 text-[10px] font-bold uppercase tracking-widest mb-8 border-l-2 border-red-600 animate-shake">
                    <?php echo h($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-8">
                <?php csrfField(); ?>
                
                <div class="space-y-2 group/input">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Email Address</label>
                    <div class="relative">
                        <input type="email" name="email" required class="input-premium" placeholder="your@email.com">
                        <i data-lucide="mail" class="absolute right-0 top-1/2 -translate-y-1/2 w-4 h-4 text-charcoal/10 group-focus-within/input:text-bronze transition-colors"></i>
                    </div>
                </div>
                
                <div class="space-y-2 group/input">
                    <div class="flex justify-between items-center">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Password</label>
                        <a href="forgot-password.php" class="text-[9px] font-bold uppercase tracking-widest text-bronze/60 hover:text-bronze transition-colors">Forgot?</a>
                    </div>
                    <div class="pw-wrap">
                        <input type="password" name="password" id="login-password" required class="input-premium" placeholder="••••••••">
                        <button type="button" class="pw-toggle" onclick="togglePassword('login-password', this)" aria-label="Toggle password visibility">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="hidden">
                    <input type="checkbox" name="remember" value="0">
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-charcoal text-white hover:bg-bronze transition-all duration-500 text-[10px] font-bold uppercase tracking-[0.4em] shadow-luxury hover:shadow-luxury-lg hover:-translate-y-0.5 active:translate-y-0">
                        Login
                    </button>
                </div>


            </form>

            <div class="mt-12 pt-8 border-t border-platinum-50 text-center">
                <p class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40">
                    New collector? <a href="register.php" class="text-bronze hover:text-charcoal transition-colors underline underline-offset-4 decoration-bronze/20 hover:decoration-bronze">Create Account</a>
                </p>
            </div>
            
        </div>
    </div>
</div>

<?php 
require_once 'includes/footer.php'; 
?>
