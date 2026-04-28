<?php
require_once __DIR__ . '/config/database.php';
try {
    $pdo->exec("ALTER TABLE proyecto_productos ADD COLUMN imagenes TEXT NULL");
    echo "Column added successfully\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "Column already exists\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
