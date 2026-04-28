<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(0, '/', '.metalmaderahome.co');
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

header('Content-Type: application/json');

$action = $_GET['op'] ?? '';

if ($action === 'listar_medios_pago') {
    try {
        $tipo = $_GET['tipo'] ?? 'ambos';

        if ($tipo === 'ingreso') {
            $stmt = $pdo->prepare("
                SELECT id, nombre
                FROM medios_pago
                WHERE activo = 1
                  AND tipo_movimiento IN ('ingreso', 'ambos')
                ORDER BY orden ASC, nombre ASC
            ");
        } elseif ($tipo === 'egreso') {
            $stmt = $pdo->prepare("
                SELECT id, nombre
                FROM medios_pago
                WHERE activo = 1
                  AND tipo_movimiento IN ('egreso', 'ambos')
                ORDER BY orden ASC, nombre ASC
            ");
        } else {
            $stmt = $pdo->prepare("
                SELECT id, nombre
                FROM medios_pago
                WHERE activo = 1
                ORDER BY orden ASC, nombre ASC
            ");
        }

        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['error' => 'Operación no válida']);