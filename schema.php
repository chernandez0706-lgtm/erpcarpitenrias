<?php
require_once __DIR__ . '/config/database.php';
try {
    $stmt = $pdo->query("DESCRIBE articulos_catalogo");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Columnas de articulos_catalogo:\n";
    foreach ($columns as $col) {
        echo $col['Field'] . " - " . $col['Type'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
