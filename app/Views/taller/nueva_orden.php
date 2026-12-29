<?php
$ivaEmpresa = 19;
try {
    $dbIva = new Database();
    $dbIva->query("SELECT iva FROM table_company_settings WHERE id = 1");
    $rowIva = $dbIva->single();
    if ($rowIva && isset($rowIva->iva) && $rowIva->iva !== null) {
        $ivaEmpresa = (float)str_replace(',', '.', $rowIva->iva);
    }
} catch (Throwable $e) {
}
?>
<script>
if (typeof URLROOT === 'undefined') window.URLROOT = <?php echo json_encode(URLROOT); ?>;
window.itemsOrden = [];
window.itemOrdenVisual = 0;
window.lastRepuestoResults = [];
window.presupuestoItems = [];
window.presupuestoSeleccionadoId = null;
window.IVA_RATE = <?php echo (float)$ivaEmpresa / 100; ?>;
window.IVA_EMP_PCT = <?php echo json_encode($ivaEmpresa); ?>;
</script>
<style>
.iva-toggle-group { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.7rem; line-height: 1; }
.iva-toggle-wrapper { display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; }
.iva-toggle {
    position: relative; width: 3rem; height: 1.5rem; border-radius: 0.75rem;
    background-color: var(--navy-blue, #0f172a); border: 2px solid var(--navy-blue, #0f172a);
    cursor: pointer; transition: all 0.2s ease; flex-shrink: 0; appearance: none;
}
.iva-toggle::after {
    content: ""; position: absolute; top: 0.125rem; left: 0.125rem;
    width: 1.25rem; height: 1.25rem; border-radius: 50%; background-color: white;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.iva-toggle[aria-checked="true"] { background-color: var(--neon-green, #39FF14); border-color: var(--neon-green, #39FF14); }
.iva-toggle[aria-checked="true"]::after { left: calc(100% - 1.375rem); background-color: var(--navy-blue, #0f172a); }
.iva-toggle-label { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; min-width: 2.5rem; text-align: center; }
</style>

<div class="space-y-6">
    <div class="bg-navy-blue p-6 rounded-xl border border-gray-800 shadow-lg flex flex-col md:flex-row justify-between items-center gap-4">
        <div class="flex items-center gap-4">
            <a href="<?php echo URLROOT; ?>/taller" class="text-gray-400 hover:text-white"><i data-lucide="arrow-left" class="w-8 h-8"></i></a>
            <div>
                <h2 class="text-2xl font-bold text-white flex items-center gap-2"><i data-lucide="file-plus" class="text-neon-green"></i> Registro de Ingreso</h2>
                <p class="text-gray-400">Complete los datos para generar la nueva orden de servicio.</p>
            </div>
        </div>
    </div>

    <form id="formNuevaOrden" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Información del Vehículo</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="relative">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Placa *</label>
                        <input type="text" name="placa" id="inputPlaca" required class="w-full bg-slate-50 border rounded-lg px-4 py-2 font-bold text-navy-blue" placeholder="ABC-123" value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->placa) : ''; ?>">
                        <div id="placa_results" class="absolute w-full mt-1 max-h-60 overflow-y-auto hidden border rounded-xl shadow-2xl bg-white z-50"></div>
                    </div>
                    <div class="relative">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Identificación Cliente *</label>
                        <input type="text" name="cliente_id" id="cliente_id" required class="w-full bg-slate-50 border rounded-lg px-4 py-2" value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] && isset($data['vehiculo']->cliente_id) ? htmlspecialchars($data['vehiculo']->cliente_id) : ''; ?>">
                        <div id="cliente_results" class="absolute w-full mt-1 max-h-60 overflow-y-auto hidden border rounded-xl shadow-2xl bg-white z-50"></div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del Cliente</label>
                        <input type="text" id="cliente_nombre" readonly class="w-full bg-slate-100 border rounded-lg px-4 py-2 font-bold text-navy-blue" value="<?php echo isset($data['cliente']) && $data['cliente'] ? htmlspecialchars($data['cliente']->nombre) : ''; ?>">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Mecánico Asignado</label>
                        <select name="mecanico_id" class="w-full bg-slate-50 border rounded-lg px-4 py-2 font-bold text-navy-blue">
                            <option value="">-- ASIGNAR MÁS TARDE --</option>
                            <?php foreach ($data['staff'] as $s): ?>
                            <option value="<?php echo $s->id; ?>"><?php echo $s->nombre; ?> (<?php echo $s->cargo; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div><label class="block text-xs font-bold text-gray-500 uppercase mb-1">Marca *</label><input type="text" name="marca" required class="w-full bg-slate-50 border rounded-lg px-4 py-2"></div>
                    <div><label class="block text-xs font-bold text-gray-500 uppercase mb-1">Modelo *</label><input type="text" name="modelo" required class="w-full bg-slate-50 border rounded-lg px-4 py-2"></div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Año / Color</label>
                        <div class="flex gap-2">
                            <input type="number" name="anio" placeholder="Año" class="w-1/2 bg-slate-50 border rounded-lg px-3 py-2">
                            <input type="text" name="color" placeholder="Color" class="w-1/2 bg-slate-50 border rounded-lg px-3 py-2">
                        </div>
                    </div>
                    <div><label class="block text-xs font-bold text-gray-500 uppercase mb-1">Kilometraje *</label><input type="number" name="kilometraje" required class="w-full bg-slate-50 border rounded-lg px-4 py-2"></div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Combustible</label>
                        <select name="nivel_combustible" class="w-full bg-slate-50 border rounded-lg px-4 py-2">
                            <option value="E">E</option><option value="1/4">1/4</option><option value="1/2">1/2</option><option value="3/4">3/4</option><option value="F">F</option>
                        </select>
                    </div>
                    <div><label class="block text-xs font-bold text-gray-500 uppercase mb-1">Entrega Estimada</label><input type="datetime-local" name="fecha_entrega" class="w-full bg-slate-50 border rounded-lg px-4 py-2"></div>
                </div>

                <div class="mt-6">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Motivo de Ingreso</label>
                    <textarea name="observaciones_entrada" rows="3" class="w-full bg-slate-50 border rounded-lg px-4 py-2"></textarea>
                </div>

                <!-- Servicios -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-3 border-b pb-2">
                        <h3 class="text-lg font-bold text-slate-800">Servicios / Revisiones</h3>
                        <button type="button" onclick="agregarFilaServicio()" class="text-xs bg-blue-600 text-white px-2.5 py-1 rounded-lg font-bold">+ Agregar Servicio</button>
                    </div>
                    <div id="servicios-container" class="space-y-2"></div>
                </div>

                <!-- Repuestos y Mano de Obra -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-3 border-b pb-2 flex-wrap gap-2">
                        <h3 class="text-lg font-bold text-slate-800">Repuestos y Mano de Obra</h3>
                        <div class="flex gap-2 items-center">
                            <label class="flex items-center gap-2 text-xs mr-2"><input type="checkbox" id="chk_es_ajustable" name="es_ajustable" checked><span>Orden ajustable</span></label>
                            <button type="button" onclick="mostrarFormItemManual('REPUESTO')" class="text-xs bg-purple-600 text-white px-2.5 py-1 rounded-lg font-bold">+ Repuesto</button>
                            <button type="button" onclick="mostrarFormItemManual('MANO_OBRA')" class="text-xs bg-blue-600 text-white px-2.5 py-1 rounded-lg font-bold">+ Mano de Obra</button>
                        </div>
                    </div>

                    <div class="mb-4 relative">
                        <input type="text" id="buscarRepuestoOS" placeholder="Buscar repuesto..." class="w-full px-4 py-2 bg-white border rounded-lg text-sm">
                        <div id="repuesto-os-results" class="absolute w-full mt-1 max-h-72 overflow-y-auto hidden border rounded-xl shadow-xl bg-white z-50"></div>
                    </div>

                    <div id="form-item-manual" class="hidden p-4 bg-purple-50 border border-purple-200 rounded-xl space-y-3 mb-4">
                        <div class="flex justify-between items-center">
                            <h4 id="form-item-title" class="text-sm font-bold text-purple-800">Agregar Item Manual</h4>
                            <button type="button" onclick="cerrarFormItemManual()"><i data-lucide="x" class="w-4 h-4"></i></button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <select id="item_tipo" onchange="toggleCamposTipoItem()" class="bg-white border rounded-lg px-3 py-2 text-sm">
                                <option value="REPUESTO">🔧 Repuesto</option>
                                <option value="MANO_OBRA">👨‍🔧 Mano de Obra</option>
                            </select>
                            <select id="item_condicion" class="bg-white border rounded-lg px-3 py-2 text-sm">
                                <option value="NUEVO">Nuevo</option><option value="USADO">Usado</option><option value="SERVICIO">Servicio</option>
                            </select>
                        </div>
                        <input type="text" id="item_descripcion" placeholder="Descripción *" class="w-full bg-white border rounded-lg px-3 py-2 text-sm uppercase">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-center">
                            <input type="number" id="item_cantidad" value="1" min="1" class="bg-white border rounded-lg px-3 py-2 text-sm text-center">
                            <input type="number" id="item_precio" value="0" min="0" step="0.01" class="bg-white border rounded-lg px-3 py-2 text-sm text-right">
                            <input type="number" id="item_costo" value="0" min="0" step="0.01" class="bg-white border rounded-lg px-3 py-2 text-sm text-right">
                            <div id="nueva_item_iva_switch_mount"></div>
                        </div>
                        <input type="text" id="item_notas" placeholder="Notas..." class="w-full bg-white border rounded-lg px-3 py-2 text-sm uppercase">
                        <button type="button" onclick="agregarItemManual()" class="w-full bg-purple-600 text-white py-2 rounded-lg font-bold uppercase">Agregar a la Orden</button>
                    </div>

                    <div id="items-container" class="space-y-2"></div>

                    <div class="mt-4 p-4 bg-slate-50 border rounded-xl space-y-2 text-sm">
                        <div class="flex justify-between"><span>Subtotal Repuestos:</span><span id="total-repuestos" class="font-bold">$0.00</span></div>
                        <div class="flex justify-between"><span>Subtotal Mano de Obra:</span><span id="total-mano-obra" class="font-bold">$0.00</span></div>
                        <div class="flex justify-between"><span>IVA Total:</span><span id="total-iva" class="font-bold">$0.00</span></div>
                        <div class="flex justify-between text-lg border-t pt-2 font-black"><span>TOTAL GENERAL:</span><span id="total-general" class="text-neon-green">$0.00</span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-3 border-b pb-2">
                    <h3 class="text-lg font-bold text-slate-800">Checklist</h3>
                    <button type="button" onclick="agregarFilaChecklist()" class="text-xs bg-navy-blue text-neon-green px-2.5 py-1 rounded-lg font-bold">+ Agregar</button>
                </div>
                <div id="checklist-container" class="space-y-2"></div>
            </div>

            <button type="submit" class="w-full bg-neon-green text-navy-blue font-black py-4 rounded-xl shadow-lg uppercase tracking-widest">
                Crear Orden de Servicio
            </button>
        </div>
    </form>
</div>

<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script src="<?php echo URL_JS; ?>taller_nueva_orden.js"></script>
<script>
window.CSRF_TOKEN = (function() {
    let t = <?php echo json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    return String(t ?? '').trim().replace(/^["']+|["']+$/g, '');
})();
const IVA_PCT_NUEVA = Number(window.IVA_EMP_PCT || 0);

function renderSwitchNueva(index, aplicaIva) {
    const on = Number(aplicaIva) === 1;
    return `
        <div class="iva-toggle-group" role="group" aria-label="Aplicar IVA">
            <label class="iva-toggle-wrapper">
                <input type="checkbox" role="switch" class="iva-toggle"
                       aria-checked="${on ? 'true' : 'false'}"
                       ${on ? 'checked' : ''}
                       onchange="toggleItemIVANueva(this, ${index})">
                <span class="iva-toggle-label">${on ? 'ON' : 'OFF'}</span>
            </label>
        </div>`;
}

function recalcularItemNueva(item) {
    const qty = item.tipo_item === 'MANO_OBRA' ? 1 : (parseInt(item.cantidad, 10) || 1);
    const price = parseFloat(item.precio_unitario) || 0;
    const aplica = Number(item.aplica_iva) === 1 ? 1 : 0;
    const pct = aplica === 1 ? (parseFloat(item.iva_porcentaje) || IVA_PCT_NUEVA) : 0;
    const subtotal = qty * price;
    const ivaMonto = subtotal * (pct / 100);
    item.cantidad = qty;
    item.aplica_iva = aplica;
    item.iva_porcentaje = pct;
    item.subtotal = subtotal;
    item.iva_monto = ivaMonto;
    item.total = subtotal + ivaMonto;
}

window.toggleItemIVANueva = function(checkbox, index) {
    const item = window.itemsOrden[index];
    if (!item) return;
    const on = Boolean(checkbox.checked);
    item.aplica_iva = on ? 1 : 0;
    item.iva_porcentaje = on ? (parseFloat(item.iva_porcentaje) > 0 ? parseFloat(item.iva_porcentaje) : IVA_PCT_NUEVA) : 0;
    recalcularItemNueva(item);
    renderItemsOrden();
    actualizarTotalesOrden();
};

function mostrarFormItemManual(tipo = 'REPUESTO') {
    const form = document.getElementById('form-item-manual');
    form.dataset.producto_id = '';
    form.dataset.proveedor_id = '';
    document.getElementById('item_tipo').value = tipo;
    document.getElementById('item_condicion').value = tipo === 'MANO_OBRA' ? 'SERVICIO' : 'NUEVO';
    document.getElementById('item_descripcion').value = '';
    document.getElementById('item_cantidad').value = 1;
    document.getElementById('item_precio').value = 0;
    document.getElementById('item_costo').value = 0;
    document.getElementById('item_notas').value = '';
    document.getElementById('nueva_item_iva_switch_mount').innerHTML = `
        <div class="iva-toggle-group" role="group" aria-label="Aplicar IVA">
            <label class="iva-toggle-wrapper">
                <input type="checkbox" id="item_iva_toggle" role="switch" class="iva-toggle" aria-checked="false"
                       onchange="this.setAttribute('aria-checked', this.checked ? 'true' : 'false'); this.nextElementSibling.textContent = this.checked ? 'ON' : 'OFF';">
                <span class="iva-toggle-label">OFF</span>
            </label>
        </div>`;
    toggleCamposTipoItem();
    form.classList.remove('hidden');
}

function toggleCamposTipoItem() {
    const esMO = document.getElementById('item_tipo').value === 'MANO_OBRA';
    document.getElementById('item_cantidad').disabled = esMO;
    document.getElementById('item_costo').disabled = esMO;
    if (esMO) { document.getElementById('item_cantidad').value = 1; document.getElementById('item_costo').value = 0; }
}

function cerrarFormItemManual() { document.getElementById('form-item-manual')?.classList.add('hidden'); }

function agregarItemManual() {
    const tipo = document.getElementById('item_tipo').value;
    const descripcion = document.getElementById('item_descripcion').value.trim().toUpperCase();
    const precio = parseFloat(document.getElementById('item_precio').value) || 0;
    if (!descripcion || precio <= 0) return AppUtils.showToast('Complete descripción y monto válido', 'warning');
    const aplicaIva = document.getElementById('item_iva_toggle')?.checked ? 1 : 0;
    window.itemOrdenVisual++;
    const item = {
        orden_visual: window.itemOrdenVisual,
        producto_id: document.getElementById('form-item-manual').dataset.producto_id || null,
        proveedor_id: document.getElementById('form-item-manual').dataset.proveedor_id || null,
        descripcion,
        cantidad: tipo === 'MANO_OBRA' ? 1 : (parseInt(document.getElementById('item_cantidad').value, 10) || 1),
        precio_unitario: precio,
        costo_unitario: tipo === 'MANO_OBRA' ? 0 : (parseFloat(document.getElementById('item_costo').value) || 0),
        condicion_item: tipo === 'MANO_OBRA' ? 'SERVICIO' : document.getElementById('item_condicion').value,
        tipo_item: tipo,
        aplica_iva: aplicaIva,
        iva_porcentaje: aplicaIva === 1 ? IVA_PCT_NUEVA : 0,
        notas: document.getElementById('item_notas').value.trim().toUpperCase()
    };
    recalcularItemNueva(item);
    window.itemsOrden.push(item);
    renderItemsOrden();
    actualizarTotalesOrden();
    cerrarFormItemManual();
}

function renderItemsOrden() {
    const c = document.getElementById('items-container');
    if (!c) return;
    if (!window.itemsOrden.length) {
        c.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic">No hay repuestos/mano de obra agregados.</div>';
        return;
    }
    c.innerHTML = window.itemsOrden.map((item, index) => {
        recalcularItemNueva(item);
        return `
            <div class="item-orden-row flex justify-between items-center gap-3 p-3 bg-white border rounded-xl" data-index="${index}">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-navy-blue truncate">${item.tipo_item === 'REPUESTO' ? '🔧' : '👨‍🔧'} ${item.descripcion}</p>
                    <p class="text-[10px] text-slate-500">Cant: ${item.cantidad} • P.Unit: $${Number(item.precio_unitario).toFixed(2)} • IVA: ${item.aplica_iva === 1 ? item.iva_porcentaje + '%' : 'OFF'}</p>
                </div>
                ${renderSwitchNueva(index, item.aplica_iva)}
                <span class="text-sm font-black text-navy-blue">$${Number(item.total).toFixed(2)}</span>
                <button type="button" onclick="eliminarItemOrden(${index})" class="text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </div>`;
    }).join('');
    if (window.lucide) lucide.createIcons();
}

function actualizarTotalesOrden() {
    let rep = 0, mo = 0, iva = 0;
    window.itemsOrden.forEach(item => {
        recalcularItemNueva(item);
        if (item.tipo_item === 'REPUESTO') rep += item.total;
        else mo += item.total;
        iva += item.iva_monto;
    });
    document.getElementById('total-repuestos').textContent = '$' + rep.toFixed(2);
    document.getElementById('total-mano-obra').textContent = '$' + mo.toFixed(2);
    document.getElementById('total-iva').textContent = '$' + iva.toFixed(2);
    document.getElementById('total-general').textContent = '$' + (rep + mo).toFixed(2);
}

function eliminarItemOrden(index) {
    window.itemsOrden.splice(index, 1);
    window.itemsOrden.forEach((it, i) => it.orden_visual = i + 1);
    window.itemOrdenVisual = window.itemsOrden.length;
    renderItemsOrden();
    actualizarTotalesOrden();
}

function agregarFilaChecklist() {
    const c = document.getElementById('checklist-container');
    const div = document.createElement('div');
    div.className = 'flex flex-col gap-1 p-3 bg-slate-50 rounded-xl border';
    div.innerHTML = `<input type="text" class="text-xs font-black bg-transparent outline-none checklist-item-name" placeholder="Item"><input type="text" class="text-[10px] bg-transparent outline-none checklist-item-note" placeholder="Nota">`;
    c.appendChild(div);
}
function agregarFilaServicio() {
    const c = document.getElementById('servicios-container');
    const n = c.querySelectorAll('.servicio-row').length + 1;
    const div = document.createElement('div');
    div.className = 'servicio-row flex items-center gap-2 p-3 bg-blue-50 rounded-xl border border-blue-100';
    div.innerHTML = `<span class="text-xs font-black text-blue-700 bg-blue-100 px-2 py-0.5 rounded" data-orden="${n}">${n}</span><textarea class="text-xs font-medium bg-transparent outline-none flex-1 resize-none servicio-descripcion" rows="1"></textarea><button type="button" onclick="this.parentElement.remove()" class="text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>`;
    c.appendChild(div);
}

document.getElementById('formNuevaOrden').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const checklist = [];
    document.querySelectorAll('#checklist-container > div').forEach(row => {
        const item = row.querySelector('.checklist-item-name')?.value.trim();
        if (item) checklist.push({ item, nota: row.querySelector('.checklist-item-note')?.value.trim() || '' });
    });
    const servicios = [];
    document.querySelectorAll('#servicios-container > .servicio-row').forEach((row, idx) => {
        const desc = row.querySelector('.servicio-descripcion')?.value.trim();
        if (desc) servicios.push({ descripcion: desc, estado: 'PENDIENTE', orden_visual: idx + 1 });
    });
    window.itemsOrden.forEach(recalcularItemNueva);

    const payload = {
        placa: formData.get('placa'),
        cliente_id: formData.get('cliente_id'),
        mecanico_id: formData.get('mecanico_id'),
        marca: formData.get('marca'),
        modelo: formData.get('modelo'),
        anio: formData.get('anio'),
        color: formData.get('color'),
        fecha_entrega: formData.get('fecha_entrega'),
        kilometraje: formData.get('kilometraje'),
        nivel_combustible: formData.get('nivel_combustible'),
        observaciones_entrada: formData.get('observaciones_entrada'),
        checklist,
        servicios,
        items: window.itemsOrden,
        es_ajustable: document.getElementById('chk_es_ajustable')?.checked ? 1 : 0,
        presupuesto_activo_id: window.presupuestoSeleccionadoId || null,
        csrf_token: window.CSRF_TOKEN
    };

    const resp = await fetch(`${URLROOT}/orden/guardarOrden`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN, 'Accept': 'application/json' },
        body: JSON.stringify(payload)
    });
    const res = await resp.json();
    if (res.success) {
        AppUtils.showToast(res.mensaje || 'Orden creada correctamente', 'success');
        window.itemsOrden = [];
        window.itemOrdenVisual = 0;
        renderItemsOrden();
        actualizarTotalesOrden();
        this.reset();
    } else {
        AppUtils.showToast(res.error || res.mensaje || 'Error al guardar', 'error');
    }
});
</script>