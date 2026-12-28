/**
 * Módulo de Cálculo de IVA por Ítem
 * Fórmula idéntica a PHP IvaHelper::calcItem() para evitar diferencias de centavos
 *
 * Convención: cada ítem tiene:
 *   - precio: precio unitario
 *   - cantidad: cantidad
 *   - descuento_porcentaje: descuento opcional (0-100)
 *   - iva_porcentaje: porcentaje desde BD (ej. 19.00)
 *   - iva_monto: monto de IVA calculado
 *   - subtotal_linea: subtotal neto tras descuento (sin IVA)
 *   - total_linea: subtotal_linea + iva_monto
 *   - aplica_iva: 0=NO (default), 1=SI (activado por vendedor)
 */

const IVA_ITEM = {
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

    calcResumen: function(items) {
        let subtotalBruto = 0;
        let baseImponible = 0;
        let ivaTotal = 0;

        (items || []).forEach(item => {
            const calc = this.calcItem(
                item.precio,
                item.cantidad,
                item.iva_porcentaje,
                item.aplica_iva,
                item.descuento_porcentaje || 0
            );

            subtotalBruto = this.round2(subtotalBruto + calc.subtotal_linea);

            if (calc.aplica_iva === 1) {
                baseImponible = this.round2(baseImponible + calc.subtotal_linea);
                ivaTotal = this.round2(ivaTotal + calc.iva_monto);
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

const IVA_UI = {
    _initialized: false,

    init() {
        if (this._initialized) {
            return;
        }
        this._initialized = true;

        document.addEventListener('change', e => {
            const toggle = e.target.closest('.iva-toggle');
            if (toggle) {
                const group = toggle.closest('.iva-toggle-group');
                if (group) {
                    this.onChange(toggle, group);
                }
            }
        });

        document.addEventListener('keydown', e => {
            const toggle = e.target.closest('.iva-toggle');
            if (toggle && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                toggle.checked = !toggle.checked;
                const group = toggle.closest('.iva-toggle-group');
                if (group) {
                    this.onChange(toggle, group);
                }
            }
        });

        document.addEventListener('click', e => {
            const wrapper = e.target.closest('.iva-toggle-wrapper');
            if (wrapper) {
                const toggle = wrapper.querySelector('.iva-toggle');
                if (toggle && e.target !== toggle && wrapper.contains(toggle)) {
                    e.preventDefault();
                    toggle.checked = !toggle.checked;
                    toggle.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        });

        document.querySelectorAll('.iva-toggle-group').forEach(this.bindGroup.bind(this));
    },

    bindGroup(group) {
        // Delegación centralizada en init()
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
        const normalized = (value === '1' || value === 1 || value === true) ? '1' : '0';
        const itemId = group.dataset.itemId;
        const itemName = group.dataset.itemName;
        const toggle = group.querySelector('.iva-toggle');
        const label = group.querySelector('.iva-toggle-label');

        if (toggle) {
            toggle.checked = normalized === '1';
            toggle.setAttribute('aria-checked', normalized === '1' ? 'true' : 'false');
        }
        if (label) {
            label.textContent = normalized === '1' ? 'ON' : 'OFF';
        }

        let hidden = group.querySelector('input[type="hidden"][name$="[aplica_iva]"]');
        if (!hidden) {
            hidden = group.querySelector('input[type="hidden"][id$="_aplica_iva"], input[type="hidden"][id="item_aplica_iva"], input[type="hidden"][id="item-aplica-iva-' + itemId + '"]');
        }
        if (hidden) {
            hidden.value = normalized;
        }

        const pctInput = group.querySelector('input[type="hidden"][name$="[iva_porcentaje]"]');
        if (pctInput) {
            const configIva = Number(window.PRESUPUESTO_CONFIG?.IVA_DEFAULT ?? 0);
            if (normalized === '1' && Number(pctInput.value || 0) <= 0 && configIva > 0) {
                pctInput.value = configIva;
            }
        }

        if (window.onIvaItemChange) {
            window.onIvaItemChange(itemId, itemName, parseInt(normalized, 10));
        }
    },

    renderRadio(item, namePrefix = 'items[]') {
        const configIva = Number(window.PRESUPUESTO_CONFIG?.IVA_DEFAULT ?? 0);
        const active = item?.aplica_iva === 1 || item?.aplica_iva === true || item?.aplica_iva === '1';
        const rawPct = Number(item?.iva_porcentaje ?? 0);
        const pct = rawPct > 0 ? rawPct : configIva;
        const itemId = item?.id || item?.temp_id || 'new_' + Date.now();
        const isFormItem = itemId === 'form_item' || (item?.nombre && String(item.nombre).includes('form_item'));
        const ivaPctId = isFormItem ? 'id="item_iva_porcentaje"' : `id="item-iva-${itemId}"`;
        const ivaAplicaId = isFormItem ? 'id="item_aplica_iva"' : `id="item-aplica-iva-${itemId}"`;
        const safeName = String(item?.nombre || '').replace(/"/g, '&quot;');

        return `
            <div class="iva-toggle-group" role="group" aria-label="Aplicar IVA: ${safeName}"
                 data-item-id="${itemId}" data-item-name="${safeName}" style="display:inline-flex;align-items:center;gap:0.5rem;">
                <label class="iva-toggle-wrapper" style="display:inline-flex;align-items:center;gap:0.5rem;cursor:pointer;">
                    <input type="checkbox" role="switch" class="iva-toggle"
                           aria-checked="${active ? 'true' : 'false'}" tabindex="0"
                           ${active ? 'checked' : ''}>
                    <span class="iva-toggle-label">${active ? 'ON' : 'OFF'}</span>
                </label>
                <input type="hidden" name="${namePrefix}[aplica_iva]" ${ivaAplicaId} value="${active ? 1 : 0}" data-item-id="${itemId}">
                <input type="hidden" name="${namePrefix}[iva_porcentaje]" ${ivaPctId} value="${pct}" data-item-id="${itemId}">
            </div>`;
    }
};

document.addEventListener('DOMContentLoaded', () => IVA_UI.init());
window.IVA_ITEM = IVA_ITEM;
window.IVA_UI = IVA_UI;