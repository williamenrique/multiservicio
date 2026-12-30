<?php
// Vista: taller/editar_orden.php
if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}
$ivaEmpresa = class_exists('IvaHelper') ? IvaHelper::getRate() : 0.0;
if ($ivaEmpresa <= 0 && isset($empresa) && isset($empresa->iva) && $empresa->iva !== null) {
    $ivaEmpresa = (float)str_replace(',', '.', $empresa->iva);
}
?>
<style>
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
<script>
// Definir URLROOT globalmente (fallback si la constante PHP no está disponible)
window.URLROOT = '<?php echo defined('URLROOT') ? URLROOT : ''; ?>';

// Si vino vacío de PHP, intentarlo desde la URL actual (solo en desarrollo/local)
if (!window.URLROOT || window.URLROOT === '') {
    const pathParts = window.location.pathname.split('/').filter(p => p.length > 0);
    const base = window.location.protocol + '//' + window.location.host;
    window.URLROOT = base + (pathParts.length > 0 ? '/' + pathParts.slice(0, -1).join('/') : '');
}

window.IVA_RATE = <?php echo (float)$ivaEmpresa / 100; ?>;
window.IVA_EMP_PCT = <?php echo json_encode($ivaEmpresa); ?>;
window.CSRF_TOKEN_ORDEN = <?php echo json_encode(trim((string)($_SESSION['csrf_token'] ?? '')), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

// Inicializar items de la orden desde los datos del PHP (mismo formato que detalle_orden.js)
window.itemsOrden = [
<?php foreach ($orden->repuestos as $index => $rep): ?>
    <?php
        $aplicaIvaVal = (int)($rep->aplica_iva ?? 0) === 1 ? 1 : 0;
        $ivaPctVal = $aplicaIvaVal === 1 ? (float)($rep->iva_porcentaje ?? $ivaEmpresa) : 0.0;
    ?>
    {
        orden_visual: <?php echo $index + 1; ?>,
        producto_id: <?php echo $rep->producto_id ?? 'null'; ?>,
        proveedor_id: <?php echo $rep->proveedor_id ? "'" . addslashes($rep->proveedor_id) . "'" : 'null'; ?>,
        descripcion: "<?php echo addslashes($rep->descripcion); ?>",
        cantidad: <?php echo (int)$rep->cantidad; ?>,
        precio_unitario: <?php echo (float)$rep->precio_unitario; ?>,
        costo_unitario: <?php echo (float)($rep->costo_unitario ?? 0); ?>,
        condicion_item: "<?php echo addslashes($rep->condicion_item ?? 'NUEVO'); ?>",
        tipo_item: "<?php echo addslashes($rep->tipo_item); ?>",
        aplica_iva: <?php echo $aplicaIvaVal; ?>,
        iva_porcentaje: <?php echo $ivaPctVal; ?>,
        iva_monto: 0,
        subtotal: 0,
        total: 0,
        notas: "<?php echo addslashes($rep->notas ?? ''); ?>",
        stock_disponible: <?php echo (int)($rep->stock_disponible ?? 0); ?>
    },
<?php endforeach; ?>
];
window.itemOrdenVisual = window.itemsOrden.length;

// Función para renderizar el switch IVA en el DOM
function renderSwitchEditar(index, aplicaIva) {
    const on = Number(aplicaIva) === 1;
    return `
        <div class="iva-toggle-group" role="group" aria-label="Aplicar IVA">
            <label class="iva-toggle-wrapper">
                <input type="checkbox" role="switch" class="iva-toggle"
                       aria-checked="${on ? 'true' : 'false'}"
                       ${on ? 'checked' : ''}
                       data-index="${index}"
                       onchange="toggleItemIVAEditar(this, ${index})">
                <span class="iva-toggle-label">${on ? 'ON' : 'OFF'}</span>
            </label>
        </div>`;
}

// Inicializar switches IVA después de cargar los items
document.addEventListener('DOMContentLoaded', () => {
    const ivaSwitches = document.querySelectorAll('.iva-toggle');
    ivaSwitches.forEach((switchEl, index) => {
        const item = window.itemsOrden[index];
        if (!item) return;
        const aplica = item.aplica_iva === 1 || item.aplica_iva === true;
        switchEl.checked = aplica;
        switchEl.setAttribute('aria-checked', aplica ? 'true' : 'false');
        // Actualizar label visual
        if (aplica) {
            switchEl.style.backgroundColor = 'var(--neon-green, #39FF14)';
            switchEl.style.borderColor = 'var(--neon-green, #39FF14)';
        } else {
            switchEl.style.backgroundColor = 'var(--navy-blue, #0f172a)';
            switchEl.style.borderColor = 'var(--navy-blue, #0f172a)';
        }
    });

    // Sincronizar switches visuales con los datos de memoria
    window.syncSwitchVisual = function(checkbox) {
        const index = parseInt(checkbox.dataset.index);
        const item = window.itemsOrden[index];
        if (!item) return;
        const on = Boolean(checkbox.checked);
        item.aplica_iva = on ? 1 : 0;
        item.iva_porcentaje = on ? (parseFloat(item.iva_porcentaje) > 0 ? parseFloat(item.iva_porcentaje) : IVA_PCT_ORDEN) : 0;
        // Forzar recálculo visual
        recalcularItemEditar(item);
        renderItemsOrden();
        actualizarTotalesOrden();
    };
});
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
            <a href="<?php echo URLROOT; ?>/taller" class="text-gray-400 hover:text-white transition-colors" title="Volver"><i data-lucide="arrow-left" class="w-8 h-8"></i></a>
            <div>
                <h2 class="text-2xl font-bold text-white flex items-center gap-2">
                    <i data-lucide="edit" class="text-yellow-400"></i> Editar Orden #<?php echo str_pad($orden->id, 6, '0', STR_PAD_LEFT); ?>
                </h2>
                <p class="text-gray-400"><?php echo htmlspecialchars($orden->cliente_nombre); ?> • <?php echo htmlspecialchars($orden->placa); ?> • <?php echo htmlspecialchars($orden->marca . ' ' . $orden->modelo); ?></p>
            </div>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="imprimirOrden()" class="bg-slate-600 text-white px-4 py-2 rounded-lg font-bold">Imprimir</button>
            <button type="button" onclick="imprimirOrdenSinCostos()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-bold">Imprimir Sin Costos</button>
        </div>
    </div>

    <form id="formEditarOrden" class="grid grid-cols-1 lg:grid-cols-3 gap-6" onsubmit="return manejarGuardarOrden(event)">
        <input type="hidden" name="orden_id" value="<?php echo $orden->id; ?>">

        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Información del Vehículo</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Placa *</label>
                        <input type="text" name="placa" id="inputPlaca" required class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 font-bold text-navy-blue" value="<?php echo htmlspecialchars($orden->placa); ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Marca *</label>
                        <input type="text" name="marca" required class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" value="<?php echo htmlspecialchars($orden->marca); ?>" oninput="this.value = this.value.toUpperCase()">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Modelo *</label>
                        <input type="text" name="modelo" required class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" value="<?php echo htmlspecialchars($orden->modelo); ?>" oninput="this.value = this.value.toUpperCase()">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Año / Color</label>
                        <div class="flex gap-2">
                            <input type="number" name="anio" class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" value="<?php echo htmlspecialchars($orden->anio ?? ''); ?>">
                            <input type="text" name="color" class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" value="<?php echo htmlspecialchars($orden->color ?? ''); ?>" oninput="this.value = this.value.toUpperCase()">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Kilometraje *</label>
                        <input type="number" name="kilometraje" required class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" value="<?php echo htmlspecialchars($orden->kilometraje); ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Combustible</label>
                        <select name="nivel_combustible" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2">
                            <?php foreach (['E', '1/4', '1/2', '3/4', 'F'] as $lvl): ?>
                            <option value="<?php echo $lvl; ?>" <?php echo $orden->nivel_combustible === $lvl ? 'selected' : ''; ?>><?php echo $lvl; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Entrega Estimada</label>
                        <input type="datetime-local" name="fecha_entrega" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" value="<?php echo $orden->fecha_entrega_estimada ? date('Y-m-d\TH:i', strtotime($orden->fecha_entrega_estimada)) : ''; ?>">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Mecánico Asignado</label>
                        <select name="mecanico_id" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 font-bold text-navy-blue">
                            <option value="">-- SIN ASIGNAR --</option>
                            <?php foreach ($staff as $s): ?>
                            <option value="<?php echo $s->id; ?>" <?php echo $orden->mecanico_id == $s->id ? 'selected' : ''; ?>><?php echo $s->nombre; ?> (<?php echo $s->cargo; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4">
                    <textarea name="observaciones_entrada" rows="3" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" placeholder="Motivo de ingreso" oninput="this.value = this.value.toUpperCase()"><?php echo htmlspecialchars($orden->diagnostico_entrada ?? ''); ?></textarea>
                    <textarea name="observaciones" rows="2" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" placeholder="Observaciones" oninput="this.value = this.value.toUpperCase()"><?php echo htmlspecialchars($orden->observaciones ?? ''); ?></textarea>
                    <textarea name="diagnostico_salida" rows="2" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2" placeholder="Diagnóstico salida" oninput="this.value = this.value.toUpperCase()"><?php echo htmlspecialchars($orden->diagnostico_salida ?? ''); ?></textarea>
                </div>

                <!-- Servicios -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-3 border-b pb-2">
                        <h3 class="text-lg font-bold text-slate-800">Servicios / Revisiones</h3>
                        <button type="button" onclick="agregarFilaServicio()" class="text-xs bg-blue-600 text-white px-2.5 py-1 rounded-lg font-bold">+ Agregar Servicio</button>
                    </div>
                    <div id="servicios-container" class="space-y-2">
                        <?php foreach ($orden->servicios as $index => $serv): ?>
                        <div class="servicio-row flex items-center gap-2 p-3 bg-blue-50 rounded-xl border border-blue-100">
                            <span class="text-xs font-black text-blue-700 bg-blue-100 px-2 py-0.5 rounded" data-orden="<?php echo $index + 1; ?>"><?php echo $index + 1; ?></span>
                            <textarea class="text-xs font-medium text-navy-blue bg-transparent outline-none flex-1 resize-none servicio-descripcion" rows="1" oninput="this.value = this.value.toUpperCase()"><?php echo htmlspecialchars($serv->descripcion); ?></textarea>
                            <button type="button" onclick="eliminarFilaServicio(this)" class="text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Repuestos y Mano de Obra -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-3 border-b pb-2 flex-wrap gap-2">
                        <h3 class="text-lg font-bold text-slate-800">Repuestos y Mano de Obra</h3>
                        <div class="flex gap-2 items-center">
                            <label class="flex items-center gap-2 text-xs cursor-pointer mr-2">
                                <input type="checkbox" id="chk_es_ajustable" name="es_ajustable" <?php echo $orden->es_ajustable ? 'checked' : ''; ?>>
                                <span>Orden ajustable</span>
                            </label>
                            <button type="button" onclick="mostrarFormItemManual('REPUESTO')" class="text-xs bg-purple-600 text-white px-2.5 py-1 rounded-lg font-bold">+ Repuesto</button>
                            <button type="button" onclick="mostrarFormItemManual('MANO_OBRA')" class="text-xs bg-blue-600 text-white px-2.5 py-1 rounded-lg font-bold">+ Mano de Obra</button>
                        </div>
                    </div>

                    <div class="mb-4 relative">
                        <input type="text" id="buscarRepuestoOS" placeholder="Buscar repuesto..." class="w-full px-4 py-2 bg-white border border-slate-200 rounded-lg text-sm" oninput="this.value = this.value.toUpperCase()">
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
                                <option value="NUEVO">Nuevo</option>
                                <option value="USADO">Usado</option>
                                <option value="SERVICIO">Servicio</option>
                            </select>
                        </div>
                        <input type="text" id="item_descripcion" placeholder="Descripción *" class="w-full bg-white border rounded-lg px-3 py-2 text-sm uppercase" oninput="this.value = this.value.toUpperCase(); validarFormularioItemManualEditar();">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-start">
                            <div class="flex flex-col gap-1">
                                <label for="item_cantidad" class="text-[10px] font-bold text-slate-500 uppercase">Cantidad <span id="manual_stock_info" class="text-[9px] text-emerald-600"></span></label>
                                <input type="number" id="item_cantidad" value="1" min="1" step="1" class="bg-white border rounded-lg px-3 py-2 text-sm text-center font-bold" oninput="validarFormularioItemManualEditar()">
                            </div>
                            <div class="flex flex-col gap-1">
                                <label for="item_precio" class="text-[10px] font-bold text-slate-500 uppercase">Precio Unit. <span id="manual_precio_origen" class="text-[9px] text-emerald-600">(Manual)</span></label>
                                <input type="number" id="item_precio" value="0" min="0" step="0.01" class="no-spinners bg-white border rounded-lg px-3 py-2 text-sm text-right font-bold" oninput="validarFormularioItemManualEditar()">
                            </div>
                            <div class="flex flex-col gap-1">
                                <label for="item_subtotal_preview" class="text-[10px] font-bold text-slate-500 uppercase">Subtotal Línea <span class="text-[9px] text-emerald-600">(Calc)</span></label>
                                <input type="number" id="item_subtotal_preview" value="0.00" step="0.01" class="no-spinners bg-slate-100 border rounded-lg px-3 py-2 text-sm text-right font-bold" readonly>
                            </div>
                            <div class="flex flex-col gap-1 items-start">
                                <label class="text-[10px] font-bold text-slate-500 uppercase">IVA <span class="text-[9px] text-emerald-600">(BD: <?php echo rtrim(rtrim(number_format((float)$ivaEmpresa, 2, '.', ''), '0'), '.'); ?>%)</span></label>
                                <div id="form_item_iva_switch_mount" class="pt-1"></div>
                            </div>
                        </div>
                        <div class="flex flex-wrap justify-between items-center gap-2 text-[11px] bg-white border border-purple-200 rounded-lg px-3 py-2 text-slate-600">
                            <span>Subtotal: <strong id="manual_prev_subtotal">$0.00</strong></span>
                            <span>IVA (<span id="manual_prev_iva_pct"><?php echo rtrim(rtrim(number_format((float)$ivaEmpresa, 2, '.', ''), '0'), '.'); ?></span>%): <strong id="manual_prev_iva">$0.00</strong></span>
                            <span class="text-navy-blue">Total Línea: <strong id="manual_prev_total">$0.00</strong></span>
                        </div>
                        <input type="text" id="item_notas" placeholder="Notas..." class="w-full bg-white border rounded-lg px-3 py-2 text-sm uppercase">
                        <button type="button" id="btnAgregarItemManualEditar" onclick="agregarItemManual()" class="w-full bg-purple-600 text-white py-2 rounded-lg font-bold uppercase opacity-50 cursor-not-allowed" disabled>Agregar a la Orden</button>
                        <p id="stockWarningManualEditar" class="text-[11px] text-rose-600 font-bold hidden"></p>
                    </div>

                    <div id="items-container" class="space-y-2"></div>

                    <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2 text-sm">
                        <p id="resumen-preview-nota-editar" class="hidden text-[11px] font-bold text-purple-700 bg-purple-50 border border-purple-200 rounded-lg px-3 py-1.5">Vista previa en vivo: incluye el ítem actual pendiente de agregar a la orden.</p>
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
                <div id="checklist-container" class="space-y-2">
                    <?php foreach ($orden->checklist as $item): ?>
                    <div class="flex flex-col gap-1 p-3 bg-slate-50 rounded-xl border">
                        <div class="flex justify-between items-center">
                            <input type="text" class="text-xs font-black text-navy-blue bg-transparent outline-none flex-1 checklist-item-name" value="<?php echo htmlspecialchars($item->item); ?>" oninput="this.value = this.value.toUpperCase()">
                            <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </div>
                        <input type="text" class="text-[10px] w-full bg-transparent outline-none checklist-item-note" value="<?php echo htmlspecialchars($item->observacion ?? ''); ?>" oninput="this.value = this.value.toUpperCase()">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="button" onclick="window.location.href='<?php echo URLROOT; ?>/taller'" style="background-color: #e2e8f0; color: #0f1720; font-weight: bold;" class="flex-1 py-3 rounded-xl">Cancelar</button>
                <button type="submit" style="background-color: #f59e0b; color: white; font-weight: bold;" class="flex-1 py-3 rounded-xl shadow-lg">Guardar Cambios</button>
            </div>
        </div>
    </form>
</div>

<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script src="<?php echo URL_JS; ?>taller_editar_orden.js"></script>
<script>
// Función para mostrar notificaciones (similar a la de taller_detalle_orden.js)
function notify(msg, type = 'info') {
    if (typeof AppUtils !== 'undefined' && typeof AppUtils.showToast === 'function') {
        AppUtils.showToast(msg, type);
        return;
    }
    if (type === 'error') {
        console.error(msg);
    } else {
        console.log(msg);
    }
    // Fallback: crear un toast simple
    const toast = document.createElement('div');
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.padding = '10px 20px';
    toast.style.background = type === 'success' ? '#10b981' : '#ef4444';
    toast.style.color = 'white';
    toast.style.borderRadius = '8px';
    toast.style.zIndex = '9999';
    toast.textContent = msg;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

const IVA_PCT_ORDEN = Number(window.IVA_EMP_PCT || 0);
window.itemsOrden = [
<?php foreach ($orden->repuestos as $index => $rep): ?>
    <?php
        $aplicaIvaVal = (int)($rep->aplica_iva ?? 0) === 1 ? 1 : 0;
        $ivaPctVal = $aplicaIvaVal === 1 ? (float)($rep->iva_porcentaje ?? $ivaEmpresa) : 0.0;
    ?>
    {
        orden_visual: <?php echo $index + 1; ?>,
        producto_id: <?php echo $rep->producto_id ?? 'null'; ?>,
        proveedor_id: <?php echo $rep->proveedor_id ? "'" . addslashes($rep->proveedor_id) . "'" : 'null'; ?>,
        descripcion: "<?php echo addslashes($rep->descripcion); ?>",
        cantidad: <?php echo (int)$rep->cantidad; ?>,
        precio_unitario: <?php echo (float)$rep->precio_unitario; ?>,
        costo_unitario: <?php echo (float)($rep->costo_unitario ?? 0); ?>,
        condicion_item: "<?php echo addslashes($rep->condicion_item ?? 'NUEVO'); ?>",
        tipo_item: "<?php echo addslashes($rep->tipo_item); ?>",
        aplica_iva: <?php echo $aplicaIvaVal; ?>,
        iva_porcentaje: <?php echo $ivaPctVal; ?>,
        iva_monto: 0,
        subtotal: 0,
        total: 0,
        notas: "<?php echo addslashes($rep->notas ?? ''); ?>",
        stock_disponible: <?php echo (int)($rep->stock_disponible ?? 0); ?>
    },
<?php endforeach; ?>
];
window.itemOrdenVisual = window.itemsOrden.length;

// Manejar el guardado de la orden con indicador de carga
async function manejarGuardarOrden(event) {
    event.preventDefault();
    
    const submitBtn = document.querySelector('button[type="submit"]');
    const originalBtnHtml = submitBtn.innerHTML;
    
    // Mostrar indicador de carga
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i data-lucide="loader2" class="w-4 h-4 rotate-spin mr-2"></i> Guardando...';
    submitBtn.style.backgroundColor = '#6b7280';
    
    try {
        const form = event.target;
        const formData = new FormData(form);
        
        // Añadir itemsOrden como dato oculto JSON
        const itemsJson = JSON.stringify(window.itemsOrden);
        formData.append('items_orden_json', itemsJson);
        
        // Añadir token CSRF para validación del servidor
        formData.append('csrf_token', window.CSRF_TOKEN_ORDEN);
        
        const resp = await fetch(`${URLROOT}/orden/guardarEdicion`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        // Intentar parsear la respuesta como JSON, manejando errores de red
        let data;
        try {
            data = await resp.json();
        } catch (e) {
            // La respuesta no es JSON (puede ser HTML de error o redirección)
            const text = await resp.text();
            console.error('Respuesta no JSON:', text);
            notify('Error: Respuesta del servidor inválida', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
            submitBtn.style.backgroundColor = '#f59e0b';
            return;
        }
        
        if (data.success) {
            notify(data.mensaje || 'Orden guardada correctamente', 'success');
            // No recargar la página - mantener el estado actual (incluyendo el IVA activado por el usuario)
            // El servidor ya procesó los cambios, solo mostramos la notificación
        } else {
            notify(data.mensaje || 'Error al guardar la orden', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
            submitBtn.style.backgroundColor = '#f59e0b';
        }
    } catch (err) {
        console.error('Error guardando orden:', err);
        // Verificar si es un error de red específico
        if (err.message && err.message.includes('NetworkError')) {
            notify('Error de conexión: No se pudo contactar al servidor. Verifique su conexión a internet e intente nuevamente.', 'error');
        } else {
            notify('Error guardando la orden: ' + (err.message || 'Error desconocido'), 'error');
        }
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnHtml;
        submitBtn.style.backgroundColor = '#f59e0b';
    }
}

function round2Editar(value) {
    return Math.round((Number(value || 0) + Number.EPSILON) * 100) / 100;
}

function formatPctEditar(value) {
    const num = Number(value || 0);
    return Number.isInteger(num) ? String(num) : num.toFixed(2).replace(/\.?0+$/, '');
}

function getStockUsadoEnOrdenEditar(productoId, excluirIndex = -1) {
    if (!productoId) return 0;
    return (window.itemsOrden || []).reduce((acc, it, idx) => {
        if (idx === excluirIndex) return acc;
        if (it.tipo_item === 'REPUESTO' && String(it.producto_id || '') === String(productoId)) {
            return acc + (parseInt(it.cantidad, 10) || 0);
        }
        return acc;
    }, 0);
}

function recalcularItemEditar(item) {
    const qtyRaw = parseInt(item.cantidad, 10);
    const qty = item.tipo_item === 'MANO_OBRA' ? 1 : (Number.isFinite(qtyRaw) && qtyRaw >= 1 ? qtyRaw : 1);
    const price = Math.max(0, Number(item.precio_unitario) || 0);
    const aplica = Number(item.aplica_iva) === 1 ? 1 : 0;
    const pct = aplica === 1 ? IVA_PCT_ORDEN : 0;
    const subtotal = round2Editar(qty * price);
    const ivaMonto = aplica === 1 ? round2Editar(subtotal * (pct / 100)) : 0;
    item.cantidad = qty;
    item.precio_unitario = price;
    item.aplica_iva = aplica;
    item.iva_porcentaje = pct;
    item.subtotal = subtotal;
    item.iva_monto = ivaMonto;
    item.total = round2Editar(subtotal + ivaMonto);
}

function renderSwitchEditar(index, aplicaIva) {
    const on = Number(aplicaIva) === 1;
    const labelText = on ? `ON (${formatPctEditar(IVA_PCT_ORDEN)}%)` : 'OFF';
    return `
        <div class="iva-toggle-group" role="group" aria-label="Aplicar IVA desde base de datos">
            <label class="iva-toggle-wrapper">
                <input type="checkbox" role="switch" class="iva-toggle"
                       aria-checked="${on ? 'true' : 'false'}"
                       ${on ? 'checked' : ''}
                       onchange="toggleItemIVAEditar(this, ${index})">
                <span class="iva-toggle-label">${labelText}</span>
            </label>
        </div>`;
}

window.montarSwitchIvaEditarManual = function(aplicaIva = 0) {
    const mount = document.getElementById('form_item_iva_switch_mount');
    if (!mount) return;
    const on = Number(aplicaIva) === 1;
    const labelText = on ? `ON (${formatPctEditar(IVA_PCT_ORDEN)}%)` : 'OFF';
    mount.innerHTML = `
        <div class="iva-toggle-group" role="group" aria-label="Aplicar IVA desde base de datos">
            <label class="iva-toggle-wrapper">
                <input type="checkbox" role="switch" class="iva-toggle"
                       aria-checked="${on ? 'true' : 'false'}"
                       ${on ? 'checked' : ''}>
                <span class="iva-toggle-label">${labelText}</span>
            </label>
        </div>`;
    const toggle = mount.querySelector('.iva-toggle');
    if (toggle) {
        toggle.addEventListener('change', function() {
            const checked = Boolean(this.checked);
            this.setAttribute('aria-checked', checked ? 'true' : 'false');
            const lbl = this.nextElementSibling;
            if (lbl) lbl.textContent = checked ? `ON (${formatPctEditar(IVA_PCT_ORDEN)}%)` : 'OFF';
            validarFormularioItemManualEditar();
        });
    }
};

window.toggleItemIVAEditar = function(checkbox, index) {
    const item = window.itemsOrden[index];
    if (!item) return;
    const on = Boolean(checkbox.checked);
    item.aplica_iva = on ? 1 : 0;
    item.iva_porcentaje = on ? IVA_PCT_ORDEN : 0;
    recalcularItemEditar(item);
    renderItemsOrden();
    actualizarTotalesOrden();
};

function renderItemsOrden() {
    const container = document.getElementById('items-container');
    if (!container) return;
    if (!window.itemsOrden.length) {
        container.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic">No hay repuestos/mano de obra agregados.</div>';
        return;
    }
    container.innerHTML = window.itemsOrden.map((item, index) => {
        recalcularItemEditar(item);
        const ivaOn = Number(item.aplica_iva) === 1;
        const ivaPct = ivaOn ? Number(item.iva_porcentaje) : 0;
        const esMO = item.tipo_item === 'MANO_OBRA';
        const tieneStockLimit = !esMO && Boolean(item.producto_id);
        const stockTotal = parseInt(item.stock_disponible ?? 0, 10) || 0;
        const maxPermitido = tieneStockLimit ? Math.max(0, stockTotal - getStockUsadoEnOrdenEditar(item.producto_id, index)) : Infinity;
        return `
            <div class="item-orden-row flex flex-col gap-2 p-3 bg-white border border-slate-200 rounded-xl" data-index="${index}">
                <div class="flex justify-between items-center gap-3 flex-wrap">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-navy-blue truncate">${esMO ? '👨‍🔧' : '🔧'} ${item.descripcion}</p>
                        <p class="text-[11px] text-slate-500">Cant: <strong>${item.cantidad}</strong> • P.Unit: $${Number(item.precio_unitario).toFixed(2)} • Subtotal: $${Number(item.subtotal).toFixed(2)} • IVA: ${ivaOn ? formatPctEditar(ivaPct) + '%' : 'OFF'}${tieneStockLimit ? ` • Stock máx.: ${maxPermitido}` : ''}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        ${!esMO ? `<button type="button" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 border rounded text-xs font-black" onclick="cambiarCantidadItemEditar(${index}, -1)" ${item.cantidad <= 1 ? 'disabled' : ''}>-</button>` : ''}
                        ${!esMO ? `<button type="button" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 border rounded text-xs font-black" onclick="cambiarCantidadItemEditar(${index}, 1)" ${(tieneStockLimit && item.cantidad >= maxPermitido) ? 'disabled' : ''}>+</button>` : ''}
                        ${renderSwitchEditar(index, item.aplica_iva)}
                        <span class="text-xs font-bold text-emerald-700">IVA: $${Number(item.iva_monto).toFixed(2)}</span>
                        <span class="text-sm font-black text-navy-blue">$${Number(item.total).toFixed(2)}</span>
                        <button type="button" onclick="eliminarItemOrden(${index})" class="text-rose-500 hover:text-rose-700 p-1"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                    </div>
                </div>
            </div>`;
    }).join('');
    if (window.lucide) lucide.createIcons();
}

window.cambiarCantidadItemEditar = function(index, delta) {
    const item = window.itemsOrden[index];
    if (!item || item.tipo_item === 'MANO_OBRA') return;
    const tieneStockLimit = Boolean(item.producto_id);
    const stockTotal = parseInt(item.stock_disponible ?? 0, 10) || 0;
    const maxPermitido = tieneStockLimit ? Math.max(0, stockTotal - getStockUsadoEnOrdenEditar(item.producto_id, index)) : Infinity;
    const nueva = (parseInt(item.cantidad, 10) || 1) + delta;
    if (nueva < 1) return;
    if (tieneStockLimit && nueva > maxPermitido) {
        if (window.AppUtils) AppUtils.showToast(`No puedes superar el stock disponible (${maxPermitido})`, 'warning');
        return;
    }
    item.cantidad = nueva;
    recalcularItemEditar(item);
    renderItemsOrden();
    actualizarTotalesOrden();
};

function actualizarTotalesOrden() {
    let repSub = 0, moSub = 0, iva = 0;
    window.itemsOrden.forEach(item => {
        recalcularItemEditar(item);
        if (item.tipo_item === 'REPUESTO') repSub = round2Editar(repSub + item.subtotal);
        else moSub = round2Editar(moSub + item.subtotal);
        iva = round2Editar(iva + item.iva_monto);
    });

    let incluyePreview = false;
    const formManual = document.getElementById('form-item-manual');
    if (formManual && !formManual.classList.contains('hidden')) {
        const tipoPrev = document.getElementById('item_tipo')?.value || 'REPUESTO';
        const precioPrev = parseFloat(document.getElementById('item_precio')?.value) || 0;
        const cantRawPrev = String(document.getElementById('item_cantidad')?.value ?? '').trim();
        const cantNumPrev = tipoPrev === 'MANO_OBRA' ? 1 : Number(cantRawPrev);
        const cantValidaPrev = tipoPrev === 'MANO_OBRA' || (cantRawPrev !== '' && Number.isInteger(cantNumPrev) && cantNumPrev >= 1);
        if (precioPrev > 0 && cantValidaPrev) {
            const aplicaPrev = document.querySelector('#form_item_iva_switch_mount .iva-toggle')?.checked ? 1 : 0;
            const subPrev = round2Editar(precioPrev * cantNumPrev);
            const ivaPrev = aplicaPrev === 1 ? round2Editar(subPrev * (IVA_PCT_ORDEN / 100)) : 0;
            if (tipoPrev === 'REPUESTO') repSub = round2Editar(repSub + subPrev);
            else moSub = round2Editar(moSub + subPrev);
            iva = round2Editar(iva + ivaPrev);
            incluyePreview = true;
        }
    }

    const previewNota = document.getElementById('resumen-preview-nota-editar');
    if (previewNota) previewNota.classList.toggle('hidden', !incluyePreview);

    const subtotalBase = round2Editar(repSub + moSub);
    const totalGeneral = round2Editar(subtotalBase + iva);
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

window.eliminarItemOrden = function(index) {
    window.itemsOrden.splice(index, 1);
    window.itemsOrden.forEach((it, i) => it.orden_visual = i + 1);
    window.itemOrdenVisual = window.itemsOrden.length;
    renderItemsOrden();
    actualizarTotalesOrden();
};

window.mostrarFormItemManual = function(tipo = 'REPUESTO') {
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
    if (cantInput) { cantInput.value = '1'; cantInput.removeAttribute('max'); }
    if (precioInput) {
        precioInput.value = '0';
        precioInput.readOnly = false;
        precioInput.classList.remove('bg-slate-100');
        precioInput.classList.add('bg-white');
    }
    if (stockBadgeEl) stockBadgeEl.textContent = '';
    const subPrev = document.getElementById('item_subtotal_preview');
    if (subPrev) subPrev.value = '0.00';
    document.getElementById('item_notas').value = '';
    window.montarSwitchIvaEditarManual(0);
    toggleCamposTipoItem();
    form.classList.remove('hidden');
};

window.toggleCamposTipoItem = function() {
    const form = document.getElementById('form-item-manual');
    const esMO = document.getElementById('item_tipo').value === 'MANO_OBRA';
    const cantInput = document.getElementById('item_cantidad');
    const precioInput = document.getElementById('item_precio');
    const precioOrigen = document.getElementById('manual_precio_origen');
    const stockBadgeEl = document.getElementById('manual_stock_info');
    if (esMO) {
        form.dataset.producto_id = '';
        form.dataset.proveedor_id = '';
        form.dataset.stock_disponible = '';
        form.dataset.costo_unitario = '0';
        if (cantInput) { cantInput.disabled = true; cantInput.value = '1'; cantInput.removeAttribute('max'); }
        document.getElementById('item_condicion').value = 'SERVICIO';
        if (stockBadgeEl) stockBadgeEl.textContent = '';
        if (precioInput) { precioInput.readOnly = false; precioInput.classList.remove('bg-slate-100'); precioInput.classList.add('bg-white'); }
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
    validarFormularioItemManualEditar();
};

window.validarFormularioItemManualEditar = function() {
    const form = document.getElementById('form-item-manual');
    const tipo = document.getElementById('item_tipo').value;
    const descripcion = document.getElementById('item_descripcion').value.trim();
    const precio = parseFloat(document.getElementById('item_precio').value) || 0;
    const cantRaw = String(document.getElementById('item_cantidad').value ?? '').trim();
    const cantNum = tipo === 'MANO_OBRA' ? 1 : Number(cantRaw);
    const esEnteroValido = tipo === 'MANO_OBRA' || (cantRaw !== '' && Number.isInteger(cantNum) && cantNum >= 1);
    const cantidadPrev = esEnteroValido ? cantNum : 0;

    const esProductoBD = tipo === 'REPUESTO' && Boolean(form.dataset.producto_id);
    const stockTotal = parseInt(form.dataset.stock_disponible || '0', 10) || 0;
    const stockRestante = esProductoBD ? Math.max(0, stockTotal - getStockUsadoEnOrdenEditar(form.dataset.producto_id)) : Infinity;

    const aplicaIva = document.querySelector('#form_item_iva_switch_mount .iva-toggle')?.checked ? 1 : 0;
    const subPrev = round2Editar(precio * cantidadPrev);
    const ivaPrev = aplicaIva === 1 ? round2Editar(subPrev * (IVA_PCT_ORDEN / 100)) : 0;
    const totPrev = round2Editar(subPrev + ivaPrev);

    const subInput = document.getElementById('item_subtotal_preview');
    if (subInput) subInput.value = subPrev.toFixed(2);
    const prevSub = document.getElementById('manual_prev_subtotal');
    const prevIvaPct = document.getElementById('manual_prev_iva_pct');
    const prevIva = document.getElementById('manual_prev_iva');
    const prevTot = document.getElementById('manual_prev_total');
    if (prevSub) prevSub.textContent = '$' + subPrev.toFixed(2);
    if (prevIvaPct) prevIvaPct.textContent = aplicaIva === 1 ? formatPctEditar(IVA_PCT_ORDEN) : '0';
    if (prevIva) prevIva.textContent = '$' + ivaPrev.toFixed(2);
    if (prevTot) prevTot.textContent = '$' + totPrev.toFixed(2);

    const btn = document.getElementById('btnAgregarItemManualEditar');
    const warning = document.getElementById('stockWarningManualEditar');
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
        warning.textContent = msgWarning;
        warning.classList.toggle('hidden', !msgWarning);
    }
    if (btn) {
        btn.disabled = !valido;
        btn.classList.toggle('opacity-50', !valido);
        btn.classList.toggle('cursor-not-allowed', !valido);
    }
    actualizarTotalesOrden();
};

window.cerrarFormItemManual = function() {
    const form = document.getElementById('form-item-manual');
    if (form) {
        form.classList.add('hidden');
        form.dataset.producto_id = '';
        form.dataset.proveedor_id = '';
        form.dataset.stock_disponible = '';
        form.dataset.costo_unitario = '0';
    }
    const warning = document.getElementById('stockWarningManualEditar');
    if (warning) { warning.textContent = ''; warning.classList.add('hidden'); }
    actualizarTotalesOrden();
};

window.agregarItemManual = function() {
    const form = document.getElementById('form-item-manual');
    const tipo = document.getElementById('item_tipo').value;
    const descripcion = document.getElementById('item_descripcion').value.trim().toUpperCase();
    const precio = parseFloat(document.getElementById('item_precio').value) || 0;
    const productoId = form.dataset.producto_id || null;
    const proveedorId = form.dataset.proveedor_id || null;
    const stockDisponible = parseInt(form.dataset.stock_disponible || '0', 10) || 0;
    const costoUnitarioBD = tipo === 'MANO_OBRA' ? 0 : (parseFloat(form.dataset.costo_unitario || '0') || 0);
    if (!descripcion || precio <= 0) return AppUtils.showToast('Complete descripción y monto válido', 'warning');

    const cantRaw = String(document.getElementById('item_cantidad').value ?? '').trim();
    const cantNum = tipo === 'MANO_OBRA' ? 1 : Number(cantRaw);
    if (tipo === 'REPUESTO' && (!Number.isInteger(cantNum) || cantNum < 1)) {
        return AppUtils.showToast('La cantidad debe ser un número entero mayor o igual a 1', 'error');
    }
    if (tipo === 'REPUESTO' && productoId) {
        const restante = Math.max(0, stockDisponible - getStockUsadoEnOrdenEditar(productoId));
        if (stockDisponible <= 0 || cantNum > restante) {
            return AppUtils.showToast(`Cantidad debe estar entre 1 y ${restante} (stock disponible)`, 'error');
        }
    }

    const aplicaIva = document.querySelector('#form_item_iva_switch_mount .iva-toggle')?.checked ? 1 : 0;
    window.itemOrdenVisual++;
    const item = {
        orden_visual: window.itemOrdenVisual,
        producto_id: productoId,
        proveedor_id: proveedorId,
        descripcion,
        cantidad: cantNum,
        precio_unitario: precio,
        costo_unitario: costoUnitarioBD,
        condicion_item: tipo === 'MANO_OBRA' ? 'SERVICIO' : document.getElementById('item_condicion').value,
        tipo_item: tipo,
        aplica_iva: aplicaIva,
        iva_porcentaje: aplicaIva === 1 ? IVA_PCT_ORDEN : 0,
        notas: document.getElementById('item_notas').value.trim().toUpperCase(),
        stock_disponible: stockDisponible
    };
    recalcularItemEditar(item);
    window.itemsOrden.push(item);
    cerrarFormItemManual();
    renderItemsOrden();
    actualizarTotalesOrden();
};

document.addEventListener('DOMContentLoaded', () => {
    renderItemsOrden();
    actualizarTotalesOrden();
});

document.getElementById('formEditarOrden').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const checklist = [];
    document.querySelectorAll('#checklist-container > div').forEach(row => {
        const name = row.querySelector('.checklist-item-name')?.value.trim();
        if (name) checklist.push({ item: name, nota: row.querySelector('.checklist-item-note')?.value.trim() || '' });
    });
    const servicios = [];
    document.querySelectorAll('#servicios-container > .servicio-row').forEach((row, idx) => {
        const desc = row.querySelector('.servicio-descripcion')?.value.trim();
        if (desc) servicios.push({ descripcion: desc, estado: 'PENDIENTE', orden_visual: idx + 1 });
    });
    window.itemsOrden.forEach(recalcularItemEditar);

    const payload = {
        orden_id: formData.get('orden_id'),
        placa: formData.get('placa'),
        mecanico_id: formData.get('mecanico_id'),
        marca: formData.get('marca'),
        modelo: formData.get('modelo'),
        anio: formData.get('anio'),
        color: formData.get('color'),
        fecha_entrega: formData.get('fecha_entrega'),
        kilometraje: formData.get('kilometraje'),
        nivel_combustible: formData.get('nivel_combustible'),
        observaciones_entrada: formData.get('observaciones_entrada'),
        observaciones: formData.get('observaciones'),
        diagnostico_salida: formData.get('diagnostico_salida'),
        checklist,
        servicios,
        items: window.itemsOrden,
        es_ajustable: document.getElementById('chk_es_ajustable')?.checked ? 1 : 0
    };

    const resp = await fetch(`${URLROOT}/orden/guardarEdicion`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN_ORDEN },
        body: JSON.stringify(payload)
    });
    const res = await resp.json();
    if (res.success) {
        AppUtils.showToast(res.mensaje || 'Orden actualizada', 'success');
        setTimeout(() => { window.location.href = `${URLROOT}/orden/detalle/${payload.orden_id}`; }, 800);
    } else {
        AppUtils.showToast(res.error || res.mensaje || 'Error al guardar', 'error');
    }
});

function agregarFilaChecklist() {
    const c = document.getElementById('checklist-container');
    const div = document.createElement('div');
    div.className = 'flex flex-col gap-1 p-3 bg-slate-50 rounded-xl border';
    div.innerHTML = `<div class="flex justify-between"><input type="text" class="text-xs font-black bg-transparent outline-none flex-1 checklist-item-name" placeholder="Item" oninput="this.value = this.value.toUpperCase()"><button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button></div><input type="text" class="text-[10px] bg-transparent outline-none checklist-item-note" placeholder="Nota" oninput="this.value = this.value.toUpperCase()">`;
    c.appendChild(div);
}
function agregarFilaServicio() {
    const c = document.getElementById('servicios-container');
    const n = c.querySelectorAll('.servicio-row').length + 1;
    const div = document.createElement('div');
    div.className = 'servicio-row flex items-center gap-2 p-3 bg-blue-50 rounded-xl border border-blue-100';
    div.innerHTML = `<span class="text-xs font-black text-blue-700 bg-blue-100 px-2 py-0.5 rounded" data-orden="${n}">${n}</span><textarea class="text-xs font-medium bg-transparent outline-none flex-1 resize-none servicio-descripcion" rows="1" oninput="this.value = this.value.toUpperCase()"></textarea><button type="button" onclick="eliminarFilaServicio(this)" class="text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>`;
    c.appendChild(div);
}
function eliminarFilaServicio(btn) { btn.closest('.servicio-row').remove(); }
function imprimirOrden() { window.open(`${URLROOT}/orden/imprimir/<?php echo $orden->id; ?>`, '_blank'); }
function imprimirOrdenSinCostos() { window.open(`${URLROOT}/orden/imprimirSinCostos/<?php echo $orden->id; ?>`, '_blank'); }
</script>