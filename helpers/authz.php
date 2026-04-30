<?php

function current_user_role(): string
{
    return trim((string)($_SESSION['rol'] ?? ''));
}

function is_sales_role(): bool
{
    return current_user_role() === 'Vendedora';
}

function can_view_financials(): bool
{
    return !is_sales_role();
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
