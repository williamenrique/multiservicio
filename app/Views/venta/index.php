<div id="ventaMostradorApp" class="max-w-7xl mx-auto">
        <script>
            // IVA rate from company settings (passed by controller)
            window.IVA_RATE = <?php echo (float)str_replace(',', '.', ($iva_defecto ?? 0)) / 100; ?>;
        </script>
        <style>
        /* ============================================================
           COMPONENTE TOGGLE SWITCH - IVA POR �TEM
           Dise�o: Switch moderno con Neon Green (ON) / Navy Blue (OFF)
           Accesible: role="switch", aria-checked, keyboard nav
           ============================================================ */
        .iva-toggle-group {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.7rem;
            line-height: 1;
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
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Panel de Venta -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i data-lucide="shopping-cart" class="w-5 h-5 text-blue-600"></i>
                        </div>
                        <h5 class="text-lg font-bold text-slate-800">Nueva Venta de Repuestos</h5>
                    </div>
                    <span class="px-3 py-1 bg-blue-50 text-blue-600 text-xs font-bold rounded-full uppercase tracking-wider">Administrador</span>
                </div>
                <div class="p-6">
                    <!-- Buscador de Productos -->
                    <div class="relative mb-4">
                        <div class="relative group">
                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-slate-400 group-focus-within:text-blue-500 transition-colors">
                                <i data-lucide="search" class="w-5 h-5"></i>
                            </span>
                            <input type="text" id="buscarProducto" class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all text-sm" 
                                   placeholder="Escriba nombre, código o categoría del repuesto..." autocomplete="off">
                        </div>
                        <!-- FIX OFERTA-V1 v3.9: dropdown flotante en el body (el div inline queda como ancla oculta) -->
                        <div id="resultadosBusqueda" class="hidden"></div>
                    </div>

                    <!-- Tabla de Items -->
                    <div class="overflow-x-auto min-h-[350px]">
                        <table class="w-full text-base text-left text-slate-600" id="tablaVenta">
                            <thead class="text-sm text-slate-400 uppercase bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Repuesto</th>
                                    <th class="px-4 py-3 font-semibold text-center" width="100">Cant.</th>
                                    <th class="px-4 py-3 font-semibold text-right" width="120">Precio</th>
                                    <th class="px-4 py-3 font-semibold text-right" width="120">Subtotal</th>
                                    <th class="px-4 py-3 font-semibold text-center" width="140">IVA</th>
                                    <th class="px-4 py-3" width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="listaItems" class="divide-y divide-slate-100">
                                <!-- Items cargados dinámicamente -->
                            </tbody>
                        </table>
                        <div id="vacioPlaceholder" class="flex flex-col items-center justify-center py-20 text-slate-400">
                            <i data-lucide="package-open" class="w-16 h-16 mb-4 opacity-20"></i>
                            <p class="text-sm font-medium">No hay productos en la venta actual</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Historial Reciente de Mostrador -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4 text-slate-400"></i>
                    <h6 class="text-sm font-bold text-slate-700">Últimas Ventas de Mostrador</h6>
                </div>
                
                <!-- Controles de Filtro -->
                <div class="p-6 bg-slate-50/50 border-b border-slate-100 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="relative">
                        <input type="text" id="historialSearch" class="w-full pl-9 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-blue-500/20 outline-none" placeholder="Buscar ID o Cliente...">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    </div>
                    <input type="date" id="historialDesde" class="w-full px-4 py-2 bg-white border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-blue-500/20 outline-none">
                    <input type="date" id="historialHasta" class="w-full px-4 py-2 bg-white border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-blue-500/20 outline-none">
                    <select id="historialLimit" class="w-full px-4 py-2 bg-white border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="10">10 registros</option>
                        <option value="25">25 registros</option>
                        <option value="50">50 registros</option>
                    </select>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-base text-left text-slate-600">
                        <thead class="bg-slate-50/50 text-sm">
                            <tr>
                                <th class="px-6 py-3">N° Factura</th>
                                <th class="px-6 py-3">Fecha</th>
                                <th class="px-6 py-3">Cliente</th>
                                <th class="px-6 py-3">Estado</th>
                                <th class="px-6 py-3 text-right">Total</th>
                                <th class="px-6 py-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoHistorial" class="divide-y divide-slate-100">
                            <!-- Cargado por historial() -->
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div class="p-6 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between">
                    <p class="text-xs font-bold text-slate-500 uppercase" id="historialInfo">Mostrando 0 de 0 ventas</p>
                    <div class="flex gap-2" id="paginationControls">
                        <button id="btnPrevHistorial" class="p-2 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 text-slate-600 disabled:opacity-30 disabled:cursor-not-allowed">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button id="btnNextHistorial" class="p-2 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 text-slate-600 disabled:opacity-30 disabled:cursor-not-allowed">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar de Totales -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sticky top-24">
                <h6 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-6">Resumen de Operación</h6>
                
                <!-- Selección de Cliente -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-2">
                        <label class="text-xs font-bold text-slate-500 uppercase">Cliente</label>
                        <button type="button" id="btnNuevoClienteVenta" class="text-[10px] font-black text-blue-600 hover:text-blue-800 transition-colors uppercase">+ Nuevo Cliente</button>
                    </div>
                    <div class="relative">
                        <input type="text" id="clienteSearch" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-sm" placeholder="Buscar por nombre o CC (Venta Mostrador)" autocomplete="off">
                        <input type="hidden" id="clienteId" value="">
                        <div id="clienteResultados" class="absolute z-50 w-full mt-1 bg-white rounded-lg shadow-xl border border-slate-100 hidden max-h-60 overflow-y-auto"></div>
                    </div>
                </div>

                <!-- Buscar y Anexar Presupuesto Activo -->
                <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="text-lg font-bold text-blue-800 flex items-center gap-2">
                            <i data-lucide="file-text" class="w-5 h-5"></i> Anexar Presupuesto Activo
                        </h3>
                        <span class="text-xs text-blue-600 bg-blue-100 px-2 py-1 rounded-full font-bold">Opcional</span>
                    </div>
                    <p class="text-xs text-blue-700 mb-3">Busque un presupuesto para anexarlo a esta venta. Los items se cargarán automáticamente en el carrito.</p>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-blue-400"></i>
                        <input type="text" id="buscarPresupuestoActivoVenta" placeholder="Buscar por # presupuesto, cliente, placa..." 
                            class="w-full pl-10 pr-4 py-2 bg-white border border-blue-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm">
                        <div id="presupuesto-activo-results-venta" class="absolute top-full left-0 right-0 mt-1 max-h-60 overflow-y-auto hidden border border-blue-200 rounded-xl shadow-2xl bg-white z-[100]"></div>
                    </div>
                    <div id="presupuesto-seleccionado-venta" class="mt-3 hidden p-3 bg-green-50 border border-green-200 rounded-lg">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-xs font-bold text-green-800 uppercase tracking-wider">Presupuesto Seleccionado</p>
                                <p id="presupuesto-info-venta" class="text-sm font-bold text-green-700"></p>
                                <p id="presupuesto-cliente-venta" class="text-xs text-green-600"></p>
                            </div>
                            <button type="button" onclick="desanexarPresupuestoVenta()" class="text-xs bg-red-100 text-red-700 px-3 py-1 rounded-lg font-bold uppercase hover:bg-red-200 transition-all">
                                <i data-lucide="x" class="w-3 h-3 inline mr-1"></i> Quitar
                            </button>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 py-6 border-y border-slate-100">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-400">Subtotal Bruto:</span>
                        <span id="txtSubtotal" class="font-bold text-slate-700">$ 0.00</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-400">Base Imponible:</span>
                        <span id="txtBaseImponible" class="font-bold text-slate-700">$ 0.00</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-400">IVA Total (<span id="txtIvaPercent">0</span>%):</span>
                        <span id="txtIva" class="font-bold text-slate-700">$ 0.00</span>
                    </div>
                    <div class="flex justify-between items-center pt-4 border-t border-slate-100">
                        <span class="text-lg font-bold text-slate-800">Total a Pagar</span>
                        <span id="txtTotal" class="text-2xl font-black text-blue-600">$ 0.00</span>
                    </div>
                </div>

                <!-- Métodos de Pago -->
                <div class="mt-6 mb-8 space-y-4">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-tighter">Detalle de Pago (Crédito si el pago es parcial)</label>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 uppercase">Efectivo</label>
                            <input type="number" id="pagoEfectivo" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-bold focus:ring-2 focus:ring-blue-500/20 outline-none" value="0" step="0.01">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 uppercase">Transferencia</label>
                            <input type="number" id="pagoTransferencia" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-bold focus:ring-2 focus:ring-blue-500/20 outline-none" value="0" step="0.01">
                        </div>
                    </div>
                    <div id="msgSaldo" class="text-center p-2 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-bold uppercase hidden">
                        Venta a Crédito: Pendiente <span id="txtSaldo"></span>
                    </div>
                </div>

                <button id="btnProcesar" class="w-full py-4 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:cursor-not-allowed text-white rounded-xl font-bold shadow-lg shadow-blue-500/20 transition-all flex items-center justify-center gap-2" disabled>
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    COMPLETAR VENTA
                </button>
                
                <button class="w-full mt-4 py-2 text-slate-400 hover:text-slate-600 text-xs font-bold flex items-center justify-center gap-2 transition-colors" onclick="limpiarVenta()">
                    <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                    LIMPIAR FORMULARIO
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Venta Exitosa -->
<div id="modalVentaExitosa" class="fixed inset-0 z-[70] hidden bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden animate-in fade-in zoom-in duration-200 text-center p-8">
        <div class="w-20 h-20 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <i data-lucide="check-circle" class="w-10 h-10"></i>
        </div>
        <h4 class="text-xl font-black text-slate-800 mb-2 uppercase tracking-tight">¡Venta Completada!</h4>
        <p class="text-slate-500 text-sm mb-8 font-medium">La transacción se procesó correctamente.</p>
        
        <div class="flex flex-col gap-3">
            <button id="btnImprimirFacturaExito" class="w-full py-4 bg-blue-600 text-white rounded-xl font-bold shadow-lg shadow-blue-500/20 hover:bg-blue-700 transition-all flex items-center justify-center gap-2">
                <i data-lucide="printer" class="w-5 h-5"></i>
                IMPRIMIR FACTURA
            </button>
            <button onclick="cerrarModalExito()" class="w-full py-4 bg-slate-100 text-slate-600 rounded-xl font-bold hover:bg-slate-200 transition-all uppercase text-xs tracking-widest">
                Cerrar
            </button>
        </div>
    </div>
</div>

    <style>
        /* ============================================================
           COMPONENTE TOGGLE SWITCH - IVA POR �TEM
           Dise�o: Switch moderno con Neon Green (ON) / Navy Blue (OFF)
           Accesible: role="switch", aria-checked, keyboard nav
           ============================================================ */
        .iva-toggle-group {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.7rem;
            line-height: 1;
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

<script>
/**
 * VENTA MOSTRADOR - JS de la vista
 * 
 * v2.1 (2026-10-13) — FIX doble petición a /venta/historial.
 * 
 * v3.0 (2026-10-15) — FIX OFERTA-V1:
 *   • El buscador de productos ahora usa un dropdown FLOTANTE en el
 *     <body> con position:fixed (igual que facturación y presupuesto).
 *     Ya no se recorta por contenedores con overflow.
 *   • Ancho mínimo 520px con auto-ajuste al viewport.
 *   • Al hacer foco muestra TODOS los productos.
 *   • Cada producto con badge de OFERTA, precio base tachado, precio
 *     final en verde y stock coloreado.
 *   • Al agregar producto al carrito, se usa el precio de oferta si
 *     está vigente y se guarda `precio_base`/`en_oferta` para mostrar
 *     el badge en el carrito.
 *   • Al cargar items de presupuesto anexado, se preserva el precio
 *     que tenía el presupuesto.
 *   • El dropdown se cierra con scroll/resize/clic fuera, pero NO cuando
 *     el scroll ocurre dentro del propio dropdown.
 * 
 * v3.1 (2026-10-21) — CONDICIÓN + SNAPSHOT:
 *   • Al agregar un producto al carrito, se guarda `condicion_item`
 *     (NUEVO|USADO) del producto. Se envía al backend en el payload de
 *     procesar() y queda registrado en table_facturas_detalle.
 *   • Al cargar items de un presupuesto anexado, se preserva la
 *     `condicion_item` que ya tenía el presupuesto (snapshot histórico).
 *   • Badge de condición NUEVO/USADO en la fila del carrito.
 */
document.addEventListener('DOMContentLoaded', function() {
    if (window.lucide) lucide.createIcons();

    let carrito = [];
    let ultimaVentaId = null;
    let lastClientResults = [];
    let lastSearchResults = [];
    let searchTimeoutVenta = null;
    const escaparHtmlVenta = (valor) => String(valor ?? '').replace(/[&<>"']/g, (caracter) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[caracter]);
    const inputCliSearch = document.getElementById('clienteSearch');
    const divCliResultados = document.getElementById('clienteResultados');
    const hiddenCliId = document.getElementById('clienteId');
    const inputBusqueda = document.getElementById('buscarProducto');
    const inputPagoEfectivo = document.getElementById('pagoEfectivo');
    const inputPagoTransferencia = document.getElementById('pagoTransferencia');

    // Estado del presupuesto anexado a esta venta
    let presupuestoSeleccionadoIdVenta = null;

    // 1. Inicializar fechas con el mes cursante
    const d = new Date();
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    const today = `${year}-${month}-${day}`;
    
    const inputDesde = document.getElementById('historialDesde');
    const inputHasta = document.getElementById('historialHasta');
    
    if (inputDesde) inputDesde.value = `${year}-${month}-01`;
    if (inputHasta) inputHasta.value = today;

    // Motor de Tablas centralizado
    const historialTable = new DataTableRefactor({
        tableBodyId: 'cuerpoHistorial',
        endpoint: `${URLROOT}/venta/historial`,
        limitSelectorId: 'historialLimit',
        searchInputId: 'historialSearch',
        paginationId: 'paginationControls',
        totalId: 'historialInfo',
        getExtraParams: () => ({
            desde: document.getElementById('historialDesde')?.value,
            hasta: document.getElementById('historialHasta')?.value
        }),
        renderRow: (v) => {
            const statusClass = v.status === 'CREDITO' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700';
            return `
                <tr class="hover:bg-slate-50/50 transition-colors border-b border-slate-100">
                    <td class="px-6 py-4 font-black text-slate-800 text-base">#${v.id}</td>
                    <td class="px-6 py-4 text-slate-500 text-sm font-bold uppercase">${v.fecha}</td>
                    <td class="px-6 py-4 text-slate-700 font-bold text-sm uppercase">${v.cliente_nombre || 'CLIENTE MOSTRADOR'}</td>
                    <td class="px-6 py-4">
                        <span class="text-[10px] font-black px-2 py-1 rounded-full ${statusClass} uppercase tracking-tighter">${v.status}</span>
                    </td>
                    <td class="px-6 py-4 text-right font-black text-slate-800 text-base">${AppUtils.formatCurrency(v.total)}</td>
                    <td class="px-6 py-4 text-center">
                        <button class="p-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition-all" 
                                onclick="window.open('${URLROOT}/venta/imprimirFactura/${v.id}', '_blank')" title="Reimprimir Factura">
                            <i data-lucide="printer" class="w-5 h-5"></i>
                        </button>
                    </td>
                </tr>
                `;
        }
    });

    if (inputDesde) inputDesde.addEventListener('change', () => historialTable.reload());
    if (inputHasta) inputHasta.addEventListener('change', () => historialTable.reload());

    // Manejo de botones de pago
    document.querySelectorAll('.payment-method').forEach(btn => {
        btn.onclick = function() {
            document.querySelectorAll('.payment-method').forEach(b => b.classList.remove('active', 'text-blue-700', 'bg-blue-50', 'border-blue-600'));
            this.classList.add('active');
        }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // FIX OFERTA-V1 v3.0: BUSCADOR DE PRODUCTOS CON DROPDOWN FLOTANTE
    // ═══════════════════════════════════════════════════════════════════════

    inputBusqueda.addEventListener('focus', async () => {
        const term = inputBusqueda.value.trim();
        await ejecutarBusquedaVenta(term);
    });

    inputBusqueda.addEventListener('input', (e) => {
        clearTimeout(searchTimeoutVenta);
        const term = e.target.value.trim();
        searchTimeoutVenta = setTimeout(async () => {
            await ejecutarBusquedaVenta(term);
        }, 250);
    });

    async function ejecutarBusquedaVenta(term) {
        try {
            const url = `${URLROOT}/facturacion/buscarItems?term=${encodeURIComponent(term)}`;
            const res = await fetch(url);
            if (!res.ok) return;

            const contentType = res.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) return;

            const items = await res.json();
            lastSearchResults = items;
            renderizarDropdownVenta(items);
        } catch (e) {
            console.error('Error buscando productos:', e);
        }
    }

    function renderizarDropdownVenta(items) {
        const existingFloat = document.getElementById('venta-search-dropdown-float');
        if (existingFloat) existingFloat.remove();

        const rect = inputBusqueda.getBoundingClientRect();

        // Ancho mínimo 520px con auto-ajuste
        const MIN_WIDTH = 520;
        const PADDING = 16;
        let dropdownWidth = Math.max(rect.width, MIN_WIDTH);
        const maxWidthRight = window.innerWidth - rect.left - PADDING;
        if (dropdownWidth > maxWidthRight) dropdownWidth = maxWidthRight;
        if (dropdownWidth < 320) dropdownWidth = Math.min(320, window.innerWidth - PADDING * 2);

        const espacioDebajo = window.innerHeight - rect.bottom - 20;
        const alturaMax = Math.min(360, Math.max(180, espacioDebajo));

        const dropdown = document.createElement('div');
        dropdown.id = 'venta-search-dropdown-float';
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
            const sinStock = Number(item.stock_disponible) <= 0;
            const enOferta = parseInt(item.en_oferta_vigente) === 1;
            const precioBase = parseFloat(item.precio);
            const precioFinal = parseFloat(item.precio_final || item.precio);
            const stock = parseInt(item.stock_disponible || 0);
            const condicion = (item.condicion || 'NUEVO').toUpperCase();
            const proveedorNombre = escaparHtmlVenta(item.proveedor_nombre || 'Origen no especificado');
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
                       <span class="text-[10px] text-slate-400 line-through">$${precioBase.toFixed(2)}</span>
                       <span class="font-black text-emerald-600 text-sm">$${precioFinal.toFixed(2)}</span>
                   </div>`
                : `<span class="font-bold text-blue-600 text-sm">$${precioBase.toFixed(2)}</span>`;

            return `<div class="p-3 hover:bg-emerald-50 cursor-pointer border-b border-slate-100 last:border-0 flex justify-between items-center transition-colors ${sinStock ? 'opacity-50 pointer-events-none' : ''}"
                         onclick="seleccionarItemDesdeDropdownVenta(${index})">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center flex-wrap">
                                <span class="font-bold text-xs text-slate-800 uppercase truncate">${escaparHtmlVenta(item.nombre)}</span>
                                ${ofertaBadge}
                                ${condBadge}
                            </div>
                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                ${escaparHtmlVenta(item.categoria || '')} ${item.marca ? '· ' + escaparHtmlVenta(item.marca) : ''} · <span class="${stockColor}">Stock: ${stock}</span>
                                · <span class="font-bold text-indigo-600">Origen: ${proveedorNombre}</span>
                            </div>
                        </div>
                        <div class="ml-3 flex-shrink-0">${precioHtml}</div>
                    </div>`;
        }).join('');

        dropdown.innerHTML = html;
        document.body.appendChild(dropdown);
    }

    window.seleccionarItemDesdeDropdownVenta = (index) => {
        const item = lastSearchResults[index];
        if (!item) return;

        const dd = document.getElementById('venta-search-dropdown-float');
        if (dd) dd.remove();

        agregarAlCarrito(item);
    };

    // Cerrar dropdown al hacer clic fuera
    document.addEventListener('click', (e) => {
        const dd = document.getElementById('venta-search-dropdown-float');
        if (!dd) return;
        if (!inputBusqueda.contains(e.target) && !dd.contains(e.target)) {
            dd.remove();
        }
    });

    // Cerrar dropdown si el scroll ocurre FUERA de él
    document.addEventListener('scroll', (e) => {
        const dd = document.getElementById('venta-search-dropdown-float');
        if (!dd) return;
        if (dd.contains(e.target)) return;
        dd.remove();
    }, true);

    window.addEventListener('resize', () => {
        const dd = document.getElementById('venta-search-dropdown-float');
        if (dd) dd.remove();
    });

    // FIN DEL BUSCADOR CON DROPDOWN FLOTANTE

    // ═══════════════════════════════════════════════════════════════════════
    // FIX v3.20: BUSQUEDA DE CLIENTES CON DROPDOWN FLOTANTE
    // ═══════════════════════════════════════════════════════════════════════
    let searchTimeoutClientesVenta = null;

    inputCliSearch.addEventListener('focus', async () => {
        const term = inputCliSearch.value.trim();
        await ejecutarBusquedaClientesVenta(term);
    });

    inputCliSearch.addEventListener('input', (e) => {
        clearTimeout(searchTimeoutClientesVenta);
        const term = e.target.value.trim();
        searchTimeoutClientesVenta = setTimeout(async () => {
            if (term.length === 0) {
                hiddenCliId.value = '';
            }
            await ejecutarBusquedaClientesVenta(term);
        }, 250);
    });

    async function ejecutarBusquedaClientesVenta(term) {
        try {
            const url = term.length >= 1
                ? `${URLROOT}/clientes/listar?q=${encodeURIComponent(term)}&limit=30&offset=0`
                : `${URLROOT}/clientes/listar?limit=30&offset=0`;

            const res = await fetch(url);
            if (!res.ok) return;

            const data = await res.json();
            lastClientResults = data.data || [];
            renderizarDropdownClientesVenta(lastClientResults);
        } catch (e) {
            console.error('Error buscando clientes:', e);
        }
    }

    function renderizarDropdownClientesVenta(clientes) {
        const existingFloat = document.getElementById('venta-clientes-dropdown-float');
        if (existingFloat) existingFloat.remove();

        if (!inputCliSearch) return;

        const rect = inputCliSearch.getBoundingClientRect();
        const MIN_WIDTH = 480;
        const PADDING = 16;
        let dropdownWidth = Math.max(rect.width, MIN_WIDTH);
        const maxWidthRight = window.innerWidth - rect.left - PADDING;
        if (dropdownWidth > maxWidthRight) dropdownWidth = maxWidthRight;
        if (dropdownWidth < 320) dropdownWidth = Math.min(320, window.innerWidth - PADDING * 2);

        const espacioDebajo = window.innerHeight - rect.bottom - 20;
        const alturaMax = Math.min(340, Math.max(180, espacioDebajo));

        const dropdown = document.createElement('div');
        dropdown.id = 'venta-clientes-dropdown-float';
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
                         onclick="seleccionarClienteDesdeDropdownVenta(${index})">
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

    window.seleccionarClienteDesdeDropdownVenta = (index) => {
        const cliente = lastClientResults[index];
        if (!cliente) return;

        const dd = document.getElementById('venta-clientes-dropdown-float');
        if (dd) dd.remove();

        hiddenCliId.value = cliente.id;
        inputCliSearch.value = cliente.nombre;

        AppUtils.showToast('Cliente vinculado');
    };

    // Cerrar el dropdown de clientes al hacer clic fuera
    document.addEventListener('click', (e) => {
        const dd = document.getElementById('venta-clientes-dropdown-float');
        if (!dd) return;
        if (inputCliSearch && !inputCliSearch.contains(e.target) && !dd.contains(e.target)) {
            dd.remove();
        }
    });

    // Cerrar el dropdown de clientes si el scroll ocurre FUERA de él
    document.addEventListener('scroll', (e) => {
        const dd = document.getElementById('venta-clientes-dropdown-float');
        if (!dd) return;
        if (dd.contains(e.target)) return;
        dd.remove();
    }, true);

    // Cerrar el dropdown de clientes al redimensionar
    window.addEventListener('resize', () => {
        const dd = document.getElementById('venta-clientes-dropdown-float');
        if (dd) dd.remove();
    });

    // Registro rápido de cliente
    document.getElementById('btnNuevoClienteVenta').addEventListener('click', async () => {
        await AppUtils.openQuickClientModal({
            title: 'REGISTRO RÁPIDO DE CLIENTE',
            confirmText: 'REGISTRAR Y SELECCIONAR',
            onSuccess: (cliente) => {
                hiddenCliId.value = cliente.id;
                inputCliSearch.value = cliente.nombre;
                divCliResultados.classList.add('hidden');
                AppUtils.showToast('Cliente registrado y vinculado a la venta');
            }
        });
    });

    /* ==================== BÚSQUEDA DE PRESUPUESTOS ACTIVOS ==================== */
    const inputPresupuestoVenta = document.getElementById('buscarPresupuestoActivoVenta');
    const resultsContainerPresupuesto = document.getElementById('presupuesto-activo-results-venta');
    const seleccionadoContainerPresupuesto = document.getElementById('presupuesto-seleccionado-venta');
    const infoElementPresupuesto = document.getElementById('presupuesto-info-venta');
    const clienteElementPresupuesto = document.getElementById('presupuesto-cliente-venta');
    let searchTimeoutPresupuestoVenta = null;

    if (inputPresupuestoVenta && resultsContainerPresupuesto) {
        inputPresupuestoVenta.addEventListener('input', () => {
            clearTimeout(searchTimeoutPresupuestoVenta);
            const term = inputPresupuestoVenta.value.trim().toLowerCase();

            if (term.length < 2) {
                if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
                return;
            }

            searchTimeoutPresupuestoVenta = setTimeout(async () => {
                try {
                    const res = await fetch(`${URLROOT}/presupuesto/buscarActivos?q=${encodeURIComponent(term)}`);
                    const result = await res.json();
                    
                    if (result.success && result.data) {
                        renderPresupuestoResultsVenta(result.data, term);
                    } else {
                        resultsContainerPresupuesto.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron presupuestos activos</div>';
                        resultsContainerPresupuesto.classList.remove('hidden');
                    }
                } catch (e) {
                    console.error("Error buscando presupuestos:", e);
                    resultsContainerPresupuesto.innerHTML = '<div class="p-4 text-center text-red-400 text-xs italic">Error al buscar</div>';
                    resultsContainerPresupuesto.classList.remove('hidden');
                }
            }, 300);
        });

        resultsContainerPresupuesto.addEventListener('click', (e) => {
            const item = e.target.closest('[data-presupuesto-id]');
            if (!item) return;

            e.preventDefault();
            e.stopPropagation();

            const id = item.dataset.presupuestoId;
            const numero = item.dataset.presupuestoNumero;
            const clienteNombre = item.dataset.clienteNombre;
            const clienteTelefono = item.dataset.clienteTelefono || '';
            const total = item.dataset.total;
            const fecha = item.dataset.fecha;

            window.seleccionarPresupuestoActivoVenta(id, numero, clienteNombre, clienteTelefono, total, fecha);
        });

        document.addEventListener('click', (e) => {
            if (resultsContainerPresupuesto && !resultsContainerPresupuesto.contains(e.target) && e.target !== inputPresupuestoVenta) {
                resultsContainerPresupuesto.classList.add('hidden');
            }
        });
    }

    function renderPresupuestoResultsVenta(presupuestos, term) {
        if (!resultsContainerPresupuesto) return;

        let html = '';
        if (presupuestos.length > 0) {
            html = presupuestos.map(p => {
                const estadoBadge = p.estado === 'ACEPTADO'
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700">ACEPTADO</span>'
                    : (p.estado === 'ACTIVO'
                        ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-700">ACTIVO</span>'
                        : (p.estado === 'ENVIADO'
                            ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-700">ENVIADO</span>'
                            : '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-600">' + p.estado + '</span>'));
                
                const safeClienteNombre = (p.cliente_nombre || '').replace(/"/g, '&quot;');
                const safeClienteTelefono = (p.cliente_telefono || '').replace(/"/g, '&quot;');
                const safeNumero = (p.numero || '').replace(/"/g, '&quot;');
                const safeFecha = (p.fecha_activacion || p.fecha_emision || '').replace(/"/g, '&quot;');
                
                return `
                    <div class="p-3 hover:bg-blue-50 cursor-pointer border-b border-slate-100 last:border-0 transition-colors"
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
                                <p class="text-[10px] text-amber-600 font-mono font-bold">$${parseFloat(p.total).toLocaleString('es-CO', {minimumFractionDigits: 2})}</p>
                                <p class="text-[9px] text-slate-500">${new Date(p.fecha_activacion || p.fecha_emision).toLocaleDateString('es-ES')}</p>
                            </div>
                        </div>
                    </div>`;
            }).join('');
        } else {
            html = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron presupuestos activos</div>';
        }

        resultsContainerPresupuesto.innerHTML = html;
        resultsContainerPresupuesto.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    window.seleccionarPresupuestoActivoVenta = async (id, numero, clienteNombre, clienteTelefono, total, fecha) => {
        if (!id || id === 'undefined' || id === 'null') {
            AppUtils.showToast('ID de presupuesto inválido', 'error');
            return;
        }

        if (carrito.length > 0) {
            const confirm = await AppAlert.fire({
                title: '¿Reemplazar venta actual?',
                text: 'Ya hay items en el carrito. Si anexas un presupuesto, se reemplazarán por los del presupuesto.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sí, reemplazar',
                cancelButtonText: 'Cancelar'
            });
            if (!confirm.isConfirmed) {
                if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
                return;
            }
            carrito = [];
        }

        if (presupuestoSeleccionadoIdVenta && presupuestoSeleccionadoIdVenta !== id) {
            const confirm = await AppAlert.fire({
                title: '¿Reemplazar presupuesto?',
                text: `Actualmente hay anexado el presupuesto #${presupuestoSeleccionadoIdVenta}. ¿Deseas reemplazarlo?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sí, reemplazar',
                cancelButtonText: 'Cancelar'
            });
            if (!confirm.isConfirmed) {
                if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
                return;
            }
        }

        presupuestoSeleccionadoIdVenta = id;
        inputPresupuestoVenta.value = `${numero} - ${clienteNombre}`;
        if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');

        infoElementPresupuesto.textContent = `${numero} | Total: $${parseFloat(total).toLocaleString('es-CO', {minimumFractionDigits: 2})}`;
        clienteElementPresupuesto.textContent = `Cliente: ${clienteNombre} | Tel: ${clienteTelefono || 'N/A'} | Activado: ${fecha ? new Date(fecha).toLocaleDateString('es-ES') : 'N/A'}`;
        seleccionadoContainerPresupuesto.classList.remove('hidden');

        try {
            AppUtils.showLoading('Cargando items del presupuesto...');
            const res = await fetch(`${URLROOT}/presupuesto/obtenerParaAnexar/${id}`);
            const data = await res.json();
            AppUtils.hideLoading();

            if (!data.success || !data.items) {
                AppUtils.showToast(data.mensaje || 'No se pudieron cargar los items', 'error');
                presupuestoSeleccionadoIdVenta = null;
                inputPresupuestoVenta.value = '';
                seleccionadoContainerPresupuesto.classList.add('hidden');
                return;
            }

            // v3.1: preservar condicion_item del presupuesto (snapshot histórico)
            data.items.forEach(item => {
                carrito.push({
                    id: item.producto_id,
                    nombre: item.nombre,
                    precio: parseFloat(item.precio),
                    costo_promedio: parseFloat(item.costo_promedio || 0),
                    cantidad: parseInt(item.cantidad),
                    tipo: item.tipo || 'PRODUCTO',
                    condicion_item: (item.condicion_item || 'NUEVO').toUpperCase(),
                                categoria: item.tipo === 'SERVICIO' ? 'SERVICIO' : 'PRESUPUESTO',
                                iva_porcentaje: parseFloat(item.iva_porcentaje || item.iva || (IVA_RATE * 100)),
                                aplica_iva: parseInt(item.aplica_iva || 0)
                });
            });

            if (!hiddenCliId.value && data.data.cliente_id) {
                hiddenCliId.value = data.data.cliente_id;
                inputCliSearch.value = data.data.cliente_nombre || data.data.cliente_id;
            }

            renderizar();
            AppUtils.showToast(`Presupuesto ${numero} anexado con ${data.items.length} item(s)`, 'success');
        } catch (e) {
            AppUtils.hideLoading();
            console.error("Error cargando items del presupuesto:", e);
            AppUtils.showToast('Error al cargar los items del presupuesto', 'error');
            presupuestoSeleccionadoIdVenta = null;
            inputPresupuestoVenta.value = '';
            seleccionadoContainerPresupuesto.classList.add('hidden');
        }
    };

    window.desanexarPresupuestoVenta = async (skipConfirm = false, keepCart = false) => {
        if (!presupuestoSeleccionadoIdVenta) {
            inputPresupuestoVenta.value = '';
            if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
            if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');
            return;
        }

        if (!skipConfirm) {
            const confirm = await AppAlert.fire({
                title: '¿Desanexar presupuesto?',
                text: keepCart
                    ? 'Se quitará el vínculo con el presupuesto pero los items seguirán en el carrito.'
                    : 'Se quitará el presupuesto y sus items del carrito.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sí, desanexar',
                cancelButtonText: 'Cancelar'
            });
            if (!confirm.isConfirmed) return;
        }

        if (!keepCart) {
            carrito = [];
        }

        presupuestoSeleccionadoIdVenta = null;
        inputPresupuestoVenta.value = '';
        if (resultsContainerPresupuesto) resultsContainerPresupuesto.classList.add('hidden');
        if (seleccionadoContainerPresupuesto) seleccionadoContainerPresupuesto.classList.add('hidden');

        renderizar();
    };

    /**
     * FIX OFERTA-V1 v3.0: Al agregar un producto al carrito, si tiene
     * oferta vigente, se usa el precio final y se guardan metadatos
     * (precio_base, en_oferta, oferta_porcentaje) para mostrar el badge.
     * 
     * v3.1: Se agrega condicion_item (NUEVO|USADO) del producto.
     */
    function agregarAlCarrito(item) {
        if (Number(item.stock_disponible) <= 0) {
            AppUtils.showToast('Este repuesto está SIN STOCK', 'error');
            return;
        }

        const enOferta = parseInt(item.en_oferta_vigente) === 1;
        const precioBase = parseFloat(item.precio);
        const precioFinal = enOferta ? parseFloat(item.precio_final || item.precio) : precioBase;
        const ofertaPct = enOferta ? parseFloat(item.oferta_porcentaje || 0) : 0;
        const condicionItem = (item.condicion || 'NUEVO').toUpperCase(); // v3.1

        const proveedorId = item.proveedor_id ?? null;
        const existe = carrito.find(i =>
            String(i.id) === String(item.id)
            && String(i.proveedor_id ?? '') === String(proveedorId ?? '')
        );
        if (existe) {
            if (existe.cantidad < item.stock_disponible) existe.cantidad++;
        } else {
            carrito.push({
                id: item.id,
                nombre: item.nombre,
                precio: precioFinal,
                precio_base: precioBase,
                en_oferta: enOferta,
                oferta_porcentaje: ofertaPct,
                condicion_item: condicionItem, // v3.1
                costo_promedio: parseFloat(item.costo_promedio || 0),
                stock_disponible: item.stock_disponible,
                proveedor_id: proveedorId,
                proveedor_nombre: item.proveedor_nombre || '',
                cantidad: 1,
                tipo: 'PRODUCTO',
                        categoria: item.categoria || '',
                        iva_porcentaje: parseFloat(item.iva || (IVA_RATE * 100)),
                        aplica_iva: 0
            });
        }
        inputBusqueda.value = '';
        const dd = document.getElementById('venta-search-dropdown-float');
        if (dd) dd.remove();
        renderizar();

        if (enOferta) {
            AppUtils.showToast('Producto agregado con OFERTA', 'success');
        }
    }

    function renderizar() {
        const lista = document.getElementById('listaItems');
        const placeholder = document.getElementById('vacioPlaceholder');
        lista.innerHTML = '';
        
        // Preparar items para IVA_ITEM.calcResumen
        const itemsParaCalculo = carrito.map(item => ({
            precio: item.precio,
            cantidad: item.cantidad,
            iva_porcentaje: item.iva_porcentaje || 0,
            aplica_iva: item.aplica_iva || 0
        }));

        // Calcular resumen usando IVA_ITEM
        let resumen = { subtotal_bruto: 0, base_imponible: 0, iva_total: 0, total_pagar: 0 };
        if (typeof IVA_ITEM !== 'undefined' && typeof IVA_ITEM.calcResumen === 'function') {
            resumen = IVA_ITEM.calcResumen(itemsParaCalculo);
        }

        carrito.forEach((item, index) => {
            const st = item.precio * item.cantidad;

            // FIX OFERTA-V1: badge de oferta y precio doble si aplica
            const tieneOferta = item.en_oferta === true && item.precio_base && item.precio_base > item.precio;
            const ofertaBadge = tieneOferta
                ? `<span class="ml-2 text-[9px] bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded font-black uppercase">OFERTA ${parseFloat(item.oferta_porcentaje || 0).toFixed(0)}%</span>`
                : '';
            // v3.1: badge de condición
            const condicion = (item.condicion_item || 'NUEVO').toUpperCase();
            const condClass = condicion === 'USADO' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700';
            const condBadge = `<span class="ml-1 text-[9px] ${condClass} px-1.5 py-0.5 rounded font-black uppercase">${condicion}</span>`;
            const proveedorNombre = item.proveedor_nombre
                ? escaparHtmlVenta(item.proveedor_nombre)
                : 'Origen por asignar';

            const precioDetalle = tieneOferta
                ? `<div class="flex flex-col items-end">
                       <span class="text-[10px] text-slate-400 line-through">$ ${item.precio_base.toFixed(2)}</span>
                       <span class="font-black text-emerald-600">$ ${item.precio.toFixed(2)}</span>
                   </div>`
                : `$ ${item.precio.toFixed(2)}`;

            // IVA Radio custom por ítem
            const ivaRadioHtml = (typeof IVA_UI !== 'undefined' && typeof IVA_UI.renderRadio === 'function')
                ? IVA_UI.renderRadio({...item, iva_porcentaje: item.iva_porcentaje || 0, aplica_iva: item.aplica_iva || 0})
                : '';

            lista.innerHTML += `
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-4 py-5">
                        <div class="text-base font-bold text-slate-700 uppercase flex items-center flex-wrap">
                            ${escaparHtmlVenta(item.nombre)}
                            ${ofertaBadge}
                            ${condBadge}
                        </div>
                        <div class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter">
                            ${escaparHtmlVenta(item.categoria || '')} · Origen: ${proveedorNombre}
                        </div>
                    </td>
                    <td class="px-4 py-5 text-center">
                        <input type="number" class="w-16 text-center py-1 bg-white border border-slate-200 rounded text-base font-bold focus:border-blue-500 focus:outline-none" value="${item.cantidad}" 
                               onchange="actualizarCant(${index}, this.value)">
                    </td>
                    <td class="px-4 py-5 text-right font-medium text-slate-500">${precioDetalle}</td>
                    <td class="px-4 py-5 text-right font-black text-slate-800">$ ${st.toFixed(2)}</td>
                    <td class="px-4 py-5 text-center iva-cell" style="width: 140px;">${ivaRadioHtml}</td>
                    <td class="px-4 py-5 text-center">
                        <button class="p-2 text-slate-300 hover:text-red-500 transition-colors" onclick="eliminarItem(${index})">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        if (window.lucide) lucide.createIcons();
                if (typeof IVA_UI !== 'undefined' && typeof IVA_UI.init === 'function') IVA_UI.init();

        placeholder.style.display = carrito.length > 0 ? 'none' : 'flex';
        document.getElementById('btnProcesar').disabled = carrito.length === 0;

        // Actualizar resumen fiscal con 4 valores
        document.getElementById('txtSubtotal').innerText = `$ ${resumen.subtotal_bruto.toFixed(2)}`;
        document.getElementById('txtBaseImponible').innerText = `$ ${resumen.base_imponible.toFixed(2)}`;
        document.getElementById('txtIva').innerText = `$ ${resumen.iva_total.toFixed(2)}`;
        document.getElementById('txtIvaPercent').innerText = resumen.base_imponible > 0 ? (IVA_RATE * 100).toFixed(0) : '0';
        document.getElementById('txtTotal').innerText = `$ ${resumen.total_pagar.toFixed(2)}`;
        
                // No auto-llenar los campos de pago - deben empezar en 0
        actualizarSaldo();
    }

    function actualizarSaldo() {
        const total = parseFloat(document.getElementById('txtTotal').innerText.replace('$ ', '')) || 0;
        const pagado = parseFloat(inputPagoEfectivo.value || 0) + parseFloat(inputPagoTransferencia.value || 0);
        const saldo = total - pagado;
        const msgSaldo = document.getElementById('msgSaldo');
        
        if (saldo > 0.05) {
            msgSaldo.classList.remove('hidden');
            document.getElementById('txtSaldo').innerText = AppUtils.formatCurrency(saldo);
        } else {
            msgSaldo.classList.add('hidden');
        }
    }

    function resetFormularioVenta() {
        carrito = [];
        hiddenCliId.value = '';
        inputCliSearch.value = '';
        inputBusqueda.value = '';
        // Cerrar dropdown de clientes si estuviera abierto
        const ddCli = document.getElementById('venta-clientes-dropdown-float');
        if (ddCli) ddCli.remove();
            inputPagoEfectivo.value = '0';
            inputPagoTransferencia.value = '0';
        document.getElementById('msgSaldo').classList.add('hidden');
        document.getElementById('txtSaldo').innerText = '';

        if (typeof window.desanexarPresupuestoVenta === 'function') {
            window.desanexarPresupuestoVenta(true, true);
        }

        renderizar();
        historialTable.reload();
    }

    inputPagoEfectivo.addEventListener('input', (e) => {
        const valor = e.target.value;
        if (valor !== '' && parseFloat(valor) > 0) {
            inputPagoTransferencia.value = '';
        }
        actualizarSaldo();
    });

    inputPagoTransferencia.addEventListener('input', (e) => {
        const valor = e.target.value;
        if (valor !== '' && parseFloat(valor) > 0) {
            inputPagoEfectivo.value = '';
        }
        actualizarSaldo();
    });

    

    window.actualizarCant = (index, val) => {
        if(val < 1) return;
        carrito[index].cantidad = parseInt(val);
        renderizar();
    };

    window.eliminarItem = (index) => {
        carrito.splice(index, 1);
        renderizar();
    };

    // Callback para cuando cambia el IVA de un ítem (toggle switch)
    window.onIvaItemChange = (itemId, itemName, aplicaIvaValue) => {
        const item = carrito.find(i => 
            String(i.id) === String(itemId) || 
            String(i.temp_id) === String(itemId) || 
            i.nombre === itemName
        );
        if (item) {
            item.aplica_iva = aplicaIvaValue;
            renderizar();
        }
    };

    window.limpiarVenta = () => {
        resetFormularioVenta();
    };

    window.cerrarModalExito = () => {
        document.getElementById('modalVentaExitosa').classList.add('hidden');
    };

    document.getElementById('btnImprimirFacturaExito').onclick = () => {
        if (ultimaVentaId) {
            window.open(`<?php echo URLROOT; ?>/venta/imprimirFactura/${ultimaVentaId}`, '_blank');
        }
    };

    // Procesar Venta
    document.getElementById('btnProcesar').onclick = async function() {
        const btn = this;
        const originalContent = btn.innerHTML;

            // Validación: si ambos pagos están en 0, confirmar venta a crédito
            const pagoEfectivo = parseFloat(document.getElementById('pagoEfectivo').value || 0);
            const pagoTransferencia = parseFloat(document.getElementById('pagoTransferencia').value || 0);
            const totalPagado = pagoEfectivo + pagoTransferencia;
        
            if (totalPagado <= 0.05) {
                // Usar confirm nativo del navegador (sistema)
                const confirmarCredito = confirm('¿Va a ejecutar una venta en modo CRÉDITO?\n\nNo se ha ingresado ningún monto en Efectivo ni Transferencia.\n\n• Si presiona ACEPTAR: se procesará la venta como CRÉDITO (deuda pendiente).\n• Si presiona CANCELAR: puede ingresar los montos de pago y volver a intentar.');
            
                if (!confirmarCredito) {
                    return; // Usuario canceló, no procesar la venta
                }
            }

            // Validar que haya items en el carrito
            if (!carrito || carrito.length === 0) {
                AppUtils.showToast('No hay items en la venta. Agregue al menos un producto o servicio.', 'warning');
                return;
            }

        const payload = {
            items: carrito.map(item => ({
                ...item,
                iva_porcentaje: item.iva_porcentaje || 0,
                aplica_iva: item.aplica_iva || 0
            })),
            cliente_id: document.getElementById('clienteId').value,
            pago_efectivo: pagoEfectivo,
            pago_transferencia: pagoTransferencia,
            mecanico_id: null,
            placa: '',
            presupuesto_activo_id: presupuestoSeleccionadoIdVenta || null
        };

        try {
            btn.disabled = true;
            btn.innerHTML = '<i data-lucide="loader" class="w-5 h-5 animate-spin"></i> PROCESANDO...';
            if(window.lucide) lucide.createIcons();

            const res = await fetch('<?php echo URLROOT; ?>/facturacion/procesar', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(payload)
            });
            
                let errorData = null;
                try {
                    errorData = await res.json();
                } catch (e) {
                    // Si no es JSON válido, leer como texto
                    const text = await res.text();
                    throw new Error(text || 'Error interno del servidor (respuesta no JSON)');
                }
            
            if (!res.ok) {
                    throw new Error(errorData?.mensaje || 'Error interno del servidor');
            }

                const data = errorData;
            
            if (!data.success) throw new Error(data.mensaje);

            ultimaVentaId = data.venta_id;
            
            document.getElementById('modalVentaExitosa').classList.remove('hidden');
            if (window.lucide) lucide.createIcons();

            resetFormularioVenta();
        } catch (error) {
            AppUtils.showToast(error.message, 'error');
            console.error("Error en venta:", error);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalContent;
            if(window.lucide) lucide.createIcons();
        }
    };
});
</script>
<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script>
    /* Inicializar módulo IVA por ítem para venta de repuestos */
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof IVA_UI !== 'undefined' && typeof IVA_UI.init === 'function') {
            IVA_UI.init();
        }
    });
</script>
