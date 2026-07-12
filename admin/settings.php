<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['admin_message'] = "Security verification failed. Please try again.";
    } else {
        foreach ($_POST['settings'] as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
            $stmt->execute([$key, $value, $value]);
        }
        $_SESSION['admin_message'] = "Settings updated successfully.";
    }
    redirect('settings.php');
}

// Fetch all settings
$stmt = $pdo->query("SELECT `key`, `value` FROM settings");
$currentSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Defaults if not set
$defaults = [
    'site_name' => 'Ambiance Edge Furniture',
    'site_logo' => '',
    'site_description' => 'Curating the world\'s finest furniture for the discerning homeowner.',
    'whatsapp_number' => '923000000000',
    'contact_email' => 'hello@ambianceedge.com',
    'contact_phone' => '+1 (800) 123-4567',
    'contact_address' => '123 Luxury Lane, Design District',
    'footer_text' => '© 2026 Ambiance Edge Furniture. Artisanal Excellence.',
    'currency_code' => 'EUR',
    'instagram_url' => '#',
    'facebook_url' => '#'
];

$settings = array_merge($defaults, $currentSettings);

ob_start();
?>
<div class="mb-10 flex items-center justify-between">
    <p class="text-sm text-neutral-500 uppercase tracking-widest font-bold">General Settings</p>
</div>

<?php if (isset($_SESSION['admin_message'])): ?>
    <div class="bg-green-50 text-green-600 p-6 text-[10px] font-bold uppercase tracking-widest mb-10 border-l-2 border-green-600">
        <?php echo h($_SESSION['admin_message']); unset($_SESSION['admin_message']); ?>
    </div>
<?php endif; ?>

