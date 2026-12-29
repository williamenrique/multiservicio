/**
 * Módulo de Cálculo de IVA para Editar Orden (idéntico a IVA_ITEM del cliente)
 * Fórmula idéntica a PHP IvaHelper::calcItem() para evitar diferencias de centavos
 */
const IVA_EDITAR = {
    round2: function(value) {
        return Math.round((Number(value || 0) + Number.EPSILON) * 100) / 100;
    },

    calcItem: function(precio, cantidad, ivaPorcentaje, aplicaIva, descuentoPorcentaje = 0) {
        const precioNum = Number(precio || 0);
        const cantNum = Number(cantidad || 0);
        const descPct = Math.min(100, Math.max(0, Number(descuentoPorcentaje || 0)));
        const pctNum = Number(ivaPorcentaje || 0);
        const activo = aplicaIva === true || aplicaIva === 1 || aplicaIva === '1';

        const bruto = this.round2(precioNum * cantNum);
        const descuentoMonto = this.round2(bruto * (descPct / 100));
        const subtotal = this.round2(bruto - descuentoMonto);
        const ivaMonto = activo ? this.round2(subtotal * (pctNum / 100)) : 0;
        const totalLinea = this.round2(subtotal + ivaMonto);

        return {
            bruto: bruto,
            descuento_monto: descuentoMonto,
            subtotal_linea: subtotal,
            iva_monto: ivaMonto,
            total_linea: totalLinea,
            iva_porcentaje: activo ? pctNum : 0,
            aplica_iva: activo ? 1 : 0
        };
    },

    actualizarTotalOrden() {
            // Leer items desde window.itemsOrden, fallback a lectura del DOM si no están cargados
            const items = (window.itemsOrden || []).map(item => ({
                ...item,
                // Si el item no tiene aplica_iva en memoria, leerlo del DOM
                aplica_iva: item.aplica_iva !== undefined ? item.aplica_iva : (document.querySelector(`input[name="items[${item._index || 0}][aplica_iva]"]`) ? '1' : '0')
            }));

        let totalRepuestos = 0;
        let totalManoObra = 0;

        items.forEach(item => {
            const calc = this.calcItem(
                item.precio_unitario,
                item.cantidad,
                item.iva_porcentaje,
                    item.aplica_iva === true || item.aplica_iva === 1 || item.aplica_iva === '1'
            );

            if (item.tipo_item === 'REPUESTO') {
                totalRepuestos = this.round2(totalRepuestos + calc.total_linea);
            } else if (item.tipo_item === 'MANO_OBRA') {
                totalManoObra = this.round2(totalManoObra + calc.total_linea);
            }
        });

        const totalGeneral = this.round2(totalRepuestos + totalManoObra);

        // Actualizar DOM
        const totalRepuestosEl = document.getElementById('total-repuestos');
        const totalManoObraEl = document.getElementById('total-mano-obra');
        const totalIvaEl = document.getElementById('total-iva');
        const totalGeneralEl = document.getElementById('total-general');

        if (totalRepuestosEl) totalRepuestosEl.textContent = '$' + totalRepuestos.toFixed(2);
        if (totalManoObraEl) totalManoObraEl.textContent = '$' + totalManoObra.toFixed(2);
        if (totalIvaEl) totalIvaEl.textContent = '$' + (totalGeneral - (totalRepuestos + totalManoObra)).toFixed(2); // Simplificado
        if (totalGeneralEl) totalGeneralEl.textContent = '$' + totalGeneral.toFixed(2);

        return { totalRepuestos, totalManoObra, totalGeneral, iva: totalGeneral - (totalRepuestos + totalManoObra) };
    }
};

/**
 * Toggle IVA para ítem en edición de orden
 * Actualiza el input hidden name="items[index][aplica_iva]" y el input de porcentaje al cambiar el checkbox
 */
function toggleItemIVAEditar(checkbox, index) {
    const nameValue = 'items[' + index + '][aplica_iva]';
    const hiddenInput = document.querySelector(`input[name="${nameValue}"]`);
    if (hiddenInput) {
        hiddenInput.value = checkbox.checked ? "1" : "0";
    }
    // Actualizar apariencia visual del switch inmediatamente
    checkbox.setAttribute('aria-checked', Boolean(checkbox.checked));
    checkbox.style.backgroundColor = checkbox.checked ? 'var(--neon-green, #39FF14)' : 'var(--navy-blue, #0f172a)';
    checkbox.style.borderColor = checkbox.checked ? 'var(--neon-green, #39FF14)' : 'var(--navy-blue, #0f172a)';
    // Sincronizar con el objeto en memoria window.itemsOrden
    const item = window.itemsOrden[index];
    if (item) {
        item.aplica_iva = checkbox.checked ? 1 : 0;
        item.iva_porcentaje = checkbox.checked ? (parseFloat(item.iva_porcentaje) > 0 ? parseFloat(item.iva_porcentaje) : IVA_PCT_ORDEN) : 0;
    }
    // Forzar recálculo de totales
    IVA_EDITAR.actualizarTotalOrden();
}

/**
 * Actualizar IVA porcentaje para ítem en edición de orden
 * Calcula y actualiza subtotal, IVA y total en tiempo real
 */
function actualizarItemIVAEditar(input, index) {
    const item = window.itemsOrden[index];
    if (!item) return;

    const pct = Number(input.value || 0);
    const aplica = document.querySelector(`input[name="items[${index}][aplica_iva]"]`);
    const aplicaValue = aplica ? aplica.value : "0";

    // Actualizar objeto en memoria
    item.iva_porcentaje = pct;
    item.aplica_iva = aplicaValue === "1" ? 1 : 0;

    // Recalcular totales
    IVA_EDITAR.actualizarTotalOrden();
}

    /**
     * Inicializar buscador de placa
     */
    document.addEventListener('DOMContentLoaded', () => {
    const inputPlaca = document.getElementById('inputPlaca');
    window.placaResults = document.getElementById('placa_results');
    window.clienteResults = document.getElementById('cliente_results');

    let searchTimerPlaca;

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
            if (res.success && res.data) {
                const v = res.data;
                if (marcaInput) marcaInput.value = v.marca || '';
                if (modeloInput) modeloInput.value = v.modelo || '';
                if (anioInput) anioInput.value = v.anio || '';
                if (colorInput) colorInput.value = v.color || '';
                AppUtils.showToast('Vehículo encontrado: Datos cargados', 'success');
            } else {
                if (marcaInput) marcaInput.value = '';
                if (modeloInput) modeloInput.value = '';
                if (anioInput) anioInput.value = '';
                if (colorInput) colorInput.value = '';
                AppUtils.showToast(`Vehículo con placa "${placa}" no encontrado.`, 'warning');
            }
        } catch (e) {
            console.error('Error buscando placa:', e);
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

    const observaciones = document.querySelector('textarea[name="observaciones"]');
    if (observaciones) {
        observaciones.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }

    const diagnosticoSalida = document.querySelector('textarea[name="diagnostico_salida"]');
    if (diagnosticoSalida) {
        diagnosticoSalida.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
});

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