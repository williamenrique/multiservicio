/**
 * Módulo de Cálculo de IVA por Ítem
 * Fórmula idéntica a PHP IvaHelper::calcItem() para evitar diferencias de centavos
 * 
 * Convención: cada ítem tiene:
 *   - precio: precio unitario
 *   - cantidad: cantidad
 *   - iva_porcentaje: porcentaje desde BD (ej. 19.00)
 *   - iva_monto: monto de IVA calculado
 *   - subtotal_linea: cantidad * precio (sin IVA)
 *   - total_linea: subtotal_linea + iva_monto
 *   - aplica_iva: 0=NO (default), 1=SI (activado por vendedor)
 */

const IVA_ITEM = {
    // Redondeo consistente con PHP: round(..., 2)
    round2: function(value) {
        return Math.round((value + Number.EPSILON) * 100) / 100;
    },

    // Calcular subtotal, IVA y total para un solo ítem
    // Fórmula: subtotal = round(precio * cantidad, 2)
    //          iva_monto = aplica_iva ? round(subtotal * (iva_porcentaje / 100), 2) : 0
    //          total_linea = round(subtotal + iva_monto, 2)
    calcItem: function(precio, cantidad, ivaPorcentaje, aplicaIva) {
        const subtotal = this.round2(precio * cantidad);
        let ivaMonto = 0;
        
        if (aplicaIva === true || aplicaIva === 1) {
            ivaMonto = this.round2(subtotal * (ivaPorcentaje / 100));
        }
        
        const totalLinea = this.round2(subtotal + ivaMonto);
        
        return {
            subtotal_linea: subtotal,
            iva_monto: ivaMonto,
            total_linea: totalLinea,
            iva_porcentaje: ivaPorcentaje,
            aplica_iva: aplicaIva === true || aplicaIva === 1 ? 1 : 0
        };
    },

    // Calcular resumen completo de todos los ítems
    // Retorna objeto con: subtotal_bruto, base_imponible, iva_total, total_pagar
    calcResumen: function(items) {
        let subtotalBruto = 0;      // suma de cantidad * precio de TODOS los ítems
        let baseImponible = 0;      // suma de ítems con aplica_iva = 1
        let ivaTotal = 0;           // suma de iva_monto de ítems con aplica_iva = 1

        items.forEach(item => {
            const subtotal = this.round2(item.precio * item.cantidad);
            subtotalBruto = this.round2(subtotalBruto + subtotal);

            if (item.aplica_iva === true || item.aplica_iva === 1) {
                const ivaItem = this.round2(subtotal * (item.iva_porcentaje / 100));
                baseImponible = this.round2(baseImponible + subtotal);
                ivaTotal = this.round2(ivaTotal + ivaItem);
            }
        });

        const totalPagar = this.round2(subtotalBruto + ivaTotal);

        return {
            subtotal_bruto: subtotalBruto,
            base_imponible: baseImponible,
            iva_total: ivaTotal,
            total_pagar: totalPagar
        };
    }
};

