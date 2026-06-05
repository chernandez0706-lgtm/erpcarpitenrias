<?php if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php $page_title = 'Perfiles y permisos'; include 'partials/head.php'; ?>
<style>
    .perfiles-page,
    .perfiles-page * {
        min-width: 0;
    }

    .perfiles-table {
        table-layout: fixed;
    }

    .perfiles-table td,
    .perfiles-table th,
    .permission-module,
    .permission-key,
    .permission-summary {
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .permission-modal-panel {
        width: min(96vw, 960px);
        max-height: calc(100dvh - 2rem);
    }

    .permission-modal-body {
        max-height: calc(100dvh - 8rem);
    }

    .permission-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr));
        gap: 1rem;
    }

    .permission-module {
        max-width: 100%;
    }

    @media (max-width: 767px) {
        #modal-perfil {
            align-items: stretch;
            padding: 0;
        }

        .permission-modal-panel {
            width: 100vw;
            max-height: 100dvh;
            border-radius: 0;
        }

        .permission-modal-body {
            max-height: none;
            flex: 1;
            padding: 1rem;
        }

        .perfiles-table {
            min-width: 0 !important;
        }

        .perfiles-table thead {
            display: none;
        }

        .perfiles-table,
        .perfiles-table tbody,
        .perfiles-table tr,
        .perfiles-table td {
            display: block;
            width: 100%;
        }

        .perfiles-table tr {
            padding: 0.75rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .perfiles-table td {
            padding: 0.45rem 0;
            text-align: left !important;
        }

        .perfiles-table td::before {
            content: attr(data-label);
            display: block;
            margin-bottom: 0.15rem;
            color: #6b7280;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
    }
</style>
</head>
<body class="perfiles-page bg-gray-50 text-gray-800 font-sans antialiased h-screen flex overflow-hidden">
    <?php $page = 'perfiles'; include 'partials/sidebar.php'; ?>

    <div class="flex-1 min-w-0 flex flex-col overflow-hidden h-full relative">
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 lg:hidden">
            <button onclick="toggleMenu()" class="text-gray-900"><i class="fa-solid fa-bars text-xl"></i></button>
            <span class="font-serif font-bold text-lg">Perfiles</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 min-w-0 overflow-x-hidden overflow-y-auto p-4 lg:p-8">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6 min-w-0">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold text-gray-900">Perfiles y permisos</h1>
                    <p class="text-sm text-gray-500">Definí qué puede ver y modificar cada perfil.</p>
                </div>
                <?php if (can('perfiles.create')): ?>
                <button onclick="abrirModalCrear()" class="bg-black text-white px-4 py-2 rounded-lg text-sm font-medium shadow-md hover:bg-gray-800 transition flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">Nuevo Perfil</span>
                </button>
                <?php endif; ?>
            </div>

            <div id="alerta" class="hidden px-4 py-3 rounded mb-4 text-sm"></div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden max-w-full">
                <div class="overflow-x-auto">
                    <table class="perfiles-table w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-xs">
                            <tr>
                                <th class="px-6 py-3">Perfil</th>
                                <th class="px-6 py-3">Permisos</th>
                                <th class="px-6 py-3">Estado</th>
                                <th class="px-6 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-perfiles" class="divide-y divide-gray-100">
                            <tr><td colspan="4" class="px-6 py-4 text-center text-gray-400">Cargando perfiles...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div id="modal-perfil" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="permission-modal-panel bg-white rounded-xl shadow-2xl overflow-hidden flex flex-col min-w-0">
            <div class="bg-gray-50 px-4 sm:px-6 py-4 border-b border-gray-100 flex justify-between items-center shrink-0">
                <h3 id="titulo-modal" class="font-bold text-lg text-gray-900 truncate pr-4">Nuevo Perfil</h3>
                <button type="button" onclick="cerrarModal()" class="text-gray-400 hover:text-red-500 shrink-0"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-perfil" class="permission-modal-body p-4 sm:p-6 space-y-4 overflow-y-auto min-w-0">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="id" id="perfil-id">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre</label>
                        <input type="text" name="nombre" id="perfil-nombre" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    </div>
                    <label class="flex items-end gap-2 text-sm font-medium text-gray-700 pb-2">
                        <input type="checkbox" name="activo" id="perfil-activo" class="rounded border-gray-300" checked>
                        Perfil activo
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Descripción</label>
                    <textarea name="descripcion" id="perfil-descripcion" rows="2" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black"></textarea>
                </div>

                <div>
                    <h4 class="text-sm font-bold text-gray-900 mb-3">Permisos por módulo</h4>
                    <div id="permisos-grid" class="permission-grid min-w-0"></div>
                </div>

                <div class="sticky bottom-0 -mx-4 sm:-mx-6 -mb-4 sm:-mb-6 px-4 sm:px-6 py-4 bg-white border-t border-gray-100">
                    <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-lg transition shadow-md">Guardar Perfil</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const canEdit = <?php echo can('perfiles.edit') ? 'true' : 'false'; ?>;
        let permisos = [];

        function moduloNombre(modulo) {
            const nombres = {dashboard: 'Dashboard', proyectos: 'Proyectos', clientes: 'Clientes', proveedores: 'Proveedores', articulos: 'Artículos', finanzas: 'Finanzas', usuarios: 'Usuarios', perfiles: 'Perfiles'};
            return nombres[modulo] || modulo;
        }

        function mostrarAlerta(texto, ok = true) {
            const alerta = document.getElementById('alerta');
            alerta.className = `px-4 py-3 rounded mb-4 text-sm ${ok ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'}`;
            alerta.textContent = texto;
        }

        async function cargarPermisos() {
            const res = await fetch('index.php?action=perfil_permisos');
            permisos = await res.json();
            const porModulo = permisos.reduce((acc, permiso) => {
                (acc[permiso.modulo] ||= []).push(permiso);
                return acc;
            }, {});
            document.getElementById('permisos-grid').innerHTML = Object.entries(porModulo).map(([modulo, items]) => `
                <div class="permission-module border border-gray-200 rounded-lg p-3 bg-gray-50 min-w-0">
                    <p class="text-xs font-bold uppercase text-gray-500 mb-2 truncate">${moduloNombre(modulo)}</p>
                    ${items.map(item => `
                        <label class="flex items-start gap-2 text-sm py-1 min-w-0">
                            <input type="checkbox" name="permisos[]" value="${escapeHTML(item.clave)}" class="permiso rounded border-gray-300 mt-0.5 shrink-0">
                            <span class="permission-key min-w-0 break-all leading-5">${escapeHTML(item.clave)}</span>
                        </label>`).join('')}
                </div>`).join('');
        }

        async function cargarPerfiles() {
            const res = await fetch('index.php?action=perfil_listar');
            const data = await res.json();
            const tbody = document.getElementById('tabla-perfiles');
            if (!Array.isArray(data) || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="px-6 py-4 text-center text-gray-400">No hay perfiles registrados.</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(perfil => `
                <tr class="hover:bg-gray-50 transition border-b border-gray-50">
                    <td data-label="Perfil" class="px-6 py-4">
                        <p class="font-bold text-gray-900">${escapeHTML(perfil.nombre)}</p>
                        <p class="text-xs text-gray-500">${escapeHTML(perfil.descripcion || '')}</p>
                    </td>
                    <td data-label="Permisos" class="px-6 py-4 text-xs text-gray-600 max-w-lg">${perfil.permisos_count} permisos<br><span class="permission-summary text-gray-400">${escapeHTML(perfil.permisos_resumen || '')}</span></td>
                    <td data-label="Estado" class="px-6 py-4"><span class="px-2 py-1 rounded text-xs font-bold ${Number(perfil.activo) ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'}">${Number(perfil.activo) ? 'Activo' : 'Inactivo'}</span></td>
                    <td data-label="Acciones" class="px-6 py-4 text-right">${canEdit ? `<button onclick="abrirModalEditar(${perfil.id})" class="text-blue-500 hover:text-blue-700"><i class="fa-solid fa-pen-to-square"></i> Editar</button>` : ''}</td>
                </tr>`).join('');
        }

        function cerrarModal() {
            document.getElementById('modal-perfil').classList.add('hidden');
        }

        function abrirModalCrear() {
            document.getElementById('form-perfil').reset();
            document.getElementById('perfil-id').value = '';
            document.getElementById('perfil-activo').checked = true;
            document.querySelectorAll('.permiso').forEach(cb => cb.checked = false);
            document.getElementById('titulo-modal').innerText = 'Nuevo Perfil';
            document.getElementById('modal-perfil').classList.remove('hidden');
        }

        async function abrirModalEditar(id) {
            const res = await fetch(`index.php?action=perfil_obtener&id=${id}`);
            const perfil = await res.json();
            document.getElementById('perfil-id').value = perfil.id;
            document.getElementById('perfil-nombre').value = perfil.nombre || '';
            document.getElementById('perfil-descripcion').value = perfil.descripcion || '';
            document.getElementById('perfil-activo').checked = Number(perfil.activo) === 1;
            document.querySelectorAll('.permiso').forEach(cb => cb.checked = (perfil.permisos || []).includes(cb.value));
            document.getElementById('titulo-modal').innerText = 'Editar Perfil';
            document.getElementById('modal-perfil').classList.remove('hidden');
        }

        document.getElementById('form-perfil').addEventListener('submit', async (event) => {
            event.preventDefault();
            const res = await fetch('index.php?action=perfil_guardar', { method: 'POST', body: new FormData(event.target) });
            const data = await res.json();
            if (!res.ok || data.status === 'error') {
                mostrarAlerta(data.message || 'No se pudo guardar el perfil.', false);
                return;
            }
            cerrarModal();
            mostrarAlerta('Perfil guardado correctamente.');
            cargarPerfiles();
        });

        document.addEventListener('DOMContentLoaded', async () => {
            await cargarPermisos();
            await cargarPerfiles();
        });
    </script>
</body>
</html>
