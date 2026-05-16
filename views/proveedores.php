<?php
if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canCreateProveedores = can('proveedores.create');
$canEditProveedores = can('proveedores.edit');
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Proveedores - MVP Muebles</title>
    <link rel="stylesheet" href="dist/output.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="icon" href="image/logo.jpeg">
    <link rel="apple-touch-icon" href="image/logo.jpeg">
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex overflow-hidden">

    <!-- IMPORTAR SIDEBAR CENTRALIZADO -->
    <?php $page = 'proveedores'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden h-full relative">
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:hidden">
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
    
    
    
            <button onclick="toggleMenu()" class="text-gray-900"><i class="fa-solid fa-bars text-xl"></i></button>
            <span class="font-serif font-bold text-lg">Proveedores</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 lg:p-8">
            <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Aliados y Proveedores</h1>
                    <p class="text-sm text-gray-500">Gestión de talleres y sus especialidades.</p>
                </div>
                <div class="flex gap-3 w-full md:w-auto">
                    <!-- Campo de Búsqueda -->
                    <div class="relative flex-1">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" id="filtro-nombre" onkeyup="cargarProveedores()" placeholder="Buscar por nombre..." class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-1 focus:ring-black focus:border-black">
                    </div>
                    <?php if ($canCreateProveedores): ?>
                    <button onclick="abrirModalCrear()" class="bg-black text-white px-4 py-2 rounded-lg text-sm font-medium shadow-md hover:bg-gray-800 transition flex items-center gap-2 flex-shrink-0">
                        <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">Nuevo Proveedor</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Alertas (añadidas) -->
            <?php if(isset($_GET['status'])): ?>
                <?php if($_GET['status'] == 'success'): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 text-sm">¡Operación realizada con éxito!</div>
                <?php elseif($_GET['status'] == 'error'): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm">Error al guardar o actualizar el proveedor.</div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Tabla -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-xs">
                            <tr>
                                <th class="px-6 py-3">Proveedor</th>
                                <th class="px-6 py-3">Categoría</th>
                                <th class="px-6 py-3 w-1/3">Tareas / Habilidades</th>
                                <th class="px-6 py-3">Contacto</th>
                                <th class="px-6 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-proveedores" class="divide-y divide-gray-100">
                            <tr><td colspan="5" class="px-6 py-4 text-center text-gray-400">Cargando aliados...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL (Para Crear y Editar) -->
    <div id="modal-proveedor" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 id="modal-title" class="font-bold text-lg text-gray-900">Registrar Proveedor</h3>
                <button onclick="document.getElementById('modal-proveedor').classList.add('hidden')" class="text-gray-400 hover:text-red-500"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            
            <form id="form-proveedor" action="controllers/ProveedorController.php?op=guardar" method="POST" class="p-6 space-y-4" onsubmit="prepararEnvio()">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="id" id="proveedor-id"> <!-- Campo oculto para el ID en edición -->

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del Taller</label>
                    <input type="text" name="nombre" id="nombre-proveedor" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Carpintería Los Pinos">
                </div>
                
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Especialidad Principal</label>
                    <input type="text" list="lista-categorias" name="categoria" id="categoria-proveedor" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Tapicería" autocomplete="off">
                    <datalist id="lista-categorias"></datalist>
                </div>

                <!-- TAREAS (TAGS INPUT) -->
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Tareas que realiza (Presiona Enter)</label>
                    <div class="border border-gray-300 rounded p-2 bg-white flex flex-wrap gap-2 focus-within:ring-1 focus-within:ring-black">
                        <div id="contenedor-tags" class="flex flex-wrap gap-2"></div>
                        <input type="text" id="input-tarea" list="lista-tareas" class="flex-1 text-sm outline-none min-w-[100px]" placeholder="Escribe y Enter..." autocomplete="off">
                    </div>
                    <datalist id="lista-tareas"></datalist>
                    <input type="hidden" name="lista_tareas" id="hidden-tareas">
                    <p class="text-[10px] text-gray-400 mt-1">Ej: Corte, Lijado, Pintura, Transporte</p>
                </div>

                <!-- Contacto -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Teléfono</label>
                        <input type="text" name="telefono" id="telefono-proveedor" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Ciudad</label>
                        <input type="text" list="lista-ciudades" name="ciudad" id="ciudad-proveedor" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" value="Bogotá" autocomplete="off">
                        <datalist id="lista-ciudades"></datalist>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-lg transition shadow-md" id="submit-button">Guardar Proveedor</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let tareas = []; // Array para guardar los tags
        let allProveedores = []; // Para el filtro de búsqueda
        const CAN_EDIT_PROVEEDORES = <?php echo $canEditProveedores ? 'true' : 'false'; ?>;

        document.addEventListener('DOMContentLoaded', () => {
            cargarProveedores(); // Carga inicial
            cargarSugerencias();
            
            // Lógica de Tags
            const inputTarea = document.getElementById('input-tarea');
            inputTarea.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const valor = this.value.trim();
                    if (valor && !tareas.includes(valor)) {
                        agregarTag(valor);
                        this.value = '';
                    }
                }
            });
        });

        // Toggle Menú Móvil (del sidebar.php)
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

        function agregarTag(texto) {
            tareas.push(texto);
            renderTags();
        }

        function eliminarTag(texto) {
            tareas = tareas.filter(t => t !== texto);
            renderTags();
        }

        function renderTags() {
            const contenedor = document.getElementById('contenedor-tags');
            contenedor.innerHTML = '';
            tareas.forEach(t => {
                const tag = document.createElement('span');
                tag.className = 'bg-gray-200 text-gray-800 text-xs px-2 py-1 rounded flex items-center gap-1';
                tag.innerHTML = `${t} <button type="button" onclick="eliminarTag('${t}')" class="text-gray-500 hover:text-red-500 font-bold ml-1">×</button>`;
                contenedor.appendChild(tag);
            });
            document.getElementById('hidden-tareas').value = tareas.join(','); // Actualizar input oculto
        }

        function prepararEnvio() {
            document.getElementById('hidden-tareas').value = tareas.join(',');
        }

        function abrirModalCrear() {
            document.getElementById('modal-title').innerText = 'Registrar Proveedor';
            document.getElementById('form-proveedor').action = 'controllers/ProveedorController.php?op=guardar';
            document.getElementById('proveedor-id').value = '';
            document.getElementById('nombre-proveedor').value = '';
            document.getElementById('categoria-proveedor').value = '';
            document.getElementById('telefono-proveedor').value = '';
            document.getElementById('ciudad-proveedor').value = 'Bogotá'; // Valor por defecto
            tareas = []; renderTags(); // Limpiar tags
            document.getElementById('submit-button').innerText = 'Guardar Proveedor';
            document.getElementById('modal-proveedor').classList.remove('hidden');
        }

        async function abrirModalEditar(id) {
            document.getElementById('modal-title').innerText = 'Editar Proveedor';
            document.getElementById('form-proveedor').action = 'controllers/ProveedorController.php?op=actualizar';
            document.getElementById('submit-button').innerText = 'Actualizar Proveedor';
            
            // Cargar datos del proveedor
            const response = await fetch(`controllers/ProveedorController.php?op=obtener&id=${id}`);
            const prov = await response.json();

            document.getElementById('proveedor-id').value = prov.id;
            document.getElementById('nombre-proveedor').value = prov.nombre;
            document.getElementById('categoria-proveedor').value = prov.categoria;
            document.getElementById('telefono-proveedor').value = prov.telefono;
            document.getElementById('ciudad-proveedor').value = prov.ciudad;
            
            // Cargar tareas (skills)
            tareas = [];
            if (prov.tareas_list) { // Asegurarse de que el campo exista y no sea nulo
                prov.tareas_list.split(',').forEach(t => {
                    tareas.push(t.trim());
                });
            }
            renderTags();

            document.getElementById('modal-proveedor').classList.remove('hidden');
        }


        async function cargarSugerencias() {
            const response = await fetch('controllers/ProveedorController.php?op=sugerencias');
            const data = await response.json();

            const dlCat = document.getElementById('lista-categorias');
            dlCat.innerHTML = '';
            data.categorias.forEach(c => dlCat.innerHTML += `<option value="${c}">`);

            const dlTask = document.getElementById('lista-tareas');
            dlTask.innerHTML = '';
            data.tareas.forEach(t => dlTask.innerHTML += `<option value="${t}">`);

            const dlCity = document.getElementById('lista-ciudades');
            dlCity.innerHTML = '';
            data.ciudades.forEach(c => dlCity.innerHTML += `<option value="${c}">`);
        }

        async function cargarProveedores() {
            const filtroNombre = document.getElementById('filtro-nombre').value.toLowerCase();
            const response = await fetch('controllers/ProveedorController.php?op=listar');
            allProveedores = await response.json(); // Guardar todos para el filtro

            const tbody = document.getElementById('tabla-proveedores');
            tbody.innerHTML = '';

            const proveedoresFiltrados = allProveedores.filter(prov => 
                prov.nombre.toLowerCase().includes(filtroNombre)
            );
            
            if(proveedoresFiltrados.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-gray-400">No hay proveedores que coincidan.</td></tr>';
                return;
            }

            proveedoresFiltrados.forEach(prov => {
                let cat = prov.categoria.toLowerCase();
                let colorClass = 'bg-gray-100 text-gray-800';
                if(cat.includes('carpinter')) colorClass = 'bg-orange-100 text-orange-800 border border-orange-200';
                else if(cat.includes('tapic')) colorClass = 'bg-blue-100 text-blue-800 border border-blue-200';
                else if(cat.includes('pint')) colorClass = 'bg-yellow-100 text-yellow-800 border border-yellow-200';
                else if(cat.includes('herr')) colorClass = 'bg-slate-200 text-slate-800 border border-slate-300';

                let tareasHTML = '';
                if(prov.tareas) {
                    prov.tareas.split(',').forEach(t => {
                        tareasHTML += `<span class="inline-block bg-white border border-gray-200 text-gray-500 text-[10px] px-1.5 py-0.5 rounded mr-1 mb-1 shadow-sm">${t.trim()}</span>`;
                    });
                } else {
                    tareasHTML = '<span class="text-xs text-gray-300 italic">Sin tareas asignadas</span>';
                }

                const row = `
                    <tr class="hover:bg-gray-50 transition border-b border-gray-50">
                        <td class="px-6 py-4 font-bold text-gray-900">${prov.nombre}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded text-xs font-bold ${colorClass}">${prov.categoria}</span>
                        </td>
                        <td class="px-6 py-4">${tareasHTML}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <p><i class="fa-solid fa-phone mr-1"></i> ${prov.telefono}</p>
                            <p class="text-xs text-gray-400">${prov.ciudad}</p>
                        </td>
                        <td class="px-6 py-4 text-right">
                            ${CAN_EDIT_PROVEEDORES ? `<button onclick="abrirModalEditar(${prov.id})" class="text-blue-500 hover:text-blue-700 transition"><i class="fa-solid fa-pen-to-square"></i> Editar</button>` : ''}
                        </td>
                    </tr>
                `;
                tbody.innerHTML += row;
            });
        }
    </script>
</body>
</html>
