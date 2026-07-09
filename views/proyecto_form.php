<?php
if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canViewFinancials = can('proyectos.costs.view');
$canCreateClientes = can('clientes.create');
$canEditClientes = can('clientes.edit');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php $page_title = 'Proyecto'; include 'partials/head.php'; ?>
    <style>
        @media (max-width: 1023px) {
            .mobile-safe-bottom { padding-bottom: 6rem; }
        }
    </style>
    <link rel="icon" href="image/logo.jpeg">
    <link rel="apple-touch-icon" href="image/logo.jpeg">
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex flex-row overflow-hidden">

    <!-- IMPORTAR SIDEBAR VERTICAL -->
    <?php $page = 'proyectos'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col h-screen overflow-hidden">
        
        <!-- HEADER DE LA PÁGINA -->
        <header class="bg-white border-b border-gray-200 px-4 lg:px-6 py-3 flex items-center justify-between flex-shrink-0">

    
    
    
    <div class="flex items-center gap-3 min-w-0">
        <button onclick="toggleMenu()" class="text-gray-900 focus:outline-none p-2 -ml-2">
            <i class="fa-solid fa-bars text-xl"></i>
        </button>
        <div class="min-w-0">
            <h1 id="titulo-pagina" class="text-lg lg:text-xl font-bold text-gray-900 truncate">
                Registrar Nueva Venta
            </h1>
        </div>
    </div>

    <!-- acciones solo desktop -->
    <div class="hidden lg:flex gap-3">
        <a id="btn-comprobante"
           href="#"
           target="_blank"
           class="px-5 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium shadow-sm hover:bg-gray-50 hidden">
            <i class="fa-solid fa-file-pdf text-red-500 mr-1"></i> Comprobante
        </a>

        <a href="index.php?action=proyectos"
           class="px-5 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium shadow-sm hover:bg-gray-50">
           Cancelar
        </a>

        <button onclick="guardarVenta()"
                id="btn-guardar"
                class="px-5 py-2 bg-black text-white rounded-lg text-sm font-bold shadow-md hover:bg-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-save"></i> Guardar Venta
        </button>
    </div>
</header>

        <main class="flex-1 overflow-y-auto p-4 lg:p-8 w-full pb-24 lg:pb-8">
            <div class="max-w-7xl mx-auto">
                <input type="hidden" id="proyecto_id" value="">
                
                <!-- BLOQUE 1: DATOS GLOBALES Y RENTABILIDAD -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 lg:gap-6 mb-6 lg:mb-8">
                    
                    <!-- Tarjeta 1: Cliente, Fecha Global y Estado -->
                    <div class="xl:col-span-4 bg-white rounded-xl shadow-sm border border-gray-200 p-4 lg:p-6 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2"><i class="fa-regular fa-user mr-1"></i> Cliente</label>
                                 <div class="flex flex-nowrap gap-2 items-stretch">
                                      <div class="flex-1 min-w-0">
                                          <input type="hidden" id="cliente_id" value="">
                                          <input id="cliente_buscador" list="lista-clientes-proyecto" autocomplete="off" placeholder="Cargando clientes..." class="w-full border border-gray-300 rounded p-2 text-sm bg-gray-50 focus:ring-1 focus:ring-black focus:border-black outline-none">
                                          <datalist id="lista-clientes-proyecto"></datalist>
                                      </div>
                                      <?php if ($canEditClientes): ?>
                                      <button type="button" id="btn-editar-cliente" onclick="abrirModalEditarCliente()" class="hidden shrink-0 bg-white border border-gray-300 text-gray-700 px-3 py-2 rounded text-sm hover:bg-gray-50 transition min-w-11 items-center justify-center" title="Editar Cliente">
                                         <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                             <path d="M12 20h9" />
                                             <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                                         </svg>
                                      </button>
                                      <?php endif; ?>
                                      <?php if ($canCreateClientes): ?>
                                       <button type="button" onclick="abrirModalCliente()" class="shrink-0 bg-black text-white px-3 py-2 rounded text-sm hover:bg-gray-800 transition min-w-11 flex items-center justify-center" title="Crear Nuevo Cliente">
                                         <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                             <path d="M12 5v14" />
                                             <path d="M5 12h14" />
                                         </svg>
                                      </button>
                                      <?php endif; ?>
                                 </div>
                             </div>

                            <div id="banner-cliente-interno" class="hidden bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium rounded-lg px-3 py-2 flex items-center gap-2">
                                <i class="fa-solid fa-industry"></i>
                                Proyecto interno — no genera venta ni abonos; al terminar suma al inventario de catálogo.
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2"><i class="fa-regular fa-calendar mr-1"></i> Fecha Entrega (Global)</label>
                                <input type="date" id="fecha_entrega" class="w-full border border-gray-300 rounded p-2 text-sm">
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t border-gray-100 flex justify-between items-center">
                            <p class="text-xs text-gray-500 uppercase font-bold">Estado Global:</p>
                            <span id="badge-estado-global" class="inline-block bg-gray-100 text-gray-500 text-xs font-bold px-2 py-1 rounded uppercase">Por Iniciar</span>
                        </div>
                    </div>

                    <!-- Tarjeta 2: Abonos y Pagos -->
                    <div class="xl:col-span-4 bg-white rounded-xl shadow-sm border border-gray-200 p-4 lg:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 mb-3">
                                <label class="block text-xs font-bold text-gray-500 uppercase"><i class="fa-solid fa-money-bill-wave mr-1"></i> Abonos del Cliente</label>
                                <button type="button" onclick="abrirModalAbono()" class="text-xs text-blue-600 font-bold hover:underline">
    + Añadir Abono
</button>
                            </div>
                            
                            <div id="lista-abonos" class="space-y-2 mb-4 max-h-56 overflow-y-auto pr-1">
                                <!-- Filas de abonos se inyectan aquí -->
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-2 border-t border-gray-200">
                            <span class="text-xs font-bold text-gray-500 uppercase">Saldo Pendiente:</span>
                            <span id="kpi-saldo" class="text-lg font-bold text-red-500">$0</span>
                        </div>
                    </div>

                    <!-- Tarjeta 3: Caja Negra Global -->
                    <?php if ($canViewFinancials): ?>
                    <div class="lg:col-span-4 bg-gray-900 rounded-xl shadow-lg border border-black p-6 text-white relative overflow-hidden flex flex-col justify-center">
                        <div class="absolute right-0 top-0 opacity-10 text-8xl -mt-4 -mr-4"><i class="fa-solid fa-chart-pie"></i></div>
                        <h2 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Rentabilidad Total</h2>
                        
                        <div class="space-y-3 relative z-10">
                            <div class="flex justify-between items-center border-b border-gray-700 pb-2">
                                <span class="text-sm text-gray-300">Suma Ventas:</span>
                                <span id="kpi-venta-total" class="font-mono font-bold">$0</span>
                            </div>
                            <div class="flex justify-between items-center border-b border-gray-700 pb-2">
                                <span class="text-sm text-gray-300">Suma Costos:</span>
                                <span id="kpi-costo-total" class="font-mono font-bold text-red-400">-$0</span>
                            </div>
                            <div class="flex justify-between items-end pt-1">
                                <span class="text-sm font-bold text-green-400 uppercase">Ganancia:</span>
                                <div class="text-right">
                                    <p id="kpi-ganancia" class="text-2xl font-bold text-green-400">$0</p>
                                    <p id="kpi-margen" class="text-xs text-gray-400">Margen: <span class="font-bold text-white">0%</span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- BLOQUE 2: PRODUCTOS -->
                <div class="mb-4 flex flex-col sm:flex-row sm:justify-between sm:items-end gap-3">
                    <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-boxes-stacked mr-2"></i> Detalle de Productos</h2>
                    <button type="button" onclick="abrirModalProducto()" class="bg-white border border-gray-300 text-black px-4 py-3 lg:py-2 rounded-lg text-sm font-bold hover:bg-gray-50 transition shadow-sm w-full sm:w-auto">
    Agregar Producto
