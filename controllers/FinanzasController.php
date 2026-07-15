<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(0, '/', '.metalmaderahome.co');
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

require_permission('finanzas.view', 'json');

header('Content-Type: application/json');
$action = $_GET['op'] ?? 'resumen';

function validar_csrf_finanzas()
{
    $csrf_recibido = $_POST['csrf_token'] ?? '';
    if (empty($csrf_recibido) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf_recibido)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Token CSRF inválido.']);
        exit;
    }
}

// RESUMEN GENERAL
if ($action == 'resumen') {
    require_permission('finanzas.view', 'json');
    try {
        // Total por cobrar clientes
        $sqlCxc = "
            SELECT 
                COALESCE(SUM(p.valor_total_venta - COALESCE(a.total_abonado, 0)), 0) AS total_por_cobrar,
                COUNT(CASE WHEN (p.valor_total_venta - COALESCE(a.total_abonado, 0)) > 0 THEN 1 END) AS total_cxc_pendientes
            FROM proyectos p
            LEFT JOIN (
                SELECT proyecto_id, SUM(monto) AS total_abonado
                FROM proyecto_abonos
                GROUP BY proyecto_id
            ) a ON a.proyecto_id = p.id
        ";
        $cxcRes = $pdo->query($sqlCxc)->fetch(PDO::FETCH_ASSOC);

        // Total por pagar proveedores
        // 1. Total tareas terminadas
        $sqlTerminadas = "
            SELECT COALESCE(SUM(costo_fabricacion), 0) AS total_terminadas
            FROM producto_tareas
            WHERE estado_tarea = 'Terminado'
        ";
        $totalTerminadas = (float)$pdo->query($sqlTerminadas)->fetchColumn();

        // 2. Total tareas por terminar
        $sqlPorTerminar = "
            SELECT COALESCE(SUM(costo_fabricacion), 0) AS total_por_terminar
            FROM producto_tareas
            WHERE estado_tarea IN ('Por Iniciar', 'En Produccion')
        ";
        $totalPorTerminar = (float)$pdo->query($sqlPorTerminar)->fetchColumn();

        // 3. Total deuda externa cargada manualmente a proveedores.
        $sqlDeudaExterna = "
            SELECT COALESCE(SUM(monto), 0) AS total_externa
            FROM proveedor_deudas_externas
        ";
        $totalDeudaExterna = (float)$pdo->query($sqlDeudaExterna)->fetchColumn();

        // 4. Total pagado a proveedores
        $sqlPagadoProv = "
            SELECT COALESCE(SUM(monto), 0) AS total_pagado
            FROM proveedor_pagos
        ";
        $totalPagadoProv = (float)$pdo->query($sqlPagadoProv)->fetchColumn();

        // 5. Saldo exigible (solo terminadas menos abonos) — se conserva para el desglose del KPI.
        $saldoTerminadas = max($totalTerminadas - $totalPagadoProv, 0);

        // 6. Regla de negocio: una tarea asignada a un proveedor ya es deuda adquirida,
        //    por lo que el saldo total incluye terminadas + por terminar + deuda externa,
        //    menos los abonos ya registrados. Nunca negativo.
        $totalDeudaBruta = $totalTerminadas + $totalPorTerminar + $totalDeudaExterna;
        $saldoCxP = max($totalDeudaBruta - $totalPagadoProv, 0);
        $totalCxp = $saldoCxP;

        // 7. Conteo de proveedores con saldo total pendiente (> 0 con la nueva fórmula).
        $sqlCountCxp = "
            SELECT COUNT(*) FROM (
                SELECT
                    pr.id,
                    GREATEST(
                        COALESCE(t.total_terminadas, 0)
                      + COALESCE(pt.total_por_terminar, 0)
                      + COALESCE(ext.total_externa, 0)
                      - COALESCE(pg.total_pagado, 0),
                        0
                    ) AS saldo_total
                FROM proveedores pr
                LEFT JOIN (
                    SELECT proveedor_id, SUM(costo_fabricacion) AS total_terminadas
                    FROM producto_tareas
                    WHERE estado_tarea = 'Terminado'
                    GROUP BY proveedor_id
                ) t ON t.proveedor_id = pr.id
                LEFT JOIN (
                    SELECT proveedor_id, SUM(costo_fabricacion) AS total_por_terminar
                    FROM producto_tareas
                    WHERE estado_tarea IN ('Por Iniciar', 'En Produccion')
                    GROUP BY proveedor_id
                ) pt ON pt.proveedor_id = pr.id
                LEFT JOIN (
                    SELECT proveedor_id, SUM(monto) AS total_externa
                    FROM proveedor_deudas_externas
                    GROUP BY proveedor_id
                ) ext ON ext.proveedor_id = pr.id
                LEFT JOIN (
                    SELECT proveedor_id, SUM(monto) AS total_pagado
                    FROM proveedor_pagos
                    GROUP BY proveedor_id
                ) pg ON pg.proveedor_id = pr.id
            ) AS pending
            WHERE saldo_total > 0
        ";
        $totalCxpPendientes = (int)$pdo->query($sqlCountCxp)->fetchColumn();

        echo json_encode([
            'total_por_cobrar' => (float)$cxcRes['total_por_cobrar'],
            'total_cxc_pendientes' => (int)$cxcRes['total_cxc_pendientes'],
            'total_por_pagar' => (float)$totalCxp,
            'total_deuda_externa' => (float)$totalDeudaExterna,
            'total_cxp_pendientes' => $totalCxpPendientes,
            'saldo_tareas_terminadas' => (float)$saldoTerminadas,
            'saldo_tareas_por_terminar' => (float)$totalPorTerminar
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// LISTAR CXC
if ($action == 'listar_cxc') {
    require_permission('finanzas.cxc.view', 'json');
    try {
        $q = isset($_GET['q']) ? strtolower(trim($_GET['q'])) : null;
        $estado = !empty($_GET['estado']) ? $_GET['estado'] : null;
        $saldo = !empty($_GET['saldo']) ? $_GET['saldo'] : null;

        $sql = "
            SELECT
                p.id,
                p.codigo_pry,
                p.estado_global,
                p.valor_total_venta,
                COALESCE(c.nombre_empresa, c.nombre_completo) AS cliente,
                COALESCE(a.total_abonado, 0) AS total_abonado,
                (p.valor_total_venta - COALESCE(a.total_abonado, 0)) AS saldo_pendiente
            FROM proyectos p
            INNER JOIN clientes c ON c.id = p.cliente_id
            LEFT JOIN (
                SELECT proyecto_id, SUM(monto) AS total_abonado
                FROM proyecto_abonos
                GROUP BY proyecto_id
            ) a ON a.proyecto_id = p.id
            WHERE
                (? IS NULL OR LOWER(COALESCE(c.nombre_empresa, c.nombre_completo)) LIKE CONCAT('%', ?, '%'))
                AND (? IS NULL OR p.estado_global = ?)
                AND (
                    ? IS NULL
                    OR (? = 'con_saldo' AND (p.valor_total_venta - COALESCE(a.total_abonado, 0)) > 0)
                    OR (? = 'sin_saldo' AND (p.valor_total_venta - COALESCE(a.total_abonado, 0)) <= 0)
                )
            ORDER BY saldo_pendiente DESC, p.id DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$q, $q, $estado, $estado, $saldo, $saldo, $saldo]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $total = (float)$r['valor_total_venta'];
            $abonado = (float)$r['total_abonado'];
            $r['progreso_pago'] = $total > 0 ? round(($abonado / $total) * 100) : 0;
        }

        echo json_encode($rows);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// LISTAR CXP
if ($action == 'listar_cxp') {
    require_permission('finanzas.cxp.view', 'json');
    try {
        $q = isset($_GET['q']) ? strtolower(trim($_GET['q'])) : null;
        $estado = !empty($_GET['estado']) ? $_GET['estado'] : null;

        $sql = "
            SELECT * FROM (
                SELECT
                    pr.id,
                    pr.nombre,
                    COALESCE(t.deuda_terminadas, 0)                                            AS deuda_proyectos,
                    COALESCE(t.deuda_terminadas, 0)                                            AS deuda_terminadas,
                    COALESCE(t.deuda_terminadas, 0)                                            AS deuda_liberada,
                    COALESCE(pt.deuda_por_terminar, 0)                                        AS deuda_por_terminar,
                    COALESCE(ext.deuda_externa, 0)                                            AS deuda_externa,
                    COALESCE(t.deuda_terminadas, 0)
                  + COALESCE(pt.deuda_por_terminar, 0)
                  + COALESCE(ext.deuda_externa, 0)                                            AS deuda_total,
                    COALESCE(pg.total_pagado, 0)                                               AS total_pagado,
                    GREATEST(
                        COALESCE(t.deuda_terminadas, 0) - COALESCE(pg.total_pagado, 0),
                        0
                    )                                                                          AS saldo_terminadas,
                    GREATEST(
                        COALESCE(t.deuda_terminadas, 0)
                      + COALESCE(pt.deuda_por_terminar, 0)
                      + COALESCE(ext.deuda_externa, 0)
                      - COALESCE(pg.total_pagado, 0),
                        0
                    )                                                                          AS saldo_pendiente
                FROM proveedores pr
                LEFT JOIN (
                    SELECT proveedor_id, SUM(costo_fabricacion) AS deuda_terminadas
                    FROM producto_tareas
                    WHERE estado_tarea = 'Terminado'
                    GROUP BY proveedor_id
                ) t ON t.proveedor_id = pr.id
                LEFT JOIN (
                    SELECT proveedor_id, SUM(costo_fabricacion) AS deuda_por_terminar
                    FROM producto_tareas
                    WHERE estado_tarea IN ('Por Iniciar', 'En Produccion')
                    GROUP BY proveedor_id
                ) pt ON pt.proveedor_id = pr.id
                LEFT JOIN (
                    SELECT proveedor_id, SUM(monto) AS deuda_externa
                    FROM proveedor_deudas_externas
                    GROUP BY proveedor_id
                ) ext ON ext.proveedor_id = pr.id
                LEFT JOIN (
                    SELECT proveedor_id, SUM(monto) AS total_pagado
                    FROM proveedor_pagos
                    GROUP BY proveedor_id
                ) pg ON pg.proveedor_id = pr.id
            ) AS base
            WHERE
                (? IS NULL OR LOWER(base.nombre) LIKE CONCAT('%', ?, '%'))
                AND (
                    ? IS NULL
                    OR (? = 'con_deuda' AND base.saldo_pendiente > 0)
                    OR (? = 'saldado' AND base.saldo_pendiente = 0 AND base.total_pagado <= base.deuda_total)
                    OR (? = 'a_favor' AND base.saldo_pendiente = 0 AND base.total_pagado > base.deuda_total)
                )
            ORDER BY base.saldo_pendiente DESC, base.deuda_por_terminar DESC, base.nombre ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$q, $q, $estado, $estado, $estado, $estado]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

if ($action == 'listar_tareas_proveedor') {
    require_permission('finanzas.cxp.view', 'json');
    try {
        $proveedor_id = (int)($_GET['proveedor_id'] ?? 0);

        if ($proveedor_id <= 0) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Proveedor no válido.'
            ]);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT
                pt.id,
                p.id AS proyecto_id,
                p.codigo_pry,
                COALESCE(NULLIF(pt.nombre_tarea, ''), pp.nombre_producto, 'SIN CONCEPTO') AS concepto_tarea,
                pt.estado_tarea,
                COALESCE(pt.costo_fabricacion, 0) AS valor
            FROM producto_tareas pt
            INNER JOIN proyecto_productos pp ON pp.id = pt.producto_id
            INNER JOIN proyectos p ON p.id = pp.proyecto_id
            WHERE pt.proveedor_id = ?
            ORDER BY p.id DESC, pt.id DESC
        ");
        $stmt->execute([$proveedor_id]);

        $tareas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'status' => 'success',
            'tareas' => $tareas
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

if ($action == 'registrar_deuda_externa' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_permission('finanzas.payments.register_provider', 'json');
    try {
        $proveedor_id = (int)($_POST['proveedor_id'] ?? 0);
        $concepto     = trim($_POST['concepto'] ?? '');
        $monto        = (float)($_POST['monto'] ?? 0);
        $fecha        = $_POST['fecha'] ?? date('Y-m-d');

        if (!$proveedor_id || !$concepto || $monto <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Proveedor, concepto y monto son obligatorios.']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO proveedor_deudas_externas (proveedor_id, concepto, monto, fecha, usuario_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$proveedor_id, $concepto, $monto, $fecha, $_SESSION['usuario_id'] ?? null]);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action == 'registrar_pago_proveedor' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_permission('finanzas.payments.register_provider', 'json');
    try {
        $proveedor_id = $_POST['proveedor_id'] ?? null;
        $monto = $_POST['monto'] ?? 0;
        $fecha_pago = $_POST['fecha_pago'] ?? date('Y-m-d');
        $metodo_pago = trim($_POST['metodo_pago'] ?? '');
        $referencia = trim($_POST['referencia'] ?? '');
        $observacion = trim($_POST['observacion'] ?? '');
        $usuario_id = $_SESSION['usuario_id'] ?? null;

        if (empty($proveedor_id) || $monto <= 0) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Proveedor y monto son obligatorios.'
            ]);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO proveedor_pagos (
                proveedor_id,
                monto,
                fecha_pago,
                metodo_pago,
                referencia,
                observacion,
                usuario_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $proveedor_id,
            $monto,
            $fecha_pago,
            $metodo_pago ?: null,
            $referencia ?: null,
            $observacion ?: null,
            $usuario_id
        ]);

        echo json_encode([
            'status' => 'success',
            'message' => 'Pago registrado correctamente.'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

if ($action == 'eliminar_pago_proveedor' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_permission('finanzas.payments.register_provider', 'json');
    validar_csrf_finanzas();

    try {
        $pago_id_raw = $_POST['pago_id'] ?? '';
        $proveedor_id_raw = $_POST['proveedor_id'] ?? '';

        if (!ctype_digit((string)$pago_id_raw) || (int)$pago_id_raw <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Pago no válido.']);
            exit;
        }

        if (!ctype_digit((string)$proveedor_id_raw) || (int)$proveedor_id_raw <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Proveedor no válido.']);
            exit;
        }

        $pago_id = (int)$pago_id_raw;
        $proveedor_id = (int)$proveedor_id_raw;

        $stmt = $pdo->prepare("DELETE FROM proveedor_pagos WHERE id = ? AND proveedor_id = ?");
        $stmt->execute([$pago_id, $proveedor_id]);

        if ($stmt->rowCount() === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Pago no encontrado.']);
            exit;
        }

        echo json_encode(['status' => 'success', 'message' => 'Pago eliminado correctamente.']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'No se pudo eliminar el pago.']);
    }
    exit;
}

if ($action == 'eliminar_deuda_externa' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_permission('finanzas.payments.register_provider', 'json');
    validar_csrf_finanzas();

    try {
        $deuda_id_raw = $_POST['deuda_id'] ?? '';
        $proveedor_id_raw = $_POST['proveedor_id'] ?? '';

        if (!ctype_digit((string)$deuda_id_raw) || (int)$deuda_id_raw <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Deuda no válida.']);
            exit;
        }

        if (!ctype_digit((string)$proveedor_id_raw) || (int)$proveedor_id_raw <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Proveedor no válido.']);
            exit;
        }

        $deuda_id = (int)$deuda_id_raw;
        $proveedor_id = (int)$proveedor_id_raw;

        $stmt = $pdo->prepare("DELETE FROM proveedor_deudas_externas WHERE id = ? AND proveedor_id = ?");
        $stmt->execute([$deuda_id, $proveedor_id]);

        if ($stmt->rowCount() === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Deuda no encontrada.']);
            exit;
        }

        echo json_encode(['status' => 'success', 'message' => 'Deuda eliminada correctamente.']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'No se pudo eliminar la deuda.']);
    }
    exit;
}

if ($action == 'detalle_proyecto_cxc') {
    require_permission('finanzas.cxc.view', 'json');
    try {
        $proyecto_id = (int)($_GET['proyecto_id'] ?? 0);
        if ($proyecto_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Proyecto no válido.']);
            exit;
        }
        $stmt = $pdo->prepare("
            SELECT
                nombre_producto,
                observaciones_producto,
                cantidad,
                precio_unitario,
                (cantidad * precio_unitario) AS subtotal
            FROM proyecto_productos
            WHERE proyecto_id = ?
            ORDER BY id ASC
        ");
        $stmt->execute([$proyecto_id]);
        echo json_encode(['status' => 'success', 'productos' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action == 'registrar_ingreso' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_permission('finanzas.payments.register', 'json');
    try {
        $proyecto_id = $_POST['proyecto_id'] ?? null;
        $monto = (float)($_POST['monto'] ?? 0);
        $fecha = $_POST['fecha'] ?? date('Y-m-d');
        $metodo = trim($_POST['metodo'] ?? '');

        if (empty($proyecto_id) || $monto <= 0) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Proyecto y monto son obligatorios.'
            ]);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO proyecto_abonos (proyecto_id, monto, fecha, medio_pago)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $proyecto_id,
            $monto,
            $fecha,
            $metodo ?: null
        ]);

        echo json_encode([
            'status' => 'success',
            'message' => 'Ingreso registrado correctamente.'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

if ($action == 'detalle_proveedor') {
    require_permission('finanzas.cxp.view', 'json');
    try {
        $proveedor_id = $_GET['proveedor_id'] ?? null;

        if (empty($proveedor_id)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Proveedor no válido.'
            ]);
            exit;
        }

        // Datos del proveedor
        $stmtProv = $pdo->prepare("
            SELECT id, nombre
            FROM proveedores
            WHERE id = ?
        ");
        $stmtProv->execute([$proveedor_id]);
        $proveedor = $stmtProv->fetch(PDO::FETCH_ASSOC);

        if (!$proveedor) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Proveedor no encontrado.'
            ]);
            exit;
        }

        // Trabajos terminados que generan deuda
        $stmtTrabajos = $pdo->prepare("
            SELECT
                pt.id,
                pt.nombre_tarea,
                pt.costo_fabricacion,
                pt.fecha_limite,
                pp.nombre_producto,
                p.codigo_pry
            FROM producto_tareas pt
            INNER JOIN proyecto_productos pp ON pp.id = pt.producto_id
            INNER JOIN proyectos p ON p.id = pp.proyecto_id
            WHERE pt.proveedor_id = ?
              AND pt.estado_tarea = 'Terminado'
            ORDER BY p.id DESC, pt.id DESC
        ");
        $stmtTrabajos->execute([$proveedor_id]);
        $trabajos = $stmtTrabajos->fetchAll(PDO::FETCH_ASSOC);

        // Tareas por terminar: también son deuda adquirida desde que se asignan al proveedor.
        $stmtPorTerminar = $pdo->prepare("
            SELECT
                pt.id,
                pt.nombre_tarea,
                pt.costo_fabricacion,
                pt.fecha_limite,
                pp.nombre_producto,
                p.codigo_pry
            FROM producto_tareas pt
            INNER JOIN proyecto_productos pp ON pp.id = pt.producto_id
            INNER JOIN proyectos p ON p.id = pp.proyecto_id
            WHERE pt.proveedor_id = ?
              AND pt.estado_tarea IN ('Por Iniciar', 'En Produccion')
            ORDER BY p.id DESC, pt.id DESC
        ");
        $stmtPorTerminar->execute([$proveedor_id]);
        $tareas_por_terminar = $stmtPorTerminar->fetchAll(PDO::FETCH_ASSOC);

        // Historial de pagos
        $stmtPagos = $pdo->prepare("
            SELECT
                id,
                monto,
                fecha_pago,
                metodo_pago,
                referencia,
                observacion,
                created_at
            FROM proveedor_pagos
            WHERE proveedor_id = ?
            ORDER BY fecha_pago DESC, id DESC
        ");
        $stmtPagos->execute([$proveedor_id]);
        $pagos = $stmtPagos->fetchAll(PDO::FETCH_ASSOC);

        // Deudas externas
        $stmtExt = $pdo->prepare("
            SELECT id, concepto, monto, fecha
            FROM proveedor_deudas_externas
            WHERE proveedor_id = ?
            ORDER BY fecha DESC, id DESC
        ");
        $stmtExt->execute([$proveedor_id]);
        $deudas_externas = $stmtExt->fetchAll(PDO::FETCH_ASSOC);

        $deuda_terminadas_total = 0;
        foreach ($trabajos as $t) {
            $deuda_terminadas_total += (float)$t['costo_fabricacion'];
        }

        $deuda_por_terminar_total = 0;
        foreach ($tareas_por_terminar as $pt) {
            $deuda_por_terminar_total += (float)$pt['costo_fabricacion'];
        }

        $deuda_proyectos = $deuda_terminadas_total + $deuda_por_terminar_total;

        $deuda_externa_total = 0;
        foreach ($deudas_externas as $de) {
            $deuda_externa_total += (float)$de['monto'];
        }

        $total_pagado = 0;
        foreach ($pagos as $pg) {
            $total_pagado += (float)$pg['monto'];
        }

        // Regla de negocio: una tarea asignada a un proveedor ya es deuda adquirida.
        // Total = terminadas + por terminar + deuda externa, menos abonos. Nunca negativo.
        $deuda_total = $deuda_proyectos + $deuda_externa_total;
        $saldo_pendiente = max($deuda_total - $total_pagado, 0);

        echo json_encode([
            'status'              => 'success',
            'proveedor'           => $proveedor,
            'deuda_terminadas'    => $deuda_terminadas_total,
            'deuda_por_terminar'  => $deuda_por_terminar_total,
            'deuda_proyectos'     => $deuda_proyectos,
            'deuda_externa'       => $deuda_externa_total,
            'deuda_total'         => $deuda_total,
            'total_pagado'        => $total_pagado,
            'saldo_pendiente'     => $saldo_pendiente,
            'trabajos'            => $trabajos,
            'tareas_por_terminar' => $tareas_por_terminar,
            'deudas_externas'     => $deudas_externas,
            'pagos'               => $pagos
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

echo json_encode(['error' => 'Operación no válida']);
