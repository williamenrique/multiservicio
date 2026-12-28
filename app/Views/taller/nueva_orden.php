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
if (typeof URLROOT === 'undefined') {
    window.URLROOT = <?php echo json_encode(URLROOT); ?>;
}
window.placaResults = null;
window.clienteResults = null;
window.itemsOrden = [];
window.itemOrdenVisual = 0;
window.lastRepuestoResults = [];
window.presupuestoItems = [];
window.presupuestoSeleccionadoId = null;
// IVA rate from company settings
window.IVA_RATE = <?php echo (float)$ivaEmpresa / 100; ?>;
</script>
<style>
/* ============================================================
   COMPONENTE TOGGLE SWITCH - IVA POR ÍTEM
   Diseño: Switch moderno con Neon Green (ON) / Navy Blue (OFF)
   Accesible: role="switch", aria-checked, keyboard nav
   ============================================================ */
.iva-toggle-group {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.7rem;
    line-height: 1;
}

.iva-toggle-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.iva-toggle {
    position: relative;
    width: 3rem;
    height: 1.5rem;
    border-radius: 0.75rem;
    background-color: var(--navy-blue, #0f172a);
    border: 2px solid var(--navy-blue, #0f172a);
    cursor: pointer;
    transition: all 0.2s ease;
    flex-shrink: 0;
    appearance: none;
}

.iva-toggle::after {
    content: "";
    position: absolute;
    top: 0.125rem;
    left: 0.125rem;
    width: 1.25rem;
    height: 1.25rem;
    border-radius: 50%;
    background-color: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.iva-toggle[aria-checked="true"] {
    background-color: var(--neon-green, #39FF14);
    border-color: var(--neon-green, #39FF14);
}

.iva-toggle[aria-checked="true"]::after {
    left: calc(100% - 1.375rem);
    background-color: var(--navy-blue, #0f172a);
}

.iva-toggle:focus-visible {
    outline: 2px solid var(--neon-green, #39FF14);
    outline-offset: 2px;
}

.iva-toggle-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.iva-toggle-label {
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    color: var(--text-muted, #64748b);
    transition: color 0.2s ease;
    white-space: nowrap;
    min-width: 2.5rem;
    text-align: center;
}

.iva-toggle[aria-checked="true"] + .iva-toggle-label {
    color: var(--neon-green, #39FF14);
}

.iva-toggle[aria-checked="false"] + .iva-toggle-label {
    color: var(--navy-blue, #0f172a);
}

/* Dark mode */
@media (prefers-color-scheme: dark) {
    .iva-toggle[aria-checked="false"] { 
        background-color: var(--bg-surface, #111827); 
        border-color: var(--border-strong, #334155); 
    }
    .iva-toggle[aria-checked="false"] + .iva-toggle-label { 
        color: var(--text-muted, #94a3b8); 
    }
}
</style>

<div class="space-y-6">
    <div class="bg-navy-blue p-6 rounded-xl border border-gray-800 shadow-lg flex flex-col md:flex-row justify-between items-center gap-4">
        <div class="flex items-center gap-4">
            <a href="<?php echo URLROOT; ?>/taller" class="text-gray-400 hover:text-white transition-colors" title="Volver">
                <i data-lucide="arrow-left" class="w-8 h-8"></i>
            </a>
            <div>
                <h2 class="text-2xl font-bold text-white flex items-center gap-2">
                    <i data-lucide="file-plus" class="text-neon-green"></i> Registro de Ingreso
                </h2>
                <p class="text-gray-400">Complete los datos para generar la nueva orden de servicio.</p>
            </div>
        </div>
        <div class="flex gap-2 w-full md:w-auto">
            <a href="<?php echo URLROOT; ?>/taller" class="flex-1 md:flex-none justify-center bg-white/10 border border-white/20 text-white font-bold px-4 py-2 rounded-lg hover:bg-white/20 transition-all flex items-center gap-2 uppercase text-[10px]">
                <i data-lucide="layout-dashboard" class="w-4 h-4 text-neon-green"></i> Taller Activo
            </a>
            <a href="<?php echo URLROOT; ?>/taller/cerradas" class="flex-1 sm:flex-none justify-center bg-white border border-slate-200 text-navy-blue font-bold px-4 py-2 rounded-lg hover:bg-slate-50 transition-all flex items-center gap-2 uppercase text-xs">
                <i data-lucide="archive" class="w-4 h-4"></i> Historial
            </a>
            <a href="<?php echo URLROOT; ?>/taller/cerradas" class="flex-1 md:flex-none justify-center bg-white/10 border border-white/20 text-white font-bold px-4 py-2 rounded-lg hover:bg-white/20 transition-all flex items-center gap-2 uppercase text-[10px]">
                <i data-lucide="archive" class="w-4 h-4"></i> Ver Cerradas
            </a>
        </div>
    </div>

    <form id="formNuevaOrden" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Información General -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <?php if (isset($data['vehiculo']) && $data['vehiculo']): ?>
                <div class="mb-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-xs font-bold text-green-800 uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="car" class="w-4 h-4"></i> VEHÍCULO ENCONTRADO DESDE HISTORIAL QR
                    </p>
                    <p class="text-sm text-green-700 mt-1">Los datos del vehículo han sido pre-cargados automáticamente.</p>
                </div>
                <?php endif; ?>

                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Información del Vehículo</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="relative">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Placa *</label>
                        <input type="text" name="placa" id="inputPlaca" required
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none font-bold text-navy-blue"
                            placeholder="ABC-123"
                            value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->placa) : ''; ?>">
                        <div id="placa_results" class="absolute w-full mt-1 max-h-60 overflow-y-auto hidden border border-slate-200 rounded-xl shadow-2xl bg-white z-[100] py-1"></div>
                    </div>
                    <div class="relative">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Identificación Cliente *</label>
                        <input type="text" name="cliente_id" id="cliente_id" required placeholder="Cédula o NIT" autocomplete="off"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] && isset($data['vehiculo']->cliente_id) ? htmlspecialchars($data['vehiculo']->cliente_id) : ''; ?>">
                        <div id="cliente_results" class="absolute w-full mt-1 max-h-60 overflow-y-auto hidden border border-slate-200 rounded-xl shadow-2xl bg-white z-[100] py-1"></div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del Cliente</label>
                        <input type="text" id="cliente_nombre" readonly
                            class="w-full bg-slate-100 border border-gray-200 rounded-lg px-4 py-2 outline-none font-bold text-navy-blue italic"
                            placeholder="Ingrese ID para buscar..."
                            value="<?php echo isset($data['cliente']) && $data['cliente'] ? htmlspecialchars($data['cliente']->nombre) : (isset($data['vehiculo']) && $data['vehiculo'] && isset($data['vehiculo']->cliente_nombre) ? htmlspecialchars($data['vehiculo']->cliente_nombre) : ''); ?>">
                        <?php if (isset($data['vehiculo']) && $data['vehiculo'] && isset($data['vehiculo']->cliente_id)): ?>
                        <div class="mt-1">
                            <?php if (isset($data['cliente']) && $data['cliente']): ?>
                            <span class="text-xs text-green-600 font-medium flex items-center gap-1">
                                <i data-lucide="check-circle" class="w-3 h-3"></i> Cliente verificado
                            </span>
                            <?php else: ?>
                            <span class="text-xs text-yellow-600 font-medium flex items-center gap-1">
                                <i data-lucide="alert-circle" class="w-3 h-3"></i> Cliente encontrado en BD
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Mecánico Asignado</label>
                        <select name="mecanico_id" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none font-bold text-navy-blue">
                            <option value="">-- ASIGNAR MÁS TARDE --</option>
                            <?php foreach ($data['staff'] as $s): ?>
                            <option value="<?php echo $s->id; ?>"><?php echo $s->nombre; ?> (<?php echo $s->cargo; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Marca *</label>
                        <input type="text" name="marca" required placeholder="Ej: Toyota"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->marca) : ''; ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Modelo *</label>
                        <input type="text" name="modelo" required placeholder="Ej: Corolla"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->modelo) : ''; ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Año / Color</label>
                        <div class="flex gap-2">
                            <input type="number" name="anio" placeholder="Año" class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                                value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->anio) : ''; ?>">
                            <input type="text" name="color" placeholder="Color" class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                                value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->color) : ''; ?>">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Kilometraje *</label>
                        <input type="number" name="kilometraje" required class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nivel de Combustible</label>
                        <select name="nivel_combustible" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none">
                            <option value="E">Vacío (E)</option>
                            <option value="1/4">1/4</option>
                            <option value="1/2">1/2</option>
                            <option value="3/4">3/4</option>
                            <option value="F">Lleno (F)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Fecha de Entrega Estimada</label>
                        <input type="datetime-local" name="fecha_entrega" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none">
                    </div>
                </div>

                <!-- Anexar Presupuesto Activo -->
                <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-xl">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="text-lg font-bold text-blue-800 flex items-center gap-2">
                            <i data-lucide="file-text" class="w-5 h-5"></i> Anexar Presupuesto Activo
                        </h3>
                        <span class="text-xs text-blue-600 bg-blue-100 px-2 py-1 rounded-full font-bold">Opcional</span>
                    </div>
                    <p class="text-xs text-blue-700 mb-3">Busque un presupuesto en estado ACTIVO para anexarlo a esta orden. Los items se cargarán automáticamente y el stock quedará reservado.</p>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-blue-400"></i>
                        <input type="text" id="buscarPresupuestoActivo" placeholder="Buscar por # presupuesto, cliente, placa..."
                            class="w-full pl-10 pr-4 py-2 bg-white border border-blue-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm">
                        <div id="presupuesto-activo-results" class="absolute top-full left-0 right-0 mt-1 max-h-60 overflow-y-auto hidden border border-blue-200 rounded-xl shadow-2xl bg-white z-[100]"></div>
                    </div>
                    <div id="presupuesto-seleccionado" class="mt-3 hidden p-3 bg-green-50 border border-green-200 rounded-lg">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-xs font-bold text-green-800 uppercase tracking-wider">Presupuesto Seleccionado</p>
                                <p id="presupuesto-info" class="text-sm font-bold text-green-700"></p>
                                <p id="presupuesto-cliente" class="text-xs text-green-600"></p>
                            </div>
                            <button type="button" onclick="desanexarPresupuesto()" class="text-xs bg-red-100 text-red-700 px-3 py-1 rounded-lg font-bold uppercase hover:bg-red-200 transition-all">
                                <i data-lucide="x" class="w-3 h-3 inline mr-1"></i> Quitar
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-6">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Motivo de Ingreso / Observaciones</label>
                    <textarea name="observaciones_entrada" rows="4"
                        class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                        placeholder="Describa el problema o el servicio solicitado..."></textarea>
                </div>

                <!-- Servicios / Revisiones -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-lg font-bold text-slate-800">Servicios / Revisiones a Realizar</h3>
                        <button type="button" onclick="agregarFilaServicio()" class="text-[10px] bg-blue-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all">
                            + Agregar Servicio
                        </button>
                    </div>
                    <div id="servicios-container" class="space-y-3 max-h-[400px] overflow-y-auto pr-2">
                        <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-servicios-msg">
                            No hay servicios agregados
                        </div>
                    </div>
                </div>

                <!-- Repuestos y Mano de Obra -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                            <i data-lucide="package" class="text-purple-600"></i> Repuestos y Mano de Obra
                        </h3>
                        <div class="flex gap-2 items-center">
                            <label class="flex items-center gap-2 text-xs cursor-pointer mr-2">
                                <input type="checkbox" id="chk_es_ajustable" name="es_ajustable" checked class="w-4 h-4 text-neon-green border-slate-300 rounded focus:ring-neon-green">
                                <span class="font-medium text-slate-700">Orden ajustable a cambios</span>
                            </label>
                            <button type="button" onclick="mostrarFormItemManual('REPUESTO')" class="text-[10px] bg-purple-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1">
                                <i data-lucide="plus" class="w-3 h-3"></i> Repuesto
                            </button>
                            <button type="button" onclick="mostrarFormItemManual('MANO_OBRA')" class="text-[10px] bg-blue-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1">
                                <i data-lucide="user" class="w-3 h-3"></i> Mano de Obra
                            </button>
                        </div>
                    </div>

                    <!-- Buscador de Repuestos -->
                    <div class="mb-4">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Buscar Repuesto</label>
                        <div class="relative">
                            <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                            <input type="text" id="buscarRepuestoOS" placeholder="Escriba nombre, código o categoría..."
                                class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg focus:ring-2 focus:ring-neon-green focus:border-neon-green outline-none text-sm">
                            <div id="repuesto-os-results" class="absolute w-full mt-1 max-h-80 overflow-y-auto hidden border border-slate-200 rounded-xl shadow-2xl bg-white z-[100] py-1"></div>
                        </div>
                    </div>

                    <!-- Formulario manual (Repuesto / Mano de Obra) -->
                    <div id="form-item-manual" class="hidden p-4 bg-purple-50 border border-purple-200 rounded-xl space-y-3">
                        <div class="flex justify-between items-center">
                            <h4 id="form-item-title" class="text-sm font-bold text-purple-800">Agregar Item Manual</h4>
                            <button type="button" onclick="cerrarFormItemManual()" class="text-purple-500 hover:text-purple-700">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-purple-700 mb-1">Tipo</label>
                                <select id="item_tipo" onchange="toggleCamposTipoItem()" class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm">
                                    <option value="REPUESTO">🔧 Repuesto</option>
                                    <option value="MANO_OBRA">👨‍🔧 Mano de Obra</option>
                                </select>
                            </div>
                            <div id="wrap-condicion">
                                <label class="block text-xs font-bold text-purple-700 mb-1">Condición</label>
                                <select id="item_condicion" class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm">
                                    <option value="NUEVO">Nuevo</option>
                                    <option value="USADO">Usado</option>
                                    <option value="SERVICIO">Servicio</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-purple-700 mb-1">Descripción *</label>
                            <input type="text" id="item_descripcion" placeholder="Ej: Filtro de aceite / Lavado y reparación"
                                class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm uppercase">
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div id="wrap-cantidad">
                                <label class="block text-xs font-bold text-purple-700 mb-1">Cantidad</label>
                                <input type="number" id="item_cantidad" value="1" min="1" class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 text-sm text-center outline-none">
                            </div>
                            <div>
                                <label id="label-precio" class="block text-xs font-bold text-purple-700 mb-1">Precio Unit. $</label>
                                <input type="number" id="item_precio" value="0" min="0" step="0.01" class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 text-sm text-right outline-none">
                            </div>
                            <div id="wrap-costo">
                                <label class="block text-xs font-bold text-purple-700 mb-1">Costo Unit. $</label>
                                <input type="number" id="item_costo" value="0" min="0" step="0.01" class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 text-sm text-right outline-none">
                            </div>
                            <div class="flex items-end">
                                <label class="block text-xs font-bold text-purple-700 mb-1">IVA</label>
                                                            <div class="relative">
                                                                <input type="checkbox" 
                                                                       id="item_iva_toggle" 
                                                                       value="1" 
                                                                       class="iva-toggle"
                                                                       aria-checked="false"
                                                                       onclick="toggleItemIVA(this)">
                                                                <span class="text-xs text-purple-600 ml-2">Aplicar IVA</span>
                                    <input type="hidden" id="item_aplica_iva" value="0">
                                                                <input type="hidden" id="item_iva_porcentaje" value="<?php echo number_format($ivaEmpresa, 2); ?>">
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-purple-700 mb-1">Notas</label>
                            <input type="text" id="item_notas" placeholder="Observaciones adicionales..."
                                class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 outline-none text-sm uppercase">
                        </div>
                        <button type="button" onclick="agregarItemManual()" class="w-full bg-purple-600 text-white py-2 rounded-lg font-bold uppercase hover:bg-purple-700 transition-all">
                            <i data-lucide="plus" class="w-4 h-4 inline mr-1"></i> Agregar a la Orden
                        </button>
                    </div>

                    <!-- Lista de items -->
                    <div class="space-y-2">
                        <div id="items-container" class="space-y-2 max-h-[300px] overflow-y-auto pr-2">
                            <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-items-msg">
                                No hay repuestos/mano de obra agregados.
                            </div>
                        </div>
                    </div>

                    <!-- Resumen Fiscal (4 valores) -->
                    <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-600">Subtotal Bruto:</span>
                            <span id="subtotal-bruto-display" class="font-bold text-slate-800">$0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-600">Base Imponible:</span>
                            <span id="base-imponible-display" class="font-bold text-slate-800">$0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-600">IVA Total (<span id="iva-percent-display">0</span>%):</span>
                            <span id="iva-total-display" class="font-bold text-slate-800">$0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-lg border-t-2 border-slate-300 pt-2">
                            <span class="font-black text-navy-blue">Total a Pagar:</span>
                            <span id="total-pagar-display" class="font-black text-neon-green">$0.00</span>
                        </div>
                    </div>

                    <!-- Desglose por Tipo -->
                    <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-600">Subtotal Repuestos:</span>
                            <span id="total-repuestos" class="font-bold text-slate-800">$0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-600">Subtotal Mano de Obra:</span>
                            <span id="total-mano-obra" class="font-bold text-slate-800">$0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-sm border-t border-slate-200 pt-2">
                            <span class="font-medium text-slate-600">IVA:</span>
                            <span id="total-iva" class="font-bold text-slate-800">$0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-lg border-t-2 border-slate-300 pt-2">
                            <span class="font-black text-navy-blue">TOTAL GENERAL:</span>
                            <span id="total-general" class="font-black text-neon-green">$0.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Checklist y Guardado -->
        <div class="space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h3 class="text-lg font-bold text-slate-800">Checklist</h3>
                    <button type="button" onclick="agregarFilaChecklist()" class="text-[10px] bg-navy-blue text-neon-green px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all">
                        + Agregar
                    </button>
                </div>
                <div id="checklist-container" class="space-y-3 max-h-[400px] overflow-y-auto pr-2">
                    <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-checklist-msg">
                        No hay items agregados
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-neon-green text-navy-blue font-black py-4 rounded-xl shadow-lg hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-2 uppercase tracking-widest">
                <i data-lucide="save"></i> Crear Orden de Servicio
            </button>
        </div>
    </form>
</div>

<script src="<?php echo URL_JS; ?>taller_nueva_orden.js"></script>

<script>
/* ═══════════════════════════════════════════════════════════════════════
   CSRF TOKEN — FIX DEFINITIVO
   El debug confirmó: session_len=64 (ok) pero header_len=66.
   El token se estaba enviando con 2 caracteres extra (comillas).
   Aquí saneamos el token antes de enviarlo por header y body.
   ═══════════════════════════════════════════════════════════════════════ */
window.CSRF_TOKEN = (function() {
    let t = <?php echo json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    t = String(t ?? '').trim().replace(/^["']+|["']+$/g, '');
    if (t.length !== 64 || !/^[a-f0-9]{64}$/i.test(t)) {
        console.warn('[CSRF] Token con formato inesperado:', { len: t.length, preview: t.slice(0, 6) + '...' + t.slice(-6) });
    }
    return t;
})();

const IVA_RATE_ORDEN = <?php echo json_encode((float)$ivaEmpresa / 100); ?>;

async function fetchJsonSeguro(url, options = {}) {
    const resp = await fetch(url, options);
    const contentType = resp.headers.get('content-type') || '';
    if (!resp.ok) {
        const text = await resp.text().catch(() => '');
        throw new Error('HTTP ' + resp.status + ': ' + text.slice(0, 200));
    }
    if (!contentType.includes('application/json')) {
        const text = await resp.text().catch(() => '');
        throw new Error('Respuesta no JSON: ' + text.slice(0, 200));
    }
    return resp.json();
}

document.addEventListener('DOMContentLoaded', () => {
    window.placaResults = document.getElementById('placa_results');
    window.clienteResults = document.getElementById('cliente_results');

    const getClienteIdInput = () => document.getElementById('cliente_id');
    const getClienteNombreInput = () => document.getElementById('cliente_nombre');
    const inputPlaca = document.getElementById('inputPlaca');

    let searchTimerPlaca;

    if (inputPlaca && inputPlaca.value.trim().length >= 3) {
        inputPlaca.classList.add('bg-green-50', 'border-green-300');
        document.querySelectorAll('[name="marca"], [name="modelo"], [name="anio"], [name="color"]').forEach(input => {
            if (input.value) input.classList.add('bg-green-50', 'border-green-300');
        });
        const cid = getClienteIdInput();
        const cnom = getClienteNombreInput();
        if (cnom && cnom.value) {
            cnom.classList.add('bg-green-50', 'border-green-300');
            if (cid) cid.classList.add('bg-green-50', 'border-green-300');
        }
        setTimeout(() => {
            if (inputPlaca.value.trim()) inputPlaca.dispatchEvent(new Event('blur'));
        }, 800);
    }

    inputPlaca?.addEventListener('blur', async function() {
        const placa = this.value.trim().toUpperCase();
        const marcaInput = document.querySelector('[name="marca"]');
        const modeloInput = document.querySelector('[name="modelo"]');
        const anioInput = document.querySelector('[name="anio"]');
        const colorInput = document.querySelector('[name="color"]');

        if (placa.length < 3) {
            if (marcaInput) marcaInput.value = '';
            if (modeloInput) modeloInput.value = '';
            if (anioInput) anioInput.value = '';
            if (colorInput) colorInput.value = '';
            return;
        }

        try {
            const res = await fetchJsonSeguro(`${URLROOT}/taller/obtenerVehiculoPorPlaca/${encodeURIComponent(placa)}`);
            const clienteIdInput = getClienteIdInput();
            const clienteNombreInput = getClienteNombreInput();

            if (res.success && res.data) {
                const v = res.data;
                if (marcaInput) marcaInput.value = v.marca || '';
                if (modeloInput) modeloInput.value = v.modelo || '';
                if (anioInput) anioInput.value = v.anio || '';
                if (colorInput) colorInput.value = v.color || '';

                if (v.cliente_id && clienteIdInput && !clienteIdInput.value.trim()) {
                    clienteIdInput.value = v.cliente_id;
                    if (clienteNombreInput) {
                        clienteNombreInput.value = v.cliente_nombre || '';
                        clienteNombreInput.classList.add('bg-green-50');
                    }
                }

                const inputKilometraje = document.querySelector('[name="kilometraje"]');
                if (inputKilometraje && res.ultimo_kilometraje) {
                    inputKilometraje.value = res.ultimo_kilometraje;
                    AppUtils.showToast(`Vehículo encontrado. Último kilometraje: ${res.ultimo_kilometraje}`, 'success');
                } else {
                    AppUtils.showToast('Vehículo encontrado: Datos cargados', 'success');
                }
            } else {
                if (marcaInput) marcaInput.value = '';
                if (modeloInput) modeloInput.value = '';
                if (anioInput) anioInput.value = '';
                if (colorInput) colorInput.value = '';
                AppUtils.showToast(`Vehículo con placa "${placa}" no encontrado.`, 'warning');
            }
        } catch (e) {
            console.error('Error buscando placa:', e);
            if (marcaInput) marcaInput.value = '';
            if (modeloInput) modeloInput.value = '';
            if (anioInput) anioInput.value = '';
            if (colorInput) colorInput.value = '';
            AppUtils.showToast('Error de conexión al buscar vehículo.', 'error');
        }
    });

    inputPlaca?.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        const term = this.value.trim();
        clearTimeout(searchTimerPlaca);
        if (term.length < 2) {
            window.placaResults?.classList.add('hidden');
            return;
        }
        searchTimerPlaca = setTimeout(async () => {
            try {
                const data = await fetchJsonSeguro(`${URLROOT}/taller/buscar?q=${encodeURIComponent(term)}`);
                if (data.success && Array.isArray(data.results)) {
                    const vehicles = data.results.filter(r => r.tipo === 'placa');
                    if (vehicles.length > 0 && window.placaResults) {
                        window.placaResults.innerHTML = vehicles.map(v => {
                            const placaSegura = String(v.id || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                            return `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0 flex items-center gap-3 group"
                                 onclick="seleccionarPlacaDesdeResultados('${placaSegura}')">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-navy-blue group-hover:bg-neon-green transition-colors">
                                    <i data-lucide="truck" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-navy-blue uppercase">${v.title}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">${v.subtitle}</p>
                                </div>
                            </div>`;
                        }).join('');
                        window.placaResults.classList.remove('hidden');
                        if (window.lucide) lucide.createIcons();
                    } else {
                        window.placaResults?.classList.add('hidden');
                    }
                } else {
                    window.placaResults?.classList.add('hidden');
                }
            } catch (e) {
                console.error('Error searching plates:', e);
                window.placaResults?.classList.add('hidden');
                AppUtils.showToast('No se pudo buscar la placa.', 'error');
            }
        }, 300);
    });

    window.seleccionarPlacaDesdeResultados = function(placa) {
        const ip = document.getElementById('inputPlaca');
        if (!ip) return;
        ip.value = placa;
        window.placaResults?.classList.add('hidden');
        ip.dispatchEvent(new Event('blur'));
    };

    const observacionesEntrada = document.querySelector('textarea[name="observaciones_entrada"]');
    if (observacionesEntrada) {
        observacionesEntrada.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }

    // Buscador de repuestos
    const buscarRepuestoInput = document.getElementById('buscarRepuestoOS');
    const repuestoResults = document.getElementById('repuesto-os-results');
    let searchTimerRepuesto;

    buscarRepuestoInput?.addEventListener('focus', function() {
        if (this.value.trim().length === 0) this.dispatchEvent(new Event('input'));
    });

    buscarRepuestoInput?.addEventListener('input', function() {
        const term = this.value.trim();
        clearTimeout(searchTimerRepuesto);
        searchTimerRepuesto = setTimeout(async () => {
            try {
                const data = await fetchJsonSeguro(`${URLROOT}/orden/buscarRepuestos?term=${encodeURIComponent(term)}`);
                if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                    window.lastRepuestoResults = data.data;
                    repuestoResults.innerHTML = data.data.map((item, idx) => {
                        const precioFinal = Number(item.precio_final || item.precio || 0);
                        const precioOriginal = Number(item.precio || 0);
                        const tienePromo = item.en_oferta_vigente && item.oferta_porcentaje > 0;
                        const proveedor = item.proveedor_nombre || 'Sin proveedor';
                        const esPropio = item.es_propio ? ' (PROPIO)' : '';
                        return `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0 flex items-center gap-3 group"
                                 onclick="seleccionarRepuestoOSPorIndex(${idx})">
                                <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center text-purple-700 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                    <i data-lucide="package" class="w-4 h-4"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-black text-navy-blue uppercase truncate">${item.nombre}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest truncate">${item.categoria || 'Sin categoría'} • ${item.marca || 'Sin marca'}</p>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[10px] text-neon-green font-bold">Stock: ${item.stock_disponible || item.stock || 0}</span>
                                        <span class="text-[10px] text-slate-500">|</span>
                                        ${tienePromo ? `
                                            <span class="text-[10px] text-rose-600 font-bold line-through">$${precioOriginal.toFixed(2)}</span>
                                            <span class="text-[10px] text-neon-green font-bold bg-green-100 px-1.5 py-0.5 rounded">$${precioFinal.toFixed(2)}</span>
                                            <span class="text-[9px] bg-rose-100 text-rose-700 px-1.5 py-0.5 rounded font-bold">-${item.oferta_porcentaje}%</span>
                                        ` : `<span class="text-[10px] text-neon-green font-bold">$${precioFinal.toFixed(2)}</span>`}
                                        <span class="text-[10px] text-slate-500">|</span>
                                        <span class="text-[10px] text-blue-600 font-medium truncate max-w-[150px]">${proveedor}${esPropio}</span>
                                    </div>
                                </div>
                            </div>`;
                    }).join('');
                    repuestoResults.classList.remove('hidden');
                    if (window.lucide) lucide.createIcons();
                } else {
                    repuestoResults.classList.add('hidden');
                }
            } catch (e) {
                console.error('Error buscando repuestos:', e);
                repuestoResults.classList.add('hidden');
                AppUtils.showToast('No se pudieron buscar repuestos.', 'error');
            }
        }, 300);
    });

    window.seleccionarRepuestoOSPorIndex = function(idx) {
        const item = (window.lastRepuestoResults || [])[idx];
        if (!item) return;
        window.seleccionarRepuestoOS(item);
    };

    window.seleccionarRepuestoOS = function(item) {
        repuestoResults?.classList.add('hidden');
        if (buscarRepuestoInput) buscarRepuestoInput.value = '';
        document.getElementById('item_tipo').value = 'REPUESTO';
        document.getElementById('item_condicion').value = item.condicion || 'NUEVO';
        document.getElementById('item_descripcion').value = item.nombre || '';
        document.getElementById('item_cantidad').value = 1;
        document.getElementById('item_precio').value = item.precio_final || item.precio || 0;
        document.getElementById('item_costo').value = item.costo_promedio || 0;
        document.getElementById('item_iva_porcentaje').value = item.iva || '<?php echo number_format($ivaEmpresa, 2); ?>';
        document.getElementById('item_aplica_iva').value = 0;
        // Renderizar radio IVA
        if (typeof IVA_UI !== 'undefined' && typeof IVA_UI.renderRadio === 'function') {
            document.getElementById('item_iva_radio').innerHTML = IVA_UI.renderRadio({
                id: 'form_item',  // Identificador para formulario
                iva_porcentaje: item.iva || '<?php echo number_format($ivaEmpresa, 2); ?>',
                aplica_iva: 0
            });
        }
        const proveedorInfo = item.proveedor_nombre ? ` | Proveedor: ${item.proveedor_nombre}${item.es_propio ? ' (PROPIO)' : ''}` : '';
        document.getElementById('item_notas').value = `Código: ${item.codigo || 'N/A'} | Marca: ${item.marca || 'N/A'}${proveedorInfo}`;
        const formManual = document.getElementById('form-item-manual');
        formManual.dataset.producto_id = item.id || '';
        formManual.dataset.proveedor_id = item.proveedor_id || '';
        document.getElementById('form-item-title').textContent = 'Agregar Repuesto Manual';
        toggleCamposTipoItem();
        formManual.classList.remove('hidden');
        formManual.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    // Toggle IVA para ítem manual en nueva orden
function toggleItemIVA(checkbox) {
    const hiddenInput = document.getElementById('item_aplica_iva');
    const percentageInput = document.getElementById('item_iva_porcentaje');
    const container = document.getElementById('item_iva_radio');
    
    if (checkbox.checked) {
        hiddenInput.value = "1";
        container.classList.remove('hidden');
        container.classList.add('flex');
        // Auto-llenar con la tasa de la empresa si está vacía
        if (parseFloat(percentageInput.value) <= 0) {
            percentageInput.value = '<?php echo number_format($ivaEmpresa, 2); ?>';
        }
    } else {
        hiddenInput.value = "0";
        container.classList.add('hidden');
        container.classList.remove('flex');
    }
}

window.mostrarFormItemManual = function(tipo = 'REPUESTO') {
        const formManual = document.getElementById('form-item-manual');
        formManual.dataset.producto_id = '';
        formManual.dataset.proveedor_id = '';
        document.getElementById('item_tipo').value = tipo;
        document.getElementById('item_condicion').value = tipo === 'MANO_OBRA' ? 'SERVICIO' : 'NUEVO';
        document.getElementById('item_descripcion').value = '';
        document.getElementById('item_cantidad').value = 1;
        document.getElementById('item_precio').value = 0;
        document.getElementById('item_costo').value = 0;
        document.getElementById('item_iva_porcentaje').value = '<?php echo number_format($ivaEmpresa, 2); ?>';
        document.getElementById('item_aplica_iva').value = 0;
        // Renderizar radio IVA
        if (typeof IVA_UI !== 'undefined' && typeof IVA_UI.renderRadio === 'function') {
            document.getElementById('item_iva_radio').innerHTML = IVA_UI.renderRadio({
                id: 'form_item',  // Identificador para formulario
                iva_porcentaje: '<?php echo number_format($ivaEmpresa, 2); ?>',
                aplica_iva: 0
            });
        }
        document.getElementById('item_notas').value = '';
        document.getElementById('form-item-title').textContent = tipo === 'MANO_OBRA' ? 'Agregar Mano de Obra' : 'Agregar Repuesto Manual';
        toggleCamposTipoItem();
        formManual.classList.remove('hidden');
        formManual.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => document.getElementById('item_descripcion').focus(), 100);
    };

    window.toggleCamposTipoItem = function() {
        const tipo = document.getElementById('item_tipo').value;
        const wrapCantidad = document.getElementById('wrap-cantidad');
        const wrapCosto = document.getElementById('wrap-costo');
        const labelPrecio = document.getElementById('label-precio');
        const condSelect = document.getElementById('item_condicion');
        if (!wrapCantidad || !wrapCosto || !labelPrecio || !condSelect) return;
        if (tipo === 'MANO_OBRA') {
            wrapCantidad.classList.add('hidden');
            wrapCosto.classList.add('hidden');
            labelPrecio.textContent = 'Monto Mano de Obra $';
            condSelect.value = 'SERVICIO';
            condSelect.disabled = true;
        } else {
            wrapCantidad.classList.remove('hidden');
            wrapCosto.classList.remove('hidden');
            labelPrecio.textContent = 'Precio Unit. $';
            condSelect.disabled = false;
        }
    };

    window.cerrarFormItemManual = function() {
        document.getElementById('form-item-manual')?.classList.add('hidden');
    };

    window.agregarItemManual = function() {
        const tipo = document.getElementById('item_tipo').value;
        const descripcion = document.getElementById('item_descripcion').value.trim().toUpperCase();
        let cantidad = parseInt(document.getElementById('item_cantidad').value, 10) || 1;
        if (tipo === 'MANO_OBRA') cantidad = 1;
        const precio = parseFloat(document.getElementById('item_precio').value) || 0;
        let costo = parseFloat(document.getElementById('item_costo').value) || 0;
        if (tipo === 'MANO_OBRA') costo = 0;
        const ivaPorcentaje = parseFloat(document.getElementById('item_iva_porcentaje').value) || 0;
        const aplicaIva = parseInt(document.getElementById('item_aplica_iva').value) || 0;
        const iva = aplicaIva === 1 ? ivaPorcentaje : 0;
        const condicion = tipo === 'MANO_OBRA' ? 'SERVICIO' : document.getElementById('item_condicion').value;
        const notas = document.getElementById('item_notas').value.trim().toUpperCase();
        const productoId = document.getElementById('form-item-manual').dataset.producto_id || null;
        const proveedorId = document.getElementById('form-item-manual').dataset.proveedor_id || null;

        if (!descripcion) {
            AppUtils.showToast('La descripción es obligatoria', 'warning');
            return;
        }
        if (precio <= 0) {
            AppUtils.showToast(tipo === 'MANO_OBRA' ? 'El monto de la mano de obra debe ser mayor a 0' : 'El precio debe ser mayor a 0', 'warning');
            return;
        }

        window.itemOrdenVisual++;
        const subtotal = precio * cantidad;
        const ivaMonto = subtotal * (iva / 100);
        const total = subtotal + ivaMonto;

        window.itemsOrden.push({
            orden_visual: window.itemOrdenVisual,
                    temp_id: 'orden_' + window.itemOrdenVisual,
            producto_id: productoId ? parseInt(productoId, 10) : null,
            proveedor_id: proveedorId || null,
            descripcion: descripcion,
            cantidad: cantidad,
            precio_unitario: precio,
            costo_unitario: costo,
            condicion_item: condicion,
            tipo_item: tipo,
            iva_porcentaje: ivaPorcentaje,
            aplica_iva: aplicaIva,
            iva_monto: ivaMonto,
            subtotal: subtotal,
            total: total,
            notas: notas
        });
        renderItemsOrden();
        cerrarFormItemManual();
        actualizarTotalesOrden();
        AppUtils.showToast(`${tipo === 'REPUESTO' ? 'Repuesto' : 'Mano de obra'} agregado`, 'success');
    };

    function renderItemsOrden() {
        const container = document.getElementById('items-container');
        if (!container) return;
        if (window.itemsOrden.length === 0) {
            container.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic" id="empty-items-msg">No hay repuestos/mano de obra agregados.</div>';
            return;
        }
        container.innerHTML = window.itemsOrden.map((item, index) => {
            const tipoIcon = item.tipo_item === 'REPUESTO' ? '🔧' : '👨‍🔧';
            const tipoBg = item.tipo_item === 'REPUESTO' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700';
            const detalle = item.tipo_item === 'MANO_OBRA'
                ? `<span>Monto: <strong>$${item.precio_unitario.toFixed(2)}</strong></span>`
                : `<span>Cant: <strong>${item.cantidad}</strong></span>
                   <span>Precio: <strong>$${item.precio_unitario.toFixed(2)}</strong></span>
                   <span>Subtotal: <strong>$${item.subtotal.toFixed(2)}</strong></span>`;
            
            // IVA Radio custom por ítem
            const ivaRadioHtml = (typeof IVA_UI !== 'undefined' && typeof IVA_UI.renderRadio === 'function')
                ? IVA_UI.renderRadio({...item, iva_porcentaje: item.iva_porcentaje || 0, aplica_iva: item.aplica_iva || 0})
                : '';
            
            return `
                <div class="item-orden-row flex flex-col gap-2 p-3 bg-white border border-slate-200 rounded-xl" data-index="${index}">
                    <div class="flex justify-between items-start">
                        <div class="flex items-center gap-2 flex-1 min-w-0">
                            <span class="text-xs font-black ${tipoBg} px-2 py-0.5 rounded w-6 text-center">${item.orden_visual}</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-navy-blue truncate">${tipoIcon} ${item.descripcion}</p>
                                <p class="text-[10px] text-slate-500">${item.notas ? '📝 ' + item.notas : ''}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 ml-2">
                            <span class="text-sm font-bold text-slate-700">$${item.total.toFixed(2)}</span>
                            <td class="px-4 py-1 iva-cell" style="width: 140px;">${ivaRadioHtml}</td>
                            <button type="button" onclick="eliminarItemOrden(${index})" class="text-rose-500 hover:text-rose-700 p-1" title="Eliminar">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-[10px] text-slate-600 pl-8">
                        ${detalle}
                        <span>IVA: <strong>${item.iva_porcentaje > 0 ? item.iva_porcentaje + '%' : 'No aplica'}</strong></span>
                        <span>Total: <strong class="text-navy-blue">$${item.total.toFixed(2)}</strong></span>
                    </div>
                </div>`;
        }).join('');
        if (window.lucide) lucide.createIcons();
    }

    window.eliminarItemOrden = function(index) {
        window.itemsOrden.splice(index, 1);
        window.itemsOrden.forEach((item, i) => item.orden_visual = i + 1);
        window.itemOrdenVisual = window.itemsOrden.length;
        renderItemsOrden();
        actualizarTotalesOrden();
    };

    // Callback para cuando cambia el IVA de un ítem en la lista (toggle switch)
    window.onIvaItemChange = (itemId, itemName, aplicaIvaValue) => {
        const item = window.itemsOrden.find(i => 
                String(i.id) === String(itemId) || 
                String(i.temp_id) === String(itemId) || 
                i.nombre === itemName
        );
        if (item) {
            item.aplica_iva = aplicaIvaValue;
            // Recalcular subtotal, iva_monto, total
            const subtotal = item.precio_unitario * item.cantidad;
            const ivaPorcentaje = item.iva_porcentaje || 0;
            const ivaMonto = aplicaIvaValue === 1 ? subtotal * (ivaPorcentaje / 100) : 0;
            item.iva_monto = ivaMonto;
            item.subtotal = subtotal;
            item.total = subtotal + ivaMonto;
            renderItemsOrden();
            actualizarTotalesOrden();
        }
    };

    function actualizarTotalesOrden() {
        // Preparar items para IVA_ITEM.calcResumen
        const itemsParaCalculo = window.itemsOrden.map(item => ({
            precio: item.precio_unitario,
            cantidad: item.cantidad,
            iva_porcentaje: item.iva_porcentaje || 0,
            aplica_iva: item.aplica_iva || 0
        }));

        // Calcular resumen usando IVA_ITEM
        let resumen = { subtotal_bruto: 0, base_imponible: 0, iva_total: 0, total_pagar: 0 };
        if (typeof IVA_ITEM !== 'undefined' && typeof IVA_ITEM.calcResumen === 'function') {
            resumen = IVA_ITEM.calcResumen(itemsParaCalculo);
        }

        // Separar por tipo para mostrar en UI
        let totalRepuestos = 0;
        let totalManoObra = 0;
        window.itemsOrden.forEach(item => {
            if (item.tipo_item === 'REPUESTO') totalRepuestos += item.total;
            else totalManoObra += item.total;
        });
        const totalGeneral = resumen.total_pagar;

        document.getElementById('total-repuestos').textContent = '$' + totalRepuestos.toFixed(2);
        document.getElementById('total-mano-obra').textContent = '$' + totalManoObra.toFixed(2);
        document.getElementById('total-iva').textContent = '$' + resumen.iva_total.toFixed(2);
        document.getElementById('total-general').textContent = '$' + totalGeneral.toFixed(2);
        
        // Actualizar elementos de resumen fiscal si existen
        const subtotalDisplay = document.getElementById('subtotal-bruto-display');
        if (subtotalDisplay) subtotalDisplay.textContent = '$' + resumen.subtotal_bruto.toFixed(2);
        const baseImponibleDisplay = document.getElementById('base-imponible-display');
        if (baseImponibleDisplay) baseImponibleDisplay.textContent = '$' + resumen.base_imponible.toFixed(2);
        const ivaTotalDisplay = document.getElementById('iva-total-display');
        if (ivaTotalDisplay) ivaTotalDisplay.textContent = '$' + resumen.iva_total.toFixed(2);
        const totalPagarDisplay = document.getElementById('total-pagar-display');
        if (totalPagarDisplay) totalPagarDisplay.textContent = '$' + resumen.total_pagar.toFixed(2);
    }

    window.renderItemsOrden = renderItemsOrden;
    window.actualizarTotalesOrden = actualizarTotalesOrden;
    window.cerrarFormItemManual = cerrarFormItemManual;
    window.eliminarItemOrden = eliminarItemOrden;
});

/* ═══════════════════════════════════════════════════════════════════════
   PRESUPUESTO ACTIVO — STUBS
   ═══════════════════════════════════════════════════════════════════════ */
window.desanexarPresupuesto = window.desanexarPresupuesto || function(silent) {
    window.presupuestoSeleccionadoId = null;
    window.presupuestoItems = [];
    const sel = document.getElementById('presupuesto-seleccionado');
    if (sel) sel.classList.add('hidden');
    const inp = document.getElementById('buscarPresupuestoActivo');
    if (inp) inp.value = '';
    const info = document.getElementById('presupuesto-info');
    if (info) info.textContent = '';
    const cli = document.getElementById('presupuesto-cliente');
    if (cli) cli.textContent = '';
    if (!silent) AppUtils.showToast('Presupuesto desanexado', 'info');
};

function agregarFilaChecklist() {
    const container = document.getElementById('checklist-container');
    const emptyMsg = document.getElementById('empty-checklist-msg');
    if (emptyMsg) emptyMsg.remove();
    const div = document.createElement('div');
    div.className = "flex flex-col gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100";
    div.innerHTML = `
        <div class="flex justify-between items-center">
            <input type="text" placeholder="¿Qué recibe? (Ej: Llaves)" class="text-xs font-black text-navy-blue bg-transparent outline-none flex-1 checklist-item-name">
            <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>
        <input type="text" placeholder="Observación o estado..." class="text-[10px] w-full border-b border-slate-200 focus:border-neon-green outline-none bg-transparent checklist-item-note">`;
    container.appendChild(div);
    if (window.lucide) lucide.createIcons();
    const itemNameInput = div.querySelector('.checklist-item-name');
    const itemNoteInput = div.querySelector('.checklist-item-note');
    itemNameInput.addEventListener('input', function() { this.value = this.value.toUpperCase(); });
    itemNoteInput.addEventListener('input', function() { this.value = this.value.toUpperCase(); });
    itemNameInput.focus();
    container.scrollTop = container.scrollHeight;
}

function agregarFilaServicio() {
    const container = document.getElementById('servicios-container');
    const emptyMsg = document.getElementById('empty-servicios-msg');
    if (emptyMsg) emptyMsg.remove();
    const existingRows = container.querySelectorAll('.servicio-row');
    const ordenVisual = existingRows.length + 1;
    const div = document.createElement('div');
    div.className = "servicio-row flex flex-col gap-2 p-3 bg-blue-50 rounded-xl border border-blue-100";
    div.innerHTML = `
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-2 flex-1">
                <span class="text-xs font-black text-blue-700 bg-blue-100 px-2 py-0.5 rounded w-6 text-center" data-orden="${ordenVisual}">${ordenVisual}</span>
                <textarea placeholder="Descripción del servicio / revisión" class="text-xs font-medium text-navy-blue bg-transparent outline-none flex-1 resize-none servicio-descripcion" rows="1" style="min-height: 28px;"></textarea>
            </div>
            <button type="button" onclick="eliminarFilaServicio(this)" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>`;
    container.appendChild(div);
    if (window.lucide) lucide.createIcons();
    const textarea = div.querySelector('.servicio-descripcion');
    textarea.focus();
    textarea.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
    container.scrollTop = container.scrollHeight;
}

function eliminarFilaServicio(btn) {
    const row = btn.closest('.servicio-row');
    row.remove();
    const container = document.getElementById('servicios-container');
    const rows = container.querySelectorAll('.servicio-row');
    rows.forEach((r, index) => {
        const ordenSpan = r.querySelector('[data-orden]');
        if (ordenSpan) {
            ordenSpan.textContent = index + 1;
            ordenSpan.dataset.orden = index + 1;
        }
    });
    if (rows.length === 0) {
        const emptyMsg = document.createElement('div');
        emptyMsg.id = 'empty-servicios-msg';
        emptyMsg.className = 'text-center py-4 text-slate-400 text-xs italic';
        emptyMsg.textContent = 'No hay servicios agregados';
        container.appendChild(emptyMsg);
    }
}

/* ═══════════════════════════════════════════════════════════════════════
   SUBMIT HANDLER — FIX DEFINITIVO CSRF
   Sanea el token (quita comillas) antes de enviarlo por header y body.
   ═══════════════════════════════════════════════════════════════════════ */
document.getElementById('formNuevaOrden').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalContent = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i data-lucide="loader" class="animate-spin w-5 h-5 mr-2"></i> Procesando...';
    if (window.lucide) lucide.createIcons();

    const formData = new FormData(this);
    const checklist = [];
    document.querySelectorAll('#checklist-container > div').forEach((row) => {
        const itemInput = row.querySelector('.checklist-item-name');
        if (itemInput && itemInput.value.trim()) {
            const noteInput = row.querySelector('.checklist-item-note');
            checklist.push({ item: itemInput.value.trim(), nota: noteInput ? noteInput.value.trim() : '' });
        }
    });

    const servicios = [];
    document.querySelectorAll('#servicios-container > .servicio-row').forEach((row) => {
        const descInput = row.querySelector('.servicio-descripcion');
        const ordenSpan = row.querySelector('[data-orden]');
        if (descInput && descInput.value.trim()) {
            servicios.push({
                descripcion: descInput.value.trim(),
                estado: 'PENDIENTE',
                orden_visual: ordenSpan ? parseInt(ordenSpan.dataset.orden, 10) : servicios.length + 1
            });
        }
    });

    const presupuestoItemsNorm = (window.presupuestoItems || []).map(it => ({
        producto_id: it.producto_id ?? it.id ?? null,
        proveedor_id: it.proveedor_id ?? null,
        descripcion: it.descripcion ?? it.nombre ?? '',
        cantidad: parseInt(it.cantidad ?? 1, 10) || 1,
        precio_unitario: parseFloat(it.precio_unitario ?? it.precio ?? 0) || 0,
        costo_unitario: parseFloat(it.costo_unitario ?? it.costo_promedio ?? 0) || 0,
        condicion_item: it.condicion_item ?? (it.tipo === 'SERVICIO' ? 'SERVICIO' : 'NUEVO'),
        tipo_item: it.tipo_item ?? (it.tipo === 'SERVICIO' ? 'MANO_OBRA' : 'REPUESTO'),
        iva_porcentaje: 0,
        notas: it.notas ?? 'Anexado de presupuesto'
    }));

    const itemsParaEnviar = window.itemsOrden.length > 0
        ? [...window.itemsOrden]
        : presupuestoItemsNorm;

    const csrfSafe = String(window.CSRF_TOKEN || '').trim().replace(/^["']+|["']+$/g, '');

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
        checklist: checklist,
        servicios: servicios,
        items: itemsParaEnviar,
        es_ajustable: document.getElementById('chk_es_ajustable')?.checked ? 1 : 0,
        presupuesto_activo_id: window.presupuestoSeleccionadoId || null,
        csrf_token: csrfSafe
    };

    try {
        const resp = await fetch(`${URLROOT}/orden/guardarOrden`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfSafe,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const contentType = resp.headers.get('content-type') || '';
        const rawText = await resp.text();

        if (!resp.ok) {
            let parsed = null;
            try { parsed = JSON.parse(rawText); } catch (_) {}
            if (parsed && (parsed.error || parsed.mensaje)) {
                throw new Error(parsed.error || parsed.mensaje);
            }
            throw new Error('HTTP ' + resp.status + ': ' + rawText.slice(0, 300));
        }

        if (!contentType.includes('application/json')) {
            throw new Error('Respuesta no JSON: ' + rawText.slice(0, 200));
        }

        const res = JSON.parse(rawText);

        if (res.success) {
            AppUtils.showToast(res.mensaje || 'Orden creada correctamente', 'success');
            this.reset();
            window.itemsOrden = [];
            window.itemOrdenVisual = 0;
            window.renderItemsOrden();
            window.actualizarTotalesOrden();
            window.cerrarFormItemManual();
            const itemsContainer = document.getElementById('items-container');
            if (itemsContainer) itemsContainer.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic" id="empty-items-msg">No hay repuestos/mano de obra agregados.</div>';
            const checklistContainer = document.getElementById('checklist-container');
            if (checklistContainer) checklistContainer.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic" id="empty-checklist-msg">No hay items agregados</div>';
            const serviciosContainer = document.getElementById('servicios-container');
            if (serviciosContainer) serviciosContainer.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic" id="empty-servicios-msg">No hay servicios agregados</div>';
            if (typeof window.desanexarPresupuesto === 'function') window.desanexarPresupuesto(true);
            const inputNombre = document.getElementById('cliente_nombre');
            if (inputNombre) {
                inputNombre.value = '';
                inputNombre.classList.remove('bg-green-50');
                inputNombre.classList.add('bg-slate-100');
            }
        } else {
            AppUtils.showToast(res.error || res.mensaje || 'Error al guardar', 'error');
        }
    } catch (err) {
        console.error('Error al guardar orden:', err);
        AppUtils.showToast(err.message || 'Error de conexión al guardar orden', 'error');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
        if (window.lucide) lucide.createIcons();
    }
});
</script>

<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script>
    /* Inicializar módulo IVA por ítem para órdenes de servicio */
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof IVA_UI !== 'undefined' && typeof IVA_UI.init === 'function') {
            IVA_UI.init();
        }
    });
</script>