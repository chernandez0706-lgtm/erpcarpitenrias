<?php
// controllers/UsuarioController.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

if (!isset($_SESSION['usuario_id'])) { header('Location: ../index.php'); exit; }
if (is_sales_role()) { deny_json(); }

$action = isset($_GET['op']) ? $_GET['op'] : 'listar';

// 1. LISTAR USUARIOS
if ($action == 'listar') {
    try {
        $stmt = $pdo->query("SELECT id, nombre_completo, email, rol FROM usuarios ORDER BY id DESC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

// 2. GUARDAR USUARIO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'guardar') {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }

    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $rol = $_POST['rol'];
    $password = $_POST['password'];

    // Encriptar contraseña
    $passHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $sql = "INSERT INTO usuarios (nombre_completo, email, password, rol) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nombre, $email, $passHash, $rol]);
        header('Location: ../index.php?action=usuarios&status=success');
    } catch (PDOException $e) {
        header('Location: ../index.php?action=usuarios&status=error');
    }
    exit;
}
?>
