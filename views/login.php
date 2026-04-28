<!-- views/login.php -->
<!DOCTYPE html>
<html lang="es">
<?php $page_title = 'Acceso'; include 'partials/head.php'; ?>
<body class="bg-gray-50 font-sans antialiased h-screen flex items-center justify-center">

    <div class="max-w-md w-full bg-white rounded-xl shadow-lg border border-gray-100 p-8">
        <!-- Logo Centrado -->
       <div class="flex flex-col items-center justify-center mb-8 text-center">
    <div class="bg-black text-white w-14 h-14 flex items-center justify-center shadow-md overflow-hidden rounded-lg mb-4">
        <img src="/image/logo.jpeg" alt="Logo Empresa" class="h-12 w-auto object-contain">
    </div>

    <h2 class="text-2xl font-bold text-gray-900 leading-tight">MetalMadera ERP</h2>
    <p class="text-sm text-gray-500 mt-2">Ingresa tus credenciales para continuar</p>
</div>

        <!-- Mensaje de Error (Si falla el login) -->
        <?php if(isset($_GET['error'])): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded mb-4 text-sm text-center font-medium">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i> Correo o contraseña incorrectos.
            </div>
        <?php endif; ?>

        <!-- Formulario -->
        <form action="controllers/AuthController.php" method="POST" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Correo Electrónico</label>
                <div class="relative">
                    <span class="absolute left-3 top-2.5 text-gray-400"><i class="fa-regular fa-envelope"></i></span>
                    <input type="email" name="email" required class="w-full border border-gray-300 rounded-md pl-10 pr-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-black focus:border-black" placeholder="admin@metalmaderahome.co">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Contraseña</label>
                <div class="relative">
                    <span class="absolute left-3 top-2.5 text-gray-400"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" required class="w-full border border-gray-300 rounded-md pl-10 pr-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-black focus:border-black" placeholder="••••••••">
                </div>
            </div>
            <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-2.5 rounded-md transition shadow-md mt-2">
                Iniciar Sesión
            </button>
        </form>
    </div>

</body>
</html>