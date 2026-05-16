<?php
if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canViewFinancials = can_view_financials();
$canCreateProyectos = can('proyectos.create');
$canEditProyectos = can('proyectos.edit');
$canDeleteProyectos = can('proyectos.delete');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- OneSignal Push -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    <script>
      window.OneSignalDeferred = window.OneSignalDeferred || [];
      OneSignalDeferred.push(async function(OneSignal) {
        await OneSignal.init({
          appId: "c1a4e710-2fcd-4aeb-9719-a1d348ccdd33",
          notifyButton: {
            enable: true,
            text: {
                'tip.state.unsubscribed': 'Suscribirse a alertas',
                'tip.state.subscribed': 'Estás suscrito a alertas',
                'tip.state.blocked': 'Has bloqueado las alertas'
            }
          }
        });
        OneSignal.Slidedown.promptPush();
      });
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyectos - MVP Muebles</title>
    <link rel="stylesheet" href="dist/output.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="image/logo.jpeg">
    <link rel="apple-touch-icon" href="image/logo.jpeg">
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex flex-row overflow-hidden">

    <?php $page = 'proyectos'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col h-full overflow-hidden">
         <!-- TOPBAR MÓVIL -->
    <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:hidden z-10 sticky top-0 flex-shrink-0">
    <!-- OneSignal Push -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    <script>
      window.OneSignalDeferred = window.OneSignalDeferred || [];
      OneSignalDeferred.push(async function(OneSignal) {
        await OneSignal.init({
          appId: "c1a4e710-2fcd-4aeb-9719-a1d348ccdd33",
          notifyButton: {
            enable: true,
            text: {
                'tip.state.unsubscribed': 'Suscribirse a alertas',
                'tip.state.subscribed': 'Estás suscrito a alertas',
                'tip.state.blocked': 'Has bloqueado las alertas'
            }
          }
        });
        OneSignal.Slidedown.promptPush();
      });
    </script>
    <!-- OneSignal Push -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    
    
    
        <button onclick="toggleMenu()" class="text-gray-900 focus:outline-none p-2">
            <i class="fa-solid fa-bars text-xl"></i>
        </button>
        <span class="font-serif font-bold text-lg">MetalMadera ERP</span>
        <div class="w-8"></div>
    </header>
        <!-- HEADER -->
        <header class="hidden lg:flex bg-white border-b border-gray-200 h-16 items-center justify-between px-8 flex-shrink-0">
    <!-- OneSignal Push -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    <script>
      window.OneSignalDeferred = window.OneSignalDeferred || [];
      OneSignalDeferred.push(async function(OneSignal) {
        await OneSignal.init({
          appId: "c1a4e710-2fcd-4aeb-9719-a1d348ccdd33",
          notifyButton: {
            enable: true,
            text: {
                'tip.state.unsubscribed': 'Suscribirse a alertas',
                'tip.state.subscribed': 'Estás suscrito a alertas',
                'tip.state.blocked': 'Has bloqueado las alertas'
            }
          }
        });
        OneSignal.Slidedown.promptPush();
      });
    </script>
    <!-- OneSignal Push -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    
    
    
            <h1 class="text-xl font-bold text-gray-900">Proyectos Vigentes</h1>
            <?php if ($canCreateProyectos): ?>
            <a href="index.php?action=proyecto_form" class="bg-black hover:bg-gray-800 text-white px-5 py-2.5 rounded-md text-sm font-medium transition shadow-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> Nueva Venta
            </a>
            <?php endif; ?>
        </header>

        <!-- CONTENIDO -->
        <main class="flex-1 overflow-y-auto p-4 lg:p-8 relative pb-24 lg:pb-8">
            <div class="max-w-7xl mx-auto">
                
                <!-- FILTROS -->
                <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col lg:flex-row gap-3 lg:gap-4">
                    <input type="text" id="filtro-busqueda" onkeyup="renderTabla()" placeholder="Buscar por cliente o código..." class="border border-gray-300 rounded-md px-3 py-3 lg:py-2 text-sm w-full lg:w-1/3 outline-none focus:ring-1 focus:ring-black">
                    <select id="filtro-estado" onchange="renderTabla()" class="border border-gray-300 rounded-md px-3 py-3 lg:py-2 text-sm outline-none focus:ring-1 focus:ring-black w-full lg:w-auto">
                        <option value="">Todos los Estados</option>
                        <option value="POR INICIAR">POR INICIAR</option>
                        <option value="EN PRODUCCION">EN PRODUCCION</option>
                        <option value="TERMINADO">TERMINADO</option>
                    </select>
                </div>

                <div id="cards-proyectos" class="space-y-3 lg:hidden"></div>

                <!-- TABLA -->
                <div class="hidden lg:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-500 uppercase bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4 font-medium whitespace-nowrap">Código</th>
                                <th class="px-6 py-4 font-medium">Cliente</th>
                                <th class="px-6 py-4 font-medium whitespace-nowrap">Estado</th>
                                <th class="px-6 py-4 font-medium whitespace-nowrap">Progreso</th>
                                <th class="px-6 py-4 font-medium text-right whitespace-nowrap">Fecha Compra</th>
                                <th class="px-6 py-4 font-medium text-right whitespace-nowrap">Entrega</th>
                                <th class="px-6 py-4 font-medium text-right whitespace-nowrap">Abono</th>
                                <th class="px-6 py-4 font-medium text-right whitespace-nowrap">Total</th>
                                <th class="px-6 py-4 font-medium text-right whitespace-nowrap"></th>
                            </tr>
                        </thead>
                        <tbody id="tabla-proyectos" class="divide-y divide-gray-100">
                            <tr><td colspan="9" class="text-center py-6 text-gray-400">Cargando datos...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
                <?php if ($canCreateProyectos): ?>
                <a href="index.php?action=proyecto_form" class="lg:hidden fixed bottom-5 right-5 z-30 w-14 h-14 rounded-full bg-black text-white shadow-2xl flex items-center justify-center text-xl">
            <i class="fa-solid fa-plus"></i>
        </a>
                <?php endif; ?>
        </main>
    </div>

    <script>
        let proyectosGlobales =[];
        const CAN_VIEW_FINANCIALS = <?php echo $canViewFinancials ? 'true' : 'false'; ?>;
        const CAN_EDIT_PROYECTOS = <?php echo $canEditProyectos ? 'true' : 'false'; ?>;
        const CAN_DELETE_PROYECTOS = <?php echo $canDeleteProyectos ? 'true' : 'false'; ?>;
        const fmt = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });

        document.addEventListener('DOMContentLoaded', cargarProyectos);

        async function cargarProyectos() {
            try {
                const res = await fetch('controllers/ProyectoController.php?op=listar');
                proyectosGlobales = await res.json();
                renderTabla();
            } catch (e) {
                console.error("Error BD", e);
            }
        }

        function renderTabla() {
    const filtroBusqueda = document.getElementById('filtro-busqueda').value.toLowerCase();
    const filtroEstado = document.getElementById('filtro-estado').value;
    const tbody = document.getElementById('tabla-proyectos');
    const cards = document.getElementById('cards-proyectos');
    tbody.innerHTML = '';
    if (cards) cards.innerHTML = '';

    const filtrados = proyectosGlobales.filter(p => {
        const matchTexto = (p.codigo_pry || '').toLowerCase().includes(filtroBusqueda) || (p.nombre_cliente || '').toLowerCase().includes(filtroBusqueda);
        const matchEstado = filtroEstado === '' || p.estado_global === filtroEstado;
        return matchTexto && matchEstado;
    });

    if (filtrados.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-6 text-gray-400">No se encontraron proyectos.</td></tr>';
        if (cards) cards.innerHTML = '<div class="bg-white border border-dashed border-gray-200 rounded-xl p-6 text-center text-sm text-gray-400">No se encontraron proyectos.</div>';
        return;
    }

    filtrados.forEach(p => {
        let estadoClass = 'bg-gray-100 text-gray-800';

                if (p.estado_global === 'POR INICIAR') {
    estadoClass = 'bg-gray-100 text-gray-800';
} else if (p.estado_global === 'EN PRODUCCION') {
    estadoClass = 'bg-blue-100 text-blue-800';
} else if (p.estado_global === 'TERMINADO') {
    estadoClass = 'bg-green-100 text-green-800';
}

        const cliente = p.nombre_empresa ? `<span class="font-bold">${p.nombre_empresa}</span><br><span class="text-[10px] text-gray-500">${p.nombre_cliente}</span>` : `<span class="font-bold">${p.nombre_cliente}</span>`;
        const fechaCompra = p.created_at ? p.created_at.split(' ')[0] : '---';

        // CREAMOS LA FILA Y AGREGAMOS EL EVENTO MEDIANTE JS PARA EVITAR ERRORES DE STRING
        const tr = document.createElement('tr');
        tr.className = `hover:bg-gray-50 ${CAN_EDIT_PROYECTOS ? 'cursor-pointer' : ''} transition border-b border-gray-50`;
        if (CAN_EDIT_PROYECTOS) {
            tr.onclick = function() { window.location.href = `index.php?action=proyecto_form&id=${p.id}`; };
        }
        
        tr.innerHTML = `
            <td class="px-6 py-4 font-bold text-gray-900 whitespace-nowrap">${p.codigo_pry || '---'}</td>
            <td class="px-6 py-4 min-w-[160px]">${cliente}</td>
            <td class="px-6 py-4 whitespace-nowrap"><span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider ${estadoClass}">${p.estado_global || '---'}</span></td>
            <td class="px-6 py-4 whitespace-nowrap">
                <div class="w-24 bg-gray-200 rounded-full h-1.5 mt-1">
                    <div class="bg-black h-1.5 rounded-full" style="width: ${p.progreso || 0}%"></div>
                </div>
                <span class="text-[10px] text-gray-500 mt-1 block">${p.progreso || 0}% completado</span>
            </td>
            <td class="px-6 py-4 text-right text-gray-600 text-sm whitespace-nowrap">${fechaCompra}</td>
            <td class="px-6 py-4 text-right text-gray-900 font-medium text-sm whitespace-nowrap">${p.fecha_entrega_prometida || '---'}</td>
            <td class="px-6 py-4 text-right font-bold text-green-600 text-sm whitespace-nowrap">${fmt.format(p.total_abonado || 0)}</td>
            <td class="px-6 py-4 text-right font-bold text-gray-900 text-sm whitespace-nowrap">${fmt.format(p.valor_total_venta || 0)}</td>
            <td class="px-6 py-4 text-right whitespace-nowrap">
                ${CAN_DELETE_PROYECTOS ? `
                <button onclick="event.stopPropagation(); confirmarEliminar(${p.id}, '${(p.codigo_pry || '').replace(/'/g,"\\'")}', '${(p.nombre_empresa || p.nombre_cliente || '').replace(/'/g,"\\'")}' )"
                    class="w-8 h-8 rounded-lg border border-red-200 bg-white text-red-400 hover:bg-red-50 hover:text-red-600 hover:border-red-300 flex items-center justify-center transition" title="Eliminar proyecto">
                    <i class="fa-solid fa-trash text-xs"></i>
                </button>
                ` : ''}
            </td>
        `;
        tbody.appendChild(tr);

        if (cards) {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = `w-full text-left bg-white rounded-xl border border-gray-200 p-4 shadow-sm ${CAN_EDIT_PROYECTOS ? '' : 'cursor-default'}`;
            if (CAN_EDIT_PROYECTOS) {
                card.onclick = function() { window.location.href = `index.php?action=proyecto_form&id=${p.id}`; };
            }
            card.innerHTML = `
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-xs uppercase tracking-[0.2em] text-gray-400 font-bold">${p.codigo_pry || '---'}</p>
                        <p class="mt-1 font-bold text-gray-900">${p.nombre_empresa || p.nombre_cliente || 'Sin cliente'}</p>
                        ${p.nombre_empresa ? `<p class="text-xs text-gray-500 mt-1">${p.nombre_cliente || ''}</p>` : ''}
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-[10px] font-bold uppercase ${estadoClass}">${p.estado_global || '---'}</span>
                        ${CAN_DELETE_PROYECTOS ? `<button onclick="event.stopPropagation(); confirmarEliminar(${p.id}, '${(p.codigo_pry || '').replace(/'/g,"\\'")}', '${(p.nombre_empresa || p.nombre_cliente || '').replace(/'/g,"\\'")}' )"
                            class="w-8 h-8 rounded-lg border border-red-200 bg-white text-red-400 hover:bg-red-50 hover:text-red-600 flex items-center justify-center transition shrink-0">
                            <i class="fa-solid fa-trash text-xs"></i>
                        </button>` : ''}
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Entrega</p>
                        <p class="mt-1 font-semibold text-gray-800">${p.fecha_entrega_prometida || '---'}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Progreso</p>
                        <p class="mt-1 font-semibold text-gray-800">${p.progreso || 0}%</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Abonado</p>
                        <p class="mt-1 font-semibold text-green-700">${fmt.format(p.total_abonado || 0)}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Total</p>
                        <p class="mt-1 font-semibold text-gray-900">${fmt.format(p.valor_total_venta || 0)}</p>
                    </div>
                </div>
            `;
            cards.appendChild(card);
        }
    });
}
        let proyectoAEliminar = null;

        function confirmarEliminar(id, codigo, cliente) {
            proyectoAEliminar = id;
            document.getElementById('modal-eliminar-codigo').textContent  = codigo;
            document.getElementById('modal-eliminar-cliente').textContent = cliente;
            document.getElementById('modal-eliminar').classList.remove('hidden');
        }

        function cerrarModalEliminar() {
            proyectoAEliminar = null;
            document.getElementById('modal-eliminar').classList.add('hidden');
        }

        async function ejecutarEliminar() {
            if (!proyectoAEliminar) return;

            const btn = document.getElementById('btn-confirmar-eliminar');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Eliminando...';

            const fd = new FormData();
            fd.append('proyecto_id', proyectoAEliminar);
            fd.append('csrf_token', window.csrfToken);

            try {
                const res  = await fetch('controllers/ProyectoController.php?op=eliminar', { method: 'POST', body: fd });
                const data = await res.json();

                if (data.status === 'success') {
                    proyectosGlobales = proyectosGlobales.filter(p => p.id != proyectoAEliminar);
                    cerrarModalEliminar();
                    renderTabla();
                } else {
                    alert(data.message || 'No se pudo eliminar el proyecto.');
                }
            } catch (e) {
                alert('Error de conexión al servidor.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-trash mr-2"></i> Sí, eliminar';
            }
        }
    </script>

    <!-- MODAL CONFIRMAR ELIMINACIÓN -->
    <div id="modal-eliminar" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-red-600 px-6 py-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-white text-lg"></i>
                </div>
                <div>
                    <h3 class="text-white font-bold text-base">Eliminar Proyecto</h3>
                    <p class="text-red-100 text-xs mt-0.5">Esta acción no se puede deshacer</p>
                </div>
            </div>
            <div class="px-6 py-6">
                <p class="text-gray-700 text-sm leading-relaxed">
                    Estás a punto de eliminar el proyecto
                    <span class="font-bold text-gray-900" id="modal-eliminar-codigo"></span>
                    de <span class="font-bold text-gray-900" id="modal-eliminar-cliente"></span>.
                </p>
                <p class="text-gray-500 text-sm mt-2">
                    Se eliminarán todos sus productos, tareas y abonos registrados.
                </p>
            </div>
            <div class="px-6 pb-6 flex gap-3 justify-end">
                <button onclick="cerrarModalEliminar()" class="px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-gray-700 text-sm font-medium hover:bg-gray-50 transition">
                    Cancelar
                </button>
                <button id="btn-confirmar-eliminar" onclick="ejecutarEliminar()" class="px-5 py-2.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-bold transition flex items-center gap-2 shadow-md">
                    <i class="fa-solid fa-trash mr-2"></i> Sí, eliminar
                </button>
            </div>
        </div>
    </div>
</body>
</html>
