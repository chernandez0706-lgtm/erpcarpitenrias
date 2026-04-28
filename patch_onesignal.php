<?php
$viewsDir = __DIR__ . '/views';
$files = glob($viewsDir . '/*.php');

$oneSignalCode = <<<HTML

    <!-- OneSignal Push -->
    <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
    <script>
      window.OneSignalDeferred = window.OneSignalDeferred || [];
      OneSignalDeferred.push(async function(OneSignal) {
        await OneSignal.init({
          appId: "c1a4e710-2fcd-4aeb-9719-a1d348ccdd33",
          notifyButton: {
            enable: true,
            text: {
                'tip.state.unsubscribed': 'Suscribirse a alertas',
                'tip.state.subscribed': 'Estás suscrito a alertas',
                'tip.state.blocked': 'Has bloqueado las alertas'
            }
          }
        });
        OneSignal.Slidedown.promptPush();
      });
    </script>
HTML;

foreach ($files as $file) {
    if (strpos($file, 'comprobante_proyecto.php') !== false) {
        continue;
    }
    echo "Patching " . basename($file) . "...\n";
    $content = file_get_contents($file);
    
    // Purga radical: Encontrar y borrar TODOS los bloques que contengan OneSignal
    // Vamos a buscar el patron de comentario y eliminarlo brutalmente
    $content = preg_replace('/<!-- OneSignal Push -->.*?<\/script>\s*<\/script>/is', '', $content);
    
    // Y limpiar si quedó algo suelto para OneSignalSDK
    $content = preg_replace('/<script src="https:\/\/cdn\.onesignal\.com.*?<\/script>\s*<\/script>/is', '', $content);
    // Y limpiar cualquier tag script que invoque a window.OneSignalDeferred
    $content = preg_replace('/<script>\s*window\.OneSignalDeferred.*?<\/script>/is', '', $content);

    // Reemplaza <meta name="apple-mobile-web-app-capable"... por <meta name="mobile-web-app-capable"
    $content = preg_replace('/<meta name="apple-mobile-web-app-capable" content="yes">/is', '<meta name="mobile-web-app-capable" content="yes">', $content);

    // Inyectar fresco de nuevo exactamente detras de <head>
    $content = preg_replace('/(<head[^>]*>)/i', '$1' . $oneSignalCode, $content);
    
    file_put_contents($file, $content);
    echo "Patched successfully\n";
}

// Ahora limpiamos sw.js
$swPath = __DIR__ . '/sw.js';
if (file_exists($swPath)) {
    $swContent = file_get_contents($swPath);
    if (strpos($swContent, 'OneSignalSDK.sw.js') === false) {
        $swContent = 'importScripts("https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js");' . "\n" . $swContent;
    }
    
    // Fix promise fetch issue
    if (strpos($swContent, 'e.respondWith(fetch(e.request));') !== false) {
        $swContent = str_replace(
            "e.respondWith(fetch(e.request));", 
            "e.respondWith(fetch(e.request).catch(() => new Response('Conexion sin internet', {status: 503})));", 
            $swContent
        );
    }
    file_put_contents($swPath, $swContent);
    echo "sw.js parcheado.\n";
}