</button>
                </div>

                <!-- Contenedor dinámico de productos -->
                <div id="contenedor-productos" class="space-y-6"></div>

            </div>
        </main>
    </div>

    <!-- MODAL CLIENTE -->
    <div id="modal-cliente" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
             <h3 id="titulo-modal-cliente" class="font-bold text-lg text-gray-900">Registrar Nuevo Cliente</h3>
             <button type="button" onclick="cerrarModalCliente()" class="text-gray-400 hover:text-red-500">
                 <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                     <path d="M18 6 6 18" />
                     <path d="m6 6 12 12" />
                 </svg>
             </button>
         </div>

         <form id="form-cliente-proyecto" class="p-6 space-y-4">
             <input type="hidden" name="id" id="cliente-modal-id" value="">
             <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="col-span-1">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Tipo</label>
                    <select name="tipo_documento" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                        <option value="CC">C.C.</option>
                        <option value="NIT">NIT</option>
                        <option value="CE">C.E.</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Número Documento</label>
                    <input type="text" name="numero_documento" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre Completo (Contacto)</label>
                <input type="text" name="nombre_completo" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Juan Pérez">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Empresa (Opcional)</label>
                <input type="text" name="nombre_empresa" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Hotel Casa Blanca">
            </div>

             <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                 <div>
                     <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Ciudad</label>
                     <input type="text" name="ciudad" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Bogotá">
                 </div>
                 <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Dirección (Opcional)</label>
                    <input type="text" name="direccion" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Calle 123">
                 </div>
             </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Teléfono / Celular</label>
                <input type="text" name="telefono" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
            </div>

             <div>
                 <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Correo Electrónico</label>
                 <input type="email" name="email" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
            </div>

            <div class="pt-4 flex flex-col-reverse sm:flex-row justify-end gap-2">
                <button type="button" onclick="cerrarModalCliente()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded text-sm font-bold transition">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-black hover:bg-gray-800 text-white rounded text-sm font-bold transition shadow-md">
                    Guardar Cliente
                </button>
            </div>
        </form>
    </div>
</div>
<!-- MODAL ABONO -->
<div id="modal-abono" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 id="titulo-modal-abono" class="font-bold text-lg text-gray-900">Añadir Abono</h3>
            <button type="button" onclick="cerrarModalAbono()" class="text-gray-400 hover:text-red-500">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <form id="form-abono" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Fecha</label>
                <input type="date" id="abono-fecha" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Método de pago</label>
                <select id="abono-metodo" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    <option value="">Seleccionar</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Valor</label>
                <input type="number" id="abono-monto" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="$0">
            </div>

            <div class="pt-4 flex flex-col-reverse sm:flex-row justify-end gap-2">
                <button type="button" onclick="cerrarModalAbono()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded text-sm font-bold transition">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-black hover:bg-gray-800 text-white rounded text-sm font-bold transition shadow-md">
                    Guardar Abono
                </button>
            </div>
        </form>
    </div>

</div>
<!-- MODAL TAREA -->
<div id="modal-tarea" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 id="titulo-modal-tarea" class="font-bold text-lg text-gray-900">Añadir Tarea</h3>
            <button type="button" onclick="cerrarModalTarea()" class="text-gray-400 hover:text-red-500">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <form id="form-tarea" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Proveedor</label>
                <select id="tarea-proveedor" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    <option value="">Seleccionar proveedor</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Concepto / Tarea</label>
                <input type="text" id="tarea-nombre" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Tapizado, Corte, Pintura...">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Fecha límite</label>
                    <input type="date" id="tarea-fecha" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Estado</label>
                    <select id="tarea-estado" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                        <option value="Por Iniciar">Por Iniciar</option>
                        <option value="En Produccion">En Producción</option>
                        <option value="Terminado">Terminado</option>
                    </select>
                </div>
            </div>

            <div class="<?php echo $canViewFinancials ? '' : 'hidden'; ?>">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Costo</label>
                <input type="number" id="tarea-costo" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="$0">
            </div>

            <div class="pt-4 flex flex-col-reverse sm:flex-row justify-end gap-2">
                <button type="button" onclick="cerrarModalTarea()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded text-sm font-bold transition">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-black hover:bg-gray-800 text-white rounded text-sm font-bold transition shadow-md">
                    Guardar Tarea
                </button>
            </div>
        </form>
    </div>
</div>
   
<!-- MODAL PRODUCTO -->
<div id="modal-producto" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 id="titulo-modal-producto" class="font-bold text-lg text-gray-900">Añadir Producto</h3>
            <button type="button" onclick="cerrarModalProducto()" class="text-gray-400 hover:text-red-500">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>

        <form id="form-producto" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Artículo</label>
                <select id="producto-tipo" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" onchange="toggleNombreProductoModal(true)"></select>
                <div id="stock-warning"></div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre A medida</label>
                <input type="text" id="producto-nombre" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Nombre del producto...">
            </div>

            <div id="wrapper-producto-imagenes" class="hidden">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-bold text-gray-500 uppercase">Imágenes de Referencia</label>
                    <span id="contador-imagenes" class="text-[11px] font-bold text-gray-400 tabular-nums">0/3</span>
                </div>
                <input type="file" id="producto-imagenes" accept="image/*" multiple onchange="manejarSeleccionImagenes(event)" class="hidden">
                <div class="flex flex-wrap gap-3">
                    <div id="preview-imagenes-container" class="flex flex-wrap gap-3"></div>
                    <button type="button" id="btn-agregar-imagenes"
                            onclick="document.getElementById('producto-imagenes').click()"
                            class="w-20 h-20 shrink-0 rounded-xl border-2 border-dashed border-gray-300 text-gray-400 flex flex-col items-center justify-center gap-1 hover:border-black hover:text-black transition">
                        <i class="fa-solid fa-camera text-lg"></i>
                        <span class="text-[10px] font-bold">Agregar</span>
                    </button>
                </div>
                <div class="text-[10px] text-gray-400 mt-2">Toca una foto para verla en grande. Máximo 3 en total.</div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Observaciones</label>
                <input type="text" id="producto-observaciones" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Observaciones del producto...">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Cantidad</label>
                    <input type="number" id="producto-cantidad" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" min="1">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Precio Unitario</label>
                    <input type="number" id="producto-precio" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" min="0">
                    <?php if ($canViewFinancials): ?>
                    <div id="costo-hint" class="text-[10px] text-gray-500 mt-1 font-semibold"></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pt-4 flex flex-col-reverse sm:flex-row justify-end gap-2">
                <button type="button" onclick="cerrarModalProducto()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded text-sm font-bold transition">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-black hover:bg-gray-800 text-white rounded text-sm font-bold transition shadow-md">
                    Guardar Producto
                </button>
            </div>
        </form>
    </div>
