<?php
$files = glob(__DIR__ . '/views/*.php');

$cleanCode = <<<HTML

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
    $content = file_get_contents($file);
    
    // Primero borramos todas las menciones a OneSignal manualmente
    $lines = explode("\n", $content);
    $outLines = [];
    $skip = false;
    
    // We will do string replacement for the most obvious blocks instead of Regex to be safe
    // 1. Borrar todas las etiquetas solitarias
    $content = preg_replace('/<!-- OneSignal Push -->/i', '', $content);
    $content = preg_replace('/<script src="https:\/\/cdn\.onesignal\.com[^>]*><\/script>/i', '', $content);
    
    // 2. Borrar bloque OneSignalDeferred
    $content = preg_replace('/<script>\s*window\.OneSignalDeferred[^<]*<\/script>/is', '', $content);

    // 3. Volver a inyectar limpio en el Head
    $content = preg_replace('/(<head[^>]*>)/i', '$1' . $cleanCode, $content);

    // Guardar
    file_put_contents($file, $content);
    echo "Purgando duplicados en: " . basename($file) . "\n";
}
