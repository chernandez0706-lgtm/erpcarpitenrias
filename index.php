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
        require_permission('dashboard.view', 'page');
        require_once 'views/dashboard.php';
        break;
    case 'clientes':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('clientes.view', 'page');
        require_once 'views/clientes.php';
        break;

    case 'perfiles':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('perfiles.view', 'page');
        require_once 'views/perfiles.php';
        break;

    case 'perfil_listar':
        $_GET['op'] = 'listar';
        require_once 'controllers/PerfilController.php';
        break;

    case 'perfil_obtener':
        $_GET['op'] = 'obtener';
        require_once 'controllers/PerfilController.php';
        break;

    case 'perfil_guardar':
        $_GET['op'] = 'guardar';
        require_once 'controllers/PerfilController.php';
        break;

    case 'perfil_permisos':
        $_GET['op'] = 'permisos';
        require_once 'controllers/PerfilController.php';
        break;

  
    case 'proveedores':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('proveedores.view', 'page');
        require_once 'views/proveedores.php';
        break;
 
    case 'usuarios':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('usuarios.view', 'page');
        require_once 'views/usuarios.php';
        break;
        
        
    case 'articulos':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('articulos.view', 'page');
        require_once 'views/articulos.php';
        break;
     case 'proyectos':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('proyectos.view', 'page');
        require_once 'views/proyectos.php';
        break;
       
    case 'proyecto_form':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission(isset($_GET['id']) && $_GET['id'] !== '' ? 'proyectos.edit' : 'proyectos.create', 'page');
        require_once 'views/proyecto_form.php';
        break;
    case 'finanzas':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('finanzas.view', 'page');
        require_once 'views/finanzas.php';
        break;

    case 'informes':
        if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
        require_permission('informes.view', 'page');
        require_once 'views/informes.php';
        break;

    default:
        require_once 'views/login.php';
        break;
}
?>
