<script>
// Definir URLROOT solo si no ha sido definida por el header para evitar SyntaxError
if (typeof URLROOT === 'undefined') {
    window.URLROOT = '<?php echo URLROOT; ?>';
}
</script>

<div class="space-y-6">
    <div
        class="bg-navy-blue p-6 rounded-xl border border-gray-800 shadow-lg flex flex-col md:flex-row justify-between items-center gap-4">
        <div class="flex items-center gap-4">
            <a href="<?php echo URLROOT; ?>/taller" class="text-gray-400 hover:text-white transition-colors"
                title="Volver">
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
            <a href="<?php echo URLROOT; ?>/taller"
                class="flex-1 md:flex-none justify-center bg-white/10 border border-white/20 text-white font-bold px-4 py-2 rounded-lg hover:bg-white/20 transition-all flex items-center gap-2 uppercase text-[10px]">
                <i data-lucide="layout-dashboard" class="w-4 h-4 text-neon-green"></i> Taller Activo
            </a>
            <a href="<?php echo URLROOT; ?>/taller/cerradas"
                class="flex-1 sm:flex-none justify-center bg-white border border-slate-200 text-navy-blue font-bold px-4 py-2 rounded-lg hover:bg-slate-50 transition-all flex items-center gap-2 uppercase text-xs">
                <i data-lucide="archive" class="w-4 h-4"></i> Historial
            </a>
            <a href="<?php echo URLROOT; ?>/taller/cerradas"
                class="flex-1 md:flex-none justify-center bg-white/10 border border-white/20 text-white font-bold px-4 py-2 rounded-lg hover:bg-white/20 transition-all flex items-center gap-2 uppercase text-[10px]">
                <i data-lucide="archive" class="w-4 h-4"></i> Ver Cerradas
            </a>
        </div>
    </div>

    <form id="formNuevaOrden" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Información General -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <?php if(isset($data['vehiculo']) && $data['vehiculo']): ?>
                <div class="mb-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-xs font-bold text-green-800 uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="car" class="w-4 h-4"></i> VEHÍCULO ENCONTRADO DESDE HISTORIAL QR
                    </p>
                    <p class="text-sm text-green-700 mt-1">Los datos del vehículo han sido pre-cargados automáticamente.
                    </p>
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
                        <div id="placa_results"
                            class="absolute w-full mt-1 max-h-60 overflow-y-auto hidden border border-slate-200 rounded-xl shadow-2xl bg-white z-[100] py-1">
                        </div>
                    </div>
                    <div class="relative">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Identificación Cliente
                            *</label>
                        <input type="text" name="cliente_id" id="cliente_id" required placeholder="Cédula o NIT"
                            autocomplete="off"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                            value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] && isset($data['vehiculo']->cliente_id) ? htmlspecialchars($data['vehiculo']->cliente_id) : ''; ?>">
                        <div id="cliente_results"
                            class="absolute w-full mt-1 max-h-60 overflow-y-auto hidden border border-slate-200 rounded-xl shadow-2xl bg-white z-[100] py-1">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nombre del Cliente</label>
                        <input type="text" id="cliente_nombre" readonly
                            class="w-full bg-slate-100 border border-gray-200 rounded-lg px-4 py-2 outline-none font-bold text-navy-blue italic"
                            placeholder="Ingrese ID para buscar..."
                            value="<?php echo isset($data['cliente']) && $data['cliente'] ? htmlspecialchars($data['cliente']->nombre) : (isset($data['vehiculo']) && $data['vehiculo'] && isset($data['vehiculo']->cliente_nombre) ? htmlspecialchars($data['vehiculo']->cliente_nombre) : ''); ?>">
                        <?php if(isset($data['vehiculo']) && $data['vehiculo'] && isset($data['vehiculo']->cliente_id)): ?>
                        <div class="mt-1">
                            <?php if(isset($data['cliente']) && $data['cliente']): ?>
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
                        <select name="mecanico_id"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none font-bold text-navy-blue">
                            <option value="">-- ASIGNAR MÁS TARDE --</option>
                            <?php foreach($data['staff'] as $s): ?>
                            <option value="<?php echo $s->id; ?>"><?php echo $s->nombre; ?> (<?php echo $s->cargo; ?>)
                            </option>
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
                            <input type="number" name="anio" placeholder="Año"
                                class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                                value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->anio) : ''; ?>">
                            <input type="text" name="color" placeholder="Color"
                                class="w-1/2 bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                                value="<?php echo isset($data['vehiculo']) && $data['vehiculo'] ? htmlspecialchars($data['vehiculo']->color) : ''; ?>">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Kilometraje *</label>
                        <input type="number" name="kilometraje" required
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nivel de Combustible</label>
                        <select name="nivel_combustible"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none">
                            <option value="E">Vacío (E)</option>
                            <option value="1/4">1/4</option>
                            <option value="1/2">1/2</option>
                            <option value="3/4">3/4</option>
                            <option value="F">Lleno (F)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Fecha de Entrega
                            Estimada</label>
                        <input type="datetime-local" name="fecha_entrega"
                            class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none">
                    </div>
                </div>

                <!-- Buscar y Anexar Presupuesto Activo -->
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
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Motivo de Ingreso /
                        Observaciones</label>
                    <textarea name="observaciones_entrada" rows="4"
                        class="w-full bg-slate-50 border border-gray-200 rounded-lg px-4 py-2 focus:ring-2 focus:ring-neon-green outline-none"
                        placeholder="Describa el problema o el servicio solicitado..."></textarea>
                </div>

                <!-- Servicios / Revisiones a Realizar -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-lg font-bold text-slate-800">Servicios / Revisiones a Realizar</h3>
                        <button type="button" onclick="agregarFilaServicio()"
                            class="text-[10px] bg-blue-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all">
                            + Agregar Servicio
                        </button>
                    </div>
                    <div id="servicios-container" class="space-y-3 max-h-[400px] overflow-y-auto pr-2">
                        <!-- Las filas se insertan aquí -->
                        <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-servicios-msg">
                            No hay servicios agregados
                        </div>
                    </div>
                </div>

                <!-- REPUESTOS / ITEMS (Estilo Facturación) -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                            <i data-lucide="package" class="text-purple-600"></i> Repuestos / Items
                        </h3>
                        <label class="flex items-center gap-2 text-xs cursor-pointer">
                            <input type="checkbox" id="chk_es_ajustable" name="es_ajustable" checked class="w-4 h-4 text-neon-green border-slate-300 rounded focus:ring-neon-green">
                            <span class="font-medium text-slate-700">Orden ajustable a cambios</span>
                        </label>
                    </div>
                    
                    <!-- Buscador de Repuestos (igual que facturación) -->
                    <div class="mb-4">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Buscar Repuesto / Servicio</label>
                        <div class="relative">
                            <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                            <input type="text" id="buscarRepuestoOS" placeholder="Escriba nombre, código o categoría..." 
                                class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg focus:ring-2 focus:ring-neon-green focus:border-neon-green outline-none text-sm">
                            <div id="repuesto-os-results" class="absolute w-full mt-1 max-h-80 overflow-y-auto hidden border border-slate-200 rounded-xl shadow-2xl bg-white z-[100] py-1"></div>
                        </div>
                    </div>

                    <!-- Formulario para agregar item manual (repuesto o mano de obra) -->
                    <div id="form-item-manual" class="hidden p-4 bg-purple-50 border border-purple-200 rounded-xl space-y-3">
                        <div class="flex justify-between items-center">
                            <h4 class="text-sm font-bold text-purple-800">Agregar Item Manual</h4>
                            <button type="button" onclick="cerrarFormItemManual()" class="text-purple-500 hover:text-purple-700">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-purple-700 mb-1">Tipo</label>
                                <select id="item_tipo" class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm">
                                    <option value="REPUESTO">🔧 Repuesto</option>
                                    <option value="MANO_OBRA">👨‍🔧 Mano de Obra</option>
                                </select>
                            </div>
                            <div>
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
                            <input type="text" id="item_descripcion" placeholder="Ej: Filtro de aceite / Cambio de aceite" 
                                class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm uppercase">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-purple-700 mb-1">Cantidad</label>
                                <input type="number" id="item_cantidad" value="1" min="1" 
                                    class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm text-center">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-purple-700 mb-1">Precio Unit. $</label>
                                <input type="number" id="item_precio" value="0" min="0" step="0.01" 
                                    class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm text-right">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-purple-700 mb-1">Costo Unit. $</label>
                                <input type="number" id="item_costo" value="0" min="0" step="0.01" 
                                    class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm text-right">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-purple-700 mb-1">IVA %</label>
                                <input type="number" id="item_iva" value="19" min="0" max="100" step="0.01" 
                                    class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm text-center">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-purple-700 mb-1">Notas</label>
                            <input type="text" id="item_notas" placeholder="Observaciones adicionales..." 
                                class="w-full bg-white border border-purple-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 outline-none text-sm uppercase">
                        </div>
                        <button type="button" onclick="agregarItemManual()" class="w-full bg-purple-600 text-white py-2 rounded-lg font-bold uppercase hover:bg-purple-700 transition-all">
                            <i data-lucide="plus" class="w-4 h-4 inline mr-1"></i> Agregar a la Orden
                        </button>
                    </div>

                    <!-- Lista de items agregados -->
                    <div class="space-y-2">
                        <div id="items-container" class="space-y-2 max-h-[300px] overflow-y-auto pr-2">
                            <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-items-msg">
                                No hay repuestos/items agregados. Use el buscador o "Agregar Manual".
                            </div>
                        </div>
                    </div>

                    <!-- Totales -->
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
                            <span class="font-medium text-slate-600">IVA (19%):</span>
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
                    <button type="button" onclick="agregarFilaChecklist()"
                        class="text-[10px] bg-navy-blue text-neon-green px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all">
                        + Agregar
                    </button>
                </div>
                <div id="checklist-container" class="space-y-3 max-h-[400px] overflow-y-auto pr-2">
                    <!-- Las filas se insertan aquí -->
                    <div class="text-center py-4 text-slate-400 text-xs italic" id="empty-checklist-msg">
                        No hay items agregados
                    </div>
                </div>
            </div>

            <button type="submit"
                class="w-full bg-neon-green text-navy-blue font-black py-4 rounded-xl shadow-lg hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-2 uppercase tracking-widest">
                <i data-lucide="save"></i> Crear Orden de Servicio
            </button>
        </div>
    </form>
