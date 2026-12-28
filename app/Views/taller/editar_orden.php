<?php
// Vista: taller/editar_orden.php
// Datos esperados: $orden, $staff, $user_role, $user_staff_id, $empresa
$ivaEmpresa = 19;
if (isset($empresa) && isset($empresa->iva) && $empresa->iva !== null) {
    $ivaEmpresa = (float)str_replace(',', '.', $empresa->iva);
}
?>
<script>
if (typeof URLROOT === 'undefined') {
    window.URLROOT = '<?php echo URLROOT; ?>';
}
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
                    <i data-lucide="edit" class="text-yellow-400"></i> Editar Orden #<?php echo str_pad($orden->id, 6, '0', STR_PAD_LEFT); ?>
                </h2>
                <p class="text-gray-400"><?php echo htmlspecialchars($orden->cliente_nombre); ?> • <?php echo htmlspecialchars($orden->placa); ?> • <?php echo htmlspecialchars($orden->marca . ' ' . $orden->modelo); ?></p>
            </div>
        </div>
        <div class="flex gap-2 w-full md:w-auto flex-wrap">
            <button onclick="imprimirOrden()" class="bg-slate-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-slate-700 transition flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i> Imprimir
            </button>
            <button onclick="imprimirOrdenSinCostos()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-indigo-700 transition flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i> Imprimir Sin Costos
            </button>
        </div>
    </div>

    <form id="formEditarOrden" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <input type="hidden" name="orden_id" value="<?php echo $orden->id; ?>">

        <!-- Información General -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Información del Vehículo</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="relative">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Placa *</label>
                        <input type="text" name="placa" id="inputPlaca" required
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none font-bold text-navy-blue"
                            placeholder="ABC-123"
                            value="<?php echo htmlspecialchars($orden->placa); ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Marca *</label>
                        <input type="text" name="marca" required placeholder="Ej: Toyota"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo htmlspecialchars($orden->marca); ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Modelo *</label>
                        <input type="text" name="modelo" required placeholder="Ej: Corolla"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo htmlspecialchars($orden->modelo); ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Año / Color</label>
                        <div class="flex gap-2">
                            <input type="number" name="anio" placeholder="Año" class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                                value="<?php echo htmlspecialchars($orden->anio ?? ''); ?>">
                            <input type="text" name="color" placeholder="Color" class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                                value="<?php echo htmlspecialchars($orden->color ?? ''); ?>">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Kilometraje *</label>
                        <input type="number" name="kilometraje" required class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo htmlspecialchars($orden->kilometraje); ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nivel de Combustible</label>
                        <select name="nivel_combustible" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none">
                            <option value="E" <?php echo $orden->nivel_combustible === 'E' ? 'selected' : ''; ?>>Vacío (E)</option>
                            <option value="1/4" <?php echo $orden->nivel_combustible === '1/4' ? 'selected' : ''; ?>>1/4</option>
                            <option value="1/2" <?php echo $orden->nivel_combustible === '1/2' ? 'selected' : ''; ?>>1/2</option>
                            <option value="3/4" <?php echo $orden->nivel_combustible === '3/4' ? 'selected' : ''; ?>>3/4</option>
                            <option value="F" <?php echo $orden->nivel_combustible === 'F' ? 'selected' : ''; ?>>Lleno (F)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Fecha de Entrega Estimada</label>
                        <input type="datetime-local" name="fecha_entrega" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo $orden->fecha_entrega_estimada ? date('Y-m-d\TH:i', strtotime($orden->fecha_entrega_estimada)) : ''; ?>">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Mecánico Asignado</label>
                        <select name="mecanico_id" class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none font-bold text-navy-blue">
                            <option value="">-- SIN ASIGNAR --</option>
                            <?php foreach ($staff as $s): ?>
                            <option value="<?php echo $s->id; ?>" <?php echo $orden->mecanico_id == $s->id ? 'selected' : ''; ?>><?php echo $s->nombre; ?> (<?php echo $s->cargo; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mt-6">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Motivo de Ingreso / Observaciones</label>
                    <textarea name="observaciones_entrada" rows="4"
                        class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"><?php echo htmlspecialchars($orden->diagnostico_entrada ?? ''); ?></textarea>
                </div>

                <div class="mt-6">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Observaciones de Salida / Diagnóstico Final</label>
                    <textarea name="observaciones" rows="3"
                        class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"><?php echo htmlspecialchars($orden->observaciones ?? ''); ?></textarea>
                </div>

                <div class="mt-6">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Diagnóstico de Salida</label>
                    <textarea name="diagnostico_salida" rows="3"
                        class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"><?php echo htmlspecialchars($orden->diagnostico_salida ?? ''); ?></textarea>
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
                        <?php if (!empty($orden->servicios)): ?>
                            <?php foreach ($orden->servicios as $index => $serv): ?>
                            <div class="servicio-row flex flex-col gap-2 p-3 bg-blue-50 rounded-xl border border-blue-100">
                                <div class="flex justify-between items-center">
                                    <div class="flex items-center gap-2 flex-1">
                                        <span class="text-xs font-black text-blue-700 bg-blue-100 px-2 py-0.5 rounded w-6 text-center" data-orden="<?php echo $index + 1; ?>"><?php echo $index + 1; ?></span>
                                        <textarea class="text-xs font-medium text-navy-blue bg-transparent outline-none flex-1 resize-none servicio-descripcion" rows="1" style="min-height: 28px;"><?php echo htmlspecialchars($serv->descripcion); ?></textarea>
                                    </div>
                                    <button type="button" onclick="eliminarFilaServicio(this)" class="text-rose-500 hover:text-rose-700">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                        <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-servicios-msg">
                            No hay servicios agregados
                        </div>
                        <?php endif; ?>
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
                                <input type="checkbox" id="chk_es_ajustable" name="es_ajustable" <?php echo $orden->es_ajustable ? 'checked' : ''; ?> class="w-4 h-4 text-neon-green border-slate-300 rounded focus:ring-neon-green">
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
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-purple-700">
                                    <input type="checkbox" id="item_aplicar_iva" class="w-4 h-4 text-purple-600 border-purple-300 rounded focus:ring-purple-500">
                                    <span>Aplicar IVA</span>
                                </label>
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
                            <?php if (!empty($orden->repuestos)): ?>
                                <?php foreach ($orden->repuestos as $index => $rep): ?>
                                <div class="item-orden-row flex flex-col gap-2 p-3 bg-white border border-slate-200 rounded-xl" data-index="<?php echo $index; ?>">
                                    <div class="flex justify-between items-start">
                                        <div class="flex items-center gap-2 flex-1 min-w-0">
                                            <span class="text-xs font-black <?php echo $rep->tipo_item === 'REPUESTO' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'; ?> px-2 py-0.5 rounded w-6 text-center"><?php echo $index + 1; ?></span>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-bold text-navy-blue truncate"><?php echo $rep->tipo_item === 'REPUESTO' ? '🔧' : '👨‍🔧'; ?> <?php echo htmlspecialchars($rep->descripcion); ?></p>
                                                <p class="text-[10px] text-slate-500"><?php echo htmlspecialchars($rep->notas ?? ''); ?></p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 ml-2">
                                            <span class="text-sm font-bold text-slate-700">$<?php echo number_format($rep->total, 2); ?></span>
                                            <button type="button" onclick="eliminarItemOrden(<?php echo $index; ?>)" class="text-rose-500 hover:text-rose-700 p-1" title="Eliminar">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-[10px] text-slate-600 pl-8">
                                        <?php if ($rep->tipo_item === 'REPUESTO'): ?>
                                        <span>Cant: <strong><?php echo $rep->cantidad; ?></strong></span>
                                        <span>Precio: <strong>$<?php echo number_format($rep->precio_unitario, 2); ?></strong></span>
                                        <span>Subtotal: <strong>$<?php echo number_format($rep->subtotal, 2); ?></strong></span>
                                        <?php else: ?>
                                        <span>Monto: <strong>$<?php echo number_format($rep->precio_unitario, 2); ?></strong></span>
                                        <?php endif; ?>
                                        <span>IVA: <strong><?php echo $rep->iva_porcentaje; ?>%</strong></span>
                                        <span>Total: <strong class="text-navy-blue">$<?php echo number_format($rep->total, 2); ?></strong></span>
                                    </div>
                                                                    <!-- Toggle IVA por ítem -->
                                                                    <div class="mt-2 flex items-center gap-2">
                                                                        <input type="checkbox" 
                                                                               id="item_iva_<?php echo $index; ?>" 
                                                                               name="items[<?php echo $index; ?>][aplica_iva]" 
                                                                               class="iva-toggle"
                                                                               aria-checked="<?php echo ($rep->aplica_iva ?? 0) ? 'true' : 'false'; ?>" 
                                                                               <?php echo ($rep->aplica_iva ?? 0) ? 'checked' : ''; ?>
                                                                               onchange="toggleItemIVAEditar(this, <?php echo $index; ?>)">
                                                                        <span class="text-xs text-slate-600">Aplicar IVA</span>
                                                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                            <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-items-msg">
                                No hay repuestos/mano de obra agregados.
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Totales -->
                    <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-600">Subtotal Repuestos:</span>
                            <span id="total-repuestos" class="font-bold text-slate-800">$<?php echo number_format($orden->total_repuestos ?? 0, 2); ?></span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-medium text-slate-600">Subtotal Mano de Obra:</span>
                            <span id="total-mano-obra" class="font-bold text-slate-800">$<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></span>
                        </div>
                        <div class="flex justify-between items-center text-sm border-t border-slate-200 pt-2">
                            <span class="font-medium text-slate-600">IVA:</span>
                            <span id="total-iva" class="font-bold text-slate-800">$<?php echo number_format(($orden->total_general ?? 0) * 0.19 / 1.19, 2); ?></span>
                        </div>
                        <div class="flex justify-between items-center text-lg border-t-2 border-slate-300 pt-2">
                            <span class="font-black text-navy-blue">TOTAL GENERAL:</span>
                            <span id="total-general" class="font-black text-neon-green">$<?php echo number_format($orden->total_general ?? 0, 2); ?></span>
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
                    <?php if (!empty($orden->checklist)): ?>
                        <?php foreach ($orden->checklist as $item): ?>
                        <div class="flex flex-col gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100">
                            <div class="flex justify-between items-center">
                                <input type="text" class="text-xs font-black text-navy-blue bg-transparent outline-none flex-1 checklist-item-name" value="<?php echo htmlspecialchars($item->item); ?>">
                                <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <input type="text" class="text-[10px] w-full border-b border-slate-200 focus:border-neon-green outline-none bg-transparent checklist-item-note" value="<?php echo htmlspecialchars($item->observacion ?? ''); ?>" placeholder="Observación o estado...">
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-checklist-msg">
                        No hay items agregados
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Adjuntos / Fotos -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="image" class="text-purple-600"></i> Adjuntos / Fotos (<?php echo count($orden->adjuntos ?? []); ?>)
                    </h3>
                    <label class="cursor-pointer bg-purple-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-purple-700 transition flex items-center gap-2">
                        <i data-lucide="upload" class="w-4 h-4"></i> Subir Foto
                        <input type="file" id="inputAdjunto" accept="image/*,application/pdf" class="hidden" onchange="subirAdjunto(this.files[0])">
                    </label>
                </div>
                
                <div id="adjuntos-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                    <?php if (!empty($orden->adjuntos)): ?>
                        <?php foreach ($orden->adjuntos as $adj): ?>
                        <div class="relative group bg-white border border-slate-200 rounded-xl overflow-hidden">
                            <?php if (str_starts_with($adj->mime_type, 'image/')): ?>
                            <img src="<?php echo URLROOT . '/' . $adj->ruta_archivo; ?>" alt="<?php echo htmlspecialchars($adj->nombre_archivo); ?>" class="w-full h-32 object-cover">
                            <?php else: ?>
                            <div class="w-full h-32 bg-slate-100 flex items-center justify-center">
                                <i data-lucide="file" class="w-12 h-12 text-slate-400"></i>
                            </div>
                            <?php endif; ?>
                            <div class="p-2">
                                <p class="text-xs font-medium text-navy-blue truncate"><?php echo htmlspecialchars($adj->nombre_archivo); ?></p>
                                <p class="text-[10px] text-slate-500"><?php echo $adj->tipo; ?> • <?php echo date('d/m/Y H:i', strtotime($adj->fecha_subida)); ?></p>
                                <?php if (!empty($adj->descripcion)): ?>
                                <p class="text-[10px] text-slate-600 mt-1 line-clamp-2"><?php echo htmlspecialchars($adj->descripcion); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button onclick="eliminarAdjunto(<?php echo $adj->id; ?>)" class="bg-red-500 text-white p-1 rounded hover:bg-red-600" title="Eliminar">
                                    <i data-lucide="trash-2" class="w-3 h-3"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="col-span-full text-center py-8 text-slate-400">
                        <i data-lucide="image" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                        <p>No hay adjuntos</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="button" onclick="window.location.href='<?php echo URLROOT; ?>/taller'" class="flex-1 bg-slate-200 text-slate-700 py-3 rounded-xl font-bold hover:bg-slate-300 transition uppercase tracking-widest">
                    Cancelar
                </button>
                <button type="submit" class="flex-1 bg-yellow-600 text-white font-black py-3 rounded-xl shadow-lg hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-2 uppercase tracking-widest">
                    <i data-lucide="save"></i> Guardar Cambios
                </button>
            </div>
        </div>
    </form>
</div>

<script src="<?php echo URL_JS; ?>taller_editar_orden.js"></script>

<script>
const IVA_RATE_ORDEN = <?php echo json_encode((float)str_replace(',', '.', $empresa->iva ?? 0) / 100); ?>;

// Cargar items existentes en window.itemsOrden
window.itemsOrden = [];
window.itemOrdenVisual = 0;

<?php if (!empty($orden->repuestos)): ?>
    <?php foreach ($orden->repuestos as $index => $rep): ?>
    window.itemsOrden.push({
        orden_visual: <?php echo $index + 1; ?>,
        producto_id: <?php echo $rep->producto_id ?? 'null'; ?>,
        proveedor_id: <?php echo $rep->proveedor_id ? "'" . $rep->proveedor_id . "'" : 'null'; ?>,
        descripcion: "<?php echo addslashes($rep->descripcion); ?>",
        cantidad: <?php echo $rep->cantidad; ?>,
        precio_unitario: <?php echo $rep->precio_unitario; ?>,
        costo_unitario: <?php echo $rep->costo_unitario ?? 0; ?>,
        condicion_item: "<?php echo $rep->condicion_item ?? 'NUEVO'; ?>",
        tipo_item: "<?php echo $rep->tipo_item; ?>",
        iva_porcentaje: <?php echo $rep->iva_porcentaje ?? 0; ?>,
        iva_monto: <?php echo $rep->iva_monto ?? 0; ?>,
        subtotal: <?php echo $rep->subtotal ?? ($rep->precio_unitario * $rep->cantidad); ?>,
        total: <?php echo $rep->total; ?>,
        notas: "<?php echo addslashes($rep->notas ?? ''); ?>"
    });
    window.itemOrdenVisual = <?php echo $index + 1; ?>;
    <?php endforeach; ?>
<?php endif; ?>

// Toggle IVA para ítem en edición de orden
// Actualiza el input hidden name="items[index][aplica_iva]" al cambiar el checkbox
function toggleItemIVAEditar(checkbox, index) {
    const nameValue = 'items[' + index + '][aplica_iva]';
    const hiddenInput = document.querySelector(`input[name="${nameValue}"]`);
    if (hiddenInput) {
        hiddenInput.value = checkbox.checked ? "1" : "0";
    }
}

// Inicializar toggles IVA al cargar la página
document.addEventListener('DOMContentLoaded', () => {
    // Inicializar buscador de placa
    const inputPlaca = document.getElementById('inputPlaca');
    window.placaResults = document.getElementById('placa_results');
    window.clienteResults = document.getElementById('cliente_results');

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
        document.getElementById('item_aplicar_iva').checked = false;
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
        document.getElementById('item_aplicar_iva').checked = false;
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
        const aplicarIva = !!document.getElementById('item_aplicar_iva')?.checked;
        const iva = aplicarIva ? IVA_RATE_ORDEN : 0;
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
            producto_id: productoId ? parseInt(productoId, 10) : null,
            proveedor_id: proveedorId || null,
            descripcion: descripcion,
            cantidad: cantidad,
            precio_unitario: precio,
            costo_unitario: costo,
            condicion_item: condicion,
            tipo_item: tipo,
            iva_porcentaje: iva,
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
            const ivaTexto = item.iva_porcentaje > 0 ? `${item.iva_porcentaje}%` : 'No aplica';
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
                            <button type="button" onclick="eliminarItemOrden(${index})" class="text-rose-500 hover:text-rose-700 p-1" title="Eliminar">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-[10px] text-slate-600 pl-8">
                        ${detalle}
                        <span>IVA: <strong>${ivaTexto}</strong></span>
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

    function actualizarTotalesOrden() {
        let totalRepuestos = 0;
        let totalManoObra = 0;
        let totalIva = 0;
        window.itemsOrden.forEach(item => {
            if (item.tipo_item === 'REPUESTO') totalRepuestos += item.total;
            else totalManoObra += item.total;
            totalIva += item.iva_monto || 0;
        });
        const totalGeneral = totalRepuestos + totalManoObra;
        document.getElementById('total-repuestos').textContent = '$' + totalRepuestos.toFixed(2);
        document.getElementById('total-mano-obra').textContent = '$' + totalManoObra.toFixed(2);
        document.getElementById('total-iva').textContent = '$' + totalIva.toFixed(2);
        document.getElementById('total-general').textContent = '$' + totalGeneral.toFixed(2);
    }

    // Render inicial
    renderItemsOrden();
    actualizarTotalesOrden();

    // Checklist inputs uppercase
    document.querySelectorAll('.checklist-item-name, .checklist-item-note').forEach(input => {
        input.addEventListener('input', function() { this.value = this.value.toUpperCase(); });
    });

    // Servicios
    document.querySelectorAll('.servicio-descripcion').forEach(textarea => {
        textarea.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    });
});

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

async function subirAdjunto(file) {
    if (!file) return;
    
    const formData = new FormData();
    formData.append('orden_id', <?php echo $orden->id; ?>);
    formData.append('archivo', file);
    formData.append('tipo', 'FOTO_DANADO');
    formData.append('descripcion', 'Foto subida desde edición de orden');
    
    try {
        const resp = await fetch(`${URLROOT}/orden/subirAdjunto`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
            body: formData
        });
        const res = await resp.json();
        if (res.success) {
            AppUtils.showToast('Foto subida', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    } catch (e) {
        AppUtils.showToast('Error de conexión', 'error');
    }
}

function eliminarAdjunto(adjuntoId) {
    if (!confirm('¿Eliminar este adjunto?')) return;
    
    fetch(`${URLROOT}/orden/eliminarAdjunto`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
        body: JSON.stringify({ adjunto_id: adjuntoId })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast('Adjunto eliminado', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    });
}

function imprimirOrden() {
    window.open(`${URLROOT}/orden/imprimir/<?php echo $orden->id; ?>`, '_blank');
}

function imprimirOrdenSinCostos() {
    window.open(`${URLROOT}/orden/imprimirSinCostos/<?php echo $orden->id; ?>`, '_blank');
}

document.getElementById('formEditarOrden').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalContent = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i data-lucide="loader" class="animate-spin w-5 h-5 mr-2"></i> Guardando...';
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

    const data = {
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
        checklist: checklist,
        servicios: servicios,
        items: window.itemsOrden,
        es_ajustable: document.getElementById('chk_es_ajustable')?.checked ? 1 : 0
    };

    try {
        const resp = await fetch(`${URLROOT}/orden/guardarEdicion`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>'
            },
            body: JSON.stringify(data)
        });
        const contentType = resp.headers.get('content-type') || '';
        if (!resp.ok) {
            const text = await resp.text().catch(() => '');
            throw new Error('HTTP ' + resp.status + ': ' + text.slice(0, 200));
        }
        if (!contentType.includes('application/json')) {
            const text = await resp.text().catch(() => '');
            throw new Error('Respuesta no JSON: ' + text.slice(0, 200));
        }
        const res = await resp.json();
        if (res.success) {
            AppUtils.showToast(res.mensaje, 'success');
            setTimeout(() => {
                window.location.href = `${URLROOT}/orden/detalle/${data.orden_id}`;
            }, 1000);
        } else {
            AppUtils.showToast(res.error || res.mensaje || 'Error al guardar', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalContent;
            if (window.lucide) lucide.createIcons();
        }
    } catch (err) {
        console.error('Error al guardar edición:', err);
        AppUtils.showToast('Error de conexión al guardar', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
        if (window.lucide) lucide.createIcons();
    }
});
</script>

        <script src="<?php echo URL_JS; ?>iva-item.js"></script>
        <script>
            // Inicializar módulo IVA por ítem para edición de órdenes
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof IVA_UI !== 'undefined' && typeof IVA_UI.init === 'function') {
                    IVA_UI.init();
                }
            });
        </script>