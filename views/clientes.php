<?php
if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canCreateClientes = can('clientes.create');
$canEditClientes = can('clientes.edit');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php $page_title = 'Clientes'; include 'partials/head.php'; ?>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex overflow-hidden">
    <?php $page = 'clientes'; include 'partials/sidebar.php'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <div class="flex-1 flex flex-col overflow-hidden h-full relative">
        <!-- Topbar Móvil -->
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:hidden">

    
    
    
            <a href="index.php?action=dashboard" class="text-gray-900"><i class="fa-solid fa-arrow-left text-xl"></i></a>
            <span class="font-serif font-bold text-lg">Clientes</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 lg:p-8">
            
            <!-- Encabezado -->
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Directorio de Clientes</h1>
                    <p class="text-sm text-gray-500">Gestiona a quién le vendes.</p>
                </div>
                <?php if ($canCreateClientes): ?>
                <button onclick="abrirModalCrear()" class="bg-black text-white px-4 py-2 rounded-lg text-sm font-medium shadow-md hover:bg-gray-800 transition flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">Nuevo Cliente</span>
                </button>
                <?php endif; ?>
            </div>

            <!-- Alertas -->
            <?php if(isset($_GET['status'])): ?>
                <?php if($_GET['status'] == 'success'): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 text-sm">¡Cliente guardado correctamente!</div>
                <?php elseif($_GET['status'] == 'error_duplicate'): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm">Error: Ya existe un cliente con ese documento.</div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Tabla de Clientes -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-xs">
                            <tr>
                                <th class="px-6 py-3">Cliente / Empresa</th>
                                <th class="px-6 py-3">Documento</th>
                                <th class="px-6 py-3">Ubicación</th>
                                <th class="px-6 py-3">Contacto</th>
                                <th class="px-6 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-clientes" class="divide-y divide-gray-100">
                            <!-- Aquí se cargarán los datos con JS -->
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-400">Cargando clientes...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL: NUEVO CLIENTE -->
    <div id="modal-cliente" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden transform transition-all">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 id="titulo-modal" class="font-bold text-lg text-gray-900">Registrar Nuevo Cliente</h3>
                <button onclick="toggleModal('modal-cliente')" class="text-gray-400 hover:text-red-500"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            
            <form id="form-cliente" action="controllers/ClienteController.php?op=guardar" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="id" id="cliente-id">
                <!-- Tipo y Número Doc -->
                <div class="grid grid-cols-3 gap-4">
                    <div class="col-span-1">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Tipo</label>
                        <select name="tipo_documento" id="cliente-tipo" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                            <option value="CC">C.C.</option>
                            <option value="NIT">NIT</option>
                            <option value="CE">C.E.</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Número Documento</label>
                        <input type="text" name="numero_documento" id="cliente-documento" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    </div>
                </div>

                <!-- Nombres -->
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre Completo (Contacto)</label>
                    <input type="text" name="nombre_completo" id="cliente-nombre" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Juan Pérez">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Empresa (Opcional)</label>
                    <input type="text" name="nombre_empresa" id="cliente-empresa" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Hotel Casa Blanca">
                </div>

                <!-- Datos Contacto -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Ciudad</label>
                        <input type="text" name="ciudad" id="cliente-ciudad" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Bogotá">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Dirección (Opcional)</label>
                        <input type="text" name="direccion" id="cliente-direccion" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Calle 123">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Teléfono / Celular</label>
                        <input type="text" name="telefono" id="cliente-telefono" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Correo Electrónico</label>
                        <input type="email" name="email" id="cliente-email" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-lg transition shadow-md">
                        Guardar Cliente
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Función para abrir/cerrar modal
        const CAN_EDIT_CLIENTES = <?php echo $canEditClientes ? 'true' : 'false'; ?>;

        function toggleModal(id) {
            const modal = document.getElementById(id);
            modal.classList.toggle('hidden');
        }

        function abrirModalCrear() {
            document.getElementById('form-cliente').reset();
            document.getElementById('cliente-id').value = '';
            document.getElementById('form-cliente').action = 'controllers/ClienteController.php?op=guardar';
            document.getElementById('titulo-modal').innerText = 'Registrar Nuevo Cliente';
            toggleModal('modal-cliente');
        }

        async function abrirModalEditar(id) {
            document.getElementById('titulo-modal').innerText = 'Editar Cliente';
            document.getElementById('form-cliente').action = 'controllers/ClienteController.php?op=actualizar';
            try {
                const res = await fetch(`controllers/ClienteController.php?op=obtener&id=${id}`);
                const data = await res.json();
                
                document.getElementById('cliente-id').value = data.id;
                document.getElementById('cliente-tipo').value = data.tipo_documento;
                document.getElementById('cliente-documento').value = data.numero_documento;
                document.getElementById('cliente-nombre').value = data.nombre_completo;
                document.getElementById('cliente-empresa').value = data.nombre_empresa || '';
                document.getElementById('cliente-ciudad').value = data.ciudad;
                document.getElementById('cliente-direccion').value = data.direccion || '';
                document.getElementById('cliente-telefono').value = data.telefono;
                document.getElementById('cliente-email').value = data.email || '';
                
                toggleModal('modal-cliente');
            } catch (err) {
                console.error(err);
                alert("Error al cargar cliente");
            }
        }

        // Cargar clientes automáticamente al abrir la página
        fetch('controllers/ClienteController.php?op=listar')
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('tabla-clientes');
                tbody.innerHTML = '';
                
                if(data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-gray-400">No hay clientes registrados aún.</td></tr>';
                    return;
                }

                data.forEach(cliente => {
                    const empresa = cliente.nombre_empresa ? `<br><span class="text-xs text-gray-400 font-bold">${escapeHTML(cliente.nombre_empresa)}</span>` : '';
                    const direccion = cliente.direccion ? `<br><span class="text-xs text-gray-400 ml-4">${escapeHTML(cliente.direccion)}</span>` : '';
                    const badgeInterno = Number(cliente.es_interno) === 1
                        ? '<span class="inline-flex items-center ml-2 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase tracking-wide">Interno</span>'
                        : '';
                    const row = `
                        <tr class="hover:bg-gray-50 transition border-b border-gray-50">
                            <td class="px-6 py-4">
                                <p class="font-bold text-gray-900">${escapeHTML(cliente.nombre_completo)}${badgeInterno}</p>
                                ${empresa}
                            </td>
                            <td class="px-6 py-4 text-gray-600 font-mono text-xs">
                                <span class="bg-gray-100 px-2 py-1 rounded">${cliente.tipo_documento} ${cliente.numero_documento}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-600 text-xs">
                                <i class="fa-solid fa-location-dot mr-1"></i> ${escapeHTML(cliente.ciudad)}
                                ${direccion}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <p><i class="fa-solid fa-phone text-gray-400 mr-1"></i> ${escapeHTML(cliente.telefono)}</p>
                                <p class="text-xs text-blue-600 mt-0.5">${cliente.email || ''}</p>
                            </td>
                            <td class="px-6 py-4 text-right">
                                ${CAN_EDIT_CLIENTES ? `<button onclick="abrirModalEditar(${cliente.id})" class="text-blue-500 hover:text-blue-700"><i class="fa-solid fa-pen-to-square"></i> Editar</button>` : ''}
                            </td>
                        </tr>
                    `;
                    tbody.innerHTML += row;
                });
            })
            .catch(error => console.error('Error:', error));
    </script>
</body>
</html>
