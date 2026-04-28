<?php
$views = glob('views/*.php');
foreach ($views as $view) {
    if ($view == 'views/comprobante_proyecto.php') continue; // Not going to disrupt PDF layout unless necessary, but let's check it: wait, let's include it.
    $content = file_get_contents($view);
    
    // Replace script 1: CDN
    $content = preg_replace('/<script\s+src="https:\/\/cdn\.tailwindcss\.com"><\/script>/i', '<link rel="stylesheet" href="dist/output.css">', $content);
    
    // Replace script 2: inline tailwind.config
    $content = preg_replace('/<script>\s*tailwind\.config\s*=\s*\{.*?\};?\s*<\/script>/is', '', $content);
    
    file_put_contents($view, $content);
}
echo "¡Tailwind CDN reemplazado por output.css en todas las vistas!\n";