</div>

<script src="<?php echo URL_JS; ?>taller_nueva_orden.js"></script>

<script>
// Lógica para auto-completar datos si existen en la BD y sugerir registro
document.addEventListener('DOMContentLoaded', () => {
    const inputPlaca = document.getElementById('inputPlaca');
    const placaResults = document.getElementById('placa_results');
    const inputClienteId = document.getElementById('cliente_id');
    const clienteResults = document.getElementById('cliente_results');
    const inputClienteNombre = document.getElementById('cliente_nombre');
    let searchTimerPlaca;
    let searchTimerCliente;

    // Auto-cargar datos del vehículo cuando la página se carga con placa pre-cargada (desde historial QR)
    if (inputPlaca && inputPlaca.value.trim().length >= 3) {
        // Aplicar estilos visuales para indicar que los datos son pre-cargados
        inputPlaca.classList.add('bg-green-50', 'border-green-300');

        // Marcar campos del vehículo como pre-cargados
        document.querySelectorAll('[name="marca"], [name="modelo"], [name="anio"], [name="color"]').forEach(
            input => {
                if (input.value) {
                    input.classList.add('bg-green-50', 'border-green-300');
                }
            });

        if (inputClienteNombre && inputClienteNombre.value) {
            inputClienteNombre.classList.add('bg-green-50', 'border-green-300');
            inputClienteId.classList.add('bg-green-50', 'border-green-300');
        }

        // Simular el evento blur para buscar el último kilometraje automáticamente
        setTimeout(() => {
            if (inputPlaca.value.trim()) {
                const event = new Event('blur');
                inputPlaca.dispatchEvent(event);
            }
        }, 800);
    }

    // Buscar por Placa - MEJORADO: No borra cliente si está siendo editado
    inputPlaca?.addEventListener('blur', async function() {
        const placa = this.value.trim();
        if (placa.length < 3) {
            // Clear vehicle fields only
            document.querySelector('[name="marca"]').value = '';
            document.querySelector('[name="modelo"]').value = '';
            document.querySelector('[name="anio"]').value = '';
            document.querySelector('[name="color"]').value = '';
            // NO limpiar campos de cliente automáticamente - el usuario puede estar escribiendo
            return;
        }

        try {
            const resp = await fetch(`${URLROOT}/taller/obtenerVehiculoPorPlaca/${placa}`);
            const res = await resp.json();

            if (res.success && res.data) {
                const v = res.data;
                // Llenar campos del vehículo
                document.querySelector('[name="marca"]').value = v.marca || '';
                document.querySelector('[name="modelo"]').value = v.modelo || '';
                document.querySelector('[name="anio"]').value = v.anio || '';
                document.querySelector('[name="color"]').value = v.color || '';

                // Llenar datos del cliente asociado SOLO si el campo cliente está vacío
                if (v.cliente_id && !inputClienteId.value.trim()) {
                    inputClienteId.value = v.cliente_id;
                    inputClienteNombre.value = v.cliente_nombre || '';
                    inputClienteNombre.classList.add('bg-green-50');
                } else if (!v.cliente_id && !inputClienteId.value.trim()) {
                    inputClienteId.value = '';
                    inputClienteNombre.value = '';
                    inputClienteNombre.classList.remove('bg-green-50');
                }
                // Si el usuario ya escribió un cliente_id, respetar su entrada

                // NEW: Populate last known mileage
                const inputKilometraje = document.querySelector('[name="kilometraje"]');
                if (inputKilometraje && res.ultimo_kilometraje) {
                    inputKilometraje.value = res.ultimo_kilometraje;
                    AppUtils.showToast(
                        `Vehículo encontrado. Último kilometraje: ${res.ultimo_kilometraje}`,
                        'success');
                } else {
                    AppUtils.showToast('Vehículo encontrado: Datos cargados', 'success');
                }
            } else {
                // Vehicle not found, clear vehicle fields only
                document.querySelector('[name="marca"]').value = '';
                document.querySelector('[name="modelo"]').value = '';
                document.querySelector('[name="anio"]').value = '';
                document.querySelector('[name="color"]').value = '';
                // NO tocar campos de cliente
                AppUtils.showToast(`Vehículo con placa "${placa}" no encontrado.`, 'warning');
            }
        } catch (e) {
            console.error("Error buscando placa:", e);
            // Clear vehicle fields on error
            document.querySelector('[name="marca"]').value = '';
            document.querySelector('[name="modelo"]').value = '';
            document.querySelector('[name="anio"]').value = '';
            document.querySelector('[name="color"]').value = '';
            // NO tocar campos de cliente
            AppUtils.showToast('Error de conexión al buscar vehículo.', 'error');
        }
    });

    // Búsqueda en tiempo real para Placas
    inputPlaca?.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        const term = this.value.trim();

        clearTimeout(searchTimerPlaca);
        if (term.length < 2) {
            placaResults.classList.add('hidden');
            return;
        }

        searchTimerPlaca = setTimeout(async () => {
            try {
                const resp = await fetch(
                    `${URLROOT}/taller/buscar?q=${encodeURIComponent(term)}`);
                const data = await resp.json();

                if (data.success && data.results) {
                    const vehicles = data.results.filter(r => r.tipo === 'placa');
                    if (vehicles.length > 0) {
                        placaResults.innerHTML = vehicles.map(v => `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0 flex items-center gap-3 group" onclick="document.getElementById('inputPlaca').value='${v.id}'; document.getElementById('placa_results').classList.add('hidden'); document.getElementById('inputPlaca').dispatchEvent(new Event('blur'));">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-navy-blue group-hover:bg-neon-green transition-colors">
                                    <i data-lucide="truck" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-navy-blue uppercase">${v.title}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">${v.subtitle}</p>
                                </div>
                            </div>
                        `).join('');
                        placaResults.classList.remove('hidden');
                        if (window.lucide) lucide.createIcons();
                    } else {
                        placaResults.classList.add('hidden');
                    }
                }
            } catch (e) {
                console.error("Error searching plates:", e);
            }
        }, 300);
    });

    // Búsqueda en tiempo real para Clientes
    inputClienteId?.addEventListener('input', function() {
        const term = this.value.trim();

        clearTimeout(searchTimerCliente);
        if (term.length < 2) {
            clienteResults.classList.add('hidden');
            return;
        }

        searchTimerCliente = setTimeout(async () => {
            try {
                const resp = await fetch(
                    `${URLROOT}/taller/buscar?q=${encodeURIComponent(term)}`);
                const data = await resp.json();

                if (data.success && data.results) {
                    const clientes = data.results.filter(r => r.tipo === 'cliente');
                    if (clientes.length > 0) {
                        clienteResults.innerHTML = clientes.map(c => `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0 flex items-center gap-3 group" onclick="document.getElementById('cliente_id').value='${c.id}'; document.getElementById('cliente_results').classList.add('hidden'); document.getElementById('cliente_nombre').value='${c.title}'; document.getElementById('cliente_nombre').classList.add('bg-green-50'); document.getElementById('cliente_nombre').classList.remove('bg-slate-100');">
                                <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center text-blue-700 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <i data-lucide="user" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-navy-blue uppercase truncate">${c.title}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">ID: ${c.id}</p>
                                </div>
                            </div>
                        `).join('');
                        clienteResults.classList.remove('hidden');
                        if (window.lucide) lucide.createIcons();
                    } else {
                        clienteResults.classList.add('hidden');
                    }
                }
            } catch (e) {
                console.error("Error searching clients:", e);
            }
        }, 300);
    });

    // Convertir a mayúsculas mientras se escribe en observaciones_entrada
    const observacionesEntrada = document.querySelector('textarea[name="observaciones_entrada"]');
    if (observacionesEntrada) {
        observacionesEntrada.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }

    // =========================================================================
    // NUEVA FUNCIONALIDAD: REPUESTOS / ITEMS (Estilo Facturación)
    // Variables globales para acceso desde form submit
    // =========================================================================
    let itemsOrden = []; // Array local de items
    let itemOrdenVisual = 0;

    // Buscador de repuestos (igual que facturación)
        const buscarRepuestoInput = document.getElementById('buscarRepuestoOS');
        const repuestoResults = document.getElementById('repuesto-os-results');
        let searchTimerRepuesto;

        // Mostrar todos al hacer focus si está vacío
        buscarRepuestoInput?.addEventListener('focus', function() {
            if (this.value.trim().length === 0) {
                this.dispatchEvent(new Event('input'));
            }
        });
        buscarRepuestoInput?.addEventListener('input', function() {
            const term = this.value.trim();
            clearTimeout(searchTimerRepuesto);
        
            // Permitir búsqueda vacía para mostrar todos (term.length >= 0)
            searchTimerRepuesto = setTimeout(async () => {
                try {
                    const resp = await fetch(`${URLROOT}/orden/buscarRepuestos?term=${encodeURIComponent(term)}`);
                    const data = await resp.json();
                
                    if (data.success && data.data.length > 0) {
                        repuestoResults.innerHTML = data.data.map(item => {
                                                    const precioFinal = Number(item.precio_final || item.precio || 0);
                                                    const precioOriginal = Number(item.precio || 0);
                                                    const tienePromo = item.en_oferta_vigente && item.oferta_porcentaje > 0;
                                                    const proveedor = item.proveedor_nombre || 'Sin proveedor';
                                                    const esPropio = item.es_propio ? ' (PROPIO)' : '';
                            
                                                    return `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0 flex items-center gap-3 group" 
                                 onclick="seleccionarRepuestoOS(${JSON.stringify(item).replace(/"/g, '&quot;')})">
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
                                                                ` : `
                                                                    <span class="text-[10px] text-neon-green font-bold">$${precioFinal.toFixed(2)}</span>
                                                                `}
                                                                <span class="text-[10px] text-slate-500">|</span>
                                                                <span class="text-[10px] text-blue-600 font-medium truncate max-w-[150px]">${proveedor}${esPropio}</span>
                                                            </div>
                                </div>
                            </div>
                                                    `;
                                                }).join('');
                        repuestoResults.classList.remove('hidden');
                        if (window.lucide) lucide.createIcons();
                    } else {
                        repuestoResults.classList.add('hidden');
                    }
                } catch (e) {
                    console.error("Error buscando repuestos:", e);
                }
            }, 300);
        });

        // Seleccionar repuesto del buscador
        window.seleccionarRepuestoOS = function(item) {
            repuestoResults.classList.add('hidden');
            buscarRepuestoInput.value = '';
        
            // Mostrar formulario manual pre-llenado
            document.getElementById('item_tipo').value = 'REPUESTO';
            document.getElementById('item_condicion').value = item.condicion || 'NUEVO';
            document.getElementById('item_descripcion').value = item.nombre;
            document.getElementById('item_cantidad').value = 1;
            document.getElementById('item_precio').value = item.precio_final || item.precio || 0;
            document.getElementById('item_costo').value = item.costo_promedio || 0;
            document.getElementById('item_iva').value = 19;
            const proveedorInfo = item.proveedor_nombre ? ` | Proveedor: ${item.proveedor_nombre}${item.es_propio ? ' (PROPIO)' : ''}` : '';
            document.getElementById('item_notas').value = `Código: ${item.codigo || 'N/A'} | Marca: ${item.marca || 'N/A'}${proveedorInfo}`;
        
            // Guardar producto_id y proveedor_id en dataset del formulario
            const formManual = document.getElementById('form-item-manual');
            formManual.dataset.producto_id = item.id || '';
            formManual.dataset.proveedor_id = item.proveedor_id || '';
        
            formManual.classList.remove('hidden');
            formManual.scrollIntoView({ behavior: 'smooth', block: 'center' });
        };

        // Mostrar formulario manual vacío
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
            document.getElementById('item_iva').value = 19;
            document.getElementById('item_notas').value = '';
            formManual.classList.remove('hidden');
            formManual.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => document.getElementById('item_descripcion').focus(), 100);
        };

        window.cerrarFormItemManual = function() {
            document.getElementById('form-item-manual').classList.add('hidden');
        };

        // Agregar item manual a la lista
        window.agregarItemManual = function() {
            const tipo = document.getElementById('item_tipo').value;
            const descripcion = document.getElementById('item_descripcion').value.trim().toUpperCase();
            const cantidad = parseInt(document.getElementById('item_cantidad').value) || 1;
            const precio = parseFloat(document.getElementById('item_precio').value) || 0;
            const costo = parseFloat(document.getElementById('item_costo').value) || 0;
            const iva = parseFloat(document.getElementById('item_iva').value) || 0;
            const condicion = document.getElementById('item_condicion').value;
            const notas = document.getElementById('item_notas').value.trim().toUpperCase();
            const productoId = document.getElementById('form-item-manual').dataset.producto_id || null;
            const proveedorId = document.getElementById('form-item-manual').dataset.proveedor_id || null;

            if (!descripcion) {
                AppUtils.showToast('La descripción es obligatoria', 'warning');
                return;
            }

            if (precio <= 0 && tipo === 'REPUESTO') {
                if (!confirm('El precio es 0. ¿Desea continuar?')) return;
            }

            itemOrdenVisual++;
            const subtotal = precio * cantidad;
            const ivaMonto = subtotal * (iva / 100);
            const total = subtotal + ivaMonto;

            const item = {
                orden_visual: itemOrdenVisual,
                producto_id: productoId ? parseInt(productoId) : null,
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
            };

            itemsOrden.push(item);
            renderItemsOrden();
            cerrarFormItemManual();
            actualizarTotalesOrden();
            AppUtils.showToast(`${tipo === 'REPUESTO' ? 'Repuesto' : 'Mano de obra'} agregado`, 'success');
        };

        // Renderizar items en la lista
        function renderItemsOrden() {
            const container = document.getElementById('items-container');
            const emptyMsg = document.getElementById('empty-items-msg');
        
            if (itemsOrden.length === 0) {
                container.innerHTML = '<div class="text-center py-4 text-slate-400 text-xs italic" id="empty-items-msg">No hay repuestos/items agregados. Use el buscador o "Agregar Manual".</div>';
                return;
            }

            if (emptyMsg) emptyMsg.remove();

            container.innerHTML = itemsOrden.map((item, index) => {
                const tipoIcon = item.tipo_item === 'REPUESTO' ? '🔧' : '👨‍🔧';
                const tipoColor = item.tipo_item === 'REPUESTO' ? 'purple' : 'blue';
                const tipoBg = item.tipo_item === 'REPUESTO' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700';
            
                return `
                    <div class="item-orden-row flex flex-col gap-2 p-3 bg-white border border-slate-200 rounded-xl animate-in slide-in-from-right-2 duration-200" data-index="${index}">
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
                            <span>Cant: <strong>${item.cantidad}</strong></span>
                            <span>Precio: <strong>$${item.precio_unitario.toFixed(2)}</strong></span>
                            <span>Subtotal: <strong>$${item.subtotal.toFixed(2)}</strong></span>
                            <span>IVA: <strong>${item.iva_porcentaje}%</strong></span>
                            <span>Total: <strong class="text-navy-blue">$${item.total.toFixed(2)}</strong></span>
                        </div>
                    </div>
                `;
            }).join('');
        
            if (window.lucide) lucide.createIcons();
        }

        // Eliminar item de la orden
        window.eliminarItemOrden = function(index) {
            itemsOrden.splice(index, 1);
            // Reordenar visual
            itemsOrden.forEach((item, i) => item.orden_visual = i + 1);
            itemOrdenVisual = itemsOrden.length;
            renderItemsOrden();
            actualizarTotalesOrden();
        };

        // Actualizar totales
        function actualizarTotalesOrden() {
            let totalRepuestos = 0;
            let totalManoObra = 0;
            let totalIva = 0;

            itemsOrden.forEach(item => {
                if (item.tipo_item === 'REPUESTO') {
                    totalRepuestos += item.total;
                } else {
                    totalManoObra += item.total;
                }
                totalIva += item.iva_monto;
            });

            const totalGeneral = totalRepuestos + totalManoObra;

            document.getElementById('total-repuestos').textContent = '$' + totalRepuestos.toFixed(2);
            document.getElementById('total-mano-obra').textContent = '$' + totalManoObra.toFixed(2);
            document.getElementById('total-iva').textContent = '$' + totalIva.toFixed(2);
            document.getElementById('total-general').textContent = '$' + totalGeneral.toFixed(2);
        }

        // Agregar botón para item manual en la UI
        // (Se agrega dinámicamente después de cargar)
        setTimeout(() => {
          const formManual = document.querySelector('#form-item-manual');
          if (!formManual) return;
            
          const headerRepuestos = formManual.previousElementSibling;
          if (!headerRepuestos) return;
            
          // Buscar el contenedor del h3 (el div flex justify-between)
          const headerContainer = headerRepuestos.querySelector('.flex.justify-between');
          if (!headerContainer) return;
            
          const btnManual = document.createElement('button');
          btnManual.type = 'button';
          btnManual.onclick = () => mostrarFormItemManual('REPUESTO');
          btnManual.className = 'text-[10px] bg-purple-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1';
          btnManual.innerHTML = '<i data-lucide="plus" class="w-3 h-3"></i> Agregar Manual';
          headerContainer.appendChild(btnManual);
          
          const btnManoObra = document.createElement('button');
          btnManoObra.type = 'button';
          btnManoObra.onclick = () => mostrarFormItemManual('MANO_OBRA');
          btnManoObra.className = 'text-[10px] bg-blue-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1 ml-2';
          btnManoObra.innerHTML = '<i data-lucide="user" class="w-3 h-3"></i> Mano de Obra';
          headerContainer.appendChild(btnManoObra);
          
          if (window.lucide) lucide.createIcons();
        }, 100);
});

function agregarFilaChecklist() {
    const container = document.getElementById('checklist-container');
    const emptyMsg = document.getElementById('empty-checklist-msg');
    if (emptyMsg) emptyMsg.remove();

    const div = document.createElement('div');
    div.className =
        "flex flex-col gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 animate-in slide-in-from-right-2 duration-200";
    div.innerHTML = `
        <div class="flex justify-between items-center">
            <input type="text" placeholder="¿Qué recibe? (Ej: Llaves)" class="text-xs font-black text-navy-blue bg-transparent outline-none flex-1 checklist-item-name">
            <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>
        <input type="text" placeholder="Observación o estado..." class="text-[10px] w-full border-b border-slate-200 focus:border-neon-green outline-none bg-transparent checklist-item-note">
    `;
    container.appendChild(div);
    if (window.lucide) lucide.createIcons();

    // Convertir a mayúsculas mientras se escribe
    const itemNameInput = div.querySelector('.checklist-item-name');
    const itemNoteInput = div.querySelector('.checklist-item-note');

    itemNameInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });
    itemNoteInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });

    // Autofocus al input de nombre del item para escritura rápida
    itemNameInput.focus();

    // Hacer scroll al final para ver el nuevo item
    container.scrollTop = container.scrollHeight;
}

function agregarFilaServicio() {
    const container = document.getElementById('servicios-container');
    const emptyMsg = document.getElementById('empty-servicios-msg');
    if (emptyMsg) emptyMsg.remove();

    // Calcular el número de orden automático
    const existingRows = container.querySelectorAll('.servicio-row');
    const ordenVisual = existingRows.length + 1;

    const div = document.createElement('div');
    div.className = "servicio-row flex flex-col gap-2 p-3 bg-blue-50 rounded-xl border border-blue-100 animate-in slide-in-from-right-2 duration-200";
    div.innerHTML = `
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-2">
                <span class="text-xs font-black text-blue-700 bg-blue-100 px-2 py-0.5 rounded w-6 text-center" data-orden="${ordenVisual}">${ordenVisual}</span>
                <textarea placeholder="Descripción del servicio / revisión (Ej: Cambio de aceite y filtro)" class="text-xs font-medium text-navy-blue bg-transparent outline-none flex-1 resize-none servicio-descripcion" rows="1" style="min-height: 28px;"></textarea>
            </div>
            <button type="button" onclick="eliminarFilaServicio(this)" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>
    `;
    container.appendChild(div);
    if (window.lucide) lucide.createIcons();

    // Autofocus al textarea de descripción
    const textarea = div.querySelector('.servicio-descripcion');
    textarea.focus();

    // Convertir a mayúsculas mientras se escribe
    textarea.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });

    // Auto-resize del textarea
    textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });

    // Hacer scroll al final para ver el nuevo item
    container.scrollTop = container.scrollHeight;
}

function eliminarFilaServicio(btn) {
    const row = btn.parentElement.parentElement;
    row.remove();

    // Reordenar números visuales
    const container = document.getElementById('servicios-container');
    const rows = container.querySelectorAll('.servicio-row');
    rows.forEach((r, index) => {
        const ordenSpan = r.querySelector('[data-orden]');
        if (ordenSpan) {
            ordenSpan.textContent = index + 1;
            ordenSpan.dataset.orden = index + 1;
        }
    });

    // Mostrar mensaje vacío si no hay filas
    if (rows.length === 0) {
        const emptyMsg = document.createElement('div');
        emptyMsg.id = 'empty-servicios-msg';
        emptyMsg.className = 'text-center py-4 text-slate-400 text-xs italic';
        emptyMsg.textContent = 'No hay servicios agregados';
        container.appendChild(emptyMsg);
    }
}

document.getElementById('formNuevaOrden').addEventListener('submit', async function(e) {
    e.preventDefault();

    const submitBtn = this.querySelector('button[type="submit"]');
    const originalContent = submitBtn.innerHTML;

    // Bloquear el botón para evitar doble clic
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i data-lucide="loader" class="animate-spin w-5 h-5 mr-2"></i> Procesando...';
    if (window.lucide) lucide.createIcons();

    const formData = new FormData(this);
    const checklist = [];

    document.querySelectorAll('#checklist-container > div').forEach((row) => {
        // Validación de seguridad: verificamos que el input exista antes de leer su valor
        const itemInput = row.querySelector('.checklist-item-name');
        if (itemInput && itemInput.value.trim()) {
            const item = itemInput.value.trim();
            const noteInput = row.querySelector('.checklist-item-note');
            checklist.push({
                item: item,
                nota: noteInput ? noteInput.value.trim() : ''
            });
        }
    });

    // Recopilar servicios / revisiones
    const servicios = [];
    document.querySelectorAll('#servicios-container > .servicio-row').forEach((row) => {
        const descInput = row.querySelector('.servicio-descripcion');
        const ordenSpan = row.querySelector('[data-orden]');

        if (descInput && descInput.value.trim()) {
            servicios.push({
                descripcion: descInput.value.trim(),
                estado: 'PENDIENTE',
                orden_visual: ordenSpan ? parseInt(ordenSpan.dataset.orden) : servicios.length + 1
            });
        }
    });

    // Recopilar repuestos/items (nueva funcionalidad)
    const itemsOrdenFinal = [...itemsOrden]; // Copia del array local

    // ─── Determinar qué items enviar al backend ───
    // Prioridad: 1. Items agregados manualmente, 2. Presupuesto anexado, 3. Vacío
    const itemsParaEnviar = itemsOrdenFinal.length > 0 
        ? itemsOrdenFinal 
        : (window.presupuestoItems && window.presupuestoItems.length > 0 
            ? window.presupuestoItems 
            : []);

    const data = {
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
        presupuesto_items: itemsParaEnviar
    };

    try {
        const resp = await fetch(`${URLROOT}/taller/guardarOrden`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>'
            },
            body: JSON.stringify(data)
        });
        const res = await resp.json();

        if (res.success) {
            AppUtils.showToast(res.mensaje, 'success');

            // Mejora: Limpiar formulario y resetear interfaz sin redirigir
            this.reset();

            // Limpiar checklist
            const checklistContainer = document.getElementById('checklist-container');
            if (checklistContainer) checklistContainer.innerHTML =
                '<div class="text-center py-4 text-slate-400 text-xs italic" id="empty-checklist-msg">No hay items agregados</div>';

            // Limpiar servicios
            const serviciosContainer = document.getElementById('servicios-container');
            if (serviciosContainer) serviciosContainer.innerHTML =
                '<div class="text-center py-4 text-slate-400 text-xs italic" id="empty-servicios-msg">No hay servicios agregados</div>';

            // ✅ Limpiar presupuesto anexado SIN PEDIR CONFIRMACIÓN (ya se guardó la OS)
            if (typeof window.desanexarPresupuesto === 'function') {
                window.desanexarPresupuesto(true);
            }

            // Resetear estilos de cliente
            const inputNombre = document.getElementById('cliente_nombre');
            if (inputNombre) {
                inputNombre.value = '';
                inputNombre.classList.remove('bg-green-50');
                inputNombre.classList.add('bg-slate-100');
            }

            // Re-habilitar botón
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalContent;
        } else {
            AppUtils.showToast(res.error || 'Error al guardar', 'error');
            // Re-habilitar el botón en caso de error del servidor
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalContent;
            if (window.lucide) lucide.createIcons();
        }
    } catch (err) {
        AppUtils.showToast('Error de conexión', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
        if (window.lucide) lucide.createIcons();
    }
});
</script>










