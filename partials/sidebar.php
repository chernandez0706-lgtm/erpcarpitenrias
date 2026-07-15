<!-- views/partials/sidebar.php -->
<?php
// Lógica para saber qué menú activar
require_once __DIR__ . '/../helpers/authz.php';
$p = $page ?? 'dashboard';
$isParam = in_array($p, ['clientes', 'proveedores', 'usuarios', 'articulos', 'perfiles']);
$showParam = can('clientes.view') || can('proveedores.view') || can('articulos.view') || can('usuarios.view') || can('perfiles.view');
?>


<style>
    @media (min-width: 1024px) {
        #sidebar.is-collapsed {
            width: 5.5rem !important;
        }

        #sidebar.is-collapsed .hide-on-collapse {
            display: none !important;
        }

        #sidebar.is-collapsed .px-4 {
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
            justify-content: center !important;
        }

        #sidebar.is-collapsed .pl-11 {
            padding-left: 0 !important;
            text-align: center;
        }

        #sidebar.is-collapsed .mx-2 {
            margin-left: 0.5rem !important;
            margin-right: 0.5rem !important;
        }

        #sidebar.is-collapsed .w-10 {
            width: 2.5rem !important;
            margin-left: auto;
            margin-right: auto;
        }

        #sidebar.is-collapsed .sidebar-header {
            justify-content: center !important;
        }
    }
</style>

<!-- OVERLAY MÓVIL -->
<div id="mobile-overlay" onclick="toggleMenu()"
    class="fixed inset-0 bg-black/60 z-40 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

