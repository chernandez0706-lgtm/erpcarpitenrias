<?php
if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canViewCxc = can('finanzas.cxc.view');
$canViewCxp = can('finanzas.cxp.view');
$canRegisterClientPayments = can('finanzas.payments.register');
$canRegisterProviderPayments = can('finanzas.payments.register_provider');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <?php $page_title = 'Finanzas'; include 'partials/head.php'; ?>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex flex-row overflow-hidden">
    <?php $page = 'finanzas'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col h-full overflow-hidden">
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:hidden z-10 sticky top-0">
            <button onclick="toggleMenu()" class="text-gray-900 focus:outline-none p-2">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <span class="font-serif font-bold text-lg">MetalMadera ERP</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="max-w-7xl mx-auto">
                <!-- HEADER DE PÁGINA -->
                <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Finanzas y Cartera</h1>
                        <p class="text-sm text-gray-500 mt-1">Control de ingresos de clientes y pagos autorizados a proveedores.</p>
                    </div>
                    <div class="mt-4 md:mt-0 flex gap-3">
                        <button class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2.5 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-download"></i> Exportar Reporte
                        </button>
                    </div>
                </div>

                <!-- KPIs SUPERIORES -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center justify-between border-l-4 border-l-green-500">
                        <div>
                            <p class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Total por Cobrar (Clientes)</p>
                            <h2 id="kpi-cxc" class="text-3xl font-bold text-gray-900 font-mono tracking-tight">$0</h2>
                            <p id="kpi-cxc-meta" class="text-xs text-gray-400 mt-2 flex items-center gap-1">
                                <i class="fa-solid fa-circle-info"></i> Saldo pendiente de 0 proyectos
                            </p>
                        </div>
                        <div class="p-4 bg-green-50 rounded-full text-green-600">
                            <i class="fa-solid fa-hand-holding-dollar text-2xl"></i>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center justify-between border-l-4 border-l-red-500">
                        <div>
                            <p class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-1">Total por Pagar a Proveedores</p>
                            <h2 id="kpi-cxp" class="text-3xl font-bold text-gray-900 font-mono tracking-tight">$0</h2>
                            <div id="kpi-cxp-meta" class="text-xs text-gray-400 mt-2 space-y-1">
                                <p>Saldo tareas terminadas: $0</p>
                                <p>Saldo tareas por terminar: $0</p>
                            </div>
                        </div>
                        <div class="p-4 bg-red-50 rounded-full text-red-600">
                            <i class="fa-solid fa-file-invoice-dollar text-2xl"></i>
                        </div>
                    </div>
                </div>

                <!-- PESTAÑAS -->
                <div class="border-b border-gray-200 mb-6 flex flex-wrap items-end justify-between gap-3">
                    <nav class="-mb-px flex gap-4 sm:gap-8">
                        <?php if ($canViewCxc): ?>
                        <button onclick="cambiarTab('cxc')" id="tab-cxc" class="border-black text-black whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-sm">
                            <span class="hidden sm:inline">Cuentas por Cobrar (CxC)</span>
                            <span class="sm:hidden">Por Cobrar</span>
                        </button>
                        <?php endif; ?>
                        <?php if ($canViewCxp): ?>
                        <button onclick="cambiarTab('cxp')" id="tab-cxp" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap pb-4 px-1 border-b-2 font-medium text-sm transition">
                            <span class="hidden sm:inline">Cuentas por Pagar (CxP)</span>
                            <span class="sm:hidden">Por Pagar</span>
                        </button>
                        <?php endif; ?>
                    </nav>

                    <div class="pb-2 flex items-center gap-2">
                        <button id="btn-filtros" onclick="abrirFiltros()" class="border border-gray-300 rounded-full px-3 py-1.5 text-sm hover:border-black hover:bg-gray-50 transition flex items-center gap-2">
                            <i class="fa-solid fa-filter text-gray-500"></i>
                            <span class="text-gray-700">Filtros</span>
                            <span id="filtros-badge" class="hidden bg-black text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full"></span>
                        </button>
                    </div>
                </div>

                <!-- CHIPS DE FILTROS ACTIVOS -->
                <div id="filtros-activos" class="hidden mb-4 flex items-center gap-2 flex-wrap text-sm"></div>

                <!-- PANEL CXC -->
                <section id="panel-cxc" class="<?php echo $canViewCxc ? '' : 'hidden'; ?>">
                    <div id="lista-cxc" class="space-y-4">
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center text-gray-400 animate-pulse">
                            Cargando proyectos...
                        </div>
                    </div>
                </section>

                <!-- BOTTOM-SHEET / MODAL DE FILTROS -->
                <div id="filtros-overlay" onclick="cerrarFiltros()" class="fixed inset-0 bg-black/40 z-40 hidden transition-opacity"></div>
                <div id="filtros-sheet" class="fixed z-50 bg-white shadow-2xl max-h-[85vh] overflow-y-auto transition-all duration-300 hidden
                    inset-x-0 bottom-0 rounded-t-2xl translate-y-full
                    sm:inset-auto sm:top-1/2 sm:left-1/2 sm:-translate-x-1/2 sm:-translate-y-1/2 sm:w-full sm:max-w-md sm:rounded-2xl
                    sm:opacity-0 sm:pointer-events-none
                ">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-lg font-bold text-gray-900">Filtros</h3>
                            <div class="flex items-center gap-3">
                                <button onclick="limpiarFiltros()" class="text-xs text-gray-400 hover:text-black underline">Limpiar</button>
                                <button onclick="cerrarFiltros()" class="text-gray-400 hover:text-black p-2 -mr-2" aria-label="Cerrar filtros">
                                    <i class="fa-solid fa-xmark text-xl"></i>
                                </button>
                            </div>
                        </div>

                        <!-- CONTENIDO PARA CXC -->
                        <div id="filtros-cxc-content" class="space-y-5 hidden">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Buscar por cliente</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-2.5 text-gray-400"><i class="fa-solid fa-magnifying-glass"></i></span>
                                    <input id="filtro-cxc-q" type="text" placeholder="Nombre del cliente..." class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm focus:outline-none focus:border-black focus:ring-1 focus:ring-black">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Estado del proyecto</label>
                                <div class="flex flex-wrap gap-2" id="filtro-cxc-estado-group">
                                    <button type="button" data-estado="" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Todos</button>
                                    <button type="button" data-estado="POR INICIAR" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Por Iniciar</button>
                                    <button type="button" data-estado="EN PRODUCCION" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">En Producción</button>
                                    <button type="button" data-estado="TERMINADO" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Terminado</button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Saldo del cliente</label>
                                <div class="flex flex-wrap gap-2" id="filtro-cxc-saldo-group">
                                    <button type="button" data-saldo="" class="filtro-chip-saldo px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Todos</button>
                                    <button type="button" data-saldo="con_saldo" class="filtro-chip-saldo px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Con saldo pendiente</button>
                                    <button type="button" data-saldo="sin_saldo" class="filtro-chip-saldo px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Sin saldo</button>
                                </div>
                            </div>
                        </div>

                        <!-- CONTENIDO PARA CXP -->
                        <div id="filtros-cxp-content" class="space-y-5 hidden">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Buscar por proveedor</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-2.5 text-gray-400"><i class="fa-solid fa-magnifying-glass"></i></span>
                                    <input id="filtro-cxp-q" type="text" placeholder="Nombre del proveedor..." class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2 text-sm focus:outline-none focus:border-black focus:ring-1 focus:ring-black">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Estado del saldo</label>
                                <div class="flex flex-wrap gap-2" id="filtro-cxp-estado-group">
                                    <button type="button" data-estado="" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Todos</button>
                                    <button type="button" data-estado="con_deuda" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Con deuda</button>
                                    <button type="button" data-estado="saldado" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">Saldado</button>
                                    <button type="button" data-estado="a_favor" class="filtro-chip px-3 py-1.5 text-sm rounded-full border border-gray-300 hover:border-black transition">A favor</button>
                                </div>
                            </div>
                        </div>

                        <button onclick="aplicarFiltros()" class="w-full mt-6 bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-lg transition">
                            Aplicar Filtros
                        </button>
                    </div>
                </div>

                <!-- PANEL CXP -->
                <section id="panel-cxp" class="<?php echo (!$canViewCxp || $canViewCxc) ? 'hidden' : ''; ?>">
                    <div id="lista-cxp" class="space-y-4">
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center text-gray-400 animate-pulse">
                            Cargando proveedores...
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- OVERLAYS & MODALS -->
    <div id="slide-overlay" onclick="cerrarSlidePago()" class="fixed inset-0 bg-gray-900 bg-opacity-40 z-40 transition-opacity backdrop-blur-sm hidden"></div>

    <!-- SLIDE PAGO PROVEEDOR -->
    <div id="slide-pago" class="fixed inset-y-0 right-0 z-50 w-full max-w-md bg-white shadow-2xl transform translate-x-full transition-transform duration-300 border-l border-gray-200 flex flex-col">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-black text-white">
            <div>
                <h2 id="slide-proveedor-nombre" class="text-lg font-bold font-serif tracking-wide">Proveedor</h2>
                <p class="text-xs text-gray-400">Estado de Cuenta y Pagos</p>
            </div>
            <button onclick="cerrarSlidePago()" class="text-gray-400 hover:text-white transition p-2">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto bg-gray-50">
            <div class="p-6 bg-white border-b border-gray-200 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-money-check-dollar text-green-600"></i> Registrar Pago
                    </h3>
                    <span id="slide-deuda-badge" class="bg-red-100 text-red-700 font-bold px-3 py-1 rounded-full text-xs">Deuda: $0</span>
                </div>

                <form id="form-pago-proveedor" class="space-y-4">
                    <input type="hidden" id="pago-proveedor-id" name="proveedor_id">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="pago-monto" class="block text-xs font-medium text-gray-600 mb-1">Monto a Pagar</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-gray-500">$</span>
                                <input type="number" step="0.01" min="0" id="pago-monto" name="monto" class="w-full border border-gray-300 rounded-md pl-7 pr-3 py-2 text-sm font-bold focus:ring-1 focus:ring-black focus:outline-none" required>
                            </div>
                        </div>
                        <div>
                            <label for="pago-fecha" class="block text-xs font-medium text-gray-600 mb-1">Fecha</label>
                            <input type="date" id="pago-fecha" name="fecha_pago" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-black focus:outline-none" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="pago-metodo" class="block text-xs font-medium text-gray-600 mb-1">Método</label>
                            <select id="pago-metodo" name="metodo_pago" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-black focus:outline-none">
                                <option value="">Seleccionar</option>
                                <option value="Transferencia">Transferencia</option>
                                <option value="Efectivo">Efectivo</option>
                                <option value="Nequi">Nequi</option>
                                <option value="Daviplata">Daviplata</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div>
                            <label for="pago-referencia" class="block text-xs font-medium text-gray-600 mb-1">Referencia</label>
                            <input type="text" id="pago-referencia" name="referencia" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-black focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label for="pago-observacion" class="block text-xs font-medium text-gray-600 mb-1">Observación</label>
                        <textarea id="pago-observacion" name="observacion" rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-black focus:outline-none" placeholder="Detalle opcional del pago"></textarea>
                    </div>

                    <div class="pt-2 flex gap-3">
                        <button type="submit" class="flex-1 bg-black hover:bg-gray-800 text-white px-4 py-2.5 rounded-md text-sm font-medium shadow-md transition-all active:scale-95">
                            Guardar Pago
                        </button>
                        <button type="button" onclick="cerrarSlidePago()" class="px-4 py-2.5 rounded-md text-sm font-medium border border-gray-300 bg-white hover:bg-gray-50 transition">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>

            <div class="p-6">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left"></i> Historial de Pagos
                </h3>
                <div id="slide-historial-pagos" class="space-y-3">
                    <div class="bg-white rounded-lg border border-gray-200 p-4 text-sm text-gray-400">
                        Cargando historial...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL INGRESO CLIENTE -->
    <div id="modal-ingreso-overlay" class="fixed inset-0 bg-black bg-opacity-40 z-40 hidden backdrop-blur-sm transition-opacity" onclick="cerrarModalIngreso()"></div>

    <div id="modal-ingreso" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md border border-gray-200 overflow-hidden transform transition-all">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Registrar Ingreso</h3>
                    <p id="ingreso-proyecto-label" class="text-xs text-gray-500 mt-1">Proyecto</p>
                </div>
                <button onclick="cerrarModalIngreso()" class="text-gray-400 hover:text-red-500 p-2 transition">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <form id="form-ingreso-cliente" class="p-6 space-y-4">
                <input type="hidden" id="ingreso-proyecto-id" name="proyecto_id">

                <div class="bg-red-50 border border-red-100 rounded-lg p-3">
                    <label class="block text-[10px] font-bold text-red-500 uppercase mb-1">Saldo pendiente</label>
                    <p id="ingreso-saldo" class="text-xl font-bold text-red-600 font-mono tracking-tight">$0</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="ingreso-monto" class="block text-xs font-bold text-gray-500 uppercase mb-1">Monto</label>
                        <input type="number" step="0.01" min="0" id="ingreso-monto" name="monto" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm font-bold focus:ring-1 focus:ring-black outline-none" required>
                    </div>
                    <div>
                        <label for="ingreso-fecha" class="block text-xs font-bold text-gray-500 uppercase mb-1">Fecha</label>
                        <input type="date" id="ingreso-fecha" name="fecha" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-black outline-none" required>
                    </div>
                </div>

                <div>
                    <label for="ingreso-metodo" class="block text-xs font-bold text-gray-500 uppercase mb-1">Método de pago</label>
                    <select id="ingreso-metodo" name="metodo" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-black outline-none">
                        <option value="">Seleccionar</option>
                        <option value="Transferencia">Transferencia</option>
                        <option value="Efectivo">Efectivo</option>
                        <option value="Nequi">Nequi</option>
                        <option value="Daviplata">Daviplata</option>
                        <option value="Consignacion">Consignación</option>
                    </select>
                </div>

                <div class="pt-2 flex gap-3">
                    <button type="submit" class="flex-1 bg-black hover:bg-gray-800 text-white px-4 py-2.5 rounded-md text-sm font-medium transition-all active:scale-95 shadow-md">
                        Guardar Ingreso
                    </button>
                    <button type="button" onclick="cerrarModalIngreso()" class="px-4 py-2.5 rounded-md text-sm font-medium border border-gray-300 bg-white hover:bg-gray-50 transition">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DEUDA EXTERNA -->
    <div id="modal-deuda-overlay" class="fixed inset-0 bg-black bg-opacity-40 z-40 hidden backdrop-blur-sm transition-opacity" onclick="cerrarModalDeudaExterna()"></div>

    <div id="modal-deuda" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md border border-gray-200 overflow-hidden transform transition-all">
            <div class="px-6 py-4 border-b border-orange-100 flex items-center justify-between bg-orange-50">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Cargar Deuda Externa</h3>
                    <p id="deuda-proveedor-label" class="text-xs text-orange-600 font-medium mt-1">Proveedor</p>
                </div>
                <button onclick="cerrarModalDeudaExterna()" class="text-gray-400 hover:text-red-500 p-2 transition">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <form id="form-deuda-externa" class="p-6 space-y-4">
                <input type="hidden" id="deuda-proveedor-id" name="proveedor_id">

                <p class="text-xs text-gray-500 bg-orange-50 border border-orange-100 rounded-lg px-3 py-2">
                    <i class="fa-solid fa-circle-info text-orange-400 mr-1"></i>
                    Registrá una deuda adquirida con este proveedor fuera de los proyectos del sistema.
                </p>

                <div>
                    <label for="deuda-concepto" class="block text-xs font-bold text-gray-500 uppercase mb-1">Concepto</label>
                    <input type="text" id="deuda-concepto" name="concepto" maxlength="255"
                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-orange-400 focus:border-orange-400 outline-none"
                        placeholder="Ej: Compra de materiales, anticipo, etc." required>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="deuda-monto" class="block text-xs font-bold text-gray-500 uppercase mb-1">Monto</label>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-gray-500">$</span>
                            <input type="number" step="0.01" min="0.01" id="deuda-monto" name="monto"
                                class="w-full border border-gray-300 rounded-md pl-7 pr-3 py-2 text-sm font-bold focus:ring-1 focus:ring-orange-400 focus:border-orange-400 outline-none" required>
                        </div>
                    </div>
                    <div>
                        <label for="deuda-fecha" class="block text-xs font-bold text-gray-500 uppercase mb-1">Fecha</label>
                        <input type="date" id="deuda-fecha" name="fecha"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-1 focus:ring-orange-400 focus:border-orange-400 outline-none" required>
                    </div>
                </div>

                <div class="pt-2 flex gap-3">
                    <button type="submit" style="background-color: #f97316; color: #ffffff;" class="flex-1 hover:opacity-90 px-4 py-2.5 rounded-md text-sm font-medium transition-all active:scale-95 shadow-md">
                        Registrar Deuda
                    </button>
                    <button type="button" onclick="cerrarModalDeudaExterna()" class="px-4 py-2.5 rounded-md text-sm font-medium border border-gray-300 bg-white hover:bg-gray-50 transition">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // FORMATEO MONEDAS
        const fmt = new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            maximumFractionDigits: 0
        });

        const CAN_VIEW_CXC = <?php echo $canViewCxc ? 'true' : 'false'; ?>;
        const CAN_VIEW_CXP = <?php echo $canViewCxp ? 'true' : 'false'; ?>;
        const CAN_REGISTER_CLIENT_PAYMENTS = <?php echo $canRegisterClientPayments ? 'true' : 'false'; ?>;
        const CAN_REGISTER_PROVIDER_PAYMENTS = <?php echo $canRegisterProviderPayments ? 'true' : 'false'; ?>;
        let tabActual = CAN_VIEW_CXC ? 'cxc' : 'cxp';
        let cxcData = [];
        let cxpData = [];
        const cacheTareasProveedor = {};
        const cacheProductosCXC = {};

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('pago-fecha').value = new Date().toISOString().split('T')[0];
            document.getElementById('ingreso-fecha').value = new Date().toISOString().split('T')[0];
            document.getElementById('form-pago-proveedor').addEventListener('submit', guardarPagoProveedor);
            document.getElementById('form-ingreso-cliente').addEventListener('submit', guardarIngresoCliente);
            document.getElementById('form-deuda-externa').addEventListener('submit', guardarDeudaExterna);
            cargarTodoFinanzas();
        });

        async function cargarTodoFinanzas() {
            await Promise.all([
                cargarResumen(),
                ...(CAN_VIEW_CXC ? [cargarCXC()] : []),
                ...(CAN_VIEW_CXP ? [cargarCXP()] : [])
            ]);
        }

        // CARGA DE DATOS API
        async function cargarResumen() {
            try {
                const res = await fetch('controllers/FinanzasController.php?op=resumen');
                const data = await res.json();

                document.getElementById('kpi-cxc').innerText = fmt.format(data.total_por_cobrar || 0);
                document.getElementById('kpi-cxp').innerText = fmt.format(data.total_por_pagar || 0);

                document.getElementById('kpi-cxc-meta').innerHTML = `
                    <i class="fa-solid fa-circle-info"></i> Saldo pendiente de ${data.total_cxc_pendientes || 0} proyectos
                `;

                document.getElementById('kpi-cxp-meta').innerHTML = `
                    <p>Deuda tareas terminadas: ${fmt.format(data.saldo_tareas_terminadas || 0)}</p>
                    <p>Total tareas por terminar: ${fmt.format(data.saldo_tareas_por_terminar || 0)}</p>
                    <p class="font-bold text-gray-500 mt-1">${data.total_cxp_pendientes || 0} proveedores con deuda exigible.</p>
                `;
            } catch (e) {
                console.error('Error cargando resumen:', e);
            }
        }

        let filtroCxc = { q: '', estado: '', saldo: '' };
        let filtroCxp = { q: '', estado: '' };

        async function cargarCXC() {
            try {
                const params = new URLSearchParams();
                if (filtroCxc.q) params.set('q', filtroCxc.q);
                if (filtroCxc.estado) params.set('estado', filtroCxc.estado);
                if (filtroCxc.saldo) params.set('saldo', filtroCxc.saldo);
                const res = await fetch(`controllers/FinanzasController.php?op=listar_cxc&${params.toString()}`);
                cxcData = await res.json();
                renderCXC();
            } catch (e) {
                console.error('Error cargando CxC:', e);
            }
        }

        async function cargarCXP() {
            try {
                const params = new URLSearchParams();
                if (filtroCxp.q) params.set('q', filtroCxp.q);
                if (filtroCxp.estado) params.set('estado', filtroCxp.estado);
                const res = await fetch(`controllers/FinanzasController.php?op=listar_cxp&${params.toString()}`);
                cxpData = await res.json();
                renderCXP();
            } catch (e) {
                console.error('Error cargando CxP:', e);
            }
        }

        // RENDERIZADO
        function renderCXC() {
            const cont = document.getElementById('lista-cxc');
            cont.innerHTML = '';

            const rows = cxcData || [];

            if (!rows.length) {
                cont.innerHTML = '<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center text-gray-400"><i class="fa-solid fa-folder-open text-2xl mb-2 block"></i> Sin cuentas por cobrar</div>';
                return;
            }

            rows.forEach(p => {
                const saldo = parseFloat(p.saldo_pendiente || 0);
                const abonado = parseFloat(p.total_abonado || 0);
                const progreso = p.progreso_pago || 0;

                let borderClass = 'border-gray-100';
                let accentBar = '';
                
                if (saldo > 0) {
                    accentBar = '<div class="absolute top-0 left-0 w-1 h-full bg-red-500"></div>';
                    borderClass = 'border-gray-200';
                }

                let badgeEstado = 'bg-gray-100 text-gray-800';
                if (p.estado_global === 'EN PRODUCCION') badgeEstado = 'bg-blue-100 text-blue-800';
                if (p.estado_global === 'TERMINADO') badgeEstado = 'bg-green-100 text-green-800';

                cont.innerHTML += `
                    <div class="bg-white rounded-xl shadow-sm border ${borderClass} overflow-hidden transition-all hover:border-gray-300 relative">
                        ${accentBar}
                        <div class="px-6 py-4 ${saldo > 0 ? 'bg-red-50/20' : ''}">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <div class="flex-1 text-left flex items-center justify-between gap-4 ${saldo > 0 ? 'pl-2' : ''}">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded bg-gray-50 border border-gray-200 flex items-center justify-center font-bold text-gray-500 font-serif">
                                            ${String(p.codigo_pry || 'PRY').substring(0, 3)}
                                        </div>
                                        <div>
                                            <button type="button" onclick="toggleDetalleCXC(${p.id})" class="flex items-center gap-2 group text-left">
                                                <h3 class="text-base font-bold text-gray-900 leading-tight group-hover:text-gray-600 transition">${p.cliente || 'Sin cliente'}</h3>
                                                <div id="icono-cxc-${p.id}" class="text-gray-300 transition-transform duration-200"><i class="fa-solid fa-chevron-down text-xs"></i></div>
                                            </button>
                                            <p class="text-xs text-gray-500 mt-0.5">Proyecto ${p.codigo_pry || '---'}</p>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider mt-1 ${badgeEstado}">
                                                ${p.estado_global || '---'}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-end gap-4 lg:gap-8 w-full lg:w-auto">
                                    <div class="flex flex-row justify-between lg:justify-end items-center gap-6 lg:gap-8 w-full lg:w-auto">
                                        <div class="flex-1 lg:flex-none">
                                            <p class="text-[10px] text-gray-400 font-bold uppercase mb-1">Progreso</p>
                                            <div class="flex items-center gap-2">
                                                <div class="w-24 bg-gray-200 rounded-full h-1.5 overflow-hidden">
                                                    <div class="bg-black h-1.5 rounded-full transition-all duration-500" style="width: ${progreso}%"></div>
                                                </div>
                                                <span class="text-[10px] font-mono text-gray-500">${progreso}%</span>
                                            </div>
                                        </div>
                                        
                                        <div class="text-right">
                                            <p class="text-[10px] text-gray-400 font-bold uppercase">Abonado</p>
                                            <p class="text-sm font-bold text-green-600 font-mono">${fmt.format(abonado)}</p>
                                        </div>
                                        
                                        <div class="text-right">
                                            <p class="text-[10px] text-gray-400 font-bold uppercase">Saldo Pendiente</p>
                                            <p class="text-lg font-bold ${saldo > 0 ? 'text-red-600' : 'text-gray-400'} font-mono">${fmt.format(saldo)}</p>
                                        </div>
                                    </div>
                                    
                                    <div class="w-full lg:w-auto flex justify-end">
                                        ${saldo > 0 && CAN_REGISTER_CLIENT_PAYMENTS ? `
                                            <button onclick="abrirModalIngreso(${p.id}, '${String(p.codigo_pry || '').replace(/'/g, "\\'")}', ${saldo})" class="w-full lg:w-auto bg-black hover:bg-gray-800 text-white px-5 py-2.5 rounded-lg text-sm font-medium shadow-md transition-all active:scale-95 flex items-center justify-center gap-2">
                                                <i class="fa-solid fa-sack-dollar"></i> Ingreso
                                            </button>
                                        ` : saldo > 0 ? '' : `
                                            <span class="inline-flex w-full lg:w-auto justify-center items-center gap-1 text-[11px] text-green-600 font-bold bg-green-50 px-4 py-2 rounded-lg border border-green-100">
                                                <i class="fa-solid fa-check-circle"></i> PAGADO
                                            </span>
                                        `}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="detalle-cxc-${p.id}" class="hidden border-t border-gray-100 bg-gray-50 p-6">
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-boxes-stacked"></i> Productos del Proyecto
                        </h4>
                        <div id="contenido-cxc-${p.id}"></div>
                    </div>
                `;
            });
        }

        function renderCXP() {
            const cont = document.getElementById('lista-cxp');
            cont.innerHTML = '';

            const rows = cxpData || [];

            if (!rows.length) {
                cont.innerHTML = '<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center text-gray-400"><i class="fa-solid fa-folder-open text-2xl mb-2 block"></i> Sin cuentas por pagar</div>';
                return;
            }

            rows.forEach(p => {
                const saldo = parseFloat(p.saldo_pendiente || 0);
                const deudaTerminadas = parseFloat(p.deuda_terminadas || p.deuda_proyectos || 0);
                const saldoTerminadas = parseFloat(p.saldo_terminadas || 0);
                const deudaPorTerminar = parseFloat(p.deuda_por_terminar || 0);
                const pagado = parseFloat(p.total_pagado || 0);
                const saldoFavor = Math.max(pagado - deudaTerminadas, 0);
                const montoResumen = saldo > 0 ? saldo : saldoFavor;

                let borderClass = 'border-gray-100';
                let accentBar = '';
                let subtitle = 'Al día. Sin deudas pendientes.';
                let amountClass = 'text-gray-400';
                let resumenLabel = 'Deuda Total';

                if (saldo > 0) {
                    borderClass = 'border-gray-200';
                    accentBar = '<div class="absolute top-0 left-0 w-1 h-full bg-red-500"></div>';
                    subtitle = 'Saldo pendiente por tareas terminadas';
                    amountClass = 'text-red-700';
                } else if (saldoFavor > 0) {
                    borderClass = 'border-green-100';
                    accentBar = '<div class="absolute top-0 left-0 w-1 h-full bg-green-500"></div>';
                    subtitle = 'Abonos superiores a tareas terminadas';
                    amountClass = 'text-green-700';
                    resumenLabel = 'Saldo a Favor';
                }

                cont.innerHTML += `
                    <div class="bg-white rounded-xl shadow-sm border ${borderClass} overflow-hidden transition-all hover:border-gray-300 relative">
                        ${accentBar}
                        <div class="px-6 py-4 ${saldo > 0 ? 'bg-red-50/20' : saldoFavor > 0 ? 'bg-green-50/20' : ''}">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <button type="button" onclick="toggleDetalleProveedor(${p.id})" class="flex-1 text-left flex items-center justify-between gap-4 ${saldo > 0 || saldoFavor > 0 ? 'pl-2' : ''}">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded bg-gray-50 border border-gray-200 flex items-center justify-center text-gray-400">
                                            <i class="fa-solid fa-truck-field"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-base font-bold text-gray-900 leading-tight">${p.nombre || 'Proveedor'}</h3>
                                            <p class="text-xs ${saldo > 0 ? 'text-gray-500' : 'text-green-600 font-medium'} mt-0.5">
                                                ${subtitle}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-6">
                                        <div class="text-right">
                                            <p class="text-[10px] text-gray-400 font-bold uppercase leading-none mb-1">${resumenLabel}</p>
                                            <p class="text-lg font-bold font-mono ${amountClass}">${fmt.format(montoResumen)}</p>
                                            <div class="text-[10px] text-gray-400 mt-0.5 space-y-0.5">
                                                <p>Tareas terminadas: ${fmt.format(deudaTerminadas)}</p>
                                                <p>Total tareas por terminar: ${fmt.format(deudaPorTerminar)}</p>
                                                <p>Abonos: ${fmt.format(pagado)}</p>
                                            </div>
                                        </div>
                                        <div id="icono-detalle-${p.id}" class="text-gray-300 transition-transform duration-200">
                                            <i class="fa-solid fa-chevron-down"></i>
                                        </div>
                                    </div>
                                </button>

                                ${CAN_REGISTER_PROVIDER_PAYMENTS ? `<div class="flex flex-col gap-2 pt-3 lg:pt-0 lg:border-l lg:pl-6 border-gray-100">
                                    <button onclick="event.stopPropagation(); abrirSlidePago(${p.id}, '${String(p.nombre || '').replace(/'/g, "\\'")}', ${saldoTerminadas})"
                                        class="${saldoTerminadas > 0 ? 'bg-black hover:bg-gray-800 text-white shadow-md' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-50'} px-5 py-2.5 rounded-lg text-sm font-medium transition-all active:scale-95 flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-${saldoTerminadas > 0 ? 'paper-plane' : 'hand-holding-dollar'}"></i>
                                        ${saldoTerminadas > 0 ? 'Pagar' : 'Anticipo'}
                                    </button>
                                    <button onclick="event.stopPropagation(); abrirModalDeudaExterna(${p.id}, '${String(p.nombre || '').replace(/'/g, "\\'")}')"
                                        class="bg-white border border-orange-200 text-orange-600 hover:bg-orange-50 px-5 py-2.5 rounded-lg text-sm font-medium transition-all active:scale-95 flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-circle-plus"></i> Cargar Deuda
                                    </button>
                                </div>` : ''}
                            </div>
                        </div>
                        <div id="detalle-proveedor-${p.id}" class="hidden border-t border-gray-100 bg-gray-50 p-6">
                            <div id="contenido-detalle-${p.id}">
                                <div class="flex items-center justify-center py-4 text-gray-400">
                                    <i class="fa-solid fa-spinner fa-spin mr-2"></i> Cargando...
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
        }

        // ACCIONES MODALES
        function abrirModalIngreso(proyectoId, codigo, saldo) {
            document.getElementById('ingreso-proyecto-id').value = proyectoId;
            document.getElementById('ingreso-proyecto-label').innerText = `Proyecto ${codigo}`;
            document.getElementById('ingreso-saldo').innerText = fmt.format(saldo);
            document.getElementById('ingreso-monto').value = saldo > 0 ? saldo.toFixed(2) : '';
            document.getElementById('modal-ingreso-overlay').classList.remove('hidden');
            document.getElementById('modal-ingreso').classList.remove('hidden');
            document.getElementById('modal-ingreso').classList.add('flex');
        }

        function cerrarModalIngreso() {
            document.getElementById('modal-ingreso-overlay').classList.add('hidden');
            document.getElementById('modal-ingreso').classList.add('hidden');
            document.getElementById('modal-ingreso').classList.remove('flex');
            document.getElementById('form-ingreso-cliente').reset();
            document.getElementById('ingreso-fecha').value = new Date().toISOString().split('T')[0];
        }

        async function guardarIngresoCliente(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            const btn = form.querySelector('button[type="submit"]');
            
            try {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Guardando...';

                const res = await fetch('controllers/FinanzasController.php?op=registrar_ingreso', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    cerrarModalIngreso();
                    await cargarTodoFinanzas();
                } else {
                    alert(data.message || 'Error al registrar ingreso');
                }
            } catch (err) {
                console.error(err);
                alert('Error de conexión al servidor');
            } finally {
                btn.disabled = false;
                btn.innerText = 'Guardar Ingreso';
            }
        }

        async function abrirSlidePago(proveedorId, nombre, saldo) {
            document.getElementById('pago-proveedor-id').value = proveedorId;
            document.getElementById('slide-proveedor-nombre').innerText = nombre;
            document.getElementById('slide-deuda-badge').innerText = `Deuda: ${fmt.format(saldo)}`;
            document.getElementById('pago-monto').value = saldo > 0 ? saldo.toFixed(2) : '';

            const historial = document.getElementById('slide-historial-pagos');
            historial.innerHTML = '<div class="flex py-8 items-center justify-center text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Buscando historial...</div>';

            document.getElementById('slide-overlay').classList.remove('hidden');
            document.getElementById('slide-pago').classList.remove('translate-x-full');

            try {
                const res = await fetch(`controllers/FinanzasController.php?op=detalle_proveedor&proveedor_id=${proveedorId}`);
                const data = await res.json();

                if (data.status !== 'success') throw new Error(data.message);

                document.getElementById('slide-deuda-badge').innerText = `Deuda Act: ${fmt.format(data.saldo_pendiente || 0)}`;
                
                const saldoReal = data.saldo_pendiente || 0;
                let html = `
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 mb-6">
                        <div class="flex justify-between items-center text-xs font-bold text-gray-400 uppercase tracking-tighter mb-3">
                            <span>Resumen de Cuentas</span>
                            <i class="fa-solid fa-chart-pie"></i>
                        </div>
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-500">Tareas terminadas</span>
                                <span class="font-bold font-mono">${fmt.format(data.deuda_proyectos || 0)}</span>
                            </div>
                            ${(data.deuda_externa || 0) > 0 ? `
                            <div class="flex justify-between text-sm">
                                <span class="text-orange-500 font-medium">Deuda externa</span>
                                <span class="font-bold font-mono text-orange-600">${fmt.format(data.deuda_externa || 0)}</span>
                            </div>` : ''}
                            <div class="flex justify-between text-sm border-t border-gray-200 pt-2">
                                <span class="text-gray-700 font-semibold">Tareas terminadas</span>
                                <span class="font-bold font-mono">${fmt.format(data.deuda_total || 0)}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-500">Abonos</span>
                                <span class="font-bold text-green-600 font-mono">${fmt.format(data.total_pagado || 0)}</span>
                            </div>
                            <div class="flex justify-between text-sm pt-2 border-t border-gray-200">
                                <span class="text-gray-900 font-bold">Saldo</span>
                                <span class="font-bold font-mono text-base ${saldoReal > 0 ? 'text-red-600' : 'text-green-600'}">${fmt.format(saldoReal)}</span>
                            </div>
                            ${saldoReal < 0 ? `
                            <div class="text-[10px] text-green-600 font-medium text-right">
                                <i class="fa-solid fa-circle-check mr-1"></i> Crédito a favor: ${fmt.format(Math.abs(saldoReal))}
                            </div>` : ''}
                        </div>
                    </div>
                `;

                if (data.deudas_externas && data.deudas_externas.length > 0) {
                    html += `
                        <h3 class="text-xs font-bold text-orange-500 uppercase tracking-wider mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation"></i> Deudas Externas
                        </h3>
                        <div class="space-y-2 mb-6">
                    `;
                    data.deudas_externas.forEach(de => {
                        html += `
                            <div class="bg-orange-50 border border-orange-100 rounded-lg p-3 flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">${escapeHTML(de.concepto)}</p>
                                    <p class="text-[10px] text-gray-500 uppercase font-bold mt-0.5">${de.fecha}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-orange-700 font-mono whitespace-nowrap">${fmt.format(de.monto)}</span>
                                    ${CAN_REGISTER_PROVIDER_PAYMENTS ? `
                                        <button type="button" onclick="eliminarDeudaExterna(${de.id}, ${proveedorId})" class="w-8 h-8 rounded-full bg-white border border-orange-200 text-orange-500 hover:bg-red-50 hover:border-red-200 hover:text-red-600 transition" title="Eliminar deuda externa">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    });
                    html += `</div>`;
                }

                if (data.pagos && data.pagos.length > 0) {
                    data.pagos.forEach(pg => {
                        html += `
                            <div class="bg-white border border-gray-100 rounded-lg p-3 shadow-sm flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-sm font-bold text-gray-900">${fmt.format(pg.monto || 0)}</p>
                                    <p class="text-[10px] text-gray-500 uppercase font-bold mt-0.5">${pg.fecha_pago || ''} • ${escapeHTML(pg.metodo_pago || 'SIN MÉTODO')}</p>
                                    ${pg.referencia ? `<p class="text-[10px] text-gray-400 mt-1 italic">Ref: ${escapeHTML(pg.referencia)}</p>` : ''}
                                </div>
                                <div class="flex items-center gap-2">
                                    ${CAN_REGISTER_PROVIDER_PAYMENTS ? `
                                        <button type="button" onclick="eliminarPagoProveedor(${pg.id}, ${proveedorId})" class="w-8 h-8 rounded-full bg-white border border-gray-200 text-gray-400 hover:bg-red-50 hover:border-red-200 hover:text-red-600 transition" title="Eliminar pago">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    ` : ''}
                                    <div class="w-8 h-8 rounded-full bg-green-50 flex items-center justify-center text-green-500 text-xs">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    html += `<div class="text-center py-6 text-gray-400 text-xs italic">Sin historial de pagos registrados.</div>`;
                }
                historial.innerHTML = html;
            } catch (error) {
                historial.innerHTML = `<div class="bg-red-50 text-red-600 p-4 rounded-lg text-xs font-medium border border-red-100">${error.message || 'Error de conexión'}</div>`;
            }
        }

        function cerrarSlidePago() {
            document.getElementById('slide-pago').classList.add('translate-x-full');
            setTimeout(() => { document.getElementById('slide-overlay').classList.add('hidden'); }, 300);
        }

        async function guardarPagoProveedor(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            const btn = form.querySelector('button[type="submit"]');

            try {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Procesando...';

                const res = await fetch('controllers/FinanzasController.php?op=registrar_pago_proveedor', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    cerrarSlidePago();
                    await cargarTodoFinanzas();
                } else {
                    alert(data.message || 'Error al registrar pago');
                }
            } catch (err) {
                alert('Error de conexión');
            } finally {
                btn.disabled = false;
                btn.innerText = 'Guardar Pago';
            }
        }

        async function eliminarPagoProveedor(pagoId, proveedorId) {
            if (!confirm('¿Eliminar este pago del proveedor? Esta acción no se puede deshacer.')) return;

            const formData = new FormData();
            formData.append('pago_id', pagoId);
            formData.append('proveedor_id', proveedorId);
            formData.append('csrf_token', window.csrfToken);

            try {
                const res = await fetch('controllers/FinanzasController.php?op=eliminar_pago_proveedor', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    const nombre = document.getElementById('slide-proveedor-nombre').innerText;
                    await cargarTodoFinanzas();
                    await abrirSlidePago(proveedorId, nombre, 0);
                } else {
                    alert(data.message || 'No se pudo eliminar el pago.');
                }
            } catch (err) {
                alert('Error de conexión al servidor');
            }
        }

        async function eliminarDeudaExterna(deudaId, proveedorId) {
            if (!confirm('¿Eliminar esta deuda externa? Esta acción no se puede deshacer.')) return;

            const formData = new FormData();
            formData.append('deuda_id', deudaId);
            formData.append('proveedor_id', proveedorId);
            formData.append('csrf_token', window.csrfToken);

            try {
                const res = await fetch('controllers/FinanzasController.php?op=eliminar_deuda_externa', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    const nombre = document.getElementById('slide-proveedor-nombre').innerText;
                    await cargarTodoFinanzas();
                    await abrirSlidePago(proveedorId, nombre, 0);
                } else {
                    alert(data.message || 'No se pudo eliminar la deuda.');
                }
            } catch (err) {
                alert('Error de conexión al servidor');
            }
        }

        // AUXULIARES
        function cambiarTab(tab) {
            tabActual = tab;
            const pCxc = document.getElementById('panel-cxc');
            const pCxp = document.getElementById('panel-cxp');
            const tCxc = document.getElementById('tab-cxc');
            const tCxp = document.getElementById('tab-cxp');

            if (tab === 'cxc') {
                pCxc.classList.remove('hidden'); pCxp.classList.add('hidden');
                if (tCxc) tCxc.className = 'border-black text-black whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-sm';
                if (tCxp) tCxp.className = 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap pb-4 px-1 border-b-2 font-medium text-sm transition';
            } else {
                pCxc.classList.add('hidden'); pCxp.classList.remove('hidden');
                if (tCxp) tCxp.className = 'border-black text-black whitespace-nowrap pb-4 px-1 border-b-2 font-bold text-sm';
                if (tCxc) tCxc.className = 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap pb-4 px-1 border-b-2 font-medium text-sm transition';
            }
            filtrarVistaActiva();
            actualizarIndicadoresFiltro();
        }

        function filtrarVistaActiva() {
            if (tabActual === 'cxc' && CAN_VIEW_CXC) renderCXC();
            if (tabActual === 'cxp' && CAN_VIEW_CXP) renderCXP();
        }

        // FILTROS (bottom-sheet)
        function contenidoFiltrosActivo() {
            return tabActual === 'cxp' ? 'cxp' : 'cxc';
        }

        function marcarChipActivo(grupoId, estado) {
            document.querySelectorAll(`#${grupoId} .filtro-chip`).forEach(chip => {
                const activo = chip.dataset.estado === estado;
                chip.classList.toggle('bg-black', activo);
                chip.classList.toggle('text-white', activo);
                chip.classList.toggle('border-black', activo);
                chip.classList.toggle('border-gray-300', !activo);
            });
        }

        function marcarChipSaldoActivo(grupoId, saldo) {
            document.querySelectorAll(`#${grupoId} .filtro-chip-saldo`).forEach(chip => {
                const activo = chip.dataset.saldo === saldo;
                chip.classList.toggle('bg-black', activo);
                chip.classList.toggle('text-white', activo);
                chip.classList.toggle('border-black', activo);
                chip.classList.toggle('border-gray-300', !activo);
            });
        }

        function abrirFiltros() {
            const tipo = contenidoFiltrosActivo();
            document.getElementById('filtros-cxc-content').classList.toggle('hidden', tipo !== 'cxc');
            document.getElementById('filtros-cxp-content').classList.toggle('hidden', tipo !== 'cxp');

            if (tipo === 'cxc') {
                document.getElementById('filtro-cxc-q').value = filtroCxc.q;
                marcarChipActivo('filtro-cxc-estado-group', filtroCxc.estado);
                marcarChipSaldoActivo('filtro-cxc-saldo-group', filtroCxc.saldo);
            } else {
                document.getElementById('filtro-cxp-q').value = filtroCxp.q;
                marcarChipActivo('filtro-cxp-estado-group', filtroCxp.estado);
            }

            document.getElementById('filtros-overlay').classList.remove('hidden');
            const sheet = document.getElementById('filtros-sheet');
            sheet.classList.remove('hidden');
            requestAnimationFrame(() => {
                sheet.classList.remove('translate-y-full', 'sm:opacity-0', 'sm:pointer-events-none');
            });
        }

        function cerrarFiltros() {
            const sheet = document.getElementById('filtros-sheet');
            sheet.classList.add('translate-y-full', 'sm:opacity-0', 'sm:pointer-events-none');
            document.getElementById('filtros-overlay').classList.add('hidden');
            setTimeout(() => sheet.classList.add('hidden'), 300);
        }

        function limpiarFiltros() {
            const tipo = contenidoFiltrosActivo();
            if (tipo === 'cxc') {
                filtroCxc = { q: '', estado: '', saldo: '' };
            } else {
                filtroCxp = { q: '', estado: '' };
            }
            aplicarFiltros();
        }

        function aplicarFiltros() {
            const tipo = contenidoFiltrosActivo();
            if (tipo === 'cxc') {
                const chipActivo = document.querySelector('#filtro-cxc-estado-group .filtro-chip.bg-black');
                const chipSaldo = document.querySelector('#filtro-cxc-saldo-group .filtro-chip-saldo.bg-black');
                filtroCxc = {
                    q: document.getElementById('filtro-cxc-q').value.trim(),
                    estado: chipActivo ? chipActivo.dataset.estado : '',
                    saldo: chipSaldo ? chipSaldo.dataset.saldo : ''
                };
                cargarCXC();
            } else {
                const chipActivo = document.querySelector('#filtro-cxp-estado-group .filtro-chip.bg-black');
                filtroCxp = {
                    q: document.getElementById('filtro-cxp-q').value.trim(),
                    estado: chipActivo ? chipActivo.dataset.estado : ''
                };
                cargarCXP();
            }
            actualizarIndicadoresFiltro();
            cerrarFiltros();
        }

        function etiquetaEstadoFiltro(tipo, estado) {
            if (tipo === 'cxc') {
                return { 'POR INICIAR': 'Por Iniciar', 'EN PRODUCCION': 'En Producción', 'TERMINADO': 'Terminado' }[estado] || estado;
            }
            return { con_deuda: 'Con deuda', saldado: 'Saldado', a_favor: 'A favor' }[estado] || estado;
        }

        function etiquetaSaldoFiltro(saldo) {
            return { con_saldo: 'Con saldo pendiente', sin_saldo: 'Sin saldo' }[saldo] || saldo;
        }

        function actualizarIndicadoresFiltro() {
            const filtro = tabActual === 'cxp' ? filtroCxp : filtroCxc;
            const activos = [];
            if (filtro.q) activos.push({ label: `"${filtro.q}"`, limpiar: 'q' });
            if (filtro.estado) activos.push({ label: etiquetaEstadoFiltro(tabActual, filtro.estado), limpiar: 'estado' });
            if (tabActual === 'cxc' && filtro.saldo) activos.push({ label: etiquetaSaldoFiltro(filtro.saldo), limpiar: 'saldo' });

            const badge = document.getElementById('filtros-badge');
            badge.classList.toggle('hidden', activos.length === 0);
            badge.textContent = activos.length || '';

            const cont = document.getElementById('filtros-activos');
            if (!activos.length) {
                cont.classList.add('hidden');
                cont.innerHTML = '';
                return;
            }
            cont.classList.remove('hidden');
            cont.innerHTML = activos.map(a => `
                <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-700 px-3 py-1 rounded-full">
                    ${escapeHTML(a.label)}
                    <button type="button" onclick="quitarFiltro('${a.limpiar}')" class="text-gray-400 hover:text-black"><i class="fa-solid fa-xmark text-xs"></i></button>
                </span>
            `).join('');
        }

        function quitarFiltro(campo) {
            const tipo = contenidoFiltrosActivo();
            if (tipo === 'cxc') {
                filtroCxc[campo] = '';
                cargarCXC();
            } else {
                filtroCxp[campo] = '';
                cargarCXP();
            }
            actualizarIndicadoresFiltro();
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.filtro-chip').forEach(chip => {
                chip.addEventListener('click', () => {
                    const grupo = chip.closest('[id^="filtro-"]');
                    if (grupo) marcarChipActivo(grupo.id, chip.dataset.estado);
                });
            });
            document.querySelectorAll('.filtro-chip-saldo').forEach(chip => {
                chip.addEventListener('click', () => {
                    const grupo = chip.closest('[id^="filtro-"]');
                    if (grupo) marcarChipSaldoActivo(grupo.id, chip.dataset.saldo);
                });
            });
        });

        function escapeHTML(str = '') {
            return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        }

        function claseEstadoTarea(estado = '') {
            const e = estado.toLowerCase();
            if (e.includes('termin')) return 'bg-green-100 text-green-800';
            if (e.includes('produ')) return 'bg-blue-100 text-blue-800';
            if (e.includes('iniciar')) return 'bg-yellow-100 text-yellow-800';
            return 'bg-gray-100 text-gray-700';
        }

        async function toggleDetalleCXC(id) {
            const det = document.getElementById(`detalle-cxc-${id}`);
            const ico = document.getElementById(`icono-cxc-${id}`);
            const cont = document.getElementById(`contenido-cxc-${id}`);

            if (!det.classList.contains('hidden')) {
                det.classList.add('hidden');
                ico.classList.remove('rotate-180');
                return;
            }
            det.classList.remove('hidden');
            ico.classList.add('rotate-180');

            if (cacheProductosCXC[id]) { renderProductosCXC(id); return; }

            cont.innerHTML = '<div class="flex items-center justify-center py-4 text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Cargando...</div>';

            try {
                const res = await fetch(`controllers/FinanzasController.php?op=detalle_proyecto_cxc&proyecto_id=${id}`);
                const data = await res.json();
                cacheProductosCXC[id] = data.productos || [];
                renderProductosCXC(id);
            } catch (e) {
                cont.innerHTML = '<div class="text-red-500 text-xs">Error al cargar productos.</div>';
            }
        }

        function renderProductosCXC(id) {
            const cont = document.getElementById(`contenido-cxc-${id}`);
            const productos = cacheProductosCXC[id];

            if (!productos.length) {
                cont.innerHTML = '<div class="text-gray-400 text-xs italic">Sin productos registrados.</div>';
                return;
            }

            let html = `
                <div class="overflow-hidden border border-gray-200 rounded-lg">
                    <table class="w-full text-[11px]">
                        <thead class="bg-gray-100 text-gray-500 uppercase font-bold border-b border-gray-200">
                            <tr>
                                <th class="px-3 py-2 text-left">Producto</th>
                                <th class="px-3 py-2 text-center">Cant.</th>
                                <th class="px-3 py-2 text-right">Precio Unit.</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
            `;

            productos.forEach(prod => {
                html += `
                    <tr>
                        <td class="px-3 py-2">
                            <p class="font-bold text-gray-900">${escapeHTML(prod.nombre_producto)}</p>
                            ${prod.observaciones_producto ? `<p class="text-[10px] text-gray-400 mt-0.5">${escapeHTML(prod.observaciones_producto)}</p>` : ''}
                        </td>
                        <td class="px-3 py-2 text-center text-gray-600">${prod.cantidad}</td>
                        <td class="px-3 py-2 text-right text-gray-600">${fmt.format(prod.precio_unitario)}</td>
                        <td class="px-3 py-2 text-right font-bold text-gray-900">${fmt.format(prod.subtotal)}</td>
                    </tr>
                `;
            });

            html += `</tbody></table></div>`;
            cont.innerHTML = html;
        }

        async function toggleDetalleProveedor(id) {
            const det = document.getElementById(`detalle-proveedor-${id}`);
            const cont = document.getElementById(`contenido-detalle-${id}`);
            const ico = document.getElementById(`icono-detalle-${id}`);
            
            if (!det.classList.contains('hidden')) {
                det.classList.add('hidden'); ico.classList.remove('rotate-180'); return;
            }
            det.classList.remove('hidden'); ico.classList.add('rotate-180');

            if (cacheTareasProveedor[id]) { renderItemsTareas(id); return; }

            try {
                const res = await fetch(`controllers/FinanzasController.php?op=listar_tareas_proveedor&proveedor_id=${id}`);
                const data = await res.json();
                cacheTareasProveedor[id] = data.tareas || [];
                renderItemsTareas(id);
            } catch (e) {
                cont.innerHTML = '<div class="text-red-500 text-xs">Error al cargar tareas</div>';
            }
        }

        function abrirModalDeudaExterna(id, nombre) {
            document.getElementById('form-deuda-externa').reset();
            document.getElementById('deuda-proveedor-id').value = id;
            document.getElementById('deuda-proveedor-label').innerText = nombre;
            document.getElementById('deuda-fecha').value = new Date().toISOString().split('T')[0];
            document.getElementById('modal-deuda-overlay').classList.remove('hidden');
            document.getElementById('modal-deuda').classList.remove('hidden');
            document.getElementById('modal-deuda').classList.add('flex');
        }

        function cerrarModalDeudaExterna() {
            document.getElementById('modal-deuda-overlay').classList.add('hidden');
            document.getElementById('modal-deuda').classList.add('hidden');
            document.getElementById('modal-deuda').classList.remove('flex');
            document.getElementById('form-deuda-externa').reset();
        }

        async function guardarDeudaExterna(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            const btn = form.querySelector('button[type="submit"]');

            try {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Registrando...';

                const res = await fetch('controllers/FinanzasController.php?op=registrar_deuda_externa', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    cerrarModalDeudaExterna();
                    await cargarTodoFinanzas();
                } else {
                    alert(data.message || 'Error al registrar la deuda');
                }
            } catch (err) {
                alert('Error de conexión al servidor');
            } finally {
                btn.disabled = false;
                btn.innerText = 'Registrar Deuda';
            }
        }

        function renderItemsTareas(id) {
            const cont = document.getElementById(`contenido-detalle-${id}`);
            const tareas = cacheTareasProveedor[id];
            if (!tareas.length) { cont.innerHTML = '<div class="text-gray-400 text-xs italic">Sin tareas vinculadas.</div>'; return; }

            let html = `
                <div class="overflow-hidden border border-gray-200 rounded-lg">
                    <table class="w-full text-[11px]">
                        <thead class="bg-gray-100 text-gray-500 uppercase font-bold border-b border-gray-200">
                            <tr>
                                <th class="px-3 py-2 text-left">Proyecto</th>
                                <th class="px-3 py-2 text-left">Tarea / Concepto</th>
                                <th class="px-3 py-2 text-center">Estado</th>
                                <th class="px-3 py-2 text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
            `;
            tareas.forEach(t => {
                const proyectoUrl = t.proyecto_id ? `index.php?action=proyecto_form&id=${encodeURIComponent(t.proyecto_id)}` : '';
                html += `
                    <tr>
                        <td class="px-3 py-2 font-bold text-gray-900">
                            ${proyectoUrl ? `
                                <a href="${proyectoUrl}" class="inline-flex items-center gap-1 text-gray-900 hover:text-black hover:underline" title="Ir al proyecto ${escapeHTML(t.codigo_pry || '')}">
                                    ${escapeHTML(t.codigo_pry || 'Proyecto')}
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-gray-400"></i>
                                </a>
                            ` : escapeHTML(t.codigo_pry || '---')}
                        </td>
                        <td class="px-3 py-2 text-gray-600">${escapeHTML(t.concepto_tarea)}</td>
                        <td class="px-3 py-2 text-center">
                            <span class="px-2 py-0.5 rounded-full font-bold uppercase tracking-tighter ${claseEstadoTarea(t.estado_tarea)}">${t.estado_tarea}</span>
                        </td>
                        <td class="px-3 py-2 text-right font-bold text-gray-900">${fmt.format(t.valor)}</td>
                    </tr>
                `;
            });
            html += `</tbody></table></div>`;
            cont.innerHTML = html;
        }
    </script>
</body>
</html>