</div>

   <script>


    const CAN_VIEW_FINANCIALS = <?php echo $canViewFinancials ? 'true' : 'false'; ?>;
    let huboCambios = false;

    // Detectar cambios para auto-guardado (evitando clicks en modales para no sobreescribir medias-ediciones)
    document.addEventListener('input', () => huboCambios = true);
    document.addEventListener('change', () => huboCambios = true);
    document.addEventListener('click', (e) => {
        if(!e.target.closest('#modal-abono') && !e.target.closest('#modal-producto') && !e.target.closest('#modal-tarea')) {
            huboCambios = true;
        }
    });

    setInterval(() => {
        if (huboCambios) {
            const clienteValido = document.getElementById('cliente_id').value;
            const fechaValida = document.getElementById('fecha_entrega').value;
            if (clienteValido && fechaValida && venta.detalles && venta.detalles.length > 0) {
                guardarVenta(true);
            }
        }
    }, 5000);

    function mostrarNotificacion(msj) {
        let toast = document.getElementById('toast-guardado');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'toast-guardado';
            toast.className = 'fixed bottom-5 right-5 bg-black text-white px-6 py-3 rounded-lg shadow-2xl z-50 transform transition-all duration-300 translate-y-20 opacity-0 flex items-center gap-2 border border-gray-700';
            toast.innerHTML = `<i class="fa-solid fa-check-circle text-green-400"></i> <span id="toast-msg">${msj}</span>`;
            document.body.appendChild(toast);
        } else {
            document.getElementById('toast-msg').innerText = msj;
        }
        
        setTimeout(() => { toast.classList.remove('translate-y-20', 'opacity-0'); }, 10);
        setTimeout(() => { toast.classList.add('translate-y-20', 'opacity-0'); }, 3000);
        huboCambios = false;
    }

   async function guardarVenta(isAutoSave = false) {
       for (const p of venta.detalles) {
           if (!p.articulo_id && !String(p.nombre || '').trim()) {
               if (!isAutoSave) alert('Debes escribir el nombre del producto cuando el tipo sea A medida');
               return;
           }
       }
       try {
           venta.cliente_id = document.getElementById('cliente_id').value;
           venta.fecha_entrega = document.getElementById('fecha_entrega').value;
           venta.id = document.getElementById('proyecto_id').value || null;

           if (!venta.cliente_id || !venta.fecha_entrega || !venta.detalles || venta.detalles.length === 0) {
               if (!isAutoSave) alert('Por favor, completa cliente, fecha y al menos un producto.');
               return;
           }

           let valorTotal = 0;
           venta.detalles.forEach(p => {
               valorTotal += (parseFloat(p.precio || 0) * parseInt(p.cantidad || 0));
           });

           const payload = {
               id: venta.id,
               cliente_id: venta.cliente_id,
               fecha_entrega: venta.fecha_entrega,
               valor_total_venta: valorTotal,
               detalles: venta.detalles,
               abonos: venta.abonos || []
           };

           const formData = new FormData();
           formData.append('data', JSON.stringify(payload));
           formData.append('csrf_token', window.csrfToken);

           const res = await fetch('controllers/ProyectoController.php?op=guardar_completo', {
               method: 'POST',
               body: formData
           });

           const result = await res.json();

           if (result.status === 'success') {
               huboCambios = false;

               if (result.proyecto_id && !venta.id) {
                   venta.id = result.proyecto_id;
                   document.getElementById('proyecto_id').value = result.proyecto_id;
                   window.history.pushState({}, '', `index.php?action=proyecto_form&id=${result.proyecto_id}`);
               }

               // Asegurar que los botones de comprobante sean visibles tras guardar con su token público
               if (venta.id && result.public_token) {
                   actualizarEnlacesComprobante(venta.id, result.public_token);
               }

               if (!isAutoSave) {
                   mostrarNotificacion('¡Proyecto guardado éxitosamente!');
               } else {
                   console.log('Autoguardado completado.');
               }
           } else {
               if (!isAutoSave) alert('Error al guardar: ' + (result.message || 'Error desconocido'));
           }
       } catch (error) {
           console.error(error);
           if (!isAutoSave) alert('Ocurrió un error al guardar la venta');
       }
   }
    // ---------------------------------------------------------
    // 1. ESTADO GLOBAL EN MEMORIA
    // ---------------------------------------------------------
    let venta = { 
        cliente_id: '', 
        fecha_entrega: '', 
        detalles: [], 
        abonos: [] 
    };

    let catalogoArticulos = [];
    let listaProveedores = [];
    let listaClientes = [];
    const fmt = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });

    // ---------------------------------------------------------
    // 2. INICIALIZACIÓN
    // ---------------------------------------------------------
    document.addEventListener('DOMContentLoaded', async () => {
        await cargarDatosBase(); // Carga clientes, artículos y proveedores primero
        await cargarMediosPagoIngreso();
        const urlParams = new URLSearchParams(window.location.search);
        const id = urlParams.get('id');
        console.log("ID capturado de URL:", id);
        if (id) {
            console.log("Entrando en modo edición...");
            const titulo = document.getElementById('titulo-pagina');
            if (titulo) {
                titulo.innerText = 'Editar Venta';
            }
            
            actualizarEnlacesComprobante(id); // Intento inicial (puede no tener token aún)
            await cargarVentaExistente(id); // Carga datos reales y actualizará el enlace con el token
        } else {
            console.log("Modo creación");
            document.getElementById('fecha_entrega').valueAsDate = new Date();
            agregarProducto(); // Pone un producto vacío si es nuevo
        }
    });

    // ---------------------------------------------------------
    // 3. CARGA DE DATOS BASE Y EDICIÓN
    // ---------------------------------------------------------
    function actualizarEnlacesComprobante(id, token = '') {
        if (!id) return;
        const btnComp = document.getElementById('btn-comprobante');
        const btnCompMobile = document.getElementById('btn-comprobante-mobile');

        let href = `index.php?action=comprobante_proyecto&id=${id}`;
        if (token) {
            href += `&token=${token}`;
        }

        if (btnComp) {
            btnComp.href = href;
            btnComp.classList.remove('hidden');
        }

        if (btnCompMobile) {
            btnCompMobile.href = href;
            btnCompMobile.classList.remove('hidden');
        }
    }

    async function cargarDatosBase() {
        try {
            const res = await fetch('controllers/ProyectoController.php?op=datos_formulario');
            const data = await res.json();
            listaClientes = data.clientes || [];
            renderOpcionesClientes();
            actualizarBotonEditarCliente();
            catalogoArticulos = data.articulos;

            const resProv = await fetch('controllers/ProveedorController.php?op=listar');
            listaProveedores = await resProv.json();
            llenarSelectProveedoresTarea();
        } catch(e) { console.error("Error cargando BD", e); }
    }

    function nombreCliente(c) {
        return (c.nombre_completo || '').trim();
    }

    function etiquetaCliente(c) {
        const nombre = nombreCliente(c) || 'Cliente sin nombre';
        const empresa = (c.nombre_empresa || '').trim();
        return empresa ? `${nombre} · ${empresa} · ID ${c.id}` : `${nombre} · ID ${c.id}`;
    }

    function renderOpcionesClientes() {
        const lista = document.getElementById('lista-clientes-proyecto');
        const input = document.getElementById('cliente_buscador');
        if (!lista || !input) return;

        lista.innerHTML = '';
        listaClientes.forEach(c => {
            const opt = document.createElement('option');
            opt.value = etiquetaCliente(c);
            opt.label = nombreCliente(c) || 'Cliente sin nombre';
            lista.appendChild(opt);
        });

        input.placeholder = 'Escribe el nombre del cliente...';
    }

    let esProyectoInterno = false;

    function actualizarEstadoClienteInterno() {
        const hidden = document.getElementById('cliente_id');
        const cliente = hidden ? listaClientes.find(c => String(c.id) === String(hidden.value)) : null;
        esProyectoInterno = !!(cliente && Number(cliente.es_interno) === 1);

        const banner = document.getElementById('banner-cliente-interno');
        if (banner) banner.classList.toggle('hidden', !esProyectoInterno);
    }

    function seleccionarClientePorId(clienteId) {
        const hidden = document.getElementById('cliente_id');
        const input = document.getElementById('cliente_buscador');
        const cliente = listaClientes.find(c => String(c.id) === String(clienteId));

        if (hidden) hidden.value = cliente ? cliente.id : '';
        if (input) input.value = cliente ? etiquetaCliente(cliente) : '';
        actualizarBotonEditarCliente();
        actualizarEstadoClienteInterno();
    }

    function sincronizarClienteDesdeTexto() {
        const hidden = document.getElementById('cliente_id');
        const input = document.getElementById('cliente_buscador');
        if (!hidden || !input) return;

        const texto = input.value.trim().toLowerCase();
        if (!texto) {
            hidden.value = '';
            actualizarBotonEditarCliente();
            actualizarEstadoClienteInterno();
            return;
        }

        const coincidenciasExactas = listaClientes.filter(c => {
            const nombre = nombreCliente(c).toLowerCase();
            const etiqueta = etiquetaCliente(c).toLowerCase();
            return etiqueta === texto || nombre === texto;
        });

        const coincidenciasParciales = listaClientes.filter(c => {
            const nombre = nombreCliente(c).toLowerCase();
            const etiqueta = etiquetaCliente(c).toLowerCase();
            return etiqueta.includes(texto) || nombre.includes(texto);
        });

        const coincidencias = coincidenciasExactas.length ? coincidenciasExactas : coincidenciasParciales;

        hidden.value = coincidencias.length === 1 ? coincidencias[0].id : '';
        actualizarBotonEditarCliente();
        actualizarEstadoClienteInterno();
    }

    async function cargarVentaExistente(id) {
    console.log("Intentando cargar ID:", id); // <--- ESTO NOS DIRÁ SI LA FUNCIÓN ARRANCA
    try {
        document.getElementById('proyecto_id').value = id;
        const res = await fetch(`controllers/ProyectoController.php?op=obtener_detalle&id=${id}`);
        const p = await res.json();
        
        console.log("Respuesta del servidor:", p);

        if (p.public_token) {
            actualizarEnlacesComprobante(id, p.public_token);
        }

        // Mapeo seguro con validación de existencia
        const titulo = document.getElementById('titulo-pagina');
        if(titulo) titulo.innerText = 'Editar Venta PRY-' + (1000 + parseInt(id));

        seleccionarClientePorId(p.cliente_id);

        const fecha = document.getElementById('fecha_entrega');
        if(fecha) fecha.value = p.fecha_entrega_prometida;

            venta.abonos = [];
            if(p.abonos) p.abonos.forEach(a => venta.abonos.push({ fecha: a.fecha, metodo: a.medio_pago, monto: parseFloat(a.monto) }));
            renderAbonos();

            venta.detalles = [];
            if(p.detalles) {
                p.detalles.forEach(d => {
                    venta.detalles.push({
                          articulo_id: d.articulo_id,
                          tipo: d.articulo_id ? d.nombre_producto : 'A medida',
                          nombre: d.nombre_producto,
                          observaciones: d.observaciones_producto || '',
                          cantidad: parseInt(d.cantidad),
                          precio: parseFloat(d.precio_unitario),
                          costo: parseFloat(d.costo_unitario || 0),
                          imagenes: d.imagenes || [],
                          tareas: (d.tareas || []).map(t => ({
                              proveedor_id: t.proveedor_id,
                              nombre: t.nombre_tarea,
                              costo: parseFloat(t.costo_fabricacion || 0),
                              estado: t.estado_tarea,
                              fecha: t.fecha_limite,
                              fecha_original: t.fecha_limite_original
                          }))
                      });
                });
            }
            renderProductos();
            actualizarEstadoGlobalVisual();
            calcularTodo();
        } catch (e) { console.error("Error al cargar:", e); }
    }

    // ---------------------------------------------------------
    // 4. LÓGICA DE ABONOS Y PRODUCTOS (Renderizado y Cálculo)
    // ---------------------------------------------------------
  async function agregarAbono() {
    if (!mediosPagoIngreso || mediosPagoIngreso.length === 0) {
        await cargarMediosPagoIngreso();
    }
    abrirModalAbono();
}

    function renderAbonos() {
    const cont = document.getElementById('lista-abonos');
    cont.innerHTML = '';

    if (!venta.abonos || venta.abonos.length === 0) {
        cont.innerHTML = `
            <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 p-4 text-sm text-gray-400 text-center">
                No hay abonos registrados.
            </div>
        `;
        calcularTodo();
        return;
    }

    venta.abonos.forEach((a, i) => {
        cont.innerHTML += `
           <div class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-0.5">
    <div class="grid grid-cols-[70px_minmax(0,1fr)_110px_72px] items-center gap-2">
        
        <div class="min-w-0">
            <p class="text-[11px] font-semibold text-gray-900 leading-none">${formatFechaAbono(a.fecha)}</p>
        </div>

        <div class="min-w-0">
            <p class="text-[10px]  text-gray-600">${a.metodo || 'Sin método'}</p>
        </div>

        <div class="text-right min-w-0">
            <p class="text-[13px]  font-bold text-green-600 whitespace-nowrap">${fmt.format(a.monto || 0)}</p>
        </div>

        <div class="flex items-center justify-end gap-1">
            <button type="button"
                    onclick="abrirModalAbono(${i})"
                    class="w-6 h-6 rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-blue-600 hover:border-blue-200 flex items-center justify-center"
                    title="Editar abono">
                <i class="fa-solid fa-pen text-[10px] "></i>
            </button>

            <button type="button"
                    onclick="eliminarAbono(${i})"
                    class="w-6 h-6 rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-red-600 hover:border-red-200 flex items-center justify-center"
                    title="Eliminar abono">
                <i class="fa-solid fa-trash text-[10px] "></i>
            </button>
        </div>
    </div>
</div>
        `;
    });

    calcularTodo();
}
let editandoAbonoIndex = null;

