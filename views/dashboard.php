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
<body class="workshop-canvas text-ink font-sans antialiased h-screen flex overflow-hidden">
    <div id="mobile-overlay" onclick="toggleMenu()" class="fixed inset-0 bg-black bg-opacity-50 z-20 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

    <?php $page = 'dashboard'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden h-full relative">
        <header class="bg-white border-b border-ink/10 h-16 flex items-center justify-between px-4 lg:hidden z-10 sticky top-0">
            <button onclick="toggleMenu()" class="text-ink focus:outline-none p-2">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <span class="font-serif font-bold text-lg">MetalMadera ERP</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 lg:p-8">
            <div id="install-prompt" class="hidden mb-6 bg-ink text-white p-4 rounded-xl flex justify-between items-center shadow-lg mx-auto max-w-3xl">
                <div class="flex items-center gap-3">
                    <div class="bg-copper-light p-2 rounded-full text-ink"><i class="fa-brands fa-android text-xl"></i></div>
                    <div>
                        <p class="font-bold text-sm">Instalar Aplicación</p>
                        <p class="text-xs text-white/60">Acceso rápido desde tu pantalla de inicio</p>
                    </div>
                </div>
                <button id="install-button" class="bg-white text-ink text-xs font-bold px-4 py-2 rounded-lg hover:bg-copper-light transition">
                    Instalar
                </button>
            </div>

            <div class="flex flex-col md:flex-row md:items-end md:justify-between mb-9 gap-4 rise-in">
                <div>
                    <p class="text-xs font-semibold tracking-[0.25em] uppercase text-copper mb-2">MetalMadera · Taller</p>
                    <h1 class="text-3xl font-serif font-semibold text-ink leading-tight">Panel de Control</h1>
                    <p class="text-sm text-ink/50 mt-1.5"><?php echo $canViewFinancials ? 'Resumen general de operaciones, alertas y estado financiero.' : 'Alertas operativas de proyectos, tareas y artículos pendientes.'; ?></p>
                </div>
                <div class="mt-2 md:mt-0 flex flex-wrap gap-3">
                    <?php if ($canCreateProyectos): ?>
                    <a href="index.php?action=proyecto_form" class="bg-ink hover:bg-ink-soft text-white px-4 py-2.5 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> Nuevo Proyecto
                    </a>
                    <?php endif; ?>
                    <?php if ($canViewProveedores): ?>
                    <a href="index.php?action=proveedores" class="bg-white border border-ink/15 hover:border-copper text-ink px-4 py-2.5 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-truck"></i> Nuevo Proveedor
                    </a>
                    <?php endif; ?>
                    <?php if ($canViewArticulos): ?>
                    <a href="index.php?action=articulos" class="bg-white border border-ink/15 hover:border-copper text-ink px-4 py-2.5 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-couch"></i> Nuevo Artículo
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <div id="dashboard-error" class="hidden mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm"></div>

            <?php if ($canViewFinancials): ?>
            <!-- Filtro de mes -->
            <div class="flex items-center justify-between mb-4 rise-in [animation-delay:30ms]">
                <p class="text-xs font-semibold tracking-[0.2em] uppercase text-ink/40">Ventas e ingresos</p>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-calendar-days text-copper text-sm"></i>
                    <input
                        type="month"
                        id="filtro-mes"
                        class="border border-ink/15 rounded-md px-3 py-1.5 text-sm text-ink bg-white focus:outline-none focus:border-copper focus:ring-1 focus:ring-copper transition"
                    >
                </div>
            </div>

            <!-- KPIs financieros principales -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-6">
                <div class="md:col-span-3 rounded-xl shadow-sm p-7 flex flex-col justify-between hover-lift rise-in [animation-delay:60ms]" style="background: linear-gradient(135deg, var(--color-ink) 0%, var(--color-ink-soft) 100%);">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-white/50 mb-2">Ventas del Mes</p>
                            <h2 id="kpi-ventas" class="text-4xl font-serif font-semibold text-white tabular-nums">Cargando…</h2>
                            <p class="text-xs text-white/40 mt-2">Valor total de proyectos registrados este mes</p>
                        </div>
                        <div class="p-3 bg-white/10 rounded-lg shrink-0">
                            <i class="fa-solid fa-sack-dollar text-copper-light text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-6 flex items-center text-sm">
                        <span id="kpi-ventas-variacion" class="text-white/50 font-medium flex items-center gap-1">
                            <i class="fa-solid fa-chart-line"></i> Calculando…
                        </span>
                        <span class="text-white/30 ml-2">vs mes anterior</span>
                    </div>
                </div>

                <div class="md:col-span-2 bg-white rounded-xl shadow-sm border border-ink/8 ledger-tab pl-8 pr-6 py-7 flex flex-col justify-between hover-lift rise-in [animation-delay:120ms]">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-ink/50 mb-2">Ingresos del Mes</p>
                            <h2 id="kpi-ingresos" class="text-3xl font-serif font-semibold text-ink tabular-nums">Cargando…</h2>
                            <p class="text-xs text-ink/35 mt-2">Abonos y pagos cobrados</p>
                        </div>
                        <div class="p-3 bg-copper/10 rounded-lg shrink-0">
                            <i class="fa-solid fa-wallet text-copper text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-6 flex items-center text-sm">
                        <span id="kpi-ingresos-variacion" class="text-ink/50 font-medium flex items-center gap-1">
                            <i class="fa-solid fa-chart-line"></i> Calculando…
                        </span>
                        <span class="text-ink/30 ml-2">vs anterior</span>
                    </div>
                </div>
            </div>

            <!-- KPIs operativos -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border border-ink/8 ledger-tab pl-8 pr-6 py-6 flex flex-col hover-lift rise-in [animation-delay:170ms]">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-ink/50 mb-1">Proyectos Activos</p>
                            <h2 id="kpi-proyectos" class="text-3xl font-serif font-semibold text-ink tabular-nums">Cargando…</h2>
                        </div>
                        <div class="p-3 bg-ink/5 rounded-lg">
                            <i class="fa-solid fa-hammer text-ink/40 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <span id="kpi-proyectos-detalle" class="text-ink/50 font-medium">Cargando detalle…</span>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-ink/8 ledger-tab pl-8 pr-6 py-6 flex flex-col hover-lift rise-in [animation-delay:220ms]">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-ink/50 mb-1">Cuentas por Cobrar</p>
                            <h2 id="kpi-cxc" class="text-3xl font-serif font-semibold text-ink tabular-nums">Cargando…</h2>
                        </div>
                        <div class="p-3 bg-emerald-50 rounded-lg">
                            <i class="fa-solid fa-file-invoice-dollar text-emerald-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 text-sm text-ink/35">Saldo pendiente total de clientes</div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-ink/8 ledger-tab pl-8 pr-6 py-6 flex flex-col hover-lift rise-in [animation-delay:270ms]">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium text-ink/50 mb-1">Cuentas por Pagar</p>
                            <h2 id="kpi-cxp" class="text-3xl font-serif font-semibold text-ink tabular-nums">Cargando…</h2>
                        </div>
                        <div class="p-3 bg-copper/10 rounded-lg">
                            <i class="fa-solid fa-hand-holding-dollar text-copper text-xl"></i>
                        </div>
                    </div>
                    <div id="kpi-cxp-detalle" class="mt-4 text-sm text-ink/35">Calculando composición…</div>
                </div>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <div class="bg-white rounded-xl shadow-sm border border-ink/8 overflow-hidden rise-in [animation-delay:370ms]">
                    <div class="ledger-tab pl-8 pr-6 py-4 flex justify-between items-center">
                        <h3 class="font-serif text-lg text-ink flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600 text-sm"></i>
                            Proyectos a Vencer <span class="text-ink/35 font-sans text-xs font-normal">· 7 días</span>
                        </h3>
                        <a href="index.php?action=proyectos" class="text-xs text-ink/40 hover:text-copper font-medium transition">Ver módulo</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-[11px] text-ink/40 uppercase tracking-wider border-b border-ink/8">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Proyecto / Cliente</th>
                                    <th class="px-6 py-3 font-medium">Entrega</th>
                                    <th class="px-6 py-3 font-medium">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-proyectos-vencer" class="divide-y divide-ink/6">
                                <tr><td colspan="3" class="px-6 py-8 text-center text-ink/30">Cargando proyectos…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-ink/8 overflow-hidden rise-in [animation-delay:420ms]">
                    <div class="ledger-tab pl-8 pr-6 py-4 flex justify-between items-center">
                        <h3 class="font-serif text-lg text-ink flex items-center gap-2">
                            <i class="fa-solid fa-boxes-packing text-copper text-sm"></i>
                            Vencimientos de Proveedores
                        </h3>
                        <?php if ($canViewFinancials): ?>
                        <a href="index.php?action=finanzas" class="text-xs text-ink/40 hover:text-copper font-medium transition">Ver finanzas</a>
                        <?php endif; ?>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-[11px] text-ink/40 uppercase tracking-wider border-b border-ink/8">
                                <tr>
                                    <th class="px-6 py-3 font-medium">Proveedor</th>
                                    <th class="px-6 py-3 font-medium">Artículo / Ref</th>
                                    <th class="px-6 py-3 font-medium">Fecha Límite</th>
                                    <th class="px-6 py-3 font-medium">Atraso</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-vencimientos-proveedor" class="divide-y divide-ink/6">
                                <tr><td colspan="3" class="px-6 py-8 text-center text-ink/30">Cargando vencimientos…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-ink/8 overflow-hidden mb-8 rise-in [animation-delay:470ms]">
                <div class="ledger-tab pl-8 pr-6 py-4 flex justify-between items-center">
                    <h3 class="font-serif text-lg text-ink flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-red-500 text-sm"></i>
                        Artículos A Medida sin Tareas Asignadas
                    </h3>
                    <a href="index.php?action=proyectos" class="text-xs text-ink/40 hover:text-copper font-medium transition">Ver proyectos</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-[11px] text-ink/40 uppercase tracking-wider border-b border-ink/8">
                            <tr>
                                <th class="px-6 py-3 font-medium">Artículo</th>
                                <th class="px-6 py-3 font-medium">Proyecto / Cliente</th>
                                <th class="px-6 py-3 font-medium">Fecha Creación</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-sin-tareas" class="divide-y divide-ink/6">
                            <tr><td colspan="3" class="px-6 py-8 text-center text-ink/30">Cargando…</td></tr>
                        </tbody>
                    </table>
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
            if (e.includes('PRODUCCION')) return 'bg-blue-50 text-blue-700';
            if (e.includes('INICIAR')) return 'bg-amber-50 text-amber-700';
            if (e.includes('TERMINADO')) return 'bg-emerald-50 text-emerald-700';
            return 'bg-ink/5 text-ink/60';
        }

        function badgeProveedorFecha(dateStr) {
            const days = diffDays(dateStr);
            if (days <= 1) return 'text-red-600 font-medium';
            if (days <= 3) return 'text-amber-600 font-medium';
            return 'text-ink/60';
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

        function pintarVariacion(elId, variacion) {
            const el = document.getElementById(elId);
            const icon = variacion >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down';
            const color = variacion >= 0 ? 'text-green-600' : 'text-red-600';
            el.className = `${color} font-medium flex items-center gap-1`;
            el.innerHTML = `<i class="fa-solid ${icon}"></i> ${variacion}%`;
        }

        async function loadResumen(mes) {
            const url = mes
                ? `controllers/DashboardController.php?op=resumen_general&mes=${encodeURIComponent(mes)}`
                : 'controllers/DashboardController.php?op=resumen_general';
            const res = await getJson(url);
            const d = res.data;

            document.getElementById('kpi-ventas').textContent = fmtMoney.format(d.ventas_mes || 0);
            pintarVariacion('kpi-ventas-variacion', Number(d.variacion_ventas || 0));

            document.getElementById('kpi-ingresos').textContent = fmtMoney.format(d.ingresos_mes || 0);
            pintarVariacion('kpi-ingresos-variacion', Number(d.variacion_ingresos || 0));

            document.getElementById('kpi-proyectos').textContent = d.proyectos_activos || 0;
            document.getElementById('kpi-proyectos-detalle').textContent = `${d.proyectos_por_iniciar || 0} por iniciar | ${d.proyectos_en_produccion || 0} en producción | ${d.proyectos_terminados || 0} terminados`;

            document.getElementById('kpi-cxc').textContent = fmtMoney.format(d.total_por_cobrar || 0);
            document.getElementById('kpi-cxp').textContent = fmtMoney.format(d.total_por_pagar || 0);
            document.getElementById('kpi-cxp-detalle').textContent = `Terminadas: ${fmtMoney.format(d.saldo_tareas_terminadas || 0)} | Por terminar: ${fmtMoney.format(d.saldo_tareas_por_terminar || 0)} | Externas: ${fmtMoney.format(d.total_deuda_externa || 0)}`;
        }

        async function loadProyectosPorVencer() {
            const res = await getJson('controllers/DashboardController.php?op=proyectos_por_vencer');
            const tbody = document.getElementById('tabla-proyectos-vencer');
            const rows = res.data || [];

            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="3" class="px-6 py-8 text-center text-ink/30">No hay proyectos próximos a vencer en los próximos 7 días.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(row => `
                <tr class="hover:bg-copper/5 transition cursor-pointer" onclick="window.location.href='index.php?action=proyecto_form&id=${row.id}'">
                    <td class="px-6 py-4">
                        <p class="font-medium text-ink">${escapeHtml(row.codigo_pry || 'Sin código')}</p>
                        <p class="text-ink/45 text-xs mt-0.5">${escapeHtml(row.cliente || 'Sin cliente')}</p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="${diffDays(row.fecha_entrega_prometida) <= 1 ? 'text-red-600 font-medium' : 'text-ink/70'}">${humanizeDue(row.fecha_entrega_prometida)}</span>
                        <p class="text-xs text-ink/35 mt-0.5">${formatShortDate(row.fecha_entrega_prometida)}</p>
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
                tbody.innerHTML = '<tr><td colspan="4" class="px-6 py-8 text-center text-ink/30">No hay vencimientos de proveedores en los próximos 7 días.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(row => {
                const diasAtraso = parseInt(row.dias_atraso || 0);
                const atrasoBadge = diasAtraso > 0
                    ? `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-50 text-red-700">+${diasAtraso} día${diasAtraso === 1 ? '' : 's'}</span>`
                    : '<span class="text-ink/25 text-xs">—</span>';

                return `
                <tr class="hover:bg-copper/5 transition cursor-pointer" onclick="window.location.href='index.php?action=proyecto_form&id=${row.proyecto_id}'">
                    <td class="px-6 py-4">
                        <p class="font-medium text-ink">${escapeHtml(row.proveedor || 'Sin proveedor')}</p>
                        <p class="text-ink/45 text-xs mt-0.5">${escapeHtml(row.estado_tarea || '---')}</p>
                    </td>
                    <td class="px-6 py-4 text-ink/60">
                        <p>${escapeHtml(row.articulo_ref || '---')}</p>
                        <p class="text-xs text-ink/35 mt-0.5">${escapeHtml(row.codigo_pry || 'Sin proyecto')}</p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="${badgeProveedorFecha(row.fecha_limite)}">${humanizeDue(row.fecha_limite)}</span>
                        <p class="text-xs text-ink/35 mt-0.5">${formatShortDate(row.fecha_limite)}</p>
                    </td>
                    <td class="px-6 py-4">${atrasoBadge}</td>
                </tr>
            `;
            }).join('');
        }

        async function loadArticulosSinTareas() {
            const res = await getJson('controllers/DashboardController.php?op=articulos_sin_tareas');
            const tbody = document.getElementById('tabla-sin-tareas');
            const rows = res.data || [];

            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="3" class="px-6 py-8 text-center text-ink/30">Todos los artículos A medida tienen tareas asignadas.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(row => `
                <tr class="hover:bg-copper/5 transition cursor-pointer" onclick="window.location.href='index.php?action=proyecto_form&id=${row.proyecto_id}'">
                    <td class="px-6 py-4">
                        <p class="font-medium text-ink">${escapeHtml(row.nombre_producto || 'Sin nombre')}</p>
                        ${row.observaciones_producto ? `<p class="text-xs text-ink/35 mt-0.5">${escapeHtml(row.observaciones_producto)}</p>` : ''}
                    </td>
                    <td class="px-6 py-4">
                        <p class="font-medium text-ink">${escapeHtml(row.codigo_pry || 'Sin código')}</p>
                        <p class="text-xs text-ink/35 mt-0.5">${escapeHtml(row.cliente || 'Sin cliente')}</p>
                    </td>
                    <td class="px-6 py-4 text-ink/60">${formatShortDate((row.created_at || '').slice(0, 10))}</td>
                </tr>
            `).join('');
        }

        async function loadDashboard() {
            try {
                await Promise.all([
                    ...(CAN_VIEW_FINANCIALS ? [loadResumen(filtroMesEl ? filtroMesEl.value : null)] : []),
                    loadProyectosPorVencer(),
                    loadVencimientosProveedor(),
                    loadArticulosSinTareas()
                ]);
            } catch (error) {
                console.error(error);
                showError(error.message || 'No fue posible cargar el dashboard.');
            }
        }

        const filtroMesEl = document.getElementById('filtro-mes');
        if (filtroMesEl) {
            const hoy = new Date();
            const mesActual = `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}`;
            filtroMesEl.value = mesActual;
            filtroMesEl.max = mesActual;
            filtroMesEl.addEventListener('change', async () => {
                try {
                    await loadResumen(filtroMesEl.value);
                } catch (error) {
                    console.error(error);
                    showError(error.message || 'No fue posible cargar los KPIs del mes seleccionado.');
                }
            });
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
