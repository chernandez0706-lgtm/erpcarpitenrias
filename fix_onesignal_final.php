<?php
$files = glob(__DIR__ . '/views/*.php');
foreach ($files as $file) {
    if (strpos($file, 'comprobante_proyecto.php') !== false) continue;
    $content = file_get_contents($file);
    
    // Purge ANY script tag that contains "OneSignal" in its body or attributes
    $content = preg_replace('/<script\b[^>]*src="[^"]*onesignal[^"]*"[^>]*><\/script>/i', '', $content);
    $content = preg_replace('/<script\b[^>]*>([\s\S]*?OneSignal[\s\S]*?)<\/script>/i', '', $content);
    
    // Purge the comment tag
    $content = preg_replace('/<!-- OneSignal Push -->/i', '', $content);
    
    // Define the single, clean injection block
    $oneSignalCode = "\n    <!-- OneSignal Push -->\n    <script src=\"https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js\" defer></script>\n    <script>\n      window.OneSignalDeferred = window.OneSignalDeferred || [];\n      OneSignalDeferred.push(async function(OneSignal) {\n        await OneSignal.init({\n          appId: \"c1a4e710-2fcd-4aeb-9719-a1d348ccdd33\",\n          notifyButton: {\n            enable: true,\n            text: {\n                'tip.state.unsubscribed': 'Suscribirse a alertas',\n                'tip.state.subscribed': 'Estás suscrito a alertas',\n                'tip.state.blocked': 'Has bloqueado las alertas'\n            }\n          }\n        });\n        OneSignal.Slidedown.promptPush();\n      });\n    </script>";
    
    // Inject at the beginning of <head>
    $content = preg_replace('/(<head[^>]*>)/i', '$1' . $oneSignalCode, $content);
    
    file_put_contents($file, $content);
    echo "Fixed: " . basename($file) . "\n";
}
