<?php
require_once __DIR__ . '/config/database.php';
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS proveedor_deudas_externas (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            proveedor_id INT            NOT NULL,
            concepto     VARCHAR(255)   NOT NULL,
            monto        DECIMAL(12,2)  NOT NULL,
            fecha        DATE           NOT NULL,
            usuario_id   INT            NULL,
            created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "Tabla proveedor_deudas_externas creada (o ya existía).\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
