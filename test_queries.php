<?php
require_once __DIR__ . '/config/database.php';

echo "--- Proyectos Muestra ---\n";
$stmt = $pdo->query("SELECT id, codigo_pry, fecha_entrega_prometida, DATEDIFF(fecha_entrega_prometida, CURDATE()) as dias_dif, estado_global FROM proyectos LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n--- Tareas Muestra ---\n";
$stmt = $pdo->query("SELECT id, nombre_tarea, fecha_limite, DATEDIFF(fecha_limite, CURDATE()) as dias_dif, estado_tarea FROM producto_tareas LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
