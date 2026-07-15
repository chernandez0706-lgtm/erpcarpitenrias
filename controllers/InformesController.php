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

require_permission('informes.view', 'json');

header('Content-Type: application/json');
$action = $_GET['op'] ?? 'rentabilidad';

// Valor especial para agrupar productos creados a medida (sin articulo_id de catálogo).
const CAT_MEDIDA = '__medida__';

// INFORME: RENTABILIDAD POR TRABAJO (filas a nivel de línea de producto)
if ($action == 'rentabilidad') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $desde     = !empty($_GET['desde'])     ? $_GET['desde']     : null;
        $hasta     = !empty($_GET['hasta'])     ? $_GET['hasta']     : null;
        $categoria = !empty($_GET['categoria']) ? $_GET['categoria'] : null;
        $clienteId = !empty($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : null;
        $q         = isset($_GET['q']) && trim($_GET['q']) !== '' ? strtolower(trim($_GET['q'])) : null;

        // Cada fila = una línea de producto de un proyecto.
        // Venta = precio_unitario * cantidad. Costo = costo real de fabricación (suma de tareas
        // del producto), NO el costo estimado. Categoría = del catálogo, o '__medida__' si el
        // producto se creó desde cero. La clasificación va en una subconsulta para poder filtrar
        // por columna real (only_full_group_by / claridad).
        $sql = "
            SELECT
                base.fecha,
                base.proyecto_id,
                base.codigo_pry,
                base.cliente_id,
                base.cliente,
                base.producto,
                base.categoria,
                base.venta,
                base.costo,
                (base.venta - base.costo) AS margen
            FROM (
                SELECT
                    p.created_at                                 AS fecha,
                    p.id                                         AS proyecto_id,
                    p.codigo_pry                                 AS codigo_pry,
                    p.cliente_id                                 AS cliente_id,
                    COALESCE(NULLIF(TRIM(c.nombre_empresa), ''), c.nombre_completo) AS cliente,
                    COALESCE(NULLIF(TRIM(pp.nombre_producto), ''), '(sin nombre)')  AS producto,
                    CASE
                        WHEN pp.articulo_id IS NULL THEN '" . CAT_MEDIDA . "'
                        ELSE COALESCE(NULLIF(TRIM(ac.categoria), ''), '(sin categoría)')
                    END                                          AS categoria,
                    (pp.precio_unitario * pp.cantidad)           AS venta,
                    COALESCE(t.costo_real, 0)                    AS costo
                FROM proyecto_productos pp
                INNER JOIN proyectos p ON p.id = pp.proyecto_id
                INNER JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN articulos_catalogo ac ON ac.id = pp.articulo_id
                LEFT JOIN (
                    SELECT producto_id, SUM(costo_fabricacion) AS costo_real
                    FROM producto_tareas
                    GROUP BY producto_id
                ) t ON t.producto_id = pp.id
            ) AS base
            WHERE
                (? IS NULL OR base.fecha >= ?)
                AND (? IS NULL OR base.fecha < DATE_ADD(?, INTERVAL 1 DAY))
                AND (? IS NULL OR base.categoria = ?)
                AND (? IS NULL OR base.cliente_id = ?)
                AND (? IS NULL OR LOWER(base.producto) LIKE CONCAT('%', ?, '%') OR LOWER(base.cliente) LIKE CONCAT('%', ?, '%'))
            ORDER BY base.fecha DESC, base.cliente ASC, base.producto ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$desde, $desde, $hasta, $hasta, $categoria, $categoria, $clienteId, $clienteId, $q, $q, $q]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filas = [];
        $totVenta = 0.0;
        $totCosto = 0.0;

        foreach ($rows as $r) {
            $venta  = (float)$r['venta'];
            $costo  = (float)$r['costo'];
            $margen = $venta - $costo;

            $filas[] = [
                'fecha'       => $r['fecha'] ? date('Y-m-d', strtotime($r['fecha'])) : null,
                'proyecto_id' => (int)$r['proyecto_id'],
                'codigo_pry'  => $r['codigo_pry'],
                'cliente'     => $r['cliente'],
                'producto'    => $r['producto'],
                'categoria'   => $r['categoria'] === CAT_MEDIDA ? 'A medida' : $r['categoria'],
                'venta'       => $venta,
                'costo'       => $costo,
                'margen'      => $margen,
                'margen_pct'  => $venta > 0 ? round($margen / $venta * 100, 1) : 0,
            ];

            $totVenta += $venta;
            $totCosto += $costo;
        }

        $totMargen = $totVenta - $totCosto;

        echo json_encode([
            'kpis' => [
                'venta'      => $totVenta,
                'costo'      => $totCosto,
                'margen'     => $totMargen,
                'margen_pct' => $totVenta > 0 ? round($totMargen / $totVenta * 100, 1) : 0,
                'filas'      => count($filas),
            ],
            'filas' => $filas,
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// LISTA DE CLIENTES CON PROYECTOS (para poblar el filtro)
if ($action == 'clientes') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $sql = "
            SELECT DISTINCT c.id,
                COALESCE(NULLIF(TRIM(c.nombre_empresa), ''), c.nombre_completo) AS nombre
            FROM clientes c
            INNER JOIN proyectos p ON p.cliente_id = c.id
            ORDER BY nombre ASC
        ";
        echo json_encode($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// LISTA DE CATEGORÍAS (para poblar el filtro)
if ($action == 'categorias') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $sql = "
            SELECT DISTINCT
                CASE
                    WHEN pp.articulo_id IS NULL THEN '" . CAT_MEDIDA . "'
                    ELSE COALESCE(NULLIF(TRIM(ac.categoria), ''), '(sin categoría)')
                END AS categoria
            FROM proyecto_productos pp
            LEFT JOIN articulos_catalogo ac ON ac.id = pp.articulo_id
            ORDER BY categoria ASC
        ";
        $cats = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
        $out = array_map(fn($c) => [
            'valor'    => $c,
            'etiqueta' => $c === CAT_MEDIDA ? 'A medida' : $c,
        ], $cats);
        echo json_encode($out);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// INFORME: TRABAJOS ATRASADOS (tareas de proveedor vencidas y sin terminar)
if ($action == 'atrasos') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $proveedorId = !empty($_GET['proveedor_id']) ? (int)$_GET['proveedor_id'] : null;
        $estado      = !empty($_GET['estado']) ? $_GET['estado'] : null;
        $q           = isset($_GET['q']) && trim($_GET['q']) !== '' ? strtolower(trim($_GET['q'])) : null;

        // Una fila por tarea vencida (fecha_limite < hoy) que no está Terminada.
        // dias_vencida = DATEDIFF(hoy, fecha_limite). dias_reprog = corrimiento vs promesa original.
        $sql = "
            SELECT
                pt.id,
                p.id                                                              AS proyecto_id,
                p.codigo_pry,
                COALESCE(NULLIF(TRIM(c.nombre_empresa), ''), c.nombre_completo)    AS cliente,
                pr.nombre                                                         AS proveedor,
                COALESCE(NULLIF(TRIM(pt.nombre_tarea), ''), pp.nombre_producto, '(sin tarea)') AS tarea,
                pt.fecha_limite,
                pt.fecha_limite_original,
                DATEDIFF(CURDATE(), pt.fecha_limite)                              AS dias_vencida,
                DATEDIFF(pt.fecha_limite, pt.fecha_limite_original)               AS dias_reprog,
                pt.estado_tarea
            FROM producto_tareas pt
            INNER JOIN proveedores pr ON pr.id = pt.proveedor_id
            INNER JOIN proyecto_productos pp ON pp.id = pt.producto_id
            INNER JOIN proyectos p ON p.id = pp.proyecto_id
            INNER JOIN clientes c ON c.id = p.cliente_id
            WHERE pt.fecha_limite IS NOT NULL
              AND pt.fecha_limite < CURDATE()
              AND pt.estado_tarea <> 'Terminado'
              AND (? IS NULL OR pt.proveedor_id = ?)
              AND (? IS NULL OR pt.estado_tarea = ?)
              AND (? IS NULL OR LOWER(pt.nombre_tarea) LIKE CONCAT('%', ?, '%')
                             OR LOWER(pp.nombre_producto) LIKE CONCAT('%', ?, '%')
                             OR LOWER(pr.nombre) LIKE CONCAT('%', ?, '%')
                             OR LOWER(c.nombre_completo) LIKE CONCAT('%', ?, '%')
                             OR LOWER(c.nombre_empresa) LIKE CONCAT('%', ?, '%'))
            ORDER BY dias_vencida DESC, pr.nombre ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$proveedorId, $proveedorId, $estado, $estado, $q, $q, $q, $q, $q, $q]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filas = [];
        $sumDias = 0;
        $peor = 0;
        $proveedoresAfectados = [];

        foreach ($rows as $r) {
            $dias = (int)$r['dias_vencida'];
            $filas[] = [
                'proyecto_id'  => (int)$r['proyecto_id'],
                'codigo_pry'   => $r['codigo_pry'],
                'cliente'      => $r['cliente'],
                'proveedor'    => $r['proveedor'],
                'tarea'        => $r['tarea'],
                'fecha_limite' => $r['fecha_limite'],
                'dias_vencida' => $dias,
                'dias_reprog'  => (int)$r['dias_reprog'],
                'estado'       => $r['estado_tarea'],
            ];
            $sumDias += $dias;
            if ($dias > $peor) $peor = $dias;
            $proveedoresAfectados[$r['proveedor']] = true;
        }

        $n = count($filas);
        echo json_encode([
            'kpis' => [
                'total'        => $n,
                'proveedores'  => count($proveedoresAfectados),
                'peor'         => $peor,
                'promedio'     => $n > 0 ? round($sumDias / $n) : 0,
            ],
            'filas' => $filas,
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// LISTA DE PROVEEDORES CON TAREAS (para poblar el filtro de atrasos)
if ($action == 'proveedores') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $sql = "
            SELECT DISTINCT pr.id, pr.nombre
            FROM proveedores pr
            INNER JOIN producto_tareas pt ON pt.proveedor_id = pr.id
            ORDER BY pr.nombre ASC
        ";
        echo json_encode($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// INFORME: VENTAS POR CLIENTE (agregado, ranking por venta)
if ($action == 'ventas_cliente') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $desde = !empty($_GET['desde']) ? $_GET['desde'] : null;
        $hasta = !empty($_GET['hasta']) ? $_GET['hasta'] : null;
        $q     = isset($_GET['q']) && trim($_GET['q']) !== '' ? strtolower(trim($_GET['q'])) : null;

        // Una fila por cliente. venta = suma de líneas; costo = costo real de fabricación;
        // trabajos = proyectos distintos; ultima_compra = fecha del último proyecto.
        // El rango de fechas filtra por p.created_at ANTES de agregar (subconsulta interna).
        $sql = "
            SELECT
                base.cliente_id,
                base.cliente,
                COUNT(DISTINCT base.proyecto_id)                 AS trabajos,
                MAX(base.fecha)                                  AS ultima_compra,
                SUM(base.venta_linea)                            AS venta,
                SUM(base.costo_linea)                            AS costo
            FROM (
                SELECT
                    c.id                                         AS cliente_id,
                    COALESCE(NULLIF(TRIM(c.nombre_empresa), ''), c.nombre_completo) AS cliente,
                    p.id                                         AS proyecto_id,
                    p.created_at                                 AS fecha,
                    (pp.precio_unitario * pp.cantidad)           AS venta_linea,
                    COALESCE(t.costo_real, 0)                    AS costo_linea
                FROM proyecto_productos pp
                INNER JOIN proyectos p ON p.id = pp.proyecto_id
                INNER JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN (
                    SELECT producto_id, SUM(costo_fabricacion) AS costo_real
                    FROM producto_tareas
                    GROUP BY producto_id
                ) t ON t.producto_id = pp.id
            ) AS base
            WHERE
                (? IS NULL OR base.fecha >= ?)
                AND (? IS NULL OR base.fecha < DATE_ADD(?, INTERVAL 1 DAY))
                AND (? IS NULL OR LOWER(base.cliente) LIKE CONCAT('%', ?, '%'))
            GROUP BY base.cliente_id, base.cliente
            ORDER BY venta DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$desde, $desde, $hasta, $hasta, $q, $q]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filas = [];
        $totVenta = 0.0;
        $totCosto = 0.0;
        $topVenta = 0.0;
        $topCliente = null;

        foreach ($rows as $r) {
            $venta  = (float)$r['venta'];
            $costo  = (float)$r['costo'];
            $margen = $venta - $costo;

            $filas[] = [
                'cliente_id'    => (int)$r['cliente_id'],
                'cliente'       => $r['cliente'],
                'trabajos'      => (int)$r['trabajos'],
                'ultima_compra' => $r['ultima_compra'] ? date('Y-m-d', strtotime($r['ultima_compra'])) : null,
                'venta'         => $venta,
                'costo'         => $costo,
                'margen'        => $margen,
                'margen_pct'    => $venta > 0 ? round($margen / $venta * 100, 1) : 0,
            ];

            $totVenta += $venta;
            $totCosto += $costo;
            if ($venta > $topVenta) { $topVenta = $venta; $topCliente = $r['cliente']; }
        }

        // Participación de cada cliente sobre la venta total (para la barra proporcional).
        foreach ($filas as &$f) {
            $f['participacion'] = $totVenta > 0 ? round($f['venta'] / $totVenta * 100, 1) : 0;
        }
        unset($f);

        $totMargen = $totVenta - $totCosto;
        echo json_encode([
            'kpis' => [
                'clientes'    => count($filas),
                'venta'       => $totVenta,
                'costo'       => $totCosto,
                'margen'      => $totMargen,
                'margen_pct'  => $totVenta > 0 ? round($totMargen / $totVenta * 100, 1) : 0,
                'top_cliente' => $topCliente,
                'top_venta'   => $topVenta,
            ],
            'filas' => $filas,
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// INFORME: COMPRAS POR PROVEEDOR (agregado, ranking por total cargado)
// Espejo de CxP como informe de estudio. Sin filtro de fecha: las 3 fuentes
// (fabricación, deuda externa, pagos) tienen fechas de semántica distinta y las
// tareas no tienen fecha de creación, así que un rango único sería incoherente.
if ($action == 'compras_proveedor') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $q = isset($_GET['q']) && trim($_GET['q']) !== '' ? strtolower(trim($_GET['q'])) : null;

        $sql = "
            SELECT
                pr.id,
                pr.nombre,
                COALESCE(fab.tareas, 0)                                                AS tareas,
                COALESCE(fab.fabricacion, 0)                                           AS fabricacion,
                COALESCE(ext.deuda_externa, 0)                                         AS deuda_externa,
                (COALESCE(fab.fabricacion, 0) + COALESCE(ext.deuda_externa, 0))        AS cargado,
                COALESCE(pg.pagado, 0)                                                 AS pagado,
                (COALESCE(fab.fabricacion, 0) + COALESCE(ext.deuda_externa, 0) - COALESCE(pg.pagado, 0)) AS saldo
            FROM proveedores pr
            LEFT JOIN (
                SELECT proveedor_id, SUM(costo_fabricacion) AS fabricacion, COUNT(*) AS tareas
                FROM producto_tareas GROUP BY proveedor_id
            ) fab ON fab.proveedor_id = pr.id
            LEFT JOIN (
                SELECT proveedor_id, SUM(monto) AS deuda_externa
                FROM proveedor_deudas_externas GROUP BY proveedor_id
            ) ext ON ext.proveedor_id = pr.id
            LEFT JOIN (
                SELECT proveedor_id, SUM(monto) AS pagado
                FROM proveedor_pagos GROUP BY proveedor_id
            ) pg ON pg.proveedor_id = pr.id
            WHERE (? IS NULL OR LOWER(pr.nombre) LIKE CONCAT('%', ?, '%'))
            HAVING cargado > 0 OR pagado > 0
            ORDER BY cargado DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$q, $q]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filas = [];
        $totCargado = 0.0;
        $totPagado = 0.0;

        foreach ($rows as $r) {
            $cargado = (float)$r['cargado'];
            $filas[] = [
                'proveedor_id'  => (int)$r['id'],
                'proveedor'     => $r['nombre'],
                'tareas'        => (int)$r['tareas'],
                'fabricacion'   => (float)$r['fabricacion'],
                'deuda_externa' => (float)$r['deuda_externa'],
                'cargado'       => $cargado,
                'pagado'        => (float)$r['pagado'],
                'saldo'         => (float)$r['saldo'],
            ];
            $totCargado += $cargado;
            $totPagado  += (float)$r['pagado'];
        }

        // Participación sobre el total cargado (para la barra proporcional).
        foreach ($filas as &$f) {
            $f['participacion'] = $totCargado > 0 ? round($f['cargado'] / $totCargado * 100, 1) : 0;
        }
        unset($f);

        echo json_encode([
            'kpis' => [
                'proveedores' => count($filas),
                'cargado'     => $totCargado,
                'pagado'      => $totPagado,
                'saldo'       => $totCargado - $totPagado,
            ],
            'filas' => $filas,
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// INFORME: INVENTARIO (artículos de catálogo que manejan stock, con valorización)
if ($action == 'inventario') {
    require_permission('informes.rentabilidad.view', 'json');
    try {
        $q = isset($_GET['q']) && trim($_GET['q']) !== '' ? strtolower(trim($_GET['q'])) : null;

        $sql = "
            SELECT
                ac.id,
                ac.nombre,
                COALESCE(NULLIF(TRIM(ac.categoria), ''), '(sin categoría)') AS categoria,
                ac.stock_actual                                    AS stock,
                ac.costo,
                ac.precio_sugerido                                 AS precio,
                (ac.stock_actual * ac.costo)                       AS valor_costo,
                (ac.stock_actual * ac.precio_sugerido)             AS valor_precio
            FROM articulos_catalogo ac
            WHERE ac.maneja_inventario = 1
              AND (? IS NULL OR LOWER(ac.nombre) LIKE CONCAT('%', ?, '%')
                             OR LOWER(ac.categoria) LIKE CONCAT('%', ?, '%'))
            ORDER BY ac.stock_actual ASC, ac.nombre ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$q, $q, $q]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filas = [];
        $totUnidades = 0;
        $totCosto = 0.0;
        $totPrecio = 0.0;
        $maxStock = 0;

        foreach ($rows as $r) {
            $stock = (int)$r['stock'];
            $filas[] = [
                'articulo_id'  => (int)$r['id'],
                'nombre'       => $r['nombre'],
                'categoria'    => $r['categoria'],
                'stock'        => $stock,
                'costo'        => (float)$r['costo'],
                'precio'       => (float)$r['precio'],
                'valor_costo'  => (float)$r['valor_costo'],
                'valor_precio' => (float)$r['valor_precio'],
            ];
            $totUnidades += $stock;
            $totCosto    += (float)$r['valor_costo'];
            $totPrecio   += (float)$r['valor_precio'];
            if ($stock > $maxStock) $maxStock = $stock;
        }

        // Barra proporcional al stock máximo (para escaneo visual).
        foreach ($filas as &$f) {
            $f['stock_pct'] = $maxStock > 0 ? round($f['stock'] / $maxStock * 100, 1) : 0;
        }
        unset($f);

        echo json_encode([
            'kpis' => [
                'articulos'    => count($filas),
                'unidades'     => $totUnidades,
                'valor_costo'  => $totCosto,
                'valor_precio' => $totPrecio,
            ],
            'filas' => $filas,
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

echo json_encode(['error' => 'Operación no válida']);
exit;
