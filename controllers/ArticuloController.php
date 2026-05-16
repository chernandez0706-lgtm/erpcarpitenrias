<?php
// controllers/ArticuloController.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

if (!isset($_SESSION['usuario_id'])) { header('Location: ../index.php'); exit; }

$action = isset($_GET['op']) ? $_GET['op'] : 'listar';

if (in_array($action, ['listar', 'obtener', 'categorias_sugeridas'], true)) {
    require_permission('articulos.view', 'json');
}

// 1. LISTAR ARTÍCULOS
if ($action == 'listar') {
    try {
        $stmt = $pdo->query("SELECT * FROM articulos_catalogo ORDER BY nombre ASC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// 2. SUGERENCIAS DE CATEGORÍAS (Aprendizaje)
if ($action == 'categorias_sugeridas') {
    try {
        $stmt = $pdo->query("SELECT DISTINCT categoria FROM articulos_catalogo WHERE categoria != '' ORDER BY categoria ASC");
        $cats = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($cats)) { // Sugerencias iniciales si está vacío
            echo json_encode(['Salas', 'Comedores', 'Alcobas', 'Institucional', 'Decoración']);
        } else {
            echo json_encode($cats);
        }
    } catch (Exception $e) { echo json_encode([]); }
    exit;
}

// 3. OBTENER UN ARTÍCULO (Para editar)
if ($action == 'obtener') {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM articulos_catalogo WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
    exit;
}

// 4. GUARDAR O ACTUALIZAR
if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($action == 'guardar' || $action == 'actualizar')) {
    require_permission($action == 'guardar' ? 'articulos.create' : 'articulos.edit', 'json');
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }

    $id = $_POST['id'] ?? null;
    $nombre = trim($_POST['nombre']);
    $categoria = trim($_POST['categoria']);
    $costo = $_POST['costo'];
    $precio = $_POST['precio'];
    
    // Checkbox: si viene marcado es 'on', si no, no existe
    $maneja_inv = isset($_POST['maneja_inventario']) ? 1 : 0;
    $stock = $maneja_inv ? ($_POST['stock'] ?? 0) : 0;

    try {
        if ($action == 'guardar') {
            $sql = "INSERT INTO articulos_catalogo (nombre, categoria, costo, precio_sugerido, maneja_inventario, stock_actual) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $categoria, $costo, $precio, $maneja_inv, $stock]);
        } else {
            $sql = "UPDATE articulos_catalogo SET nombre=?, categoria=?, costo=?, precio_sugerido=?, maneja_inventario=?, stock_actual=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $categoria, $costo, $precio, $maneja_inv, $stock, $id]);
        }
        header('Location: ../index.php?action=articulos&status=success');
    } catch (PDOException $e) {
        header('Location: ../index.php?action=articulos&status=error');
    }
    exit;
}
?>
