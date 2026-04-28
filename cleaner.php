<?php
$viewsDir = __DIR__ . '/views';
$files = glob($viewsDir . '/*.php');

foreach ($files as $file) {
    if (strpos($file, 'comprobante_proyecto.php') !== false) continue;
    $content = file_get_contents($file);
    // Eliminamos TODO bloque script que menee OneSignal
    $content = preg_replace('/<script[^>]*>.*?OneSignal.*?<\/script>/is', '', $content);
    // Limpiamos la meta etiqueta suelta
    $content = preg_replace('/<meta name="mobile-web-app-capable" content="yes">/is', '', $content);
    
    file_put_contents($file, $content);
    echo "Limpio: " . basename($file) . "\n";
}
