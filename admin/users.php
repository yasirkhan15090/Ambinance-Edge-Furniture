<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

$message = '';
$error = '';

// Handle User Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_user'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security verification failed. Please try again.";
    } else {
        $id = $_POST['id'] ?? 0;
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'customer';

    if (empty($name) || empty($email)) {
        $error = "Name and Email are required for registration.";
    } else {
        try {
            if ($id) {
                // Update existing user
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $hashed_password, $role, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $id]);
                }
                $message = "User #{$id} updated successfully.";
            } else {
                // Register new user
                if (empty($password)) {
                    $error = "Secure password required for new accounts.";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $email, $hashed_password, $role]);
                    $message = "User added successfully.";
                }
            }
        } catch (PDOException $e) {
            $error = "Vault Error: " . $e->getMessage();
        }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die("Security verification failed.");
    }
    $delete_id = $_POST['delete_id'] ?? 0;
    if ($delete_id != ($_SESSION['admin_id'] ?? 0)) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['admin_message'] = "User deleted successfully.";
    }
    redirect('users.php');
}

// Fetch Users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

ob_start();
?>
<div class="flex items-center justify-between mb-10">
    <p class="text-sm text-neutral-500 uppercase tracking-widest font-bold"><?php echo count($users); ?> Total Users</p>
    <button onclick="openUserModal()" class="flex items-center gap-2 px-6 py-3 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#CD7F32] transition-all shadow-xl rounded-none">
        <i data-lucide="user-plus" class="w-4 h-4"></i>
        Add New User
    </button>
</div>

<?php if ($message || isset($_SESSION['admin_message'])): ?>
    <div class="bg-green-50 text-green-600 p-6 text-[10px] font-bold uppercase tracking-widest mb-10 border-l-2 border-green-600">
        <?php 
            echo $message ?: $_SESSION['admin_message']; 
            unset($_SESSION['admin_message']); 
        ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-50 text-red-600 p-6 text-[10px] font-bold uppercase tracking-widest mb-10 border-l-2 border-red-600">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="bg-white shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 overflow-hidden">
    <!-- Desktop Table View -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b border-neutral-100 italic">
                    <th class="p-8 text-[10px] font-black uppercase tracking-widest text-neutral-400">User</th>
                    <th class="p-8 text-[10px] font-black uppercase tracking-widest text-neutral-400">Role</th>
                    <th class="p-8 text-[10px] font-black uppercase tracking-widest text-neutral-400">Date Joined</th>
                    <th class="p-8 text-right text-[10px] font-black uppercase tracking-widest text-neutral-400">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-50">
                <?php foreach ($users as $user): ?>
                <tr class="group hover:bg-neutral-50/50 transition-all">
                    <td class="p-8">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 bg-neutral-50 flex items-center justify-center text-[#CD7F32] border border-neutral-100 group-hover:scale-110 transition-transform">
                                <i data-lucide="shield-check" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <span class="block font-bold text-[#1A1A1A] text-sm uppercase tracking-tighter"><?php echo h($user['name'] ?: 'Noble Guest'); ?></span>
                                <span class="text-[9px] text-neutral-400 font-mono mt-0.5 block lowercase tracking-tight"><?php echo h($user['email']); ?></span>
                            </div>
                        </div>
                    </td>
                    <td class="p-8">
                        <span class="inline-flex px-3 py-1 text-[9px] font-black uppercase tracking-[0.2em] <?php 
                            echo match($user['role']) {
                                'admin' => 'bg-neutral-800 text-white',
                                'staff' => 'bg-[#CD7F32]/10 text-[#CD7F32]',
                                default => 'bg-neutral-100 text-neutral-400'
                            };
                        ?>">
                            <?php echo $user['role']; ?>
                        </span>
                    </td>
                    <td class="p-8 text-neutral-400 text-sm italic font-light tracking-tight">
                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                    </td>
                    <td class="p-8 text-right">
                        <div class="flex items-center justify-end gap-3 text-[10px] font-bold uppercase tracking-widest">
                            <?php 
                            // PRIVACY SECURITY: Unset sensitive data before encoding for JS
                            $safeUser = $user;
                            unset($safeUser['password']);
                            ?>
                            <button onclick='editUser(<?php echo json_encode($safeUser); ?>)' class="text-[#1A1A1A] hover:text-[#CD7F32] transition-colors flex items-center gap-2 group/btn">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5 group-hover/btn:translate-x-0.5 transition-transform"></i>
                                Edit
                            </button>
                            <?php if ($user['id'] != ($_SESSION['admin_id'] ?? 0)): ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Excise this user from the registry?')">
                                <?php csrfField(); ?>
                                <input type="hidden" name="delete_user" value="1">
                                <input type="hidden" name="delete_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="text-neutral-300 hover:text-red-500 transition-colors">Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card View -->
    <div class="lg:hidden divide-y divide-neutral-50">
        <?php foreach ($users as $user): ?>
        <div class="p-6 bg-white space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-neutral-50 flex items-center justify-center border border-neutral-100">
                        <i data-lucide="user" class="w-4 h-4 text-neutral-400"></i>
                    </div>
                    <div>
                        <h3 class="text-[11px] font-bold text-charcoal uppercase tracking-widest"><?php echo h($user['name'] ?: 'Noble Guest'); ?></h3>
                        <p class="text-[9px] text-neutral-400 font-mono lower-case"><?php echo h($user['email']); ?></p>
                    </div>
                </div>
                <span class="px-2 py-0.5 text-[7px] font-black uppercase tracking-widest rounded-none <?php 
                    echo match($user['role']) {
                        'admin' => 'bg-charcoal text-white',
                        'staff' => 'bg-bronze/10 text-bronze',
                        default => 'bg-neutral-50 text-neutral-400'
                    };
                ?>"><?php echo $user['role']; ?></span>
            </div>
            
            <div class="flex items-center justify-between pt-4 border-t border-neutral-50/50">
                <p class="text-[9px] text-neutral-300 italic">Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
                <div class="flex items-center gap-4">
                    <?php 
                    $safeUserMobile = $user;
                    unset($safeUserMobile['password']);
                    ?>
                    <button onclick='editUser(<?php echo json_encode($safeUserMobile); ?>)' class="flex items-center gap-1.5 text-[9px] font-bold uppercase tracking-widest text-charcoal">
                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                        Modify
                    </button>
                    <?php if ($user['id'] != ($_SESSION['admin_id'] ?? 0)): ?>
                    <form method="POST" class="inline">
                        <?php csrfField(); ?>
                        <input type="hidden" name="delete_user" value="1">
                        <input type="hidden" name="delete_id" value="<?php echo $user['id']; ?>">
                        <button type="submit" class="text-[9px] font-bold uppercase tracking-widest text-red-400/50 hover:text-red-500 transition-colors" onclick="return confirm('Delete?')">Delete</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($users)): ?>
        <div class="p-20 text-center text-neutral-400 text-sm font-medium italic">No customers identified.</div>
    <?php endif; ?>