<!-- SIDEBAR -->
<aside id="sidebar"
    class="bg-black text-white w-[86vw] max-w-72 py-5 px-2 fixed inset-y-0 left-0 z-50 transform -translate-x-full lg:w-64 lg:max-w-none lg:py-7 lg:relative lg:translate-x-0 transition duration-200 ease-in-out h-full flex flex-col shadow-2xl flex-shrink-0">

    <div class="flex items-center justify-between px-4 mb-4 lg:hidden">
        <span class="text-[11px] uppercase tracking-[0.25em] text-gray-500 font-bold">Menú</span>
        <button type="button" onclick="toggleMenu()"
            class="w-9 h-9 rounded-full border border-gray-800 text-gray-300 hover:text-white hover:border-gray-700 flex items-center justify-center">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>


    <!-- Bóton colapsable Desktop -->
    <button type="button" onclick="toggleDesktopSidebar()"
        class="hidden lg:flex absolute -right-3 top-8 bg-black text-white w-6 h-6 rounded-full border border-gray-700 items-center justify-center hover:bg-gray-800 transition shadow-lg z-50">
        <i id="desktop-sidebar-icon" class="fa-solid fa-chevron-left text-[10px]"></i>
    </button>

    <!-- Logo -->
    <div class="flex items-center space-x-3 px-4 mb-6 sidebar-header">
        <div class="bg-black text-white w-10 h-10 flex items-center justify-center shadow-md overflow-hidden rounded">
            <img src="/image/logo.jpeg" alt="Logo Empresa" class="h-10 w-auto object-contain">
        </div>

        <span class="text-xl font-bold font-serif tracking-wide hide-on-collapse">MetalMadera</span>
    </div>

    <!-- Navegación -->
    <nav class="flex-1 space-y-1 px-2 overflow-y-auto">

        <!-- Dashboard -->
        <?php if (can('dashboard.view')): ?>
        <a href="index.php?action=dashboard"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?php echo $p == 'dashboard' ? 'bg-gray-900 text-white border-l-4 border-white' : 'text-gray-400 hover:bg-gray-900 hover:text-white'; ?>">
            <i class="fa-solid fa-chart-line w-5"></i>
            <span class="font-medium hide-on-collapse">Dashboard</span>
        </a>
        <?php endif; ?>

        <!-- Proyectos -->
        <?php if (can('proyectos.view')): ?>
        <a href="index.php?action=proyectos"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?php echo $p == 'proyectos' ? 'bg-gray-900 text-white border-l-4 border-white' : 'text-gray-400 hover:bg-gray-900 hover:text-white'; ?>">
            <i class="fa-solid fa-layer-group w-5"></i>
            <span class="font-medium hide-on-collapse">Proyectos</span>
        </a>
        <?php endif; ?>

        <!-- Finanzas -->
        <?php if (can('finanzas.view')): ?>
        <a href="index.php?action=finanzas"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?php echo $p == 'finanzas' ? 'bg-gray-900 text-white border-l-4 border-white' : 'text-gray-400 hover:bg-gray-900 hover:text-white'; ?>">
            <i class="fa-solid fa-wallet w-5"></i>
            <span class="font-medium hide-on-collapse">Finanzas</span>
        </a>
        <?php endif; ?>

        <!-- Informes -->
        <?php if (can('informes.view')): ?>
        <a href="index.php?action=informes"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?php echo $p == 'informes' ? 'bg-gray-900 text-white border-l-4 border-white' : 'text-gray-400 hover:bg-gray-900 hover:text-white'; ?>">
            <i class="fa-solid fa-chart-pie w-5"></i>
            <span class="font-medium hide-on-collapse">Informes</span>
        </a>
        <?php endif; ?>

        <!-- PARAMETRIZACIÓN -->
        <?php if ($showParam): ?>
        <div class="pt-4 pb-2">
            <p class="px-4 text-[10px] hide-on-collapse font-semibold text-gray-500 uppercase tracking-wider mb-2">
                Configuración</p>

            <button onclick="toggleParam()"
                class="w-full flex items-center justify-between px-4 py-3 text-gray-400 hover:text-white hover:bg-gray-900 rounded-lg transition group">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-gears w-5"></i>
                    <span class="font-medium hide-on-collapse">Parametrización</span>
                </div>
                <i id="arrow-param" class="hide-on-collapse"
                    class="fa-solid fa-chevron-down text-[10px] transition-transform <?php echo $isParam ? 'rotate-180' : ''; ?>"></i>
            </button>

            <div id="submenu-param" class="mt-1 space-y-1 pl-11 <?php echo $isParam ? 'block' : 'hidden'; ?>">
                <?php if (can('clientes.view')): ?>
                <a href="index.php?action=clientes"
                    class="block py-2 px-2 rounded text-sm transition <?php echo $p == 'clientes' ? 'text-white font-bold' : 'text-gray-500 hover:text-gray-300'; ?>">Clientes</a>
                <?php endif; ?>
                <?php if (can('proveedores.view')): ?>
                <a href="index.php?action=proveedores"
                    class="block py-2 px-2 rounded text-sm transition <?php echo $p == 'proveedores' ? 'text-white font-bold' : 'text-gray-500 hover:text-gray-300'; ?>">Proveedores</a>
                <?php endif; ?>

                <?php if (can('articulos.view')): ?>
                <a href="index.php?action=articulos"
                    class="block py-2 px-2 rounded text-sm transition <?php echo $p == 'articulos' ? 'text-white font-bold' : 'text-gray-500 hover:text-gray-300'; ?>">Catálogo
                    Artículos</a>
                <?php endif; ?>
                <?php if (can('usuarios.view')): ?>
                <a href="index.php?action=usuarios"
                    class="block py-2 px-2 rounded text-sm transition <?php echo $p == 'usuarios' ? 'text-white font-bold' : 'text-gray-500 hover:text-gray-300'; ?>">Usuarios</a>
                <?php endif; ?>
                <?php if (can('perfiles.view')): ?>
                <a href="index.php?action=perfiles"
                    class="block py-2 px-2 rounded text-sm transition <?php echo $p == 'perfiles' ? 'text-white font-bold' : 'text-gray-500 hover:text-gray-300'; ?>">Perfiles y permisos</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </nav>

    <!-- Footer Perfil -->
    <div class="px-4 py-4 border-t border-gray-800 bg-gray-900 mx-2 rounded-xl mb-2">
        <div class="flex items-center gap-3">
            <div
                class="w-10 h-10 rounded-full bg-gray-700 border border-gray-600 flex items-center justify-center text-sm font-bold text-white">
                <?php echo strtoupper(substr($_SESSION['nombre'], 0, 2)); ?>
            </div>
            <div class="overflow-hidden hide-on-collapse">
                <p class="text-sm font-medium text-white truncate"><?php echo htmlspecialchars($_SESSION['nombre']); ?>
                </p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider">
                    <?php echo htmlspecialchars($_SESSION['perfil_nombre'] ?? $_SESSION['rol']); ?>
                </p>
            </div>
        </div>
        <a href="index.php?action=logout"
            class="mt-3 block text-center text-xs text-red-400 hover:text-red-300 transition font-medium py-1 hover:bg-gray-800 rounded">
            <i class="fa-solid fa-power-off mr-1"></i> <span class="hide-on-collapse">Cerrar Sesión</span>
        </a>
    </div>
</aside>


<script>
    window.csrfToken = "<?php echo $_SESSION['csrf_token'] ?? ''; ?>";
    window.escapeHTML = function (str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>'"\/]/g, function (s) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;', '/': '&#x2F;' };
            return map[s];
        });
    };
</script>
<script>

    function toggleDesktopSidebar() {
        const sidebar = document.getElementById('sidebar');
        const icon = document.getElementById('desktop-sidebar-icon');
        sidebar.classList.toggle('is-collapsed');
        if (sidebar.classList.contains('is-collapsed')) {
            icon.classList.remove('fa-chevron-left');
            icon.classList.add('fa-chevron-right');
            // collapse submenu if open
            const submenuParam = document.getElementById('submenu-param');
            if (submenuParam && !submenuParam.classList.contains('hidden')) { toggleParam(); }
        } else {
            icon.classList.remove('fa-chevron-right');
            icon.classList.add('fa-chevron-left');
        }
    }

    function toggleMenu(forceOpen = null) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobile-overlay');
        const shouldOpen = forceOpen === null ? sidebar.classList.contains('-translate-x-full') : forceOpen;

        if (shouldOpen) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }
    function toggleParam() {
        const submenu = document.getElementById('submenu-param');
        const arrow = document.getElementById('arrow-param');
        if (!submenu || !arrow) return;
        submenu.classList.toggle('hidden');
        arrow.classList.toggle('rotate-180');
    }
</script>
