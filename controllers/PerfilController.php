<?php
// controllers/PerfilController.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

if (!isset($_SESSION['usuario_id'])) {
    deny_json(401, 'No autenticado');
}

header('Content-Type: application/json');
$action = $_GET['op'] ?? 'listar';

function perfil_payload(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nombre, descripcion, activo FROM perfiles WHERE id = ?');
    $stmt->execute([$id]);
    $perfil = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$perfil) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT pe.clave FROM perfil_permisos pp INNER JOIN permisos pe ON pe.id = pp.permiso_id WHERE pp.perfil_id = ? ORDER BY pe.modulo, pe.clave');
    $stmt->execute([$id]);
    $perfil['permisos'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return $perfil;
}

if ($action === 'listar') {
    require_permission('perfiles.view', 'json');
    $sql = "SELECT p.id, p.nombre, p.descripcion, p.activo,
                   COUNT(pp.permiso_id) AS permisos_count,
                   GROUP_CONCAT(pe.clave ORDER BY pe.modulo, pe.clave SEPARATOR ', ') AS permisos_resumen
            FROM perfiles p
            LEFT JOIN perfil_permisos pp ON pp.perfil_id = p.id
            LEFT JOIN permisos pe ON pe.id = pp.permiso_id
            GROUP BY p.id, p.nombre, p.descripcion, p.activo
            ORDER BY p.nombre ASC";
    echo json_encode($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === 'obtener') {
    require_permission('perfiles.view', 'json');
    $id = (int)($_GET['id'] ?? 0);
    $perfil = $id ? perfil_payload($pdo, $id) : null;
    if (!$perfil) {
        deny_json(404, 'Perfil no encontrado');
    }
    echo json_encode($perfil);
    exit;
}

if ($action === 'permisos') {
    require_permission('perfiles.view', 'json');
    $perfilId = (int)($_GET['perfil_id'] ?? $_GET['id'] ?? 0);
    if ($perfilId) {
        $perfil = perfil_payload($pdo, $perfilId);
        if (!$perfil) {
            deny_json(404, 'Perfil no encontrado');
        }
        echo json_encode($perfil['permisos']);
        exit;
    }
    $stmt = $pdo->query('SELECT id, clave, descripcion, modulo FROM permisos ORDER BY modulo, clave');
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'guardar') {
    $id = (int)($_POST['id'] ?? 0);
    require_permission($id ? 'perfiles.edit' : 'perfiles.create', 'json');
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        deny_json(403, 'Invalid CSRF token');
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;
    $permisos = $_POST['permisos'] ?? [];
    if (!is_array($permisos)) {
        $permisos = [];
    }

    if ($nombre === '') {
        deny_json(422, 'El nombre del perfil es obligatorio.');
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id FROM perfiles WHERE nombre = ? AND id <> ?');
        $stmt->execute([$nombre, $id]);
        if ($stmt->fetchColumn()) {
            $pdo->rollBack();
            deny_json(409, 'Ya existe un perfil con ese nombre.');
        }

        if ($id) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM perfiles WHERE id = ?');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() === 0) {
                $pdo->rollBack();
                deny_json(404, 'Perfil no encontrado');
            }
        }

        if ($id) {
            $stmt = $pdo->prepare('UPDATE perfiles SET nombre = ?, descripcion = ?, activo = ? WHERE id = ?');
            $stmt->execute([$nombre, $descripcion ?: null, $activo, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO perfiles (nombre, descripcion, activo) VALUES (?, ?, ?)');
            $stmt->execute([$nombre, $descripcion ?: null, $activo]);
            $id = (int)$pdo->lastInsertId();
        }

        $pdo->prepare('DELETE FROM perfil_permisos WHERE perfil_id = ?')->execute([$id]);
        $validPerms = array_values(array_unique(array_map('strval', $permisos)));
        if ($validPerms) {
            $placeholders = implode(',', array_fill(0, count($validPerms), '?'));
            $stmt = $pdo->prepare("SELECT id FROM permisos WHERE clave IN ($placeholders)");
            $stmt->execute($validPerms);
            $insert = $pdo->prepare('INSERT IGNORE INTO perfil_permisos (perfil_id, permiso_id) VALUES (?, ?)');
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $permisoId) {
                $insert->execute([$id, (int)$permisoId]);
            }
        }

        $pdo->commit();
        echo json_encode(['status' => 'success', 'perfil' => perfil_payload($pdo, $id)]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'No se pudo guardar el perfil.']);
    }
    exit;
}

deny_json(400, 'Operación no válida');
