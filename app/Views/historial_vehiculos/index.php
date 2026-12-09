<!-- multiservicio 3.0 -->
<?php if (!defined('URLROOT')) exit('No direct script access allowed'); ?>
<div class="container mx-auto p-4 sm:p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="p-2.5 rounded-xl bg-navy-blue text-white shadow-sm">
                    <i data-lucide="car-front" class="w-6 h-6"></i>
                </span>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-blue tracking-tight"><?php echo htmlspecialchars($data['titulo']); ?></h1>
                    <p class="text-slate-500 text-xs sm:text-sm">Expediente unificado por vehículo: órdenes de taller, facturación, presupuestos, garantías y devoluciones</p>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2.5 w-full md:w-auto justify-end">
            <button type="button" onclick="recargarVehiculos()" class="bg-white border border-slate-200 text-slate-700 px-4 py-2.5 rounded-xl flex items-center gap-2 transition-all hover:bg-slate-50 hover:border-slate-300 text-xs font-bold uppercase tracking-wider shadow-sm">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Actualizar
            </button>
        </div>
    </div>

    <!-- Stats Cards Globales -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="glass-card p-3.5 rounded-2xl border border-slate-100 border-l-4 border-l-blue-600 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Vehículos</p>
                <h2 id="stat-total-vehiculos" class="text-xl font-black text-slate-800 mt-0.5">0</h2>
            </div>
            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="car" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="glass-card p-3.5 rounded-2xl border border-slate-100 border-l-4 border-l-indigo-600 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Órdenes Taller</p>
                <h2 id="stat-total-ordenes" class="text-xl font-black text-indigo-600 mt-0.5">0</h2>
            </div>
            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i data-lucide="wrench" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="glass-card p-3.5 rounded-2xl border border-slate-100 border-l-4 border-l-purple-600 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Facturas</p>
                <h2 id="stat-total-facturas" class="text-xl font-black text-purple-600 mt-0.5">0</h2>
            </div>
            <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <i data-lucide="receipt" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="glass-card p-3.5 rounded-2xl border border-slate-100 border-l-4 border-l-cyan-600 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Presupuestos</p>
                <h2 id="stat-total-presupuestos" class="text-xl font-black text-cyan-600 mt-0.5">0</h2>
            </div>
            <div class="w-9 h-9 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                <i data-lucide="file-text" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="glass-card p-3.5 rounded-2xl border border-slate-100 border-l-4 border-l-rose-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Gar. / Dev.</p>
                <h2 id="stat-total-garantias" class="text-xl font-black text-rose-600 mt-0.5">0</h2>
            </div>
            <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="glass-card p-3.5 rounded-2xl border border-slate-100 border-l-4 border-l-emerald-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Total Facturado</p>
                <h2 id="stat-total-facturado" class="text-lg font-black text-emerald-600 mt-0.5">$0.00</h2>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="dollar-sign" class="w-4 h-4"></i>
            </div>
        </div>
    </div>

    <!-- Filtros y Búsqueda -->
    <div class="glass-card p-4 rounded-2xl shadow-sm border border-slate-100">
        <form id="vehiculos-filters" onsubmit="event.preventDefault(); cargarVehiculos(1);" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-3">
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Buscar Vehículo o Propietario</label>
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                    <input type="text" name="search" id="filter-search" autocomplete="off"
                        placeholder="Escribe placa, marca, modelo, propietario, cédula o teléfono..." 
                        class="w-full pl-10 pr-4 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-blue/20 focus:border-navy-blue transition">
                    <div id="vehiculos-search-results" class="absolute w-full mt-1.5 max-h-72 overflow-y-auto hidden border border-slate-200 rounded-2xl shadow-2xl bg-white z-[100] divide-y divide-slate-100"></div>
                </div>
            </div>
            <div class="lg:col-span-3">
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Filtrar por Actividad</label>
                <select name="tipo_filtro" id="filter-tipo" onchange="cargarVehiculos(1)" class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-sm font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-blue/20 focus:border-navy-blue transition">
                    <option value="">Todos los vehículos con historial</option>
                    <option value="con_ordenes">Con Órdenes de Servicio</option>
                    <option value="con_facturas">Con Facturas Emitidas</option>
                    <option value="con_presupuestos">Con Presupuestos</option>
                    <option value="con_garantias">Con Garantías Aplicadas</option>
                    <option value="con_devoluciones">Con Devoluciones</option>
                    <option value="con_saldo">Con Saldo Pendiente ($)</option>
                </select>
            </div>
            <div class="lg:col-span-3 flex items-center gap-2">
                <button type="submit" class="flex-1 bg-navy-blue text-white px-4 py-3 rounded-xl font-bold text-xs uppercase tracking-wider hover:opacity-95 transition flex items-center justify-center gap-2 shadow-sm">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i> Filtrar
                </button>
                <button type="button" onclick="limpiarFiltrosVehiculos()" class="bg-white border border-slate-200 text-slate-600 px-4 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider hover:bg-slate-50 transition flex items-center justify-center gap-1.5" title="Limpiar filtros">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Limpiar
                </button>
            </div>
        </form>
    </div>

    <!-- Tabla Elegante de Vehículos -->
    <div class="glass-card rounded-2xl overflow-hidden shadow-lg border border-slate-200/80 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-slate-200 text-[11px] font-black uppercase tracking-widest">
                        <th class="px-5 py-4">Placa</th>
                        <th class="px-5 py-4">Vehículo / Últ. Km</th>
                        <th class="px-5 py-4">Propietario</th>
                        <th class="px-3 py-4 text-center">Taller</th>
                        <th class="px-3 py-4 text-center">Facturas</th>
                        <th class="px-3 py-4 text-center">Presup.</th>
                        <th class="px-3 py-4 text-center">Gar / Dev</th>
                        <th class="px-4 py-4 text-right">Facturado / Saldo</th>
                        <th class="px-4 py-4 text-center">Última Actividad</th>
                        <th class="px-5 py-4 text-right">Expediente</th>
                    </tr>
                </thead>
                <tbody id="vehiculos-body" class="divide-y divide-slate-100 text-sm">
                    <tr>
                        <td colspan="10" class="px-6 py-16 text-center text-slate-400">
                            <div class="flex flex-col items-center gap-2">
                                <div class="w-8 h-8 border-4 border-slate-200 border-t-navy-blue rounded-full animate-spin"></div>
                                <p class="text-xs font-bold uppercase tracking-widest">Cargando flota y expedientes...</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div id="vehiculos-pagination" class="px-5 py-3.5 bg-slate-50/70 flex flex-col sm:flex-row justify-between items-center gap-3 border-t border-slate-100 hidden">
            <p id="vehiculos-info" class="text-xs text-slate-500 font-semibold" style="padding: 5px;"></p>
            <div id="vehiculos-pagination-controls" class="flex items-center gap-1"></div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     PANEL LATERAL EXPEDIENTE DEL VEHÍCULO (Slide-out desde la derecha)
     ═══════════════════════════════════════════════════════════════ -->
