<?php
// controllers/ProveedorController.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

if (!isset($_SESSION['usuario_id'])) { header('Location: ../index.php'); exit; }

$action = isset($_GET['op']) ? $_GET['op'] : 'listar';

if (in_array($action, ['listar', 'obtener', 'sugerencias'], true)) {
    require_permission('proveedores.view', 'json');
}

// 1. LISTAR PROVEEDORES CON SUS TAREAS
if ($action == 'listar') {
    try {
        $sql = "SELECT p.*, GROUP_CONCAT(s.nombre_tarea SEPARATOR ', ') as tareas 
                FROM proveedores p 
                LEFT JOIN proveedor_skills s ON p.id = s.proveedor_id 
                GROUP BY p.id 
                ORDER BY p.nombre ASC"; // Ordenamos por nombre para el filtro
        $stmt = $pdo->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// 2. OBTENER UN PROVEEDOR POR ID (Para la edición)
if ($action == 'obtener') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de proveedor no especificado.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("SELECT p.*, GROUP_CONCAT(s.nombre_tarea SEPARATOR ', ') as tareas_list FROM proveedores p LEFT JOIN proveedor_skills s ON p.id = s.proveedor_id WHERE p.id = ? GROUP BY p.id");
        $stmt->execute([$id]);
        $proveedor = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($proveedor);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// 3. SUGERENCIAS DE CATEGORÍAS, TAREAS Y CIUDADES (Autocompletado inteligente)
if ($action == 'sugerencias') {
    // Categorías únicas
    $stmtCat = $pdo->query("SELECT DISTINCT categoria FROM proveedores WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria ASC");
    $cats = $stmtCat->fetchAll(PDO::FETCH_COLUMN);
    
    // Tareas únicas (de todo el historial)
    $stmtTask = $pdo->query("SELECT DISTINCT nombre_tarea FROM proveedor_skills WHERE nombre_tarea IS NOT NULL AND nombre_tarea != '' ORDER BY nombre_tarea ASC");
    $tasks = $stmtTask->fetchAll(PDO::FETCH_COLUMN);

    // Ciudades únicas
    $stmtCity = $pdo->query("SELECT DISTINCT ciudad FROM proveedores WHERE ciudad IS NOT NULL AND ciudad != '' ORDER BY ciudad ASC");
    $cities = $stmtCity->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode(['categorias' => $cats, 'tareas' => $tasks, 'ciudades' => $cities]);
    exit;
}

// 4. GUARDAR O ACTUALIZAR PROVEEDOR
if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($action == 'guardar' || $action == 'actualizar')) {
    require_permission($action == 'guardar' ? 'proveedores.create' : 'proveedores.edit', 'json');
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }

    $id = $_POST['id'] ?? null; // Solo para actualización
    $nombre = trim($_POST['nombre']);
    $categoria = trim($_POST['categoria']);
    $telefono = trim($_POST['telefono']);
    $ciudad = trim($_POST['ciudad']);
    $tareas_string = $_POST['lista_tareas']; 
    $tareas_array = explode(',', $tareas_string);

    try {
        $pdo->beginTransaction();

        if ($action == 'guardar') {
            // A. Insertar nuevo proveedor
            $sql = "INSERT INTO proveedores (nombre, categoria, telefono, ciudad) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $categoria, $telefono, $ciudad]);
            $proveedor_id = $pdo->lastInsertId();
        } else { // Actualizar
            // A. Actualizar proveedor existente
            $sql = "UPDATE proveedores SET nombre = ?, categoria = ?, telefono = ?, ciudad = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $categoria, $telefono, $ciudad, $id]);
            $proveedor_id = $id;

            // B. Borrar habilidades viejas para reinsertar las nuevas
            $pdo->prepare("DELETE FROM proveedor_skills WHERE proveedor_id = ?")->execute([$proveedor_id]);
        }
        
        // C. Guardar/Reinsertar las Skills (Tareas)
        $sqlSkill = "INSERT INTO proveedor_skills (proveedor_id, nombre_tarea) VALUES (?, ?)";
        $stmtSkill = $pdo->prepare($sqlSkill);

        foreach ($tareas_array as $tarea) {
            $tarea_limpia = trim($tarea);
            if (!empty($tarea_limpia)) {
                $stmtSkill->execute([$proveedor_id, $tarea_limpia]);
            }
        }

        $pdo->commit();
        header('Location: ../index.php?action=proveedores&status=success');
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error al guardar/actualizar proveedor: " . $e->getMessage()); // Para depuración
        header('Location: ../index.php?action=proveedores&status=error');
    }
    exit;
}
?>
