<?php
require_once __DIR__ . '/config/database.php';
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'direccion'");
    $stmt->execute();

    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE clientes ADD COLUMN direccion VARCHAR(255) NULL AFTER ciudad");
        echo "Agregada columna direccion a clientes.\n";
    } else {
        echo "La columna direccion ya existe en clientes.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
try {
    $stmt = $pdo->query("DESCRIBE clientes");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