function formatFechaAbono(fecha) {
    if (!fecha) return 'Sin fecha';
    const partes = String(fecha).split('-');
    if (partes.length !== 3) return fecha;
    return `${partes[2]}/${partes[1]}/${partes[0]}`;
}

function abrirModalAbono(index = null) {
    editandoAbonoIndex = index;

    const modal = document.getElementById('modal-abono');
    const titulo = document.getElementById('titulo-modal-abono');
    const fecha = document.getElementById('abono-fecha');
    const metodo = document.getElementById('abono-metodo');
    const monto = document.getElementById('abono-monto');

    if (index !== null && venta.abonos[index]) {
        const a = venta.abonos[index];
        titulo.innerText = 'Editar Abono';
        fecha.value = a.fecha || new Date().toISOString().split('T')[0];
        metodo.value = a.metodo || '';
        monto.value = a.monto || 0;
    } else {
        titulo.innerText = 'Añadir Abono';
        fecha.value = new Date().toISOString().split('T')[0];
        metodo.value = '';
        monto.value = '';
    }

    modal.classList.remove('hidden');
}

function cerrarModalAbono() {
    document.getElementById('modal-abono').classList.add('hidden');
    document.getElementById('form-abono').reset();
    editandoAbonoIndex = null;
}

function guardarAbonoDesdeModal(e) {
    e.preventDefault();

    const fecha = document.getElementById('abono-fecha').value;
    const metodo = document.getElementById('abono-metodo').value;
    const monto = parseFloat(document.getElementById('abono-monto').value || 0);

    if (!fecha) {
        alert('Debes seleccionar la fecha del abono');
        return;
    }

    if (!metodo) {
        alert('Debes seleccionar el método de pago');
        return;
    }

    if (monto <= 0) {
        alert('Debes ingresar un valor de abono mayor a 0');
        return;
    }

    const abono = { fecha, metodo, monto };

    if (editandoAbonoIndex !== null) {
        venta.abonos[editandoAbonoIndex] = abono;
    } else {
        venta.abonos.push(abono);
    }

    cerrarModalAbono();
    renderAbonos();
}

function eliminarAbono(index) {
    if (!venta.abonos[index]) return;

    const confirmado = confirm('¿Deseas eliminar este abono?');
    if (!confirmado) return;

    venta.abonos.splice(index, 1);
    renderAbonos();
}

   function agregarProducto() {
    abrirModalProducto();
}

    function agregarTarea(pIndex) {
        abrirModalTarea(pIndex);
    }
    let editandoProductoIndex = null;

function llenarSelectProductoModal(selectedValue = 'A medida') {
    const select = document.getElementById('producto-tipo');
    if (!select) return;

    let html = '<option value="A medida">A medida</option>';
    catalogoArticulos.forEach(a => {
        const selected = selectedValue === a.nombre ? 'selected' : '';
        html += `<option value="${a.nombre}" ${selected}>${a.nombre}</option>`;
    });

    select.innerHTML = html;
    toggleNombreProductoModal();
}

function toggleNombreProductoModal(fromSelectChanged = false) {
    const tipo = document.getElementById('producto-tipo')?.value || 'A medida';
    const inputNombre = document.getElementById('producto-nombre');
    const inputPrecio = document.getElementById('producto-precio');
    const warningDiv = document.getElementById('stock-warning');
    const costoHint = document.getElementById('costo-hint');
    if (!inputNombre) return;

    if (tipo === 'A medida') {
        inputNombre.disabled = false;
        inputNombre.classList.remove('bg-gray-100', 'text-gray-400');
        inputNombre.classList.add('bg-white');
        if(warningDiv) warningDiv.innerHTML = '';
        if(costoHint) costoHint.innerHTML = '';
        if(fromSelectChanged && inputPrecio) inputPrecio.value = '';
        const wImg = document.getElementById('wrapper-producto-imagenes');
        if(wImg) wImg.classList.remove('hidden');
    } else {
        inputNombre.disabled = true;
        inputNombre.classList.add('bg-gray-100', 'text-gray-400');
        inputNombre.classList.remove('bg-white');
        inputNombre.value = '';
        const wImg = document.getElementById('wrapper-producto-imagenes');
        if(wImg) wImg.classList.add('hidden');
        
        const articulo = catalogoArticulos.find(a => a.nombre === tipo);
        if (articulo) {
            if (fromSelectChanged && inputPrecio) {
                inputPrecio.value = articulo.precio_sugerido || 0;
            }
            if (articulo.maneja_inventario == 1) {
                let color = articulo.stock_actual > 0 ? 'text-green-600' : 'text-red-600';
                let icon = articulo.stock_actual > 0 ? 'fa-check-circle' : 'fa-triangle-exclamation';
                if(warningDiv) warningDiv.innerHTML = `<p class="text-[11px] ${color} font-bold mt-1"><i class="fa-solid ${icon}"></i> Quedan ${articulo.stock_actual} disponibles.</p>`;
            } else {
                if(warningDiv) warningDiv.innerHTML = '';
            }
            if(costoHint) costoHint.innerHTML = `<i class="fa-solid fa-circle-info mr-1"></i> Costo base: ${fmt.format(articulo.costo || 0)}`;
        } else {
            if(warningDiv) warningDiv.innerHTML = '';
            if(costoHint) costoHint.innerHTML = '';
        }
    }
}

let archivosPendientes = [];
let imagenesGuardadas = [];

function manejarSeleccionImagenes(e) {
    const files = Array.from(e.target.files);
    const limiteReal = Math.max(0, 3 - imagenesGuardadas.length);
    
    if (archivosPendientes.length + files.length > limiteReal) {
        alert(`Solo puedes tener un máximo de 3 imágenes combinadas. Puedes agregar ${Math.max(0, limiteReal - archivosPendientes.length)} más.`);
        e.target.value = '';
        return;
    }
    
    archivosPendientes = archivosPendientes.concat(files);
    e.target.value = ''; 
    renderPreviewImagenes();
}

function eliminarImagenPendiente(index) {
    archivosPendientes.splice(index, 1);
    renderPreviewImagenes();
}

function eliminarImagenGuardada(index) {
    if (confirm('¿Deseas quitar esta foto guardada?')) {
        imagenesGuardadas.splice(index, 1);
        renderPreviewImagenes();
    }
}

