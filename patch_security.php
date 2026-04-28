<?php
// patch_security.php
// 1. ADD CSRF GLOBAL TOKEN
$indexStr = file_get_contents('index.php');
if (strpos($indexStr, 'csrf_token') === false) {
    $indexStr = str_replace("session_start();", "session_start();\nif(empty(\$_SESSION['csrf_token'])) { \$_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }", $indexStr);
    file_put_contents('index.php', $indexStr);
    echo "CSRF added to index.php\n";
}

// 2. ADD escapeHTML & window.csrfToken
$sidebarStr = file_get_contents('partials/sidebar.php');
if (strpos($sidebarStr, 'escapeHTML') === false) {
    $jsGlobal = "
<script>
    window.csrfToken = \"<?php echo \$_SESSION['csrf_token'] ?? ''; ?>\";
    window.escapeHTML = function(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>'\"\/]/g, function(s) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', \"'\": '&#39;', '\"': '&quot;', '/': '&#x2F;' };
            return map[s];
        });
    };
</script>
<script>";
    $sidebarStr = str_replace("<script>", $jsGlobal, $sidebarStr);
    file_put_contents('partials/sidebar.php', $sidebarStr);
    echo "escapeHTML added to sidebar.php\n";
}

// 3. FIX EXITS AND ADD CSRF FORMS
$views = glob('views/*.php');
foreach ($views as $view) {
    $content = file_get_contents($view);
    
    // Fix Exits
    $content = preg_replace("/if\s*\(\!isset\(\\\$_SESSION\['usuario_id'\]\)\)\s*exit;/", "if(!isset(\$_SESSION['usuario_id'])) { echo \"<script>window.location.href='index.php';</script>\"; exit; }", $content);
    
    // Add CSRF inputs to POST forms
    if (strpos($content, 'csrf_token') === false) {
        $content = preg_replace("/(<form[^>]*method\s*=\s*['\"]POST['\"][^>]*>)/i", "$1\n                <input type=\"hidden\" name=\"csrf_token\" value=\"<?= \$_SESSION['csrf_token'] ?? '' ?>\">", $content);
    }
    
    file_put_contents($view, $content);
}
echo "Views patched with CSRF inputs and EXIT handlers.\n";

// 4. ADD CSRF VALIDATION TO CONTROLLERS
$controllers = glob('controllers/*.php');
foreach ($controllers as $ctrl) {
    $content = file_get_contents($ctrl);
    if (strpos($content, 'csrf_token') === false) {
        // Enforce CSRF on POST actions
        $content = preg_replace("/if\s*\(\\\$_SERVER\['REQUEST_METHOD'\]\s*==\s*'POST'[^{]*{/", "$0\n    if (empty(\$_POST['csrf_token']) || \$_POST['csrf_token'] !== (\$_SESSION['csrf_token'] ?? '')) { http_response_code(403); die(json_encode(['status'=>'error','message'=>'Invalid CSRF token'])); }\n", $content);
        file_put_contents($ctrl, $content);
    }
}
echo "Controllers patched with CSRF validation.\n";

// 5. MANUAL JS FIX (AJAX CSRF)
$proyectoForm = file_get_contents('views/proyecto_form.php');
// Add csrf_token to payload in auto-save fetch requests
if(strpos($proyectoForm, 'formData.append(\'csrf_token\'') === false){
    $proyectoForm = str_replace("formData.append('ajax', '1');", "formData.append('ajax', '1');\n    formData.append('csrf_token', window.csrfToken);", $proyectoForm);
    file_put_contents('views/proyecto_form.php', $proyectoForm);
    echo "AJAX CSRF appended in proyecto_form.php\n";
}

// 6. XSS Manual Patch
function patchXSS($file, $replacements) {
    $c = file_get_contents($file);
    foreach($replacements as $search => $replace) {
        $c = str_replace($search, $replace, $c);
    }
    file_put_contents($file, $c);
}

// Clientes table XSS
patchXSS('views/clientes.php', [
    '${cliente.nombre_completo}' => '${escapeHTML(cliente.nombre_completo)}',
    '${cliente.nombre_empresa}' => '${escapeHTML(cliente.nombre_empresa)}',
    '${cliente.ciudad}' => '${escapeHTML(cliente.ciudad)}',
    '${cliente.telefono}' => '${escapeHTML(cliente.telefono)}'
]);

// Articulos table XSS
patchXSS('views/articulos.php', [
    '${art.nombre}' => '${escapeHTML(art.nombre)}',
    '${art.categoria}' => '${escapeHTML(art.categoria)}'
]);

echo "XSS vulnerabilities reasonably patched.\n";

?>
