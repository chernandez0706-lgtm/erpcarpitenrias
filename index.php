<?php
// index.php
session_start();
require_once __DIR__ . '/helpers/authz.php';
if(empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

// Determinar qué acción quiere hacer el usuario (por defecto 'login')
$action = isset($_GET['action']) ? $_GET['action'] : 'login';

// Si ya está logueado y va al inicio, mandarlo directo al dashboard
if (isset($_SESSION['usuario_id']) && $action == 'login') {
    $action = 'dashboard';
}

switch ($action) {
    case 'login':
        require_once 'views/login.php';
        break;
        case 'comprobante_proyecto':
    require_once 'views/comprobante_proyecto.php';
    break;
        
    case 'logout':
        session_destroy();
        header('Location: index.php');
        break;

    case 'dashboard':
    
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: index.php');
            
            
            exit;
            
        }
        require_once 'views/dashboard.php';
        break;
        case 'clientes':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_once 'views/clientes.php';
        break;
       
    case 'clientes':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_once 'views/clientes.php';
        break;

  
    case 'proveedores':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        if (is_sales_role()) { deny_page(); }
        require_once 'views/proveedores.php';
        break;
 
        case 'usuarios':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        if (is_sales_role()) { deny_page(); }
        require_once 'views/usuarios.php';
        break;
        
        
    case 'articulos':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        if (is_sales_role()) { deny_page(); }
        require_once 'views/articulos.php';
        break;
     case 'proyectos':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_once 'views/proyectos.php';
        break;
       
    case 'proyecto_form':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_once 'views/proyecto_form.php';
        break;
        case 'finanzas':
    if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
    if (is_sales_role()) { deny_page(); }
    require_once 'views/finanzas.php';
    break;
    
    default:
        require_once 'views/login.php';
        break;
}
?>
