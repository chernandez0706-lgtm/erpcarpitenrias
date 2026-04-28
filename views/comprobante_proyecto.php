<?php 
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$token = isset($_GET['token']) ? $_GET['token'] : '';
$es_acceso_publico = ($id > 0 && $token === md5($id . "M3t4lM4d3r4_Salt"));

if(!isset($_SESSION['usuario_id']) && !$es_acceso_publico) { 
    echo "<script>window.location.href='index.php';</script>"; 
    exit; 
} 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante de Pago</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 text-gray-800">
<?php $id = isset($_GET['id']) ? intval($_GET['id']) : 0; ?>
<div class="max-w-4xl mx-auto py-4 px-3">
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4 print:hidden">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Comprobante de pago</h1>
            <p class="text-sm text-gray-500">Proyecto #<?= $id ?></p>
        </div>
        <div class="flex gap-2">
            <a href="index.php?action=proyectos" class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm font-medium">Volver</a>
            <button id="btn-whatsapp" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 text-sm font-bold flex items-center gap-2">
                <i class="fa-brands fa-whatsapp text-lg"></i> Compartir WhatsApp
            </button>
            <button id="btn-descargar-pdf" class="px-4 py-2 rounded-lg bg-black text-white hover:bg-gray-800 text-sm font-medium">Descargar PDF</button>
        </div>
    </div>

    <div id="estado-carga" class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 text-gray-500">Cargando comprobante...</div>

    <div id="comprobante-wrap" class="hidden">
        <div id="comprobante-pdf" class="bg-white overflow-hidden border border-gray-200 text-[12px] leading-tight">
            <div class="px-6 py-5 border-b border-gray-200">
                <div class="flex items-start justify-between gap-6">
                    <div class="flex items-start gap-4">
                        <img id="empresa-logo" src="image/logo.jpeg" alt="Logo" class="h-16 w-auto object-contain rounded bg-white border border-gray-100 p-1">
                        <div>
                            <h2 id="empresa-nombre" class="text-xl font-extrabold text-gray-900">Mobiliario</h2>
                            <div class="mt-2 text-sm text-gray-600 space-y-0.5">
                                <p><span class="font-semibold">NIT:</span> <span id="empresa-nit">Por configurar</span></p>
                                <p><span class="font-semibold">Dirección:</span> <span id="empresa-direccion">Por configurar</span></p>
                                <p><span class="font-semibold">Teléfono:</span> <span id="empresa-telefono">Por configurar</span></p>
                                <p><span class="font-semibold">Correo:</span> <span id="empresa-email">Por configurar</span></p>
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-xs tracking-[0.25em] uppercase text-gray-500 font-bold">Comprobante de pago</p>
                        <p id="comp-codigo" class="mt-1 text-xl font-extrabold text-gray-900">---</p>
                        <p class="text-sm text-gray-500 mt-1">Fecha: <span id="comp-fecha">---</span></p>
                    </div>
                </div>
            </div>

            <div class="px-6 py-5 space-y-5">
                <div class="grid grid-cols-2 gap-6 bloque-evitar-corte">
                   <div class="rounded-xl border border-gray-200 p-4 bg-gray-50">
                        <p class="text-xs uppercase tracking-[0.2em] text-gray-500 font-bold mb-3">Información del cliente</p>
                        <div class="space-y-1.5 text-sm text-gray-700">
                            <p class="text-base font-bold text-gray-900" id="cliente-nombre">---</p>
                            <p><span class="font-semibold">Documento:</span> <span id="cliente-documento">---</span></p>
                            <p><span class="font-semibold">Teléfono:</span> <span id="cliente-telefono">---</span></p>
                            <p><span class="font-semibold">Correo:</span> <span id="cliente-email">---</span></p>
                            <p><span class="font-semibold">Ciudad:</span> <span id="cliente-ciudad">---</span></p>
                            <p id="p-cliente-direccion" class="hidden"><span class="font-semibold">Dirección:</span> <span id="cliente-direccion">---</span></p>
                        </div>
                    </div>
                    <div class="rounded-xl border border-gray-200 p-4 bg-gray-50">
                        <p class="text-xs uppercase tracking-[0.2em] text-gray-500 font-bold mb-3">Resumen del proyecto</p>
                        <div class="space-y-1.5 text-sm text-gray-700">
                            <p><span class="font-semibold">Código:</span> <span id="proyecto-codigo">---</span></p>
                            <p><span class="font-semibold">Fecha de entrega:</span> <span id="proyecto-entrega">---</span></p>
                            <p><span class="font-semibold">Total proyecto:</span> <span id="res-total-proyecto">---</span></p>
                            <p><span class="font-semibold">Total abonado:</span> <span id="res-total-abonado">---</span></p>
                            <p><span class="font-semibold">Saldo pendiente:</span> <span id="res-saldo-pendiente">---</span></p>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-3 bloque-evitar-corte">
                        <h3 class="text-sm font-bold uppercase tracking-[0.2em] text-gray-500">Productos del proyecto</h3>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-gray-200">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                                <tr>
                                    <th class="px-3 py-2 text-left">Producto</th>
                                    <th class="px-3 py-2 text-center">Cant.</th>
                                    <th class="px-3 py-2 text-right">Vr. Unitario</th>
                                    <th class="px-3 py-2 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-productos" class="divide-y divide-gray-100 bg-white"></tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-3 bloque-evitar-corte">
                        <h3 class="text-sm font-bold uppercase tracking-[0.2em] text-gray-500">Abonos realizados</h3>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-gray-200">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                                <tr>
                                    <th class="px-4 py-3 text-left">Fecha</th>
                                    <th class="px-4 py-3 text-left">Método de pago</th>
                                    <th class="px-4 py-3 text-right">Valor</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-abonos" class="divide-y divide-gray-100 bg-white"></tbody>
                        </table>
                    </div>
                </div>

                <div class="flex justify-end">
                    <div class="w-full max-w-md rounded-2xl border border-gray-200 overflow-hidden bloque-evitar-corte">
                        <table class="w-full text-sm bg-white">
                            <tbody>
                                <tr class="border-b border-gray-100">
                                    <td class="px-4 py-3 font-semibold text-gray-600">Total proyecto</td>
                                    <td id="sum-total" class="px-4 py-3 text-right font-bold text-gray-900">---</td>
                                </tr>
                                <tr class="border-b border-gray-100">
                                    <td class="px-4 py-3 font-semibold text-gray-600">Total abonado</td>
                                    <td id="sum-abonado" class="px-4 py-3 text-right font-bold text-green-700">---</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-gray-900">Saldo pendiente</td>
                                    <td id="sum-saldo" class="px-4 py-3 text-right font-extrabold text-red-600">---</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const proyectoId = <?= $id ?>;