<div id="detalleVehiculoOverlay" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden opacity-0 transition-opacity duration-300"></div>
<aside id="detalleVehiculoPanel" class="fixed top-0 right-0 h-full w-full max-w-4xl bg-slate-50 shadow-2xl z-50 transform translate-x-full transition-transform duration-300 ease-out flex flex-col border-l border-slate-200">
    <!-- Header Fijo del Panel -->
    <div class="px-5 py-4 bg-slate-900 text-white flex justify-between items-center sticky top-0 z-20 shadow-md">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="px-3 py-1.5 bg-amber-400 text-slate-950 rounded-lg border-2 border-slate-800 shadow-inner flex flex-col items-center justify-center shrink-0">
                <span class="text-[8px] font-black uppercase tracking-widest leading-none opacity-75">PLACA</span>
                <span id="detalle-placa" class="text-base sm:text-lg font-black font-mono tracking-wider leading-tight">---</span>
            </div>
            <div class="min-w-0">
                <h2 id="detalle-vehiculo-info" class="text-base sm:text-lg font-bold text-white truncate">Cargando vehículo...</h2>
                <p id="detalle-propietario-header" class="text-xs text-slate-300 truncate flex items-center gap-1.5 mt-0.5">
                    <i data-lucide="user" class="w-3 h-3 text-amber-400"></i> <span>---</span>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="exportarHistorialVehiculo()" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold rounded-xl transition flex items-center gap-1.5 border border-slate-700" title="Exportar expediente a CSV">
                <i data-lucide="download" class="w-3.5 h-3.5"></i> <span class="hidden sm:inline">CSV</span>
            </button>
            <a id="btnDescargarQrHistorial"
                href="#"
                download="QR_VEHICULO.png"
                class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors">
                <i data-lucide="download" class="w-3.5 h-3.5"></i> Descargar QR
            </a>
            <button type="button" id="btnCloseDetalleVehiculo" class="p-2 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white transition" title="Cerrar (ESC)">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
    </div>
    
    <!-- Cuerpo Scrolleable del Expediente -->
    <div id="panel-scroll-body" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-5">
        <!-- Ficha Técnica y Propietario -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="id-card" class="w-4 h-4 text-navy-blue"></i> Ficha del Vehículo y Propietario
                </h3>
                <span id="info-ultima-visita" class="text-[11px] font-semibold text-slate-400"></span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div class="bg-slate-50 p-2.5 rounded-xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Marca / Modelo</p>
                    <p id="info-marca-modelo" class="font-bold text-slate-800 mt-0.5">---</p>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Año / Color</p>
                    <p id="info-anio-color" class="font-bold text-slate-800 mt-0.5">---</p>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Últ. Kilometraje</p>
                    <p id="info-ultimo-km" class="font-bold text-indigo-700 font-mono mt-0.5">---</p>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Cédula / ID Cliente</p>
                    <p id="info-cliente-id" class="font-bold text-slate-800 font-mono mt-0.5">---</p>
                </div>
                <div class="col-span-2 bg-slate-50 p-2.5 rounded-xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Propietario y Contacto</p>
                    <p id="info-propietario" class="font-bold text-slate-800 mt-0.5">---</p>
                    <p id="info-contacto" class="text-[11px] text-slate-500 mt-0.5">---</p>
                </div>
                <div class="col-span-2 bg-slate-50 p-2.5 rounded-xl">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Dirección Registrada</p>
                    <p id="info-direccion" class="font-semibold text-slate-700 mt-0.5">---</p>
                </div>
            </div>

            <!-- Barra Financiera del Vehículo -->
            <div class="grid grid-cols-3 gap-3 mt-4 pt-3 border-t border-slate-100">
                <div class="text-center sm:text-left">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Total Invertido</p>
                    <p id="fin-total-invertido" class="text-base sm:text-lg font-black text-slate-800">$0.00</p>
                </div>
                <div class="text-center sm:text-left">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Total Pagado</p>
                    <p id="fin-total-pagado" class="text-base sm:text-lg font-black text-emerald-600">$0.00</p>
                </div>
                <div class="text-center sm:text-left">
                    <p class="text-[10px] font-black text-slate-400 uppercase">Saldo Pendiente</p>
                    <p id="fin-saldo-pendiente" class="text-base sm:text-lg font-black text-amber-600">$0.00</p>
                </div>
            </div>
        </div>

        <!-- Tabs de Navegación / Filtro del Timeline -->
        <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap gap-1.5" id="timeline-tabs">
            <button type="button" data-tab="TODOS" onclick="filtrarTimelineTab('TODOS')" class="tab-btn active flex-1 min-w-[90px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 bg-navy-blue text-white">
                <span>Todo</span>
                <span id="badge-tab-todos" class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/20">0</span>
            </button>
            <button type="button" data-tab="ORDEN_SERVICIO" onclick="filtrarTimelineTab('ORDEN_SERVICIO')" class="tab-btn flex-1 min-w-[90px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 text-slate-600 hover:bg-slate-100">
                <i data-lucide="wrench" class="w-3.5 h-3.5 text-blue-600"></i>
                <span>Órdenes</span>
                <span id="resumen-ordenes" class="px-1.5 py-0.2 rounded-full text-[10px] bg-blue-100 text-blue-700">0</span>
            </button>
            <button type="button" data-tab="FACTURA" onclick="filtrarTimelineTab('FACTURA')" class="tab-btn flex-1 min-w-[90px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 text-slate-600 hover:bg-slate-100">
                <i data-lucide="receipt" class="w-3.5 h-3.5 text-purple-600"></i>
                <span>Facturas</span>
                <span id="resumen-facturas" class="px-1.5 py-0.2 rounded-full text-[10px] bg-purple-100 text-purple-700">0</span>
            </button>
            <button type="button" data-tab="PRESUPUESTO" onclick="filtrarTimelineTab('PRESUPUESTO')" class="tab-btn flex-1 min-w-[90px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 text-slate-600 hover:bg-slate-100">
                <i data-lucide="file-text" class="w-3.5 h-3.5 text-cyan-600"></i>
                <span>Presup.</span>
                <span id="resumen-presupuestos" class="px-1.5 py-0.2 rounded-full text-[10px] bg-cyan-100 text-cyan-700">0</span>
            </button>
            <button type="button" data-tab="POSTVENTA" onclick="filtrarTimelineTab('POSTVENTA')" class="tab-btn flex-1 min-w-[90px] px-3 py-2 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 text-slate-600 hover:bg-slate-100">
                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-rose-600"></i>
                <span>Gar/Dev</span>
                <span id="resumen-garantias-dev" class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-100 text-rose-700">0</span>
            </button>
        </div>

        <!-- Timeline Cronológico Detallado -->
        <div>
            <div class="flex justify-between items-center mb-3">
                <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4 text-navy-blue"></i> Seguimiento Cronológico Completo
                </h3>
                <button type="button" onclick="toggleTodosDetallesTimeline()" id="btn-expandir-todo" class="text-[11px] font-bold text-navy-blue hover:underline">
                    Expandir / Contraer detalles
                </button>
            </div>
            <div id="timeline-container" class="space-y-3.5"></div>
        </div>
    </div>
