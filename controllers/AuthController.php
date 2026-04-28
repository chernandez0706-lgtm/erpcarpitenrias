<?php
// controllers/AuthController.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Buscar el usuario en la base de datos
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Verificar contraseña (usamos password_verify por seguridad)
    if ($user && password_verify($password, $user['password'])) {
        // Login exitoso: Guardar datos en sesión
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['nombre'] = $user['nombre_completo'];
        $_SESSION['rol'] = $user['rol'];
        
        // Redirigir al dashboard
        header('Location: ../index.php?action=dashboard');
        exit;
    } else {
        // Credenciales incorrectas
        header('Location: ../index.php?error=1');
        exit;
    }
}
?>