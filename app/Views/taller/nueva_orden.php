<?php
if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}
$ivaEmpresa = class_exists('IvaHelper') ? IvaHelper::getRate() : 0.0;
?>
<script>
if (typeof URLROOT === 'undefined') window.URLROOT = <?php echo json_encode(URLROOT); ?>;
window.itemsOrden = [];
window.itemOrdenVisual = 0;
window.lastRepuestoResults = [];
window.presupuestoItems = [];
window.presupuestoSeleccionadoId = null;
window.IVA_RATE = <?php echo json_encode((float)$ivaEmpresa / 100); ?>;
window.IVA_EMP_PCT = <?php echo json_encode((float)$ivaEmpresa); ?>;
</script>
<style>
.iva-toggle-group-nueva { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.7rem; line-height: 1; }
.iva-toggle-wrapper-nueva { display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; }
.iva-toggle-nueva {
    position: relative; width: 3rem; height: 1.5rem; border-radius: 0.75rem;
    background-color: var(--navy-blue, #0f172a); border: 2px solid var(--navy-blue, #0f172a);
    cursor: pointer; transition: all 0.2s ease; flex-shrink: 0; appearance: none;
}
.iva-toggle-nueva::after {
    content: ""; position: absolute; top: 0.125rem; left: 0.125rem;
    width: 1.25rem; height: 1.25rem; border-radius: 50%; background-color: white;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.iva-toggle-nueva[aria-checked="true"] { background-color: var(--neon-green, #39FF14); border-color: var(--neon-green, #39FF14); }
.iva-toggle-nueva[aria-checked="true"]::after { left: calc(100% - 1.375rem); background-color: var(--navy-blue, #0f172a); }
.iva-toggle-label-nueva { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; min-width: 2.5rem; text-align: left; white-space: nowrap; }
input.no-spinners::-webkit-outer-spin-button,
input.no-spinners::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input.no-spinners {
    -moz-appearance: textfield;
    appearance: textfield;
}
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
                    <div><label class="block text-xs font-bold text-gray-500 uppercase mb-1">Marca *</label><input type="text" name="marca" required class="w-full bg-slate-50 border rounded-lg px-4 py-2" oninput="this.value = this.value.toUpperCase()"></div>
                    <div><label class="block text-xs font-bold text-gray-500 uppercase mb-1">Modelo *</label><input type="text" name="modelo" required class="w-full bg-slate-50 border rounded-lg px-4 py-2" oninput="this.value = this.value.toUpperCase()"></div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Año / Color</label>
                        <div class="flex gap-2">
                            <input type="number" name="anio" placeholder="Año" class="w-1/2 bg-slate-50 border rounded-lg px-3 py-2">
                            <input type="text" name="color" placeholder="Color" class="w-1/2 bg-slate-50 border rounded-lg px-3 py-2" oninput="this.value = this.value.toUpperCase()">
                        </div>
                    </div>
                    <div>
                        <label for="inputKilometraje" class="block text-xs font-bold text-gray-500 uppercase mb-1">Kilometraje *</label>
                        <input type="number" name="kilometraje" id="inputKilometraje" min="0" step="1" required class="no-spinners w-full bg-slate-50 border rounded-lg px-4 py-2 font-bold text-navy-blue" placeholder="Ej: 125000">
                        <p id="ultimo_km_info" class="text-[10px] font-bold text-indigo-600 mt-1 <?php echo !empty($data['ultimo_kilometraje']) ? '' : 'hidden'; ?>">
                            <?php echo !empty($data['ultimo_kilometraje']) ? 'Último registrado: ' . number_format((int)preg_replace('/[^0-9]/', '', (string)$data['ultimo_kilometraje'])) . ' km' : ''; ?>
                        </p>
                        <p id="km_warning" class="text-[10px] font-bold text-amber-600 mt-0.5 hidden"></p>
                    </div>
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
                    <textarea name="observaciones_entrada" rows="3" class="w-full bg-slate-50 border rounded-lg px-4 py-2" oninput="this.value = this.value.toUpperCase()"></textarea>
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
                        <input type="text" id="buscarRepuestoOS" placeholder="Buscar repuesto..." class="w-full px-4 py-2 bg-white border rounded-lg text-sm" oninput="this.value = this.value.toUpperCase()">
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
                        <input type="text" id="item_descripcion" placeholder="Descripción *" class="w-full bg-white border rounded-lg px-3 py-2 text-sm" oninput="this.value = this.value.toUpperCase(); validarFormularioItemManual();">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-start">
                            <div class="flex flex-col gap-1">
                                <label for="item_cantidad" class="text-[10px] font-bold text-slate-500 uppercase">Cantidad <span id="manual_stock_info" class="text-[9px] text-emerald-600"></span></label>
                                <input type="number" id="item_cantidad" value="1" min="1" step="1" class="bg-white border rounded-lg px-3 py-2 text-sm text-center font-bold" oninput="validarFormularioItemManual()" onchange="normalizarCantidadManual()">
                            </div>
                            <div class="flex flex-col gap-1">
                                <label for="item_precio" class="text-[10px] font-bold text-slate-500 uppercase">Precio Unit. <span id="manual_precio_origen" class="text-[9px] text-emerald-600">(Manual)</span></label>
                                <input type="number" id="item_precio" value="0" min="0" step="0.01" class="no-spinners bg-white border rounded-lg px-3 py-2 text-sm text-right font-bold" oninput="validarFormularioItemManual()">
                            </div>
                            <div class="flex flex-col gap-1">
                                <label for="item_subtotal_preview" class="text-[10px] font-bold text-slate-500 uppercase">Subtotal Línea <span class="text-[9px] text-emerald-600">(Calc)</span></label>
                                <input type="number" id="item_subtotal_preview" value="0.00" step="0.01" class="no-spinners bg-slate-100 border rounded-lg px-3 py-2 text-sm text-right font-bold" readonly>
                            </div>
                            <div class="flex flex-col gap-1 items-start">
                                <label class="text-[10px] font-bold text-slate-500 uppercase">IVA <span class="text-[9px] text-emerald-600">(BD: <?php echo rtrim(rtrim(number_format((float)$ivaEmpresa, 2, '.', ''), '0'), '.'); ?>%)</span></label>
                                <div id="nueva_item_iva_switch_mount" class="pt-1"></div>
                            </div>
                        </div>
                        <div id="manual_resumen_preview" class="flex flex-wrap justify-between items-center gap-2 text-[11px] bg-white border border-purple-200 rounded-lg px-3 py-2 text-slate-600">
                            <span>Subtotal: <strong id="manual_prev_subtotal">$0.00</strong></span>
                            <span>IVA (<span id="manual_prev_iva_pct"><?php echo rtrim(rtrim(number_format((float)$ivaEmpresa, 2, '.', ''), '0'), '.'); ?></span>%): <strong id="manual_prev_iva">$0.00</strong></span>
                            <span class="text-navy-blue">Total Línea: <strong id="manual_prev_total">$0.00</strong></span>
                        </div>
                        <input type="text" id="item_notas" placeholder="Notas..." class="w-full bg-white border rounded-lg px-3 py-2 text-sm" oninput="this.value = this.value.toUpperCase()">
                        <button type="button" id="btnAgregarItemManual" onclick="agregarItemManual()" class="w-full bg-purple-600 text-white py-2 rounded-lg font-bold uppercase opacity-50 cursor-not-allowed" disabled>Agregar a la Orden</button>
                        <p id="stockWarningManual" class="text-[11px] text-rose-600 font-bold hidden"></p>
                    </div>

                    <div id="items-container" class="space-y-2"></div>

                    <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2 text-sm">
                        <p id="resumen-preview-nota" class="hidden text-[11px] font-bold text-purple-700 bg-purple-50 border border-purple-200 rounded-lg px-3 py-1.5">Vista previa en vivo: incluye el ítem actual pendiente de agregar a la orden.</p>
                        <div class="flex justify-between"><span>Subtotal Repuestos <small class="text-slate-400">(sin IVA)</small>:</span><span id="total-repuestos" class="font-bold">$0.00</span></div>
                        <div class="flex justify-between"><span>Subtotal Mano de Obra <small class="text-slate-400">(sin IVA)</small>:</span><span id="total-mano-obra" class="font-bold">$0.00</span></div>
                        <div class="flex justify-between border-t border-slate-200 pt-2"><span>Subtotal Base:</span><span id="total-subtotal-base" class="font-bold">$0.00</span></div>
                        <div class="flex justify-between"><span>IVA Total <small class="text-slate-400">(BD: <?php echo rtrim(rtrim(number_format((float)$ivaEmpresa, 2, '.', ''), '0'), '.'); ?>%)</small>:</span><span id="total-iva" class="font-bold text-emerald-700">$0.00</span></div>
                        <div class="flex justify-between text-lg border-t-2 border-slate-300 pt-2 font-black text-navy-blue"><span>TOTAL GENERAL:</span><span id="total-general" class="text-emerald-600">$0.00</span></div>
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
window.ultimoKmVehiculo = <?php echo !empty($data['ultimo_kilometraje']) ? (int)preg_replace('/[^0-9]/', '', (string)$data['ultimo_kilometraje']) : 'null'; ?>;
window.CSRF_TOKEN = (function() {
    let t = <?php echo json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    return String(t ?? '').trim().replace(/^["']+|["']+$/g, '');
})();
const IVA_PCT_NUEVA = Number(window.IVA_EMP_PCT || 0);

function round2Nueva(value) {
    return Math.round((Number(value || 0) + Number.EPSILON) * 100) / 100;
}

function formatPctNueva(value) {
    const num = Number(value || 0);
    return Number.isInteger(num) ? String(num) : num.toFixed(2).replace(/\.?0+$/, '');
}

function renderSwitchNueva(index, aplicaIva) {
    const on = Number(aplicaIva) === 1;
    const labelText = on ? `ON (${formatPctNueva(IVA_PCT_NUEVA)}%)` : 'OFF';
    return `
        <div class="iva-toggle-group-nueva" role="group" aria-label="Aplicar IVA desde base de datos">
            <label class="iva-toggle-wrapper-nueva">
                <input type="checkbox" role="switch" class="iva-toggle-nueva"
                       aria-checked="${on ? 'true' : 'false'}"
                       ${on ? 'checked' : ''}
                       data-index="${index}">
                <span class="iva-toggle-label-nueva">${labelText}</span>
            </label>
        </div>`;
}

window.montarSwitchIvaManual = function(aplicaIva = 0) {
    const mount = document.getElementById('nueva_item_iva_switch_mount');
    if (!mount) return;
    mount.innerHTML = renderSwitchNueva('new', aplicaIva);
    const toggle = mount.querySelector('.iva-toggle-nueva');
    if (toggle) {
        toggle.addEventListener('change', function() {
            const on = Boolean(this.checked);
            this.setAttribute('aria-checked', on ? 'true' : 'false');
            const label = this.nextElementSibling;
            if (label && label.classList.contains('iva-toggle-label-nueva')) {
                label.textContent = on ? `ON (${formatPctNueva(IVA_PCT_NUEVA)}%)` : 'OFF';
            }
            validarFormularioItemManual();
        });
    }
};

function getStockUsadoEnOrden(productoId, excluirIndex = -1) {
    if (!productoId) return 0;
    return (window.itemsOrden || []).reduce((acc, it, idx) => {
        if (idx === excluirIndex) return acc;
        if (it.tipo_item === 'REPUESTO' && String(it.producto_id || '') === String(productoId)) {
            return acc + (parseInt(it.cantidad, 10) || 0);
        }
        return acc;
    }, 0);
}

function recalcularItemNueva(item) {
    const qtyRaw = parseInt(item.cantidad, 10);
    const qty = item.tipo_item === 'MANO_OBRA' ? 1 : (Number.isFinite(qtyRaw) && qtyRaw >= 1 ? qtyRaw : 1);
    const price = Math.max(0, Number(item.precio_unitario) || 0);
    const aplica = Number(item.aplica_iva) === 1 ? 1 : 0;
    // El porcentaje de IVA SIEMPRE proviene de la base de datos (table_company_settings.iva)
    const pct = aplica === 1 ? IVA_PCT_NUEVA : 0;
    const subtotal = round2Nueva(qty * price);
    const ivaMonto = aplica === 1 ? round2Nueva(subtotal * (pct / 100)) : 0;
    const total = round2Nueva(subtotal + ivaMonto);

    item.cantidad = qty;
    item.precio_unitario = price;
    item.aplica_iva = aplica;
    item.iva_porcentaje = pct;
    item.subtotal = subtotal;
    item.iva_monto = ivaMonto;
    item.total = total;
    return item;
}

function actualizarFilaVisual(index) {
    const item = window.itemsOrden[index];
    if (!item) return;
    recalcularItemNueva(item);
    const ivaOn = Number(item.aplica_iva) === 1;
    const ivaPct = ivaOn ? Number(item.iva_porcentaje) : 0;

    const row = document.querySelector(`.item-orden-row[data-index="${index}"]`);
    if (row) {
        const cantEl = row.querySelector('.item-cant-display');
        if (cantEl) cantEl.textContent = item.cantidad;

        const precioEl = row.querySelector('.item-precio-display');
        if (precioEl) precioEl.textContent = Number(item.precio_unitario).toFixed(2);

        const subtotalDisplayEl = row.querySelector('.item-subtotal-display');
        if (subtotalDisplayEl) subtotalDisplayEl.textContent = '$' + Number(item.subtotal).toFixed(2);

        const subtotalInputEl = row.querySelector('.item-subtotal-input');
        if (subtotalInputEl) subtotalInputEl.value = Number(item.subtotal).toFixed(2);

        const ivaBadgeEl = row.querySelector('.item-iva-badge');
        if (ivaBadgeEl) ivaBadgeEl.textContent = ivaOn ? `${formatPctNueva(ivaPct)}%` : 'OFF';

        const ivaAmountEl = row.querySelector('.item-iva-amount');
        if (ivaAmountEl) ivaAmountEl.textContent = '$' + Number(item.iva_monto).toFixed(2);

        const totalAmountEl = row.querySelector('.item-total-amount');
        if (totalAmountEl) totalAmountEl.textContent = '$' + Number(item.total).toFixed(2);

        const cantInput = row.querySelector('.item-cantidad');
        const stockDisp = parseInt(item.stock_disponible ?? 0, 10) || 0;
        const tieneStockLimit = item.tipo_item === 'REPUESTO' && Boolean(item.producto_id);
        const maxPermitido = tieneStockLimit ? Math.max(0, stockDisp - getStockUsadoEnOrden(item.producto_id, index)) : Infinity;

        if (cantInput) {
            if (document.activeElement !== cantInput || Number(cantInput.value) !== item.cantidad) {
                cantInput.value = item.cantidad;
            }
            if (tieneStockLimit) {
                cantInput.max = String(maxPermitido);
            }
        }

        const btnMenos = row.querySelector('.btn-qty-minus');
        const btnMas = row.querySelector('.btn-qty-plus');
        if (btnMenos) btnMenos.disabled = (item.tipo_item === 'MANO_OBRA' || item.cantidad <= 1);
        if (btnMas) btnMas.disabled = (item.tipo_item === 'MANO_OBRA' || (tieneStockLimit && item.cantidad >= maxPermitido));

        const stockInfoEl = row.querySelector('.item-stock-info');
        if (stockInfoEl && tieneStockLimit) {
            stockInfoEl.textContent = `Stock máx.: ${maxPermitido}`;
        }

        const switchEl = row.querySelector('.iva-toggle-nueva');
        if (switchEl) {
            switchEl.checked = ivaOn;
            switchEl.setAttribute('aria-checked', ivaOn ? 'true' : 'false');
            const label = switchEl.nextElementSibling;
            if (label && label.classList.contains('iva-toggle-label-nueva')) {
                label.textContent = ivaOn ? `ON (${formatPctNueva(ivaPct)}%)` : 'OFF';
            }
        }
    }

    actualizarTotalesOrden();
}

function aplicarCantidadItemOrden(index, rawValue, esFinal = false) {
    const item = window.itemsOrden[index];
    if (!item || item.tipo_item === 'MANO_OBRA') return;

    const input = document.querySelector(`.item-orden-row[data-index="${index}"] .item-cantidad`);
    const tieneStockLimit = Boolean(item.producto_id);
    const stockTotal = parseInt(item.stock_disponible ?? 0, 10) || 0;
    const maxPermitido = tieneStockLimit ? Math.max(0, stockTotal - getStockUsadoEnOrden(item.producto_id, index)) : Infinity;

    const texto = String(rawValue ?? '').trim();
    if (texto === '' && !esFinal) {
        return;
    }

    const numero = Number(texto);
    if (!Number.isFinite(numero) || numero < 1) {
        item.cantidad = 1;
        if (input) input.value = '1';
        if (texto !== '' && window.AppUtils) {
            AppUtils.showToast('La cantidad mínima permitida es 1', 'warning');
        }
        actualizarFilaVisual(index);
        return;
    }

    let entero = Math.floor(numero);
    if (entero !== numero && window.AppUtils) {
        AppUtils.showToast('La cantidad debe ser un número entero', 'warning');
    }

    if (tieneStockLimit) {
        if (maxPermitido <= 0) {
            item.cantidad = 1;
            if (input) input.value = '1';
            if (window.AppUtils) AppUtils.showToast('Este producto no tiene stock disponible', 'error');
            actualizarFilaVisual(index);
            return;
        }
        if (entero > maxPermitido) {
            entero = maxPermitido;
            if (window.AppUtils) {
                AppUtils.showToast(`No puedes superar el stock disponible (${maxPermitido})`, 'warning');
            }
        }
    }

    item.cantidad = Math.max(1, entero);
    if (input) input.value = String(item.cantidad);
    actualizarFilaVisual(index);
}

window.cambiarCantidadItem = function(index, delta) {
    const item = window.itemsOrden[index];
    if (!item || item.tipo_item === 'MANO_OBRA') return;
    aplicarCantidadItemOrden(index, (parseInt(item.cantidad, 10) || 1) + delta, true);
};

window.toggleItemIVANueva = function(checkbox, index) {
    const item = window.itemsOrden[index];
    if (!item) return;
    const on = Boolean(checkbox.checked);
    item.aplica_iva = on ? 1 : 0;
    item.iva_porcentaje = on ? IVA_PCT_NUEVA : 0;
    actualizarFilaVisual(index);
};

function mostrarFormItemManual(tipo = 'REPUESTO') {
    const form = document.getElementById('form-item-manual');
    const titleEl = document.getElementById('form-item-title');
    const precioInput = document.getElementById('item_precio');
    const cantInput = document.getElementById('item_cantidad');
    const stockBadgeEl = document.getElementById('manual_stock_info');

    form.dataset.producto_id = '';
    form.dataset.proveedor_id = '';
    form.dataset.stock_disponible = '';
    form.dataset.costo_unitario = '0';

    if (titleEl) titleEl.textContent = tipo === 'MANO_OBRA' ? 'Agregar Mano de Obra' : 'Agregar Repuesto Manual';
    document.getElementById('item_tipo').value = tipo;
    document.getElementById('item_condicion').value = tipo === 'MANO_OBRA' ? 'SERVICIO' : 'NUEVO';
    document.getElementById('item_descripcion').value = '';
    if (cantInput) {
        cantInput.value = '1';
        cantInput.min = '1';
        cantInput.step = '1';
        cantInput.removeAttribute('max');
    }
    if (precioInput) {
        precioInput.value = '0';
        precioInput.readOnly = false;
        precioInput.classList.remove('bg-slate-100');
        precioInput.classList.add('bg-white');
    }
    if (stockBadgeEl) stockBadgeEl.textContent = '';
    document.getElementById('item_subtotal_preview').value = '0.00';
    document.getElementById('item_notas').value = '';

    window.montarSwitchIvaManual(0);
    toggleCamposTipoItem();
    form.classList.remove('hidden');
}

function toggleCamposTipoItem() {
    const form = document.getElementById('form-item-manual');
    const esMO = document.getElementById('item_tipo').value === 'MANO_OBRA';
    const cantInput = document.getElementById('item_cantidad');
    const precioInput = document.getElementById('item_precio');
    const condSelect = document.getElementById('item_condicion');
    const precioOrigen = document.getElementById('manual_precio_origen');
    const stockBadgeEl = document.getElementById('manual_stock_info');

    if (esMO) {
        // Si cambia a mano de obra, desvincular producto de inventario
        form.dataset.producto_id = '';
        form.dataset.proveedor_id = '';
        form.dataset.stock_disponible = '';
        form.dataset.costo_unitario = '0';
        if (cantInput) {
            cantInput.disabled = true;
            cantInput.value = '1';
            cantInput.removeAttribute('max');
        }
        if (condSelect) condSelect.value = 'SERVICIO';
        if (stockBadgeEl) stockBadgeEl.textContent = '';
        if (precioInput) {
            precioInput.readOnly = false;
            precioInput.classList.remove('bg-slate-100');
            precioInput.classList.add('bg-white');
        }
        if (precioOrigen) precioOrigen.textContent = '(Manual)';
    } else {
        const esProductoBD = Boolean(form.dataset.producto_id);
        if (cantInput) cantInput.disabled = false;
        if (precioInput) {
            precioInput.readOnly = esProductoBD;
            precioInput.classList.toggle('bg-slate-100', esProductoBD);
            precioInput.classList.toggle('bg-white', !esProductoBD);
        }
        if (precioOrigen) precioOrigen.textContent = esProductoBD ? '(BD)' : '(Manual)';
    }
    validarFormularioItemManual();
}

function normalizarCantidadManual() {
    const form = document.getElementById('form-item-manual');
    const tipo = document.getElementById('item_tipo').value;
    const cantInput = document.getElementById('item_cantidad');
    if (!cantInput || tipo === 'MANO_OBRA') return;

    const esProductoBD = Boolean(form.dataset.producto_id);
    const stockTotal = parseInt(form.dataset.stock_disponible || '0', 10) || 0;
    const stockRestante = esProductoBD ? Math.max(0, stockTotal - getStockUsadoEnOrden(form.dataset.producto_id)) : Infinity;

    let valor = Math.floor(Number(cantInput.value));
    if (!Number.isFinite(valor) || valor < 1) {
        valor = (esProductoBD && stockRestante <= 0) ? 0 : 1;
    } else if (esProductoBD && valor > stockRestante) {
        valor = stockRestante;
    }
    cantInput.value = String(valor);
    validarFormularioItemManual();
}

function validarFormularioItemManual() {
    const form = document.getElementById('form-item-manual');
    const tipo = document.getElementById('item_tipo').value;
    const descripcion = document.getElementById('item_descripcion').value.trim();
    const precio = parseFloat(document.getElementById('item_precio').value) || 0;
    const cantRaw = String(document.getElementById('item_cantidad').value ?? '').trim();
    const cantNum = tipo === 'MANO_OBRA' ? 1 : Number(cantRaw);
    const esEnteroValido = tipo === 'MANO_OBRA' || (cantRaw !== '' && Number.isInteger(cantNum) && cantNum >= 1);
    const cantidadPreview = esEnteroValido ? cantNum : 0;

    const esProductoBD = (tipo === 'REPUESTO' && Boolean(form.dataset.producto_id));
    const stockTotal = parseInt(form.dataset.stock_disponible || '0', 10) || 0;
    const stockRestante = esProductoBD ? Math.max(0, stockTotal - getStockUsadoEnOrden(form.dataset.producto_id)) : Infinity;

    const aplicaIva = document.querySelector('#nueva_item_iva_switch_mount .iva-toggle-nueva')?.checked ? 1 : 0;
    const subtotalPrev = round2Nueva(precio * cantidadPreview);
    const ivaPrev = aplicaIva === 1 ? round2Nueva(subtotalPrev * (IVA_PCT_NUEVA / 100)) : 0;
    const totalPrev = round2Nueva(subtotalPrev + ivaPrev);

    const subInput = document.getElementById('item_subtotal_preview');
    if (subInput) subInput.value = subtotalPrev.toFixed(2);
    const prevSub = document.getElementById('manual_prev_subtotal');
    const prevIvaPct = document.getElementById('manual_prev_iva_pct');
    const prevIva = document.getElementById('manual_prev_iva');
    const prevTot = document.getElementById('manual_prev_total');
    if (prevSub) prevSub.textContent = '$' + subtotalPrev.toFixed(2);
    if (prevIvaPct) prevIvaPct.textContent = aplicaIva === 1 ? formatPctNueva(IVA_PCT_NUEVA) : '0';
    if (prevIva) prevIva.textContent = '$' + ivaPrev.toFixed(2);
    if (prevTot) prevTot.textContent = '$' + totalPrev.toFixed(2);

    const btn = document.getElementById('btnAgregarItemManual');
    const warning = document.getElementById('stockWarningManual');

    let valido = Boolean(descripcion) && precio > 0 && esEnteroValido;
    let msgWarning = '';

    if (tipo === 'REPUESTO' && cantRaw !== '' && (!Number.isInteger(cantNum) || cantNum < 1)) {
        valido = false;
        msgWarning = 'La cantidad debe ser un número entero entre 1 y el stock disponible.';
    } else if (esProductoBD) {
        if (stockTotal <= 0) {
            valido = false;
            msgWarning = 'Este producto no tiene stock disponible (stock: 0).';
        } else if (stockRestante <= 0) {
            valido = false;
            msgWarning = `Ya agregaste todo el stock disponible (${stockTotal}) de este producto en la orden.`;
        } else if (esEnteroValido && cantNum > stockRestante) {
            valido = false;
            msgWarning = `Cantidad (${cantNum}) supera el stock disponible (${stockRestante}). Debe ser un número entre 1 y ${stockRestante}.`;
        }
    }

    if (warning) {
        if (msgWarning) {
            warning.textContent = msgWarning;
            warning.classList.remove('hidden');
        } else {
            warning.textContent = '';
            warning.classList.add('hidden');
        }
    }

    if (btn) {
        btn.disabled = !valido;
        btn.classList.toggle('opacity-50', !valido);
        btn.classList.toggle('cursor-not-allowed', !valido);
    }

    if (typeof actualizarTotalesOrden === 'function') {
        actualizarTotalesOrden();
    }
}

function cerrarFormItemManual() {
    const form = document.getElementById('form-item-manual');
    if (form) {
        form.classList.add('hidden');
        form.dataset.producto_id = '';
        form.dataset.proveedor_id = '';
        form.dataset.stock_disponible = '';
        form.dataset.costo_unitario = '0';
    }
    const warning = document.getElementById('stockWarningManual');
    if (warning) {
        warning.textContent = '';
        warning.classList.add('hidden');
    }
    const btn = document.getElementById('btnAgregarItemManual');
    if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-50', 'cursor-not-allowed');
    }
    if (typeof actualizarTotalesOrden === 'function') {
        actualizarTotalesOrden();
    }
}

function agregarItemManual() {
    const formManual = document.getElementById('form-item-manual');
    const tipo = document.getElementById('item_tipo').value;
    const descripcion = document.getElementById('item_descripcion').value.trim().toUpperCase();
    const precio = parseFloat(document.getElementById('item_precio').value) || 0;
    const productoId = formManual.dataset.producto_id || null;
    const proveedorId = formManual.dataset.proveedor_id || null;
    const stockDisponible = parseInt(formManual.dataset.stock_disponible || '0', 10) || 0;
    const costoUnitarioBD = tipo === 'MANO_OBRA' ? 0 : (parseFloat(formManual.dataset.costo_unitario || '0') || 0);

    if (!descripcion || precio <= 0) {
        return AppUtils.showToast('Complete descripción y monto válido', 'warning');
    }

    const cantRaw = String(document.getElementById('item_cantidad').value ?? '').trim();
    const cantNum = tipo === 'MANO_OBRA' ? 1 : Number(cantRaw);
    if (tipo === 'REPUESTO' && (!Number.isInteger(cantNum) || cantNum < 1)) {
        return AppUtils.showToast('La cantidad debe ser un número entero mayor o igual a 1', 'error');
    }
    const cantidad = cantNum;

    if (tipo === 'REPUESTO' && productoId) {
        const stockRestante = Math.max(0, stockDisponible - getStockUsadoEnOrden(productoId));
        if (stockDisponible <= 0) {
            return AppUtils.showToast('Este producto no tiene stock disponible', 'error');
        }
        if (cantidad > stockRestante) {
            return AppUtils.showToast(`Cantidad debe estar entre 1 y ${stockRestante} (stock disponible)`, 'error');
        }
    }

    const aplicaIva = document.querySelector('#nueva_item_iva_switch_mount .iva-toggle-nueva')?.checked ? 1 : 0;
    window.itemOrdenVisual++;
    const item = {
        orden_visual: window.itemOrdenVisual,
        producto_id: productoId,
        proveedor_id: proveedorId,
        descripcion,
        cantidad,
        precio_unitario: precio,
        costo_unitario: costoUnitarioBD,
        condicion_item: tipo === 'MANO_OBRA' ? 'SERVICIO' : document.getElementById('item_condicion').value,
        tipo_item: tipo,
        aplica_iva: aplicaIva,
        iva_porcentaje: aplicaIva === 1 ? IVA_PCT_NUEVA : 0,
        notas: document.getElementById('item_notas').value.trim().toUpperCase(),
        stock_disponible: stockDisponible
    };
    recalcularItemNueva(item);
    window.itemsOrden.push(item);
    cerrarFormItemManual();
    renderItemsOrden();
    actualizarTotalesOrden();
}

function renderItemsOrden() {
    const c = document.getElementById('items-container');
    if (!c) { console.error('items-container no encontrado'); return; }
    if (!window.itemsOrden.length) {
        c.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic">No hay repuestos/mano de obra agregados.</div>';
        return;
    }
    c.innerHTML = window.itemsOrden.map((item, index) => {
        recalcularItemNueva(item);
        const ivaOn = Number(item.aplica_iva) === 1;
        const ivaPct = ivaOn ? Number(item.iva_porcentaje) : 0;
        const esMO = item.tipo_item === 'MANO_OBRA';
        const tieneStockLimit = (!esMO && Boolean(item.producto_id));
        const stockTotal = parseInt(item.stock_disponible ?? 0, 10) || 0;
        const maxPermitido = tieneStockLimit ? Math.max(0, stockTotal - getStockUsadoEnOrden(item.producto_id, index)) : Infinity;
        const maxAttr = tieneStockLimit ? `max="${maxPermitido}"` : '';
        const stockInfo = tieneStockLimit
            ? `<span class="item-stock-info text-[9px] text-emerald-600 font-semibold">Stock máx.: ${maxPermitido}</span>`
            : '';
        const precioReadonly = (!esMO && Boolean(item.producto_id)) ? 'readonly' : '';
        const precioBg = precioReadonly ? 'bg-slate-100' : 'bg-white';

        return `
            <div class="item-orden-row flex flex-col gap-3 p-3 bg-white border border-slate-200 rounded-xl shadow-sm" data-index="${index}">
                <div class="flex justify-between items-center gap-3 flex-wrap">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-navy-blue truncate">${esMO ? '👨‍🔧' : '🔧'} ${item.descripcion}</p>
                        <p class="text-[11px] text-slate-500">
                            Cant: <strong class="item-cant-display">${item.cantidad}</strong> •
                            P.Unit: $<span class="item-precio-display">${Number(item.precio_unitario).toFixed(2)}</span> •
                            Subtotal: <span class="item-subtotal-display font-semibold">$${Number(item.subtotal).toFixed(2)}</span> •
                            IVA: <span class="item-iva-badge font-semibold">${ivaOn ? formatPctNueva(ivaPct) + '%' : 'OFF'}</span>
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-bold text-emerald-700">IVA: <span class="item-iva-amount">$${Number(item.iva_monto).toFixed(2)}</span></span>
                        <span class="text-sm font-black text-navy-blue">Total: <span class="item-total-amount">$${Number(item.total).toFixed(2)}</span></span>
                        <button type="button" onclick="eliminarItemOrden(${index})" class="text-rose-500 hover:text-rose-700 p-1" title="Eliminar ítem"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-end">
                    <div class="flex flex-col gap-1">
                        <label for="item_cantidad_${index}" class="text-[10px] font-bold text-slate-500 uppercase">Cantidad ${stockInfo}</label>
                        <div class="flex items-center gap-1">
                            <button type="button" class="btn-qty-minus px-2.5 py-2 bg-slate-100 hover:bg-slate-200 disabled:opacity-40 disabled:cursor-not-allowed border rounded-lg text-sm font-black" onclick="cambiarCantidadItem(${index}, -1)" ${(esMO || item.cantidad <= 1) ? 'disabled' : ''}>-</button>
                            <input type="number" id="item_cantidad_${index}" class="item-cantidad w-full p-2 border rounded-lg text-sm text-center font-bold" value="${item.cantidad}" min="1" step="1" ${maxAttr} data-index="${index}" data-stock="${stockTotal}" ${esMO ? 'disabled' : ''}>
                            <button type="button" class="btn-qty-plus px-2.5 py-2 bg-slate-100 hover:bg-slate-200 disabled:opacity-40 disabled:cursor-not-allowed border rounded-lg text-sm font-black" onclick="cambiarCantidadItem(${index}, 1)" ${(esMO || (tieneStockLimit && item.cantidad >= maxPermitido)) ? 'disabled' : ''}>+</button>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="item_precio_${index}" class="text-[10px] font-bold text-slate-500 uppercase">Precio Unit. <span class="text-[9px] text-emerald-600">${precioReadonly ? '(BD)' : '(Manual)'}</span></label>
                        <input type="number" id="item_precio_${index}" class="item-precio no-spinners w-full p-2 border rounded-lg text-sm text-right ${precioBg} font-bold" value="${Number(item.precio_unitario).toFixed(2)}" step="0.01" min="0" data-index="${index}" ${precioReadonly}>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-[10px] font-bold text-slate-500 uppercase">Subtotal Línea <span class="text-[9px] text-emerald-600">(Calc)</span></label>
                        <input type="number" class="item-subtotal-input no-spinners w-full p-2 border rounded-lg text-sm text-right bg-slate-100 font-bold" value="${Number(item.subtotal).toFixed(2)}" readonly>
                    </div>
                    <div class="flex flex-col gap-1 items-start">
                        <label class="text-[10px] font-bold text-slate-500 uppercase">IVA <span class="text-[9px] text-emerald-600">(BD: ${formatPctNueva(IVA_PCT_NUEVA)}%)</span></label>
                        <div class="py-1">${renderSwitchNueva(index, item.aplica_iva)}</div>
                    </div>
                </div>
            </div>`;
    }).join('');

    // Event delegation centralizada y sin duplicados
    if (window._itemsInputHandler) c.removeEventListener('input', window._itemsInputHandler);
    if (window._itemsChangeHandler) c.removeEventListener('change', window._itemsChangeHandler);
    if (window._ivaSwitchHandler) c.removeEventListener('change', window._ivaSwitchHandler);

    window._itemsInputHandler = function(e) {
        const target = e.target;
        if (target.matches('.item-cantidad')) {
            const index = parseInt(target.dataset.index, 10);
            aplicarCantidadItemOrden(index, target.value, false);
            return;
        }
        if (target.matches('.item-precio') && !target.readOnly) {
            const index = parseInt(target.dataset.index, 10);
            const item = window.itemsOrden[index];
            if (!item) return;
            item.precio_unitario = Math.max(0, parseFloat(target.value) || 0);
            actualizarFilaVisual(index);
        }
    };
    c.addEventListener('input', window._itemsInputHandler);

    window._itemsChangeHandler = function(e) {
        const target = e.target;
        if (target.matches('.item-cantidad')) {
            const index = parseInt(target.dataset.index, 10);
            aplicarCantidadItemOrden(index, target.value, true);
            return;
        }
        if (target.matches('.item-precio') && !target.readOnly) {
            const index = parseInt(target.dataset.index, 10);
            const item = window.itemsOrden[index];
            if (!item) return;
            item.precio_unitario = Math.max(0, parseFloat(target.value) || 0);
            target.value = item.precio_unitario.toFixed(2);
            actualizarFilaVisual(index);
        }
    };
    c.addEventListener('change', window._itemsChangeHandler);

    window._ivaSwitchHandler = function(e) {
        const toggle = e.target.closest('.iva-toggle-nueva');
        if (!toggle) return;
        const index = parseInt(toggle.dataset.index, 10);
        const item = window.itemsOrden[index];
        if (!item) return;
        const on = Boolean(toggle.checked);
        item.aplica_iva = on ? 1 : 0;
        item.iva_porcentaje = on ? IVA_PCT_NUEVA : 0;
        actualizarFilaVisual(index);
    };
    c.addEventListener('change', window._ivaSwitchHandler);

    if (window.lucide) lucide.createIcons();
}

function actualizarTotalesOrden() {
    let repSub = 0, moSub = 0, iva = 0;
    window.itemsOrden.forEach(item => {
        recalcularItemNueva(item);
        if (item.tipo_item === 'REPUESTO') repSub = round2Nueva(repSub + item.subtotal);
        else moSub = round2Nueva(moSub + item.subtotal);
        iva = round2Nueva(iva + item.iva_monto);
    });

    // Vista previa en vivo del ítem abierto en el formulario (pendiente de agregar)
    let incluyePreview = false;
    const formManual = document.getElementById('form-item-manual');
    if (formManual && !formManual.classList.contains('hidden')) {
        const tipoPrev = document.getElementById('item_tipo')?.value || 'REPUESTO';
        const precioPrev = parseFloat(document.getElementById('item_precio')?.value) || 0;
        const cantRawPrev = String(document.getElementById('item_cantidad')?.value ?? '').trim();
        const cantNumPrev = tipoPrev === 'MANO_OBRA' ? 1 : Number(cantRawPrev);
        const cantValidaPrev = tipoPrev === 'MANO_OBRA' || (cantRawPrev !== '' && Number.isInteger(cantNumPrev) && cantNumPrev >= 1);

        if (precioPrev > 0 && cantValidaPrev) {
            const aplicaPrev = document.querySelector('#nueva_item_iva_switch_mount .iva-toggle-nueva')?.checked ? 1 : 0;
            const subPrev = round2Nueva(precioPrev * cantNumPrev);
            const ivaPrev = aplicaPrev === 1 ? round2Nueva(subPrev * (IVA_PCT_NUEVA / 100)) : 0;

            if (tipoPrev === 'REPUESTO') repSub = round2Nueva(repSub + subPrev);
            else moSub = round2Nueva(moSub + subPrev);
            iva = round2Nueva(iva + ivaPrev);
            incluyePreview = true;
        }
    }

    const previewNota = document.getElementById('resumen-preview-nota');
    if (previewNota) {
        previewNota.classList.toggle('hidden', !incluyePreview);
    }

    const subtotalBase = round2Nueva(repSub + moSub);
    const totalGeneral = round2Nueva(subtotalBase + iva);

    const repEl = document.getElementById('total-repuestos');
    const moEl = document.getElementById('total-mano-obra');
    const baseEl = document.getElementById('total-subtotal-base');
    const ivaEl = document.getElementById('total-iva');
    const genEl = document.getElementById('total-general');

    if (repEl) repEl.textContent = '$' + repSub.toFixed(2);
    if (moEl) moEl.textContent = '$' + moSub.toFixed(2);
    if (baseEl) baseEl.textContent = '$' + subtotalBase.toFixed(2);
    if (ivaEl) ivaEl.textContent = '$' + iva.toFixed(2);
    if (genEl) genEl.textContent = '$' + totalGeneral.toFixed(2);
}

function eliminarItemOrden(index) {
    window.itemsOrden.splice(index, 1);
    window.itemsOrden.forEach((it, i) => it.orden_visual = i + 1);
    window.itemOrdenVisual = window.itemsOrden.length;
    renderItemsOrden();
    actualizarTotalesOrden();
}

document.addEventListener('DOMContentLoaded', () => {
    renderItemsOrden();
    actualizarTotalesOrden();
});

function agregarFilaChecklist() {
    const c = document.getElementById('checklist-container');
    const div = document.createElement('div');
    div.className = 'flex flex-col gap-1 p-3 bg-slate-50 rounded-xl border';
    div.innerHTML = `<input type="text" class="text-xs font-black bg-transparent outline-none checklist-item-name" placeholder="Item" oninput="this.value = this.value.toUpperCase()"><input type="text" class="text-[10px] bg-transparent outline-none checklist-item-note" placeholder="Nota" oninput="this.value = this.value.toUpperCase()">`;
    c.appendChild(div);
}
function agregarFilaServicio() {
    const c = document.getElementById('servicios-container');
    const n = c.querySelectorAll('.servicio-row').length + 1;
    const div = document.createElement('div');
    div.className = 'servicio-row flex items-center gap-2 p-3 bg-blue-50 rounded-xl border border-blue-100';
    div.innerHTML = `<span class="text-xs font-black text-blue-700 bg-blue-100 px-2 py-0.5 rounded" data-orden="${n}">${n}</span><textarea class="text-xs font-medium bg-transparent outline-none flex-1 resize-none servicio-descripcion" rows="1" oninput="this.value = this.value.toUpperCase()"></textarea><button type="button" onclick="this.parentElement.remove()" class="text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>`;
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

    // Validación final de cantidades y stock antes de enviar
    const acumuladoPorProducto = {};
    for (let i = 0; i < window.itemsOrden.length; i++) {
        const it = window.itemsOrden[i];
        recalcularItemNueva(it);
        if (it.tipo_item === 'REPUESTO') {
            if (!Number.isInteger(it.cantidad) || it.cantidad < 1) {
                AppUtils.showToast(`Cantidad inválida en "${it.descripcion}". Debe ser un entero mayor o igual a 1.`, 'error');
                return;
            }
            if (it.producto_id) {
                const stockDisp = parseInt(it.stock_disponible ?? 0, 10) || 0;
                acumuladoPorProducto[it.producto_id] = (acumuladoPorProducto[it.producto_id] || 0) + it.cantidad;
                if (stockDisp <= 0 || acumuladoPorProducto[it.producto_id] > stockDisp) {
                    AppUtils.showToast(`Cantidad solicitada supera el stock disponible (${stockDisp}) para "${it.descripcion}".`, 'error');
                    return;
                }
            }
        }
    }

    const kmRaw = String(formData.get('kilometraje') ?? '').trim();
    if (kmRaw === '' || Number(kmRaw) < 0 || !Number.isInteger(Number(kmRaw))) {
        AppUtils.showToast('Ingrese un kilometraje válido (número entero mayor o igual a 0).', 'error');
        document.getElementById('inputKilometraje')?.focus();
        return;
    }

    const tieneIva = window.itemsOrden.some(it => Number(it.aplica_iva) === 1);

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
        iva_activo: tieneIva ? 1 : 0,
        es_ajustable: document.getElementById('chk_es_ajustable')?.checked ? 1 : 0,
        presupuesto_activo_id: window.presupuestoSeleccionadoId || null,
        csrf_token: window.CSRF_TOKEN
    };

    try {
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
            window.ultimoKmVehiculo = null;
            document.getElementById('ultimo_km_info')?.classList.add('hidden');
            document.getElementById('km_warning')?.classList.add('hidden');
            cerrarFormItemManual();
            renderItemsOrden();
            actualizarTotalesOrden();
            this.reset();
        } else {
            AppUtils.showToast(res.error || res.mensaje || 'Error al guardar', 'error');
        }
    } catch (err) {
        console.error('Error guardando orden:', err);
        AppUtils.showToast('Error de comunicación al guardar la orden', 'error');
    }
});
</script>