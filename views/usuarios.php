<?php
if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; }
require_once __DIR__ . '/../helpers/authz.php';
$canCreateUsers = can('usuarios.create');
$canEditUsers = can('usuarios.edit');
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
    <title>Usuarios - MVP Muebles</title>
    <link rel="stylesheet" href="dist/output.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="icon" href="image/logo.jpeg">
    <link rel="apple-touch-icon" href="image/logo.jpeg">
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased h-screen flex overflow-hidden">

    <!-- IMPORTAR SIDEBAR CENTRALIZADO -->
    <?php $page = 'usuarios'; include 'partials/sidebar.php'; ?>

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
            <span class="font-serif font-bold text-lg">Usuarios</span>
            <div class="w-8"></div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 lg:p-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Usuarios del Sistema</h1>
                    <p class="text-sm text-gray-500">Control de acceso y roles.</p>
                </div>
                <?php if ($canCreateUsers): ?>
                <button onclick="abrirNuevoUsuario()" class="bg-black text-white px-4 py-2 rounded-lg text-sm font-medium shadow-md hover:bg-gray-800 transition flex items-center gap-2">
                    <i class="fa-solid fa-user-plus"></i> Nuevo Usuario
                </button>
                <?php endif; ?>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-xs">
                        <tr>
                            <th class="px-6 py-3">Nombre</th>
                            <th class="px-6 py-3">Email (Acceso)</th>
                            <th class="px-6 py-3">Rol</th>
                            <th class="px-6 py-3">Perfil</th>
                            <th class="px-6 py-3 text-right">Estado</th>
                            <?php if ($canEditUsers): ?>
                            <th class="px-6 py-3 text-right">Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="tabla-usuarios" class="divide-y divide-gray-100">
                        <tr><td colspan="<?= $canEditUsers ? '6' : '5' ?>" class="px-6 py-4 text-center">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- MODAL USUARIO -->
    <div id="modal-usuario" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 id="modal-usuario-titulo" class="font-bold text-lg text-gray-900">Nuevo Usuario</h3>
                <button onclick="cerrarModalUsuario()" class="text-gray-400 hover:text-red-500"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-usuario" action="controllers/UsuarioController.php?op=guardar" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="id" id="usuario-id" value="">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre Completo</label>
                    <input type="text" name="nombre" id="usuario-nombre" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Email</label>
                    <input type="email" name="email" id="usuario-email" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label id="usuario-password-label" class="block text-xs font-bold text-gray-500 uppercase mb-1">Contraseña</label>
                        <input type="password" name="password" id="usuario-password" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Rol</label>
                        <select name="rol" id="usuario-rol" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                            <option>Gerencia</option>
                            <option>Asistente</option>
                            <option>Producción</option>
                            <option>Vendedora</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Perfil de permisos</label>
                    <select name="perfil_id" id="usuario-perfil" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                        <option value="">Usar rol heredado</option>
                    </select>
                </div>
                <button id="usuario-submit" type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-lg mt-2">Crear Usuario</button>
            </form>
        </div>
    </div>

    <script>
        // Script del menú móvil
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

        const CAN_EDIT_USERS = <?php echo $canEditUsers ? 'true' : 'false'; ?>;
        const CSRF_TOKEN = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;
        let perfilesDisponibles = [];
        let usuariosDisponibles = [];

        function escapeHtml(text = '') {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        async function cargarPerfiles() {
            try {
                const res = await fetch('controllers/UsuarioController.php?op=perfiles');
                perfilesDisponibles = await res.json();
                const select = document.getElementById('usuario-perfil');
                if (select) {
                    select.innerHTML = '<option value="">Usar rol heredado</option>' + perfilesDisponibles.map(perfil => `<option value="${perfil.id}">${escapeHtml(perfil.nombre)}</option>`).join('');
                }
            } catch (error) {
                perfilesDisponibles = [];
            }
        }

        function cerrarModalUsuario() {
            document.getElementById('modal-usuario').classList.add('hidden');
        }

        function abrirNuevoUsuario() {
            const form = document.getElementById('form-usuario');
            form.reset();
            document.getElementById('usuario-id').value = '';
            document.getElementById('modal-usuario-titulo').textContent = 'Nuevo Usuario';
            document.getElementById('usuario-password').required = true;
            document.getElementById('usuario-password-label').textContent = 'Contraseña';
            document.getElementById('usuario-submit').textContent = 'Crear Usuario';
            document.getElementById('modal-usuario').classList.remove('hidden');
        }

        function abrirEditarUsuarioById(userId) {
            const user = usuariosDisponibles.find(item => Number(item.id) === Number(userId));
            if (!user) return;

            document.getElementById('form-usuario').reset();
            document.getElementById('usuario-id').value = user.id || '';
            document.getElementById('usuario-nombre').value = user.nombre_completo || '';
            document.getElementById('usuario-email').value = user.email || '';
            document.getElementById('usuario-rol').value = user.rol || 'Gerencia';
            document.getElementById('usuario-perfil').value = user.perfil_id || '';
            document.getElementById('usuario-password').value = '';
            document.getElementById('usuario-password').required = false;
            document.getElementById('usuario-password-label').textContent = 'Contraseña (dejar vacío para mantener)';
            document.getElementById('modal-usuario-titulo').textContent = 'Editar Usuario';
            document.getElementById('usuario-submit').textContent = 'Guardar Cambios';
            document.getElementById('modal-usuario').classList.remove('hidden');
        }

        function perfilSelect(user) {
            const selected = String(user.perfil_id || '');
            const options = '<option value="">Rol heredado</option>' + perfilesDisponibles.map(perfil => {
                const value = String(perfil.id);
                return `<option value="${value}" ${value === selected ? 'selected' : ''}>${escapeHtml(perfil.nombre)}</option>`;
            }).join('');
            return `<select onchange="actualizarPerfilUsuario(${user.id}, this.value)" class="border border-gray-300 rounded p-1 text-xs">${options}</select>`;
        }

        async function actualizarPerfilUsuario(userId, perfilId) {
            const formData = new FormData();
            formData.append('csrf_token', CSRF_TOKEN);
            formData.append('id', userId);
            formData.append('perfil_id', perfilId);

            const res = await fetch('controllers/UsuarioController.php?op=actualizar_perfil', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'success') {
                alert(data.message || 'No se pudo actualizar el perfil.');
                cargarUsuarios();
            }
        }

        async function cargarUsuarios() {
            await cargarPerfiles();
            fetch('controllers/UsuarioController.php?op=listar')
            .then(res => res.json())
            .then(data => {
                usuariosDisponibles = Array.isArray(data) ? data : [];
                const tbody = document.getElementById('tabla-usuarios');
                tbody.innerHTML = '';
                usuariosDisponibles.forEach(user => {
                    const editButton = CAN_EDIT_USERS ? `<td class="px-6 py-4 text-right"><button onclick="abrirEditarUsuarioById(${Number(user.id)})" class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded-lg hover:bg-gray-700"><i class="fa-solid fa-pen"></i> Editar</button></td>` : '';
                    const row = `
                        <tr class="hover:bg-gray-50 transition border-b border-gray-50">
                            <td class="px-6 py-4 font-bold text-gray-900">${escapeHtml(user.nombre_completo)}</td>
                            <td class="px-6 py-4 text-gray-600">${escapeHtml(user.email)}</td>
                            <td class="px-6 py-4"><span class="bg-gray-100 px-2 py-1 rounded text-xs font-bold border border-gray-200">${escapeHtml(user.rol)}</span></td>
                            <td class="px-6 py-4">${CAN_EDIT_USERS ? perfilSelect(user) : `<span class="text-xs text-gray-600">${escapeHtml(user.perfil_nombre || 'Rol heredado')}</span>`}</td>
                            <td class="px-6 py-4 text-right"><span class="text-green-500 text-xs font-bold"><i class="fa-solid fa-circle text-[8px]"></i> Activo</span></td>
                            ${editButton}
                        </tr>`;
                    tbody.innerHTML += row;
                });
            });
        }

        cargarUsuarios();
    </script>
</body>
</html>
