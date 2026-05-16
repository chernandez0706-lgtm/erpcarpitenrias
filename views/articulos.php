<?php
if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canCreateArticulos = can('articulos.create');
$canEditArticulos = can('articulos.edit');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php $page_title = 'Artículos'; include 'partials/head.php'; ?>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex overflow-hidden">

    <?php $page = 'articulos'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden h-full relative">
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:hidden">
            <button onclick="toggleMenu()" class="text-gray-900"><i class="fa-solid fa-bars text-xl"></i></button>
            <span class="font-serif font-bold text-lg">Catálogo</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 lg:p-8">
            <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Catálogo de Artículos</h1>
                    <p class="text-sm text-gray-500">Productos base para cotizar y vender.</p>
                </div>
                <div class="flex gap-3 w-full md:w-auto">
                    <div class="relative flex-1">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" id="filtro-nombre" onkeyup="cargarArticulos()" placeholder="Buscar producto..." class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-1 focus:ring-black">
                    </div>
                    <?php if ($canCreateArticulos): ?>
                    <button onclick="abrirModalCrear()" class="bg-black text-white px-4 py-2 rounded-lg text-sm font-medium shadow-md hover:bg-gray-800 transition flex items-center gap-2 flex-shrink-0">
                        <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">Nuevo Artículo</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Alertas -->
            <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 text-sm">¡Guardado correctamente!</div>
            <?php endif; ?>

            <!-- Tabla -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-xs">
                        <tr>
                            <th class="px-6 py-3">Artículo / Nombre</th>
                            <th class="px-6 py-3">Categoría</th>
                            <th class="px-6 py-3">Precio Base</th>
                            <th class="px-6 py-3">Disponibilidad</th>
                            <th class="px-6 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-articulos" class="divide-y divide-gray-100">
                        <tr><td colspan="5" class="px-6 py-4 text-center text-gray-400">Cargando catálogo...</td></tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- MODAL -->
    <div id="modal-articulo" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 id="modal-title" class="font-bold text-lg text-gray-900">Nuevo Artículo</h3>
                <button onclick="document.getElementById('modal-articulo').classList.add('hidden')" class="text-gray-400 hover:text-red-500"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            
            <form id="form-articulo" action="controllers/ArticuloController.php?op=guardar" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="id" id="articulo-id">

                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del Producto</label>
                    <input type="text" name="nombre" id="nombre-articulo" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Sofá Lino 3 Puestos">
                </div>
                
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Categoría (Escribe o selecciona)</label>
                    <input type="text" list="lista-categorias" name="categoria" id="categoria-articulo" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black" placeholder="Ej: Salas" autocomplete="off">
                    <datalist id="lista-categorias"></datalist>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Costo de Fabricación</label>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-gray-500">$</span>
                            <input type="number" name="costo" id="costo-articulo" required class="w-full border border-gray-300 rounded pl-7 pr-3 py-2 text-sm focus:ring-1 focus:ring-black font-mono font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Precio Sugerido / Base</label>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-gray-500">$</span>
                            <input type="number" name="precio" id="precio-articulo" required class="w-full border border-gray-300 rounded pl-7 pr-3 py-2 text-sm focus:ring-1 focus:ring-black font-mono font-bold">
                        </div>
                    </div>
                </div>
                <p class="text-[10px] text-gray-400 mt-1">Estos valores se pueden ajustar al vender.</p>

                <!-- Switch Inventario -->
                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-bold text-gray-700">¿Maneja Inventario?</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="maneja_inventario" id="check-inventario" class="sr-only peer" onchange="toggleStock()">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-black"></div>
                        </label>
                    </div>
                    
                    <div id="campo-stock" class="hidden mt-2 border-t border-gray-200 pt-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Cantidad Actual en Bodega</label>
                        <input type="number" name="stock" id="stock-articulo" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black bg-white" placeholder="0">
                    </div>
                    <p id="texto-medida" class="text-xs text-blue-600 mt-1 italic"><i class="fa-solid fa-ruler-combined mr-1"></i> Este producto se fabrica sobre pedido (A medida).</p>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-lg transition shadow-md" id="submit-button">Guardar Artículo</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let allArticulos = [];
        const CAN_EDIT_ARTICULOS = <?php echo $canEditArticulos ? 'true' : 'false'; ?>;

        document.addEventListener('DOMContentLoaded', () => {
            cargarArticulos();
            cargarCategorias();
        });

        function toggleMenu() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobile-overlay');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full'); overlay.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full'); overlay.classList.add('hidden');
            }
        }

        function toggleStock() {
            const check = document.getElementById('check-inventario');
            const campo = document.getElementById('campo-stock');
            const texto = document.getElementById('texto-medida');
            
            if (check.checked) {
                campo.classList.remove('hidden');
                texto.classList.add('hidden');
            } else {
                campo.classList.add('hidden');
                texto.classList.remove('hidden');
            }
        }

        function abrirModalCrear() {
            document.getElementById('modal-title').innerText = 'Nuevo Artículo';
            document.getElementById('form-articulo').action = 'controllers/ArticuloController.php?op=guardar';
            document.getElementById('articulo-id').value = '';
            document.getElementById('nombre-articulo').value = '';
            document.getElementById('categoria-articulo').value = '';
            document.getElementById('costo-articulo').value = '';
            document.getElementById('precio-articulo').value = '';
            document.getElementById('check-inventario').checked = false;
            document.getElementById('stock-articulo').value = '';
            toggleStock();
            document.getElementById('submit-button').innerText = 'Guardar Artículo';
            document.getElementById('modal-articulo').classList.remove('hidden');
        }

        async function abrirModalEditar(id) {
            document.getElementById('modal-title').innerText = 'Editar Artículo';
            document.getElementById('form-articulo').action = 'controllers/ArticuloController.php?op=actualizar';
            document.getElementById('submit-button').innerText = 'Actualizar';
            
            const res = await fetch(`controllers/ArticuloController.php?op=obtener&id=${id}`);
            const art = await res.json();

            document.getElementById('articulo-id').value = art.id;
            document.getElementById('nombre-articulo').value = art.nombre;
            document.getElementById('categoria-articulo').value = art.categoria;
            document.getElementById('costo-articulo').value = art.costo;
            document.getElementById('precio-articulo').value = art.precio_sugerido;
            
            const check = document.getElementById('check-inventario');
            check.checked = (art.maneja_inventario == 1);
            document.getElementById('stock-articulo').value = art.stock_actual;
            toggleStock();

            document.getElementById('modal-articulo').classList.remove('hidden');
        }

        async function cargarCategorias() {
            const res = await fetch('controllers/ArticuloController.php?op=categorias_sugeridas');
            const data = await res.json();
            const dl = document.getElementById('lista-categorias');
            dl.innerHTML = '';
            data.forEach(c => dl.innerHTML += `<option value="${c}">`);
        }

        async function cargarArticulos() {
            const filtro = document.getElementById('filtro-nombre').value.toLowerCase();
            const res = await fetch('controllers/ArticuloController.php?op=listar');
            allArticulos = await res.json();

            const tbody = document.getElementById('tabla-articulos');
            tbody.innerHTML = '';

            const filtrados = allArticulos.filter(a => a.nombre.toLowerCase().includes(filtro));
            
            if(filtrados.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-4 text-center text-gray-400">No hay artículos.</td></tr>';
                return;
            }

            filtrados.forEach(art => {
                let badge = '';
                if (art.maneja_inventario == 1) {
                    if (art.stock_actual > 0) {
                        badge = `<span class="bg-green-100 text-green-800 text-xs font-bold px-2 py-1 rounded border border-green-200">En Stock: ${art.stock_actual}</span>`;
                    } else {
                        badge = `<span class="bg-red-100 text-red-800 text-xs font-bold px-2 py-1 rounded border border-red-200">Agotado</span>`;
                    }
                } else {
                    badge = `<span class="bg-blue-50 text-blue-600 text-xs font-bold px-2 py-1 rounded border border-blue-100"><i class="fa-solid fa-ruler-combined mr-1"></i> Bajo Pedido</span>`;
                }

                // Formato moneda
                const precio = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP' }).format(art.precio_sugerido);

                const row = `
                    <tr class="hover:bg-gray-50 transition border-b border-gray-50">
                        <td class="px-6 py-4 font-bold text-gray-900">${escapeHTML(art.nombre)}</td>
                        <td class="px-6 py-4 text-gray-500 text-sm">${escapeHTML(art.categoria)}</td>
                        <td class="px-6 py-4 font-mono font-medium text-gray-900">${precio}</td>
                        <td class="px-6 py-4">${badge}</td>
                        <td class="px-6 py-4 text-right">
                            ${CAN_EDIT_ARTICULOS ? `<button onclick="abrirModalEditar(${art.id})" class="text-blue-500 hover:text-blue-700"><i class="fa-solid fa-pen-to-square"></i> Editar</button>` : ''}
                        </td>
                    </tr>
                `;
                tbody.innerHTML += row;
            });
        }
    </script>
</body>
</html>