// ============================================================
// UI TOGGLE SWITCH - Sin recarga, accesible teclado
// ============================================================
const IVA_UI = {
    _initialized: false,

    init() {
        if (this._initialized) return;
        this._initialized = true;

        // Usar delegación de eventos para funcionar con elementos dinámicos
        document.addEventListener('change', e => {
            const toggle = e.target.closest('.iva-toggle');
            if (toggle) {
                const group = toggle.closest('.iva-toggle-group');
                if (group) this.onChange(toggle, group);
            }
        });

        document.addEventListener('keydown', e => {
            const toggle = e.target.closest('.iva-toggle');
            if (toggle && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                toggle.checked = !toggle.checked;
                const group = toggle.closest('.iva-toggle-group');
                if (group) this.onChange(toggle, group);
            }
        });

        document.addEventListener('click', e => {
            const wrapper = e.target.closest('.iva-toggle-wrapper');
            if (wrapper) {
                const toggle = wrapper.querySelector('.iva-toggle');
                if (toggle && e.target !== toggle) {
                    toggle.checked = !toggle.checked;
                    toggle.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        });

        // Inicializar grupos existentes
        document.querySelectorAll('.iva-toggle-group').forEach(this.bindGroup.bind(this));
    },

    bindGroup(group) {
        // No necesitamos hacer nada aquí porque usamos delegación de eventos
        // Pero mantenemos el método por compatibilidad
    },

    onChange(toggle, group) {
        this.setValue(group, toggle.checked ? '1' : '0');
    },

    onKey(toggle, group, e) {
        if (e.key === 'Enter' || e.key === ' ') { 
            e.preventDefault(); 
            toggle.checked = !toggle.checked;
            this.onChange(toggle, group);
        }
    },

    setValue(group, value) {
        const itemId = group.dataset.itemId;
        const itemName = group.dataset.itemName;
        const toggle = group.querySelector('.iva-toggle');
        const label = group.querySelector('.iva-toggle-label');
        
        // 1. Actualizar UI (toggle)
        if (toggle) {
            toggle.checked = value === '1';
            toggle.setAttribute('aria-checked', value === '1');
        }
        if (label) {
            label.textContent = value === '1' ? 'ON' : 'OFF';
        }

        // 2. Actualizar hidden input del formulario (buscar por name o por id)
        let hidden = group.querySelector('input[type="hidden"][name$="[aplica_iva]"]');
        if (!hidden) {
            // Buscar por ID (para formularios como nueva_orden.php que usan id="item_aplica_iva")
            hidden = group.querySelector('input[type="hidden"][id$="_aplica_iva"], input[type="hidden"][id="item_aplica_iva"]');
        }
        if (hidden) hidden.value = value;

        // 3. Actualizar estado en memoria (delegar al módulo específico)
        if (window.onIvaItemChange) window.onIvaItemChange(itemId, itemName, parseInt(value));
    },

    // Renderizar HTML para un ítem (usado por Facturación, Presupuesto, Venta, OS)
    // namePrefix: prefijo para el name del hidden input (ej: 'items[1]' para presupuesto, 'items[]' para otros)
    renderRadio(item, namePrefix = 'items[]') {
        const pct = item.iva_porcentaje || 0;
        const active = item.aplica_iva === 1 || item.aplica_iva === true;
        const itemId = item.id || item.temp_id || 'new_' + Date.now();
        // Para formularios como nueva_orden.php, usar id="item_aplica_iva" en el hidden input
        const isFormItem = itemId === 'form_item' || (item.nombre && item.nombre.includes('form_item'));
        const hiddenId = isFormItem ? 'id="item_aplica_iva"' : '';
        return `
                <div class="iva-toggle-group" role="group" aria-label="Aplicar IVA: ${item.nombre}" 
                     data-item-id="${itemId}" data-item-name="${item.nombre}" style="display:inline-flex;align-items:center;gap:0.5rem;">
                        <label class="iva-toggle-wrapper" style="display:inline-flex;align-items:center;gap:0.5rem;cursor:pointer;">
                            <input type="checkbox" role="switch" class="iva-toggle" 
                                   aria-checked="${active}" tabindex="0" 
                               ${active ? 'checked' : ''}>
                            <span class="iva-toggle-label">${active ? 'ON' : 'OFF'}</span>
                        </label>
                    <input type="hidden" name="${namePrefix}[aplica_iva]" ${hiddenId} value="${active ? 1 : 0}" data-item-id="${itemId}">
                <input type="hidden" name="${namePrefix}[iva_porcentaje]" value="${pct}" data-item-id="${itemId}">
            </div>`;
    }
};

// Auto-init cuando DOM listo
document.addEventListener('DOMContentLoaded', () => IVA_UI.init());
window.IVA_ITEM = IVA_ITEM;
window.IVA_UI = IVA_UI;