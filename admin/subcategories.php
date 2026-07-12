<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

$message = '';
$error = '';

// Handle Subcategory Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_subcategory'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security verification failed. Please try again.";
    } else {
        $id = $_POST['id'] ?? 0;
    $name = trim($_POST['name']);
    $category_id = $_POST['category_id'] ?? 0;
    $slug = slugify($name);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $image_url = trim($_POST['image_url']);
    $video_url = trim($_POST['video_url'] ?? '');
    $model_3d_url = trim($_POST['model_3d_url'] ?? '');

    if (empty($name) || !$category_id) {
        $error = "Name and Parent Category are required.";
    } else {
        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE subcategories SET name = ?, slug = ?, category_id = ?, is_active = ?, image_url = ?, video_url = ?, model_3d_url = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $category_id, $is_active, $image_url, $video_url, $model_3d_url, $id]);
                $message = "Subcategory updated successfully.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO subcategories (name, slug, category_id, is_active, image_url, video_url, model_3d_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $slug, $category_id, $is_active, $image_url, $video_url, $model_3d_url]);
                $message = "Subcategory added successfully.";
            }
        } catch (PDOException $e) {
            $error = "Error saving subcategory: " . $e->getMessage();
        }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_subcategory'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die("Security verification failed.");
    }
    $stmt = $pdo->prepare("DELETE FROM subcategories WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    redirect('subcategories.php?message=deleted');
}

// Fetch Data
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$subcategories = $pdo->query("SELECT s.*, c.name as category_name FROM subcategories s JOIN categories c ON s.category_id = c.id ORDER BY c.name ASC, s.name ASC")->fetchAll();

ob_start();
?>
<div class="flex items-center justify-between mb-10">
    <p class="text-sm text-neutral-500 uppercase tracking-widest font-bold"><?php echo count($subcategories); ?> Total Subcategories</p>
    <button onclick="openModal()" class="flex items-center gap-2 px-6 py-3 bg-[#CD7F32] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#1A1A1A] transition-all shadow-lg rounded-none">
        <i data-lucide="plus" class="w-4 h-4"></i>
        Add Subcategory
    </button>
</div>

