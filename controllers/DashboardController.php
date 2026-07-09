<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(0, '/', '.metalmaderahome.co');
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}
require_permission('dashboard.view', 'json');

$action = $_GET['op'] ?? 'resumen_general';

function normalizar_numero($valor) {
    return (float)($valor ?? 0);
}

if ($action === 'resumen_general') {
    require_permission('finanzas.view', 'json');

    try {
        $mesSolicitado = $_GET['mes'] ?? '';
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mesSolicitado)) {
            $mesSolicitado = date('Y-m');
        }

        $primerDiaMes = $mesSolicitado . '-01';
        $ultimoDiaMes = date('Y-m-t', strtotime($primerDiaMes));
        $primerDiaMesAnterior = date('Y-m-01', strtotime($primerDiaMes . ' -1 month'));
        $ultimoDiaMesAnterior = date('Y-m-t', strtotime($primerDiaMesAnterior));

        $sqlIngresosMes = "SELECT COALESCE(SUM(pa.monto), 0)
            FROM proyecto_abonos pa
            INNER JOIN proyectos p ON p.id = pa.proyecto_id
            INNER JOIN clientes c ON c.id = p.cliente_id
            WHERE c.es_interno = 0 AND pa.fecha BETWEEN ? AND ?";

        $stmtMes = $pdo->prepare($sqlIngresosMes);
        $stmtMes->execute([$primerDiaMes, $ultimoDiaMes]);
        $ingresosMes = normalizar_numero($stmtMes->fetchColumn());

        $stmtMesAnterior = $pdo->prepare($sqlIngresosMes);
        $stmtMesAnterior->execute([$primerDiaMesAnterior, $ultimoDiaMesAnterior]);
        $ingresosMesAnterior = normalizar_numero($stmtMesAnterior->fetchColumn());

        if ($ingresosMesAnterior > 0) {
            $variacionIngresos = round((($ingresosMes - $ingresosMesAnterior) / $ingresosMesAnterior) * 100, 1);
        } elseif ($ingresosMes > 0) {
            $variacionIngresos = 100;
        } else {
            $variacionIngresos = 0;
        }

        $stmtVentasMes = $pdo->prepare("SELECT COALESCE(SUM(valor_total_venta), 0) FROM proyectos WHERE created_at BETWEEN ? AND ?");
        $stmtVentasMes->execute([$primerDiaMes, $ultimoDiaMes . ' 23:59:59']);
        $ventasMes = normalizar_numero($stmtVentasMes->fetchColumn());

        $stmtVentasMesAnterior = $pdo->prepare("SELECT COALESCE(SUM(valor_total_venta), 0) FROM proyectos WHERE created_at BETWEEN ? AND ?");
        $stmtVentasMesAnterior->execute([$primerDiaMesAnterior, $ultimoDiaMesAnterior . ' 23:59:59']);
        $ventasMesAnterior = normalizar_numero($stmtVentasMesAnterior->fetchColumn());

        if ($ventasMesAnterior > 0) {
            $variacionVentas = round((($ventasMes - $ventasMesAnterior) / $ventasMesAnterior) * 100, 1);
        } elseif ($ventasMes > 0) {
            $variacionVentas = 100;
        } else {
            $variacionVentas = 0;
        }

        $stmtProyectos = $pdo->query("SELECT
            SUM(CASE WHEN estado_global IN ('POR INICIAR', 'EN PRODUCCION') THEN 1 ELSE 0 END) AS activos,
            SUM(CASE WHEN estado_global = 'EN PRODUCCION' THEN 1 ELSE 0 END) AS en_produccion,
            SUM(CASE WHEN estado_global = 'POR INICIAR' THEN 1 ELSE 0 END) AS por_iniciar,
            SUM(CASE WHEN estado_global = 'TERMINADO' THEN 1 ELSE 0 END) AS terminados
            FROM proyectos");
        $proyectos = $stmtProyectos->fetch(PDO::FETCH_ASSOC) ?: [];

        $stmtCxc = $pdo->query("SELECT COALESCE(SUM(p.valor_total_venta - COALESCE(a.total_abonado, 0)), 0)
            FROM proyectos p
            LEFT JOIN (
                SELECT proyecto_id, SUM(monto) AS total_abonado
                FROM proyecto_abonos
                GROUP BY proyecto_id
            ) a ON a.proyecto_id = p.id
            WHERE (p.valor_total_venta - COALESCE(a.total_abonado, 0)) > 0");
        $totalCxc = normalizar_numero($stmtCxc->fetchColumn());

        $stmtTerminadas = $pdo->query("SELECT COALESCE(SUM(costo_fabricacion), 0) FROM producto_tareas WHERE estado_tarea = 'Terminado'");
        $totalTerminadas = normalizar_numero($stmtTerminadas->fetchColumn());

        $stmtPorTerminar = $pdo->query("SELECT COALESCE(SUM(costo_fabricacion), 0) FROM producto_tareas WHERE estado_tarea IN ('Por Iniciar', 'En Produccion')");
        $totalPorTerminar = normalizar_numero($stmtPorTerminar->fetchColumn());

        $stmtDeudaExterna = $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM proveedor_deudas_externas");
        $totalDeudaExterna = normalizar_numero($stmtDeudaExterna->fetchColumn());

        $stmtPagadoProv = $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM proveedor_pagos");
        $totalPagadoProv = normalizar_numero($stmtPagadoProv->fetchColumn());

        // Regla de negocio: una tarea asignada a un proveedor ya es deuda adquirida.
        // Saldo total = terminadas + por terminar + deuda externa, menos abonos. Nunca negativo.
        $totalDeudaBruta = $totalTerminadas + $totalPorTerminar + $totalDeudaExterna;
        $saldoCxP = max($totalDeudaBruta - $totalPagadoProv, 0);
        $totalCxp = $saldoCxP;
        $saldoTerminadas = max($totalTerminadas - $totalPagadoProv, 0);

        echo json_encode([
            'status' => 'success',
            'data' => [
                'mes' => $mesSolicitado,
                'ingresos_mes' => $ingresosMes,
                'ingresos_mes_anterior' => $ingresosMesAnterior,
                'variacion_ingresos' => $variacionIngresos,
                'ventas_mes' => $ventasMes,
                'ventas_mes_anterior' => $ventasMesAnterior,
                'variacion_ventas' => $variacionVentas,
                'proyectos_activos' => (int)($proyectos['activos'] ?? 0),
                'proyectos_en_produccion' => (int)($proyectos['en_produccion'] ?? 0),
                'proyectos_por_iniciar' => (int)($proyectos['por_iniciar'] ?? 0),
                'proyectos_terminados' => (int)($proyectos['terminados'] ?? 0),
                'total_por_cobrar' => $totalCxc,
                'total_por_pagar' => $totalCxp,
                'total_deuda_externa' => $totalDeudaExterna,
                'saldo_tareas_terminadas' => $saldoTerminadas,
                'saldo_tareas_por_terminar' => $totalPorTerminar
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'proyectos_por_vencer') {
    try {
        $stmt = $pdo->prepare("SELECT 
            p.id,
            p.codigo_pry,
            p.fecha_entrega_prometida,
            p.estado_global,
            COALESCE(c.nombre_empresa, c.nombre_completo) AS cliente
            FROM proyectos p
            INNER JOIN clientes c ON c.id = p.cliente_id
            WHERE p.fecha_entrega_prometida IS NOT NULL
              AND p.fecha_entrega_prometida BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
              AND p.estado_global <> 'TERMINADO'
            ORDER BY p.fecha_entrega_prometida ASC, p.id ASC");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'vencimientos_proveedores') {
    try {
        $stmt = $pdo->prepare("SELECT
            pt.id,
            p.id AS proyecto_id,
            pr.nombre AS proveedor,
            p.codigo_pry,
            COALESCE(NULLIF(pt.nombre_tarea, ''), pp.nombre_producto, 'SIN CONCEPTO') AS articulo_ref,
            pt.fecha_limite,
            pt.fecha_limite_original,
            DATEDIFF(pt.fecha_limite, pt.fecha_limite_original) AS dias_atraso,
            pt.estado_tarea
            FROM producto_tareas pt
            INNER JOIN proveedores pr ON pr.id = pt.proveedor_id
            INNER JOIN proyecto_productos pp ON pp.id = pt.producto_id
            INNER JOIN proyectos p ON p.id = pp.proyecto_id
            WHERE pt.fecha_limite IS NOT NULL
              AND pt.fecha_limite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
              AND pt.estado_tarea <> 'Terminado'
            ORDER BY pt.fecha_limite ASC, pt.id ASC");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'articulos_sin_tareas') {
    try {
        $stmt = $pdo->query("
            SELECT
                pp.id,
                pp.nombre_producto,
                pp.observaciones_producto,
                p.id          AS proyecto_id,
                p.codigo_pry,
                p.created_at,
                COALESCE(c.nombre_empresa, c.nombre_completo) AS cliente
            FROM proyecto_productos pp
            INNER JOIN proyectos p ON p.id = pp.proyecto_id
            INNER JOIN clientes c  ON c.id = p.cliente_id
            WHERE pp.articulo_id IS NULL
              AND NOT EXISTS (
                  SELECT 1 FROM producto_tareas pt WHERE pt.producto_id = pp.id
              )
            ORDER BY p.created_at ASC, pp.id ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'data' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Operación no válida']);
exit;
