<?php

function current_user_role(): string
{
    return trim((string)($_SESSION['rol'] ?? ''));
}

function current_user_id(): ?int
{
    return isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
}

function current_perfil_id(): ?int
{
    return isset($_SESSION['perfil_id']) && $_SESSION['perfil_id'] !== '' ? (int)$_SESSION['perfil_id'] : null;
}

function is_sales_role(): bool
{
    return current_user_role() === 'Vendedora';
}

function can_view_financials(): bool
{
    return can('finanzas.view');
}

function es_cliente_interno(?int $cliente_id): bool
{
    static $cache = [];

    if (!$cliente_id) {
        return false;
    }
    if (array_key_exists($cliente_id, $cache)) {
        return $cache[$cliente_id];
    }

    try {
        global $pdo;
        if (!isset($pdo) || !$pdo instanceof PDO) {
            require_once __DIR__ . '/../config/database.php';
        }

        $stmt = $pdo->prepare('SELECT es_interno FROM clientes WHERE id = ?');
        $stmt->execute([$cliente_id]);
        return $cache[$cliente_id] = (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$cliente_id] = false;
    }
}

function permissions_for_user(?int $user_id = null): ?array
{
    static $cache = [];

    $user_id = $user_id ?: current_user_id();
    if (!$user_id) {
        return null;
    }
    if (array_key_exists($user_id, $cache)) {
        return $cache[$user_id];
    }

    try {
        global $pdo;
        if (!isset($pdo) || !$pdo instanceof PDO) {
            require_once __DIR__ . '/../config/database.php';
        }

        $perfilId = current_perfil_id();
        if (!$perfilId) {
            $stmt = $pdo->prepare('SELECT perfil_id FROM usuarios WHERE id = ?');
            $stmt->execute([$user_id]);
            $perfilId = $stmt->fetchColumn() ?: null;
        }
        if (!$perfilId) {
            return $cache[$user_id] = null;
        }

        $stmt = $pdo->prepare('SELECT pe.clave FROM perfil_permisos pp INNER JOIN permisos pe ON pe.id = pp.permiso_id INNER JOIN perfiles pf ON pf.id = pp.perfil_id WHERE pp.perfil_id = ? AND pf.activo = 1');
        $stmt->execute([(int)$perfilId]);
        return $cache[$user_id] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        return $cache[$user_id] = null;
    }
}

function legacy_role_can(string $perm): bool
{
    $role = current_user_role();
    if ($role === 'Vendedora') {
        return in_array($perm, [
            'dashboard.view',
            'proyectos.view', 'proyectos.create', 'proyectos.edit',
            'clientes.view', 'clientes.create', 'clientes.edit',
        ], true);
    }

    return $role !== '';
}

function can(string $perm): bool
{
    $permissions = permissions_for_user();
    if (is_array($permissions)) {
        return in_array($perm, $permissions, true);
    }

    return legacy_role_can($perm);
}

function require_permission(string $perm, string $mode = 'auto'): void
{
    if (can($perm)) {
        return;
    }

    if ($mode === 'auto') {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        $mode = (stripos($accept, 'application/json') !== false || strtolower($xhr) === 'xmlhttprequest') ? 'json' : 'page';
    }

    if ($mode === 'json') {
        deny_json(403, 'No autorizado');
    }

    deny_page();
}

function deny_json(int $statusCode = 403, string $message = 'No autorizado'): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}

function deny_page(string $location = 'index.php?action=proyectos'): void
{
    header('Location: ' . $location);
    exit;
}
