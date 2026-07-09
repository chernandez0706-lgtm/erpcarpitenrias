<?php
require_once __DIR__ . '/config/database.php';

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'es_interno'");
    $stmt->execute();

    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE clientes ADD COLUMN es_interno TINYINT(1) NOT NULL DEFAULT 0 AFTER email");
        echo "Agregada columna es_interno a clientes.\n";
    } else {
        echo "La columna es_interno ya existe en clientes.\n";
    }
} catch (Exception $e) {
    echo "Error (es_interno): " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS inventario_movimientos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            proyecto_id INT NOT NULL,
            articulo_id INT NOT NULL,
            cantidad INT NOT NULL,
            tareas_fingerprint VARCHAR(64) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_credito (proyecto_id, articulo_id, tareas_fingerprint),
            KEY idx_articulo (articulo_id)
        )
    ");
    echo "Tabla inventario_movimientos verificada/creada.\n";
} catch (Exception $e) {
    echo "Error (inventario_movimientos): " . $e->getMessage() . "\n";
}

try {
    $stmt = $pdo->prepare("SELECT id FROM clientes WHERE es_interno = 1 LIMIT 1");
    $stmt->execute();
    $existente = $stmt->fetchColumn();

    if ($existente) {
        echo "El cliente interno ya existe (id=$existente).\n";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO clientes (tipo_documento, numero_documento, nombre_completo, nombre_empresa, ciudad, es_interno)
            VALUES ('NIT', 'INTERNO-000', 'Stock Interno', 'Producción para Catálogo', 'N/A', 1)
        ");
        $stmt->execute();
        echo "Cliente interno creado (id=" . $pdo->lastInsertId() . ").\n";
    }
} catch (Exception $e) {
    echo "Error (seed cliente interno): " . $e->getMessage() . "\n";
}

try {
    $stmt = $pdo->query("DESCRIBE clientes");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
