<?php
require_once __DIR__ . '/config/database.php';

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'producto_tareas' AND COLUMN_NAME = 'fecha_limite_original'");
    $stmt->execute();

    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE producto_tareas ADD COLUMN fecha_limite_original DATE NULL AFTER fecha_limite");
        echo "Agregada columna fecha_limite_original a producto_tareas.\n";

        // Backfill: para las tareas existentes no conocemos la fecha original real,
        // así que la fecha_limite actual queda como línea base (0 días de atraso hasta el próximo cambio).
        $filas = $pdo->exec("UPDATE producto_tareas SET fecha_limite_original = fecha_limite WHERE fecha_limite_original IS NULL");
        echo "Backfill aplicado a $filas tarea(s) existentes.\n";
    } else {
        echo "La columna fecha_limite_original ya existe en producto_tareas.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

try {
    $stmt = $pdo->query("DESCRIBE producto_tareas");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
