<!-- multiservicio 3.0 -->
<section id="sec-facturacion" class="content-section">
    <script>
        window.IVA_RATE = <?php echo (float)str_replace(',', '.', ($iva_defecto ?? 0)) / 100; ?>;
        window.IVA_EMP_PCT = <?php echo json_encode((float)str_replace(',', '.', ($iva_defecto ?? 0))); ?>;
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
            content: ''; position: absolute; top: 0.125rem; left: 0.125rem;
            width: 1.25rem; height: 1.25rem; border-radius: 50%; background-color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2); transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .iva-toggle[aria-checked="true"] { background-color: var(--neon-green, #39FF14); border-color: var(--neon-green, #39FF14); }
        .iva-toggle[aria-checked="true"]::after { left: calc(100% - 1.375rem); background-color: var(--navy-blue, #0f172a); }
        .iva-toggle-label { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; min-width: 2.5rem; text-align: center; }
    </style>

    <div class="mb-6 overflow-x-auto pb-2">
        <div class="flex gap-3" id="pos-queue-container">
            <button id="btn-new-invoice" class="flex-shrink-0 bg-navy-blue text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 border border-slate-500 hover:border-neon-green transition-all group">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span class="text-[10px] uppercase">Nueva Factura</span>
            </button>
            <div id="pos-active-drafts" class="flex gap-3 items-center"></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mt-2">
        <div class="lg:col-span-4 space-y-6">
            <div class="glass-card p-6 rounded-xl space-y-4 relative z-30">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Descripción / Vehículo</label>
                        <input type="text" id="pos-modelo" value="<?php echo isset($data['orden']) ? $data['orden']->marca . ' ' . $data['orden']->modelo : ''; ?>" class="w-full p-2 border border-slate-300 rounded-lg uppercase text-sm">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Placa</label>
                        <input type="text" id="pos-placa" value="<?php echo $data['orden']->placa ?? ''; ?>" class="w-full p-2 border border-slate-300 rounded-lg uppercase text-sm">
                    </div>
                </div>

                <div class="<?php echo ($data['user_role'] === 'MECANICO') ? 'hidden' : ''; ?>">
                    <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Mecánico Responsable</label>
                    <select id="pos-mecanico-id" class="w-full p-2 border border-slate-300 rounded-lg text-sm font-bold bg-white" <?php echo ($data['user_role'] !== 'ADMINISTRADOR') ? 'disabled' : ''; ?>>
                        <option value="" disabled selected>-- SELECCIONAR MECÁNICO --</option>
                        <?php foreach ($data['staff'] as $m): ?>
                            <?php $isSelected = (isset($data['orden']) && $data['orden']->mecanico_id == $m->id) || (!isset($data['orden']) && $data['user_staff_id'] == $m->id); ?>
                            <option value="<?php echo $m->id; ?>" <?php echo $isSelected ? 'selected' : ''; ?>><?php echo $m->nombre; ?> (<?php echo $m->cargo; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="relative w-full">
                    <div class="flex justify-between items-center mb-1">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Buscar Cliente (Nombre o Cédula)</label>
                        <button type="button" id="btn-quick-client" class="text-navy-blue hover:text-neon-green" title="Registro Rápido"><i data-lucide="user-plus" class="w-4 h-4"></i></button>
                    </div>
                    <input type="text" id="pos-client-search" value="<?php echo $data['orden']->cliente_nombre ?? ''; ?>" class="w-full px-4 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold uppercase">
                    <div id="pos-client-results" class="absolute z-[110] left-0 right-0 mt-1 bg-white border rounded-2xl shadow-2xl max-h-60 overflow-y-auto hidden"></div>
                    <select id="pos-cliente-id" class="hidden">
                        <?php if(isset($data['orden'])): ?>
                            <option value="<?php echo trim($data['orden']->cliente_id); ?>" selected><?php echo $data['orden']->cliente_nombre; ?></option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-xl">
                    <h3 class="text-sm font-bold text-blue-800 mb-2">Anexar Presupuesto Activo</h3>
                    <div class="relative">
                        <input type="text" id="buscarPresupuestoActivoFacturacion" placeholder="Buscar por # presupuesto, cliente, placa..." class="w-full px-4 py-2 bg-white border border-blue-200 rounded-lg text-sm">
                        <div id="presupuesto-activo-results-facturacion" class="absolute w-full mt-1 max-h-60 overflow-y-auto hidden border rounded-xl shadow-2xl bg-white z-[100]"></div>
                    </div>
                    <div id="presupuesto-seleccionado-facturacion" class="mt-3 hidden p-3 bg-green-50 border border-green-200 rounded-lg">
                        <div class="flex justify-between items-center">
                            <div>
                                <p id="presupuesto-info-facturacion" class="text-sm font-bold text-green-700"></p>
                                <p id="presupuesto-cliente-facturacion" class="text-xs text-green-600"></p>
                            </div>
                            <button type="button" onclick="desanexarPresupuestoFacturacion()" class="text-xs bg-red-100 text-red-700 px-3 py-1 rounded-lg font-bold uppercase">Quitar</button>
                        </div>
                    </div>
                </div>

                <div id="container-diag-os" class="p-3 bg-blue-50/50 border border-blue-100 rounded-lg <?php echo !isset($data['orden']) ? 'hidden' : ''; ?>">
                    <label class="block text-[9px] font-black text-blue-500 mb-1 uppercase">Diagnóstico de Entrada (O.S.)</label>
                    <p id="text-diag-os" class="text-[10px] text-slate-600 italic"><?php echo isset($data['orden']) ? htmlspecialchars($data['orden']->diagnostico_entrada) : ''; ?></p>
                </div>

                <div id="container-servicios-os" class="hidden mt-3"></div>
                <div id="container-repuestos-os" class="hidden mt-3"></div>

                <div class="pt-2 border-t border-slate-100">
                    <label id="label-obs" class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Observaciones</label>
                    <textarea id="pos-observaciones" rows="3" class="w-full p-2 border border-slate-300 rounded-lg uppercase text-xs font-bold text-navy-blue"><?php echo $data['orden']->observaciones_factura ?? ''; ?></textarea>
                </div>
            </div>

            <div class="glass-card p-6 rounded-xl space-y-4 relative z-20">
                <div class="relative">
                    <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Buscador de Repuestos</label>
                    <input type="text" id="pos-search" placeholder="Escriba nombre o categoría..." class="w-full p-3 border border-slate-300 rounded-xl text-sm">
                    <div id="pos-search-results" class="absolute w-full mt-2 max-h-96 overflow-y-auto hidden border rounded-xl shadow-2xl bg-white z-[100]"></div>
                </div>
                <div class="flex gap-2">
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Cantidad</label>
                        <input type="number" id="pos-qty" value="1" min="1" class="w-full p-2 border border-slate-300 rounded-lg text-center font-bold">
                    </div>
                    <button id="btn-add-item" class="mt-5 bg-navy-blue text-white px-6 rounded-lg font-bold text-xs">AGREGAR</button>
                </div>
            </div>

            <div class="glass-card p-5 rounded-xl border-l-4 border-l-blue-500 bg-blue-50/10">
                <label class="block text-[10px] font-bold text-blue-600 mb-2 uppercase text-center font-black">Agregar Mano de Obra / Servicios</label>
                <div class="flex flex-col gap-3">
                    <input type="text" id="pos-service-name" placeholder="Ej: CAMBIO DE ACEITE" class="w-full p-2 border border-blue-200 rounded-lg text-xs uppercase font-bold">
                    <div class="flex gap-2">
                        <input type="number" id="pos-service-price" placeholder="Monto $" class="w-full p-2 border border-blue-200 rounded-lg text-xs font-black text-navy-blue">
                        <button id="btn-add-service" class="bg-blue-500 text-white px-4 rounded-lg hover:bg-blue-600"><i data-lucide="plus" class="w-4 h-4"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-8 space-y-6">
            <div class="glass-card rounded-xl border-t-4 border-neon-green flex flex-col h-full min-h-[600px] shadow-xl">
                <div class="p-4 border-b border-slate-100 flex justify-between items-center bg-slate-50/50 rounded-t-xl">
                    <div>
                        <h3 class="text-sm font-black text-navy-blue uppercase flex items-center gap-2"><i data-lucide="file-text"></i> Detalle de Factura</h3>
                        <span class="text-[11px] text-slate-400 font-bold uppercase">Responsable: <span id="pos-user-name" class="text-navy-blue"><?php echo $data['orden']->mecanico_nombre ?? '---'; ?></span></span>
                    </div>
                    <span class="text-xs font-mono font-bold bg-navy-blue text-white px-2 py-1 rounded">
                        REF: <span id="pos-factura-id" data-orden-id="<?php echo $data['orden']->id ?? ''; ?>"><?php echo isset($data['orden']) ? 'ORDEN #' . $data['orden']->id : 'VENTA DIRECTA'; ?></span>
                    </span>
                </div>

                <div id="pos-obs-preview" class="px-4 py-2 bg-amber-50 border-b border-amber-100 text-[10px] text-amber-800 italic font-medium uppercase hidden">
                    <span class="font-black">NOTA EN FACTURA:</span> <span id="pos-obs-text"></span>
                </div>

                <div class="flex-1 overflow-y-auto p-4 bg-white">
                    <table class="w-full"><tbody id="pos-cart-body" class="divide-y divide-slate-100"></tbody></table>
                </div>

                <div class="p-6 bg-navy-blue text-white rounded-b-xl">
                    <div class="space-y-3 mb-6 pb-4 border-b border-gray-700/50">
                        <div class="flex justify-between items-center text-slate-200"><span class="text-xs uppercase font-black">Subtotal Bruto</span><p id="pos-subtotal" class="text-2xl font-black">$0.00</p></div>
                        <div class="flex justify-between items-center text-slate-200"><span class="text-xs uppercase font-black">Base Imponible</span><p id="pos-base-imponible" class="text-2xl font-black">$0.00</p></div>
                        <div class="flex justify-between items-center text-slate-200"><span class="text-xs uppercase font-black">IVA Total (<span id="pos-iva-percent-display">0</span>%)</span><p id="pos-iva" class="text-2xl font-black">$0.00</p></div>
                        <div class="flex justify-between items-center text-rose-400 border-t border-rose-500/20 pt-4"><span class="text-xs uppercase font-black">Saldo Pendiente (Crédito)</span><p id="pos-saldo-pendiente" class="text-3xl font-black">$0.00</p></div>
                        <div class="flex justify-between items-end pt-4 border-t border-gray-700"><span class="text-[10px] uppercase font-bold text-neon-green">Total a Pagar</span><p id="pos-total" class="text-5xl font-black text-neon-green">$0.00</p></div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-6 pt-4 border-t border-gray-700/50">
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase mb-1">Pago Efectivo</label>
                            <input type="number" id="pos-pago-efectivo" value="0" step="0.01" class="w-full bg-slate-800 border border-slate-700 rounded-lg py-2 px-3 text-white font-bold text-sm">
                        </div>
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase mb-1">Transferencia</label>
                            <input type="number" id="pos-pago-transferencia" value="0" step="0.01" class="w-full bg-slate-800 border border-slate-700 rounded-lg py-2 px-3 text-white font-bold text-sm">
                        </div>
                    </div>

                    <button id="btn-process-sale" class="w-full mt-2 bg-neon-green text-navy-blue font-black py-4 rounded-xl hover:brightness-110 transition flex items-center justify-center gap-3 uppercase text-lg shadow-lg">
                        <i data-lucide="check-circle" class="w-6 h-6"></i> Cerrar y Procesar
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    const selectMecanico = document.getElementById('pos-mecanico-id');
    if (selectMecanico) {
        selectMecanico.addEventListener('change', function() {
            const name = this.options[this.selectedIndex].text.split('(')[0].trim();
            document.getElementById('pos-user-name').innerText = name;
        });
    }

    const obsInput = document.getElementById('pos-observaciones');
    const obsPreview = document.getElementById('pos-obs-preview');
    const obsText = document.getElementById('pos-obs-text');
    function updateObsPreview() {
        const val = (obsInput?.value || '').trim();
        if (val) { obsText.innerText = val; obsPreview?.classList.remove('hidden'); }
        else { obsPreview?.classList.add('hidden'); }
    }
    if (obsInput) { obsInput.addEventListener('input', updateObsPreview); updateObsPreview(); }

    document.addEventListener('DOMContentLoaded', function() {
        const ordenId = document.getElementById('pos-factura-id')?.dataset?.ordenId;
        if (ordenId) cargarServiciosYRepuestosOS(ordenId);
    });

    async function cargarServiciosYRepuestosOS(ordenId) {
        try {
            await waitForFacturacionReady();
            const activeInvoice = getActiveInvoice();
            if (!activeInvoice) return;

            const resp = await fetch(`${URLROOT}/facturacion/obtenerServiciosOrden/${ordenId}`);
            const data = await resp.json();
            if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                data.data.forEach(s => {
                    const desc = s.descripcion.toUpperCase();
                    if (!activeInvoice.items.some(i => i.tipo === 'SERVICIO' && i.nombre === desc)) {
                        activeInvoice.items.push({
                            id: null, nombre: desc, precio: 0, cantidad: 1,
                            tipo: 'SERVICIO', condicion_item: 'SERVICIO',
                            aplica_iva: 0, iva_porcentaje: 0, iva_monto: 0
                        });
                    }
                });
            }

            const resp2 = await fetch(`${URLROOT}/facturacion/obtenerRepuestosOrden/${ordenId}`);
            const data2 = await resp2.json();
            if (data2.success && Array.isArray(data2.data) && data2.data.length > 0) {
                data2.data.forEach(r => {
                    const tipo = r.tipo_item === 'REPUESTO' ? 'PRODUCTO' : 'SERVICIO';
                    const precio = parseFloat(r.precio_unitario) || 0;
                    const cantidad = parseInt(r.cantidad, 10) || 1;
                    const aplicaIva = Number(r.aplica_iva ?? 0) === 1 ? 1 : 0;
                    const pct = aplicaIva === 1 ? (parseFloat(r.iva_porcentaje ?? window.IVA_EMP_PCT ?? 0) || 0) : 0;
                    const desc = r.descripcion.toUpperCase();

                    const existente = activeInvoice.items.find(item =>
                        item.nombre === desc && String(item.proveedor_id || '') === String(r.proveedor_id || '')
                    );
                    if (!existente) {
                        activeInvoice.items.push({
                            id: r.producto_id || null,
                            proveedor_id: r.proveedor_id || null,
                            proveedor_nombre: r.proveedor_nombre || '',
                            nombre: desc,
                            precio,
                            precio_base: precio,
                            en_oferta: false,
                            oferta_porcentaje: 0,
                            condicion_item: r.condicion_item || (tipo === 'SERVICIO' ? 'SERVICIO' : 'NUEVO'),
                            costo_promedio: parseFloat(r.costo_unitario) || 0,
                            cantidad,
                            tipo,
                            temp_id: 'os_' + Date.now() + '_' + Math.random().toString(36).slice(2, 9),
                            aplica_iva: aplicaIva,
                            iva_porcentaje: pct,
                            iva_monto: aplicaIva === 1 ? (precio * cantidad) * (pct / 100) : 0
                        });
                    } else {
                        existente.aplica_iva = aplicaIva;
                        existente.iva_porcentaje = pct;
                        existente.iva_monto = aplicaIva === 1 ? (existente.precio * existente.cantidad) * (pct / 100) : 0;
                    }
                });
            }

            renderInvoice();
            syncActiveInvoice();
        } catch (e) {
            console.error('Error cargando items OS:', e);
        }
    }

    function waitForFacturacionReady() {
        return new Promise(resolve => {
            const check = () => {
                if (typeof openInvoices !== 'undefined' && typeof activeInvoiceId !== 'undefined' && typeof renderInvoice === 'function' && typeof syncActiveInvoice === 'function') resolve();
                else setTimeout(check, 50);
            };
            check();
        });
    }

    function getActiveInvoice() {
        if (typeof openInvoices === 'undefined' || typeof activeInvoiceId === 'undefined') return null;
        return openInvoices.find(i => i.id === activeInvoiceId) || null;
    }
</script>

<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script src="<?php echo URL_JS; ?>facturacion.js"></script>