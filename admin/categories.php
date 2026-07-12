<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

$message = '';

// Handle Category Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_category'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = "Security verification failed. Please try again.";
    } else {
        $id = $_POST['id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $slug = slugify($name);
    $display_order = $_POST['display_order'] ?? 0;
    $image_url = $_POST['image_url'] ?? '';
    $video_url = $_POST['video_url'] ?? '';
    $model_3d_url = $_POST['model_3d_url'] ?? '';
    
    if ($id) {
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, display_order = ?, image_url = ?, video_url = ?, model_3d_url = ? WHERE id = ?");
        $stmt->execute([$name, $slug, $display_order, $image_url, $video_url, $model_3d_url, $id]);
        $message = "Category updated successfully.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, display_order, image_url, video_url, model_3d_url) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $slug, $display_order, $image_url, $video_url, $model_3d_url]);
        $message = "Category added successfully.";
    }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_category'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die("Security verification failed.");
    }
    $id = $_POST['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    redirect('categories.php');
}

// Fetch Data
$categories = $pdo->query("SELECT * FROM categories ORDER BY display_order ASC")->fetchAll();

ob_start();
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
    <!-- Categories Side -->
    <div class="lg:col-span-1">
        <div class="bg-white p-8 shadow-[0_10px_30px_rgba(0,0,0,0.02)] border border-neutral-100 sticky top-8">
            <h3 class="text-sm font-bold uppercase tracking-widest text-[#1A1A1A] mb-8 flex items-center gap-2">
                <i data-lucide="pen-tool" class="w-4 h-4 text-[#CD7F32]"></i>
                Manage Category
            </h3>
            
            <form method="POST" id="catForm" class="space-y-6">
                <?php csrfField(); ?>
                <input type="hidden" name="id" id="cat-id" value="">
                
                <div class="space-y-2">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Category Name</label>
                    <input type="text" name="name" id="cat-name" required placeholder="e.g. Living Room" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm uppercase font-bold tracking-widest">
                </div>
                
                <div class="space-y-2">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Display Order</label>
                    <input type="number" name="display_order" id="cat-order" value="0" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm font-mono">
                </div>

                <div class="space-y-4 pt-4 border-t border-neutral-50">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 block text-center">Category Image</label>
                    <div id="imgPreview" class="w-full h-40 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden mb-4 rounded-sm">
                        <i data-lucide="image" class="w-8 h-8 text-neutral-200"></i>
                    </div>
                    <div class="flex flex-col gap-2">
                        <input type="hidden" name="image_url" id="cat-image">
                        <label class="w-full py-4 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2">
                            <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                            Upload Image
                            <input type="file" accept="image/*,.svg,.webp,.avif" class="hidden" onchange="uploadAsset(this, 'cat-image', 'imgPreview')">
                        </label>
                    </div>
                </div>

                <div class="space-y-4 pt-4 border-t border-neutral-50">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 block text-center">Video Presentation</label>
                    <div id="videoPreview" class="w-full h-24 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden mb-2 rounded-sm">
                        <i data-lucide="play-circle" class="w-6 h-6 text-neutral-200"></i>
                    </div>
                    <input type="hidden" name="video_url" id="cat-video">
                    <label class="w-full py-3 bg-[#1A1A1A] text-white text-[9px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2">
                        <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                        Upload Video
                        <input type="file" class="hidden" onchange="uploadAsset(this, 'cat-video', 'videoPreview')">
                    </label>
                </div>

                <div class="space-y-4 pt-4 border-t border-neutral-50">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 block text-center">3D Model Asset</label>
                    <div id="modelPreview" class="w-full h-24 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden mb-2 rounded-sm">
                        <i data-lucide="box" class="w-6 h-6 text-neutral-200"></i>
                    </div>
                    <input type="hidden" name="model_3d_url" id="cat-model">
                    <label class="w-full py-3 bg-[#1A1A1A] text-white text-[9px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2">
                        <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                        Upload 3D Asset
                        <input type="file" class="hidden" onchange="uploadAsset(this, 'cat-model', 'modelPreview')">
                    </label>
                </div>

                <div class="pt-6 flex gap-4">
                    <button type="submit" name="save_category" class="flex-1 py-4 bg-[#CD7F32] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#1A1A1A] transition-all shadow-lg rounded-none">
                        Save Category
                    </button>
                    <button type="button" onclick="resetForm()" class="px-4 text-neutral-400 hover:text-red-500 transition-colors" title="Discard Form">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Registry Side -->
    <div class="lg:col-span-2">
        <?php if ($message): ?>
            <div class="bg-green-50 text-green-600 p-6 text-[10px] font-bold uppercase tracking-widest mb-8 border-l-2 border-green-600">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="bg-white shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100 overflow-hidden">
            <!-- Desktop Table View -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-neutral-100 italic">
                            <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Preview</th>
                            <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Name</th>
                            <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Order</th>
                            <th class="p-6 text-right text-[10px] font-black uppercase tracking-widest text-neutral-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-50">
                        <?php foreach ($categories as $cat): ?>
                        <tr class="group hover:bg-neutral-50/50 transition-all">
                            <td class="p-6 w-24">
                                <div class="w-16 h-16 bg-neutral-50 border border-neutral-100 overflow-hidden group-hover:scale-110 transition-transform duration-500">
                                    <?php if ($cat['image_url']): ?>
                                        <img src="../<?php echo h($cat['image_url']); ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-[8px] italic text-neutral-300 uppercase">Empty</div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="p-6">
                                <span class="block font-bold text-[#1A1A1A] text-sm uppercase"><?php echo h($cat['name']); ?></span>
                                <div class="flex gap-2 items-center mt-1">
                                    <?php if ($cat['video_url']): ?>
                                        <span class="text-[8px] bg-green-50 text-green-600 px-1.5 py-0.5 font-bold uppercase tracking-tighter">Video</span>
                                    <?php endif; ?>
                                    <?php if ($cat['model_3d_url']): ?>
                                        <span class="text-[8px] bg-blue-50 text-blue-600 px-1.5 py-0.5 font-bold uppercase tracking-tighter">3D</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="p-6">
                                <span class="text-[10px] font-mono font-bold text-neutral-300">#<?php echo str_pad($cat['display_order'], 2, '0', STR_PAD_LEFT); ?></span>
                            </td>
                            <td class="p-6 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <button onclick='editCat(<?php echo json_encode($cat); ?>)' class="p-2 text-neutral-400 hover:text-[#CD7F32] transition-colors">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this category?')">
                                        <?php csrfField(); ?>
                                        <input type="hidden" name="delete_category" value="1">
                                        <input type="hidden" name="delete_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="p-2 text-neutral-400 hover:text-red-600 transition-colors">
                                            <i data-lucide="archive" class="w-4 h-4"></i>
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
                <?php foreach ($categories as $cat): ?>
                <div class="p-5 flex items-center justify-between bg-white hover:bg-neutral-50 transition-all">
                    <div class="flex items-center gap-4 min-w-0">
                        <div class="w-14 h-14 bg-neutral-50 border border-neutral-100 flex-shrink-0 overflow-hidden">
                            <?php if ($cat['image_url']): ?>
                                <img src="../<?php echo h($cat['image_url']); ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-[7px] text-neutral-300">No Img</div>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-[11px] font-bold text-charcoal uppercase tracking-widest truncate"><?php echo h($cat['name']); ?></h3>
                            <div class="flex gap-2 mt-1">
                                <span class="text-[9px] text-neutral-400 font-mono">Order: #<?php echo $cat['display_order']; ?></span>
                                <?php if ($cat['video_url'] || $cat['model_3d_url']): ?>
                                    <div class="flex gap-1">
                                        <?php if ($cat['video_url']): ?><i data-lucide="play" class="w-2.5 h-2.5 text-green-500"></i><?php endif; ?>
                                        <?php if ($cat['model_3d_url']): ?><i data-lucide="box" class="w-2.5 h-2.5 text-blue-500"></i><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button onclick='editCat(<?php echo json_encode($cat); ?>)' class="p-2.5 bg-neutral-50 text-neutral-400 rounded-xl active:bg-bronze active:text-white transition-all">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                        </button>
                        <form method="POST" class="inline">
                            <?php csrfField(); ?>
                            <input type="hidden" name="delete_category" value="1">
                            <input type="hidden" name="delete_id" value="<?php echo $cat['id']; ?>">
                            <button type="submit" class="p-2.5 bg-neutral-50 text-neutral-400 rounded-xl active:bg-red-500 active:text-white transition-all" onclick="return confirm('Delete?')">
                                <i data-lucide="archive" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($categories)): ?>
                <div class="p-20 text-center text-neutral-400 text-sm font-medium italic">No categories found.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function editCat(cat) {
    document.getElementById('cat-id').value = cat.id;
    document.getElementById('cat-name').value = cat.name;
    document.getElementById('cat-order').value = cat.display_order;
    document.getElementById('cat-image').value = cat.image_url || '';
    if (cat.video_url) {
        document.getElementById('videoPreview').innerHTML = `<p class="text-[10px] font-mono text-bronze truncate px-4">${cat.video_url}</p>`;
    } else {
        document.getElementById('videoPreview').innerHTML = '<i data-lucide="play-circle" class="w-6 h-6 text-neutral-200"></i>';
    }

    if (cat.model_3d_url) {
        document.getElementById('modelPreview').innerHTML = `<p class="text-[10px] font-mono text-bronze truncate px-4">${cat.model_3d_url}</p>`;
    } else {
        document.getElementById('modelPreview').innerHTML = '<i data-lucide="box" class="w-6 h-6 text-neutral-200"></i>';
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('catForm').reset();
    document.getElementById('cat-id').value = '';
    document.getElementById('imgPreview').innerHTML = '<i data-lucide="image" class="w-8 h-8 text-neutral-200"></i>';
    document.getElementById('videoPreview').innerHTML = '<i data-lucide="play-circle" class="w-6 h-6 text-neutral-200"></i>';
    document.getElementById('modelPreview').innerHTML = '<i data-lucide="box" class="w-6 h-6 text-neutral-200"></i>';
    lucide.createIcons();
}

async function uploadAsset(input, targetId, previewId) {
    if (!input.files.length) return;
    const formData = new FormData();
    formData.append('file', input.files[0]);

    const preview = document.getElementById(previewId);
    preview.innerHTML = '<i data-lucide="loader-2" class="w-8 h-8 text-[#CD7F32] animate-spin"></i>';
    lucide.createIcons();

    try {
        const resp = await fetch('../api-upload.php', { method: 'POST', body: formData });
        const data = await resp.json();
        if (data.urls && data.urls.length > 0) {
            const url = data.urls[0];
            document.getElementById(targetId).value = url;
            preview.innerHTML = `<img src="../${url}" class="w-full h-full object-cover animate-fade-in">`;
        } else {
            preview.innerHTML = '<i data-lucide="alert-circle" class="w-8 h-8 text-red-500"></i>';
        }
    } catch (e) {
        Notification.error('Upload error. Please try again.');
        preview.innerHTML = '<i data-lucide="image" class="w-8 h-8 text-neutral-200"></i>';
    }
    lucide.createIcons();
}
</script>
<style>
@keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }
.animate-fade-in { animation: fade-in 0.5s ease-out; }
</style>
<?php
$content = ob_get_clean();
renderAdminLayout($content, "Categories");
?>
