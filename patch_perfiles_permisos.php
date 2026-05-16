<?php
require_once __DIR__ . '/config/database.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS perfiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL,
    modulo VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS perfil_permisos (
    perfil_id INT NOT NULL,
    permiso_id INT NOT NULL,
    PRIMARY KEY (perfil_id, permiso_id),
    CONSTRAINT fk_perfil_permisos_perfil FOREIGN KEY (perfil_id) REFERENCES perfiles(id) ON DELETE CASCADE,
    CONSTRAINT fk_perfil_permisos_permiso FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'perfil_id'");
$stmt->execute();
if ((int)$stmt->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE usuarios ADD COLUMN perfil_id INT NULL AFTER rol");
    $pdo->exec("ALTER TABLE usuarios ADD INDEX idx_usuarios_perfil_id (perfil_id)");
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'perfiles' AND COLUMN_NAME = 'descripcion'");
$stmt->execute();
if ((int)$stmt->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE perfiles ADD COLUMN descripcion VARCHAR(255) NULL AFTER nombre");
}

$permissions = [
    'dashboard.view',
    'proyectos.view', 'proyectos.create', 'proyectos.edit', 'proyectos.delete', 'proyectos.costs.view',
    'clientes.view', 'clientes.create', 'clientes.edit',
    'proveedores.view', 'proveedores.create', 'proveedores.edit',
    'articulos.view', 'articulos.create', 'articulos.edit',
    'finanzas.view', 'finanzas.cxc.view', 'finanzas.cxp.view', 'finanzas.payments.register', 'finanzas.payments.register_provider',
    'usuarios.view', 'usuarios.create', 'usuarios.edit',
    'perfiles.view', 'perfiles.create', 'perfiles.edit',
];

$insertPermission = $pdo->prepare("INSERT INTO permisos (clave, descripcion, modulo) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion), modulo = VALUES(modulo)");
foreach ($permissions as $permission) {
    $module = explode('.', $permission, 2)[0];
    $insertPermission->execute([$permission, $permission, $module]);
}

$profiles = [
    'Gerencia' => $permissions,
    'Asistente' => array_values(array_filter($permissions, function ($permission) {
        return strpos($permission, 'finanzas.') !== 0 && strpos($permission, 'usuarios.') !== 0 && strpos($permission, 'perfiles.') !== 0;
    })),
    'Producción' => array_values(array_filter($permissions, function ($permission) {
        return strpos($permission, 'finanzas.') !== 0 && strpos($permission, 'usuarios.') !== 0 && strpos($permission, 'perfiles.') !== 0;
    })),
    'Vendedora' => [
        'dashboard.view',
        'proyectos.view', 'proyectos.create', 'proyectos.edit',
        'clientes.view', 'clientes.create', 'clientes.edit',
    ],
];

$insertProfile = $pdo->prepare("INSERT INTO perfiles (nombre, activo) VALUES (?, 1) ON DUPLICATE KEY UPDATE activo = VALUES(activo)");
$profileId = $pdo->prepare("SELECT id FROM perfiles WHERE nombre = ?");
$permissionId = $pdo->prepare("SELECT id FROM permisos WHERE clave = ?");
$linkPermission = $pdo->prepare("INSERT IGNORE INTO perfil_permisos (perfil_id, permiso_id) VALUES (?, ?)");

foreach ($profiles as $profileName => $profilePermissions) {
    $insertProfile->execute([$profileName]);
    $profileId->execute([$profileName]);
    $pid = (int)$profileId->fetchColumn();

    foreach ($profilePermissions as $permission) {
        $permissionId->execute([$permission]);
        $permId = (int)$permissionId->fetchColumn();
        if ($pid && $permId) {
            $linkPermission->execute([$pid, $permId]);
        }
    }
}

$pdo->exec("UPDATE usuarios u
    INNER JOIN perfiles p ON CONVERT(p.nombre USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(TRIM(u.rol) USING utf8mb4) COLLATE utf8mb4_general_ci
    SET u.perfil_id = p.id
    WHERE u.perfil_id IS NULL OR u.perfil_id <> p.id");

echo "Patch perfiles/permisos aplicado correctamente.\n";
