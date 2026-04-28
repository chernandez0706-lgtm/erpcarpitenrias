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
    
    // Purga brutal usando explodes para limpiar cualquier rastro de OneSignal
    $lines = explode("\n", $content);
    $newLines = [];
    $skip = false;
    foreach($lines as $line) {
        if (strpos($line, '<!-- OneSignal Push -->') !== false || strpos($line, 'window.OneSignalDeferred') !== false || strpos($line, 'OneSignalSDK.page.js') !== false || strpos($line, 'OneSignal.init') !== false || strpos($line, 'OneSignal.Slidedown') !== false) {
            $skip = true;
            continue;
        }
        // Basic heuristic to end skip
        if ($skip) {
            if (strpos($line, '</script>') !== false) {
                // If it's a closing script tag, skip it but maybe stop skipping afterwards? No, OneSignal block has two scripts.
                // It's safer to just look for the end of the block...
                // But let's just make it simpler: remove all lines that match precisely the OneSignal injected bloc.
            }
        }
    }
    
    // Mejor strpos en loop string
    while (($pos = strpos($content, '<!-- OneSignal Push -->')) !== false) {
        // Encontrar el finde del bloque
        $endPos = strpos($content, '</script>', $pos);
        if ($endPos !== false) {
            // El bloque tiene DOS scripts. Asi que hallamos el SEGUNDO
            $endPos = strpos($content, '</script>', $endPos + 10);
            if ($endPos !== false) {
                $content = substr($content, 0, $pos) . substr($content, $endPos + 9);
            } else {
                break;
            }
        } else {
            break;
        }
    }
    
    // Reemplazar etiqueta vieja apple
    $content = str_replace('<meta name="apple-mobile-web-app-capable" content="yes">', '', $content);
    $content = str_replace('<meta name="mobile-web-app-capable" content="yes">', '', $content);
    // Agregar la correcta
    $content = preg_replace('/(<head[^>]*>)/i', '$1' . "\n    <meta name=\"mobile-web-app-capable\" content=\"yes\">", $content);

    // Inyectar fresco 
    $content = preg_replace('/(<head[^>]*>)/i', '$1' . $oneSignalCode, $content);
    
    file_put_contents($file, $content);
    echo "Patched successfully\n";
}