</aside>

<script>
    /* ==================== ESTADO GLOBAL ==================== */
    let vehiculosPage = 1;
    let vehiculosLimit = 20;
    let vehiculosTotalPages = 1;
    let vehiculoSeleccionado = null;
    let tabTimelineActiva = 'TODOS';
    let searchTimeoutVehiculos = null;
    let lastSearchResultsVehiculos = [];

    /* ==================== HELPERS DE FORMATO Y ESTILO ==================== */
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatMoney(val) {
        const num = parseFloat(val || 0);
        return '$' + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function formatFecha(fecha) {
        if (!fecha) return '—';
        try {
            const d = new Date(fecha.replace(' ', 'T'));
            if (isNaN(d.getTime())) return fecha;
            return d.toLocaleString('es-VE', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        } catch {
            return fecha;
        }
    }

    function formatFechaCorta(fecha) {
        if (!fecha) return '—';
        try {
            const d = new Date(fecha.replace(' ', 'T'));
            if (isNaN(d.getTime())) return fecha;
            return d.toLocaleDateString('es-VE', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        } catch {
            return fecha;
        }
    }

    function getBadgeEstado(tipo, estado) {
        const map = {
            'ORDEN_SERVICIO': {
                'RECIBIDO':       'bg-slate-100 text-slate-700 border-slate-200',
                'DIAGNOSTICANDO': 'bg-amber-100 text-amber-800 border-amber-200',
                'EN_REPARACION':  'bg-blue-100 text-blue-800 border-blue-200',
                'LISTO':          'bg-indigo-100 text-indigo-800 border-indigo-200',
                'ENTREGADO':      'bg-emerald-100 text-emerald-800 border-emerald-200',
                'CANCELADO':      'bg-red-100 text-red-700 border-red-200'
            },
            'FACTURA': {
                'COMPLETADO': 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'CREDITO':    'bg-amber-100 text-amber-800 border-amber-200',
                'PENDIENTE':  'bg-orange-100 text-orange-800 border-orange-200',
                'ANULADO':    'bg-red-100 text-red-700 border-red-200'
            },
            'PRESUPUESTO': {
                'BORRADOR':   'bg-slate-100 text-slate-700 border-slate-200',
                'ENVIADO':    'bg-blue-100 text-blue-800 border-blue-200',
                'ACTIVO':     'bg-cyan-100 text-cyan-800 border-cyan-200',
                'EN_PROCESO': 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'ACEPTADO':   'bg-emerald-100 text-emerald-800 border-emerald-200',
                'CONVERTIDO': 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'RECHAZADO':  'bg-red-100 text-red-700 border-red-200',
                'EXPIRADO':   'bg-amber-100 text-amber-800 border-amber-200',
                'ANEXADO':    'bg-purple-100 text-purple-800 border-purple-200'
            },
            'GARANTIA': {
                'SERVICIO': 'bg-teal-100 text-teal-800 border-teal-200',
                'REPUESTO': 'bg-cyan-100 text-cyan-800 border-cyan-200',
                'MIXTO':    'bg-indigo-100 text-indigo-800 border-indigo-200'
            },
            'DEVOLUCION': {
                'STOCK':  'bg-rose-100 text-rose-800 border-rose-200',
                'DANADO': 'bg-red-100 text-red-800 border-red-200'
            }
        };
        return map[tipo]?.[estado] || 'bg-slate-100 text-slate-700 border-slate-200';
    }

    function getMetaTipo(tipo) {
        const meta = {
            'ORDEN_SERVICIO': { label: 'Orden Taller', icon: 'wrench',       badge: 'bg-blue-50 text-blue-700 border-blue-200',     dot: 'bg-blue-600',   border: 'border-l-blue-600' },
            'FACTURA':        { label: 'Factura',      icon: 'receipt',      badge: 'bg-purple-50 text-purple-700 border-purple-200', dot: 'bg-purple-600', border: 'border-l-purple-600' },
            'PRESUPUESTO':    { label: 'Presupuesto',  icon: 'file-text',    badge: 'bg-cyan-50 text-cyan-700 border-cyan-200',     dot: 'bg-cyan-600',   border: 'border-l-cyan-600' },
            'GARANTIA':       { label: 'Garantía',     icon: 'shield-check', badge: 'bg-teal-50 text-teal-700 border-teal-200',     dot: 'bg-teal-600',   border: 'border-l-teal-600' },
            'DEVOLUCION':     { label: 'Devolución',   icon: 'undo-2',       badge: 'bg-rose-50 text-rose-700 border-rose-200',     dot: 'bg-rose-600',   border: 'border-l-rose-600' }
        };
        return meta[tipo] || { label: tipo, icon: 'activity', badge: 'bg-slate-100 text-slate-700 border-slate-200', dot: 'bg-slate-500', border: 'border-l-slate-500' };
    }

    /* ==================== CARGA DE TABLA PRINCIPAL ==================== */
    async function cargarVehiculos(page = 1) {
        vehiculosPage = page;
        const tbody = document.getElementById('vehiculos-body');

        const filters = {
            limit: vehiculosLimit,
            page: vehiculosPage,
            search: document.getElementById('filter-search')?.value?.trim() || null,
            tipo_filtro: document.getElementById('filter-tipo')?.value || null
        };

        try {
            const headers = { 'Content-Type': 'application/json' };
            if (typeof CSRF_TOKEN !== 'undefined' && CSRF_TOKEN) {
                headers['X-CSRF-TOKEN'] = CSRF_TOKEN;
            }

            const res = await fetch(`${URLROOT}/historial_vehiculos/listar`, {
                method: 'POST',
                headers,
                body: JSON.stringify(filters)
            });
            const result = await res.json();

            if (result.stats) {
                actualizarStats(result.stats);
            }

            if (!result.success || !Array.isArray(result.data) || result.data.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="10" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <i data-lucide="car-front" class="w-10 h-10 opacity-40"></i>
                                <p class="text-xs font-black uppercase tracking-widest">No se encontraron vehículos con registros</p>
                                <p class="text-xs text-slate-400">Prueba ajustando los filtros o registra una orden/factura asociada a una placa.</p>
                            </div>
                        </td>
                    </tr>`;
                document.getElementById('vehiculos-pagination').classList.add('hidden');
                if (window.lucide) lucide.createIcons();
                return;
            }

            tbody.innerHTML = result.data.map(v => {
                const vehiculoNombre = `${v.marca || ''} ${v.modelo || ''}`.trim() || 'Vehículo sin especificar';
                const anioColor = [v.anio, v.color].filter(Boolean).join(' · ');
                const garDev = (parseInt(v.total_garantias || 0) + parseInt(v.total_devoluciones || 0));
                const saldo = parseFloat(v.saldo_pendiente || 0);

                return `
                    <tr class="hover:bg-blue-50/40 transition-colors cursor-pointer group" onclick="verDetalleVehiculo('${escapeHtml(v.placa)}')">
                        <td class="px-5 py-3.5 whitespace-nowrap">
                        
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-amber-300/90 text-slate-950 border border-slate-800/30 font-mono font-black text-xs tracking-wider shadow-2xs">
                                ${escapeHtml(v.placa)}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-slate-800 text-sm group-hover:text-navy-blue transition-colors">${escapeHtml(vehiculoNombre)}</div>
                            <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                                ${anioColor ? `<span>${escapeHtml(anioColor)}</span>` : ''}
                                ${v.ultimo_km ? `<span class="px-1.5 py-0.2 bg-slate-100 text-slate-600 rounded font-mono font-semibold">${escapeHtml(v.ultimo_km)} km</span>` : ''}
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-slate-700 text-xs sm:text-sm">${escapeHtml(v.cliente_nombre || 'Sin cliente')}</div>
                            <div class="text-[11px] text-slate-400 font-mono">${escapeHtml(v.cliente_id || 'S/I')}${v.cliente_telefono ? ' · ' + escapeHtml(v.cliente_telefono) : ''}</div>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="inline-flex items-center justify-center min-w-[26px] px-2 py-0.5 rounded-full text-xs font-black ${v.total_ordenes > 0 ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-400'}">
                                ${v.total_ordenes || 0}
                            </span>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="inline-flex items-center justify-center min-w-[26px] px-2 py-0.5 rounded-full text-xs font-black ${v.total_facturas > 0 ? 'bg-purple-100 text-purple-700' : 'bg-slate-100 text-slate-400'}">
                                ${v.total_facturas || 0}
                            </span>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="inline-flex items-center justify-center min-w-[26px] px-2 py-0.5 rounded-full text-xs font-black ${v.total_presupuestos > 0 ? 'bg-cyan-100 text-cyan-700' : 'bg-slate-100 text-slate-400'}">
                                ${v.total_presupuestos || 0}
                            </span>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="inline-flex items-center justify-center min-w-[26px] px-2 py-0.5 rounded-full text-xs font-black ${garDev > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-400'}">
                                ${garDev}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="font-black text-slate-800 text-xs sm:text-sm">${formatMoney(v.total_facturado)}</div>
                            ${saldo > 0
                                ? `<span class="inline-block text-[10px] font-black text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded mt-0.5">Debe ${formatMoney(saldo)}</span>`
                                : `<span class="text-[10px] text-emerald-600 font-semibold">Solvente</span>`
                            }
                        </td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <div class="text-xs font-bold text-slate-700">${formatFechaCorta(v.ultima_actividad)}</div>
                            ${v.ultima_orden_estado ? `<span class="text-[10px] font-bold text-slate-400">${escapeHtml(v.ultima_orden_estado)}</span>` : ''}
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <button type="button" onclick="event.stopPropagation(); verDetalleVehiculo('${escapeHtml(v.placa)}')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-navy-blue/10 hover:bg-navy-blue text-navy-blue hover:text-white rounded-xl text-xs font-bold transition-all">
                                <i data-lucide="folder-open" class="w-3.5 h-3.5"></i> Ver Historial
                            </button>
                        </td>
                    </tr>`;
            }).join('');

            const total = parseInt(result.total || 0);
            vehiculosTotalPages = Math.max(1, Math.ceil(total / vehiculosLimit));
            const start = (vehiculosPage - 1) * vehiculosLimit + 1;
            const end = Math.min(vehiculosPage * vehiculosLimit, total);

            document.getElementById('vehiculos-info').textContent = `Mostrando ${start} – ${end} de ${total} vehículos · Página ${vehiculosPage} de ${vehiculosTotalPages}`;
            renderVehiculosPagination(vehiculosPage, vehiculosTotalPages);
            document.getElementById('vehiculos-pagination').classList.remove('hidden');

            if (window.lucide) lucide.createIcons();
        } catch (e) {
            console.error(e);
            tbody.innerHTML = '<tr><td colspan="10" class="px-6 py-16 text-center text-rose-500 uppercase text-xs font-bold tracking-widest">Error al cargar los datos del servidor</td></tr>';
            document.getElementById('vehiculos-pagination').classList.add('hidden');
        }
    }

    function actualizarStats(stats) {
        document.getElementById('stat-total-vehiculos').textContent = stats.total_vehiculos ?? 0;
        document.getElementById('stat-total-ordenes').textContent = stats.total_ordenes ?? 0;
        document.getElementById('stat-total-facturas').textContent = stats.total_facturas ?? 0;
        document.getElementById('stat-total-presupuestos').textContent = stats.total_presupuestos ?? 0;
        document.getElementById('stat-total-garantias').textContent = stats.total_garantias ?? 0;
        document.getElementById('stat-total-facturado').textContent = formatMoney(stats.total_facturado ?? 0);
    }

    function renderVehiculosPagination(page, totalPages) {
        const ctrl = document.getElementById('vehiculos-pagination-controls');
        if (totalPages <= 1) { ctrl.innerHTML = ''; return; }
        let html = `<button type="button" onclick="cargarVehiculos(${Math.max(1, page - 1)})" class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white hover:bg-slate-100 ${page === 1 ? 'opacity-40 cursor-not-allowed' : ''}" ${page === 1 ? 'disabled' : ''}><i data-lucide="chevron-left" class="w-3.5 h-3.5"></i></button>`;
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= page - 1 && i <= page + 1)) {
                html += `<button type="button" onclick="cargarVehiculos(${i})" class="px-3 py-1.5 rounded-lg text-xs font-bold border ${i === page ? 'bg-navy-blue text-white border-navy-blue' : 'bg-white border-slate-200 hover:bg-slate-100'}">${i}</button>`;
            } else if (i === page - 2 || i === page + 2) {
                html += `<span class="px-1.5 text-slate-400 text-xs">...</span>`;
            }
        }
        html += `<button type="button" onclick="cargarVehiculos(${Math.min(totalPages, page + 1)})" class="px-2.5 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white hover:bg-slate-100 ${page === totalPages ? 'opacity-40 cursor-not-allowed' : ''}" ${page === totalPages ? 'disabled' : ''}><i data-lucide="chevron-right" class="w-3.5 h-3.5"></i></button>`;
        ctrl.innerHTML = html;
        if (window.lucide) lucide.createIcons();
    }

    function limpiarFiltrosVehiculos() {
        document.getElementById('filter-search').value = '';
        document.getElementById('filter-tipo').value = '';
        const dd = document.getElementById('vehiculos-search-results');
        if (dd) dd.classList.add('hidden');
        cargarVehiculos(1);
    }

    function recargarVehiculos() {
        cargarVehiculos(vehiculosPage);
    }

    /* ==================== AUTOCOMPLETADO ==================== */
    document.getElementById('filter-search')?.addEventListener('input', function(e) {
        clearTimeout(searchTimeoutVehiculos);
        const term = e.target.value.trim();
        const dd = document.getElementById('vehiculos-search-results');

        if (term.length < 2) {
            if (dd) dd.classList.add('hidden');
            return;
        }

        searchTimeoutVehiculos = setTimeout(async () => {
            try {
                const res = await fetch(`${URLROOT}/historial_vehiculos/buscar?q=${encodeURIComponent(term)}&limit=15`);
                const data = await res.json();

                if (!data.success || !data.data || !data.data.length) {
                    if (dd) {
                        dd.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron vehículos</div>';
                        dd.classList.remove('hidden');
                    }
                    return;
                }

                lastSearchResultsVehiculos = data.data;
                if (dd) {
                    dd.innerHTML = data.data.map((v, idx) => {
                        const vehiculoNombre = `${v.marca || ''} ${v.modelo || ''}`.trim() || 'Sin marca/modelo';
                        const totalTrabajos = (parseInt(v.total_ordenes || 0) + parseInt(v.total_facturas || 0) + parseInt(v.total_presupuestos || 0));
                        return `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer transition-colors flex items-center justify-between gap-3" onclick="seleccionarVehiculoBusqueda(${idx})">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-amber-300 text-slate-950 font-mono font-black text-xs">${escapeHtml(v.placa)}</span>
                                        <span class="font-bold text-xs text-slate-800 truncate">${escapeHtml(vehiculoNombre)}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1 truncate">${escapeHtml(v.cliente_nombre || 'Sin propietario')} · ${escapeHtml(v.cliente_id || 'S/I')}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-blue-50 text-blue-700 shrink-0">${totalTrabajos} reg.</span>
                            </div>`;
                    }).join('');
                    dd.classList.remove('hidden');
                }
            } catch (err) {
                console.error(err);
            }
        }, 250);
    });

    window.seleccionarVehiculoBusqueda = (index) => {
        const v = lastSearchResultsVehiculos[index];
        if (!v) return;
        const dd = document.getElementById('vehiculos-search-results');
        if (dd) dd.classList.add('hidden');
        document.getElementById('filter-search').value = v.placa;
        cargarVehiculos(1);
        verDetalleVehiculo(v.placa);
    };

    document.addEventListener('click', (e) => {
        const dd = document.getElementById('vehiculos-search-results');
        const input = document.getElementById('filter-search');
        if (dd && input && !input.contains(e.target) && !dd.contains(e.target)) {
            dd.classList.add('hidden');
        }
    });

    /* ==================== PANEL LATERAL (SLIDE-OUT) ==================== */
    async function verDetalleVehiculo(placa) {
        if (!placa) return;

        abrirPanelVisual();
        document.getElementById('detalle-placa').textContent = placa;
        document.getElementById('detalle-vehiculo-info').textContent = 'Cargando expediente completo...';
        document.getElementById('timeline-container').innerHTML = `
            <div class="bg-white rounded-2xl p-10 text-center border border-slate-200/80">
                <div class="w-8 h-8 border-4 border-slate-200 border-t-navy-blue rounded-full animate-spin mx-auto mb-3"></div>
                <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Consolidando órdenes, facturas y garantías...</p>
            </div>`;

        try {
            const url = `${URLROOT}/historial_vehiculos/obtener/${encodeURIComponent(placa)}`;
            const res = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const rawText = await res.text();
            let data;
            try {
                data = JSON.parse(rawText);
            } catch (parseErr) {
                console.error('Respuesta no-JSON desde obtener:', {
                    status: res.status,
                    url,
                    preview: rawText.slice(0, 500)
                });
                document.getElementById('detalle-vehiculo-info').textContent = `Error de respuesta (${res.status})`;
                document.getElementById('timeline-container').innerHTML = `
                    <div class="bg-rose-50 border border-rose-200 rounded-2xl p-5 text-xs text-rose-800 space-y-2">
                        <p class="font-black uppercase">El servidor no devolvió JSON válido (HTTP ${res.status})</p>
                        <p>Revisa la consola o la pestaña Red para ver el error exacto de PHP/HTML.</p>
                        <pre class="bg-white p-3 rounded-xl border border-rose-100 overflow-x-auto text-[11px] text-slate-700">${escapeHtml(rawText.slice(0, 600))}</pre>
                    </div>`;
                if (typeof AppUtils !== 'undefined') AppUtils.showToast('Error al interpretar respuesta del servidor', 'error');
                return;
            }

            if (!res.ok || !data.success || !data.data) {
                if (typeof AppUtils !== 'undefined') AppUtils.showToast(data.mensaje || 'No se pudo cargar el historial', 'error');
                cerrarPanelDetalleVehiculo();
                return;
            }

            const h = data.data;
            vehiculoSeleccionado = h;
            tabTimelineActiva = 'TODOS';

            // Configurar botón QR del historial
            const btnQr = document.getElementById('btnDescargarQrHistorial');
            if (btnQr && h.vehiculo && h.vehiculo.placa) {
                const placaLimpia = String(h.vehiculo.placa).trim().toUpperCase();
                btnQr.href = `${URLROOT}/consultas/generateVehicleQr/${encodeURIComponent(placaLimpia)}`;
                btnQr.setAttribute('download', `QR_${placaLimpia}.png`);
                btnQr.classList.remove('hidden');
            }

            const v = h.vehiculo;
            const fin = h.resumen_financiero || {};
            const vehiculoNombre = `${v.marca || ''} ${v.modelo || ''}`.trim() || 'Vehículo sin marca/modelo';

            document.getElementById('detalle-placa').textContent = v.placa;
            document.getElementById('detalle-vehiculo-info').textContent = vehiculoNombre;
            document.querySelector('#detalle-propietario-header span').textContent = `${v.cliente_nombre || 'Sin propietario'} (${v.cliente_id || 'S/I'})`;

            document.getElementById('info-marca-modelo').textContent = vehiculoNombre;
            document.getElementById('info-anio-color').textContent = `${v.anio || '—'} / ${v.color || '—'}`;
            document.getElementById('info-ultimo-km').textContent = fin.ultimo_km ? `${fin.ultimo_km} km` : 'No registrado';
            document.getElementById('info-cliente-id').textContent = v.cliente_id || '—';
            document.getElementById('info-propietario').textContent = v.cliente_nombre || 'Sin cliente asignado';
            document.getElementById('info-contacto').textContent = [v.cliente_telefono, v.cliente_email].filter(Boolean).join(' · ') || 'Sin teléfono ni correo';
            document.getElementById('info-direccion').textContent = v.cliente_direccion || 'Sin dirección registrada';
            document.getElementById('info-ultima-visita').textContent = fin.ultima_visita ? `Último movimiento: ${formatFecha(fin.ultima_visita)}` : '';

            document.getElementById('fin-total-invertido').textContent = formatMoney(fin.total_invertido);
            document.getElementById('fin-total-pagado').textContent = formatMoney(fin.total_pagado);
            document.getElementById('fin-saldo-pendiente').textContent = formatMoney(fin.saldo_pendiente);

            const totalGarDev = (h.garantias?.length || 0) + (h.devoluciones?.length || 0);
            document.getElementById('badge-tab-todos').textContent = (h.timeline || []).length;
            document.getElementById('resumen-ordenes').textContent = h.ordenes_servicio?.length || 0;
            document.getElementById('resumen-facturas').textContent = h.facturas?.length || 0;
            document.getElementById('resumen-presupuestos').textContent = h.presupuestos?.length || 0;
            document.getElementById('resumen-garantias-dev').textContent = totalGarDev;

            actualizarEstiloTabs('TODOS');
            renderTimeline(h.timeline || []);

        } catch (err) {
            console.error(err);
            if (typeof AppUtils !== 'undefined') AppUtils.showToast('Error de conexión al cargar expediente', 'error');
            cerrarPanelDetalleVehiculo();
        }
    }

    function abrirPanelVisual() {
        const overlay = document.getElementById('detalleVehiculoOverlay');
        const panel = document.getElementById('detalleVehiculoPanel');
        overlay.classList.remove('hidden');
        requestAnimationFrame(() => {
            overlay.classList.remove('opacity-0');
            panel.classList.remove('translate-x-full');
        });
        document.body.style.overflow = 'hidden';
    }

    function cerrarPanelDetalleVehiculo() {
        const overlay = document.getElementById('detalleVehiculoOverlay');
        const panel = document.getElementById('detalleVehiculoPanel');
        panel.classList.add('translate-x-full');
        overlay.classList.add('opacity-0');
        setTimeout(() => {
            overlay.classList.add('hidden');
        }, 300);
        document.body.style.overflow = '';
        vehiculoSeleccionado = null;
    }

    function filtrarTimelineTab(tab) {
        if (!vehiculoSeleccionado) return;
        tabTimelineActiva = tab;
        actualizarEstiloTabs(tab);

        const all = vehiculoSeleccionado.timeline || [];
        let filtered = all;
        if (tab === 'POSTVENTA') {
            filtered = all.filter(item => item.tipo === 'GARANTIA' || item.tipo === 'DEVOLUCION');
        } else if (tab !== 'TODOS') {
            filtered = all.filter(item => item.tipo === tab);
        }
        renderTimeline(filtered);
    }

    function actualizarEstiloTabs(activeTab) {
        document.querySelectorAll('#timeline-tabs .tab-btn').forEach(btn => {
            const isActive = btn.dataset.tab === activeTab;
            if (isActive) {
                btn.classList.add('bg-navy-blue', 'text-white');
                btn.classList.remove('text-slate-600', 'hover:bg-slate-100');
            } else {
                btn.classList.remove('bg-navy-blue', 'text-white');
                btn.classList.add('text-slate-600', 'hover:bg-slate-100');
            }
        });
    }

    function renderBloqueDetalleItem(item) {
        const d = item.datos_completos || {};

        if (item.tipo === 'ORDEN_SERVICIO') {
            const fac = d.factura_asociada || null;
            const serviciosHtml = Array.isArray(d.servicios) && d.servicios.length
                ? `<div class="mt-2">
                    <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Trabajos / Servicios Solicitados</p>
                    <ul class="space-y-1">
                        ${d.servicios.map(s => `
                            <li class="flex items-center justify-between text-xs bg-slate-50 px-2.5 py-1.5 rounded-lg">
                                <span class="text-slate-700 font-medium">${escapeHtml(s.descripcion)}</span>
                            </li>`).join('')}
                    </ul>
                   </div>`
                : '';

            const facturaBloqueHtml = fac ? `
                <div class="mt-3 pt-3 border-t border-slate-200/80 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[10px] font-black text-purple-700 uppercase tracking-wider">
                            Datos de Facturación · ${escapeHtml(fac.id_formateado || ('FAC-' + String(fac.id).padStart(4, '0')))} (${escapeHtml(fac.status || 'COMPLETADO')})
                        </span>
                        ${fac.vendedor_nombre ? `<span class="text-[11px] text-slate-500">Responsable: <strong>${escapeHtml(fac.vendedor_nombre)}</strong></span>` : ''}
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs bg-purple-50/40 p-2.5 rounded-xl border border-purple-100">
                        <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Subtotal</span><strong>${formatMoney(fac.subtotal)}</strong></div>
                        <div><span class="text-[10px] text-slate-400 uppercase font-bold block">IVA</span><strong>${formatMoney(fac.iva_monto)}</strong></div>
                        <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Efectivo / Transf.</span><strong>${formatMoney(fac.pago_efectivo)} / ${formatMoney(fac.pago_transferencia)}</strong></div>
                        <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Saldo Pend.</span><strong class="${parseFloat(fac.saldo_pendiente) > 0 ? 'text-amber-600' : 'text-emerald-600'}">${formatMoney(fac.saldo_pendiente)}</strong></div>
                    </div>
                    ${Array.isArray(fac.detalles) && fac.detalles.length ? `
                        <div class="overflow-x-auto border border-slate-100 rounded-xl">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 text-[10px] font-black text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-2.5 py-1.5">Descripción</th>
                                        <th class="px-2 py-1.5 text-center">Tipo</th>
                                        <th class="px-2 py-1.5 text-center">Cant.</th>
                                        <th class="px-2.5 py-1.5 text-right">Precio</th>
                                        <th class="px-2.5 py-1.5 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    ${fac.detalles.map(det => `
                                        <tr>
                                            <td class="px-2.5 py-1.5 font-medium text-slate-700">
                                                ${escapeHtml(det.descripcion)}
                                                ${det.mecanico_item_nombre ? `<span class="block text-[10px] text-blue-600">Téc: ${escapeHtml(det.mecanico_item_nombre)}</span>` : ''}
                                            </td>
                                            <td class="px-2 py-1.5 text-center text-[10px] font-bold text-slate-500">${escapeHtml(det.condicion_item || 'PROD')}</td>
                                            <td class="px-2 py-1.5 text-center font-mono">${det.cantidad}</td>
                                            <td class="px-2.5 py-1.5 text-right font-mono">${formatMoney(det.precio_unitario)}</td>
                                            <td class="px-2.5 py-1.5 text-right font-bold font-mono">${formatMoney(det.cantidad * det.precio_unitario)}</td>
                                        </tr>`).join('')}
                                </tbody>
                            </table>
                        </div>` : ''}
                </div>` : '';

            // El subtítulo de la tarjeta principal ya muestra: Km, Combustible, Diagnóstico Entrada y "Facturada en..."
            // En el detalle mostramos solo info adicional: fechas de entrega, diagnóstico salida y observaciones (si difiere)
            const diagSalida = d.diagnostico_salida || '';
            const obs = d.observaciones || '';
            const mostrarObs = obs && obs !== diagSalida;
            const placaVehiculo = escapeHtml(vehiculoSeleccionado?.vehiculo?.placa || '');

            return `
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs bg-slate-50/80 p-3 rounded-xl border border-slate-100">
                    <div>
                        <span class="text-[10px] font-black text-slate-400 uppercase block">Diagnóstico Salida / Resultado</span>
                        <p class="text-slate-700 font-medium mt-0.5">${escapeHtml(diagSalida || 'Pendiente / Sin observaciones')}</p>
                    </div>
                    <div>
                        <span class="text-[10px] font-black text-slate-400 uppercase block">${mostrarObs ? 'Observaciones Adicionales' : '&nbsp;'}</span>
                        ${mostrarObs ? `<p class="text-slate-700 font-medium mt-0.5">${escapeHtml(obs)}</p>` : ''}
                    </div>
                    <div class="flex flex-wrap gap-3 sm:col-span-2 pt-1 border-t border-slate-200/60 text-[11px] text-slate-600">
                        <span><strong>Ingreso:</strong> ${formatFecha(d.fecha_ingreso)}</span>
                        ${d.fecha_entrega_estimada ? `<span><strong>Entrega Est.:</strong> ${formatFecha(d.fecha_entrega_estimada)}</span>` : ''}
                        ${d.fecha_entrega_real ? `<span><strong>Entrega Real:</strong> ${formatFecha(d.fecha_entrega_real)}</span>` : ''}
                    </div>
                </div>
                ${serviciosHtml}
                ${facturaBloqueHtml}
                ${placaVehiculo ? `
                <div class="mt-3 pt-3 border-t border-slate-200/80 flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Acceso Público por QR</span>
                    <a href="${URLROOT}/consultas/generateVehicleQr/${encodeURIComponent(placaVehiculo)}"
                       download="QR_${placaVehiculo}.png"
                       target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition-colors">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i> Descargar QR
                    </a>
                </div>` : ''}
            `;
        }

        if (item.tipo === 'FACTURA') {
            const itemsHtml = Array.isArray(d.detalles) && d.detalles.length
                ? `<div class="overflow-x-auto mt-2 border border-slate-100 rounded-xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-[10px] font-black text-slate-500 uppercase">
                            <tr>
                                <th class="px-2.5 py-1.5">Descripción</th>
                                <th class="px-2 py-1.5 text-center">Tipo</th>
                                <th class="px-2 py-1.5 text-center">Cant.</th>
                                <th class="px-2.5 py-1.5 text-right">Precio</th>
                                <th class="px-2.5 py-1.5 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            ${d.detalles.map(det => `
                                <tr>
                                    <td class="px-2.5 py-1.5 font-medium text-slate-700">
                                        ${escapeHtml(det.descripcion)}
                                        ${det.mecanico_item_nombre ? `<span class="block text-[10px] text-blue-600">Téc: ${escapeHtml(det.mecanico_item_nombre)}</span>` : ''}
                                    </td>
                                    <td class="px-2 py-1.5 text-center text-[10px] font-bold text-slate-500">${escapeHtml(det.condicion_item || 'PROD')}</td>
                                    <td class="px-2 py-1.5 text-center font-mono">${det.cantidad}</td>
                                    <td class="px-2.5 py-1.5 text-right font-mono">${formatMoney(det.precio_unitario)}</td>
                                    <td class="px-2.5 py-1.5 text-right font-bold font-mono">${formatMoney(det.cantidad * det.precio_unitario)}</td>
                                </tr>`).join('')}
                        </tbody>
                    </table>
                   </div>`
                : '<p class="text-xs text-slate-400 italic">Sin ítems detallados.</p>';

            return `
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Subtotal</span><strong>${formatMoney(d.subtotal)}</strong></div>
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold block">IVA</span><strong>${formatMoney(d.iva_monto)}</strong></div>
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Efectivo / Transf.</span><strong>${formatMoney(d.pago_efectivo)} / ${formatMoney(d.pago_transferencia)}</strong></div>
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Saldo Pend.</span><strong class="${parseFloat(d.saldo_pendiente) > 0 ? 'text-amber-600' : 'text-emerald-600'}">${formatMoney(d.saldo_pendiente)}</strong></div>
                </div>
                ${itemsHtml}
            `;
        }

        if (item.tipo === 'PRESUPUESTO') {
            const itemsHtml = Array.isArray(d.detalles) && d.detalles.length
                ? `<ul class="space-y-1 mt-2">
                    ${d.detalles.map(det => `
                        <li class="flex justify-between items-center text-xs bg-slate-50 px-2.5 py-1.5 rounded-lg">
                            <span class="text-slate-700"><strong>${det.cantidad}x</strong> ${escapeHtml(det.descripcion)}</span>
                            <span class="font-mono font-bold text-slate-800">${formatMoney(det.total)}</span>
                        </li>`).join('')}
                   </ul>`
                : '';
            return `
                <div class="text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl">
                    <span><strong>Validez:</strong> ${d.validez_dias || 30} días</span> · 
                    <span><strong>Emisión:</strong> ${formatFechaCorta(d.fecha_emision)}</span>
                    ${d.condiciones ? `<p class="mt-1 text-slate-500">Condiciones: ${escapeHtml(d.condiciones)}</p>` : ''}
                </div>
                ${itemsHtml}
            `;
        }

        if (item.tipo === 'GARANTIA') {
            const itemsHtml = Array.isArray(d.detalles) && d.detalles.length
                ? `<ul class="space-y-1 mt-2">
                    ${d.detalles.map(det => `
                        <li class="flex justify-between items-center text-xs bg-slate-50 px-2.5 py-1.5 rounded-lg">
                            <span><strong>${det.cantidad}x</strong> ${escapeHtml(det.descripcion)} <span class="text-[10px] text-slate-400">(${escapeHtml(det.accion)} -> ${escapeHtml(det.destino)})</span></span>
                            <span class="font-mono font-bold">${formatMoney(det.monto_total)}</span>
                        </li>`).join('')}
                   </ul>`
                : '';
            return `
                <div class="text-xs bg-teal-50/50 p-2.5 rounded-xl border border-teal-100 text-slate-700 space-y-1">
                    <p><strong>Motivo:</strong> ${escapeHtml(d.motivo)}</p>
                    <p><strong>Días transcurridos:</strong> ${d.dias_transcurridos ?? '—'} días · <strong>Destino repuesto:</strong> ${escapeHtml(d.destino_repuesto || 'N/A')}</p>
                </div>
                ${itemsHtml}
            `;
        }

        if (item.tipo === 'DEVOLUCION') {
            return `
                <div class="text-xs bg-rose-50/50 p-2.5 rounded-xl border border-rose-100 text-slate-700 space-y-1">
                    <p><strong>Producto:</strong> ${d.cantidad || 1}x ${escapeHtml(d.descripcion || '—')}</p>
                    <p><strong>Motivo:</strong> ${escapeHtml(d.motivo || 'Sin motivo')} · <strong>Destino:</strong> ${escapeHtml(d.destino || '—')}</p>
                </div>
            `;
        }

        return '';
    }
    

    function renderTimeline(timeline) {
        const container = document.getElementById('timeline-container');

        if (!timeline || timeline.length === 0) {
            container.innerHTML = `
                <div class="bg-white rounded-2xl p-10 text-center border border-slate-200/80 text-slate-400">
                    <i data-lucide="inbox" class="w-9 h-9 mx-auto mb-2 opacity-40"></i>
                    <p class="text-xs font-black uppercase tracking-widest">Sin movimientos en esta categoría</p>
                </div>`;
            if (window.lucide) lucide.createIcons();
            return;
        }

        container.innerHTML = timeline.map((item, idx) => {
            const meta = getMetaTipo(item.tipo);
            const estadoClass = getBadgeEstado(item.tipo, item.estado);
            const detalleHtml = renderBloqueDetalleItem(item);

            return `
                <div class="bg-white rounded-2xl border border-slate-200/90 border-l-4 ${meta.border} shadow-2xs overflow-hidden transition hover:shadow-md">
                    <div class="p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black border ${meta.badge}">
                                    <i data-lucide="${meta.icon}" class="w-3 h-3"></i> ${meta.label}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border ${estadoClass}">
                                    ${escapeHtml(item.estado)}
                                </span>
                            </div>
                            <span class="text-[11px] text-slate-400 font-mono font-semibold flex items-center gap-1">
                                <i data-lucide="calendar" class="w-3 h-3"></i> ${formatFecha(item.fecha)}
                            </span>
                        </div>

                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-extrabold text-sm text-slate-800">${escapeHtml(item.titulo)}</h4>
                                <p class="text-xs text-slate-500 mt-0.5 break-words">${escapeHtml(item.subtitulo)}</p>
                            </div>
                            ${item.monto !== null && item.monto !== undefined
                                ? `<div class="text-right shrink-0">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase block">Monto</span>
                                    <span class="text-sm font-black text-slate-800 font-mono">${formatMoney(item.monto)}</span>
                                   </div>`
                                : ''}
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-2.5 border-t border-slate-100">
                            <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                                ${item.mecanico ? `<span class="inline-flex items-center gap-1 text-blue-700 font-semibold"><i data-lucide="wrench" class="w-3 h-3"></i> Mecánico: ${escapeHtml(item.mecanico)}</span>` : ''}
                                ${item.vendedor ? `<span class="inline-flex items-center gap-1 text-purple-700 font-semibold"><i data-lucide="user-check" class="w-3 h-3"></i> Responsable: ${escapeHtml(item.vendedor)}</span>` : ''}
                            </div>

                            <div class="flex items-center gap-2">
                                ${detalleHtml ? `
                                    <button type="button" onclick="toggleDetalleTimeline(${idx})" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold rounded-lg transition flex items-center gap-1">
                                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i> Detalles
                                    </button>` : ''}
                                <a href="${item.url}" target="_blank" class="px-2.5 py-1 bg-navy-blue/10 hover:bg-navy-blue text-navy-blue hover:text-white text-[11px] font-bold rounded-lg transition flex items-center gap-1">
                                    <i data-lucide="external-link" class="w-3 h-3"></i> Abrir
                                </a>
                            </div>
                        </div>

                        ${detalleHtml ? `
                            <div id="timeline-detail-${idx}" class="timeline-detail-box mt-3 pt-3 border-t border-dashed border-slate-200 space-y-2">
                                ${detalleHtml}
                            </div>` : ''}
                    </div>
                </div>`;
        }).join('');

        if (window.lucide) lucide.createIcons();
    }

    function toggleDetalleTimeline(idx) {
        const el = document.getElementById(`timeline-detail-${idx}`);
        if (el) el.classList.toggle('hidden');
    }

    function toggleTodosDetallesTimeline() {
        const boxes = document.querySelectorAll('.timeline-detail-box');
        if (!boxes.length) return;
        const algunoVisible = Array.from(boxes).some(b => !b.classList.contains('hidden'));
        boxes.forEach(b => {
            if (algunoVisible) b.classList.add('hidden');
            else b.classList.remove('hidden');
        });
    }

    function exportarHistorialVehiculo() {
        if (!vehiculoSeleccionado) return;

        let csv = '\uFEFFFecha,Tipo,Referencia,Estado,Monto,Descripción,Mecánico,Responsable\n';
        (vehiculoSeleccionado.timeline || []).forEach(item => {
            const monto = item.monto !== null && item.monto !== undefined ? item.monto : '';
            csv += `"${formatFecha(item.fecha)}","${item.tipo}","${item.titulo.replace(/"/g, '""')}","${item.estado}","${monto}","${(item.subtitulo || '').replace(/"/g, '""')}","${(item.mecanico || '').replace(/"/g, '""')}","${(item.vendedor || '').replace(/"/g, '""')}"\n`;
        });

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `expediente_${vehiculoSeleccionado.vehiculo.placa}_${new Date().toISOString().split('T')[0]}.csv`;
        link.click();
        if (typeof AppUtils !== 'undefined') AppUtils.showToast('Expediente exportado a CSV', 'success');
    }

    /* ==================== EVENTOS E INICIALIZACIÓN ==================== */
    document.addEventListener('DOMContentLoaded', () => {
        cargarVehiculos(1);
        if (window.lucide) lucide.createIcons();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const panel = document.getElementById('detalleVehiculoPanel');
            if (panel && !panel.classList.contains('translate-x-full')) {
                cerrarPanelDetalleVehiculo();
            }
        }
    });

    document.getElementById('detalleVehiculoOverlay')?.addEventListener('click', cerrarPanelDetalleVehiculo);
    document.getElementById('btnCloseDetalleVehiculo')?.addEventListener('click', cerrarPanelDetalleVehiculo);
</script>