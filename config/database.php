<?php
// config/database.php
if (session_status() === PHP_SESSION_NONE) {
    // Configurar la cookie para que sea válida en todo el subdominio
    session_set_cookie_params(0, '/', '.metalmaderahome.co');
    session_start();
}

// Función sencilla para cargar variables del .env
function cargarEnv($ruta) {
    if (!file_exists($ruta)) return;
    $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lineas as $linea) {
        if (strpos(trim($linea), '#') === 0) continue;
        list($llave, $valor) = explode('=', $linea, 2);
        $_ENV[trim($llave)] = trim($valor);
    }
}

// Intentar cargar el .env
cargarEnv(__DIR__ . '/../.env');

$host    = $_ENV['DB_HOST']    ?? null;
$db      = $_ENV['DB_NAME']    ?? null;
$user    = $_ENV['DB_USER']    ?? null;
$pass    = $_ENV['DB_PASS']    ?? null;
$charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';

if (!$host || !$db || !$user || !$pass) {
    http_response_code(500);
    die(json_encode(['error' => 'Error de configuración del servidor.']));
}

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int) $e->getCode());
}
?>