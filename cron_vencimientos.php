<?php
// cron_vencimientos.php
// Este script debe ser ejecutado por un Cronjob diariamente (ej: 8:00 AM)

require_once __DIR__ . '/config/database.php';

$appId = "c1a4e710-2fcd-4aeb-9719-a1d348ccdd33";
$apiKey = "os_v2_app_ygsooebpzvfoxfyzuhjurtg5gnxtip3zmsteok4p6nkfxhpljwmpc2z2j3uziwiopj5pgrqnx6u5pbjm5r6xpr25i4qgams3ofbx5ui";
$logFile = __DIR__ . '/cron_log.txt';

function writeLog($msg) {
    global $logFile;
    $timestamp = date("Y-m-d H:i:s");
    $line = "[$timestamp] $msg\n";
    echo $line; // Imprime en consola (o panel del hosting)
    file_put_contents($logFile, $line, FILE_APPEND); // Guarda en el archivo de texto invisible
}

function sendOneSignalNotification($title, $message, $appId, $apiKey) {
    if(empty($message)) return false;
    
    $content = [
        "en" => $message,
        "es" => $message
    ];
    $heading = [
        "en" => $title,
        "es" => $title
    ];

    $fields = [
        'app_id' => $appId,
        'included_segments' => ['Total Subscriptions', 'Subscribed Users', 'Active Users'],
        'contents' => $content,
        'headings' => $heading,
        'name' => 'Alerta Vencimiento Automatica'
    ];

    $fields = json_encode($fields);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json; charset=utf-8',
        'Authorization: Basic ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);

    return $response;
}

try {
    writeLog("--- Iniciando chequeo automatico de vencimientos (7 dias) ---");
    
    // 1. Proyectos a vencer en exactamente 7 días
    $stmtP = $pdo->query("
        SELECT p.id, p.codigo_pry, p.fecha_entrega_prometida, c.nombre_completo 
        FROM proyectos p 
        JOIN clientes c ON p.cliente_id = c.id
        WHERE p.estado_global != 'TERMINADO' 
        AND p.fecha_entrega_prometida IS NOT NULL
        AND DATEDIFF(p.fecha_entrega_prometida, CURDATE()) IN (7, 3, 1, 0)
    ");
    $proyectos = $stmtP->fetchAll(PDO::FETCH_ASSOC);

    // 2. Tareas a vencer en exactamente 7 días
    $stmtT = $pdo->query("
        SELECT t.id, t.nombre_tarea, t.fecha_limite, pp.nombre_producto, pry.codigo_pry, c.nombre_completo
        FROM producto_tareas t
        JOIN proyecto_productos pp ON t.producto_id = pp.id
        JOIN proyectos pry ON pp.proyecto_id = pry.id
        JOIN clientes c ON pry.cliente_id = c.id
        WHERE t.estado_tarea != 'Terminado'
        AND t.fecha_limite IS NOT NULL
        AND DATEDIFF(t.fecha_limite, CURDATE()) IN (7, 3, 1, 0)
    ");
    $tareas = $stmtT->fetchAll(PDO::FETCH_ASSOC);

    echo "Encontrados " . count($proyectos) . " proyectos y " . count($tareas) . " tareas por vencer pronto.\n";

    $notificados = 0;

    foreach ($proyectos as $p) {
        $codigo = $p['codigo_pry'] ?: 'PRY-'.$p['id'];
        $title = "⏳ Vencimiento en próximos días: " . $codigo;
        $message = "El proyecto de " . $p['nombre_completo'] . " tiene fecha de entrega para el " . $p['fecha_entrega_prometida'] . ".";
        
        writeLog("Push Proyecto | Enviando alerta: $codigo");
        $res = sendOneSignalNotification($title, $message, $appId, $apiKey);
        writeLog("Push Proyecto | Respuesta API: $res");
        $notificados++;
    }

    foreach ($tareas as $t) {
        $title = "⚠️ Tarea por vencer pronto";
        $nombreProducto = $t['nombre_producto'] ?: 'Medida';
        $message = "La tarea '" . $t['nombre_tarea'] . "' (Ref: " . substr($nombreProducto,0,15) . "... - ". substr($t['nombre_completo'],0,15) .") tiene como límite el " . $t['fecha_limite'] . ".";
        
        writeLog("Push Tarea | Enviando alerta: " . $t['nombre_tarea']);
        $res = sendOneSignalNotification($title, $message, $appId, $apiKey);
        writeLog("Push Tarea | Respuesta API: $res");
        $notificados++;
    }

    writeLog("--- Proceso completado exitosamente. Total notificaciones disparadas: $notificados ---");

} catch (Exception $e) {
    writeLog("--- Error Critico en la ejecucion ---");
    writeLog($e->getMessage());
}