<form method="POST" class="space-y-12">
    <?php csrfField(); ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
        
        <!-- Branding Section -->
        <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 group hover:border-[#CD7F32]/20 transition-all">
            <div class="flex items-center gap-4 mb-10 border-b border-neutral-50 pb-6">
                <i data-lucide="layout" class="w-5 h-5 text-[#CD7F32]"></i>
                <h3 class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Branding</h3>
            </div>
            
            <div class="space-y-8">
                <div class="space-y-2">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Site Name</label>
                    <input type="text" name="settings[site_name]" value="<?php echo h($settings['site_name']); ?>" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent">
                </div>

                <div class="space-y-4">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Site Logo</label>
                    <div id="imgPreview" class="w-32 h-16 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden mb-2 rounded-sm">
                        <?php if ($settings['site_logo']): ?>
                            <img src="../<?php echo h($settings['site_logo']); ?>" class="w-full h-full object-contain">
                        <?php else: ?>
                            <i data-lucide="image" class="w-6 h-6 text-neutral-200"></i>
                        <?php endif; ?>
                    </div>
                    <div class="flex gap-2">
                        <input type="hidden" name="settings[site_logo]" id="site-logo-input" value="<?php echo h($settings['site_logo']); ?>">
                        <label class="w-full py-3 bg-[#1A1A1A] text-white text-[9px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2 shadow-sm">
                            <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                            Upload Logo
                            <input type="file" accept="image/*,.svg,.webp,.avif" class="hidden" onchange="uploadAsset(this, 'site-logo-input', 'imgPreview')">
                        </label>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Site Description</label>
                    <textarea name="settings[site_description]" rows="3" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent resize-none leading-relaxed"><?php echo h($settings['site_description']); ?></textarea>
                </div>
            </div>
        </div>

        <!-- Custom Assets Section -->
        <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 group hover:border-[#CD7F32]/20 transition-all">
            <div class="flex items-center gap-4 mb-10 border-b border-neutral-50 pb-6">
                <i data-lucide="image-plus" class="w-5 h-5 text-[#CD7F32]"></i>
                <h3 class="text-[10px] font-bold uppercase tracking_widest text-neutral-400">Page Headers</h3>
            </div>
            
            <div class="space-y-8">
                <div class="space-y-4">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Shop Collection Hero</label>
                    <div id="shopHeroPreview" class="w-full h-32 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden mb-2 rounded-sm">
                        <?php if (isset($settings['shop_hero_image']) && $settings['shop_hero_image']): ?>
                            <img src="../<?php echo h($settings['shop_hero_image']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <i data-lucide="image" class="w-8 h-8 text-neutral-200"></i>
                        <?php endif; ?>
                    </div>
                    <div class="flex gap-2">
                        <input type="hidden" name="settings[shop_hero_image]" id="shop-hero-input" value="<?php echo h($settings['shop_hero_image'] ?? ''); ?>">
                        <label class="w-full py-3 bg-[#1A1A1A] text-white text-[9px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2 shadow-sm">
                            <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                            Upload Hero Image
                            <input type="file" accept="image/*,.svg,.webp,.avif" class="hidden" onchange="uploadAsset(this, 'shop-hero-input', 'shopHeroPreview')">
                        </label>
                    </div>
                    <p class="text-[8px] text-neutral-400 uppercase tracking-widest">Recommended: 1920x600px+</p>
                </div>
            </div>
        </div>

        <!-- Contact & Support -->
        <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 group hover:border-[#CD7F32]/20 transition-all">
            <div class="flex items-center gap-4 mb-10 border-b border-neutral-50 pb-6">
                <i data-lucide="mail" class="w-5 h-5 text-[#CD7F32]"></i>
                <h3 class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Contact Information</h3>
            </div>
            
            <div class="space-y-8">
                <div class="grid grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Email Address</label>
                        <input type="email" name="settings[contact_email]" value="<?php echo h($settings['contact_email']); ?>" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Phone</label>
                        <input type="text" name="settings[contact_phone]" value="<?php echo h($settings['contact_phone']); ?>" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent">
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">WhatsApp Number</label>
                    <input type="text" name="settings[whatsapp_number]" value="<?php echo h($settings['whatsapp_number']); ?>" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent">
                </div>

                <div class="space-y-2">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Address</label>
                    <textarea name="settings[contact_address]" rows="2" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent resize-none leading-relaxed"><?php echo h($settings['contact_address']); ?></textarea>
                </div>
            </div>
        </div>

        <!-- Regional & Assets -->
        <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 group hover:border-[#CD7F32]/20 transition-all">
            <div class="flex items-center gap-4 mb-10 border-b border-neutral-50 pb-6">
                <i data-lucide="globe" class="w-5 h-5 text-[#CD7F32]"></i>
                <h3 class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Localization</h3>
            </div>
            
            <div class="space-y-8">
                <div class="space-y-2">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Currency</label>
                    <select name="settings[currency_code]" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent cursor-pointer">
                        <option value="USD" <?php echo $settings['currency_code'] == 'USD' ? 'selected' : ''; ?>>USD ($) | US Dollar</option>
                        <option value="EUR" <?php echo $settings['currency_code'] == 'EUR' ? 'selected' : ''; ?>>EUR (€) | Euro</option>
                        <option value="GBP" <?php echo $settings['currency_code'] == 'GBP' ? 'selected' : ''; ?>>GBP (£) | British Pound</option>
                        <option value="AED" <?php echo $settings['currency_code'] == 'AED' ? 'selected' : ''; ?>>AED (د.إ) | UAE Dirham</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-8">
                    <div class="space-y-2">
                        <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Instagram Handle</label>
                        <input type="text" name="settings[instagram_url]" value="<?php echo h($settings['instagram_url']); ?>" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Facebook Page</label>
                        <input type="text" name="settings[facebook_url]" value="<?php echo h($settings['facebook_url']); ?>" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent">
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer & Persistence -->
        <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 group hover:border-[#CD7F32]/20 transition-all flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-4 mb-10 border-b border-neutral-50 pb-6">
                    <i data-lucide="layout-template" class="w-5 h-5 text-[#CD7F32]"></i>
                    <h3 class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Frontend Appearance</h3>
                </div>
                
                <div class="space-y-2">
                    <label class="text-[9px] font-black uppercase tracking-widest text-neutral-400">Footer Text (Copyright)</label>
                    <input type="text" name="settings[footer_text]" value="<?php echo h($settings['footer_text']); ?>" class="w-full border-b border-neutral-100 py-3 focus:outline-none focus:border-[#CD7F32] text-sm font-medium transition-colors bg-transparent uppercase tracking-wider">
                </div>
            </div>

            <div class="mt-12">
                <button type="submit" name="save_settings" class="w-full py-5 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#CD7F32] transition-all duration-300 shadow-xl flex items-center justify-center gap-3">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    Save Settings
                </button>
            </div>
        </div>
    </div>
</form>
<?php
$content = ob_get_clean();
renderAdminLayout($content, "Settings");
?>
<script>
async function uploadAsset(input, targetId, previewId) {
    if (!input.files.length) return;
    const formData = new FormData();
    formData.append('file', input.files[0]);

    const preview = document.getElementById(previewId);
    preview.innerHTML = '<i data-lucide="loader-2" class="w-6 h-6 text-[#CD7F32] animate-spin"></i>';
    lucide.createIcons();

    try {
        const resp = await fetch('../api-upload.php', { method: 'POST', body: formData });
        const data = await resp.json();
        if (data.urls && data.urls.length > 0) {
            const url = data.urls[0];
            document.getElementById(targetId).value = url;
            preview.innerHTML = `<img src="../${url}" class="w-full h-full object-contain animate-fade-in">`;
        } else {
            preview.innerHTML = '<i data-lucide="alert-circle" class="w-6 h-6 text-red-500"></i>';
        }
    } catch (e) {
        Notification.error('Upload error. Please try again.');
        preview.innerHTML = '<i data-lucide="image" class="w-6 h-6 text-neutral-200"></i>';
    }
    lucide.createIcons();
}
</script>
<style>
@keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }
.animate-fade-in { animation: fade-in 0.5s ease-out; }
</style>

