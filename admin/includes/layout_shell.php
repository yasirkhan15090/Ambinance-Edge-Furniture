<?php
/**
 * Admin Layout Shell - Mirrored from Next.js AdminLayout
 * Provides the charcoal sidebar, collapsible logic, and US English terminology.
 */
function renderAdminLayout($content, $title = 'Dashboard') {
    global $current_page;
    $current_page = basename($_SERVER['PHP_SELF']);
    
    // Navigation setup
    $navigation = [
        ['name' => 'Dashboard', 'href' => 'index.php', 'icon' => 'layout-dashboard'],
        ['name' => 'Products', 'href' => 'products.php', 'icon' => 'package'],
        ['name' => 'Orders', 'href' => 'orders.php', 'icon' => 'shopping-cart'],
        ['name' => 'Categories', 'href' => 'categories.php', 'icon' => 'folder-tree'],
        ['name' => 'Subcategories', 'href' => 'subcategories.php', 'icon' => 'layers'],
        ['name' => 'Reviews', 'href' => 'reviews.php', 'icon' => 'star'],
        ['name' => 'Users', 'href' => 'users.php', 'icon' => 'users'],
        ['name' => 'Settings', 'href' => 'settings.php', 'icon' => 'settings'],
    ];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($title); ?> | Admin Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/mobile-optimizations.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-playfair { font-family: 'Playfair Display', serif; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .bg-bronze { background-color: #CD7F32; }
        .text-bronze { color: #CD7F32; }
    </style>
</head>
<body class="bg-[#FBFBF9]">
    <div class="min-h-screen flex">
        <!-- Next-Mirror Sidebar -->
        <aside id="admin-sidebar" class="fixed left-0 top-0 h-full bg-[#1A1A1A] text-[#F3F4F6] p-6 z-50 transition-all duration-300 w-64 overflow-y-auto no-scrollbar">
            <div class="mb-12 flex items-center justify-between">
                <h2 class="text-2xl font-playfair font-bold">Admin</h2>
                <button id="sidebar-close" class="p-2 hover:bg-neutral-800 rounded transition-colors lg:hidden">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <nav class="space-y-2">
                <?php foreach ($navigation as $item): 
                    $isActive = ($current_page == $item['href']);
                ?>
                <a href="<?php echo $item['href']; ?>" class="flex items-center gap-3 px-4 py-3 rounded-none transition-all <?php echo $isActive ? 'bg-[#CD7F32] text-white shadow-lg' : 'text-neutral-400 hover:bg-neutral-800 hover:text-white'; ?> group">
                    <i data-lucide="<?php echo $item['icon']; ?>" class="w-5 h-5 flex-shrink-0 group-hover:scale-110 transition-transform"></i>
                    <span class="text-[11px] font-bold uppercase tracking-widest"><?php echo $item['name']; ?></span>
                </a>
                <?php endforeach; ?>
            </nav>

            <div class="absolute bottom-6 left-6 right-6">
                <a href="../logout.php" class="flex items-center gap-3 px-4 py-3 w-full text-neutral-400 hover:bg-neutral-800 hover:text-white transition-colors rounded-none group">
                    <i data-lucide="log-out" class="w-5 h-5 flex-shrink-0 group-hover:-translate-x-1 transition-transform"></i>
                    <span class="text-[11px] font-bold uppercase tracking-widest">Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main id="main-content" class="flex-1 lg:ml-64 transition-all duration-300 min-h-screen">
            <!-- Mobile Top Bar -->
            <div class="lg:hidden bg-[#1A1A1A] text-white p-4 flex items-center justify-between sticky top-0 z-40 shadow-xl">
                <h2 class="text-xl font-playfair font-bold">Admin</h2>
                <button id="sidebar-open" class="p-2 hover:bg-neutral-800 rounded transition-colors">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
            </div>

            <div class="p-6 lg:p-12 max-w-7xl mx-auto">
                <div class="mb-12 flex justify-between items-center">
                    <div>
                        <h1 class="text-4xl md:text-5xl font-playfair font-bold text-[#1A1A1A] mb-4"><?php echo $title; ?></h1>
                        <p class="text-sm text-neutral-500 uppercase tracking-widest font-bold">Command Center</p>
                    </div>
                    <a href="../index.php" class="flex items-center gap-2 px-6 py-3 bg-[#1A1A1A] text-white text-[10px] font-bold uppercase tracking-widest hover:bg-bronze transition-all shadow-xl">
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                        Store View
                    </a>
                </div>
                
                <?php echo $content; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/utils/notifications.js"></script>
    <script>
        lucide.createIcons();
        
        // Mobile Sidebar Logic
        const openBtn = document.getElementById('sidebar-open');
        const closeBtn = document.getElementById('sidebar-close');
        const sidebar = document.getElementById('admin-sidebar');
        
        const openSidebar = () => {
            sidebar.classList.remove('-translate-x-full');
            document.body.classList.add('overflow-hidden');
            // Add overlay
            const overlay = document.createElement('div');
            overlay.id = 'sidebar-overlay';
            overlay.className = 'fixed inset-0 bg-black/60 backdrop-blur-sm z-40 lg:hidden';
            overlay.onclick = closeSidebar;
            document.body.appendChild(overlay);
        };

        const closeSidebar = () => {
            sidebar.classList.add('-translate-x-full');
            document.body.classList.remove('overflow-hidden');
            document.getElementById('sidebar-overlay')?.remove();
        };

        openBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);

        // Responsive adjustments
        function checkWidth() {
            if (window.innerWidth >= 1024) {
                sidebar.classList.remove('-translate-x-full');
                document.getElementById('sidebar-overlay')?.remove();
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        }
        
        window.addEventListener('resize', checkWidth);
        checkWidth();
    </script>
</body>
</html>
<?php
}