function renderPreviewImagenes() {
    const cont = document.getElementById('preview-imagenes-container');
    if (!cont) return;
    cont.innerHTML = '';

    const urlsPendientes = archivosPendientes.map(f => URL.createObjectURL(f));
    const todasLasUrls = [...imagenesGuardadas, ...urlsPendientes];

    imagenesGuardadas.forEach((url, i) => {
        cont.innerHTML += `
            <div class="relative w-20 h-20 rounded-xl shadow-sm border border-gray-200 bg-gray-50 shrink-0 group overflow-hidden">
                <button type="button" onclick='abrirGaleria(${JSON.stringify(todasLasUrls)}, ${i})' class="w-full h-full block">
                    <img src="${url}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                </button>
                <button type="button" onclick="eliminarImagenGuardada(${i})" class="absolute top-1 right-1 bg-black/60 hover:bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs shadow-md transition-all" title="Eliminar imagen">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        `;
    });

    archivosPendientes.forEach((file, i) => {
        const tempUrl = urlsPendientes[i];
        const idxGlobal = imagenesGuardadas.length + i;
        cont.innerHTML += `
            <div class="relative w-20 h-20 rounded-xl shadow-sm border border-blue-300 bg-blue-50 shrink-0 group overflow-hidden">
                <button type="button" onclick='abrirGaleria(${JSON.stringify(todasLasUrls)}, ${idxGlobal})' class="w-full h-full block">
                    <img src="${tempUrl}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                </button>
                <span class="absolute bottom-0 left-0 right-0 bg-blue-600 text-[9px] text-white text-center font-bold py-0.5">NUEVA</span>
                <button type="button" onclick="eliminarImagenPendiente(${i})" class="absolute top-1 right-1 bg-black/60 hover:bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs shadow-md transition-all" title="Eliminar imagen">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        `;
    });

    const total = imagenesGuardadas.length + archivosPendientes.length;
    const contador = document.getElementById('contador-imagenes');
    if (contador) contador.textContent = `${total}/3`;

    const btnAgregar = document.getElementById('btn-agregar-imagenes');
    if (btnAgregar) btnAgregar.classList.toggle('hidden', total >= 3);
}

function abrirModalProducto(index = null) {
    editandoProductoIndex = index;
    archivosPendientes = [];
    imagenesGuardadas = [];
    document.getElementById('producto-imagenes').value = '';

    const titulo = document.getElementById('titulo-modal-producto');
    const nombre = document.getElementById('producto-nombre');
    const observaciones = document.getElementById('producto-observaciones');
    const cantidad = document.getElementById('producto-cantidad');
    const precio = document.getElementById('producto-precio');

    if (index !== null && venta.detalles[index]) {
        const prod = venta.detalles[index];
        titulo.innerText = 'Editar Producto';

        imagenesGuardadas = (prod.imagenes || []).slice();

        const tipoSeleccionado = prod.articulo_id ? prod.nombre : 'A medida';
        llenarSelectProductoModal(tipoSeleccionado);

        nombre.value = prod.articulo_id ? '' : (prod.nombre || '');
        observaciones.value = prod.observaciones || '';
        cantidad.value = prod.cantidad || 1;
        precio.value = prod.precio || 0;
    } else {
        titulo.innerText = 'Añadir Producto';
        llenarSelectProductoModal('A medida');

        nombre.value = '';
        observaciones.value = '';
        cantidad.value = 1;
        precio.value = '';
    }

    toggleNombreProductoModal();
    renderPreviewImagenes();
    document.getElementById('modal-producto').classList.remove('hidden');
}

function cerrarModalProducto() {
    document.getElementById('modal-producto').classList.add('hidden');
    document.getElementById('form-producto').reset();
    editandoProductoIndex = null;
}

async function guardarProductoDesdeModal(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const tipo = document.getElementById('producto-tipo').value;
    const nombreInput = document.getElementById('producto-nombre').value.trim();
    const observaciones = document.getElementById('producto-observaciones').value.trim();
    const cantidad = parseInt(document.getElementById('producto-cantidad').value || 1);
    const precio = parseFloat(document.getElementById('producto-precio').value || 0);

    if (esProyectoInterno && tipo === 'A medida') {
        alert('Este es un proyecto del cliente interno: debes elegir un artículo de catálogo (no se permite "A medida").');
        if (btn) btn.disabled = false;
        return;
    }

    let articulo_id = null;
    let nombre = '';
    let costo = 0;

    if (tipo === 'A medida') {
        if (!nombreInput) {
            alert('Debes escribir el nombre del producto A medida');
            return;
        }
        nombre = nombreInput;
    } else {
        const articulo = catalogoArticulos.find(a => a.nombre === tipo);
        if (articulo && articulo.maneja_inventario == 1) {
             if (cantidad > articulo.stock_actual) {
                 alert(`¡Atención! No puedes agregar ${cantidad}. Solo quedan ${articulo.stock_actual} en inventario.`);
                 return;
             }
        }
        articulo_id = articulo ? articulo.id : null;
        nombre = tipo;
        costo = articulo ? parseFloat(articulo.costo || 0) : 0;
    }

    let nuevasUrls = [];

    if (tipo === 'A medida' && archivosPendientes.length > 0) {
        const bdLimite = 3 - imagenesGuardadas.length;
        if (archivosPendientes.length > bdLimite) {
            alert('Solo se permiten 3 imágenes máximo en total.');
            if (btn) btn.disabled = false;
            return;
        }
        
        const fd = new FormData();
        archivosPendientes.forEach(f => fd.append('imagenes[]', f));
        fd.append('csrf_token', window.csrfToken);

        try {
            const res = await fetch('controllers/ProyectoController.php?op=subir_imagenes_temp', { method: 'POST', body: fd });
            const d = await res.json();
            if (d.status === 'success') {
                nuevasUrls = d.urls;
            } else {
                alert('Error subiendo imágenes: ' + d.message);
                if (btn) btn.disabled = false;
                return;
            }
        } catch (err) {
            alert('Error de red al subir imágenes.');
            if (btn) btn.disabled = false;
            return;
        }
    }

    const producto = {
        articulo_id,
        tipo,
        nombre,
        observaciones,
        cantidad: cantidad > 0 ? cantidad : 1,
        precio: precio >= 0 ? precio : 0,
        costo: costo,
        imagenes: [...imagenesGuardadas, ...nuevasUrls].slice(0, 3),
        tareas: editandoProductoIndex !== null && venta.detalles[editandoProductoIndex]
            ? (venta.detalles[editandoProductoIndex].tareas || [])
            : []
    };

    if (editandoProductoIndex !== null) {
        venta.detalles[editandoProductoIndex] = producto;
    } else {
        venta.detalles.push(producto);
    }

    cerrarModalProducto();
    renderProductos();
    if (btn) btn.disabled = false;
}