const publicToken = '<?= $token ?>';
const fmt = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });

function safe(value, fallback = '---') {
    return value === null || value === undefined || value === '' ? fallback : value;
}

function formatDate(value) {
    if (!value) return '---';
    const d = new Date(value + 'T00:00:00');
    if (isNaN(d.getTime())) return value;
    return d.toLocaleDateString('es-CO');
}

function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
}

async function cargarComprobante() {
    const estado = document.getElementById('estado-carga');
    const wrap = document.getElementById('comprobante-wrap');

    try {
        const res = await fetch(`controllers/ProyectoController.php?op=obtener_comprobante&id=${proyectoId}&token=${publicToken}`);
        const data = await res.json();

        if (data.status !== 'success') {
            throw new Error(data.message || 'No se pudo cargar el comprobante');
        }

        const empresa = data.empresa || {};
        const proyecto = data.proyecto || {};
        const resumen = data.resumen || {};
        const productos = data.productos || [];
        const abonos = data.abonos || [];

        setText('empresa-nombre', safe(empresa.nombre, 'Mobiliario'));
        setText('empresa-nit', safe(empresa.nit));
        setText('empresa-direccion', safe(empresa.direccion));
        setText('empresa-telefono', safe(empresa.telefono));
        setText('empresa-email', safe(empresa.email));
        if (empresa.logo) {
            const logo = document.getElementById('empresa-logo');
            logo.src = empresa.logo;
        }

        const clienteNombre = proyecto.nombre_empresa || proyecto.nombre_completo || '---';
        const documento = [proyecto.tipo_documento || '', proyecto.numero_documento || ''].join(' ').trim() || '---';

        setText('comp-codigo', safe(proyecto.codigo_pry));
        setText('comp-fecha', formatDate(resumen.fecha_comprobante));
        setText('cliente-nombre', clienteNombre);
        setText('cliente-documento', documento);
        setText('cliente-telefono', safe(proyecto.telefono));
        setText('cliente-email', safe(proyecto.email));
        setText('cliente-ciudad', safe(proyecto.ciudad));
        if (proyecto.direccion && proyecto.direccion.trim() !== '') {
            document.getElementById('p-cliente-direccion').classList.remove('hidden');
            setText('cliente-direccion', proyecto.direccion);
        }
        setText('proyecto-codigo', safe(proyecto.codigo_pry));
        setText('proyecto-entrega', formatDate(proyecto.fecha_entrega_prometida));
        setText('res-total-proyecto', fmt.format(resumen.total_proyecto || 0));
        setText('res-total-abonado', fmt.format(resumen.total_abonado || 0));
        setText('res-saldo-pendiente', fmt.format(resumen.saldo_pendiente || 0));
        setText('sum-total', fmt.format(resumen.total_proyecto || 0));
        setText('sum-abonado', fmt.format(resumen.total_abonado || 0));
        setText('sum-saldo', fmt.format(resumen.saldo_pendiente || 0));

        const tbodyProd = document.getElementById('tabla-productos');
        tbodyProd.innerHTML = '';
        if (productos.length === 0) {
            tbodyProd.innerHTML = `<tr><td colspan="4" class="px-4 py-4 text-center text-gray-400">No hay productos registrados.</td></tr>`;
        } else {
            productos.forEach(p => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="px-4 py-3 align-top">
                        <div class="font-semibold text-gray-900">${safe(p.nombre_producto)}</div>
                        ${p.observaciones_producto ? `<div class="text-[11px] text-gray-500 mt-0.5 leading-tight">${p.observaciones_producto}</div>` : ''}
                    </td>
                    <td class="px-4 py-3 text-center">${Number(p.cantidad || 0)}</td>
                    <td class="px-4 py-3 text-right">${fmt.format(p.precio_unitario || 0)}</td>
                    <td class="px-4 py-3 text-right font-semibold">${fmt.format(p.subtotal || 0)}</td>
                `;
                tbodyProd.appendChild(tr);
            });
        }

        const tbodyAbonos = document.getElementById('tabla-abonos');
        tbodyAbonos.innerHTML = '';
        if (abonos.length === 0) {
            tbodyAbonos.innerHTML = `<tr><td colspan="3" class="px-4 py-4 text-center text-gray-400">No hay abonos registrados.</td></tr>`;
        } else {
            abonos.forEach(a => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="px-4 py-3">${formatDate(a.fecha)}</td>
                    <td class="px-4 py-3">${safe(a.medio_pago)}</td>
                    <td class="px-4 py-3 text-right font-semibold">${fmt.format(a.monto || 0)}</td>
                `;
                tbodyAbonos.appendChild(tr);
            });
        }

        estado.classList.add('hidden');
        wrap.classList.remove('hidden');
    } catch (error) {
        console.error(error);
        estado.innerHTML = `<div class="text-red-600 font-medium">${error.message || 'Ocurrió un error al cargar el comprobante.'}</div>`;
    }
}

