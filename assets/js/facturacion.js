/**
 * Lógica de Facturación con Gestión de Colas
 * 
 * v3.9 (2026-10-15) — Dropdown flotante + ofertas.
 * v3.7 (2026-10-15): Soporte de ofertas en buscador y carrito.
 * v3.3 (2026-10-14): Limpiar presupuesto_info + presupuesto_activo_id en desanexar.
 * v3.2 (2026-10-14): Guardar presupuesto_info en la factura para reconstruir sin fetch.
 * v3.1 (2026-10-14): Fix presupuesto "pegado" al cambiar de tarjeta.
 * v3.0 (2026-10-14): FIX CRÍTICO (3 bugs: polling, orden anexar, rehidratación).
 * 
 * v3.10 (2026-10-21) — CONDICIÓN + SNAPSHOT:
 *   • Cada item del carrito guarda `condicion_item` (NUEVO|USADO) del producto.
 *   • Se muestra badge de condición en el dropdown y en el carrito.
 *   • Al cargar items de un presupuesto anexado, se preserva su
 *     `condicion_item` (snapshot histórico).
 *   • Los items se envían al backend con `condicion_item` para que se
 *     persista en `table_facturas_detalle`.
 * 
 * v3.11 (2026-12-15) — PRECARGA DE REPUESTOS DE ORDEN DE SERVICIO:
 *   • Al abrir facturación con ?orden_id=X, se cargan automáticamente
 *     los repuestos y mano de obra de la orden (table_orden_repuestos).
 *   • Fix: no duplicar items al recargar la página (si el borrador ya
 *     tiene items cargados desde el servidor, no se vuelven a agregar).
 * 
 * DEPENDENCIAS: polling.js, utils.js, DataTableRefactor.js, app.js.
 */
