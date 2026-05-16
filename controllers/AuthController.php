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
    try {
        $stmt = $pdo->prepare('SELECT u.*, p.nombre AS perfil_nombre FROM usuarios u LEFT JOIN perfiles p ON p.id = u.perfil_id WHERE u.email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    }

    // Verificar contraseña (usamos password_verify por seguridad)
    if ($user && password_verify($password, $user['password'])) {
        // Login exitoso: Guardar datos en sesión
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['nombre'] = $user['nombre_completo'];
        $_SESSION['rol'] = $user['rol'];
        $_SESSION['perfil_id'] = $user['perfil_id'] ?? null;
        $_SESSION['perfil_nombre'] = $user['perfil_nombre'] ?? null;
        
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