async function descargarPDF() {
    const elemento = document.getElementById('comprobante-pdf');
    const codigo = document.getElementById('comp-codigo')?.textContent || `Proyecto_${proyectoId}`;

    const opt = {
        margin: [5, 5, 5, 5],
        filename: `Comprobante_${codigo}.pdf`,
        image: { type: 'jpeg', quality: 0.95 },
        html2canvas: { scale: 1.5, useCORS: true },
        jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' },
        pagebreak: { mode: ['css', 'legacy'] }
    };

    await html2pdf().set(opt).from(elemento).save();
}

document.addEventListener('DOMContentLoaded', async () => {
    await cargarComprobante();
    const btn = document.getElementById('btn-descargar-pdf');
    if (btn) btn.addEventListener('click', descargarPDF);

    const btnWA = document.getElementById('btn-whatsapp');
    if (btnWA) btnWA.addEventListener('click', compartirWhatsApp);
});

async function compartirWhatsApp() {
    // 1. Obtener datos para el mensaje
    const codigo = document.getElementById('comp-codigo')?.textContent || '---';
    const cliente = document.getElementById('cliente-nombre')?.textContent || '---';
    const saldo = document.getElementById('sum-saldo')?.textContent || '---';
    const total = document.getElementById('sum-total')?.textContent || '---';

    // Generar link público para el mensaje
    const publicLink = `${window.location.origin}${window.location.pathname}?action=comprobante_proyecto&id=${proyectoId}&token=${publicToken}`;

    const mensaje = `Hola *${cliente}*, adjunto el comprobante de pago de tu pedido *${codigo}*.\n\n*Resumen:* \n- Total: ${total}\n- *Saldo Pendiente: ${saldo}*\n\nPuedes consultarlo en línea aquí: ${publicLink}\n\n¡Gracias por tu compra!`;
    const url = `https://api.whatsapp.com/send?text=${encodeURIComponent(mensaje)}`;
    
    window.open(url, '_blank');
}
</script>
<style>
    #comprobante-pdf {
        page-break-inside: auto;
    }

    #comprobante-pdf table {
        page-break-inside: auto;
    }

    #comprobante-pdf tr,
    #comprobante-pdf td,
    #comprobante-pdf th {
        page-break-inside: avoid;
    }

    #comprobante-pdf .bloque-evitar-corte {
        page-break-inside: avoid;
    }
</style>
</body>
</html>
