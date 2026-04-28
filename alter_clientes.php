<?php
require_once __DIR__ . '/config/database.php';
try {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN direccion VARCHAR(255) NULL AFTER ciudad");
    echo "Agregada columna direccion a clientes.\n";
} catch (Exception $e) {
    echo "Error o ya existe: " . $e->getMessage() . "\n";
}
try {
    $stmt = $pdo->query("DESCRIBE clientes");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