<?php if ($message || isset($_GET['message'])): ?>
    <div class="bg-green-50 text-green-600 p-6 text-[10px] font-bold uppercase tracking-widest mb-10 border-l-2 border-green-600">
        <?php echo $message ?: ($_GET['message'] == 'deleted' ? 'Subcategory deleted successfully.' : ''); ?>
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
                    <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Parent Category</th>
                    <th class="p-6 text-[10px] font-black uppercase tracking-widest text-neutral-400">Status</th>
                    <th class="p-6 text-right text-[10px] font-black uppercase tracking-widest text-neutral-400">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-50">
                <?php foreach ($subcategories as $sub): ?>
                <tr class="group hover:bg-neutral-50/50 transition-all">
                    <td class="p-6 w-24">
                        <div class="w-16 h-16 bg-neutral-50 border border-neutral-100 overflow-hidden group-hover:scale-105 transition-transform duration-500">
                            <?php if ($sub['image_url']): ?>
                                <img src="../<?php echo h($sub['image_url']); ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-[8px] uppercase tracking-tighter text-neutral-400 italic">No Media</div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="p-6">
                        <span class="block font-bold text-[#1A1A1A] text-sm uppercase"><?php echo h($sub['name']); ?></span>
                        <div class="flex gap-2 items-center mt-1">
                            <span class="text-[10px] text-neutral-400 font-mono tracking-tighter"><?php echo h($sub['slug']); ?></span>
                            <?php if ($sub['video_url']): ?>
                                <i data-lucide="play" class="w-2.5 h-2.5 text-green-500"></i>
                            <?php endif; ?>
                            <?php if ($sub['model_3d_url']): ?>
                                <i data-lucide="box" class="w-2.5 h-2.5 text-blue-500"></i>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="p-6">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#CD7F32] bg-bronze/5 px-3 py-1"><?php echo h($sub['category_name']); ?></span>
                    </td>
                    <td class="p-6">
                        <?php if ($sub['is_active']): ?>
                            <span class="flex items-center gap-1.5 text-green-600 font-bold uppercase tracking-widest text-[9px]">
                                <div class="w-1.5 h-1.5 rounded-full bg-green-500"></div> Active
                            </span>
                        <?php else: ?>
                            <span class="flex items-center gap-1.5 text-neutral-300 font-bold uppercase tracking-widest text-[9px]">
                                <div class="w-1.5 h-1.5 rounded-full bg-neutral-300"></div> Hidden
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="p-6 text-right">
                        <div class="flex items-center justify-end gap-4">
                            <button onclick='editSub(<?php echo json_encode($sub); ?>)' class="p-2 text-neutral-400 hover:text-[#CD7F32] transition-colors">
                                <i data-lucide="settings-2" class="w-4 h-4"></i>
                            </button>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this subcategory?')">
                                <?php csrfField(); ?>
                                <input type="hidden" name="delete_subcategory" value="1">
                                <input type="hidden" name="delete_id" value="<?php echo $sub['id']; ?>">
                                <button type="submit" class="p-2 text-neutral-400 hover:text-red-600 transition-colors">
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
        <?php foreach ($subcategories as $sub): ?>
        <div class="p-5 flex items-center justify-between bg-white hover:bg-neutral-50 transition-all">
            <div class="flex items-center gap-4 min-w-0">
                <div class="w-14 h-14 bg-neutral-50 border border-neutral-100 flex-shrink-0 overflow-hidden">
                    <?php if ($sub['image_url']): ?>
                        <img src="../<?php echo h($sub['image_url']); ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-[7px] text-neutral-300 italic">Empty</div>
                    <?php endif; ?>
                </div>
                <div class="min-w-0">
                    <h3 class="text-[11px] font-bold text-charcoal uppercase tracking-widest truncate"><?php echo h($sub['name']); ?></h3>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="text-[9px] text-bronze font-bold uppercase tracking-tighter"><?php echo h($sub['category_name']); ?></span>
                        <div class="flex gap-1.5">
                            <?php if ($sub['video_url']): ?><i data-lucide="play" class="w-2.5 h-2.5 text-green-500"></i><?php endif; ?>
                            <?php if ($sub['model_3d_url']): ?><i data-lucide="box" class="w-2.5 h-2.5 text-blue-500"></i><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex gap-2">
                <button onclick='editSub(<?php echo json_encode($sub); ?>)' class="p-2.5 bg-neutral-50 text-neutral-400 rounded-xl">
                    <i data-lucide="settings-2" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($subcategories)): ?>
        <div class="p-20 text-center text-neutral-400 text-sm font-medium italic">The sub-registry is empty. Deepen the world.</div>
    <?php endif; ?>
</div>