function eliminarProducto(index) {
    if (!venta.detalles[index]) return;

    const confirmado = confirm('¿Deseas eliminar este producto? También se eliminarán sus tareas asociadas.');
    if (!confirmado) return;

    venta.detalles.splice(index, 1);
    renderProductos();
}

    function renderProductos() {
            const cont = document.getElementById('contenedor-productos');
            cont.innerHTML = '';

            let optsCatalogo = '<option value="A medida">A medida</option>';
            catalogoArticulos.forEach(a => optsCatalogo += `<option value="${a.nombre}">${a.nombre}</option>`);

            let optsProv = '<option value="">Seleccionar Proveedor...</option>';
            listaProveedores.forEach(prov => optsProv += `<option value="${prov.id}">${prov.nombre}</option>`);

            venta.detalles.forEach((prod, pIndex) => {
                let subtotalProd = parseFloat(prod.precio || 0) * parseFloat(prod.cantidad || 0);
                let costoProd = parseFloat(prod.costo || 0) * parseFloat(prod.cantidad || 0);
                prod.tareas.forEach(t => costoProd += parseFloat(t.costo || 0));
                let gananciaProd = subtotalProd - costoProd;
                let margenProd = subtotalProd > 0 ? ((gananciaProd / subtotalProd) * 100) : 0;
                let colorGanancia = gananciaProd < 0 ? 'text-red-600' : 'text-green-600';
                let colorMargen = margenProd < 0 ? 'text-red-600' : 'text-cyan-600';
                let tareasHTML = prod.tareas.map((t, tIndex) => {
                    const diasAtrasoTarea = (t.fecha && t.fecha_original)
                        ? Math.round((new Date(t.fecha + 'T00:00:00') - new Date(t.fecha_original + 'T00:00:00')) / 86400000)
                        : 0;
                    const atrasoTareaHTML = diasAtrasoTarea > 0
                        ? `<span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-red-50 text-red-700" title="Fecha original: ${t.fecha_original}">+${diasAtrasoTarea} día${diasAtrasoTarea === 1 ? '' : 's'} de atraso</span>`
                        : '';
                    return `
                    <div class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <p class="text-sm font-semibold text-gray-900">${listaProveedores.find(p => String(p.id) === String(t.proveedor_id))?.nombre || 'Proveedor sin seleccionar'}</p>
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full ${t.estado=='En Produccion'?'bg-blue-100 text-blue-700':(t.estado=='Terminado'?'bg-green-100 text-green-700':'bg-gray-100 text-gray-600')}">${t.estado || 'Por Iniciar'}</span>
                                    ${atrasoTareaHTML}
                                </div>
                                <p class="text-sm text-gray-700">${escapeHTML(t.nombre || 'Sin concepto')}</p>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                                    <span><i class="fa-regular fa-calendar mr-1"></i>${t.fecha || 'Sin fecha'}</span>
                                    ${CAN_VIEW_FINANCIALS ? `<span class="font-semibold text-gray-800">${fmt.format(t.costo || 0)}</span>` : ''}
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button"
                                        onclick="abrirModalTarea(${pIndex}, ${tIndex})"
                                        class="w-8 h-8 rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-blue-600 hover:border-blue-200 flex items-center justify-center"
                                        title="Editar tarea">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </button>
                                <button type="button"
                                        onclick="eliminarTarea(${pIndex}, ${tIndex})"
                                        class="w-8 h-8 rounded-lg border border-gray-200 bg-white text-gray-500 hover:text-red-600 hover:border-red-200 flex items-center justify-center"
                                        title="Eliminar tarea">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                }).join('');

                let valorSeleccionado = prod.articulo_id ? prod.nombre : 'A medida';
                let miSelectCat = optsCatalogo.replace(`value="${valorSeleccionado}"`, `value="${valorSeleccionado}" selected`);
                let esAMedida = !prod.articulo_id;
                let inputNombreDisabled = esAMedida ? '' : 'disabled';
                let inputNombreBg = esAMedida ? 'bg-white' : 'bg-gray-100 text-gray-400';

    let btnGaleria = '';
    if (!prod.articulo_id && prod.imagenes && Array.isArray(prod.imagenes) && prod.imagenes.length > 0) {
        let urlsJson = JSON.stringify(prod.imagenes).replace(/"/g, '&quot;');
        let extra = prod.imagenes.length > 1
            ? `<span class="absolute -bottom-1 -right-1 bg-black text-white text-[9px] font-bold rounded-full w-4 h-4 flex items-center justify-center border border-white">+${prod.imagenes.length - 1}</span>`
            : '';
        btnGaleria = `
            <button type="button" onclick="abrirGaleria(${urlsJson})" class="relative w-9 h-9 rounded-lg overflow-hidden border border-gray-200 shadow-sm hover:scale-105 hover:border-black transition-transform shrink-0" title="Ver ${prod.imagenes.length} foto(s)">
                <img src="${prod.imagenes[0]}" class="w-full h-full object-cover">
                ${extra}
            </button>`;
    }

    let innerContent = `
    <div class="flex flex-wrap items-center gap-2">
        <p class="text-base font-bold text-gray-900 break-words">${escapeHTML(prod.nombre || 'Producto sin nombre')}</p>
        <span class="inline-flex items-center px-2 py-1 rounded-full bg-white border border-gray-200 text-[11px] font-semibold text-gray-500">
            ${prod.tareas.length} tarea(s)
        </span>
        ${btnGaleria}
    </div>

    <p class="text-xs text-gray-500 mt-1">${prod.articulo_id ? 'Artículo de catálogo' : 'Producto A medida'}</p>
    `;
    
    cont.innerHTML += `
                    <div class="px-6 lg:px-7 py-5 bg-white bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden mb-6">
    <div class="flex flex-col gap-4">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-gray-500 shrink-0">
                        <i class="fa-solid fa-box"></i>
                    </div>
                    <div class="min-w-0">
    ${innerContent}

    ${prod.observaciones ? `<p class="text-sm text-gray-600 mt-2 break-words">${escapeHTML(prod.observaciones)}</p>` : ''}
</div>
                </div>
            </div>

<div class="flex flex-col gap-3 lg:min-w-[520px]">
   <div class="flex flex-col lg:flex-row lg:items-center lg:justify-end gap-3">
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 lg:flex-1 min-w-0 rounded-xl bg-gray-50 border border-gray-200 px-3 py-2 text-xs leading-tight">
        <span class="inline-flex items-baseline gap-1 min-w-0">
            <span class="font-bold uppercase tracking-wide text-gray-500 shrink-0">Cant.</span>
            <span class="font-semibold text-gray-900 tabular-nums break-words">${prod.cantidad}</span>
        </span>

        <span class="inline-flex items-baseline gap-1 min-w-0">
            <span class="font-bold uppercase tracking-wide text-gray-500 shrink-0">Precio</span>
            <span class="font-semibold text-blue-700 tabular-nums break-words">${fmt.format(prod.precio || 0)}</span>
        </span>

        <span class="inline-flex items-baseline gap-1 min-w-0">
            <span class="font-bold uppercase tracking-wide text-gray-500 shrink-0">Total</span>
            <span class="font-semibold text-slate-900 tabular-nums break-words">${fmt.format(subtotalProd)}</span>
        </span>

        ${CAN_VIEW_FINANCIALS ? `
            <span class="inline-flex items-baseline gap-1 min-w-0">
                <span class="font-bold uppercase tracking-wide text-gray-500 shrink-0">Ganancia</span>
                <span class="font-semibold tabular-nums break-words ${colorGanancia}">${fmt.format(gananciaProd)}</span>
            </span>

            <span class="inline-flex items-baseline gap-1 min-w-0">
                <span class="font-bold uppercase tracking-wide text-gray-500 shrink-0">Margen</span>
                <span class="font-semibold tabular-nums break-words ${colorMargen}">${margenProd.toFixed(1)}%</span>
            </span>
        ` : ''}
    </div>

    <div class="flex items-center gap-2 lg:shrink-0">
        <button type="button"
                onclick="abrirModalProducto(${pIndex})"
                class="w-11 h-11 rounded-xl border border-gray-200 bg-white text-gray-600 hover:text-blue-600 hover:border-blue-200 flex items-center justify-center"
                title="Editar producto">
            <i class="fa-solid fa-pen"></i>
        </button>

        <button type="button"
                onclick="eliminarProducto(${pIndex})"
                class="w-11 h-11 rounded-xl border border-red-200 bg-white text-red-600 hover:bg-red-50 flex items-center justify-center"
                title="Eliminar producto">
            <i class="fa-solid fa-trash"></i>
        </button>
    </div>
</div>
</div>
    </div>
</div>

                     <div class="px-1 lg:px-5 pb-1 lg:pb-5">
    <div class="rounded-2xl bg-gray-50 border border-gray-200 p-4 lg:p-5">
        
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h4 class="text-xs font-bold text-gray-600 uppercase">
                    <i class="fa-solid fa-diagram-project mr-1"></i> Tareas de este producto
                </h4>
            
            </div>

            <button type="button"
                    onclick="agregarTarea(${pIndex})"
                    class="w-full sm:w-auto text-sm text-blue-600 font-bold border border-blue-100 bg-blue-50 px-3 py-2 rounded-lg hover:bg-blue-100">
                + Agregar tarea
            </button>
        </div>

        <div class="space-y-2">
            ${tareasHTML || '<div class="rounded-xl border border-dashed border-gray-200 bg-white p-4 text-sm text-gray-400 text-center">Sin tareas agregadas.</div>'}
        </div>
    </div>
</div>
 </div>
    </div>
</div>
                    </div>`;
            });
            calcularTodo(); 
        }

        function eliminarProducto(index) {
            venta.detalles.splice(index, 1);
            renderProductos();
        }

        function eliminarTarea(pIndex, tIndex) {
            if (!venta.detalles[pIndex]?.tareas?.[tIndex]) return;
            const confirmado = confirm('¿Deseas eliminar esta tarea?');
            if (!confirmado) return;
            venta.detalles[pIndex].tareas.splice(tIndex, 1);
            renderProductos();
        }

let editandoTarea = { productoIndex: null, tareaIndex: null };

function llenarSelectProveedoresTarea() {
    const select = document.getElementById('tarea-proveedor');
    if (!select) return;

    select.innerHTML = '<option value="">Seleccionar proveedor</option>';
    listaProveedores.forEach(prov => {
        select.innerHTML += `<option value="${prov.id}">${prov.nombre}</option>`;
    });
}

function abrirModalTarea(productoIndex, tareaIndex = null) {
    editandoTarea = { productoIndex, tareaIndex };

    const modal = document.getElementById('modal-tarea');
    const titulo = document.getElementById('titulo-modal-tarea');
    const proveedor = document.getElementById('tarea-proveedor');
    const nombre = document.getElementById('tarea-nombre');
    const fecha = document.getElementById('tarea-fecha');
    const estado = document.getElementById('tarea-estado');
    const costo = document.getElementById('tarea-costo');

    llenarSelectProveedoresTarea();

    if (tareaIndex !== null && venta.detalles[productoIndex]?.tareas?.[tareaIndex]) {
        const t = venta.detalles[productoIndex].tareas[tareaIndex];
        titulo.innerText = 'Editar Tarea';
        proveedor.value = t.proveedor_id || '';
        nombre.value = t.nombre || '';
        fecha.value = t.fecha || new Date().toISOString().split('T')[0];
        estado.value = t.estado || 'Por Iniciar';
        if (costo) costo.value = t.costo || 0;
    } else {
        titulo.innerText = 'Añadir Tarea';
        proveedor.value = '';
        nombre.value = '';
        fecha.value = new Date().toISOString().split('T')[0];
        estado.value = 'Por Iniciar';
        if (costo) costo.value = '';
    }

    modal.classList.remove('hidden');
}

function cerrarModalTarea() {
    document.getElementById('modal-tarea').classList.add('hidden');
    document.getElementById('form-tarea').reset();
    editandoTarea = { productoIndex: null, tareaIndex: null };
}

function guardarTareaDesdeModal(e) {
    e.preventDefault();

    const { productoIndex, tareaIndex } = editandoTarea;
    if (productoIndex === null || !venta.detalles[productoIndex]) return;

    const proveedor_id = document.getElementById('tarea-proveedor').value;
    const nombre = document.getElementById('tarea-nombre').value.trim();
    const fecha = document.getElementById('tarea-fecha').value;
    const estado = document.getElementById('tarea-estado').value;
    const costoInput = document.getElementById('tarea-costo');
    const costo = CAN_VIEW_FINANCIALS && costoInput ? parseFloat(costoInput.value || 0) : 0;

    if (!proveedor_id) {
        alert('Debes seleccionar el proveedor');
        return;
    }

    if (!nombre) {
        alert('Debes escribir la tarea o concepto');
        return;
    }

    if (!fecha) {
        alert('Debes seleccionar la fecha límite');
        return;
    }

    const tarea = { proveedor_id, nombre, costo, estado, fecha };

    if (tareaIndex !== null && venta.detalles[productoIndex].tareas[tareaIndex]) {
        venta.detalles[productoIndex].tareas[tareaIndex] = tarea;
    } else {
        venta.detalles[productoIndex].tareas.push(tarea);
    }

    cerrarModalTarea();
    renderProductos();
}

   function calcularTodo() {
    let v = 0, c = 0, abonos = 0;

    venta.abonos.forEach(a => abonos += parseFloat(a.monto || 0));

    venta.detalles.forEach(p => {
        v += (parseFloat(p.precio || 0) * parseFloat(p.cantidad || 0));
        p.tareas.forEach(t => c += parseFloat(t.costo || 0));
    });

    const ganancia = v - c;
    const margen = v > 0 ? ((ganancia / v) * 100) : 0;

    const kpiVenta = document.getElementById('kpi-venta-total');
    const kpiCosto = document.getElementById('kpi-costo-total');
    const kpiGanancia = document.getElementById('kpi-ganancia');
    const kpiMargen = document.getElementById('kpi-margen');

    if (kpiVenta) kpiVenta.innerText = fmt.format(v);
    if (kpiCosto) kpiCosto.innerText = '-' + fmt.format(c);
    if (kpiGanancia) kpiGanancia.innerText = fmt.format(ganancia);
    document.getElementById('kpi-saldo').innerText = fmt.format(v - abonos);
    if (kpiMargen) kpiMargen.innerHTML = `Margen: <span class="font-bold text-white">${margen.toFixed(1)}%</span>`;

    actualizarEstadoGlobalVisual();
}
function actualizarBotonEditarCliente() {
    const select = document.getElementById('cliente_id');
    const btn = document.getElementById('btn-editar-cliente');
    if (!select || !btn) return;

    if (select.value) {
        btn.classList.remove('hidden');
        btn.classList.add('flex');
    } else {
        btn.classList.add('hidden');
        btn.classList.remove('flex');
    }
}

function setTituloModalCliente(titulo) {
    const tituloModal = document.getElementById('titulo-modal-cliente');
    if (tituloModal) tituloModal.innerText = titulo;
}

function abrirModalCliente() {
    const form = document.getElementById('form-cliente-proyecto');
    if (form) form.reset();
    const idInput = document.getElementById('cliente-modal-id');
    if (idInput) idInput.value = '';
    setTituloModalCliente('Registrar Nuevo Cliente');
    document.getElementById('modal-cliente').classList.remove('hidden');
}

async function abrirModalEditarCliente() {
    const select = document.getElementById('cliente_id');
    const clienteId = select ? select.value : '';
    if (!clienteId) return;

    try {
        const res = await fetch(`controllers/ClienteController.php?op=obtener&id=${clienteId}`);
        const data = await res.json();

        if (!data || !data.id) {
            alert('No se pudo cargar el cliente seleccionado');
            return;
        }

        const form = document.getElementById('form-cliente-proyecto');
        form.reset();
        form.elements.id.value = data.id || '';
        form.elements.tipo_documento.value = data.tipo_documento || 'CC';
        form.elements.numero_documento.value = data.numero_documento || '';
        form.elements.nombre_completo.value = data.nombre_completo || '';
        form.elements.nombre_empresa.value = data.nombre_empresa || '';
        form.elements.ciudad.value = data.ciudad || '';
        form.elements.direccion.value = data.direccion || '';
        form.elements.telefono.value = data.telefono || '';
        form.elements.email.value = data.email || '';

        setTituloModalCliente('Editar Cliente');
        document.getElementById('modal-cliente').classList.remove('hidden');
    } catch (error) {
        console.error(error);
        alert('Ocurrió un error al cargar el cliente');
    }
}

function cerrarModalCliente() {
    document.getElementById('modal-cliente').classList.add('hidden');
    document.getElementById('form-cliente-proyecto').reset();
    const idInput = document.getElementById('cliente-modal-id');
    if (idInput) idInput.value = '';
    setTituloModalCliente('Registrar Nuevo Cliente');
}

document.addEventListener('DOMContentLoaded', () => {
    const formCliente = document.getElementById('form-cliente-proyecto');
    if (formCliente) {
        formCliente.addEventListener('submit', guardarClienteCompletoDesdeProyecto);
    }

    const formAbono = document.getElementById('form-abono');
    if (formAbono) {
        formAbono.addEventListener('submit', guardarAbonoDesdeModal);
    }

    const formTarea = document.getElementById('form-tarea');
    if (formTarea) {
        formTarea.addEventListener('submit', guardarTareaDesdeModal);
    }
    const formProducto = document.getElementById('form-producto');
if (formProducto) {
    formProducto.addEventListener('submit', guardarProductoDesdeModal);
}

const selectTipoProducto = document.getElementById('producto-tipo');
if (selectTipoProducto) {
    selectTipoProducto.addEventListener('change', toggleNombreProductoModal);
}

const selectCliente = document.getElementById('cliente_id');
const inputCliente = document.getElementById('cliente_buscador');
if (selectCliente) {
    actualizarBotonEditarCliente();
}
if (inputCliente) {
    inputCliente.addEventListener('input', sincronizarClienteDesdeTexto);
    inputCliente.addEventListener('change', sincronizarClienteDesdeTexto);
    inputCliente.addEventListener('blur', sincronizarClienteDesdeTexto);
}
});

async function guardarClienteCompletoDesdeProyecto(e) {
    e.preventDefault();

    const form = document.getElementById('form-cliente-proyecto');
    const clienteEditadoId = form.elements.id.value;
    const formData = new FormData(form);
    formData.append('ajax', '1');
    formData.append('csrf_token', window.csrfToken);
    const op = clienteEditadoId ? 'actualizar' : 'guardar';

    try {
        const res = await fetch(`controllers/ClienteController.php?op=${op}`, {
            method: 'POST',
            body: formData
        });

        const data = await res.json();

        if (data.status === 'success') {
            await cargarDatosBase();
            seleccionarClientePorId(clienteEditadoId || data.id);
            cerrarModalCliente();
        } else {
            alert(data.message || 'No se pudo guardar el cliente');
        }
    } catch (error) {
        console.error(error);
        alert('Ocurrió un error al guardar el cliente');
    }
}
function actualizarEstadoGlobalVisual() {
    const totalProductos = venta.detalles.length;
    let productosTerminados = 0;
    let hayEnProduccion = false;

    venta.detalles.forEach(prod => {
        if (prod.articulo_id && !esProyectoInterno) {
            productosTerminados++;
            return;
        }

        const tareasValidas = (prod.tareas || []).filter(t => t.proveedor_id);
        if (!tareasValidas.length) return;

        let todasTerminadas = true;
        tareasValidas.forEach(t => {
            const estado = (t.estado || '').trim();
            if (estado !== 'Terminado') todasTerminadas = false;
            if (estado === 'En Produccion') hayEnProduccion = true;
        });

        if (todasTerminadas) productosTerminados++;
    });

    let texto = 'POR INICIAR';
    let clases = 'inline-block text-xs font-bold px-2 py-1 rounded uppercase ';

    if (totalProductos > 0) {
        if (productosTerminados === totalProductos) {
            texto = 'TERMINADO';
            clases += 'bg-green-100 text-green-700';
        } else if (hayEnProduccion || productosTerminados > 0) {
            texto = 'EN PRODUCCION';
            clases += 'bg-blue-100 text-blue-700';
        } else {
            texto = 'POR INICIAR';
            clases += 'bg-gray-100 text-gray-500';
        }
    } else {
        clases += 'bg-gray-100 text-gray-500';
    }

    const badge = document.getElementById('badge-estado-global');
    if (badge) {
        badge.innerText = texto;
        badge.className = clases;
    }
}
let mediosPagoIngreso = [];
async function cargarMediosPagoIngreso() {
    try {
        const res = await fetch('controllers/ParametroController.php?op=listar_medios_pago&tipo=ingreso');
        mediosPagoIngreso = await res.json();
        llenarSelectMetodoAbono();
    } catch (error) {
        console.error('Error cargando medios de pago de ingreso:', error);
        mediosPagoIngreso = [];
        llenarSelectMetodoAbono();
    }
}
function llenarSelectMetodoAbono() {
    const select = document.getElementById('abono-metodo');
    if (!select) return;

    select.innerHTML = '<option value="">Seleccionar</option>';

    mediosPagoIngreso.forEach(m => {
        select.innerHTML += `<option value="${m.nombre}">${m.nombre}</option>`;
    });
}

function getOptionsMediosPagoIngreso(selected = '') {
    let html = '<option value="">Seleccionar</option>';

    mediosPagoIngreso.forEach(m => {
        const sel = selected === m.nombre ? 'selected' : '';
        html += `<option value="${m.nombre}" ${sel}>${m.nombre}</option>`;
    });

    return html;
}
function cambiarTipoArticulo(pIndex, valorSeleccionado) {
    const producto = venta.detalles[pIndex];
    const articulo = catalogoArticulos.find(a => a.nombre === valorSeleccionado);

    if (valorSeleccionado === 'A medida') {
        producto.tipo = 'A medida';
        producto.articulo_id = null;
        producto.nombre = '';
    } else {
        producto.tipo = valorSeleccionado;
        producto.articulo_id = articulo ? articulo.id : null;
        producto.nombre = valorSeleccionado;
    }

    renderProductos();
}
</script>
<!-- Barra de acciones móvil -->
<div class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-gray-200 px-3 py-3 shadow-[0_-4px_12px_rgba(0,0,0,0.08)]">
    <div class="grid grid-cols-3 gap-2">
        <a id="btn-comprobante-mobile"
           href="#"
           target="_blank"
           class="hidden text-center px-3 py-3 bg-white border border-gray-300 rounded-lg text-sm font-medium">
            <i class="fa-solid fa-file-pdf text-red-500 mr-1"></i> Comp.
        </a>

        <a href="index.php?action=proyectos"
           id="btn-cancelar-mobile"
           class="text-center px-3 py-3 bg-white border border-gray-300 rounded-lg text-sm font-medium">
            Cancelar
        </a>

        <button onclick="guardarVenta()"
                class="px-3 py-3 bg-black text-white rounded-lg text-sm font-bold">
            Guardar
        </button>
    </div>
</div>

<!-- LIGHTBOX GALERÍA -->
<div id="modal-galeria" onclick="if(event.target===this) cerrarGaleria()" class="fixed inset-0 bg-black/90 hidden items-center justify-center backdrop-blur-sm transition-opacity" style="z-index: 9999;">
    <button onclick="cerrarGaleria()" class="absolute top-4 right-4 sm:top-6 sm:right-6 w-10 h-10 bg-white/10 hover:bg-red-500 rounded-full text-white text-xl flex items-center justify-center transition z-10" title="Cerrar (Esc)">
        <i class="fa-solid fa-xmark"></i>
    </button>

    <div id="galeria-contador" class="absolute top-4 left-4 sm:top-6 sm:left-6 bg-white/10 text-white text-xs font-bold px-3 py-1.5 rounded-full tabular-nums"></div>

    <button id="galeria-prev" onclick="navegarGaleria(-1)" class="absolute left-2 sm:left-6 top-1/2 -translate-y-1/2 w-11 h-11 bg-white/10 hover:bg-white/20 rounded-full text-white text-lg flex items-center justify-center transition z-10">
        <i class="fa-solid fa-chevron-left"></i>
    </button>
    <button id="galeria-next" onclick="navegarGaleria(1)" class="absolute right-2 sm:right-6 top-1/2 -translate-y-1/2 w-11 h-11 bg-white/10 hover:bg-white/20 rounded-full text-white text-lg flex items-center justify-center transition z-10">
        <i class="fa-solid fa-chevron-right"></i>
    </button>

    <div id="galeria-imagen-wrap" class="w-full h-full flex items-center justify-center p-6 sm:p-16">
        <img id="galeria-imagen" src="" class="max-h-full max-w-full object-contain rounded-xl shadow-2xl select-none">
    </div>

    <div id="galeria-dots" class="absolute bottom-5 left-1/2 -translate-x-1/2 flex items-center gap-1.5"></div>
</div>

<script>
let galeriaUrls = [];
let galeriaIndex = 0;
let galeriaTouchStartX = null;

function abrirGaleria(data, indiceInicial = 0) {
    let urls = data;
    if (typeof urls === 'string') {
        try { urls = JSON.parse(urls); } catch(e) {}
    }
    if (!urls || !Array.isArray(urls) || !urls.length) return;

    galeriaUrls = urls;
    galeriaIndex = Math.min(Math.max(0, indiceInicial), urls.length - 1);
    renderGaleria();

    document.getElementById('modal-galeria').classList.remove('hidden');
    document.getElementById('modal-galeria').classList.add('flex');
    document.addEventListener('keydown', manejarTecladoGaleria);
}

function renderGaleria() {
    document.getElementById('galeria-imagen').src = galeriaUrls[galeriaIndex];

    const multiple = galeriaUrls.length > 1;
    document.getElementById('galeria-contador').classList.toggle('hidden', !multiple);
    document.getElementById('galeria-contador').textContent = `${galeriaIndex + 1} / ${galeriaUrls.length}`;
    document.getElementById('galeria-prev').classList.toggle('hidden', !multiple);
    document.getElementById('galeria-next').classList.toggle('hidden', !multiple);

    const dots = document.getElementById('galeria-dots');
    dots.classList.toggle('hidden', !multiple);
    dots.innerHTML = multiple
        ? galeriaUrls.map((_, i) => `<span class="w-1.5 h-1.5 rounded-full transition-all ${i === galeriaIndex ? 'bg-white w-4' : 'bg-white/40'}"></span>`).join('')
        : '';
}

function navegarGaleria(delta) {
    if (!galeriaUrls.length) return;
    galeriaIndex = (galeriaIndex + delta + galeriaUrls.length) % galeriaUrls.length;
    renderGaleria();
}

function manejarTecladoGaleria(e) {
    if (e.key === 'Escape') cerrarGaleria();
    if (e.key === 'ArrowLeft') navegarGaleria(-1);
    if (e.key === 'ArrowRight') navegarGaleria(1);
}

function cerrarGaleria() {
    document.getElementById('modal-galeria').classList.add('hidden');
    document.getElementById('modal-galeria').classList.remove('flex');
    document.removeEventListener('keydown', manejarTecladoGaleria);
}

(function initSwipeGaleria() {
    const wrap = document.getElementById('galeria-imagen-wrap');
    if (!wrap) return;
    wrap.addEventListener('touchstart', e => { galeriaTouchStartX = e.touches[0].clientX; }, { passive: true });
    wrap.addEventListener('touchend', e => {
        if (galeriaTouchStartX === null) return;
        const delta = e.changedTouches[0].clientX - galeriaTouchStartX;
        if (Math.abs(delta) > 40) navegarGaleria(delta > 0 ? -1 : 1);
        galeriaTouchStartX = null;
    }, { passive: true });
})();
</script>
</body>
</html>
