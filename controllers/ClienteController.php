<?php
// controllers/ClienteController.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

$action = isset($_GET['op']) ? $_GET['op'] : 'listar';

// 1. LISTAR CLIENTES (Para llenar la tabla)
if ($action == 'listar') {
    require_permission('clientes.view', 'json');
    try {
        $stmt = $pdo->query("SELECT * FROM clientes ORDER BY id DESC");
        $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($clientes);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// 2. OBTENER UN CLIENTE (Para editar)
if ($action == 'obtener') {
    require_permission('clientes.view', 'json');
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
    exit;
}

// 3. GUARDAR O ACTUALIZAR
if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($action == 'guardar' || $action == 'actualizar')) {
    require_permission($action == 'guardar' ? 'clientes.create' : 'clientes.edit', 'json');
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }

    $esAjax = isset($_POST['ajax']) && $_POST['ajax'] == '1';
    
    $id = $_POST['id'] ?? null;
    $nombre = trim($_POST['nombre_completo'] ?? '');
    $empresa = trim($_POST['nombre_empresa'] ?? '');
    $tipo_doc = trim($_POST['tipo_documento'] ?? '');
    $num_doc = trim($_POST['numero_documento'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $email = trim($_POST['email'] ?? '');

    try {
        if ($action == 'guardar') {
            $sql = "INSERT INTO clientes (tipo_documento, numero_documento, nombre_completo, nombre_empresa, ciudad, direccion, telefono, email) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $tipo_doc, $num_doc, $nombre, $empresa ?: null, $ciudad, $direccion, $telefono, $email ?: null
            ]);
            $insertedId = $pdo->lastInsertId();
        } else {
            $sql = "UPDATE clientes SET tipo_documento=?, numero_documento=?, nombre_completo=?, nombre_empresa=?, ciudad=?, direccion=?, telefono=?, email=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $tipo_doc, $num_doc, $nombre, $empresa ?: null, $ciudad, $direccion, $telefono, $email ?: null, $id
            ]);
            $insertedId = $id;
        }

        if ($esAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'id' => $insertedId,
                'nombre' => $nombre,
                'nombre_empresa' => $empresa ?: null,
                'direccion' => $direccion ?: null
            ]);
        } else {
            header('Location: ../index.php?action=clientes&status=success');
        }
    } catch (PDOException $e) {
        if ($esAjax) {
            header('Content-Type: application/json');

            if ($e->getCode() == 23000) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Ya existe un cliente con ese documento.'
                ]);
            } else {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'No se pudo guardar el cliente.'
                ]);
            }
        } else {
            if ($e->getCode() == 23000) {
                header('Location: ../index.php?action=clientes&status=error_duplicate');
            } else {
                header('Location: ../index.php?action=clientes&status=error');
            }
        }
    }
    exit;
}
?>