document.addEventListener('DOMContentLoaded', () => {
    const inputPlaca = document.getElementById('pos-placa');
    const inputModelo = document.getElementById('pos-modelo');
    const inputCliente = document.getElementById('pos-cliente-id');
    const inputMecanico = document.getElementById('pos-mecanico-id');
    const displayFacturaId = document.getElementById('pos-factura-id');
    const searchInput = document.getElementById('pos-search');
    const inputQty = document.getElementById('pos-qty');
    const btnAddItem = document.getElementById('btn-add-item');
    const inputServicioNombre = document.getElementById('pos-service-name');
    const inputServicioPrecio = document.getElementById('pos-service-price');
    const btnAddService = document.getElementById('btn-add-service');
    const cartBody = document.getElementById('pos-cart-body');
    const btnProcessSale = document.getElementById('btn-process-sale');
    const btnQuickClient = document.getElementById('btn-quick-client');
    const inputClienteNombre = document.getElementById('cliente_nombre');
    const clientSearchInput = document.getElementById('pos-client-search');
    const clientSearchResults = document.getElementById('pos-client-results');
    const posObservaciones = document.getElementById('pos-observaciones');
    const inputPagoEfectivo = document.getElementById('pos-pago-efectivo');
    const inputPagoTransferencia = document.getElementById('pos-pago-transferencia');
    const displaySaldoPendiente = document.getElementById('pos-saldo-pendiente');

    const CSRF = (typeof CSRF_TOKEN !== 'undefined' && CSRF_TOKEN) ? CSRF_TOKEN : '';
const IVA_PERCENT = (typeof IVA_RATE !== 'undefined') ? IVA_RATE * 100 : 19;

// Inicializar IVA_UI para los toggles de IVA por ítem
if (typeof IVA_UI !== 'undefined' && typeof IVA_UI.init === 'function') {
    IVA_UI.init();
}
    const escaparHtml = (valor) => String(valor ?? '').replace(/[&<>"']/g, caracter => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[caracter]);

    let syncTimeout = null;
    let openInvoices = [];
    let activeInvoiceId = null;
    let selectedItemFromSearch = null;
    let lastSearchResults = [];
    let lastClientResults = [];

    // FIX v3.0: Bandera para pausar el polling mientras el usuario edita
    let isEditingInvoice = false;
    let editingBlurTimer = null;

    const presupuestosDetallesCache = new Set();

    // FIX v3.1: Referencias del presupuesto
    const inputPresupuestoFacturacion = document.getElementById('buscarPresupuestoActivoFacturacion');
    const resultsContainerPresupuesto = document.getElementById('presupuesto-activo-results-facturacion');
    const seleccionadoContainerPresupuesto = document.getElementById('presupuesto-seleccionado-facturacion');
    const infoElementPresupuesto = document.getElementById('presupuesto-info-facturacion');
    const clienteElementPresupuesto = document.getElementById('presupuesto-cliente-facturacion');

    let presupuestoSeleccionadoIdFacturacion = null;
    let searchTimeoutPresupuestoFacturacion = null;

    document.addEventListener('userLoaded', () => {
        renderQueue();
        renderInvoice();
    });

    const postJSON = async (url, body) => {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            body: JSON.stringify(body)
        });
    };

    const loadInvoicesFromServer = async () => {
        // FIX v3.0: Polling omitido si el usuario está editando activamente
        if (isEditingInvoice) {
            console.log('[Facturación] Polling omitido: el usuario está editando.');
            return;
        }

        try {
            const res = await fetch(`${URLROOT}/facturacion/listarBorradores`);
            const drafts = await res.json();

            const localInvoices = openInvoices.filter(inv => !inv.id_db);

            const serverInvoices = drafts.map(d => {
                const existingInv = openInvoices.find(inv => inv.id_db === d.id);
                const preservedMecanicoId = (existingInv && !d.mecanico_id) ? existingInv.mecanico_id : d.mecanico_id;
                
                            // Usar IVA de la orden si la factura viene de una orden, sino usar el estado actual del borrador
                            const ivaActivo = d.orden_id ? (d.orden_iva_activo === 1 || d.orden_iva_activo === true) : (parseFloat(d.iva_monto) > 0);
                            const tasaIva = d.orden_id ? (d.orden_tasa_iva || IVA_PERCENT) : IVA_PERCENT;

                return {
                    id: 'FAC-' + String(d.id).padStart(3, '0'),
                    id_db: d.id,
                    placa: d.placa || '',
                    modelo: d.modelo_vehiculo || '',
                    cliente_id: d.cliente_id || '',
                    mecanico_id: preservedMecanicoId || '',
                                iva_activo: ivaActivo,
                                tasa_iva: tasaIva,
                    pago_efectivo: parseFloat(d.pago_efectivo || 0),
                    pago_transferencia: parseFloat(d.pago_transferencia || 0),
                    saldo_pendiente: parseFloat(d.saldo_pendiente || 0),
                    items: d.items || [],
                    usuario_id: d.usuario_id,
                    usuario_nombre: d.usuario_nombre,
                    cliente_nombre: d.cliente_nombre || '',
                    orden_id: d.orden_id || null,
                    tipo_procedencia: d.tipo_procedencia || 'MOSTRADOR',
                    diagnostico_entrada: d.diagnostico_entrada || '',
                    diagnostico_salida: d.diagnostico_salida || d.observaciones || '',
                    observaciones: d.observaciones || '',
                    presupuesto_activo_id: d.presupuesto_activo_id ?? null
                };
            });

            openInvoices = [...serverInvoices, ...localInvoices];

            if (activeInvoiceId && activeInvoiceId.startsWith('TKT-')) {
                const stillExists = openInvoices.some(inv => inv.id === activeInvoiceId);
                if (!stillExists) {
                    activeInvoiceId = null;
                    clearInputs();
                }
            }

            if (!activeInvoiceId && openInvoices.length > 0) {
                const urlId = new URLSearchParams(window.location.search).get('id');
                const found = openInvoices.find(inv => String(inv.id_db) === String(urlId));
                if (urlId && found) {
                    activeInvoiceId = 'FAC-' + String(urlId).padStart(3, '0');
                } else {
                    activeInvoiceId = openInvoices[0].id;
                }
            }

            if (openInvoices.length === 0) {
                initNewInvoice();
            }
            renderQueue();
            renderInvoice();
        } catch (e) {
            console.error("Error cargando facturas del servidor", e);
        }
    };

    const loadClients = async () => {
        try {
            const res = await fetch(`${URLROOT}/clientes/listar`);
            if (!res.ok) return;
            const result = await res.json();
            const clientes = result.data || [];

            inputCliente.innerHTML = '<option value="">SIN CLIENTE (VENTA RÁPIDA)</option>';

            clientes.forEach(c => {
                const option = document.createElement('option');
                option.value = c.id;
                option.textContent = `${c.nombre} (${c.id})`;
                inputCliente.appendChild(option);
            });
        } catch (e) {
            console.error("Error al cargar clientes:", e);
        }
    };

    // FIX v3.0: PAUSAR POLLING MIENTRAS EL USUARIO EDITA
    const formInputsToWatch = [
        inputPlaca,
        inputModelo,
        inputMecanico,
        clientSearchInput,
        posObservaciones,
        inputPagoEfectivo,
        inputPagoTransferencia
    ].filter(Boolean);

    formInputsToWatch.forEach(input => {
        input.addEventListener('focus', () => {
            if (editingBlurTimer) {
                clearTimeout(editingBlurTimer);
                editingBlurTimer = null;
            }
            isEditingInvoice = true;
        });

        input.addEventListener('blur', () => {
            if (editingBlurTimer) clearTimeout(editingBlurTimer);
            editingBlurTimer = setTimeout(() => {
                const stillEditing = formInputsToWatch.some(i => i === document.activeElement);
                if (!stillEditing) {
                    isEditingInvoice = false;
                }
            }, 200);
        });
    });

    // REGISTRO RÁPIDO DE CLIENTE
    if (btnQuickClient) {
        btnQuickClient.addEventListener('click', async () => {
            await AppUtils.openQuickClientModal({
                title: 'REGISTRO DE CLIENTE',
                confirmText: 'REGISTRAR',
                onSuccess: async (cliente) => {
                    let option = inputCliente.querySelector(`option[value="${cliente.id}"]`);
                    if (!option) {
                        option = document.createElement('option');
                        option.value = cliente.id;
                        option.textContent = cliente.nombre;
                        inputCliente.appendChild(option);
                    } else {
                        option.textContent = cliente.nombre;
                    }
                    inputCliente.value = cliente.id;
                    if (clientSearchInput) clientSearchInput.value = cliente.nombre;

                    let activeInv = openInvoices.find(i => i.id === activeInvoiceId);
                    if (!activeInv) {
                        await initNewInvoice(true);
                        activeInv = openInvoices.find(i => i.id === activeInvoiceId);
                    }
                    if (activeInv) {
                        activeInv.cliente_id = cliente.id;
                        activeInv.cliente_nombre = cliente.nombre;
                        
                            // Cargar vehículos del cliente recién registrado si no hay placa/modelo ya ingresados
                            if (!activeInv.placa || !activeInv.modelo) {
                                try {
                                    const res = await fetch(`${URLROOT}/clientes/obtener/${encodeURIComponent(cliente.id)}`);
                                    if (res.ok) {
                                        const clienteData = await res.json();
                                        if (clienteData && clienteData.vehiculos && clienteData.vehiculos.length > 0) {
                                            const primerVehiculo = clienteData.vehiculos[0];
                                            if (!activeInv.placa && primerVehiculo.placa) {
                                                activeInv.placa = primerVehiculo.placa;
                                                inputPlaca.value = primerVehiculo.placa;
                                            }
                                            if (!activeInv.modelo && (primerVehiculo.marca || primerVehiculo.modelo)) {
                                                activeInv.modelo = (primerVehiculo.marca || '') + ' ' + (primerVehiculo.modelo || '');
                                                inputModelo.value = activeInv.modelo.trim();
                                            }
                                        }
                                    }
                                } catch (e) {
                                    console.error('Error cargando vehículos del cliente:', e);
                                }
                            }
                        
                        await syncActiveInvoice(true);
                    }

                    renderQueue();
                    renderInvoice();
                    AppUtils.showToast('Cliente registrado y vinculado');
                }
            });
        });
    }

    const initNewInvoice = async (forceSave = false) => {
        const domPlaca = inputPlaca.value;
        const domModelo = inputModelo.value;
        const domClienteId = inputCliente.value;
        const domClienteNombre = clientSearchInput ? clientSearchInput.value : '';
        const domMecanicoId = inputMecanico.value;
        const domObservaciones = document.getElementById('pos-observaciones')?.value || '';

        if (forceSave) {
            inputPlaca.value = '';
            inputModelo.value = '';
            inputCliente.value = '';
            if (clientSearchInput) clientSearchInput.value = '';
            const obsField = document.getElementById('pos-observaciones');
            if (obsField) obsField.value = '';
        }

        selectedItemFromSearch = null;
        if (searchInput) searchInput.value = '';

        const userName = currentLoggedInUser ? currentLoggedInUser.staffName : '---';
        const isMechanic = currentLoggedInUser && (parseInt(currentLoggedInUser.roleId) === 2 || currentLoggedInUser.role.toUpperCase() === 'MECANICO');
        const staffId = currentLoggedInUser ? (currentLoggedInUser.staffId || currentLoggedInUser.staff_id) : '';
        const ordenIdFromDom = displayFacturaId.dataset.ordenId || null;

        const invData = {
            id: 'PROV-' + Math.floor(Math.random() * 9000 + 1000),
            id_db: null,
            orden_id: forceSave ? null : ordenIdFromDom,
            placa: forceSave ? '' : domPlaca,
            modelo: forceSave ? '' : domModelo,
            cliente_id: forceSave ? '' : domClienteId,
            mecanico_id: forceSave ? (isMechanic ? staffId : '') : (domMecanicoId || (isMechanic ? staffId : '')),
            iva_activo: false,
                    tasa_iva: IVA_PERCENT,
            pago_efectivo: 0,
            pago_transferencia: 0,
            saldo_pendiente: 0,
            items: [],
            usuario_id: currentLoggedInUser ? currentLoggedInUser.id : null,
            usuario_nombre: userName,
            cliente_nombre: forceSave ? '' : domClienteNombre,
            tipo_procedencia: (forceSave || !ordenIdFromDom) ? 'MOSTRADOR' : 'TALLER',
            observaciones: forceSave ? '' : domObservaciones,
            presupuesto_activo_id: null
        };

        if (!forceSave) {
            if (!openInvoices.some(inv => !inv.id_db)) {
                openInvoices.push(invData);
            }
            activeInvoiceId = invData.id;
            renderQueue();
            renderInvoice();
            return;
        }

        try {
            const res = await postJSON(`${URLROOT}/facturacion/sincronizarBorrador`, invData);
            const result = await res.json();

            if (result.success) {
                invData.id = 'FAC-' + String(result.venta_id).padStart(3, '0');
                invData.id_db = result.venta_id;
                openInvoices.push(invData);
                activeInvoiceId = invData.id;
                renderQueue();
                renderInvoice();
            }
        } catch (e) {
            console.error("Error al crear borrador en DB:", e);
        }
    };

    inputPlaca.addEventListener('input', (e) => {
        const val = e.target.value.toUpperCase();
        updateActiveData('placa', val);
        if (val.trim() !== '') {
            updateActiveData('tipo_procedencia', 'TALLER');
        } else {
            updateActiveData('tipo_procedencia', 'MOSTRADOR');
        }
        renderQueue();
        renderInvoice();
    });

    inputModelo.addEventListener('input', (e) => {
        updateActiveData('modelo', e.target.value.toUpperCase());
        renderQueue();
        renderInvoice();
    });

    inputCliente.addEventListener('change', async (e) => {
            const clienteId = e.target.value;
            updateActiveData('cliente_id', clienteId);
        
            // Cargar vehículos del cliente si se seleccionó uno y no hay placa/modelo ya ingresados
            const inv = openInvoices.find(i => i.id === activeInvoiceId);
            if (inv && clienteId && (!inv.placa || !inv.modelo)) {
                try {
                    const res = await fetch(`${URLROOT}/clientes/obtener/${encodeURIComponent(clienteId)}`);
                    if (res.ok) {
                        const clienteData = await res.json();
                        if (clienteData && clienteData.vehiculos && clienteData.vehiculos.length > 0) {
                            const primerVehiculo = clienteData.vehiculos[0];
                            if (!inv.placa && primerVehiculo.placa) {
                                inv.placa = primerVehiculo.placa;
                                inputPlaca.value = primerVehiculo.placa;
                            }
                            if (!inv.modelo && (primerVehiculo.marca || primerVehiculo.modelo)) {
                                inv.modelo = (primerVehiculo.marca || '') + ' ' + (primerVehiculo.modelo || '');
                                inputModelo.value = inv.modelo.trim();
                            }
                        }
                    }
                } catch (err) {
                    console.error('Error cargando vehículos del cliente:', err);
                }
            }
        
        renderInvoice();
    });

    if (posObservaciones) {
        posObservaciones.addEventListener('input', (e) => {
            updateActiveData('observaciones', e.target.value.toUpperCase());
        });
        posObservaciones.addEventListener('blur', () => {
            syncActiveInvoice();
        });
    }

    inputMecanico.addEventListener('change', (e) => {
        updateActiveData('mecanico_id', e.target.value);
        renderQueue();
        renderInvoice();
    });

    inputPagoEfectivo?.addEventListener('input', (e) => {
        updateActiveData('pago_efectivo', parseFloat(e.target.value.replace(',', '.')) || 0);
        renderInvoice();
    });

    inputPagoTransferencia?.addEventListener('input', (e) => {
        updateActiveData('pago_transferencia', parseFloat(e.target.value.replace(',', '.')) || 0);
        renderInvoice();
    });

    // ═══════════════════════════════════════════════════════════════════════
    // FIX v3.19: BUSQUEDA DE CLIENTES CON DROPDOWN FLOTANTE
    // ═══════════════════════════════════════════════════════════════════════
    if (clientSearchInput) {
        let searchTimeoutClientes = null;

        clientSearchInput.addEventListener('focus', async () => {
            const term = clientSearchInput.value.trim();
            await ejecutarBusquedaClientes(term);
        });

        clientSearchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeoutClientes);
            const term = e.target.value.trim();
            searchTimeoutClientes = setTimeout(async () => {
                if (term.length === 0) {
                    inputCliente.value = '';
                    updateActiveData('cliente_id', '');
                }
                await ejecutarBusquedaClientes(term);
            }, 250);
        });
    }

    async function ejecutarBusquedaClientes(term) {
        try {
            const url = term.length >= 1
                ? `${URLROOT}/clientes/listar?q=${encodeURIComponent(term)}&limit=30&offset=0`
                : `${URLROOT}/clientes/listar?limit=30&offset=0`;

            const res = await fetch(url);
            if (!res.ok) return;

            const data = await res.json();
            lastClientResults = data.data || [];
            renderizarDropdownClientesFacturacion(lastClientResults);
        } catch (e) {
            console.error('Error buscando clientes:', e);
        }
    }

    function renderizarDropdownClientesFacturacion(clientes) {
        const existingFloat = document.getElementById('facturacion-clientes-dropdown-float');
        if (existingFloat) existingFloat.remove();

        if (!clientSearchInput) return;

        const rect = clientSearchInput.getBoundingClientRect();
        const MIN_WIDTH = 480;
        const PADDING = 16;
        let dropdownWidth = Math.max(rect.width, MIN_WIDTH);
        const maxWidthRight = window.innerWidth - rect.left - PADDING;
        if (dropdownWidth > maxWidthRight) dropdownWidth = maxWidthRight;
        if (dropdownWidth < 320) dropdownWidth = Math.min(320, window.innerWidth - PADDING * 2);

        const espacioDebajo = window.innerHeight - rect.bottom - 20;
        const alturaMax = Math.min(340, Math.max(180, espacioDebajo));

        const dropdown = document.createElement('div');
        dropdown.id = 'facturacion-clientes-dropdown-float';
        dropdown.style.cssText = `
            position: fixed;
            top: ${rect.bottom + 4}px;
            left: ${rect.left}px;
            width: ${dropdownWidth}px;
            max-height: ${alturaMax}px;
            overflow-y: auto;
            z-index: 100000;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15), 0 10px 10px -5px rgba(0,0,0,0.1);
        `;

        if (!clientes || clientes.length === 0) {
            dropdown.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron clientes</div>';
            document.body.appendChild(dropdown);
            return;
        }

        const html = clientes.map((c, index) => {
            const tieneVehiculo = c.placa || c.marca || c.modelo;
            const vehiculoHtml = tieneVehiculo
                ? `<div class="text-[10px] text-blue-600 font-mono mt-0.5">
                       🚗 ${c.placa || ''} ${c.marca ? '· ' + c.marca : ''} ${c.modelo ? '· ' + c.modelo : ''}
                   </div>`
                : '';

            return `<div class="p-3 hover:bg-emerald-50 cursor-pointer border-b border-slate-100 last:border-0 transition-colors"
                         onclick="seleccionarClienteDesdeDropdownFacturacion(${index})">
                        <div class="flex justify-between items-start">
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-xs text-slate-800 uppercase truncate">${c.nombre}</div>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">CC/NIT: ${c.id}</div>
                                ${c.telefono ? `<div class="text-[10px] text-slate-400 font-mono">Tel: ${c.telefono}</div>` : ''}
                                ${c.email ? `<div class="text-[10px] text-slate-400 font-mono">✉ ${c.email}</div>` : ''}
                                ${vehiculoHtml}
                            </div>
                            <i data-lucide="user-plus" class="w-4 h-4 text-slate-300 flex-shrink-0 ml-2"></i>
                        </div>
                    </div>`;
        }).join('');

        dropdown.innerHTML = html;
        document.body.appendChild(dropdown);

        if (window.lucide) lucide.createIcons();
    }

    window.seleccionarClienteDesdeDropdownFacturacion = async (index) => {
        const client = lastClientResults[index];
        if (!client) return;

        const dd = document.getElementById('facturacion-clientes-dropdown-float');
        if (dd) dd.remove();

        // Reutilizar la lógica existente
        let option = inputCliente.querySelector(`option[value="${client.id}"]`);
        if (!option) {
            option = document.createElement('option');
            option.value = client.id;
            option.textContent = client.nombre;
            inputCliente.appendChild(option);
        }

        inputCliente.value = client.id;
        if (clientSearchInput) clientSearchInput.value = client.nombre;

        const inv = openInvoices.find(i => i.id === activeInvoiceId);
        if (inv) {
            inv.cliente_id = client.id;
            inv.cliente_nombre = client.nombre;
            
                // Cargar vehículos del cliente si no hay placa/modelo ya ingresados
                if (!inv.placa || !inv.modelo) {
                    try {
                        const res = await fetch(`${URLROOT}/clientes/obtener/${encodeURIComponent(client.id)}`);
                        if (res.ok) {
                            const clienteData = await res.json();
                            if (clienteData && clienteData.vehiculos && clienteData.vehiculos.length > 0) {
                                const primerVehiculo = clienteData.vehiculos[0];
                                if (!inv.placa && primerVehiculo.placa) {
                                    inv.placa = primerVehiculo.placa;
                                    inputPlaca.value = primerVehiculo.placa;
                                }
                                if (!inv.modelo && (primerVehiculo.marca || primerVehiculo.modelo)) {
                                    inv.modelo = (primerVehiculo.marca || '') + ' ' + (primerVehiculo.modelo || '');
                                    inputModelo.value = inv.modelo.trim();
                                }
                            }
                        }
                    } catch (e) {
                        console.error('Error cargando vehículos del cliente:', e);
                    }
                }
            
            await syncActiveInvoice(true);
        }

        renderQueue();
        renderInvoice();
        AppUtils.showToast('Cliente vinculado y guardado');
    };

    // Cerrar el dropdown de clientes al hacer clic fuera
    document.addEventListener('click', (e) => {
        const dd = document.getElementById('facturacion-clientes-dropdown-float');
        if (!dd) return;
        if (clientSearchInput && !clientSearchInput.contains(e.target) && !dd.contains(e.target)) {
            dd.remove();
        }
    });

    // Cerrar el dropdown de clientes si el scroll ocurre FUERA de él
    document.addEventListener('scroll', (e) => {
        const dd = document.getElementById('facturacion-clientes-dropdown-float');
        if (!dd) return;
        if (dd.contains(e.target)) return;
        dd.remove();
    }, true);

    // Cerrar el dropdown de clientes al redimensionar
    window.addEventListener('resize', () => {
        const dd = document.getElementById('facturacion-clientes-dropdown-float');
        if (dd) dd.remove();
    });

    // ─── Cerrar dropdown de clientes cuando se crea una nueva factura ───
    document.addEventListener('click', (e) => {
        if (e.target.closest('#btn-new-invoice')) {
            const dd = document.getElementById('facturacion-clientes-dropdown-float');
            if (dd) dd.remove();
        }
    });

    // BÚSQUEDA DE PRESUPUESTOS PARA ANEXAR
    async function cargarInfoPresupuestoParaFactura(presupuestoId, activeInvoice) {
        if (!presupuestoId || !activeInvoice) return;

        try {
            const res = await fetch(`${URLROOT}/presupuesto/infoBasica/${presupuestoId}`);
            if (!res.ok) return;

            const data = await res.json();
            if (!data.success || !data.data) return;

            const p = data.data;

            activeInvoice.presupuesto_info = {
                id: p.id,
                numero: p.numero,
                cliente_id: p.cliente_id,
                cliente_nombre: p.cliente_nombre,
                cliente_telefono: p.cliente_telefono,
                cliente_email: p.cliente_email,
                vehiculo_placa: p.vehiculo_placa,
                vehiculo_marca: p.vehiculo_marca,
                vehiculo_modelo: p.vehiculo_modelo,
                total: parseFloat(p.total || 0),
                estado: p.estado,
                fecha_emision: p.fecha_emision
            };

            if (activeInvoiceId === activeInvoice.id) {
                const totalFmt = parseFloat(p.total || 0).toLocaleString('es-CO', { minimumFractionDigits: 2 });
                const clienteNombre = p.cliente_nombre || 'N/A';
                const clienteTelefono = p.cliente_telefono || 'N/A';
                const fechaTxt = p.fecha_emision ? new Date(p.fecha_emision).toLocaleDateString('es-ES') : 'N/A';

                if (inputPresupuestoFacturacion) {
                    inputPresupuestoFacturacion.value = `${p.numero} - ${clienteNombre}`;
                }
                if (infoElementPresupuesto) {
                    infoElementPresupuesto.textContent = `${p.numero} | Total: $${totalFmt}`;
                }
                if (clienteElementPresupuesto) {
                    clienteElementPresupuesto.textContent = `Cliente: ${clienteNombre} | Tel: ${clienteTelefono} | Emitido: ${fechaTxt}`;
                }

                if (window.lucide) lucide.createIcons();
            }
        } catch (e) {
            console.error('[Facturación] Error cargando info del presupuesto:', e);
        }
    }

    if (inputPresupuestoFacturacion && resultsContainerPresupuesto) {
        inputPresupuestoFacturacion.addEventListener('input', () => {
            clearTimeout(searchTimeoutPresupuestoFacturacion);
            const term = inputPresupuestoFacturacion.value.trim().toLowerCase();

            if (term.length < 2) {
                if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
                return;
            }

            searchTimeoutPresupuestoFacturacion = setTimeout(async () => {
                try {
                    const res = await fetch(`${URLROOT}/presupuesto/buscarActivos?q=${encodeURIComponent(term)}`);
                    const result = await res.json();

                    if (result.success && result.data) {
                        renderPresupuestoResultsFacturacion(result.data, term);
                    } else {
                        resultsContainerPresupuesto.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron presupuestos disponibles</div>';
                        resultsContainerPresupuesto.classList.remove('hidden');
                    }
                } catch (e) {
                    resultsContainerPresupuesto.innerHTML = '<div class="p-4 text-center text-red-400 text-xs italic">Error al buscar</div>';
                    resultsContainerPresupuesto.classList.remove('hidden');
                }
            }, 300);
        });

        document.addEventListener('click', (e) => {
            if (resultsContainerPresupuesto && !resultsContainerPresupuesto.contains(e.target) && e.target !== inputPresupuestoFacturacion) {
                resultsContainerPresupuesto.classList.add('hidden');
            }
        });

        resultsContainerPresupuesto.addEventListener('click', (e) => {
            const item = e.target.closest('[data-presupuesto-id]');
            if (!item) return;
            e.preventDefault();
            e.stopPropagation();

            window.seleccionarPresupuestoActivoFacturacion(
                item.dataset.presupuestoId,
                item.dataset.presupuestoNumero,
                item.dataset.clienteNombre,
                item.dataset.clienteTelefono,
                item.dataset.total,
                item.dataset.fecha
            );
        });
    }

    function renderPresupuestoResultsFacturacion(presupuestos, term) {
        if (!resultsContainerPresupuesto) return;

        let html = '';
        if (presupuestos.length > 0) {
            html = presupuestos.map(p => {
                const estadoBadge = p.estado === 'ENVIADO'
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-700">ENVIADO</span>'
                    : (p.estado === 'ACEPTADO'
                        ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700">ACEPTADO</span>'
                        : '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700">' + p.estado + '</span>');

                const safeClienteNombre = (p.cliente_nombre || '').replace(/"/g, '&quot;');
                const safeClienteTelefono = (p.cliente_telefono || '').replace(/"/g, '&quot;');
                const safeNumero = (p.numero || '').replace(/"/g, '&quot;');
                const safeFecha = (p.fecha_emision || '').replace(/"/g, '&quot;');

                return `
                    <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0"
                         data-presupuesto-id="${p.id}"
                         data-presupuesto-numero="${safeNumero}"
                         data-cliente-nombre="${safeClienteNombre}"
                         data-cliente-telefono="${safeClienteTelefono}"
                         data-total="${p.total}"
                         data-fecha="${safeFecha}">
                        <div class="flex justify-between items-start">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-xs uppercase text-navy-blue truncate">${p.numero} ${estadoBadge}</p>
                                <p class="text-[10px] text-slate-400 font-mono truncate">${p.cliente_nombre}</p>
                            </div>
                            <div class="text-right flex-shrink-0 ml-2">
                                <p class="text-[10px] text-amber-600 font-mono font-bold">$${parseFloat(p.total).toLocaleString('es-CO', { minimumFractionDigits: 2 })}</p>
                                <p class="text-[9px] text-slate-500">${new Date(p.fecha_emision).toLocaleDateString('es-ES')}</p>
                            </div>
                        </div>
                    </div>`;
            }).join('');
        } else {
            html = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron presupuestos disponibles</div>';
        }

        resultsContainerPresupuesto.innerHTML = html;
        resultsContainerPresupuesto.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    window.seleccionarPresupuestoActivoFacturacion = async (id, numero, clienteNombre, clienteTelefono, total, fecha) => {
        const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
        if (!activeInvoice) {
            AppUtils.showToast('No hay factura activa. Cree una primero.', 'warning');
            return;
        }

        if (!id || id === 'undefined' || id === 'null') {
            AppUtils.showToast('ID de presupuesto inválido', 'error');
            return;
        }

        presupuestoSeleccionadoIdFacturacion = id;
        inputPresupuestoFacturacion.value = `${numero} - ${clienteNombre}`;
        if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');

        infoElementPresupuesto.textContent = `${numero} | Total: $${parseFloat(total).toLocaleString('es-CO', { minimumFractionDigits: 2 })}`;
        clienteElementPresupuesto.textContent = `Cliente: ${clienteNombre} | Tel: ${clienteTelefono || 'N/A'} | Emitido: ${fecha ? new Date(fecha).toLocaleDateString('es-ES') : 'N/A'}`;
        seleccionadoContainerPresupuesto.classList.remove('hidden');

        try {
            AppUtils.showLoading('Cargando items del presupuesto...');

            // PASO 1: Obtener items ANTES de marcar ANEXADO
            const resItems = await fetch(`${URLROOT}/presupuesto/obtenerParaAnexar/${id}`);
            const dataItems = await resItems.json();

            if (!dataItems.success || !dataItems.items) {
                AppUtils.hideLoading();
                presupuestoSeleccionadoIdFacturacion = null;
                inputPresupuestoFacturacion.value = '';
                if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');
                AppUtils.showToast(dataItems.mensaje || 'No se pudieron cargar los items del presupuesto', 'error');
                return;
            }

            // PASO 2: Marcar ANEXADO
            const resEstado = await postJSON(`${URLROOT}/presupuesto/iniciarProceso/${id}`, {
                modulo: 'FACTURACION',
                crear_reservas: false
            });
            const resultEstado = await resEstado.json();

            if (!resultEstado.success) {
                AppUtils.hideLoading();
                presupuestoSeleccionadoIdFacturacion = null;
                inputPresupuestoFacturacion.value = '';
                if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');
                AppUtils.showToast(resultEstado.mensaje || 'No se pudo anexar el presupuesto', 'error');
                return;
            }

            AppUtils.hideLoading();

            // PASO 3: Vincular a la factura
            activeInvoice.presupuesto_activo_id = id;
            presupuestosDetallesCache.add(String(id));

            activeInvoice.presupuesto_info = {
                id: id,
                numero: numero,
                cliente_id: dataItems.data.cliente_id || null,
                cliente_nombre: dataItems.data.cliente_nombre || clienteNombre || '',
                cliente_telefono: dataItems.data.cliente_telefono || clienteTelefono || '',
                cliente_email: dataItems.data.cliente_email || '',
                vehiculo_placa: dataItems.data.vehiculo_placa || '',
                vehiculo_marca: dataItems.data.vehiculo_marca || '',
                vehiculo_modelo: dataItems.data.vehiculo_modelo || '',
                total: parseFloat(total || 0),
                estado: dataItems.data.estado || 'ANEXADO',
                fecha_emision: dataItems.data.fecha_emision || fecha || null
            };

            // PASO 4: Agregar los items del presupuesto a la factura
            // v3.10: preservar condicion_item del presupuesto (snapshot histórico)
            dataItems.items.forEach(item => {
                activeInvoice.items.push({
                    id: item.producto_id,
                    nombre: item.nombre,
                    precio: parseFloat(item.precio),
                    costo_promedio: parseFloat(item.costo_promedio || 0),
                    cantidad: parseInt(item.cantidad),
                    tipo: item.tipo,
                                condicion_item: (item.condicion_item || 'NUEVO').toUpperCase(),
                                iva_porcentaje: parseFloat(item.iva_porcentaje || (IVA_RATE * 100)),
                                aplica_iva: parseInt(item.aplica_iva || 0)
                });
            });

            // PASO 5: Copiar cliente/placa si están vacíos
            if (!activeInvoice.cliente_id && dataItems.data.cliente_id) {
                let option = inputCliente.querySelector(`option[value="${dataItems.data.cliente_id}"]`);
                if (!option) {
                    option = document.createElement('option');
                    option.value = dataItems.data.cliente_id;
                    option.textContent = dataItems.data.cliente_nombre || dataItems.data.cliente_id;
                    inputCliente.appendChild(option);
                }
                inputCliente.value = dataItems.data.cliente_id;
                activeInvoice.cliente_id = dataItems.data.cliente_id;
                activeInvoice.cliente_nombre = dataItems.data.cliente_nombre || '';
                if (clientSearchInput) clientSearchInput.value = activeInvoice.cliente_nombre;
            }

            if (!activeInvoice.placa && dataItems.data.vehiculo_placa) {
                activeInvoice.placa = dataItems.data.vehiculo_placa;
                inputPlaca.value = dataItems.data.vehiculo_placa;
            }
            if (!activeInvoice.modelo && dataItems.data.vehiculo_modelo) {
                activeInvoice.modelo = (dataItems.data.vehiculo_marca || '') + ' ' + (dataItems.data.vehiculo_modelo || '');
                inputModelo.value = activeInvoice.modelo;
            }

            // PASO 6: Render + persistir
            renderInvoice();
            await syncActiveInvoice(true);

            AppUtils.showToast(`Presupuesto ${numero} anexado con ${dataItems.items.length} item(s).`, 'success');

        } catch (e) {
            AppUtils.hideLoading();
            presupuestoSeleccionadoIdFacturacion = null;
            inputPresupuestoFacturacion.value = '';
            if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');
            AppUtils.showToast('Error de conexión al anexar presupuesto', 'error');
            console.error("Error en seleccionarPresupuestoActivoFacturacion:", e);
        }
    };

    window.desanexarPresupuestoFacturacion = async () => {
        const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
        const presupuestoId = activeInvoice?.presupuesto_activo_id || presupuestoSeleccionadoIdFacturacion;

        if (presupuestoId) {
            try {
                AppUtils.showLoading('Liberando presupuesto...');
                const res = await postJSON(`${URLROOT}/presupuesto/liberarInventario/${presupuestoId}`, {
                    motivo: 'DESANEXADO_DESDE_POS'
                });
                const result = await res.json();
                AppUtils.hideLoading();

                if (!result.success) {
                    console.warn('No se pudo liberar el presupuesto:', result.mensaje);
                }
            } catch (e) {
                AppUtils.hideLoading();
                console.error('Error liberando presupuesto:', e);
            }
        }

        if (activeInvoice) {
            activeInvoice.presupuesto_activo_id = null;
            delete activeInvoice.presupuesto_info;
            presupuestosDetallesCache.delete(String(presupuestoId));
        }

        presupuestoSeleccionadoIdFacturacion = null;

        if (inputPresupuestoFacturacion) inputPresupuestoFacturacion.value = '';
        if (infoElementPresupuesto) infoElementPresupuesto.textContent = '';
        if (clienteElementPresupuesto) clienteElementPresupuesto.textContent = '';
        if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
        if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');

        if (activeInvoice) {
            await syncActiveInvoice(true);
        }

        if (window.AppUtils) AppUtils.showToast('Presupuesto desanexado. Vuelve a estar disponible.', 'info');
    };

    const updateActiveData = (field, value) => {
        const inv = openInvoices.find(i => i.id === activeInvoiceId);
        if (inv) {
            inv[field] = value;
            debounceSync();
        }
    };
    /**
     * FIX v3.22: Cuenta las facturas "reales" abiertas (excluye la
     * factura en blanco por defecto).
     */
    function contarFacturasReales() {
        return openInvoices.filter(inv => {
            const tieneItems = Array.isArray(inv.items) && inv.items.length > 0;
            const tienePlaca = !!(inv.placa && String(inv.placa).trim() !== '');
            const tieneCliente = !!(inv.cliente_id && String(inv.cliente_id).trim() !== '');
            const tienePresupuesto = !!(inv.presupuesto_activo_id);
            return tieneItems || tienePlaca || tieneCliente || tienePresupuesto;
        }).length;
    }

    /**
     * FIX v3.21: Actualiza el badge del sidebar con el número de facturas
     * abiertas. Si no hay ninguna real, oculta el badge.
     */
    function actualizarBadgeFacturasAbiertasLocal() {
        const badge = document.getElementById('sidebar-facturacion-badge');
        if (!badge) return;

        const cantidad = contarFacturasReales();

        if (cantidad > 0) {
            badge.textContent = cantidad;
            badge.classList.remove('hidden');
        } else {
            badge.textContent = '';
            badge.classList.add('hidden');
        }
    }
    const renderQueue = () => {
        const container = document.getElementById('pos-active-drafts');
        if (openInvoices.length === 0) {
            container.innerHTML = `<span class="text-[10px] font-bold text-amber-500 bg-amber-50 px-3 py-1 rounded-full border border-amber-200 flex items-center gap-1 uppercase">
                <i data-lucide="alert-circle" class="w-3 h-3"></i> No hay facturas abiertas
            </span>`;
            // FIX v3.21: Actualizar badge del sidebar
            actualizarBadgeFacturasAbiertasLocal();
            lucide.createIcons();
            return;
        }

        container.innerHTML = openInvoices.map((inv, index) => {
            let badgeClass = 'bg-amber-100 text-amber-700 border-amber-200';
            if (inv.tipo_procedencia === 'OS') {
                badgeClass = 'bg-emerald-100 text-emerald-700 border-emerald-200';
            } else if (inv.tipo_procedencia === 'TALLER') {
                badgeClass = 'bg-blue-100 text-blue-700 border-blue-200';
            }

            const htmlBadge = `
                <span class="px-1.5 py-0.5 rounded text-[7px] font-bold border ${badgeClass}">
                    ${inv.tipo_procedencia || 'MOSTRADOR'}
                </span>
            `;

            return `
            <div onclick="switchInvoice('${inv.id}')" class="flex-shrink-0 px-3 py-1.5 rounded-lg border-2 transition-all cursor-pointer flex items-center gap-3 
                ${inv.id === activeInvoiceId ? 'border-neon-green bg-white shadow-sm' : 'border-transparent bg-slate-100 opacity-60 hover:opacity-100'}">
                <div class="flex flex-col">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[9px] font-black text-navy-blue">${inv.id}</span>
                        ${htmlBadge}
                    </div>
                    <span class="text-[10px] font-bold uppercase truncate max-w-[80px]">${inv.modelo || 'SIN DESC.'}</span>
                </div>
                <button onclick="closeInvoice(${index}, event)" class="text-slate-400 hover:text-red-500 transition-colors" title="Cerrar Factura">
                    <i data-lucide="x" class="w-3 h-3"></i>
                </button>
            </div>
        `}).join('');
        // FIX v3.21: Actualizar badge del sidebar
        actualizarBadgeFacturasAbiertas();
        lucide.createIcons();
    };

    const debounceSync = () => {
        clearTimeout(syncTimeout);
        syncTimeout = setTimeout(syncActiveInvoice, 1000);
    };

    window.switchInvoice = (id) => {
        presupuestoSeleccionadoIdFacturacion = null;
        if (inputPresupuestoFacturacion) inputPresupuestoFacturacion.value = '';
        if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');
        if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
        if (infoElementPresupuesto) infoElementPresupuesto.textContent = '';
        if (clienteElementPresupuesto) clienteElementPresupuesto.textContent = '';

        activeInvoiceId = id;
        renderQueue();
        renderInvoice();
    };

    window.closeInvoice = async (index, event) => {
        event.stopPropagation();
        const inv = openInvoices[index];

        const proceedWithClosing = () => {
            const idToDelete = inv.id;
            openInvoices.splice(index, 1);

            if (openInvoices.length === 0) {
                activeInvoiceId = null;
                clearInputs();
            } else if (activeInvoiceId === idToDelete) {
                activeInvoiceId = openInvoices[0].id;
            }

            renderQueue();
            renderInvoice();
        };

        if (inv.presupuesto_activo_id) {
            try {
                await postJSON(`${URLROOT}/presupuesto/liberarInventario/${inv.presupuesto_activo_id}`, {
                    motivo: 'BORRADOR_CANCELADO'
                });
            } catch (e) {
                console.error('Error liberando presupuesto al cerrar factura:', e);
            }
        }

        if (inv.id_db) {
            AppUtils.confirmAction('¿Eliminar borrador?', 'Esta acción cancelará la orden y liberará el stock.', async () => {
                const res = await postJSON(`${URLROOT}/facturacion/eliminarBorrador/${inv.id_db}`, {});
                const data = await res.json();
                if (data.success) {
                    proceedWithClosing();
                } else {
                    AppUtils.showToast(data.mensaje || 'Error al eliminar', 'error');
                }
            });
        } else {
            proceedWithClosing();
        }
    };

    // Cargar servicios de la orden dinámicamente
const cargarServiciosOrden = async (ordenId, container) => {
    try {
        const resp = await fetch(`${URLROOT}/facturacion/obtenerServiciosOrden/${ordenId}`);
        if (!resp.ok) return;
        const res = await resp.json();
        if (!res.success || !res.data || res.data.length === 0) {
            container.classList.add('hidden');
            container.innerHTML = '';
            return;
        }
        
        const servicios = res.data;
        let html = `
            <div class="mt-3 pt-3 border-t border-blue-100 bg-blue-50/30 rounded-lg">
                        <label class="block text-[8px] font-black text-blue-600 mb-1.5 uppercase tracking-wider flex items-center gap-1">
                            <i data-lucide="wrench" class="w-2.5 h-2.5"></i> Servicios de la Orden
                </label>
                        <div class="space-y-1 max-h-36 overflow-y-auto">
        `;
        
        servicios.forEach(servicio => {
            const est = (servicio.estado || 'PENDIENTE').toUpperCase();
                    // Usar estilos inline para garantizar que los colores se apliquen (Tailwind no compila clases dinámicas en JS)
                    let badgeStyle = 'background:#dbeafe; color:#1e40af;'; // PENDIENTE - azul
                    if (est === 'COMPLETADO') badgeStyle = 'background:#dcfce7; color:#166534;'; // verde
                    else if (est === 'EN_PROCESO') badgeStyle = 'background:#fef3c7; color:#92400e;'; // ámbar
                    else if (est === 'CANCELADO') badgeStyle = 'background:#fee2e2; color:#991b1b;'; // rojo
            
            html += `
                            <div class="flex items-center justify-between p-1.5 bg-white rounded border border-blue-100 text-[10px]">
                            <span class="font-medium text-slate-700 uppercase truncate max-w-[70%]">${servicio.descripcion}</span>
                            <span class="text-[8px] px-1 py-0.5 rounded font-black uppercase servicio-badge cursor-pointer hover:opacity-80 transition-opacity" 
                                          style="${badgeStyle}"
                                  data-servicio-id="${servicio.id}" 
                                  data-estado="${est}"
                                  title="Click para cambiar estado">
                                ${est}
                            </span>
                </div>
            `;
        });
        
        html += `
                </div>
            </div>
        `;
        
        container.innerHTML = html;
        container.classList.remove('hidden');
        
                // Agregar event listeners para cambiar estado de servicios
                container.querySelectorAll('.servicio-badge').forEach(badge => {
                    badge.addEventListener('click', async (e) => {
                        e.stopPropagation();
                        const servicioId = badge.dataset.servicioId;
                        const currentEstado = badge.dataset.estado;
                        const nuevosEstados = ['PENDIENTE', 'EN_PROCESO', 'COMPLETADO', 'CANCELADO'];
                        const currentIndex = nuevosEstados.indexOf(currentEstado);
                        const nextEstado = nuevosEstados[(currentIndex + 1) % nuevosEstados.length];
                
                        try {
                            const resp = await fetch(`${URLROOT}/facturacion/actualizarEstadoServicio`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': CSRF
                                },
                                body: JSON.stringify({ servicio_id: servicioId, estado: nextEstado })
                            });
                            const res = await resp.json();
                            if (res.success) {
                                // Actualizar badge visualmente
                                badge.dataset.estado = nextEstado;
                                badge.textContent = nextEstado;
                                // Usar estilos inline para consistencia (Tailwind no compila clases dinámicas)
                                                                    const estilos = {
                                                                        'PENDIENTE': 'background:#dbeafe; color:#1e40af;',
                                                                        'EN_PROCESO': 'background:#fef3c7; color:#92400e;',
                                                                        'COMPLETADO': 'background:#dcfce7; color:#166534;',
                                                                        'CANCELADO': 'background:#fee2e2; color:#991b1b;'
                                                                    };
                                                                    // Mantener mismo tamaño de fuente (8px = text-[8px]) y estilos base
                                                                    badge.style.cssText = estilos[nextEstado] + ' padding:2px 4px; border-radius:4px; font-size:8px; font-weight:900; text-transform:uppercase; cursor:pointer; opacity:0.8; transition:opacity 0.2s;';
                                AppUtils.showToast(`Servicio: ${nextEstado}`, 'success');
                            } else {
                                AppUtils.showToast(res.mensaje || 'Error al actualizar', 'error');
                            }
                        } catch (err) {
                            console.error('Error actualizando servicio:', err);
                            AppUtils.showToast('Error de conexión', 'error');
                        }
                    });
                });
        
        if (window.lucide) lucide.createIcons();
    } catch (e) {
        console.error('Error cargando servicios de orden:', e);
        container.classList.add('hidden');
        container.innerHTML = '';
    }
};

const clearInputs = () => {
        displayFacturaId.textContent = "---";
        displayFacturaId.dataset.ordenId = "";
        inputPlaca.value = "";
        inputModelo.value = "";
        inputCliente.value = "";
        if (inputClienteNombre) inputClienteNombre.value = "";
        if (clientSearchInput) clientSearchInput.value = "";

        const obsField = document.getElementById('pos-observaciones');
        if (obsField) obsField.value = "";

        const obsPreview = document.getElementById('pos-obs-preview');
        if (obsPreview) obsPreview.classList.add('hidden');

        const containerDiagOs = document.getElementById('container-diag-os');
        const textDiagOs = document.getElementById('text-diag-os');
        const labelObs = document.getElementById('label-obs');
                const containerServiciosOs = document.getElementById('container-servicios-os');
        if (containerDiagOs) containerDiagOs.classList.add('hidden');
        if (textDiagOs) textDiagOs.textContent = '';
        if (labelObs) labelObs.textContent = 'Observaciones / Detalles del Trabajo';
                if (containerServiciosOs) {
                    containerServiciosOs.classList.add('hidden');
                    containerServiciosOs.innerHTML = '';
                }

        if (inputPagoEfectivo) inputPagoEfectivo.value = 0;
        if (inputPagoTransferencia) inputPagoTransferencia.value = 0;
        if (displaySaldoPendiente) displaySaldoPendiente.textContent = "$0.00";

        if (inputMecanico && !inputMecanico.disabled) inputMecanico.value = "";

        presupuestoSeleccionadoIdFacturacion = null;
        if (inputPresupuestoFacturacion) inputPresupuestoFacturacion.value = '';
        if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');
        if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
        if (infoElementPresupuesto) infoElementPresupuesto.textContent = '';
        if (clienteElementPresupuesto) clienteElementPresupuesto.textContent = '';

        cartBody.innerHTML = '<tr><td class="py-32 text-center text-slate-300 uppercase text-xs font-bold tracking-widest opacity-50"><i data-lucide="shopping-cart" class="w-16 h-16 mx-auto mb-4"></i> No hay factura activa</td></tr>';
        document.getElementById('pos-subtotal').textContent = "$0.00";
        document.getElementById('pos-subtotal-pago').textContent = "$0.00";
        document.getElementById('pos-iva').textContent = "$0.00";
        document.getElementById('pos-iva-pago').textContent = "$0.00";
        document.getElementById('pos-total').textContent = "$0.00";
        document.getElementById('pos-total-pago').textContent = "$0.00";
        document.getElementById('pos-iva-percent-display').textContent = "0";
        document.getElementById('pos-iva-percent-display-pago').textContent = "0";
        document.getElementById('pos-base-imponible').textContent = "$0.00";
        document.getElementById('pos-saldo-pendiente').textContent = "$0.00";
        document.getElementById('pos-saldo-pendiente-pago').textContent = "$0.00";
        document.getElementById('pos-iva-percent-display-pago').textContent = "0";
        document.getElementById('pos-total-pago').textContent = "$0.00";
        lucide.createIcons();
    };

    const syncActiveInvoice = async (force = false) => {
        if (!activeInvoiceId) return;
        const inv = openInvoices.find(i => i.id === activeInvoiceId);
        if (!inv) return;

        if (force === false) {
            inv.placa = inputPlaca.value.trim();
            inv.modelo = inputModelo.value.trim();
            inv.mecanico_id = inputMecanico.value;
            inv.cliente_id = inputCliente.value;
            inv.cliente_nombre = clientSearchInput ? clientSearchInput.value : '';
            inv.observaciones = posObservaciones?.value || '';
            inv.diagnostico_salida = posObservaciones?.value || '';
            inv.orden_id = inv.orden_id || displayFacturaId.dataset.ordenId || null;
        }

            // Calcular totales por ítem usando IVA_ITEM (IVA por ítem)
            const resumen = (typeof IVA_ITEM !== 'undefined' && typeof IVA_ITEM.calcResumen === 'function')
                ? IVA_ITEM.calcResumen(inv.items)
                : { subtotal_bruto: 0, base_imponible: 0, iva_total: 0, total_pagar: 0 };

            const subtotal = resumen.subtotal_bruto;
            const ivaMonto = resumen.iva_total;
            const total = resumen.total_pagar;

        const pef = parseFloat(inv.pago_efectivo || 0);
        const ptra = parseFloat(inv.pago_transferencia || 0);
        const pendiente = total - (pef + ptra);

        inv.subtotal = subtotal;
        inv.iva_monto = ivaMonto;
        inv.total = total;
        inv.saldo_pendiente = pendiente > 0 ? pendiente : 0;
            // Enviar tasa_iva por defecto para compatibilidad, pero el backend usa por ítem
            inv.tasa_iva = inv.tasa_iva || (typeof IVA_RATE !== 'undefined' ? IVA_RATE * 100 : 0);

        const hasContent = inv.items.length > 0 || inv.placa !== '' || inv.modelo !== '' || inv.cliente_id !== '' || inv.mecanico_id !== '' || pef > 0 || ptra > 0 || inv.presupuesto_activo_id;
        if (!hasContent && !inv.id_db && !force) {
            return;
        }

        try {
            const res = await postJSON(`${URLROOT}/facturacion/sincronizarBorrador`, inv);

            if (!res.ok) throw new Error(`HTTP Error: ${res.status}`);

            const contentType = res.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const errorHtml = await res.text();
                console.error("Respuesta no válida del servidor (HTML):", errorHtml);
                AppUtils.showToast('Error del servidor. Revisa la consola (F12) para detalles.', 'error');
                return;
            }

            const data = await res.json();
            if (data.success) {
                const isFirstSync = !inv.id_db;
                inv.id_db = data.venta_id;

                if (isFirstSync) {
                    const oldId = inv.id;
                    inv.id = 'FAC-' + String(data.venta_id).padStart(3, '0');
                    if (activeInvoiceId === oldId) activeInvoiceId = inv.id;

                    renderQueue();
                    renderInvoice();
                }
            }
        } catch (error) {
            console.error("Error sincronizando con el servidor:", error);
        }
    };

            // Callback para cuando cambia el IVA de un ítem (radio custom)
            window.onIvaItemChange = (itemId, itemName, aplicaIvaValue) => {
                const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
                if (!activeInvoice) return;
        
                const item = activeInvoice.items.find(i => 
                    String(i.id) === String(itemId) || i.nombre === itemName
                );
                if (item) {
                    item.aplica_iva = aplicaIvaValue;
                    // Recalcular y renderizar
                    renderInvoice();
                    syncActiveInvoice();
                }
            };

    window.selectItemForAdd = (item) => {
        if (!item) return;
        selectedItemFromSearch = item;
        searchInput.value = item.nombre;
        // Cerrar el dropdown flotante si sigue abierto
        const dd = document.getElementById('facturacion-search-dropdown-float');
        if (dd) dd.remove();
        inputQty.focus();
    };

    /**
     * Agregar producto al carrito. Si tiene oferta vigente, usa el precio
     * de oferta y guarda metadatos para reconstruir el badge.
     * 
     * v3.10: guarda condicion_item del producto (NUEVO|USADO).
     */
    btnAddItem.addEventListener('click', () => {
        if (!activeInvoiceId) return AppUtils.showToast('Cree una factura primero', 'warning');
        if (!selectedItemFromSearch) return AppUtils.showToast('Busque un artículo primero', 'warning');
        const qty = parseInt(inputQty.value);
        const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
        const yaAgregado = activeInvoice.items
            .filter(item => String(item.id) === String(selectedItemFromSearch.id)
                && String(item.proveedor_id || '') === String(selectedItemFromSearch.proveedor_id || ''))
            .reduce((total, item) => total + parseInt(item.cantidad || 0), 0);
        const stockDisponible = parseInt(selectedItemFromSearch.stock_disponible || 0) - yaAgregado;
        if (qty <= 0 || qty > stockDisponible) return AppUtils.showToast('Stock insuficiente para ese proveedor', 'error');

        const enOferta = parseInt(selectedItemFromSearch.en_oferta_vigente) === 1;
        const precioBase = parseFloat(selectedItemFromSearch.precio);
        const precioFinal = enOferta
            ? parseFloat(selectedItemFromSearch.precio_final)
            : precioBase;
        const condicionItem = (selectedItemFromSearch.condicion || 'NUEVO').toUpperCase(); // v3.10

        activeInvoice.items.push({
            id: selectedItemFromSearch.id,
            proveedor_id: selectedItemFromSearch.proveedor_id,
            proveedor_nombre: selectedItemFromSearch.proveedor_nombre,
            nombre: selectedItemFromSearch.nombre,
            precio: precioFinal,
            precio_base: precioBase,
            en_oferta: enOferta,
            oferta_porcentaje: enOferta ? parseFloat(selectedItemFromSearch.oferta_porcentaje || 0) : 0,
            condicion_item: condicionItem, // v3.10
            costo_promedio: parseFloat(selectedItemFromSearch.costo_promedio || 0),
            cantidad: qty,
                    tipo: 'PRODUCTO',
                    iva_porcentaje: parseFloat(selectedItemFromSearch.iva || (IVA_RATE * 100)), // IVA por ítem desde BD
                    aplica_iva: 0 // Default OFF
        });

        selectedItemFromSearch = null;
        searchInput.value = '';
        inputQty.value = 1;
        const dd = document.getElementById('facturacion-search-dropdown-float');
        if (dd) dd.remove();
        renderInvoice();
        syncActiveInvoice();

        if (enOferta) {
            AppUtils.showToast('Producto agregado con OFERTA', 'success');
        }
    });

    btnAddService.addEventListener('click', () => {
        if (!activeInvoiceId) return AppUtils.showToast('Cree una factura primero', 'warning');
        const nombre = inputServicioNombre.value.trim();
        const precio = parseFloat(inputServicioPrecio.value.replace(',', '.')) || 0;
        if (!nombre || isNaN(precio) || precio <= 0) return AppUtils.showToast('Datos de servicio inválidos', 'warning');

        const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
        activeInvoice.items.push({
            id: null,
            nombre: nombre.toUpperCase(),
            precio: precio,
            cantidad: 1,
            tipo: 'SERVICIO',
                    condicion_item: 'SERVICIO', // v3.10
                    iva_porcentaje: (typeof IVA_RATE !== 'undefined' ? IVA_RATE * 100 : 0), // IVA por defecto
                    aplica_iva: 0 // Default OFF
        });

        inputServicioNombre.value = '';
        inputServicioPrecio.value = '';
        renderInvoice();
        syncActiveInvoice();
    });

    window.removeItem = (index) => {
        const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
        if (activeInvoice) {
            activeInvoice.items.splice(index, 1);
            renderInvoice();
            syncActiveInvoice();
        }
    };

    const renderInvoice = () => {
        const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
        if (!activeInvoice) return;

        displayFacturaId.textContent = activeInvoice.id;
        displayFacturaId.dataset.ordenId = activeInvoice.orden_id || '';
        inputPlaca.value = activeInvoice.placa;
        inputModelo.value = activeInvoice.modelo;
        inputMecanico.value = activeInvoice.mecanico_id || '';

        const selectedMecanicoText = inputMecanico.options[inputMecanico.selectedIndex]?.text;
        const mecanicoName = (activeInvoice.mecanico_id && selectedMecanicoText) ? selectedMecanicoText.split('(')[0].trim() : null;
        document.getElementById('pos-user-name').textContent = mecanicoName || activeInvoice.usuario_nombre || '---';

        if (activeInvoice.cliente_id) {
            let option = inputCliente.querySelector(`option[value="${activeInvoice.cliente_id}"]`);
            if (!option) {
                option = document.createElement('option');
                option.value = activeInvoice.cliente_id;
                option.textContent = activeInvoice.cliente_nombre || activeInvoice.cliente_id;
                inputCliente.appendChild(option);
            }
        }
        inputCliente.value = activeInvoice.cliente_id || '';

        if (clientSearchInput) clientSearchInput.value = activeInvoice.cliente_nombre || '';

        if (inputPagoEfectivo && document.activeElement !== inputPagoEfectivo) {
            inputPagoEfectivo.value = activeInvoice.pago_efectivo || 0;
        }
        if (inputPagoTransferencia && document.activeElement !== inputPagoTransferencia) {
            inputPagoTransferencia.value = activeInvoice.pago_transferencia || 0;
        }

        // Reset + reconstrucción del estado visual del presupuesto
        presupuestoSeleccionadoIdFacturacion = null;
        if (inputPresupuestoFacturacion) inputPresupuestoFacturacion.value = '';
        if (infoElementPresupuesto) infoElementPresupuesto.textContent = '';
        if (clienteElementPresupuesto) clienteElementPresupuesto.textContent = '';
        if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');

        if (activeInvoice.presupuesto_activo_id) {
            const pid = activeInvoice.presupuesto_activo_id;
            presupuestoSeleccionadoIdFacturacion = pid;

            const info = activeInvoice.presupuesto_info || null;

            if (info) {
                const totalFmt = parseFloat(info.total || 0).toLocaleString('es-CO', { minimumFractionDigits: 2 });
                const numero = info.numero || ('#' + pid);
                const clienteNombre = info.cliente_nombre || activeInvoice.cliente_nombre || 'N/A';
                const clienteTelefono = info.cliente_telefono || 'N/A';
                const fechaTxt = info.fecha_emision ? new Date(info.fecha_emision).toLocaleDateString('es-ES') : 'N/A';

                if (inputPresupuestoFacturacion) {
                    inputPresupuestoFacturacion.value = `${numero} - ${clienteNombre}`;
                }
                if (infoElementPresupuesto) {
                    infoElementPresupuesto.textContent = `${numero} | Total: $${totalFmt}`;
                }
                if (clienteElementPresupuesto) {
                    clienteElementPresupuesto.textContent = `Cliente: ${clienteNombre} | Tel: ${clienteTelefono} | Emitido: ${fechaTxt}`;
                }
            } else {
                if (inputPresupuestoFacturacion) {
                    inputPresupuestoFacturacion.value = 'Presupuesto #' + pid + (activeInvoice.orden_id ? ' (desde O.S.)' : '');
                }
                if (infoElementPresupuesto) {
                    infoElementPresupuesto.textContent = 'Presupuesto #' + pid + ' anexado';
                }
                if (clienteElementPresupuesto && activeInvoice.cliente_nombre) {
                    clienteElementPresupuesto.textContent = 'Cliente: ' + activeInvoice.cliente_nombre;
                }

                if (!presupuestosDetallesCache.has(String(pid))) {
                    cargarInfoPresupuestoParaFactura(pid, activeInvoice);
                }
            }

            if (seleccionadoContainerPresupuesto) {
                seleccionadoContainerPresupuesto.classList.remove('hidden');
            }
        }

        // Detalle del carrito con badge, precio doble si hay oferta, y radio IVA por ítem
        // v3.10: badge de condición NUEVO/USADO
                // v3.12: IVA por ítem con radio custom
        cartBody.innerHTML = activeInvoice.items.length === 0
            ? '<tr><td class="py-32 text-center text-slate-300 uppercase text-xs font-bold tracking-widest opacity-50"><i data-lucide="shopping-cart" class="w-16 h-16 mx-auto mb-4"></i> No hay items en esta factura</td></tr>'
            : activeInvoice.items.map((item, i) => {
                const tieneOferta = item.en_oferta === true && item.precio_base && item.precio_base > item.precio;
                const ofertaBadge = tieneOferta
                    ? `<span class="text-[8px] bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded font-black uppercase">OFERTA ${parseFloat(item.oferta_porcentaje || 0).toFixed(0)}%</span>`
                    : '';
                const precioDetalle = tieneOferta
                    ? `<span class="line-through text-slate-300">${AppUtils.formatCurrency(item.precio_base)}</span> <span class="text-emerald-600">${AppUtils.formatCurrency(item.precio)}</span>`
                    : AppUtils.formatCurrency(item.precio);

                const condicion = (item.condicion_item || (item.tipo === 'SERVICIO' ? 'SERVICIO' : 'NUEVO')).toUpperCase();
                const condClass = condicion === 'SERVICIO'
                    ? 'bg-blue-100 text-blue-700'
                    : (condicion === 'USADO' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700');
                const condBadge = `<span class="text-[8px] ${condClass} px-1.5 py-0.5 rounded font-black uppercase">${condicion}</span>`;

                        // IVA Radio custom por ítem
                        const ivaRadioHtml = (typeof IVA_UI !== 'undefined' && typeof IVA_UI.renderRadio === 'function')
                            ? IVA_UI.renderRadio(item)
                            : '';

                return `
                <tr class="group hover:bg-slate-50 transition-colors">
                    <td class="py-3 pr-4">
                                        <div class="flex flex-col">
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm font-bold text-slate-800 uppercase leading-none mb-1">${item.nombre}</span>
                                                ${item.tipo === 'SERVICIO' ? '<span class="text-[8px] bg-blue-100 text-blue-600 px-1 rounded font-black">SRV</span>' : ''}
                                                ${ofertaBadge}
                                                ${condBadge}
                            </div>
                                            <span class="text-[10px] text-slate-400 font-bold">${item.cantidad} x ${precioDetalle}</span>
                                            ${item.proveedor_nombre ? `<span class="text-[9px] text-indigo-600 font-bold uppercase">Origen interno: ${escaparHtml(item.proveedor_nombre)}</span>` : ''}
                        </div>
                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <span class="text-sm font-black text-navy-blue">${AppUtils.formatCurrency(item.precio * item.cantidad)}</span>
                                    </td>
                                    <td class="px-4 py-1 iva-cell" style="width: 140px; white-space: nowrap;">${ivaRadioHtml}</td>
                                    <td class="px-4 py-3 text-center">
                                        <button onclick="removeItem(${i})" class="text-slate-300 hover:text-red-500 transition-colors">
                                            <i data-lucide="x-circle" class="w-5 h-5"></i>
                                        </button>
                                    </td>
                </tr>
            `}).join('');

                // Calcular resumen fiscal usando IVA_ITEM (4 valores)
                const resumen = (typeof IVA_ITEM !== 'undefined' && typeof IVA_ITEM.calcResumen === 'function')
                    ? IVA_ITEM.calcResumen(activeInvoice.items)
                    : { subtotal_bruto: 0, base_imponible: 0, iva_total: 0, total_pagar: 0 };

                document.getElementById('pos-subtotal').textContent = AppUtils.formatCurrency(resumen.subtotal_bruto);
                        document.getElementById('pos-subtotal-pago').textContent = AppUtils.formatCurrency(resumen.subtotal_bruto);

        const ivaDisplay = document.getElementById('pos-iva');
                if (ivaDisplay) ivaDisplay.textContent = AppUtils.formatCurrency(resumen.iva_total);
                        document.getElementById('pos-iva-pago').textContent = AppUtils.formatCurrency(resumen.iva_total);

                        const ivaPercentLabel = document.getElementById('pos-iva-percent-display');
                                if (ivaPercentLabel) ivaPercentLabel.textContent = resumen.base_imponible > 0 ? (IVA_RATE * 100).toFixed(0) : '0';
                        document.getElementById('pos-iva-percent-display-pago').textContent = resumen.base_imponible > 0 ? (IVA_RATE * 100).toFixed(0) : '0';

                        document.getElementById('pos-total').textContent = AppUtils.formatCurrency(resumen.total_pagar);
                        document.getElementById('pos-total-pago').textContent = AppUtils.formatCurrency(resumen.total_pagar);

        // ─── FIX v3.10: Validación de pago vs total ───
        const totalPagado = parseFloat(activeInvoice.pago_efectivo || 0) + parseFloat(activeInvoice.pago_transferencia || 0);
                const total = resumen.total_pagar;
        const saldoPendiente = total - totalPagado;
        const pagoExcede = totalPagado > total + 0.01;

        if (displaySaldoPendiente) {
            if (pagoExcede) {
                const excedente = totalPagado - total;
                displaySaldoPendiente.textContent = AppUtils.formatCurrency(excedente);
                displaySaldoPendiente.classList.add('text-rose-500');
                displaySaldoPendiente.classList.remove('text-white');
            } else {
                displaySaldoPendiente.textContent = AppUtils.formatCurrency(saldoPendiente > 0 ? saldoPendiente : 0);
                displaySaldoPendiente.classList.remove('text-rose-500');
                displaySaldoPendiente.classList.add('text-white');
            }

            const containerDeuda = document.getElementById('pos-container-deuda');
            if (containerDeuda) {
                if (pagoExcede) {
                    const labelEl = containerDeuda.querySelector('span');
                    if (labelEl) labelEl.textContent = 'PAGO EXCEDE EL TOTAL';
                    containerDeuda.classList.remove('opacity-40');
                } else {
                    const labelEl = containerDeuda.querySelector('span');
                    if (labelEl) labelEl.textContent = 'Saldo Pendiente (Crédito)';
                    if (saldoPendiente > 0) containerDeuda.classList.remove('opacity-40');
                    else containerDeuda.classList.add('opacity-40');
                }
            }
        }

        let alertaExceso = document.getElementById('alerta-pago-excede');
        if (!alertaExceso) {
            alertaExceso = document.createElement('div');
            alertaExceso.id = 'alerta-pago-excede';
            alertaExceso.className = 'hidden mt-2 p-2 bg-rose-500/20 border border-rose-500/40 rounded-lg text-rose-300 text-[10px] font-black uppercase text-center';
            alertaExceso.textContent = '⚠ El monto pagado excede el total de la factura';
            const containerDeuda = document.getElementById('pos-container-deuda');
            if (containerDeuda) containerDeuda.parentNode.insertBefore(alertaExceso, containerDeuda.nextSibling);
        }

        if (alertaExceso) {
            if (pagoExcede) alertaExceso.classList.remove('hidden');
            else alertaExceso.classList.add('hidden');
        }

        if (btnProcessSale) {
            if (pagoExcede) {
                btnProcessSale.disabled = true;
                btnProcessSale.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                btnProcessSale.disabled = false;
                btnProcessSale.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }

        const containerDiagOs = document.getElementById('container-diag-os');
        const textDiagOs = document.getElementById('text-diag-os');
        const labelObs = document.getElementById('label-obs');
                const containerServiciosOs = document.getElementById('container-servicios-os');

        if (activeInvoice.tipo_procedencia === 'OS' || activeInvoice.tipo_procedencia === 'TALLER') {
            if (activeInvoice.diagnostico_entrada) {
                containerDiagOs.classList.remove('hidden');
                textDiagOs.textContent = activeInvoice.diagnostico_entrada;
            } else {
                containerDiagOs.classList.add('hidden');
                textDiagOs.textContent = '';
            }
            labelObs.textContent = 'Observaciones de Salida (Factura)';

                    // Cargar servicios de la orden dinámicamente si tiene orden_id
                    if (activeInvoice.orden_id && containerServiciosOs) {
                        cargarServiciosOrden(activeInvoice.orden_id, containerServiciosOs);
                    } else if (containerServiciosOs) {
                        containerServiciosOs.classList.add('hidden');
                        containerServiciosOs.innerHTML = '';
                    }
        } else {
            containerDiagOs.classList.add('hidden');
            textDiagOs.textContent = '';
            labelObs.textContent = 'Observaciones / Detalles del Trabajo';
                    if (containerServiciosOs) {
                        containerServiciosOs.classList.add('hidden');
                        containerServiciosOs.innerHTML = '';
                    }
        }

        if (posObservaciones && document.activeElement !== posObservaciones) {
            posObservaciones.value = activeInvoice.observaciones || '';
        }
        if (typeof updateObsPreview === 'function') updateObsPreview();
        lucide.createIcons();
    };

    btnProcessSale.addEventListener('click', async () => {
        const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
        if (!activeInvoice) return;
        if (activeInvoice.items.length === 0) return AppUtils.showToast('La factura está vacía', 'warning');

        // ─── FIX v3.10: Bloquear si el pago excede el total ───
        const totalFactura = activeInvoice.items.reduce((acc, item) => acc + (item.precio * item.cantidad), 0);
        const isIvaEnabledCheck = activeInvoice.iva_activo === true;
                const tasaIvaCheck = activeInvoice.tasa_iva || IVA_PERCENT;
                const ivaCheck = isIvaEnabledCheck ? (totalFactura * (tasaIvaCheck / 100)) : 0;
        const totalConIvaCheck = totalFactura + ivaCheck;
        const pagadoCheck = parseFloat(activeInvoice.pago_efectivo || 0) + parseFloat(activeInvoice.pago_transferencia || 0);

        if (pagadoCheck > totalConIvaCheck + 0.01) {
            const excedente = (pagadoCheck - totalConIvaCheck).toFixed(2);
            return AppUtils.showToast(`El pago excede el total en $${excedente}. Ajuste los montos.`, 'error');
        }

        const originalContent = btnProcessSale.innerHTML;

        btnProcessSale.disabled = true;
        btnProcessSale.innerHTML = `
            <i data-lucide="loader" class="w-6 h-6 animate-spin"></i>
            <span>PROCESANDO VENTA...</span>
        `;
        if (window.lucide) lucide.createIcons();

        try {
            activeInvoice.placa = inputPlaca.value;
            activeInvoice.modelo = inputModelo.value;
            activeInvoice.cliente_id = inputCliente.value;
            activeInvoice.cliente_nombre = clientSearchInput ? clientSearchInput.value : '';
            activeInvoice.mecanico_id = inputMecanico.value;
            activeInvoice.observaciones = document.getElementById('pos-observaciones')?.value || '';
            activeInvoice.diagnostico_salida = activeInvoice.observaciones;
            activeInvoice.orden_id = activeInvoice.orden_id || displayFacturaId.dataset.ordenId || null;

            if (activeInvoice.placa && activeInvoice.placa.trim() !== "") {
                if (!activeInvoice.mecanico_id || activeInvoice.mecanico_id === "") {
                    AppUtils.showToast('Para órdenes de taller debe seleccionar un mecánico', 'warning');
                    btnProcessSale.disabled = false;
                    btnProcessSale.innerHTML = originalContent;
                    if (window.lucide) lucide.createIcons();
                    inputMecanico.focus();
                    return;
                }
            }

            activeInvoice.pago_efectivo = parseFloat(inputPagoEfectivo.value.replace(',', '.')) || 0;
            activeInvoice.pago_transferencia = parseFloat(inputPagoTransferencia.value.replace(',', '.')) || 0;

            const subtotal = activeInvoice.items.reduce((acc, item) => acc + (item.precio * item.cantidad), 0);
            const isIvaEnabled = activeInvoice.iva_activo === true;
                        const tasaIva = activeInvoice.tasa_iva || IVA_PERCENT;
                        const ivaMonto = isIvaEnabled ? (subtotal * (tasaIva / 100)) : 0;

            activeInvoice.subtotal = subtotal;
            activeInvoice.iva_monto = ivaMonto;
            activeInvoice.total = subtotal + ivaMonto;
            activeInvoice.saldo_pendiente = activeInvoice.total - (activeInvoice.pago_efectivo + activeInvoice.pago_transferencia);

            const res = await postJSON(`${URLROOT}/facturacion/procesar`, activeInvoice);
            const data = await res.json();

            if (data.success) {
                AppUtils.confirmAction(
                    '¡Venta Exitosa!',
                    '¿Desea imprimir el comprobante de pago ahora?',
                    () => window.open(`${URLROOT}/facturacion/imprimir/${data.venta_id}`, '_blank'),
                    'success',
                    'Sí, Imprimir',
                    '#10b981',
                    'Cerrar'
                ).then(() => {
                    btnProcessSale.disabled = false;
                    btnProcessSale.innerHTML = originalContent;
                    if (window.lucide) lucide.createIcons();

                    const index = openInvoices.findIndex(inv => inv.id === activeInvoiceId);
                    openInvoices.splice(index, 1);

                    clearInputs();

                    activeInvoiceId = openInvoices.length > 0 ? openInvoices[0].id : null;
                    if (activeInvoiceId) renderInvoice();

                    const url = new URL(window.location);
                    url.searchParams.delete('orden_id');
                    window.history.replaceState({}, '', url);

                    loadInvoicesFromServer();
                });
            } else {
                throw new Error(data.mensaje || 'Error al procesar la venta');
            }
        } catch (error) {
            AppUtils.showToast(error.message, 'error');
            btnProcessSale.disabled = false;
            btnProcessSale.innerHTML = originalContent;
            if (window.lucide) lucide.createIcons();
        }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // FIX OFERTA-F1 v3.9: BUSCADOR DE REPUESTOS CON DROPDOWN FLOTANTE
    // v3.10: badge de condición NUEVO/USADO
    // ═══════════════════════════════════════════════════════════════════════
    let searchTimeoutFacturacion = null;

    searchInput.addEventListener('focus', async () => {
        const term = searchInput.value.trim();
        await ejecutarBusquedaFacturacion(term);
    });

    searchInput.addEventListener('input', async (e) => {
        clearTimeout(searchTimeoutFacturacion);
        const term = e.target.value.trim();
        searchTimeoutFacturacion = setTimeout(async () => {
            await ejecutarBusquedaFacturacion(term);
        }, 250);
    });

    async function ejecutarBusquedaFacturacion(term) {
        try {
            const facturaActual = openInvoices.find(i => i.id === activeInvoiceId);
            const facturaId = facturaActual && facturaActual.id_db ? `&factura_id=${encodeURIComponent(facturaActual.id_db)}` : '';
            const url = `${URLROOT}/facturacion/buscarItems?term=${encodeURIComponent(term)}${facturaId}`;
            const res = await fetch(url);

            if (!res.ok) {
                console.error('Error al buscar items:', res.statusText);
                return;
            }

            const contentType = res.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                console.error('Respuesta no JSON del servidor');
                return;
            }

            const items = await res.json();
            lastSearchResults = items;
            renderizarDropdownFacturacion(items);
        } catch (e) {
            console.error('Error buscando items:', e);
        }
    }

    function renderizarDropdownFacturacion(items) {
        const existingFloat = document.getElementById('facturacion-search-dropdown-float');
        if (existingFloat) existingFloat.remove();

        if (!searchInput) return;

        const rect = searchInput.getBoundingClientRect();

        const MIN_WIDTH = 520;
        const PADDING = 16;
        let dropdownWidth = Math.max(rect.width, MIN_WIDTH);
        const maxWidthRight = window.innerWidth - rect.left - PADDING;
        if (dropdownWidth > maxWidthRight) dropdownWidth = maxWidthRight;
        if (dropdownWidth < 320) dropdownWidth = Math.min(320, window.innerWidth - PADDING * 2);

        const espacioDebajo = window.innerHeight - rect.bottom - 20;
        const alturaMax = Math.min(360, Math.max(180, espacioDebajo));

        const dropdown = document.createElement('div');
        dropdown.id = 'facturacion-search-dropdown-float';
        dropdown.style.cssText = `
            position: fixed;
            top: ${rect.bottom + 4}px;
            left: ${rect.left}px;
            width: ${dropdownWidth}px;
            max-height: ${alturaMax}px;
            overflow-y: auto;
            z-index: 100000;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15), 0 10px 10px -5px rgba(0,0,0,0.1);
        `;

        if (!items || items.length === 0) {
            dropdown.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs uppercase italic">Sin resultados</div>';
            document.body.appendChild(dropdown);
            return;
        }

        const html = items.map((item, index) => {
            const isAgotado = parseFloat(item.stock_disponible) <= 0;
            const enOferta = parseInt(item.en_oferta_vigente) === 1;
            const precioBase = parseFloat(item.precio);
            const precioFinal = parseFloat(item.precio_final || item.precio);
            const stock = parseInt(item.stock_disponible || 0);
            const proveedor = escaparHtml(item.proveedor_nombre || 'Origen no especificado');
            const condicion = (item.condicion || 'NUEVO').toUpperCase();
            const condClass = condicion === 'USADO' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700';

            let stockColor = 'text-slate-400';
            if (stock <= 0) stockColor = 'text-rose-500 font-black';
            else if (stock <= 5) stockColor = 'text-amber-500 font-black';

            const ofertaBadge = enOferta
                ? `<span class="ml-2 px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-700 uppercase">OFERTA ${parseFloat(item.oferta_porcentaje).toFixed(0)}%</span>`
                : '';
            const condBadge = `<span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-black uppercase ${condClass}">${condicion}</span>`;

            const precioHtml = enOferta
                ? `<div class="flex flex-col items-end">
                       <span class="text-[10px] text-slate-400 line-through">${AppUtils.formatCurrency(precioBase)}</span>
                       <span class="font-black text-emerald-600 text-sm">${AppUtils.formatCurrency(precioFinal)}</span>
                   </div>`
                : `<span class="font-bold text-navy-blue text-sm">${AppUtils.formatCurrency(precioBase)}</span>`;

            return `<div class="p-3 hover:bg-emerald-50 cursor-pointer border-b border-slate-100 last:border-0 flex justify-between items-center transition-colors ${isAgotado ? 'opacity-50' : ''}"
                         onclick="seleccionarItemDesdeDropdownFacturacion(${index})">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center flex-wrap">
                                <span class="font-bold text-xs text-slate-800 uppercase truncate">${escaparHtml(item.nombre)}</span>
                                ${ofertaBadge}
                                ${condBadge}
                            </div>
                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                ${escaparHtml(item.categoria || '')} ${item.marca ? '· ' + escaparHtml(item.marca) : ''} · <span class="${stockColor}">Stock: ${stock}</span>
                                · <span class="font-bold text-indigo-600">Origen: ${proveedor}</span>
                            </div>
                        </div>
                        <div class="ml-3 flex-shrink-0">${precioHtml}</div>
                    </div>`;
        }).join('');

        dropdown.innerHTML = html;
        document.body.appendChild(dropdown);
    }

    window.seleccionarItemDesdeDropdownFacturacion = (index) => {
        const item = lastSearchResults[index];
        if (!item) return;

        const dropdown = document.getElementById('facturacion-search-dropdown-float');
        if (dropdown) dropdown.remove();

        window.selectItemForAdd(item);
    };

    const cerrarDropdownFacturacion = () => {
        const dd = document.getElementById('facturacion-search-dropdown-float');
        if (dd) dd.remove();
    };

    document.addEventListener('click', (e) => {
        const dd = document.getElementById('facturacion-search-dropdown-float');
        if (!dd) return;
        if (searchInput && !searchInput.contains(e.target) && !dd.contains(e.target)) {
            dd.remove();
        }
    });

    // Cerrar el dropdown solo si el scroll ocurre FUERA de él
    document.addEventListener('scroll', (e) => {
        const dd = document.getElementById('facturacion-search-dropdown-float');
        if (!dd) return;
        if (dd.contains(e.target)) return;
        dd.remove();
    }, true);
    window.addEventListener('resize', cerrarDropdownFacturacion);

    // FIN DEL BUSCADOR DE REPUESTOS

    document.getElementById('btn-new-invoice').addEventListener('click', () => {
        initNewInvoice(true);
    });

    document.addEventListener('click', (e) => {
        if (clientSearchResults && !clientSearchResults.contains(e.target) && e.target !== clientSearchInput)
            clientSearchResults.classList.add('hidden');
    });

    if (typeof PollingManager !== 'undefined') {
        PollingManager.register('facturacion-drafts', loadInvoicesFromServer, 30000);
    } else {
        loadInvoicesFromServer();
        setInterval(loadInvoicesFromServer, 30000);
    }

    loadClients();

    async function verificarOrdenInicial() {
        const urlParams = new URLSearchParams(window.location.search);
        const ordenId = urlParams.get('orden_id') || displayFacturaId.dataset.ordenId;

        if (ordenId) {
            AppUtils.showToast('ORDEN LISTA PARA FACTURAR', 'success');

            try {
                const resp = await fetch(`${URLROOT}/facturacion/obtenerPorOrden/${ordenId}`);
                if (!resp.ok) return;

                const res = await resp.json();
                if (res.success && res.data) {
                    activeInvoiceId = 'FAC-' + String(res.data.id).padStart(3, '0');
                    
                                        // Actualizar el display del porcentaje de IVA
                                        const ivaPercentLabel = document.getElementById('pos-iva-percent-display');
                                        if (ivaPercentLabel) {
                                            ivaPercentLabel.textContent = res.data.iva_activo ? (res.data.tasa_iva || IVA_PERCENT).toFixed(0) : "0";
                        }
                    
                    await loadInvoicesFromServer();
                    await cargarRepuestosDeOrden(ordenId);
                }
            } catch (e) {
                console.error("Error al cargar la orden inicial:", e);
            }
        }
    }

    /**
     * v3.11: Carga los repuestos, mano de obra Y SERVICIOS de la orden de servicio
     * al carrito de la factura.
     * 
     * FIX: si el borrador ya tiene items (cargados por loadInvoicesFromServer),
     * NO se vuelven a agregar (evita duplicación al recargar la página).
     */
    async function cargarRepuestosDeOrden(ordenId) {
        try {
            const activeInvoice = openInvoices.find(i => i.id === activeInvoiceId);
            if (!activeInvoice) return;

            // ✅ FIX: Si el borrador ya tiene items, NO duplicar.
            if (activeInvoice.items.length > 0) return;

            // Cargar repuestos y mano de obra
            const respRepuestos = await fetch(`${URLROOT}/facturacion/obtenerRepuestosOrden/${ordenId}`);
            if (respRepuestos.ok) {
                const resRepuestos = await respRepuestos.json();
                if (resRepuestos.success && resRepuestos.data && resRepuestos.data.length > 0) {
                    resRepuestos.data.forEach(item => {
                                            const tieneOferta = item.en_oferta_vigente && item.oferta_porcentaje > 0;
                                            const precioFinal = parseFloat(item.precio_final || item.precio_unitario || 0);
                                            const precioOriginal = tieneOferta ? parseFloat(item.precio_unitario || 0) : precioFinal;
                                            const ofertaPct = tieneOferta ? parseFloat(item.oferta_porcentaje || 0) : 0;
                        
                        activeInvoice.items.push({
                            id: item.producto_id,
                            proveedor_id: item.proveedor_id,
                            proveedor_nombre: item.proveedor_nombre,
                            nombre: item.descripcion,
                                                precio: precioFinal,
                                                precio_base: precioOriginal,
                                                en_oferta: tieneOferta,
                                                oferta_porcentaje: ofertaPct,
                            costo_promedio: parseFloat(item.costo_unitario || 0),
                            cantidad: parseInt(item.cantidad),
                            tipo: item.tipo_item === 'REPUESTO' ? 'PRODUCTO' : 'SERVICIO',
                                                condicion_item: item.condicion_item || 'NUEVO',
                                                iva_porcentaje: parseFloat(item.iva_porcentaje || 0),
                                                iva_monto: parseFloat(item.iva_monto || 0),
                                                aplica_iva: parseInt(item.aplica_iva || 0)
                        });
                    });
                }
            }

            // Cargar servicios de la orden (table_orden_servicios)
            const respServicios = await fetch(`${URLROOT}/facturacion/obtenerServiciosOrden/${ordenId}`);
            if (respServicios.ok) {
                const resServicios = await respServicios.json();
                if (resServicios.success && resServicios.data && resServicios.data.length > 0) {
                    resServicios.data.forEach(servicio => {
                        // Solo agregar servicios que no estén cancelados
                        if (servicio.estado !== 'CANCELADO') {
                            activeInvoice.items.push({
                                id: null,
                                proveedor_id: null,
                                proveedor_nombre: null,
                                nombre: servicio.descripcion,
                                precio: 0,  // Los servicios no tienen precio en la orden, se define en facturación
                                costo_promedio: 0,
                                cantidad: 1,
                                tipo: 'SERVICIO',
                                                    condicion_item: 'SERVICIO',
                                                    iva_porcentaje: (typeof IVA_RATE !== 'undefined' ? IVA_RATE * 100 : 0),
                                                    aplica_iva: 0
                            });
                        }
                    });
                }
            }

            renderInvoice();
            await syncActiveInvoice(true);
        } catch (e) {
            console.error('Error cargando repuestos/servicios de la orden:', e);
        }
    }

    verificarOrdenInicial();
});