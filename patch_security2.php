<?php
function patchXSS($file, $replacements) {
    if (!file_exists($file)) return;
    $c = file_get_contents($file);
    foreach($replacements as $search => $replace) {
        $c = str_replace($search, $replace, $c);
    }
    file_put_contents($file, $c);
}

patchXSS('views/proyecto_form.php', [
    '${prod.nombre || \'Producto sin nombre\'}' => '${escapeHTML(prod.nombre || \'Producto sin nombre\')}',
    '${prod.observaciones}' => '${escapeHTML(prod.observaciones)}',
    '${t.nombre || \'Sin concepto\'}' => '${escapeHTML(t.nombre || \'Sin concepto\')}'
]);
echo "Patched proyecto_form XSS\n";
