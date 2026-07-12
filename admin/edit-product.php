<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once 'includes/layout_shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth_check.php';

$id = $_GET['id'] ?? 0;
$product = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

// Fetch categories and subcategories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$subcategories = $pdo->query("SELECT s.*, c.name as category_name FROM subcategories s JOIN categories c ON s.category_id = c.id ORDER BY c.name ASC, s.name ASC")->fetchAll();

// Fetch sizes if editing
$sizes = [];
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ?");
    $stmt->execute([$id]);
    $sizes = $stmt->fetchAll();
}

ob_start();
?>
<form action="save-product.php" method="POST" id="productForm" class="space-y-12 pb-20">
    <?php csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    
    <div class="flex flex-col lg:flex-row gap-12">
        <!-- Main Content -->
        <div class="flex-1 space-y-12">
            <!-- Basic Identity -->
            <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100">
                <h3 class="text-sm font-bold uppercase tracking-widest text-[#1A1A1A] mb-10 border-b border-neutral-50 pb-6 flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-[#CD7F32]"></i>
                    Basic Information
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="md:col-span-2 space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Product Name</label>
                        <input type="text" name="name" required value="<?php echo h($product['name'] ?? ''); ?>" oninput="generateIdentity(this.value)" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-lg font-bold font-playfair uppercase" placeholder="e.g. Imperial Velvet Sofa">
                    </div>
                    
                    <div class="space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">SKU</label>
                        <input type="text" name="sku" id="skuField" required value="<?php echo h($product['sku'] ?? ''); ?>" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm font-mono" placeholder="AE-2026-INV-001">
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Slug</label>
                        <input type="text" name="slug" id="slugField" required value="<?php echo h($product['slug'] ?? ''); ?>" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm" placeholder="imperial-velvet-sofa">
                    </div>

                    <div class="md:col-span-2 space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Short Description</label>
                        <input type="text" name="short_description" value="<?php echo h($product['short_description'] ?? ''); ?>" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm italic" placeholder="A brief essence of this premium piece...">
                    </div>

                    <div class="md:col-span-2 space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Detailed Description</label>
                        <textarea name="description" rows="8" class="w-full border border-neutral-100 p-6 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm leading-relaxed bg-[#FBFBFB]"><?php echo h($product['description'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Core Attributes & Technical Specs -->
            <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100">
                <h3 class="text-sm font-bold uppercase tracking-widest text-[#1A1A1A] mb-10 border-b border-neutral-50 pb-6 flex items-center gap-2">
                    <i data-lucide="settings-2" class="w-4 h-4 text-[#CD7F32]"></i>
                    Core Attributes
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
                    <div class="space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Primary Material</label>
                        <input type="text" name="material" value="<?php echo h($product['material'] ?? ''); ?>" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm" placeholder="e.g. Solid Oak, Velvet">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Standard Scale (Dimensions)</label>
                        <input type="text" name="dimensions" value="<?php echo h($product['dimensions'] ?? ''); ?>" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm" placeholder="e.g. 240cm x 110cm x 75cm">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Net Mass (Weight in kg)</label>
                        <input type="text" name="weight" value="<?php echo h($product['weight'] ?? ''); ?>" class="w-full border-b border-neutral-200 py-3 focus:outline-none focus:border-[#CD7F32] transition-colors text-sm" placeholder="e.g. 45">
                    </div>
                </div>

                <div class="space-y-6 pt-10 border-t border-neutral-50">
                    <div class="flex justify-between items-center mb-6">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Extended Specifications</label>
                        <button type="button" onclick="addSpecRow()" class="text-[9px] font-bold uppercase tracking-widest text-[#CD7F32] hover:underline">Add Metric</button>
                    </div>
                    
                    <div id="specContainer" class="space-y-4">
                        <?php 
                        $specs = json_decode($product['specifications'] ?? '[]', true);
                        if (empty($specs)): ?>
                            <div class="spec-row grid grid-cols-2 gap-4 animate-fade-in">
                                <input type="text" name="spec_key[]" class="border-b border-neutral-100 py-2 text-[10px] font-bold uppercase tracking-widest outline-none focus:border-bronze" placeholder="Attribute (e.g. Finish)">
                                <div class="flex gap-3">
                                    <input type="text" name="spec_value[]" class="flex-1 border-b border-neutral-100 py-2 text-xs outline-none focus:border-bronze" placeholder="Value (e.g. Hand-rubbed Oil)">
                                    <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-neutral-300 hover:text-red-600 transition-colors"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($specs as $key => $val): ?>
                                <div class="spec-row grid grid-cols-2 gap-4 animate-fade-in">
                                    <input type="text" name="spec_key[]" value="<?php echo h($key); ?>" class="border-b border-neutral-100 py-2 text-[10px] font-bold uppercase tracking-widest outline-none focus:border-bronze" placeholder="Attribute">
                                    <div class="flex gap-3">
                                        <input type="text" name="spec_value[]" value="<?php echo h($val); ?>" class="flex-1 border-b border-neutral-100 py-2 text-xs outline-none focus:border-bronze" placeholder="Value">
                                        <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-neutral-300 hover:text-red-600 transition-colors"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Advanced Media Suite -->
            <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100">
                <h3 class="text-sm font-bold uppercase tracking-widest text-[#1A1A1A] mb-10 border-b border-neutral-50 pb-6 flex items-center gap-2">
                    <i data-lucide="camera" class="w-4 h-4 text-[#CD7F32]"></i>
                    Media
                </h3>

                <div class="space-y-12">
                    <!-- Gallery Upload -->
                    <div class="space-y-4">
                        <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 block">Image Gallery</label>
                        <div id="imageGallery" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                            <!-- Previews go here -->
                            <?php 
                            $galleryItems = json_decode($product['images'] ?? '[]', true);
                            foreach ($galleryItems as $idx => $imgUrl): ?>
                                <div class="relative group aspect-square bg-neutral-50 border border-neutral-100 overflow-hidden">
                                    <img src="../<?php echo h($imgUrl); ?>" class="w-full h-full object-cover">
                                    <button type="button" onclick="this.parentElement.remove()" class="absolute top-2 right-2 p-1.5 bg-red-600 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                                        <i data-lucide="trash-2" class="w-3 h-3"></i>
                                    </button>
                                    <input type="hidden" name="gallery_images[]" value="<?php echo h($imgUrl); ?>">
                                </div>
                            <?php endforeach; ?>
                            
                            <label class="border-2 border-dashed border-neutral-200 aspect-square flex flex-col items-center justify-center cursor-pointer hover:border-[#CD7F32] hover:bg-neutral-50 transition-all group">
                                <i data-lucide="plus" class="w-6 h-6 text-neutral-300 group-hover:text-[#CD7F32] mb-2"></i>
                                <span class="text-[8px] font-bold uppercase tracking-widest text-neutral-400 group-hover:text-[#1A1A1A]">Upload Image</span>
                                <input type="file" multiple accept="image/*,.svg,.webp,.avif" class="hidden" onchange="handleAssetUpload(this, 'gallery')">
                            </label>
                        </div>
                    </div>

                    <!-- Video & 3D -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-10 border-t border-neutral-50 pt-10">
                        <div class="space-y-4">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 block">Video URL</label>
                            <div id="videoPreview" class="w-full h-24 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden mb-2 rounded-sm">
                                <?php if (!empty($product['video_url'])): ?>
                                    <p class="text-[9px] font-mono text-bronze truncate px-4"><?php echo h($product['video_url']); ?></p>
                                <?php else: ?>
                                    <i data-lucide="play-circle" class="w-6 h-6 text-neutral-200"></i>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="video_url" id="product-video-input" value="<?php echo h($product['video_url'] ?? ''); ?>">
                            <label class="w-full py-3 bg-[#1A1A1A] text-white text-[9px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2">
                                <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                Upload Video
                                <input type="file" class="hidden" onchange="handleAssetUpload(this, 'product-video-input', 'videoPreview')">
                            </label>
                            <p class="text-[8px] text-neutral-400 uppercase tracking-widest italic">Supports mp4, webm, and other formats.</p>
                        </div>
                        <div class="space-y-4">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 block">3D Model URL</label>
                            <div id="modelPreview" class="w-full h-24 bg-neutral-50 border border-neutral-100 flex items-center justify-center overflow-hidden mb-2 rounded-sm">
                                <?php if (!empty($product['model_3d_url'])): ?>
                                    <p class="text-[9px] font-mono text-bronze truncate px-4"><?php echo h($product['model_3d_url']); ?></p>
                                <?php else: ?>
                                    <i data-lucide="box" class="w-6 h-6 text-neutral-200"></i>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="model_3d_url" id="product-model-input" value="<?php echo h($product['model_3d_url'] ?? ''); ?>">
                            <label class="w-full py-3 bg-[#1A1A1A] text-white text-[9px] font-bold uppercase tracking-widest cursor-pointer hover:bg-[#CD7F32] transition-all text-center flex items-center justify-center gap-2">
                                <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                Upload 3D Asset
                                <input type="file" class="hidden" onchange="handleAssetUpload(this, 'product-model-input', 'modelPreview')">
                            </label>
                            <p class="text-[8px] text-neutral-400 uppercase tracking-widest italic">Upload GLB/OBJ files for 3D viewing.</p>
                        </div>
                    </div>
            <!-- Colors & Finishes -->
            <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100">
                <h3 class="text-sm font-bold uppercase tracking-widest text-[#1A1A1A] mb-10 border-b border-neutral-50 pb-6 flex items-center gap-2">
                    <i data-lucide="palette" class="w-4 h-4 text-[#CD7F32]"></i>
                    Colors & Finishes
                </h3>
                
                <div id="colorContainer" class="flex flex-wrap gap-4 mb-8">
                    <?php 
                    $colors = json_decode($product['colors'] ?? '[]', true);
                    foreach ($colors as $color): ?>
                        <div class="relative group">
                            <div class="w-12 h-12 rounded-full border-2 border-neutral-100 shadow-sm" style="background-color: <?php echo h($color); ?>;"></div>
                            <input type="hidden" name="colors[]" value="<?php echo h($color); ?>">
                            <button type="button" onclick="this.parentElement.remove()" class="absolute -top-1 -right-1 w-5 h-5 bg-red-600 text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                <i data-lucide="x" class="w-3 h-3"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center gap-4">
                    <input type="color" id="colorPicker" class="w-12 h-12 border-0 p-0 cursor-pointer bg-transparent rounded-full overflow-hidden">
                    <button type="button" onclick="addColor()" class="text-[10px] font-bold uppercase tracking-widest text-[#CD7F32] border border-[#CD7F32]/20 px-6 py-3 hover:bg-[#CD7F32] hover:text-white transition-all">
                        Add Color
                    </button>
                </div>
            </div>

            <!-- Variations -->
            <div class="bg-white p-10 shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-neutral-100">
                <h3 class="text-sm font-bold uppercase tracking-widest text-[#1A1A1A] mb-10 border-b border-neutral-50 pb-6 flex items-center gap-2">
                    <i data-lucide="layers" class="w-4 h-4 text-[#CD7F32]"></i>
                    Product Sizes
                </h3>

                <div id="sizeContainer" class="space-y-6">
                    <?php if (empty($sizes)): ?>
                        <div class="variation-row grid grid-cols-4 gap-6 items-end border-b border-neutral-50 pb-8 last:border-0 relative group">
                            <div class="col-span-1 space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Variant Name</label>
                                <input type="text" name="size_name[]" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs" placeholder="e.g. Medium">
                            </div>
                            <div class="col-span-1 space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Price Adjustment</label>
                                <input type="number" step="0.01" name="size_price[]" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono" value="0.00">
                            </div>
                            <div class="col-span-1 space-y-2">
                                <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Stock</label>
                                <input type="number" name="size_stock[]" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono" value="1">
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" class="p-2 text-neutral-300 hover:text-red-600 transition-colors opacity-0 group-hover:opacity-100">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    <?php else: ?>
                        <?php foreach ($sizes as $s): ?>
                            <div class="variation-row grid grid-cols-4 gap-6 items-end border-b border-neutral-50 pb-8 last:border-0 relative group">
                                <div class="col-span-1 space-y-2">
                                    <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Size Name</label>
                                    <input type="text" name="size_name[]" value="<?php echo h($s['size_name']); ?>" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs">
                                </div>
                                <div class="col-span-1 space-y-2">
                                    <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Price Adjustment</label>
                                    <input type="number" step="0.01" name="size_price[]" value="<?php echo $s['price_adjustment']; ?>" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono">
                                </div>
                                <div class="col-span-1 space-y-2">
                                    <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Stock</label>
                                    <input type="number" name="size_stock[]" value="<?php echo $s['stock_quantity']; ?>" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono">
                                </div>
                                <button type="button" onclick="this.parentElement.remove()" class="p-2 text-neutral-300 hover:text-red-600 transition-colors opacity-0 group-hover:opacity-100">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <button type="button" onclick="addVariationRow()" class="mt-8 flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-[#CD7F32] border border-[#CD7F32]/20 px-6 py-3 hover:bg-[#CD7F32] hover:text-white transition-all">
                    <i data-lucide="plus" class="w-3 h-3"></i> Add Size
                </button>
            </div>
        </div>

        <!-- Sidebar Actions -->
        <div class="w-full lg:w-80 space-y-8">
            <div class="bg-white p-8 shadow-[0_10px_30px_rgba(0,0,0,0.02)] border border-neutral-100 sticky top-10">
                <h4 class="text-[10px] font-black uppercase tracking-widest text-neutral-400 mb-8 pb-4 border-b border-neutral-50 italic">Publishing</h4>
                
                <div class="space-y-8">
                    <div class="grid grid-cols-1 gap-6">
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Regular Price</label>
                            <div class="relative">
                                <span class="absolute left-0 top-1/2 -translate-y-1/2 text-[#CD7F32] font-bold text-lg">€</span>
                                <input type="number" step="0.01" name="price" value="<?php echo $product['price'] ?? '0.00'; ?>" class="w-full border-b border-neutral-200 py-3 pl-6 focus:outline-none focus:border-[#CD7F32] text-xl font-bold bg-transparent">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 italic">Compare at Price (Optional)</label>
                            <div class="relative">
                                <span class="absolute left-0 top-1/2 -translate-y-1/2 text-neutral-300 font-bold text-lg">€</span>
                                <input type="number" step="0.01" name="compare_at_price" value="<?php echo $product['compare_at_price'] ?? ''; ?>" class="w-full border-b border-neutral-200 py-3 pl-6 focus:outline-none focus:border-[#CD7F32] text-xl font-bold bg-transparent text-neutral-400" placeholder="0.00">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 pt-4">
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <input type="checkbox" name="is_featured" <?php echo ($product['is_featured'] ?? 0) ? 'checked' : ''; ?> class="w-5 h-5 accent-[#CD7F32]">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 group-hover:text-[#1A1A1A] transition-colors">Featured Product</span>
                        </label>
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <input type="checkbox" name="is_new" <?php echo ($product['is_new'] ?? 0) ? 'checked' : ''; ?> class="w-5 h-5 accent-[#CD7F32]">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 group-hover:text-[#1A1A1A] transition-colors">New Arrival</span>
                        </label>
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <input type="checkbox" name="is_available" <?php echo ($product['is_available'] ?? 1) ? 'checked' : ''; ?> class="w-5 h-5 accent-[#CD7F32]">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-neutral-400 group-hover:text-[#1A1A1A] transition-colors">Active</span>
                        </label>
                    </div>

                    <div class="space-y-6 pt-6 border-t border-neutral-50">
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Stock Status</label>
                            <select name="stock_status" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-[11px] font-bold uppercase tracking-widest bg-white">
                                <option value="in_stock" <?php echo ($product['stock_status'] ?? 'in_stock') == 'in_stock' ? 'selected' : ''; ?>>In Stock</option>
                                <option value="out_of_stock" <?php echo ($product['stock_status'] ?? '') == 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                                <option value="backorder" <?php echo ($product['stock_status'] ?? '') == 'backorder' ? 'selected' : ''; ?>>Backorder</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Category</label>
                            <select name="category_id" required class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-[11px] font-bold uppercase tracking-widest bg-white">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo ($product['category_id'] ?? 0) == $c['id'] ? 'selected' : ''; ?>><?php echo h($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Subcategory</label>
                            <select name="subcategory_id" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-[11px] font-bold uppercase tracking-widest bg-white">
                                <option value="">None</option>
                                <?php foreach ($subcategories as $s): ?>
                                    <option value="<?php echo $s['id']; ?>" <?php echo ($product['subcategory_id'] ?? 0) == $s['id'] ? 'selected' : ''; ?>><?php echo h($s['name']); ?> (<?php echo h($s['category_name']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-5 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-[#CD7F32] transition-all shadow-xl rounded-none flex items-center justify-center gap-3">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Save Product
                    </button>
                    
                    <a href="products.php" class="block w-full text-center py-4 text-[10px] font-bold uppercase tracking-widest text-neutral-400 hover:text-red-600 transition-colors">
                        Discard Changes
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
// Handle Slug & SKU Auto-Gen
function generateIdentity(name) {
    const isNew = document.getElementById('productForm').querySelector('input[name="id"]').value === '0';
    
    // Slug Generation
    const slugField = document.getElementById('slugField');
    if (isNew || !slugField.value) {
        slugField.value = name
            .toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    // SKU Generation
    const skuField = document.getElementById('skuField');
    if (isNew || !skuField.value) {
        const prefix = 'LUX';
        const timestamp = new Date().getTime().toString().substr(-4);
        const namePart = name.substring(0, 3).toUpperCase().replace(/[^A-Z]/g, 'X');
        skuField.value = `${prefix}-${namePart}-${timestamp}`;
    }
}

function addColor() {
    const picker = document.getElementById('colorPicker');
    const color = picker.value;
    const container = document.getElementById('colorContainer');
    
    const div = document.createElement('div');
    div.className = 'relative group animate-fade-in';
    div.innerHTML = `
        <div class="w-12 h-12 rounded-full border-2 border-neutral-100 shadow-sm" style="background-color: ${color};"></div>
        <input type="hidden" name="colors[]" value="${color}">
        <button type="button" onclick="this.parentElement.remove()" class="absolute -top-1 -right-1 w-5 h-5 bg-red-600 text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
            <i data-lucide="x" class="w-3 h-3"></i>
        </button>
    `;
    container.appendChild(div);
    lucide.createIcons();
}

async function handleAssetUpload(input, targetIdOrType, previewId = null) {
    const files = input.files;
    if (!files.length) return;

    if (previewId) {
        // Single upload for Video/3D
        const formData = new FormData();
        formData.append('file', files[0]);
        const preview = document.getElementById(previewId);
        preview.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 text-[#CD7F32] animate-spin"></i>';
        lucide.createIcons();

        try {
            const resp = await fetch('../api-upload.php', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.urls && data.urls.length > 0) {
                const url = data.urls[0];
                document.getElementById(targetIdOrType).value = url;
                preview.innerHTML = `<p class="text-[9px] font-mono text-bronze truncate px-4 animate-fade-in">${url}</p>`;
            } else {
                preview.innerHTML = '<i data-lucide="alert-circle" class="w-5 h-5 text-red-500"></i>';
                Notification.error('Upload failed. Server responded with no URL.');
            }
        } catch (e) {
            Notification.error('Upload failed. Connection error.');
        }
        lucide.createIcons();
        return;
    }

    // Gallery Multiple Upload
    for (let file of files) {
        const formData = new FormData();
        formData.append('file', file);

        // Show loading state placeholder
        const placeholderId = 'up-' + Math.random().toString(36).substr(2, 9);
        const placeholder = document.createElement('div');
        placeholder.id = placeholderId;
        placeholder.className = 'aspect-square bg-neutral-100 animate-pulse border border-neutral-200 flex items-center justify-center';
        placeholder.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 text-neutral-300 animate-spin"></i>';
        document.getElementById('imageGallery').insertBefore(placeholder, input.parentElement);
        lucide.createIcons();

        try {
            const resp = await fetch('../api-upload.php', {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();
            
            if (data.urls && data.urls.length > 0) {
                const url = data.urls[0];
                placeholder.className = 'relative group aspect-square bg-neutral-50 border border-neutral-100 overflow-hidden';
                placeholder.innerHTML = `
                    <img src="../${url}" class="w-full h-full object-cover">
                    <button type="button" onclick="this.parentElement.remove()" class="absolute top-2 right-2 p-1.5 bg-red-600 text-white opacity-0 group-hover:opacity-100 transition-opacity">
                        <i data-lucide="trash-2" class="w-3 h-3"></i>
                    </button>
                    <input type="hidden" name="gallery_images[]" value="${url}">
                `;
            } else {
                placeholder.remove();
                Notification.error('Upload failed: ' + (data.error || 'Unknown error'));
            }
        } catch (e) {
            placeholder.remove();
            Notification.error('Upload failed. Please check the file format and size.');
            console.error(e);
        }
        lucide.createIcons();
    }
    input.value = ''; // Reset input
}

function addSpecRow() {
    const container = document.getElementById('specContainer');
    const div = document.createElement('div');
    div.className = 'spec-row grid grid-cols-2 gap-4 animate-fade-in';
    div.innerHTML = `
        <input type="text" name="spec_key[]" class="border-b border-neutral-100 py-2 text-[10px] font-bold uppercase tracking-widest outline-none focus:border-bronze" placeholder="Attribute">
        <div class="flex gap-3">
            <input type="text" name="spec_value[]" class="flex-1 border-b border-neutral-100 py-2 text-xs outline-none focus:border-bronze" placeholder="Value">
            <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-neutral-300 hover:text-red-600 transition-colors"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
        </div>
    `;
    container.appendChild(div);
    lucide.createIcons();
}

function addVariationRow() {
    const container = document.getElementById('sizeContainer');
    const div = document.createElement('div');
    div.className = 'variation-row grid grid-cols-4 gap-6 items-end border-b border-neutral-50 pb-8 last:border-0 relative group animate-fade-in';
    div.innerHTML = `
        <div class="col-span-1 space-y-2">
            <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Size Name</label>
            <input type="text" name="size_name[]" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs" placeholder="e.g. Medium">
        </div>
        <div class="col-span-1 space-y-2">
            <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Price Adjustment</label>
            <input type="number" step="0.01" name="size_price[]" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono" value="0.00">
        </div>
        <div class="col-span-1 space-y-2">
            <label class="text-[9px] font-bold uppercase tracking-widest text-neutral-400">Stock</label>
            <input type="number" name="size_stock[]" class="w-full border-b border-neutral-200 py-2 focus:outline-none focus:border-[#CD7F32] text-xs font-mono" value="1">
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="p-2 text-neutral-300 hover:text-red-600 transition-colors opacity-0 group-hover:opacity-100">
            <i data-lucide="trash-2" class="w-4 h-4"></i>
        </button>
    `;
    container.appendChild(div);
    lucide.createIcons();
}
</script>
<style>
@keyframes fade-in { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
.animate-fade-in { animation: fade-in 0.3s ease-out forwards; }
</style>
<?php
$content = ob_get_clean();
renderAdminLayout($content, $id ? "Edit Product" : "New Product");
?>
