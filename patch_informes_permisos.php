<?php
require_once __DIR__ . '/config/database.php';

// Idempotente: registra los permisos del módulo de Informes.
// La clave tiene índice único, así que ON DUPLICATE KEY no duplica al re-ejecutar.
$permisos = [
    ['informes.view',              'informes', 'Ver módulo de informes'],
    ['informes.rentabilidad.view', 'informes', 'Ver informe de rentabilidad por trabajo'],
];

try {
    $stmt = $pdo->prepare("
        INSERT INTO permisos (clave, modulo, descripcion)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE modulo = VALUES(modulo), descripcion = VALUES(descripcion)
    ");
    foreach ($permisos as [$clave, $modulo, $descripcion]) {
        $stmt->execute([$clave, $modulo, $descripcion]);
        echo "Permiso registrado: {$clave}\n";
    }
    echo "Listo. Asigná estos permisos a los perfiles desde Configuración > Perfiles y permisos.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
