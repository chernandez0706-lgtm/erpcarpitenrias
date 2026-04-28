<?php
require_once __DIR__ . '/config/database.php';
try {
    $pdo->exec("ALTER TABLE articulos_catalogo ADD COLUMN costo DECIMAL(12,2) DEFAULT 0.00 AFTER precio_sugerido");
    echo "Agregada columna costo a articulos_catalogo.\n";
    
    // Check if proyecto_productos has costo_unitario, if not add it
    try {
        $pdo->exec("ALTER TABLE proyecto_productos ADD COLUMN costo_unitario DECIMAL(12,2) DEFAULT 0.00 AFTER precio_unitario");
        echo "Agregada columna costo_unitario a proyecto_productos.\n";
    } catch(Exception $e2) {
        echo "La columna costo_unitario ya existe (o ignorar): " . $e2->getMessage() . "\n";
    }

    $stmt2 = $pdo->query("DESCRIBE articulos_catalogo");
    print_r($stmt2->fetchAll(PDO::FETCH_COLUMN));
    
    $stmt3 = $pdo->query("DESCRIBE proyecto_productos");
    print_r($stmt3->fetchAll(PDO::FETCH_COLUMN));

} catch (Exception $e) {
    echo "Error general: " . $e->getMessage();
}
