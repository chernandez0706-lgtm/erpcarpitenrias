<?php
// controllers/UsuarioController.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

if (!isset($_SESSION['usuario_id'])) { header('Location: ../index.php'); exit; }

$action = isset($_GET['op']) ? $_GET['op'] : 'listar';

// 1. LISTAR USUARIOS
if ($action == 'listar') {
    require_permission('usuarios.view', 'json');
    try {
        $stmt = $pdo->query("SELECT u.id, u.nombre_completo, u.email, u.rol, u.perfil_id, p.nombre AS perfil_nombre FROM usuarios u LEFT JOIN perfiles p ON p.id = u.perfil_id ORDER BY u.id DESC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

if ($action == 'perfiles') {
    require_permission('usuarios.view', 'json');
    try {
        $stmt = $pdo->query("SELECT id, nombre FROM perfiles WHERE activo = 1 ORDER BY nombre ASC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

// 2. GUARDAR USUARIO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'guardar') {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }

    $id = (int)($_POST['id'] ?? 0);
    require_permission($id ? 'usuarios.edit' : 'usuarios.create', 'json');

    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rol = trim($_POST['rol'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $perfilId = !empty($_POST['perfil_id']) ? (int)$_POST['perfil_id'] : null;

    if ($nombre === '' || $email === '' || $rol === '') {
        header('Location: ../index.php?action=usuarios&status=error');
        exit;
    }
    if (!$id && $password === '') {
        header('Location: ../index.php?action=usuarios&status=error');
        exit;
    }

    try {
        if ($id) {
            $sql = "UPDATE usuarios SET nombre_completo = ?, email = ?, rol = ?, perfil_id = ?";
            $params = [$nombre, $email, $rol, $perfilId];
            if ($password !== '') {
                $sql .= ", password = ?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= " WHERE id = ?";
            $params[] = $id;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ((int)($_SESSION['usuario_id'] ?? 0) === $id) {
                $_SESSION['nombre'] = $nombre;
                $_SESSION['rol'] = $rol;
                $_SESSION['perfil_id'] = $perfilId;
                $_SESSION['perfil_nombre'] = null;
                if ($perfilId) {
                    $stmtPerfil = $pdo->prepare('SELECT nombre FROM perfiles WHERE id = ?');
                    $stmtPerfil->execute([$perfilId]);
                    $_SESSION['perfil_nombre'] = $stmtPerfil->fetchColumn() ?: null;
                }
            }
        } else {
            // Encriptar contraseña
            $passHash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO usuarios (nombre_completo, email, password, rol, perfil_id) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $email, $passHash, $rol, $perfilId]);
        }
        header('Location: ../index.php?action=usuarios&status=success');
    } catch (PDOException $e) {
        header('Location: ../index.php?action=usuarios&status=error');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'actualizar_perfil') {
    require_permission('usuarios.edit', 'json');
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }

    $id = (int)($_POST['id'] ?? 0);
    $perfilId = !empty($_POST['perfil_id']) ? (int)$_POST['perfil_id'] : null;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Usuario inválido']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE usuarios SET perfil_id = ? WHERE id = ?");
        $stmt->execute([$perfilId, $id]);
        if ((int)($_SESSION['usuario_id'] ?? 0) === $id) {
            $_SESSION['perfil_id'] = $perfilId;
            $_SESSION['perfil_nombre'] = null;
            if ($perfilId) {
                $stmtPerfil = $pdo->prepare('SELECT nombre FROM perfiles WHERE id = ?');
                $stmtPerfil->execute([$perfilId]);
                $_SESSION['perfil_nombre'] = $stmtPerfil->fetchColumn() ?: null;
            }
        }
        echo json_encode(['status' => 'success']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>
