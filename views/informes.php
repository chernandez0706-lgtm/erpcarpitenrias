<?php
if (!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canViewRentabilidad = can('informes.rentabilidad.view');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <?php $page_title = 'Informes'; include 'partials/head.php'; ?>
    <style>
        /* --- Informes: planilla ledger --- */
        .rep-num { font-variant-numeric: tabular-nums; font-feature-settings: "tnum"; }
        .rep-table thead th { position: sticky; top: 0; z-index: 5; }
        .margin-bar { position: absolute; inset: 0 auto 0 0; opacity: 0.14; z-index: 0; }
        .rep-row:hover { background: #fafaf9; }
        .rep-scroll { scrollbar-width: thin; }
        @media print {
            #sidebar, #mobile-overlay, header, .rep-filtros, .rep-tabs, .no-print { display: none !important; }
            .rep-scroll { overflow: visible !important; }
            body { overflow: visible !important; height: auto !important; }
            .rep-panel.hidden { display: none !important; }
        }
    </style>
</head>
<body class="bg-stone-100 text-stone-800 font-sans antialiased h-screen flex flex-row overflow-hidden">
    <?php $page = 'informes'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col h-full overflow-hidden">
        <header class="bg-white border-b border-stone-200 h-16 flex items-center justify-between px-4 lg:hidden z-10 sticky top-0">
            <button onclick="toggleMenu()" class="text-stone-900 focus:outline-none p-2">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <span class="font-serif font-bold text-lg">MetalMadera ERP</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-y-auto">
            <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8">

                <?php if (!$canViewRentabilidad): ?>
                    <div class="bg-white rounded-lg border border-stone-200 p-10 text-center text-stone-400 mt-8">
                        No tenés permiso para ver estos informes.
                    </div>
                <?php else: ?>

                <!-- ENCABEZADO -->
                <div class="border-b-2 border-stone-900 pb-4 mb-5">
                    <div class="flex items-end justify-between gap-4 flex-wrap">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-stone-400 mb-1">Informes</p>
                            <h1 id="rep-titulo" class="font-serif text-3xl lg:text-4xl font-semibold text-stone-900 leading-none">Rentabilidad por trabajo</h1>
                        </div>
                        <button onclick="window.print()" class="text-sm text-stone-600 border border-stone-300 rounded px-3 py-1.5 hover:bg-white hover:border-stone-900 transition flex items-center gap-2 no-print">
                            <i class="fa-solid fa-print"></i> Imprimir
                        </button>
                    </div>
                    <p id="rep-subtitulo" class="text-sm text-stone-500 rep-num mt-1">Cargando…</p>
                </div>

                <!-- PESTAÑAS -->
                <div class="rep-tabs border-b border-stone-200 mb-5 flex gap-6">
                    <button onclick="cambiarTab('rentabilidad')" id="tab-rentabilidad"
                        class="pb-3 -mb-px border-b-2 border-stone-900 text-stone-900 font-semibold text-sm transition">
                        Rentabilidad
                    </button>
                    <button onclick="cambiarTab('atrasos')" id="tab-atrasos"
                        class="pb-3 -mb-px border-b-2 border-transparent text-stone-400 hover:text-stone-700 font-semibold text-sm transition">
                        Trabajos atrasados
                    </button>
                    <button onclick="cambiarTab('ventas')" id="tab-ventas"
                        class="pb-3 -mb-px border-b-2 border-transparent text-stone-400 hover:text-stone-700 font-semibold text-sm transition">
                        Ventas por cliente
                    </button>
                    <button onclick="cambiarTab('compras')" id="tab-compras"
                        class="pb-3 -mb-px border-b-2 border-transparent text-stone-400 hover:text-stone-700 font-semibold text-sm transition">
                        Compras por proveedor
                    </button>
                    <button onclick="cambiarTab('inventario')" id="tab-inventario"
                        class="pb-3 -mb-px border-b-2 border-transparent text-stone-400 hover:text-stone-700 font-semibold text-sm transition">
                        Inventario
                    </button>
                </div>

                <!-- =================== PANEL RENTABILIDAD =================== -->
                <section id="panel-rentabilidad" class="rep-panel">
                    <div class="rep-filtros bg-white border border-stone-200 rounded-lg p-4 mb-5 no-print">
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Desde</label>
                                <input id="r-desde" type="date" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Hasta</label>
                                <input id="r-hasta" type="date" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Cliente</label>
                                <select id="r-cliente" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm bg-white focus:outline-none focus:border-stone-900"><option value="">Todos</option></select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Categoría</label>
                                <select id="r-categoria" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm bg-white focus:outline-none focus:border-stone-900"><option value="">Todas</option></select>
                            </div>
                            <div class="col-span-2 md:col-span-1">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Buscar</label>
                                <input id="r-q" type="text" placeholder="Producto o cliente…" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div class="col-span-2 md:col-span-3 lg:col-span-1 flex gap-2">
                                <button onclick="aplicarRent()" class="flex-1 bg-stone-900 text-white text-sm font-semibold rounded px-3 py-2 hover:bg-stone-700 transition">Aplicar</button>
                                <button onclick="limpiarRent()" class="text-sm text-stone-500 border border-stone-300 rounded px-3 py-2 hover:bg-stone-50 transition" title="Limpiar"><i class="fa-solid fa-arrow-rotate-left"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-stone-200 border border-stone-200 rounded-lg overflow-hidden mb-5">
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Venta</p><p id="rk-venta" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Costo</p><p id="rk-costo" class="rep-num text-xl font-semibold text-stone-500">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Margen</p><p id="rk-margen" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Margen %</p><p id="rk-pct" class="rep-num text-xl font-bold">—</p></div>
                    </div>

                    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                        <div class="rep-scroll overflow-x-auto">
                            <table class="rep-table w-full text-sm border-collapse min-w-[820px]">
                                <thead><tr class="bg-stone-900 text-stone-100 text-left">
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider whitespace-nowrap">Fecha</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Cliente</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Producto</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider whitespace-nowrap">Categoría</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Venta</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Costo</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Margen</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap w-28">Margen %</th>
                                </tr></thead>
                                <tbody id="r-body" class="divide-y divide-stone-100"><tr><td colspan="8" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr></tbody>
                                <tfoot id="r-foot" class="hidden"><tr class="bg-stone-50 border-t-2 border-stone-900 font-semibold">
                                    <td colspan="4" class="px-3 py-2.5 text-[11px] uppercase tracking-wider text-stone-500">Totales</td>
                                    <td id="rf-venta" class="px-3 py-2.5 text-right rep-num"></td>
                                    <td id="rf-costo" class="px-3 py-2.5 text-right rep-num text-stone-500"></td>
                                    <td id="rf-margen" class="px-3 py-2.5 text-right rep-num"></td>
                                    <td id="rf-pct" class="px-3 py-2.5 text-right rep-num"></td>
                                </tr></tfoot>
                            </table>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-3 leading-relaxed">El costo es el costo real de fabricación (tareas de proveedor), no el estimado. Una fila por línea de producto. «A medida» = producto sin artículo de catálogo.</p>
                </section>

                <!-- =================== PANEL ATRASOS =================== -->
                <section id="panel-atrasos" class="rep-panel hidden">
                    <div class="rep-filtros bg-white border border-stone-200 rounded-lg p-4 mb-5 no-print">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Proveedor</label>
                                <select id="a-proveedor" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm bg-white focus:outline-none focus:border-stone-900"><option value="">Todos</option></select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Estado</label>
                                <select id="a-estado" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm bg-white focus:outline-none focus:border-stone-900">
                                    <option value="">Todos</option>
                                    <option value="Por Iniciar">Por Iniciar</option>
                                    <option value="En Produccion">En Producción</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Buscar</label>
                                <input id="a-q" type="text" placeholder="Tarea, proveedor o cliente…" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div class="flex gap-2">
                                <button onclick="aplicarAtr()" class="flex-1 bg-stone-900 text-white text-sm font-semibold rounded px-3 py-2 hover:bg-stone-700 transition">Aplicar</button>
                                <button onclick="limpiarAtr()" class="text-sm text-stone-500 border border-stone-300 rounded px-3 py-2 hover:bg-stone-50 transition" title="Limpiar"><i class="fa-solid fa-arrow-rotate-left"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-stone-200 border border-stone-200 rounded-lg overflow-hidden mb-5">
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Tareas vencidas</p><p id="ak-total" class="rep-num text-xl font-bold text-red-700">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Proveedores</p><p id="ak-prov" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Peor atraso</p><p id="ak-peor" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Atraso promedio</p><p id="ak-prom" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                    </div>

                    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                        <div class="rep-scroll overflow-x-auto">
                            <table class="rep-table w-full text-sm border-collapse min-w-[860px]">
                                <thead><tr class="bg-stone-900 text-stone-100 text-left">
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Proveedor</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider whitespace-nowrap">Trabajo</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Tarea</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Cliente</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider whitespace-nowrap">Fecha límite</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap w-28">Días vencida</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider whitespace-nowrap">Estado</th>
                                </tr></thead>
                                <tbody id="a-body" class="divide-y divide-stone-100"><tr><td colspan="7" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-3 leading-relaxed">Tareas con fecha límite vencida que no están terminadas. «Días vencida» = días transcurridos desde la fecha límite hasta hoy.</p>
                </section>

                <!-- =================== PANEL VENTAS POR CLIENTE =================== -->
                <section id="panel-ventas" class="rep-panel hidden">
                    <div class="rep-filtros bg-white border border-stone-200 rounded-lg p-4 mb-5 no-print">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Desde</label>
                                <input id="v-desde" type="date" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Hasta</label>
                                <input id="v-hasta" type="date" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Buscar</label>
                                <input id="v-q" type="text" placeholder="Nombre del cliente…" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div class="flex gap-2">
                                <button onclick="aplicarVen()" class="flex-1 bg-stone-900 text-white text-sm font-semibold rounded px-3 py-2 hover:bg-stone-700 transition">Aplicar</button>
                                <button onclick="limpiarVen()" class="text-sm text-stone-500 border border-stone-300 rounded px-3 py-2 hover:bg-stone-50 transition" title="Limpiar"><i class="fa-solid fa-arrow-rotate-left"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-stone-200 border border-stone-200 rounded-lg overflow-hidden mb-5">
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Clientes</p><p id="vk-clientes" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Venta total</p><p id="vk-venta" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Margen %</p><p id="vk-pct" class="rep-num text-xl font-bold">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Top cliente</p><p id="vk-top" class="text-sm font-semibold text-stone-900 truncate mt-1.5">—</p></div>
                    </div>

                    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                        <div class="rep-scroll overflow-x-auto">
                            <table class="rep-table w-full text-sm border-collapse min-w-[820px]">
                                <thead><tr class="bg-stone-900 text-stone-100 text-left">
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider w-8">#</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Cliente</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Trabajos</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider whitespace-nowrap">Última compra</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap w-40">Venta</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Costo</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Margen</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap w-24">Margen %</th>
                                </tr></thead>
                                <tbody id="v-body" class="divide-y divide-stone-100"><tr><td colspan="8" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr></tbody>
                                <tfoot id="v-foot" class="hidden"><tr class="bg-stone-50 border-t-2 border-stone-900 font-semibold">
                                    <td colspan="4" class="px-3 py-2.5 text-[11px] uppercase tracking-wider text-stone-500">Totales</td>
                                    <td id="vf-venta" class="px-3 py-2.5 text-right rep-num"></td>
                                    <td id="vf-costo" class="px-3 py-2.5 text-right rep-num text-stone-500"></td>
                                    <td id="vf-margen" class="px-3 py-2.5 text-right rep-num"></td>
                                    <td id="vf-pct" class="px-3 py-2.5 text-right rep-num"></td>
                                </tr></tfoot>
                            </table>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-3 leading-relaxed">Ranking de clientes por venta. La barra bajo la venta muestra la participación de cada cliente sobre el total. El costo es el costo real de fabricación.</p>
                </section>

                <!-- =================== PANEL COMPRAS POR PROVEEDOR =================== -->
                <section id="panel-compras" class="rep-panel hidden">
                    <div class="rep-filtros bg-white border border-stone-200 rounded-lg p-4 mb-5 no-print">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Buscar proveedor</label>
                                <input id="c-q" type="text" placeholder="Nombre del proveedor…" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div class="flex gap-2">
                                <button onclick="aplicarCom()" class="flex-1 bg-stone-900 text-white text-sm font-semibold rounded px-3 py-2 hover:bg-stone-700 transition">Aplicar</button>
                                <button onclick="limpiarCom()" class="text-sm text-stone-500 border border-stone-300 rounded px-3 py-2 hover:bg-stone-50 transition" title="Limpiar"><i class="fa-solid fa-arrow-rotate-left"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-stone-200 border border-stone-200 rounded-lg overflow-hidden mb-5">
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Proveedores</p><p id="ck-prov" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Total cargado</p><p id="ck-cargado" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Pagado</p><p id="ck-pagado" class="rep-num text-xl font-semibold text-stone-500">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Saldo pendiente</p><p id="ck-saldo" class="rep-num text-xl font-bold text-red-700">—</p></div>
                    </div>

                    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                        <div class="rep-scroll overflow-x-auto">
                            <table class="rep-table w-full text-sm border-collapse min-w-[900px]">
                                <thead><tr class="bg-stone-900 text-stone-100 text-left">
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider w-8">#</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Proveedor</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Tareas</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap w-40">Fabricación</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Deuda ext.</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Cargado</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Pagado</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Saldo</th>
                                </tr></thead>
                                <tbody id="c-body" class="divide-y divide-stone-100"><tr><td colspan="8" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr></tbody>
                                <tfoot id="c-foot" class="hidden"><tr class="bg-stone-50 border-t-2 border-stone-900 font-semibold">
                                    <td colspan="5" class="px-3 py-2.5 text-[11px] uppercase tracking-wider text-stone-500">Totales</td>
                                    <td id="cf-cargado" class="px-3 py-2.5 text-right rep-num"></td>
                                    <td id="cf-pagado" class="px-3 py-2.5 text-right rep-num text-stone-500"></td>
                                    <td id="cf-saldo" class="px-3 py-2.5 text-right rep-num text-red-700"></td>
                                </tr></tfoot>
                            </table>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-3 leading-relaxed">Cargado = costo de fabricación (tareas) + deudas externas. Saldo = cargado − pagado. La barra bajo «Cargado» muestra la participación del proveedor sobre el total. Espejo del módulo Cuentas por Pagar.</p>
                </section>

                <!-- =================== PANEL INVENTARIO =================== -->
                <section id="panel-inventario" class="rep-panel hidden">
                    <div class="rep-filtros bg-white border border-stone-200 rounded-lg p-4 mb-5 no-print">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Buscar</label>
                                <input id="i-q" type="text" placeholder="Artículo o categoría…" class="w-full border border-stone-300 rounded px-2.5 py-2 text-sm focus:outline-none focus:border-stone-900">
                            </div>
                            <div class="flex gap-2">
                                <button onclick="aplicarInv()" class="flex-1 bg-stone-900 text-white text-sm font-semibold rounded px-3 py-2 hover:bg-stone-700 transition">Aplicar</button>
                                <button onclick="limpiarInv()" class="text-sm text-stone-500 border border-stone-300 rounded px-3 py-2 hover:bg-stone-50 transition" title="Limpiar"><i class="fa-solid fa-arrow-rotate-left"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-stone-200 border border-stone-200 rounded-lg overflow-hidden mb-5">
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Artículos</p><p id="ik-art" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Unidades</p><p id="ik-uni" class="rep-num text-xl font-semibold text-stone-900">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Valor a costo</p><p id="ik-costo" class="rep-num text-xl font-semibold text-stone-500">—</p></div>
                        <div class="bg-white px-4 py-3"><p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Valor a precio</p><p id="ik-precio" class="rep-num text-xl font-bold text-stone-900">—</p></div>
                    </div>

                    <div class="bg-white border border-stone-200 rounded-lg overflow-hidden">
                        <div class="rep-scroll overflow-x-auto">
                            <table class="rep-table w-full text-sm border-collapse min-w-[860px]">
                                <thead><tr class="bg-stone-900 text-stone-100 text-left">
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider">Artículo</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider whitespace-nowrap">Categoría</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap w-32">Stock</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Costo unit.</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Precio unit.</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Valor costo</th>
                                    <th class="px-3 py-2.5 font-semibold text-[11px] uppercase tracking-wider text-right whitespace-nowrap">Valor precio</th>
                                </tr></thead>
                                <tbody id="i-body" class="divide-y divide-stone-100"><tr><td colspan="7" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr></tbody>
                                <tfoot id="i-foot" class="hidden"><tr class="bg-stone-50 border-t-2 border-stone-900 font-semibold">
                                    <td colspan="2" class="px-3 py-2.5 text-[11px] uppercase tracking-wider text-stone-500">Totales</td>
                                    <td id="if-uni" class="px-3 py-2.5 text-right rep-num"></td>
                                    <td colspan="2"></td>
                                    <td id="if-costo" class="px-3 py-2.5 text-right rep-num text-stone-500"></td>
                                    <td id="if-precio" class="px-3 py-2.5 text-right rep-num"></td>
                                </tr></tfoot>
                            </table>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-3 leading-relaxed">Artículos de catálogo que manejan inventario, ordenados por stock ascendente (el más bajo arriba). Valorización = stock × costo (o × precio). La barra muestra el nivel de stock relativo al artículo con más existencias.</p>
                </section>

                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        const CAN_VIEW = <?php echo $canViewRentabilidad ? 'true' : 'false'; ?>;
        const fmt = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
        const fmtDate = iso => { if (!iso) return '—'; const [y, m, d] = iso.split('-'); return `${d}/${m}/${y.slice(2)}`; };
        function escapeHTML(str = '') { return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m])); }

        let tabActual = 'rentabilidad';
        const rentCargado = { done: false };
        const atrCargado = { done: false };
        const venCargado = { done: false };
        const comCargado = { done: false };
        const invCargado = { done: false };

        function margenTono(pct) {
            if (pct >= 40) return { text: 'text-emerald-700', bar: 'bg-emerald-500' };
            if (pct >= 15) return { text: 'text-amber-700', bar: 'bg-amber-500' };
            return { text: 'text-red-700', bar: 'bg-red-500' };
        }
        // Semáforo de atraso: cuanto más días, más rojo.
        function atrasoTono(dias) {
            if (dias >= 30) return { text: 'text-red-700', bar: 'bg-red-500' };
            if (dias >= 8) return { text: 'text-amber-700', bar: 'bg-amber-500' };
            return { text: 'text-stone-700', bar: 'bg-stone-400' };
        }
        function estadoChip(estado) {
            const map = { 'Por Iniciar': 'bg-stone-100 text-stone-600', 'En Produccion': 'bg-blue-50 text-blue-700' };
            const label = estado === 'En Produccion' ? 'En Producción' : estado;
            return `<span class="inline-block text-[11px] px-2 py-0.5 rounded-full ${map[estado] || 'bg-stone-100 text-stone-600'}">${escapeHTML(label)}</span>`;
        }

        async function poblarSelect(url, sel, valueKey, labelKey) {
            try {
                const res = await fetch(url); const items = await res.json();
                if (!Array.isArray(items)) return;
                items.forEach(it => { const o = document.createElement('option'); o.value = it[valueKey]; o.textContent = it[labelKey]; sel.appendChild(o); });
            } catch (e) { console.error('Error filtro', url, e); }
        }

        function cambiarTab(tab) {
            tabActual = tab;
            document.getElementById('panel-rentabilidad').classList.toggle('hidden', tab !== 'rentabilidad');
            document.getElementById('panel-atrasos').classList.toggle('hidden', tab !== 'atrasos');
            document.getElementById('panel-ventas').classList.toggle('hidden', tab !== 'ventas');
            document.getElementById('panel-compras').classList.toggle('hidden', tab !== 'compras');
            document.getElementById('panel-inventario').classList.toggle('hidden', tab !== 'inventario');
            const tabCls = activo => `pb-3 -mb-px border-b-2 font-semibold text-sm transition ${activo ? 'border-stone-900 text-stone-900' : 'border-transparent text-stone-400 hover:text-stone-700'}`;
            document.getElementById('tab-rentabilidad').className = tabCls(tab === 'rentabilidad');
            document.getElementById('tab-atrasos').className = tabCls(tab === 'atrasos');
            document.getElementById('tab-ventas').className = tabCls(tab === 'ventas');
            document.getElementById('tab-compras').className = tabCls(tab === 'compras');
            document.getElementById('tab-inventario').className = tabCls(tab === 'inventario');
            const titulos = { rentabilidad: 'Rentabilidad por trabajo', atrasos: 'Trabajos atrasados', ventas: 'Ventas por cliente', compras: 'Compras por proveedor', inventario: 'Inventario' };
            document.getElementById('rep-titulo').innerText = titulos[tab];
            if (tab === 'atrasos' && !atrCargado.done) { atrCargado.done = true; cargarAtrasos(); }
            if (tab === 'ventas' && !venCargado.done) { venCargado.done = true; cargarVentas(); }
            if (tab === 'compras' && !comCargado.done) { comCargado.done = true; cargarCompras(); }
            if (tab === 'inventario' && !invCargado.done) { invCargado.done = true; cargarInventario(); }
        }

        /* ---------- RENTABILIDAD ---------- */
        let filtroR = { desde: '', hasta: '', cliente_id: '', categoria: '', q: '' };

        async function cargarRent() {
            const body = document.getElementById('r-body');
            body.innerHTML = `<tr><td colspan="8" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr>`;
            try {
                const params = new URLSearchParams();
                Object.entries(filtroR).forEach(([k, v]) => { if (v) params.set(k, v); });
                const res = await fetch(`controllers/InformesController.php?op=rentabilidad&${params.toString()}`);
                const data = await res.json();
                if (data.error) throw new Error(data.error);
                renderRent(data);
            } catch (e) {
                body.innerHTML = `<tr><td colspan="8" class="px-3 py-6 text-center text-red-600 text-sm">${escapeHTML(e.message || 'Error')}</td></tr>`;
                document.getElementById('r-foot').classList.add('hidden');
            }
        }

        function renderRent(data) {
            const k = data.kpis || {}, filas = data.filas || [];
            document.getElementById('rk-venta').innerText = fmt.format(k.venta || 0);
            document.getElementById('rk-costo').innerText = fmt.format(k.costo || 0);
            document.getElementById('rk-margen').innerText = fmt.format(k.margen || 0);
            const pk = document.getElementById('rk-pct'); pk.innerText = `${k.margen_pct || 0}%`;
            pk.className = `rep-num text-xl font-bold ${margenTono(k.margen_pct || 0).text}`;

            if (tabActual === 'rentabilidad') {
                const periodo = (filtroR.desde || filtroR.hasta)
                    ? `Periodo: ${filtroR.desde ? fmtDate(filtroR.desde) : 'inicio'} — ${filtroR.hasta ? fmtDate(filtroR.hasta) : 'hoy'}`
                    : 'Periodo: histórico completo';
                document.getElementById('rep-subtitulo').innerText = `${periodo}  ·  ${k.filas || 0} línea(s) de producto`;
            }

            const body = document.getElementById('r-body'), foot = document.getElementById('r-foot');
            if (!filas.length) { body.innerHTML = `<tr><td colspan="8" class="px-3 py-10 text-center text-stone-400">Sin resultados.</td></tr>`; foot.classList.add('hidden'); return; }

            body.innerHTML = filas.map(f => {
                const t = margenTono(f.margen_pct), ancho = Math.max(0, Math.min(100, f.margen_pct));
                return `<tr class="rep-row">
                    <td class="px-3 py-2 whitespace-nowrap text-stone-500 rep-num">${fmtDate(f.fecha)}</td>
                    <td class="px-3 py-2 text-stone-800">${escapeHTML(f.cliente || '—')}</td>
                    <td class="px-3 py-2 text-stone-800">${escapeHTML(f.producto || '—')}</td>
                    <td class="px-3 py-2 whitespace-nowrap"><span class="inline-block text-[11px] px-2 py-0.5 rounded-full bg-stone-100 text-stone-600">${escapeHTML(f.categoria)}</span></td>
                    <td class="px-3 py-2 text-right rep-num text-stone-900">${fmt.format(f.venta)}</td>
                    <td class="px-3 py-2 text-right rep-num text-stone-500">${fmt.format(f.costo)}</td>
                    <td class="px-3 py-2 text-right rep-num ${t.text}">${fmt.format(f.margen)}</td>
                    <td class="px-3 py-2 text-right relative overflow-hidden"><span class="margin-bar ${t.bar}" style="width:${ancho}%"></span><span class="relative rep-num font-semibold ${t.text}">${f.margen_pct}%</span></td>
                </tr>`;
            }).join('');
            document.getElementById('rf-venta').innerText = fmt.format(k.venta || 0);
            document.getElementById('rf-costo').innerText = fmt.format(k.costo || 0);
            document.getElementById('rf-margen').innerText = fmt.format(k.margen || 0);
            const fp = document.getElementById('rf-pct'); fp.innerText = `${k.margen_pct || 0}%`;
            fp.className = `px-3 py-2.5 text-right rep-num ${margenTono(k.margen_pct || 0).text}`;
            foot.classList.remove('hidden');
        }

        function aplicarRent() {
            filtroR = { desde: r('r-desde'), hasta: r('r-hasta'), cliente_id: r('r-cliente'), categoria: r('r-categoria'), q: r('r-q').trim() };
            cargarRent();
        }
        function limpiarRent() { ['r-desde','r-hasta','r-cliente','r-categoria','r-q'].forEach(id => document.getElementById(id).value = ''); filtroR = { desde:'',hasta:'',cliente_id:'',categoria:'',q:'' }; cargarRent(); }

        /* ---------- ATRASOS ---------- */
        let filtroA = { proveedor_id: '', estado: '', q: '' };

        async function cargarAtrasos() {
            const body = document.getElementById('a-body');
            body.innerHTML = `<tr><td colspan="7" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr>`;
            try {
                const params = new URLSearchParams();
                Object.entries(filtroA).forEach(([k, v]) => { if (v) params.set(k, v); });
                const res = await fetch(`controllers/InformesController.php?op=atrasos&${params.toString()}`);
                const data = await res.json();
                if (data.error) throw new Error(data.error);
                renderAtrasos(data);
            } catch (e) {
                body.innerHTML = `<tr><td colspan="7" class="px-3 py-6 text-center text-red-600 text-sm">${escapeHTML(e.message || 'Error')}</td></tr>`;
            }
        }

        function renderAtrasos(data) {
            const k = data.kpis || {}, filas = data.filas || [];
            document.getElementById('ak-total').innerText = k.total || 0;
            document.getElementById('ak-prov').innerText = k.proveedores || 0;
            document.getElementById('ak-peor').innerText = `${k.peor || 0} d`;
            document.getElementById('ak-prom').innerText = `${k.promedio || 0} d`;

            if (tabActual === 'atrasos') {
                document.getElementById('rep-subtitulo').innerText = `Al ${fmtDate(new Date().toISOString().slice(0,10))}  ·  ${k.total || 0} tarea(s) vencida(s) sin terminar`;
            }

            const body = document.getElementById('a-body');
            if (!filas.length) { body.innerHTML = `<tr><td colspan="7" class="px-3 py-10 text-center text-stone-400">Sin trabajos atrasados. 🎉</td></tr>`; return; }

            body.innerHTML = filas.map(f => {
                const t = atrasoTono(f.dias_vencida), ancho = Math.max(4, Math.min(100, f.dias_vencida));
                return `<tr class="rep-row">
                    <td class="px-3 py-2 text-stone-800 font-medium">${escapeHTML(f.proveedor || '—')}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-stone-500 rep-num">${escapeHTML(f.codigo_pry || '—')}</td>
                    <td class="px-3 py-2 text-stone-800">${escapeHTML(f.tarea || '—')}</td>
                    <td class="px-3 py-2 text-stone-600">${escapeHTML(f.cliente || '—')}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-stone-500 rep-num">${fmtDate(f.fecha_limite)}</td>
                    <td class="px-3 py-2 text-right relative overflow-hidden"><span class="margin-bar ${t.bar}" style="width:${ancho}%"></span><span class="relative rep-num font-bold ${t.text}">+${f.dias_vencida} d</span></td>
                    <td class="px-3 py-2 whitespace-nowrap">${estadoChip(f.estado)}</td>
                </tr>`;
            }).join('');
        }

        function aplicarAtr() {
            filtroA = { proveedor_id: r('a-proveedor'), estado: r('a-estado'), q: r('a-q').trim() };
            cargarAtrasos();
        }
        function limpiarAtr() { ['a-proveedor','a-estado','a-q'].forEach(id => document.getElementById(id).value = ''); filtroA = { proveedor_id:'',estado:'',q:'' }; cargarAtrasos(); }

        /* ---------- VENTAS POR CLIENTE ---------- */
        let filtroV = { desde: '', hasta: '', q: '' };

        async function cargarVentas() {
            const body = document.getElementById('v-body');
            body.innerHTML = `<tr><td colspan="8" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr>`;
            try {
                const params = new URLSearchParams();
                Object.entries(filtroV).forEach(([k, v]) => { if (v) params.set(k, v); });
                const res = await fetch(`controllers/InformesController.php?op=ventas_cliente&${params.toString()}`);
                const data = await res.json();
                if (data.error) throw new Error(data.error);
                renderVentas(data);
            } catch (e) {
                body.innerHTML = `<tr><td colspan="8" class="px-3 py-6 text-center text-red-600 text-sm">${escapeHTML(e.message || 'Error')}</td></tr>`;
                document.getElementById('v-foot').classList.add('hidden');
            }
        }

        function renderVentas(data) {
            const k = data.kpis || {}, filas = data.filas || [];
            document.getElementById('vk-clientes').innerText = k.clientes || 0;
            document.getElementById('vk-venta').innerText = fmt.format(k.venta || 0);
            const pk = document.getElementById('vk-pct'); pk.innerText = `${k.margen_pct || 0}%`;
            pk.className = `rep-num text-xl font-bold ${margenTono(k.margen_pct || 0).text}`;
            document.getElementById('vk-top').innerText = k.top_cliente || '—';

            if (tabActual === 'ventas') {
                const periodo = (filtroV.desde || filtroV.hasta)
                    ? `Periodo: ${filtroV.desde ? fmtDate(filtroV.desde) : 'inicio'} — ${filtroV.hasta ? fmtDate(filtroV.hasta) : 'hoy'}`
                    : 'Periodo: histórico completo';
                document.getElementById('rep-subtitulo').innerText = `${periodo}  ·  ${k.clientes || 0} cliente(s)`;
            }

            const body = document.getElementById('v-body'), foot = document.getElementById('v-foot');
            if (!filas.length) { body.innerHTML = `<tr><td colspan="8" class="px-3 py-10 text-center text-stone-400">Sin resultados.</td></tr>`; foot.classList.add('hidden'); return; }

            body.innerHTML = filas.map((f, i) => {
                const t = margenTono(f.margen_pct), ancho = Math.max(2, Math.min(100, f.participacion));
                return `<tr class="rep-row">
                    <td class="px-3 py-2 text-stone-400 rep-num">${i + 1}</td>
                    <td class="px-3 py-2 text-stone-800 font-medium">${escapeHTML(f.cliente || '—')}</td>
                    <td class="px-3 py-2 text-right rep-num text-stone-600">${f.trabajos}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-stone-500 rep-num">${fmtDate(f.ultima_compra)}</td>
                    <td class="px-3 py-2 text-right relative overflow-hidden"><span class="margin-bar bg-stone-900" style="width:${ancho}%"></span><span class="relative rep-num font-semibold text-stone-900">${fmt.format(f.venta)}</span></td>
                    <td class="px-3 py-2 text-right rep-num text-stone-500">${fmt.format(f.costo)}</td>
                    <td class="px-3 py-2 text-right rep-num ${t.text}">${fmt.format(f.margen)}</td>
                    <td class="px-3 py-2 text-right rep-num font-semibold ${t.text}">${f.margen_pct}%</td>
                </tr>`;
            }).join('');
            document.getElementById('vf-venta').innerText = fmt.format(k.venta || 0);
            document.getElementById('vf-costo').innerText = fmt.format(k.costo || 0);
            document.getElementById('vf-margen').innerText = fmt.format(k.margen || 0);
            const fp = document.getElementById('vf-pct'); fp.innerText = `${k.margen_pct || 0}%`;
            fp.className = `px-3 py-2.5 text-right rep-num ${margenTono(k.margen_pct || 0).text}`;
            foot.classList.remove('hidden');
        }

        function aplicarVen() {
            filtroV = { desde: r('v-desde'), hasta: r('v-hasta'), q: r('v-q').trim() };
            cargarVentas();
        }
        function limpiarVen() { ['v-desde','v-hasta','v-q'].forEach(id => document.getElementById(id).value = ''); filtroV = { desde:'',hasta:'',q:'' }; cargarVentas(); }

        /* ---------- COMPRAS POR PROVEEDOR ---------- */
        let filtroC = { q: '' };

        async function cargarCompras() {
            const body = document.getElementById('c-body');
            body.innerHTML = `<tr><td colspan="8" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr>`;
            try {
                const params = new URLSearchParams();
                if (filtroC.q) params.set('q', filtroC.q);
                const res = await fetch(`controllers/InformesController.php?op=compras_proveedor&${params.toString()}`);
                const data = await res.json();
                if (data.error) throw new Error(data.error);
                renderCompras(data);
            } catch (e) {
                body.innerHTML = `<tr><td colspan="8" class="px-3 py-6 text-center text-red-600 text-sm">${escapeHTML(e.message || 'Error')}</td></tr>`;
                document.getElementById('c-foot').classList.add('hidden');
            }
        }

        function renderCompras(data) {
            const k = data.kpis || {}, filas = data.filas || [];
            document.getElementById('ck-prov').innerText = k.proveedores || 0;
            document.getElementById('ck-cargado').innerText = fmt.format(k.cargado || 0);
            document.getElementById('ck-pagado').innerText = fmt.format(k.pagado || 0);
            document.getElementById('ck-saldo').innerText = fmt.format(k.saldo || 0);

            if (tabActual === 'compras') {
                document.getElementById('rep-subtitulo').innerText = `${k.proveedores || 0} proveedor(es) con movimiento  ·  saldo pendiente ${fmt.format(k.saldo || 0)}`;
            }

            const body = document.getElementById('c-body'), foot = document.getElementById('c-foot');
            if (!filas.length) { body.innerHTML = `<tr><td colspan="8" class="px-3 py-10 text-center text-stone-400">Sin resultados.</td></tr>`; foot.classList.add('hidden'); return; }

            body.innerHTML = filas.map((f, i) => {
                const ancho = Math.max(2, Math.min(100, f.participacion));
                const saldoCls = f.saldo > 0 ? 'text-red-700' : 'text-emerald-700';
                return `<tr class="rep-row">
                    <td class="px-3 py-2 text-stone-400 rep-num">${i + 1}</td>
                    <td class="px-3 py-2 text-stone-800 font-medium">${escapeHTML(f.proveedor || '—')}</td>
                    <td class="px-3 py-2 text-right rep-num text-stone-600">${f.tareas}</td>
                    <td class="px-3 py-2 text-right relative overflow-hidden"><span class="margin-bar bg-stone-900" style="width:${ancho}%"></span><span class="relative rep-num text-stone-900">${fmt.format(f.fabricacion)}</span></td>
                    <td class="px-3 py-2 text-right rep-num text-stone-500">${f.deuda_externa ? fmt.format(f.deuda_externa) : '—'}</td>
                    <td class="px-3 py-2 text-right rep-num font-semibold text-stone-900">${fmt.format(f.cargado)}</td>
                    <td class="px-3 py-2 text-right rep-num text-stone-500">${fmt.format(f.pagado)}</td>
                    <td class="px-3 py-2 text-right rep-num font-semibold ${saldoCls}">${fmt.format(f.saldo)}</td>
                </tr>`;
            }).join('');
            document.getElementById('cf-cargado').innerText = fmt.format(k.cargado || 0);
            document.getElementById('cf-pagado').innerText = fmt.format(k.pagado || 0);
            document.getElementById('cf-saldo').innerText = fmt.format(k.saldo || 0);
            foot.classList.remove('hidden');
        }

        function aplicarCom() { filtroC = { q: r('c-q').trim() }; cargarCompras(); }
        function limpiarCom() { document.getElementById('c-q').value = ''; filtroC = { q: '' }; cargarCompras(); }

        /* ---------- INVENTARIO ---------- */
        let filtroI = { q: '' };

        async function cargarInventario() {
            const body = document.getElementById('i-body');
            body.innerHTML = `<tr><td colspan="7" class="px-3 py-10 text-center text-stone-400 animate-pulse">Cargando…</td></tr>`;
            try {
                const params = new URLSearchParams();
                if (filtroI.q) params.set('q', filtroI.q);
                const res = await fetch(`controllers/InformesController.php?op=inventario&${params.toString()}`);
                const data = await res.json();
                if (data.error) throw new Error(data.error);
                renderInventario(data);
            } catch (e) {
                body.innerHTML = `<tr><td colspan="7" class="px-3 py-6 text-center text-red-600 text-sm">${escapeHTML(e.message || 'Error')}</td></tr>`;
                document.getElementById('i-foot').classList.add('hidden');
            }
        }

        function renderInventario(data) {
            const k = data.kpis || {}, filas = data.filas || [];
            document.getElementById('ik-art').innerText = k.articulos || 0;
            document.getElementById('ik-uni').innerText = k.unidades || 0;
            document.getElementById('ik-costo').innerText = fmt.format(k.valor_costo || 0);
            document.getElementById('ik-precio').innerText = fmt.format(k.valor_precio || 0);

            if (tabActual === 'inventario') {
                document.getElementById('rep-subtitulo').innerText = `${k.articulos || 0} artículo(s) con inventario  ·  ${k.unidades || 0} unidad(es)  ·  valorizado ${fmt.format(k.valor_precio || 0)}`;
            }

            const body = document.getElementById('i-body'), foot = document.getElementById('i-foot');
            if (!filas.length) { body.innerHTML = `<tr><td colspan="7" class="px-3 py-10 text-center text-stone-400">Sin artículos con inventario.</td></tr>`; foot.classList.add('hidden'); return; }

            body.innerHTML = filas.map(f => {
                const ancho = Math.max(4, Math.min(100, f.stock_pct));
                return `<tr class="rep-row">
                    <td class="px-3 py-2 text-stone-800 font-medium">${escapeHTML(f.nombre || '—')}</td>
                    <td class="px-3 py-2 whitespace-nowrap"><span class="inline-block text-[11px] px-2 py-0.5 rounded-full bg-stone-100 text-stone-600">${escapeHTML(f.categoria)}</span></td>
                    <td class="px-3 py-2 text-right relative overflow-hidden"><span class="margin-bar bg-stone-900" style="width:${ancho}%"></span><span class="relative rep-num font-semibold text-stone-900">${f.stock}</span></td>
                    <td class="px-3 py-2 text-right rep-num text-stone-500">${fmt.format(f.costo)}</td>
                    <td class="px-3 py-2 text-right rep-num text-stone-500">${fmt.format(f.precio)}</td>
                    <td class="px-3 py-2 text-right rep-num text-stone-600">${fmt.format(f.valor_costo)}</td>
                    <td class="px-3 py-2 text-right rep-num font-semibold text-stone-900">${fmt.format(f.valor_precio)}</td>
                </tr>`;
            }).join('');
            document.getElementById('if-uni').innerText = k.unidades || 0;
            document.getElementById('if-costo').innerText = fmt.format(k.valor_costo || 0);
            document.getElementById('if-precio').innerText = fmt.format(k.valor_precio || 0);
            foot.classList.remove('hidden');
        }

        function aplicarInv() { filtroI = { q: r('i-q').trim() }; cargarInventario(); }
        function limpiarInv() { document.getElementById('i-q').value = ''; filtroI = { q: '' }; cargarInventario(); }

        const r = id => document.getElementById(id).value;

        document.addEventListener('DOMContentLoaded', async () => {
            if (!CAN_VIEW) return;
            document.getElementById('r-q').addEventListener('keydown', e => { if (e.key === 'Enter') aplicarRent(); });
            document.getElementById('a-q').addEventListener('keydown', e => { if (e.key === 'Enter') aplicarAtr(); });
            document.getElementById('v-q').addEventListener('keydown', e => { if (e.key === 'Enter') aplicarVen(); });
            document.getElementById('c-q').addEventListener('keydown', e => { if (e.key === 'Enter') aplicarCom(); });
            document.getElementById('i-q').addEventListener('keydown', e => { if (e.key === 'Enter') aplicarInv(); });
            await Promise.all([
                poblarSelect('controllers/InformesController.php?op=clientes', document.getElementById('r-cliente'), 'id', 'nombre'),
                poblarSelect('controllers/InformesController.php?op=categorias', document.getElementById('r-categoria'), 'valor', 'etiqueta'),
                poblarSelect('controllers/InformesController.php?op=proveedores', document.getElementById('a-proveedor'), 'id', 'nombre'),
            ]);
            cargarRent();
        });
    </script>
</body>
</html>
