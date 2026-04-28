<?php
$file = 'partials/sidebar.php';
$content = file_get_contents($file);

// 1. Add CSS rules at the top
$css = "
<style>
    @media (min-width: 1024px) {
        #sidebar.is-collapsed { width: 5.5rem !important; }
        #sidebar.is-collapsed .hide-on-collapse { display: none !important; }
        #sidebar.is-collapsed .px-4 { padding-left: 0.75rem !important; padding-right: 0.75rem !important; justify-content: center !important; }
        #sidebar.is-collapsed .pl-11 { padding-left: 0 !important; text-align: center; }
        #sidebar.is-collapsed .mx-2 { margin-left: 0.5rem !important; margin-right: 0.5rem !important; }
        #sidebar.is-collapsed .w-10 { width: 2.5rem !important; margin-left: auto; margin-right: auto; }
        #sidebar.is-collapsed .sidebar-header { justify-content: center !important; }
    }
</style>
";
if(strpos($content, 'sidebar.is-collapsed') === false) {
    $content = str_replace("<!-- OVERLAY MÓVIL -->", $css . "\n<!-- OVERLAY MÓVIL -->", $content);
}

// 2. Add collapse button
$btn = "
    <!-- Bóton colapsable Desktop -->
    <button type=\"button\" onclick=\"toggleDesktopSidebar()\" class=\"hidden lg:flex absolute -right-3 top-8 bg-black text-white w-6 h-6 rounded-full border border-gray-700 items-center justify-center hover:bg-gray-800 transition shadow-lg z-50\">
        <i id=\"desktop-sidebar-icon\" class=\"fa-solid fa-chevron-left text-[10px]\"></i>
    </button>
";
if(strpos($content, 'toggleDesktopSidebar()') === false) {
    $content = preg_replace('/<!-- Logo -->/', $btn . "\n    <!-- Logo -->", $content);
}

// 3. Add hide-on-collapse classes
// Logo Text
$content = str_replace('<span class="text-xl font-bold font-serif tracking-wide">MetalMadera</span>', '<span class="text-xl font-bold font-serif tracking-wide hide-on-collapse">MetalMadera</span>', $content);

// Nav Texts
$content = str_replace('<span class="font-medium">Dashboard</span>', '<span class="font-medium hide-on-collapse">Dashboard</span>', $content);
$content = str_replace('<span class="font-medium">Proyectos</span>', '<span class="font-medium hide-on-collapse">Proyectos</span>', $content);
$content = str_replace('<span class="font-medium">Finanzas</span>', '<span class="font-medium hide-on-collapse">Finanzas</span>', $content);
$content = str_replace('<span class="font-medium">Parametrización</span>', '<span class="font-medium hide-on-collapse">Parametrización</span>', $content);

// Config Header, Arrow, and User Info
$content = str_replace('<p class="px-4 text-[10px]', '<p class="px-4 text-[10px] hide-on-collapse', $content);
$content = str_replace('id="arrow-param"', 'id="arrow-param" class="hide-on-collapse"', $content);
$content = str_replace('<div class="overflow-hidden">', '<div class="overflow-hidden hide-on-collapse">', $content);
$content = str_replace('Cerrar Sesión', '<span class="hide-on-collapse">Cerrar Sesión</span>', $content);

// Logo flex div adjustment
$content = str_replace('<div class="flex items-center space-x-3 px-4 mb-6">', '<div class="flex items-center space-x-3 px-4 mb-6 sidebar-header">', $content);


// 4. Add Javascript toggle definition
$js = "
    function toggleDesktopSidebar() {
        const sidebar = document.getElementById('sidebar');
        const icon = document.getElementById('desktop-sidebar-icon');
        sidebar.classList.toggle('is-collapsed');
        if(sidebar.classList.contains('is-collapsed')) {
            icon.classList.remove('fa-chevron-left');
            icon.classList.add('fa-chevron-right');
            // collapse submenu if open
            if(!document.getElementById('submenu-param').classList.contains('hidden')){ toggleParam(); }
        } else {
            icon.classList.remove('fa-chevron-right');
            icon.classList.add('fa-chevron-left');
        }
    }
";
if(strpos($content, 'toggleDesktopSidebar') !== false && strpos($content, 'function toggleDesktopSidebar') === false) {
    $content = str_replace("function toggleMenu", $js . "\n    function toggleMenu", $content);
}

// 5. Clean up old arrow-param class if we overrode it
$content = str_replace('id="arrow-param" class="hide-on-collapse" class="', 'id="arrow-param" class="hide-on-collapse ', $content);

file_put_contents($file, $content);
echo "Sidebar collapsible implemented.\n";
