<?php
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../helpers/authz.php';
$canViewFinancials = can_view_financials();
$canCreateProyectos = can('proyectos.create');
$canViewProveedores = can('proveedores.view');
$canViewArticulos = can('articulos.view');
?>
<!DOCTYPE html>
<html lang="es">
<?php $page_title = 'Dashboard'; include 'partials/head.php'; ?>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex overflow-hidden">
    <div id="mobile-overlay" onclick="toggleMenu()" class="fixed inset-0 bg-black bg-opacity-50 z-20 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

    <?php $page = 'dashboard'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden h-full relative bg-gray-50">
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:hidden z-10 sticky top-0">

    
    
    
            <button onclick="toggleMenu()" class="text-gray-900 focus:outline-none p-2">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <span class="font-serif font-bold text-lg">MetalMadera ERP</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 lg:p-8">
            <div id="install-prompt" class="hidden mb-6 bg-gray-900 text-white p-4 rounded-xl flex justify-between items-center shadow-lg mx-auto max-w-3xl">
                <div class="flex items-center gap-3">
                    <div class="bg-green-500 p-2 rounded-full text-black"><i class="fa-brands fa-android text-xl"></i></div>
                    <div>
                        <p class="font-bold text-sm">Instalar Aplicación</p>
                        <p class="text-xs text-gray-300">Acceso rápido desde tu pantalla de inicio</p>
                    </div>
                </div>
                <button id="install-button" class="bg-white text-black text-xs font-bold px-4 py-2 rounded-lg hover:bg-gray-200 transition">
                    Instalar
                </button>
            </div>

            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Panel de Control</h1>
                    <p class="text-sm text-gray-500 mt-1"><?php echo $canViewFinancials ? 'Resumen general de operaciones, alertas y estado financiero.' : 'Alertas operativas de proyectos, tareas y artículos pendientes.'; ?></p>
                </div>
                <div class="mt-2 md:mt-0 flex flex-wrap gap-3">
                    <?php if ($canCreateProyectos): ?>
                    <a href="index.php?action=proyecto_form" class="bg-black hover:bg-gray-800 text-white px-4 py-2 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> Nuevo Proyecto
                    </a>
                    <?php endif; ?>
                    <?php if ($canViewProveedores): ?>
                    <a href="index.php?action=proveedores" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-truck"></i> Nuevo Proveedor
                    </a>
                    <?php endif; ?>
                    <?php if ($canViewArticulos): ?>
                    <a href="index.php?action=articulos" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-couch"></i> Nuevo Artículo
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <div id="dashboard-error" class="hidden mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm"></div>

            <?php if ($canViewFinancials): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover-lift">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-500 mb-1">Ingresos del Mes</p>
                            <h2 id="kpi-ingresos" class="text-3xl font-bold text-gray-900">Cargando...</h2>
                        </div>
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <i class="fa-solid fa-wallet text-gray-400 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <span id="kpi-ingresos-variacion" class="text-gray-500 font-medium flex items-center gap-1">
                            <i class="fa-solid fa-chart-line"></i> Calculando...
                        </span>
                        <span class="text-gray-400 ml-2">vs mes anterior</span>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover-lift">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-500 mb-1">Proyectos Activos</p>
                            <h2 id="kpi-proyectos" class="text-3xl font-bold text-gray-900">Cargando...</h2>
                        </div>
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <i class="fa-solid fa-hammer text-gray-400 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <span id="kpi-proyectos-detalle" class="text-blue-600 font-medium">Cargando detalle...</span>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover-lift">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-500 mb-1">Cuentas por Cobrar</p>
                            <h2 id="kpi-cxc" class="text-3xl font-bold text-gray-900">Cargando...</h2>
                        </div>
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <i class="fa-solid fa-file-invoice-dollar text-gray-400 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 text-sm text-gray-400">Saldo pendiente total de clientes</div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col hover-lift">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-500 mb-1">Cuentas por Pagar</p>
                            <h2 id="kpi-cxp" class="text-3xl font-bold text-gray-900">Cargando...</h2>
                        </div>
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <i class="fa-solid fa-hand-holding-dollar text-gray-400 text-xl"></i>
                        </div>
                    </div>
                    <div id="kpi-cxp-detalle" class="mt-4 text-sm text-gray-400">Calculando composición...</div>
                </div>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
                <div class="border-b border-gray-100 px-6 py-4 flex justify-between items-center bg-gray-50">
                    <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                        Artículos A Medida sin Tareas Asignadas
                    </h3>
                    <a href="index.php?action=proyectos" class="text-xs text-gray-500 hover:text-black font-medium">Ver proyectos</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-500 uppercase bg-white border-b">
                            <tr>
                                <th class="px-6 py-3 font-medium">Artículo</th>
                                <th class="px-6 py-3 font-medium">Proyecto / Cliente</th>
                                <th class="px-6 py-3 font-medium">Fecha Creación</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-sin-tareas" class="divide-y divide-gray-100">
                            <tr><td colspan="3" class="px-6 py-8 text-center text-gray-400">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 pb-8">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="border-b border-gray-100 px-6 py-4 flex justify-between items-center bg-gray-50">
                        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-orange-500"></i>
                            Proyectos a Vencer (Próximos 7 días)
                        </h3>
                        <a href="index.php?action=proyectos" class="text-xs text-gray-500 hover:text-black font-medium">Ver módulo</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-500 uppercase bg-white border-b">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Proyecto / Cliente</th>
                                    <th class="px-6 py-3 font-medium">Entrega</th>
                                    <th class="px-6 py-3 font-medium">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-proyectos-vencer" class="divide-y divide-gray-100">
                                <tr><td colspan="3" class="px-6 py-8 text-center text-gray-400">Cargando proyectos...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="border-b border-gray-100 px-6 py-4 flex justify-between items-center bg-gray-50">
                        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-boxes-packing text-gray-500"></i>
                            Vencimientos de Proveedores
                        </h3>
                        <?php if ($canViewFinancials): ?>
                        <a href="index.php?action=finanzas" class="text-xs text-gray-500 hover:text-black font-medium">Ver finanzas</a>
                        <?php endif; ?>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-500 uppercase bg-white border-b">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Proveedor</th>
                                    <th class="px-6 py-3 font-medium">Artículo / Ref</th>
                                    <th class="px-6 py-3 font-medium">Fecha Límite</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-vencimientos-proveedor" class="divide-y divide-gray-100">
                                <tr><td colspan="3" class="px-6 py-8 text-center text-gray-400">Cargando vencimientos...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const fmtMoney = new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
        const CAN_VIEW_FINANCIALS = <?php echo $canViewFinancials ? 'true' : 'false'; ?>;

        function toggleMenu() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobile-overlay');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        function escapeHtml(text = '') {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatShortDate(dateStr) {
            if (!dateStr) return '---';
            const date = new Date(dateStr + 'T00:00:00');
            return date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function diffDays(dateStr) {
            const today = new Date();
            today.setHours(0,0,0,0);
            const target = new Date(dateStr + 'T00:00:00');
            return Math.round((target - today) / 86400000);
        }

        function humanizeDue(dateStr) {
            const days = diffDays(dateStr);
            if (days <= 0) return 'Hoy';
            if (days === 1) return 'Mañana';
            return `En ${days} días`;
        }

        function badgeProyectoEstado(estado = '') {
            const e = String(estado).toUpperCase();
            if (e.includes('PRODUCCION')) return 'bg-blue-100 text-blue-800';
            if (e.includes('INICIAR')) return 'bg-yellow-100 text-yellow-800';
            if (e.includes('TERMINADO')) return 'bg-green-100 text-green-800';
            return 'bg-gray-100 text-gray-700';
        }

        function badgeProveedorFecha(dateStr) {
            const days = diffDays(dateStr);
            if (days <= 1) return 'text-red-600 font-medium';
            if (days <= 3) return 'text-orange-600 font-medium';
            return 'text-gray-700';
        }

        function showError(message) {
            const box = document.getElementById('dashboard-error');
            box.textContent = message;
            box.classList.remove('hidden');
        }

        async function getJson(url) {
            const response = await fetch(url);
            const data = await response.json();
            if (!response.ok || data.status === 'error') {
                throw new Error(data.message || 'No se pudo cargar la información del dashboard.');
            }
            return data;
        }

        async function loadResumen() {
            const res = await getJson('controllers/DashboardController.php?op=resumen_general');
            const d = res.data;

            document.getElementById('kpi-ingresos').textContent = fmtMoney.format(d.ingresos_mes || 0);
            const varEl = document.getElementById('kpi-ingresos-variacion');
            const variacion = Number(d.variacion_ingresos || 0);
            const icon = variacion >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down';
            const color = variacion >= 0 ? 'text-green-600' : 'text-red-600';
            varEl.className = `${color} font-medium flex items-center gap-1`;
            varEl.innerHTML = `<i class="fa-solid ${icon}"></i> ${variacion}%`;

            document.getElementById('kpi-proyectos').textContent = d.proyectos_activos || 0;
            document.getElementById('kpi-proyectos-detalle').textContent = `${d.proyectos_por_iniciar || 0} por iniciar | ${d.proyectos_en_produccion || 0} en producción | ${d.proyectos_terminados || 0} terminados`;

            document.getElementById('kpi-cxc').textContent = fmtMoney.format(d.total_por_cobrar || 0);
            document.getElementById('kpi-cxp').textContent = fmtMoney.format(d.total_por_pagar || 0);
            document.getElementById('kpi-cxp-detalle').textContent = `Terminadas: ${fmtMoney.format(d.saldo_tareas_terminadas || 0)} | Por terminar: ${fmtMoney.format(d.saldo_tareas_por_terminar || 0)}`;
        }

        async function loadProyectosPorVencer() {
            const res = await getJson('controllers/DashboardController.php?op=proyectos_por_vencer');
            const tbody = document.getElementById('tabla-proyectos-vencer');
            const rows = res.data || [];

            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="3" class="px-6 py-8 text-center text-gray-400">No hay proyectos próximos a vencer en los próximos 7 días.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(row => `
                <tr class="hover:bg-gray-100 transition cursor-pointer" onclick="window.location.href='index.php?action=proyecto_form&id=${row.id}'">
                    <td class="px-6 py-4">
                        <p class="font-medium text-gray-900">${escapeHtml(row.codigo_pry || 'Sin código')}</p>
                        <p class="text-gray-500 text-xs mt-0.5">${escapeHtml(row.cliente || 'Sin cliente')}</p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="${diffDays(row.fecha_entrega_prometida) <= 1 ? 'text-red-600 font-medium' : 'text-gray-700'}">${humanizeDue(row.fecha_entrega_prometida)}</span>
                        <p class="text-xs text-gray-400 mt-0.5">${formatShortDate(row.fecha_entrega_prometida)}</p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${badgeProyectoEstado(row.estado_global)}">
                            ${escapeHtml(row.estado_global || '---')}
                        </span>
                    </td>
                </tr>
            `).join('');
        }

        async function loadVencimientosProveedor() {
            const res = await getJson('controllers/DashboardController.php?op=vencimientos_proveedores');
            const tbody = document.getElementById('tabla-vencimientos-proveedor');
            const rows = res.data || [];

            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="3" class="px-6 py-8 text-center text-gray-400">No hay vencimientos de proveedores en los próximos 7 días.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(row => `
                <tr class="hover:bg-gray-100 transition cursor-pointer" onclick="window.location.href='index.php?action=proyecto_form&id=${row.proyecto_id}'">
                    <td class="px-6 py-4">
                        <p class="font-medium text-gray-900">${escapeHtml(row.proveedor || 'Sin proveedor')}</p>
                        <p class="text-gray-500 text-xs mt-0.5">${escapeHtml(row.estado_tarea || '---')}</p>
                    </td>
                    <td class="px-6 py-4 text-gray-600">
                        <p>${escapeHtml(row.articulo_ref || '---')}</p>
                        <p class="text-xs text-gray-400 mt-0.5">${escapeHtml(row.codigo_pry || 'Sin proyecto')}</p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="${badgeProveedorFecha(row.fecha_limite)}">${humanizeDue(row.fecha_limite)}</span>
                        <p class="text-xs text-gray-400 mt-0.5">${formatShortDate(row.fecha_limite)}</p>
                    </td>
                </tr>
            `).join('');
        }

        async function loadArticulosSinTareas() {
            const res = await getJson('controllers/DashboardController.php?op=articulos_sin_tareas');
            const tbody = document.getElementById('tabla-sin-tareas');
            const rows = res.data || [];

            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="3" class="px-6 py-8 text-center text-gray-400">Todos los artículos A medida tienen tareas asignadas.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(row => `
                <tr class="hover:bg-gray-50 transition cursor-pointer" onclick="window.location.href='index.php?action=proyecto_form&id=${row.proyecto_id}'">
                    <td class="px-6 py-4">
                        <p class="font-medium text-gray-900">${escapeHtml(row.nombre_producto || 'Sin nombre')}</p>
                        ${row.observaciones_producto ? `<p class="text-xs text-gray-400 mt-0.5">${escapeHtml(row.observaciones_producto)}</p>` : ''}
                    </td>
                    <td class="px-6 py-4">
                        <p class="font-medium text-gray-900">${escapeHtml(row.codigo_pry || 'Sin código')}</p>
                        <p class="text-xs text-gray-400 mt-0.5">${escapeHtml(row.cliente || 'Sin cliente')}</p>
                    </td>
                    <td class="px-6 py-4 text-gray-600">${formatShortDate((row.created_at || '').slice(0, 10))}</td>
                </tr>
            `).join('');
        }

        async function loadDashboard() {
            try {
                await Promise.all([
                    ...(CAN_VIEW_FINANCIALS ? [loadResumen()] : []),
                    loadProyectosPorVencer(),
                    loadVencimientosProveedor(),
                    loadArticulosSinTareas()
                ]);
            } catch (error) {
                console.error(error);
                showError(error.message || 'No fue posible cargar el dashboard.');
            }
        }

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js').then(() => console.log('SW OK')).catch(() => {});
        }

        let deferredPrompt;
        const installBox = document.getElementById('install-prompt');
        const installBtn = document.getElementById('install-button');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installBox.classList.remove('hidden');
        });

        installBtn.addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') installBox.classList.add('hidden');
                deferredPrompt = null;
            }
        });

        document.addEventListener('DOMContentLoaded', loadDashboard);
    </script>
</body>
</html>