</div>

<!-- Refine Modal -->
<div id="user-modal" class="fixed inset-0 bg-[#1A1A1A]/90 backdrop-blur-xl z-[1000] flex items-center justify-center p-6 hidden">
    <div class="bg-white w-full max-w-xl p-12 shadow-2xl relative border border-neutral-100">
        <button onclick="closeModal()" class="absolute top-8 right-8 text-neutral-400 hover:text-[#1A1A1A] transition-colors">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>
        
        <h3 id="modal-title" class="text-3xl font-playfair font-bold text-[#1A1A1A] mb-10 uppercase tracking-tighter">Add <span class="text-[#CD7F32]">User</span></h3>
        
        <form method="POST" class="space-y-10">
            <?php csrfField(); ?>
            <input type="hidden" name="id" id="edit-id" value="">
            
            <div class="space-y-2 border-b border-neutral-50 pb-2">
                <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400 ml-1">Full Name</label>
                <input type="text" name="name" id="edit-name" required placeholder="John Sterling" class="w-full py-2 px-1 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent border-none">
            </div>

            <div class="space-y-2 border-b border-neutral-50 pb-2">
                <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400 ml-1">Email</label>
                <input type="email" name="email" id="edit-email" required placeholder="customer@ambianceedge.com" class="w-full py-2 px-1 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent border-none lowercase">
            </div>

            <div class="space-y-2 border-b border-neutral-50 pb-2">
                <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400 ml-1" id="pass-label">Password</label>
                <input type="password" name="password" id="edit-password" placeholder="••••••••" class="w-full py-2 px-1 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent border-none">
                <p class="text-[8px] text-neutral-400 uppercase mt-2 italic font-bold tracking-widest hidden" id="pass-hint">Leave blank to keep existing password.</p>
            </div>

            <div class="space-y-2 border-b border-neutral-50 pb-2">
                <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400 ml-1">Role</label>
                <select name="role" id="edit-role" required class="w-full py-2 px-1 focus:outline-none focus:border-[#CD7F32] text-[10px] font-bold uppercase tracking-widest transition-colors bg-transparent border-none cursor-pointer">
                    <option value="customer">Customer</option>
                    <option value="staff">Staff (Guardian)</option>
                    <option value="admin">Admin (Archiviest)</option>
                </select>
            </div>

            <div class="pt-6 flex gap-6">
                <button type="submit" name="save_user" class="flex-1 py-5 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#CD7F32] transition-all duration-300 shadow-xl">Save User</button>
                <button type="button" onclick="closeModal()" class="px-8 text-[10px] font-bold uppercase tracking-widest text-neutral-400 hover:text-[#1A1A1A]">Discard</button>
            </div>
        </form>
    </div>
</div>

<script>
function openUserModal() {
    closeModal(); // Reset first
    document.getElementById('user-modal').classList.remove('hidden');
}

function editUser(user) {
    document.getElementById('modal-title').innerHTML = 'Edit <span class="text-[#CD7F32]">User</span>';
    document.getElementById('edit-id').value = user.id;
    document.getElementById('edit-name').value = user.name;
    document.getElementById('edit-email').value = user.email;
    document.getElementById('edit-role').value = user.role;
    document.getElementById('edit-password').required = false;
    document.getElementById('pass-label').innerText = 'New Security Passcode';
    document.getElementById('pass-hint').classList.remove('hidden');
    document.getElementById('user-modal').classList.remove('hidden');
    lucide.createIcons();
}

function closeModal() {
    document.getElementById('user-modal').classList.add('hidden');
    document.getElementById('edit-id').value = '';
    document.getElementById('edit-name').value = '';
    document.getElementById('edit-email').value = '';
    document.getElementById('edit-password').value = '';
    document.getElementById('edit-password').required = true;
    document.getElementById('pass-label').innerText = 'Security Passcode';
    document.getElementById('pass-hint').classList.add('hidden');
    document.getElementById('modal-title').innerHTML = 'Add <span class="text-[#CD7F32]">User</span>';
}
</script>
<?php
$content = ob_get_clean();
renderAdminLayout($content, "Users");
?>

