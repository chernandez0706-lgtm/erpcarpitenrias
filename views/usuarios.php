<?php if(!isset($_SESSION['usuario_id'])) { echo "<script>window.location.href='index.php';</script>"; exit; } ?>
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
                <button onclick="document.getElementById('modal-usuario').classList.remove('hidden')" class="bg-black text-white px-4 py-2 rounded-lg text-sm font-medium shadow-md hover:bg-gray-800 transition flex items-center gap-2">
                    <i class="fa-solid fa-user-plus"></i> Nuevo Usuario
                </button>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-xs">
                        <tr>
                            <th class="px-6 py-3">Nombre</th>
                            <th class="px-6 py-3">Email (Acceso)</th>
                            <th class="px-6 py-3">Rol</th>
                            <th class="px-6 py-3 text-right">Estado</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-usuarios" class="divide-y divide-gray-100">
                        <tr><td colspan="4" class="px-6 py-4 text-center">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- MODAL NUEVO USUARIO -->
    <div id="modal-usuario" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-lg text-gray-900">Nuevo Usuario</h3>
                <button onclick="document.getElementById('modal-usuario').classList.add('hidden')" class="text-gray-400 hover:text-red-500"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form action="controllers/UsuarioController.php?op=guardar" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre Completo</label>
                    <input type="text" name="nombre" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Email</label>
                    <input type="email" name="email" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Contraseña</label>
                        <input type="password" name="password" required class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Rol</label>
                        <select name="rol" class="w-full border border-gray-300 rounded p-2 text-sm focus:ring-1 focus:ring-black">
                            <option>Gerencia</option>
                            <option>Asistente</option>
                            <option>Producción</option>
                            <option>Vendedora</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-lg mt-2">Crear Usuario</button>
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

        // Cargar usuarios
        fetch('controllers/UsuarioController.php?op=listar')
            .then(res => res.json())
            .then(data => {
                const tbody = document.getElementById('tabla-usuarios');
                tbody.innerHTML = '';
                data.forEach(user => {
                    const row = `
                        <tr class="hover:bg-gray-50 transition border-b border-gray-50">
                            <td class="px-6 py-4 font-bold text-gray-900">${user.nombre_completo}</td>
                            <td class="px-6 py-4 text-gray-600">${user.email}</td>
                            <td class="px-6 py-4"><span class="bg-gray-100 px-2 py-1 rounded text-xs font-bold border border-gray-200">${user.rol}</span></td>
                            <td class="px-6 py-4 text-right"><span class="text-green-500 text-xs font-bold"><i class="fa-solid fa-circle text-[8px]"></i> Activo</span></td>
                        </tr>`;
                    tbody.innerHTML += row;
                });
            });
    </script>
</body>
</html>