<!-- Next-Mirror Modal -->
<div id="sub-modal" class="fixed inset-0 bg-[#1A1A1A]/80 backdrop-blur-sm z-[1000] flex items-center justify-center hidden opacity-0 transition-opacity duration-300 p-4">
    <div class="bg-white w-full max-w-2xl max-h-[90vh] overflow-y-auto mx-4 p-12 shadow-[0_30px_60px_rgba(0,0,0,0.5)] border border-neutral-100 relative translate-y-4 transition-transform duration-300">
        <button onclick="closeModal()" class="absolute top-8 right-8 text-neutral-400 hover:text-[#1A1A1A] transition-colors z-10">
            <i data-lucide="x" class="w-6 h-6"></i>
        </button>
        
        <h3 id="modal-title" class="text-3xl font-playfair font-bold text-[#1A1A1A] mb-10 uppercase tracking-tight">New Subcategory</h3>
        
        <form method="POST" class="space-y-8">
            <?php csrfField(); ?>
            <input type="hidden" name="id" id="edit-id" value="">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="md:col-span-2 space-y-2">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Subcategory Name</label>
                    <input type="text" name="name" id="edit-name" required placeholder="e.g. Victorian Statues" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] text-sm transition-colors uppercase font-bold tracking-widest">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Parent Category</label>
                    <select name="category_id" id="edit-category" required class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] text-sm bg-white cursor-pointer uppercase tracking-widest font-bold text-[10px]">
                        <option value="">Select Parent</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo h($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-center gap-4 pt-6">
                    <label class="flex items-center gap-3 cursor-pointer group">
                        <input type="checkbox" name="is_active" id="edit-active" checked class="w-5 h-5 accent-[#CD7F32]">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 group-hover:text-[#1A1A1A] transition-colors">Publicly Active</span>
                    </label>
                </div>

                <!-- Advanced Media for Sub-collection -->
                <div class="md:col-span-2 space-y-4 border-t border-neutral-50 pt-6">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 block text-center">Subcategory Image</label>
                    <div class="flex items-center gap-6">
                        <div id="imgPreview" class="w-24 h-24 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden">
                            <i data-lucide="image" class="w-6 h-6 text-neutral-200"></i>
                        </div>
                        <div class="flex-1 space-y-3">
                            <div class="flex flex-col gap-2">
                                <input type="hidden" name="image_url" id="edit-image">
                                <label class="w-full py-4 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2">
                                    <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                                    Upload Image
                                    <input type="file" class="hidden" onchange="uploadAsset(this, 'edit-image', 'imgPreview')">
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Video URL</label>
                    <input type="text" name="video_url" id="edit-video" placeholder="Video path..." class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono">
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">3D Model URL</label>
                    <input type="text" name="model_3d_url" id="edit-model" placeholder="3D model path..." class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono">
                </div>
            </div>

            <div class="pt-8 flex gap-4">
                <button type="submit" name="save_subcategory" class="flex-1 py-5 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#CD7F32] transition-all shadow-xl rounded-none flex items-center justify-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    Save Subcategory
                </button>
                <button type="button" onclick="closeModal()" class="flex-1 text-[10px] font-bold uppercase tracking-widest text-neutral-400 hover:text-[#1A1A1A] transition-colors">Discard</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    const modal = document.getElementById('sub-modal');
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('opacity-0');
        modal.children[0].classList.remove('translate-y-4');
    }, 10);
}

function closeModal() {
    const modal = document.getElementById('sub-modal');
    modal.classList.add('opacity-0');
    modal.children[0].classList.add('translate-y-4');
    setTimeout(() => {
        modal.classList.add('hidden');
        resetForm();
    }, 300);
}

function editSub(sub) {
    document.getElementById('modal-title').innerText = 'Edit Subcategory';
    document.getElementById('edit-id').value = sub.id;
    document.getElementById('edit-name').value = sub.name;
    document.getElementById('edit-category').value = sub.category_id;
    document.getElementById('edit-image').value = sub.image_url || '';
    document.getElementById('edit-active').checked = sub.is_active == 1;
    document.getElementById('edit-video').value = sub.video_url || '';
    document.getElementById('edit-model').value = sub.model_3d_url || '';

    if (sub.image_url) {
        document.getElementById('imgPreview').innerHTML = `<img src="../${sub.image_url}" class="w-full h-full object-cover">`;
    } else {
        document.getElementById('imgPreview').innerHTML = '<i data-lucide="image" class="w-6 h-6 text-neutral-200"></i>';
    }
    
    openModal();
    lucide.createIcons();
}

function resetForm() {
    document.getElementById('edit-id').value = '';
    document.getElementById('edit-name').value = '';
    document.getElementById('edit-category').value = '';
    document.getElementById('edit-image').value = '';
    document.getElementById('edit-video').value = '';
    document.getElementById('edit-model').value = '';
    document.getElementById('imgPreview').innerHTML = '<i data-lucide="image" class="w-6 h-6 text-neutral-200"></i>';
    document.getElementById('modal-title').innerText = 'New Subcategory';
    lucide.createIcons();
}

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
            preview.innerHTML = `<img src="../${url}" class="w-full h-full object-cover animate-fade-in">`;
        } else {
            preview.innerHTML = '<i data-lucide="alert-circle" class="w-6 h-6 text-red-500"></i>';
        }
    } catch (e) {
        Notification.error('Upload error. Please check connection.');
        preview.innerHTML = '<i data-lucide="image" class="w-6 h-6 text-neutral-200"></i>';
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
renderAdminLayout($content, "Subcategories");
?>
