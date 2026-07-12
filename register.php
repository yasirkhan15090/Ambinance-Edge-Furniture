<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid security token. Please try again.";
        logSecurityEvent("CSRF token validation failed on registration", ['ip' => $_SERVER['REMOTE_ADDR']]);
    } else {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $plain_password = trim($_POST['password'] ?? '');
        $confirm = trim($_POST['confirm'] ?? '');

        if (empty($plain_password)) {
            $error = "Password is required.";
        } elseif ($plain_password !== $confirm) {
            $error = "Passwords do not match. Please ensure no accidental spaces are included.";
        } else {
            $password = password_hash($plain_password, PASSWORD_DEFAULT);
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email already registered.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
                $stmt->execute([$name, $email, $password]);
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['role'] = 'customer';
                session_write_close();
                redirect('index.php');
            }
        }
    }
}

$pageTitle = "Register | Ambiance Edge Furniture";
require_once 'includes/header.php';
?>

<div class="bg-cream min-h-screen flex items-center justify-center py-12 px-4 overflow-hidden relative">
    <!-- Background Decorative Elements -->
    <div class="absolute top-0 left-0 w-full h-full pointer-events-none opacity-20">
        <div class="absolute -top-48 -right-48 w-[600px] h-[600px] bg-bronze/5 rounded-full blur-[120px]"></div>
    </div>

    <div class="max-w-md w-full relative z-10" data-aos="fade-up">
        <div class="text-center mb-12">
            <span class="text-bronze font-bold text-[10px] uppercase tracking-[0.6em] block mb-4">Create Account</span>
            <h1 class="text-4xl md:text-5xl font-playfair text-charcoal mb-4">Register</h1>
            <p class="text-charcoal/60 text-xs uppercase tracking-[0.2em]">Begin your legacy with us</p>
        </div>

        <div class="bg-white p-12 shadow-luxury border border-charcoal/5 relative group">
            <div class="absolute inset-0 border border-bronze/0 group-hover:border-bronze/20 transition-all duration-700 pointer-events-none"></div>

            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 p-4 text-[10px] font-bold uppercase tracking-widest mb-8 border-l-2 border-red-600">
                    <?php echo h($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <?php csrfField(); ?>
                <div class="space-y-2 group/input">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Full Name</label>
                    <div class="relative">
                        <input type="text" name="name" required class="input-premium" placeholder="John Doe">
                        <i data-lucide="user" class="absolute right-0 top-1/2 -translate-y-1/2 w-4 h-4 text-charcoal/10 group-focus-within/input:text-bronze transition-colors"></i>
                    </div>
                </div>

                <div class="space-y-2 group/input">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Email Address</label>
                    <div class="relative">
                        <input type="email" name="email" required class="input-premium" placeholder="your@email.com">
                        <i data-lucide="mail" class="absolute right-0 top-1/2 -translate-y-1/2 w-4 h-4 text-charcoal/10 group-focus-within/input:text-bronze transition-colors"></i>
                    </div>
                </div>

                <div class="space-y-2 group/input">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Password</label>
                    <div class="pw-wrap">
                        <input type="password" name="password" id="reg-password" required class="input-premium" placeholder="••••••••">
                        <button type="button" class="pw-toggle" onclick="togglePassword('reg-password', this)" aria-label="Toggle password visibility">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="space-y-2 group/input">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40 group-focus-within/input:text-bronze transition-colors">Confirm Password</label>
                    <div class="pw-wrap">
                        <input type="password" name="confirm" id="reg-confirm" required class="input-premium" placeholder="••••••••">
                        <button type="button" class="pw-toggle" onclick="togglePassword('reg-confirm', this)" aria-label="Toggle password visibility">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="pt-6">
                    <button type="submit" class="w-full py-5 bg-charcoal text-cream hover:bg-bronze transition-all duration-500 text-[10px] font-bold uppercase tracking-[0.4em] shadow-luxury hover:shadow-luxury-lg">
                        Register Now
                    </button>
                </div>
            </form>

            <div class="mt-12 pt-8 border-t border-platinum-50 text-center">
                <p class="text-[10px] font-bold uppercase tracking-widest text-charcoal/40">
                    Already a member? <a href="login.php" class="text-bronze hover:text-charcoal transition-colors underline underline-offset-4 decoration-bronze/20 hover:decoration-bronze">Sign In</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
