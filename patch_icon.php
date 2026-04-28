<?php
$viewsDir = __DIR__ . '/views';
$files = glob($viewsDir . '/*.php');

foreach ($files as $file) {
    if (strpos($file, 'comprobante_proyecto.php') !== false) {
        continue;
    }
    echo "Patching icon for " . basename($file) . "...\n";
    $content = file_get_contents($file);
    
    // Remplazar el favicon e iconos apple si existen
    $content = preg_replace('/<link rel="icon" href="[^"]*">/i', '<link rel="icon" href="image/logo.jpeg">', $content);
    $content = preg_replace('/<link rel="apple-touch-icon" href="[^"]*">/i', '<link rel="apple-touch-icon" href="image/logo.jpeg">', $content);
    
    // Si no tenian favicon, se les podria agregar, pero vamos a asumir que ya tenian.
    // Opcionalmente podemos verificar si no esta y agregarlo antes del </head>
    if (strpos($content, 'rel="icon"') === false && strpos($content, '</head>') !== false) {
        $content = str_replace('</head>', '    <link rel="icon" href="image/logo.jpeg">' . "\n" . '    <link rel="apple-touch-icon" href="image/logo.jpeg">' . "\n</head>", $content);
    }
    
    file_put_contents($file, $content);
}
echo "Done.\n";
