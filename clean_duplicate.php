<?php
$files = glob(__DIR__ . '/views/*.php');
foreach ($files as $file) {
    if (strpos($file, 'comprobante_proyecto.php') !== false) {
        continue;
    }
    $content = file_get_contents($file);
    
    // Expresión regular que busca el segundo bloque de OneSignal (el que no tiene el OneSignalDeferred)
    // Coincide con la etiqueta literal: <!-- OneSignal Push --> ... </script> y la borra SOLO si no hay código JS dentro
    $content = preg_replace('/<!-- OneSignal Push -->[\s\r\n]*<script src="https:\/\/cdn\.onesignal\.com[^>]*><\/script>[\s\r\n]*(?=<meta|<link|<header)/i', '', $content);

    file_put_contents($file, $content);
    echo "Limpiado duplicado en: " . basename($file) . "\n";
}
