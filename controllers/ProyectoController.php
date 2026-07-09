<?php
// controllers/ProyectoController.php

// 1. Configuraciones de seguridad para evitar fallos de CORS o Sesin
ini_set('display_errors', 0);
error_reporting(0);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(0, '/', '.metalmaderahome.co'); 
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/authz.php';

$app_secret = $_ENV['APP_SECRET'] ?? hash('sha256', ($pass ?? '') . ($db ?? ''));

$action    = isset($_GET['op'])    ? $_GET['op']           : 'listar';
$token_req = isset($_GET['token']) ? $_GET['token']        : '';
$id_req    = isset($_GET['id'])    ? intval($_GET['id'])   : 0;

$es_acceso_publico_valido = (
    $action == 'obtener_comprobante' &&
    $id_req > 0 &&
    !empty($token_req) &&
    hash_equals(hash_hmac('sha256', (string)$id_req, $app_secret), $token_req)
);

if (!isset($_SESSION['usuario_id']) && !$es_acceso_publico_valido) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    $csrf_recibido = $_POST['csrf_token'] ?? '';
    if (empty($csrf_recibido) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf_recibido)) {
        http_response_code(403);
        echo json_encode(['error' => 'Token CSRF inválido']);
        exit;
    }
}

header('Content-Type: application/json');
$canViewProjectCosts = can('proyectos.costs.view');

