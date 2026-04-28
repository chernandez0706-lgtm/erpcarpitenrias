<?php
require_once __DIR__ . '/config/database.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "¡Conexión exitosa a la base de datos!\n\nTablas encontradas:\n";
    foreach ($tables as $table) {
        echo "- " . $table . "\n";
    }
} catch (Exception $e) {
    echo "Error de conexión: " . $e->getMessage();
}