// ---------------------------------------------------------
// ELIMINAR PROYECTO
// ---------------------------------------------------------
if ($action == 'eliminar' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_permission('proyectos.delete', 'json');

    $id = intval($_POST['proyecto_id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Proyecto no válido.']);
        exit;
    }
    try {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE pt FROM producto_tareas pt INNER JOIN proyecto_productos pp ON pt.producto_id = pp.id WHERE pp.proyecto_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM proyecto_productos WHERE proyecto_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM proyecto_abonos WHERE proyecto_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM proyectos WHERE id = ?")->execute([$id]);
        $pdo->commit();
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ---------------------------------------------------------
// A. CARGAR DATOS PARA EL FORMULARIO
// ---------------------------------------------------------
if ($action == 'datos_formulario') {
    require_permission('proyectos.view', 'json');
    try {
        // Traer Clientes
        $stmtC = $pdo->query("SELECT id, nombre_completo, nombre_empresa, es_interno FROM clientes ORDER BY nombre_completo ASC");
        $clientes = $stmtC->fetchAll(PDO::FETCH_ASSOC);

        // Traer Catálogo
        $sqlArticulos = $canViewProjectCosts
            ? "SELECT id, nombre, precio_sugerido, costo, stock_actual, maneja_inventario FROM articulos_catalogo ORDER BY nombre ASC"
            : "SELECT id, nombre, precio_sugerido, 0 AS costo, stock_actual, maneja_inventario FROM articulos_catalogo ORDER BY nombre ASC";
        $stmtA = $pdo->query($sqlArticulos);
        $articulos = $stmtA->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['clientes' => $clientes, 'articulos' => $articulos]);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ---------------------------------------------------------
// B. CREAR CLIENTE R09PIDO (Desde el popup)
// ---------------------------------------------------------
if ($action == 'guardar_cliente_rapido' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_permission('clientes.create', 'json');
    try {
        $nombre = trim($_POST['nombre']);
        $doc = trim($_POST['documento']);
        $ciudad = trim($_POST['ciudad']);

        // Insertar. (Tipo doc por defecto "CC")
        $stmt = $pdo->prepare("INSERT INTO clientes (tipo_documento, numero_documento, nombre_completo, ciudad) VALUES ('CC', ?, ?, ?)");
        $stmt->execute([$doc, $nombre, $ciudad]);
        $id = $pdo->lastInsertId();

        echo json_encode(['status' => 'success', 'id' => $id, 'nombre' => $nombre]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: El documento ya existe o faltan datos.']);
    }
    exit;
}

// 1. LISTAR PROYECTOS (Para la pantalla principal)
if ($action == 'listar') {
    require_permission('proyectos.view', 'json');
    try {
        $sql = "SELECT p.*, c.nombre_completo as nombre_cliente, c.nombre_empresa,
                (SELECT SUM(monto) FROM proyecto_abonos WHERE proyecto_id = p.id) as total_abonado
                FROM proyectos p JOIN clientes c ON p.cliente_id = c.id ORDER BY p.id DESC";
        $stmt = $pdo->query($sql);
        $proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($proyectos as &$p) {
            $p['saldo_pendiente'] = $p['valor_total_venta'] - ($p['total_abonado'] ?? 0);
            
            // Calcular progreso (%)
            $stmtT = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN estado_tarea = 'Terminado' THEN 1 ELSE 0 END) as completadas FROM producto_tareas pt JOIN proyecto_productos pp ON pt.producto_id = pp.id WHERE pp.proyecto_id = ?");
            $stmtT->execute([$p['id']]);
            $tareas = $stmtT->fetch();
            $p['progreso'] = ($tareas['total'] > 0) ? round(($tareas['completadas'] / $tareas['total']) * 100) : 0;
        }
        echo json_encode($proyectos);
    } catch (Exception $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

// 3. OBTENER DETALLE COMPLETO (Para Editar y para el Slide-over)
if ($action == 'obtener_detalle') {
    require_permission('proyectos.view', 'json');
    $id = $_GET['id'];
    try {
        // Traer Proyecto
        $stmt = $pdo->prepare("SELECT p.*, c.nombre_completo, c.nombre_empresa FROM proyectos p JOIN clientes c ON p.cliente_id = c.id WHERE p.id = ?");
        $stmt->execute([$id]);
        $proyecto = $stmt->fetch(PDO::FETCH_ASSOC);

        // Traer Abonos
        $stmtAbonos = $pdo->prepare("SELECT * FROM proyecto_abonos WHERE proyecto_id = ?");
        $stmtAbonos->execute([$id]);
        $proyecto['abonos'] = $stmtAbonos->fetchAll(PDO::FETCH_ASSOC);

        // Traer Productos
        $stmtD = $pdo->prepare("SELECT * FROM proyecto_productos WHERE proyecto_id = ?");
        $stmtD->execute([$id]);
        $proyecto['detalles'] = $stmtD->fetchAll(PDO::FETCH_ASSOC);

        // Traer Tareas por Producto (Con nombre de proveedor)
        foreach ($proyecto['detalles'] as &$detalle) {
            $detalle['imagenes'] = !empty($detalle['imagenes']) ? json_decode($detalle['imagenes'], true) : [];
            if (!$canViewProjectCosts) {
                $detalle['costo_unitario'] = 0;
            }
            
            $stmtT = $pdo->prepare("SELECT t.*, pr.nombre as nombre_proveedor FROM producto_tareas t JOIN proveedores pr ON t.proveedor_id = pr.id WHERE t.producto_id = ?");
            $stmtT->execute([$detalle['id']]);
            $detalle['tareas'] = $stmtT->fetchAll(PDO::FETCH_ASSOC);
            if (!$canViewProjectCosts) {
                foreach ($detalle['tareas'] as &$tarea) {
                    $tarea['costo_fabricacion'] = 0;
                }
                unset($tarea);
            }
        }

        $proyecto['public_token'] = hash_hmac('sha256', (string)$id, $app_secret);
        echo json_encode($proyecto);
    } catch (Exception $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}


// ---------------------------------------------------------
// D. DATOS DEL COMPROBANTE DE PAGO (JSON)
// ---------------------------------------------------------
if ($action == 'obtener_comprobante') {
    $id = intval($_GET['id'] ?? 0);

    try {
        if ($id <= 0) {
            throw new Exception('Proyecto no válido');
        }

        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                p.codigo_pry,
                p.fecha_entrega_prometida,
                p.valor_total_venta,
                p.created_at,
                c.id AS cliente_id,
                c.nombre_completo,
                c.nombre_empresa,
                c.numero_documento,
                c.tipo_documento,
                c.telefono,
                c.email,
                c.ciudad,
                c.direccion
            FROM proyectos p
            INNER JOIN clientes c ON c.id = p.cliente_id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $proyecto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$proyecto) {
            throw new Exception('Proyecto no encontrado');
        }

        $stmtProd = $pdo->prepare("
            SELECT
                id,
                nombre_producto,
                observaciones_producto,
                cantidad,
                precio_unitario,
                imagenes
            FROM proyecto_productos
            WHERE proyecto_id = ?
            ORDER BY id ASC
        ");
        $stmtProd->execute([$id]);
        $productos = $stmtProd->fetchAll(PDO::FETCH_ASSOC);

        $stmtAbonos = $pdo->prepare("
            SELECT id, fecha, medio_pago, monto
            FROM proyecto_abonos
            WHERE proyecto_id = ?
            ORDER BY fecha ASC, id ASC
        ");
        $stmtAbonos->execute([$id]);
        $abonos = $stmtAbonos->fetchAll(PDO::FETCH_ASSOC);

        $totalAbonado = 0;
        foreach ($abonos as &$abono) {
            $abono['monto'] = (float)($abono['monto'] ?? 0);
            $totalAbonado += $abono['monto'];
        }
        unset($abono);

        $totalProyecto = (float)($proyecto['valor_total_venta'] ?? 0);
        $saldoPendiente = $totalProyecto - $totalAbonado;

        foreach ($productos as &$producto) {
            $producto['cantidad'] = (float)($producto['cantidad'] ?? 0);
            $producto['precio_unitario'] = (float)($producto['precio_unitario'] ?? 0);
            $producto['subtotal'] = $producto['cantidad'] * $producto['precio_unitario'];
            $producto['imagenes'] = !empty($producto['imagenes']) ? json_decode($producto['imagenes'], true) : [];
        }
        unset($producto);

        $empresa = [
            'nombre' => 'MetalMadera Home',
            'nit' => '123456789-0',
            'direccion' => 'Calle 56#30-110 Conucos',
            'telefono' => '3194676909',
            'email' => 'metalmaderahome@gmail.com',
            'logo' => 'image/logo.jpeg'
        ];

        echo json_encode([
            'status' => 'success',
            'empresa' => $empresa,
            'proyecto' => $proyecto,
            'productos' => $productos,
            'abonos' => $abonos,
            'resumen' => [
                'total_proyecto' => $totalProyecto,
                'total_abonado' => $totalAbonado,
                'saldo_pendiente' => $saldoPendiente,
                'fecha_comprobante' => date('Y-m-d')
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// ---------------------------------------------------------
// C. GUARDAR VENTA COMPLETA (Proyecto, Productos, Tareas, Abonos)
// ---------------------------------------------------------
if ($action == 'guardar_completo' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $data = json_decode($_POST['data'], true);
        $proyecto_id = $data['id'] ?? null;
        require_permission($proyecto_id ? 'proyectos.edit' : 'proyectos.create', 'json');

        $esInterno = es_cliente_interno($data['cliente_id'] ?? null);

        if ($esInterno) {
            foreach ($data['detalles'] as $d) {
                if (empty($d['articulo_id'])) {
                    throw new Exception('Los proyectos del cliente interno requieren seleccionar un artículo de catálogo para cada producto (no se permite "A medida").');
                }
            }
        }

        // Empezamos la transaccin: Si algo falla, no se guarda nada
        $pdo->beginTransaction();

        $costosProductosExistentes = [];
        $costosTareasExistentes = [];

        if (!$canViewProjectCosts && $proyecto_id) {
            $stmtCostosProd = $pdo->prepare("SELECT id, nombre_producto, cantidad, precio_unitario, costo_unitario FROM proyecto_productos WHERE proyecto_id = ?");
            $stmtCostosProd->execute([$proyecto_id]);
            foreach ($stmtCostosProd->fetchAll(PDO::FETCH_ASSOC) as $prodExistente) {
                $productoKey = strtolower(trim($prodExistente['nombre_producto'])) . '|' . (float)$prodExistente['cantidad'] . '|' . (float)$prodExistente['precio_unitario'];
                $costosProductosExistentes[$productoKey] = (float)$prodExistente['costo_unitario'];

                $stmtCostosTareas = $pdo->prepare("SELECT proveedor_id, nombre_tarea, fecha_limite, estado_tarea, costo_fabricacion FROM producto_tareas WHERE producto_id = ?");
                $stmtCostosTareas->execute([$prodExistente['id']]);
                foreach ($stmtCostosTareas->fetchAll(PDO::FETCH_ASSOC) as $tareaExistente) {
                    $tareaKey = $productoKey . '|' . (int)$tareaExistente['proveedor_id'] . '|' . strtolower(trim($tareaExistente['nombre_tarea'])) . '|' . $tareaExistente['fecha_limite'] . '|' . $tareaExistente['estado_tarea'];
                    $costosTareasExistentes[$tareaKey] = (float)$tareaExistente['costo_fabricacion'];
                }
            }
        }

        // Fecha límite ORIGINAL de cada tarea: se preserva entre guardados aunque se
        // reprograme fecha_limite, para poder calcular cuántos días se corrió la promesa.
        // Se emparejan por producto+proveedor+nombre de tarea (sin fecha/estado, que sí cambian).
        $fechasOriginalesExistentes = [];
        if ($proyecto_id) {
            $stmtProdParaFechas = $pdo->prepare("SELECT id, nombre_producto, cantidad, precio_unitario FROM proyecto_productos WHERE proyecto_id = ?");
            $stmtProdParaFechas->execute([$proyecto_id]);
            foreach ($stmtProdParaFechas->fetchAll(PDO::FETCH_ASSOC) as $prodExistente) {
                $productoKeyFecha = strtolower(trim($prodExistente['nombre_producto'])) . '|' . (float)$prodExistente['cantidad'] . '|' . (float)$prodExistente['precio_unitario'];

                $stmtFechasTareas = $pdo->prepare("SELECT proveedor_id, nombre_tarea, fecha_limite, fecha_limite_original FROM producto_tareas WHERE producto_id = ?");
                $stmtFechasTareas->execute([$prodExistente['id']]);
                foreach ($stmtFechasTareas->fetchAll(PDO::FETCH_ASSOC) as $tareaExistente) {
                    $fechaKey = $productoKeyFecha . '|' . (int)$tareaExistente['proveedor_id'] . '|' . strtolower(trim($tareaExistente['nombre_tarea']));
                    $fechasOriginalesExistentes[$fechaKey] = $tareaExistente['fecha_limite_original'] ?: $tareaExistente['fecha_limite'];
                }
            }
        }

        $total_productos = count($data['detalles']);
        $productos_terminados = 0;
        $hay_en_produccion = false;

        foreach ($data['detalles'] as $d) {
            // Un artículo de catálogo no requiere fabricación: cuenta como terminado por defecto.
            // Excepción: en proyectos del cliente interno, el catálogo SÍ se fabrica y se
            // controla por el estado real de sus tareas (no se da por hecho).
            if (!empty($d['articulo_id']) && !$esInterno) {
                $productos_terminados++;
                continue;
            }

            // Los productos a medida siguen dependiendo del estado de sus tareas válidas.
            $tareas_validas = [];
            foreach ($d['tareas'] ?? [] as $t) {
                if (!empty($t['proveedor_id'])) $tareas_validas[] = $t;
            }

            if (empty($tareas_validas)) continue;

            $todas_terminadas = true;

            foreach ($tareas_validas as $t) {
                $estado = trim($t['estado'] ?? '');
                if ($estado !== 'Terminado') $todas_terminadas = false;
                if ($estado === 'En Produccion') $hay_en_produccion = true;
            }

            if ($todas_terminadas) $productos_terminados++;
        }

        $estado_g = 'POR INICIAR';

        if ($total_productos > 0) {
            if ($productos_terminados === $total_productos) {
                $estado_g = 'TERMINADO';
            } elseif ($hay_en_produccion || $productos_terminados > 0) {
                $estado_g = 'EN PRODUCCION';
            }
        }

       // 2. Guardar Proyecto (Maestro)
        // Los proyectos del cliente interno no generan venta: se fuerza a 0 sin confiar en el cliente.
        $valorVenta = $esInterno ? 0 : ($data['valor_total_venta'] ?? 0);

        if ($proyecto_id) {
    // Actualizar proyecto maestro
    $stmt = $pdo->prepare("
        UPDATE proyectos
        SET cliente_id = ?, valor_total_venta = ?, estado_global = ?, fecha_entrega_prometida = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $data['cliente_id'],
        $valorVenta,
        $estado_g,
        $data['fecha_entrega'],
        $proyecto_id
    ]);

    // Borrar primero tareas hijas
    $stmtDeleteTareas = $pdo->prepare("
        DELETE pt
        FROM producto_tareas pt
        INNER JOIN proyecto_productos pp ON pt.producto_id = pp.id
        WHERE pp.proyecto_id = ?
    ");
    $stmtDeleteTareas->execute([$proyecto_id]);

    // Luego productos y abonos
    $pdo->prepare("DELETE FROM proyecto_productos WHERE proyecto_id = ?")->execute([$proyecto_id]);
    $pdo->prepare("DELETE FROM proyecto_abonos WHERE proyecto_id = ?")->execute([$proyecto_id]);
} else {
    // Crear nuevo
    $stmt = $pdo->prepare("
        INSERT INTO proyectos (cliente_id, valor_total_venta, estado_global, fecha_entrega_prometida)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['cliente_id'],
        $valorVenta,
        $estado_g,
        $data['fecha_entrega']
    ]);
    $proyecto_id = $pdo->lastInsertId();

    $codigo = 'PRY-' . (1000 + $proyecto_id);
    $pdo->prepare("UPDATE proyectos SET codigo_pry = ? WHERE id = ?")->execute([$codigo, $proyecto_id]);
}

        // 3. Guardar Productos y sus Tareas
        foreach ($data['detalles'] as $prod) {
            $art_id = !empty($prod['articulo_id']) ? $prod['articulo_id'] : null;
            $sub = $prod['cantidad'] * $prod['precio'];
            $costoUnitario = $prod['costo'] ?? 0;

            $productoKeyFecha = strtolower(trim($prod['nombre'] ?? '')) . '|' . (float)$prod['cantidad'] . '|' . (float)$prod['precio'];

            if (!$canViewProjectCosts) {
                $productoKey = $productoKeyFecha;
                $costoUnitario = $costosProductosExistentes[$productoKey] ?? 0;
                if ($art_id) {
                    $stmtCosto = $pdo->prepare("SELECT costo FROM articulos_catalogo WHERE id = ?");
                    $stmtCosto->execute([$art_id]);
                    $costoUnitario = (float)($stmtCosto->fetchColumn() ?: 0);
                }
            }

            $stmtProd = $pdo->prepare("
    INSERT INTO proyecto_productos 
    (proyecto_id, articulo_id, nombre_producto, observaciones_producto, cantidad, precio_unitario, costo_unitario, fecha_entrega, imagenes) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$img_json = !empty($prod['imagenes']) && is_array($prod['imagenes']) ? json_encode($prod['imagenes']) : null;

$stmtProd->execute([
    $proyecto_id,
    $art_id,
    $prod['nombre'],
    $prod['observaciones'] ?? null,
    $prod['cantidad'],
    $prod['precio'],
    $costoUnitario,
    $data['fecha_entrega'],
    $img_json
]);
            $producto_bd_id = $pdo->lastInsertId();

            $tareasValidasProd = [];
            foreach ($prod['tareas'] as $t) {
                // Si el proveedor viene vaco (no seleccion), lo saltamos
                if (empty($t['proveedor_id'])) continue;

                if ($canViewProjectCosts) {
                    $costoTarea = $t['costo'] ?? 0;
                } else {
                    $tareaKey = $productoKey . '|' . (int)$t['proveedor_id'] . '|' . strtolower(trim($t['nombre'] ?? '')) . '|' . ($t['fecha'] ?? '') . '|' . ($t['estado'] ?? '');
                    $costoTarea = $costosTareasExistentes[$tareaKey] ?? 0;
                }

                $fechaKey = $productoKeyFecha . '|' . (int)$t['proveedor_id'] . '|' . strtolower(trim($t['nombre'] ?? ''));
                $fechaLimiteOriginal = $fechasOriginalesExistentes[$fechaKey] ?? $t['fecha'];

                $stmtT = $pdo->prepare("INSERT INTO producto_tareas (producto_id, proveedor_id, nombre_tarea, costo_fabricacion, fecha_limite, fecha_limite_original, estado_tarea) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmtT->execute([$producto_bd_id, $t['proveedor_id'], $t['nombre'], $costoTarea, $t['fecha'], $fechaLimiteOriginal, $t['estado']]);
                $tareasValidasProd[] = $t;
            }

            // Proyectos del cliente interno: al completar todas las tareas de un producto de
            // catálogo, se acredita el inventario una única vez (idempotente vía uniq_credito).
            if ($esInterno && $art_id && !empty($tareasValidasProd)) {
                $todasTerminadasProd = true;
                $fingerprintPartes = [];
                foreach ($tareasValidasProd as $t) {
                    if (trim($t['estado'] ?? '') !== 'Terminado') {
                        $todasTerminadasProd = false;
                    }
                    $fingerprintPartes[] = $t['proveedor_id'] . '|' . strtolower(trim($t['nombre'] ?? '')) . '|' . ($t['fecha'] ?? '');
                }

                if ($todasTerminadasProd) {
                    sort($fingerprintPartes);
                    $fingerprint = hash('sha256', implode(',', $fingerprintPartes));

                    try {
                        $stmtCredito = $pdo->prepare("INSERT INTO inventario_movimientos (proyecto_id, articulo_id, cantidad, tareas_fingerprint) VALUES (?, ?, ?, ?)");
                        $stmtCredito->execute([$proyecto_id, $art_id, $prod['cantidad'], $fingerprint]);

                        $pdo->prepare("UPDATE articulos_catalogo SET stock_actual = stock_actual + ? WHERE id = ?")
                            ->execute([$prod['cantidad'], $art_id]);
                    } catch (PDOException $e) {
                        if ((int)$e->getCode() !== 23000) {
                            throw $e;
                        }
                        // Ya se había acreditado este mismo producto/tareas antes (uniq_credito) — no duplicar.
                    }
                }
            }
        }

        // 4. Guardar Abonos (los proyectos del cliente interno no generan ingresos)
        if (!$esInterno && !empty($data['abonos'])) {
            $stmtA = $pdo->prepare("INSERT INTO proyecto_abonos (proyecto_id, monto, fecha, medio_pago) VALUES (?, ?, ?, ?)");
            foreach ($data['abonos'] as $abono) {
                if ($abono['monto'] > 0) { // Solo si hay plata
                    $stmtA->execute([$proyecto_id, $abono['monto'], $abono['fecha'], $abono['metodo']]);
                }
            }
        }

        $pdo->commit(); // Confirmar guardado
        
        $public_token = hash_hmac('sha256', (string)$proyecto_id, $app_secret);
        echo json_encode(['status' => 'success', 'proyecto_id' => $proyecto_id, 'public_token' => $public_token]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack(); // Deshacer cambios si hay error
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ---------------------------------------------------------
// D. SUBIR IMÁGENES TEMPORALES
// ---------------------------------------------------------
if ($action == 'subir_imagenes_temp' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!can('proyectos.create') && !can('proyectos.edit')) { deny_json(); }
    try {
        $urls = [];
        $dir = __DIR__ . '/../uploads/proyectos/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $mimes_permitidos       = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!empty($_FILES['imagenes'])) {
            $total = count($_FILES['imagenes']['name']);
            for ($i = 0; $i < $total; $i++) {
                if ($_FILES['imagenes']['error'][$i] !== UPLOAD_ERR_OK) continue;

                $ext = strtolower(pathinfo($_FILES['imagenes']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, $extensiones_permitidas)) continue;

                $imageInfo = @getimagesize($_FILES['imagenes']['tmp_name'][$i]);
                if ($imageInfo === false) continue;
                if (!in_array($imageInfo['mime'], $mimes_permitidos)) continue;

                $filename = bin2hex(random_bytes(16)) . '.' . $ext;
                $target   = $dir . $filename;
                if (move_uploaded_file($_FILES['imagenes']['tmp_name'][$i], $target)) {
                    $urls[] = 'uploads/proyectos/' . $filename;
                }
            }
        }
        echo json_encode(['status' => 'success', 'urls' => $urls]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error al subir imágenes.']);
    }
    exit;
}

?>
