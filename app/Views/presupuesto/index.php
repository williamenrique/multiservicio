<?php if (!defined('URLROOT')) exit('No direct script access allowed'); ?>
<script>
window.PRESUPUESTO_CONFIG = {
    IVA_DEFAULT: <?php echo json_encode((float)($data['config_iva'] ?? 19)); ?>,
    URLROOT: <?php echo json_encode(URLROOT); ?>,
    CSRF_TOKEN: <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>
};
window.URLROOT = window.PRESUPUESTO_CONFIG.URLROOT;
window.IVA_RATE = <?php echo (float)str_replace(',', '.', ($data['config_iva'] ?? 19)) / 100; ?>;
</script>
<style>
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
<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-navy-blue tracking-tight"><?php echo $data['titulo']; ?></h1>
        <p class="text-gray-400 mt-1">Gestión de presupuestos y cotizaciones del taller</p>
    </div>
    <div class="flex flex-col sm:flex-row gap-3">
        <button onclick="abrirModalCrear()"
            class="bg-neon-green text-navy-blue px-5 py-3 rounded-xl font-black flex items-center gap-2 transition-all hover:brightness-110 shadow-lg shadow-neon-green/20">
            <i data-lucide="plus-circle" class="w-5 h-5"></i> Nuevo Presupuesto
        </button>
        <button onclick="abrirModalRepuestos()"
            class="bg-blue-600 text-white px-5 py-3 rounded-xl font-black flex items-center gap-2 transition-all hover:bg-blue-700 shadow-lg shadow-blue-600/20">
            <i data-lucide="package" class="w-5 h-5"></i> Presupuesto Repuestos
        </button>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-8 gap-4 mt-4">
    <div class="glass-card p-4 rounded-2xl border-l-4 border-blue-500 shadow-sm">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Total</p>
        <h2 id="stat-total" class="text-xl font-black text-blue-600"><?php echo $data['stats']->total ?? 0; ?></h2>
    </div>
    <div class="glass-card p-4 rounded-2xl border-l-4 border-slate-500 shadow-sm">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Borradores</p>
        <h2 id="stat-borradores" class="text-xl font-black text-slate-600"><?php echo $data['stats']->borradores ?? 0; ?></h2>
    </div>
    <div class="glass-card p-4 rounded-2xl border-l-4 border-amber-500 shadow-sm">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Enviados</p>
        <h2 id="stat-enviados" class="text-xl font-black text-amber-600"><?php echo $data['stats']->enviados ?? 0; ?></h2>
    </div>
    <div class="glass-card p-4 rounded-2xl border-l-4 border-emerald-500 shadow-sm">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Activos</p>
        <h2 id="stat-activos" class="text-xl font-black text-emerald-600"><?php echo $data['stats']->activos ?? 0; ?></h2>
    </div>
    <div class="glass-card p-4 rounded-2xl border-l-4 border-blue-500 shadow-sm">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">En Proceso</p>
        <h2 id="stat-en-proceso" class="text-xl font-black text-blue-600"><?php echo $data['stats']->en_proceso ?? 0; ?></h2>
    </div>
    <div class="glass-card p-4 rounded-2xl border-l-4 border-emerald-500 shadow-sm">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Aceptados</p>
        <h2 id="stat-aceptados" class="text-xl font-black text-emerald-600"><?php echo $data['stats']->aceptados ?? 0; ?></h2>
    </div>
    <div class="glass-card p-4 rounded-2xl border-l-4 border-red-500 shadow-sm">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Rechazados</p>
        <h2 id="stat-rechazados" class="text-xl font-black text-red-600"><?php echo $data['stats']->rechazados ?? 0; ?></h2>
    </div>
    <div class="glass-card p-4 rounded-2xl border-l-4 border-purple-500 shadow-sm bg-purple-50/30">
        <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Monto Aceptado</p>
        <h2 id="stat-monto" class="text-xl font-black text-purple-600"><?php echo number_format($data['stats']->monto_aceptado ?? 0, 2, ',', '.'); ?></h2>
    </div>
</div>

<!-- Filtros -->
<div class="glass-card p-4 rounded-2xl shadow-sm border border-slate-100 mt-4">
    <form id="presupuesto-filters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div>
            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Estado</label>
            <select name="estado" id="filter-estado" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-neon-green">
                <option value="">Todos</option>
                <option value="BORRADOR">Borrador</option>
                <option value="ENVIADO">Enviado</option>
                <option value="ACTIVO">Activo</option>
                <option value="EN_PROCESO">En Proceso</option>
                <option value="ANEXADO">Anexado</option>
                <option value="ACEPTADO">Aceptado</option>
                <option value="RECHAZADO">Rechazado</option>
                <option value="EXPIRADO">Expirado</option>
                <option value="CONVERTIDO">Convertido</option>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Desde</label>
            <input type="date" name="desde" id="filter-desde" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-neon-green">
        </div>
        <div>
            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Hasta</label>
            <input type="date" name="hasta" id="filter-hasta" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-neon-green">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Buscar</label>
            <div class="relative">
                <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                <input type="text" name="search" id="filter-search" placeholder="Buscar por número, cliente, cédula..." class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-neon-green">
            </div>
        </div>
        <div class="lg:col-span-2 flex items-end gap-2">
            <button type="button" onclick="cargarPresupuestos(1)" class="bg-neon-green text-black px-4 py-2 rounded-lg font-black text-sm uppercase hover:opacity-90 transition flex items-center gap-2">
                <i data-lucide="filter" class="w-4 h-4"></i> Filtrar
            </button>
            <button type="button" onclick="limpiarFiltrosPresupuesto()" class="bg-white border border-slate-200 text-slate-600 px-4 py-2 rounded-lg font-black text-sm uppercase hover:bg-slate-50 transition flex items-center gap-2">
                <i data-lucide="filter-x" class="w-4 h-4"></i> Limpiar
            </button>
        </div>
    </form>
</div>

<!-- Tabla de Presupuestos -->
<div class="glass-card rounded-2xl overflow-hidden shadow-xl border border-slate-100 mt-4">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 text-[11px] font-black uppercase tracking-widest border-b border-slate-100">
                    <th class="px-6 py-4">Número</th>
                    <th class="px-6 py-4">Cliente</th>
                    <th class="px-6 py-4">Fecha</th>
                    <th class="px-6 py-4">Vencimiento</th>
                    <th class="px-6 py-4 text-right">Total</th>
                    <th class="px-6 py-4">Estado</th>
                    <th class="px-6 py-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody id="presupuestos-body" class="divide-y divide-slate-50">
                <tr>
                    <td colspan="7" class="px-6 py-16 text-center text-slate-400">
                        <div class="flex flex-col items-center gap-2">
                            <div class="w-8 h-8 border-4 border-slate-200 border-t-blue-500 rounded-full animate-spin"></div>
                            <p class="text-xs font-bold uppercase tracking-widest">Cargando presupuestos...</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div id="presupuestos-pagination" class="px-4 py-3 flex flex-col sm:flex-row justify-between items-center gap-3 border-t border-slate-100 hidden">
        <p id="presupuestos-info" class="text-xs text-slate-500 font-medium"></p>
        <div id="presupuestos-pagination-controls" class="flex gap-1"></div>
    </div>
</div>

<!-- Modal Crear/Editar Presupuesto -->
<div id="presupuestoModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 z-50 hidden overflow-y-auto">
    <div class="bg-white w-full max-w-6xl rounded-3xl shadow-2xl overflow-hidden my-auto max-h-[95vh] flex flex-col">
        <div class="p-4 sm:p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50 sticky top-0 z-10">
            <h2 id="presupuestoModalTitle" class="text-lg sm:text-xl font-bold text-navy-blue uppercase tracking-wider">Nuevo Presupuesto</h2>
            <button type="button" onclick="cerrarModalPresupuesto()" id="btnClosePresupuestoModalX" class="text-gray-500 hover:text-navy-blue transition-colors cursor-pointer p-2 rounded-lg hover:bg-slate-100">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <form id="formPresupuesto" class="p-4 sm:p-6 space-y-5 flex-1" enctype="multipart/form-data" style="overflow-y: auto; overflow-x: visible;">
            <input type="hidden" name="id" id="presupuesto-id">
            <input type="hidden" name="estado" id="presupuesto-estado" value="BORRADOR">
            <input type="hidden" name="iva_activo" id="presupuesto-iva-activo" value="0">
            <input type="hidden" name="tasa_iva" id="presupuesto-tasa-iva" value="<?php echo (float)($data['config_iva'] ?? 19); ?>">

            <div class="bg-slate-50/50 rounded-2xl p-5 border border-slate-100">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4 flex items-center gap-2">
                    <i data-lucide="user" class="w-4 h-4 text-neon-green"></i> Información del Cliente y Vehículo
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Cliente *</label>
                        <div class="relative">
                            <input type="text" name="cliente_nombre" id="presupuesto-cliente-nombre" required placeholder="Buscar por nombre, cédula, teléfono..." autocomplete="off" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 pr-10 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all uppercase" oninput="filtrarClientesPresupuesto(this.value)" onfocus="mostrarDropdownClientesPresupuesto()">
                            <i data-lucide="search" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-300 pointer-events-none"></i>
                            <div id="cliente-suggestions" class="hidden"></div>
                        </div>
                        <input type="hidden" name="cliente_id" id="presupuesto-cliente-id">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Cédula / NIT</label>
                        <div class="relative">
                            <input type="text" name="cliente_cedula" id="presupuesto-cliente-cedula" placeholder="Buscar por cédula..." autocomplete="off" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 pr-10 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all" oninput="filtrarClientesPresupuestoCedula(this.value)" onfocus="mostrarDropdownClientesPresupuestoCedula()">
                            <i data-lucide="search" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-300 pointer-events-none"></i>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Teléfono</label>
                        <input type="text" name="cliente_telefono" id="presupuesto-cliente-telefono" placeholder="0412..." class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Email</label>
                        <input type="email" name="cliente_email" id="presupuesto-cliente-email" placeholder="correo@ejemplo.com" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Dirección</label>
                        <input type="text" name="cliente_direccion" id="presupuesto-cliente-direccion" placeholder="Dirección de entrega" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all uppercase">
                    </div>
                    <div data-vehiculo-field>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Placa</label>
                        <input type="text" name="vehiculo_placa" id="presupuesto-vehiculo-placa" placeholder="ABC123" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all uppercase">
                    </div>
                    <div data-vehiculo-field>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Marca</label>
                        <input type="text" name="vehiculo_marca" id="presupuesto-vehiculo-marca" placeholder="Toyota" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all uppercase">
                    </div>
                    <div data-vehiculo-field>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Modelo</label>
                        <input type="text" name="vehiculo_modelo" id="presupuesto-vehiculo-modelo" placeholder="Corolla" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all uppercase">
                    </div>
                    <div data-vehiculo-field>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Año</label>
                        <input type="number" name="vehiculo_anio" id="presupuesto-vehiculo-anio" placeholder="2020" min="1990" max="<?php echo date('Y') + 1; ?>" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all">
                    </div>
                    <div data-vehiculo-field>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Color</label>
                        <input type="text" name="vehiculo_color" id="presupuesto-vehiculo-color" placeholder="Blanco" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all uppercase">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="package" class="w-4 h-4 text-neon-green"></i> Items del Presupuesto
                    </h3>
                    <button type="button" onclick="agregarItemPresupuesto()" class="bg-neon-green text-navy-blue px-3 py-2 rounded-lg font-black text-xs uppercase flex items-center gap-1 hover:opacity-90 transition">
                        <i data-lucide="plus" class="w-3 h-3"></i> Agregar Item
                    </button>
                </div>
                <div class="overflow-x-auto" style="overflow-y: visible;">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-[10px] font-black uppercase tracking-widest border-b border-slate-100">
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Tipo</th>
                                <th class="px-4 py-3">Descripción</th>
                                <th class="px-4 py-3 text-center">Cant.</th>
                                <th class="px-4 py-3 text-right">P. Unitario</th>
                                <th class="px-4 py-3 text-center">Desc. %</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                                <th class="px-4 py-3 text-center">IVA</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="presupuesto-items-body" class="divide-y divide-slate-100">
                            <tr id="empty-items-row">
                                <td colspan="10" class="px-4 py-16 text-center text-slate-400 italic">No hay items agregados</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid lg:grid-cols-3 gap-4">
                <div class="lg:col-span-2 bg-slate-50/50 rounded-2xl p-5 border border-slate-100">
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Observaciones y Condiciones</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Observaciones</label>
                            <textarea name="observaciones" id="presupuesto-observaciones" rows="3" placeholder="Observaciones internas o notas para el cliente..." class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all resize-none uppercase"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Términos y Condiciones</label>
                            <textarea name="condiciones" id="presupuesto-condiciones" rows="3" placeholder="Condiciones de pago, validez, garantías, etc." class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all resize-none uppercase"></textarea>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm">
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Configuración</h3>
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Fecha Emisión</label>
                                <input type="date" name="fecha_emision" id="presupuesto-fecha-emision" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2 ml-1">Días de Validez</label>
                                <input type="number" name="validez_dias" id="presupuesto-validez-dias" value="30" min="1" max="365" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 outline-none focus:border-neon-green focus:ring-1 focus:ring-neon-green transition-all">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-r from-navy-blue to-slate-800 text-white rounded-2xl p-5 shadow-lg">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-center">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider opacity-70">Subtotal Bruto</p>
                        <p id="presupuesto-subtotal-display" class="text-2xl font-extrabold">$0.00</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider opacity-70">Base Imponible</p>
                        <p id="presupuesto-base-imponible-display" class="text-2xl font-extrabold">$0.00</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider opacity-70">IVA Total (<span id="presupuesto-iva-percent-display">0</span>%)</p>
                        <p id="presupuesto-iva-display" class="text-2xl font-extrabold">$0.00</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider opacity-70">Total a Pagar</p>
                        <p id="presupuesto-total-display" class="text-3xl font-extrabold">$0.00</p>
                    </div>
                </div>
            </div>

            <input type="hidden" name="subtotal" id="presupuesto-subtotal" value="0">
            <input type="hidden" name="base_imponible" id="presupuesto-base-imponible" value="0">
            <input type="hidden" name="iva_monto" id="presupuesto-iva-monto" value="0">
            <input type="hidden" name="total" id="presupuesto-total" value="0">

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                <button type="button" onclick="cerrarModalPresupuesto()" class="bg-white border border-slate-200 text-slate-600 px-6 py-3 rounded-xl font-black text-sm uppercase hover:bg-slate-50 transition">
                    Cancelar
                </button>
                <button type="button" onclick="guardarPresupuesto('BORRADOR')" class="bg-slate-600 text-white px-6 py-3 rounded-xl font-black text-sm uppercase hover:bg-slate-700 transition flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i> Guardar Borrador
                </button>
                <button type="button" onclick="guardarPresupuesto('ENVIADO')" class="bg-neon-green text-navy-blue px-6 py-3 rounded-xl font-black text-sm uppercase hover:brightness-110 transition shadow-lg shadow-neon-green/20 flex items-center gap-2">
                    <i data-lucide="send" class="w-4 h-4"></i> Guardar y Enviar
                </button>
            </div>
        </form>
    </div>
</div>

<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script>
const PRESUPUESTO_CONFIG = window.PRESUPUESTO_CONFIG || { IVA_DEFAULT: 19, URLROOT: '', CSRF_TOKEN: '' };
const CONFIG_IVA_DEFAULT = Number(PRESUPUESTO_CONFIG.IVA_DEFAULT ?? 19);

let presupuestosPage = 1;
let presupuestosLimit = 20;
let presupuestosTotalPages = 1;
let itemCounter = 0;
let productosCachePresupuesto = null;

async function cargarProductosPresupuesto() {
    if (productosCachePresupuesto !== null) {
        return productosCachePresupuesto;
    }
    try {
        const res = await fetch(`${URLROOT}/presupuesto/buscarProductos`);
        const data = await res.json();
        if (data.success) {
            productosCachePresupuesto = data.data;
            return productosCachePresupuesto;
        }
    } catch (e) {
        console.error('Error cargando productos:', e);
    }
    productosCachePresupuesto = [];
    return productosCachePresupuesto;
}

function invalidarCacheProductos() {
    productosCachePresupuesto = null;
}

async function actualizarStats() {
    try {
        const res = await fetch(`${URLROOT}/presupuesto/getStats`);
        const result = await res.json();
        if (!result.success || !result.data) {
            return;
        }

        const s = result.data;
        const setText = (id, value) => {
            const el = document.getElementById(id);
            if (el) {
                el.textContent = value ?? 0;
            }
        };

        setText('stat-total', s.total ?? 0);
        setText('stat-borradores', s.borradores ?? 0);
        setText('stat-enviados', s.enviados ?? 0);
        setText('stat-activos', s.activos ?? 0);
        setText('stat-en-proceso', s.en_proceso ?? 0);
        setText('stat-aceptados', s.aceptados ?? 0);
        setText('stat-rechazados', s.rechazados ?? 0);

        const montoEl = document.getElementById('stat-monto');
        if (montoEl) {
            const monto = parseFloat(s.monto_aceptado ?? 0);
            montoEl.textContent = monto.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    } catch (e) {
        console.warn('No se pudieron actualizar las estadísticas', e);
    }
}

async function cargarPresupuestos(page = 1) {
    presupuestosPage = page;
    const tbody = document.getElementById('presupuestos-body');

    const filters = {
        limit: presupuestosLimit,
        page: presupuestosPage,
        estado: document.getElementById('filter-estado').value || null,
        desde: document.getElementById('filter-desde').value || null,
        hasta: document.getElementById('filter-hasta').value || null,
        search: document.getElementById('filter-search').value.trim() || null
    };

    try {
        const res = await fetch(`${URLROOT}/presupuesto/listar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify(filters)
        });
        const result = await res.json();

        if (!result.success || result.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-16 text-center text-slate-400 uppercase text-xs font-bold tracking-widest">No hay presupuestos registrados</td></tr>';
            document.getElementById('presupuestos-pagination').classList.add('hidden');
            return;
        }

        tbody.innerHTML = result.data.map(p => {
            const estadoColors = {
                'BORRADOR': 'bg-slate-100 text-slate-600',
                'ENVIADO': 'bg-amber-100 text-amber-700',
                'ACTIVO': 'bg-emerald-100 text-emerald-700',
                'EN_PROCESO': 'bg-blue-100 text-blue-700',
                'ANEXADO': 'bg-cyan-100 text-cyan-700',
                'ACEPTADO': 'bg-emerald-100 text-emerald-700',
                'RECHAZADO': 'bg-red-100 text-red-700',
                'EXPIRADO': 'bg-red-100 text-red-700',
                'CONVERTIDO': 'bg-purple-100 text-purple-700'
            };
            const estadoColor = estadoColors[p.estado] || 'bg-slate-100 text-slate-600';
            const vencido = p.fecha_vencimiento && new Date(p.fecha_vencimiento) < new Date() && p.estado === 'ENVIADO';
            const vencidoBadge = vencido ? '<span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-black bg-red-100 text-red-700">VENCIDO</span>' : '';

            let botonesEstado = '';
            if (p.estado === 'BORRADOR') {
                botonesEstado = `
                    <button onclick="editarPresupuesto(${p.id})" class="p-2 bg-slate-100 hover:bg-neon-green hover:text-black text-slate-500 rounded-lg transition-all" title="Editar"><i data-lucide="edit-3" class="w-4 h-4"></i></button>
                    <button onclick="enviarPresupuestoEmail(${p.id})" class="p-2 bg-blue-100 hover:bg-blue-500 hover:text-black text-blue-600 rounded-lg transition-all" title="Enviar por Email"><i data-lucide="mail" class="w-4 h-4"></i></button>
                    <button onclick="eliminarPresupuesto(${p.id})" class="p-2 bg-slate-100 hover:bg-red-500 hover:text-black text-slate-500 rounded-lg transition-all" title="Eliminar"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                `;
            } else if (p.estado === 'ENVIADO') {
                botonesEstado = `
                    <button onclick="editarPresupuesto(${p.id})" class="p-2 bg-slate-100 hover:bg-neon-green hover:text-black text-slate-500 rounded-lg transition-all" title="Editar Presupuesto"><i data-lucide="edit-3" class="w-4 h-4"></i></button>
                    <button onclick="enviarPresupuestoEmail(${p.id})" class="p-2 bg-blue-100 hover:bg-blue-500 hover:text-black text-blue-600 rounded-lg transition-all" title="Reenviar por Email"><i data-lucide="mail" class="w-4 h-4"></i></button>
                    <button onclick="cambiarEstadoPresupuesto(${p.id}, 'ACEPTADO')" class="p-2 bg-emerald-100 hover:bg-emerald-500 hover:text-black text-emerald-600 rounded-lg transition-all" title="Marcar Aceptado"><i data-lucide="check-circle" class="w-4 h-4"></i></button>
                    <button onclick="cambiarEstadoPresupuesto(${p.id}, 'RECHAZADO')" class="p-2 bg-red-100 hover:bg-red-500 hover:text-black text-red-600 rounded-lg transition-all" title="Marcar Rechazado"><i data-lucide="x-circle" class="w-4 h-4"></i></button>
                `;
            } else if (p.estado === 'ACTIVO') {
                botonesEstado = `
                    <button onclick="enviarPresupuestoEmail(${p.id})" class="p-2 bg-blue-100 hover:bg-blue-500 hover:text-black text-blue-600 rounded-lg transition-all" title="Enviar por Email"><i data-lucide="mail" class="w-4 h-4"></i></button>
                    <button onclick="activarPresupuestoDesdeTabla(${p.id})" class="p-2 bg-emerald-100 hover:bg-emerald-500 hover:text-black text-emerald-600 rounded-lg transition-all" title="Ver Reservas"><i data-lucide="package" class="w-4 h-4"></i></button>
                    <button onclick="liberarInventarioDesdeTabla(${p.id})" class="p-2 bg-amber-100 hover:bg-amber-500 hover:text-black text-amber-600 rounded-lg transition-all" title="Liberar Inventario"><i data-lucide="rotate-ccw" class="w-4 h-4"></i></button>
                `;
            } else if (p.estado === 'EN_PROCESO') {
                botonesEstado = `
                    <button onclick="enviarPresupuestoEmail(${p.id})" class="p-2 bg-blue-100 hover:bg-blue-500 hover:text-black text-blue-600 rounded-lg transition-all" title="Enviar por Email"><i data-lucide="mail" class="w-4 h-4"></i></button>
                    <span class="px-2 py-1 bg-blue-100 text-blue-700 text-[10px] font-black rounded-lg self-center">En Proceso</span>
                `;
            } else if (p.estado === 'ANEXADO') {
                botonesEstado = `
                    <button onclick="enviarPresupuestoEmail(${p.id})" class="p-2 bg-blue-100 hover:bg-blue-500 hover:text-black text-blue-600 rounded-lg transition-all" title="Enviar por Email"><i data-lucide="mail" class="w-4 h-4"></i></button>
                    <button onclick="resetearPresupuestoDesdeTabla(${p.id}, '${p.numero}')" class="p-2 bg-amber-100 hover:bg-amber-500 hover:text-black text-amber-700 rounded-lg transition-all" title="Devolver a Borrador"><i data-lucide="rotate-ccw" class="w-4 h-4"></i></button>
                `;
            } else if (p.estado === 'ACEPTADO') {
                botonesEstado = `
                    <button onclick="enviarPresupuestoEmail(${p.id})" class="p-2 bg-blue-100 hover:bg-blue-500 hover:text-black text-blue-600 rounded-lg transition-all" title="Enviar por Email"><i data-lucide="mail" class="w-4 h-4"></i></button>
                    <button onclick="convertirPresupuestoAVenta(${p.id})" class="p-2 bg-purple-100 hover:bg-purple-500 hover:text-black text-purple-600 rounded-lg transition-all" title="Convertir a Venta"><i data-lucide="shopping-cart" class="w-4 h-4"></i></button>
                `;
            }

            const botonesGenericos = `
                <a href="${URLROOT}/presupuesto/ver/${p.id}" class="p-2 bg-slate-100 hover:bg-neon-green hover:text-black text-slate-500 rounded-lg transition-all" title="Ver"><i data-lucide="eye" class="w-4 h-4"></i></a>
                <button onclick="generarPDFPresupuesto(${p.id})" class="p-2 bg-purple-100 hover:bg-purple-500 hover:text-black text-purple-600 rounded-lg transition-all" title="PDF"><i data-lucide="file-text" class="w-4 h-4"></i></button>
            `;

            return `
                <tr class="hover:bg-slate-50 transition-colors" data-id="${p.id}">
                    <td class="px-6 py-4 font-black text-navy-blue">${p.numero}</td>
                    <td class="px-6 py-4">
                        <div class="flex flex-col">
                            <span class="text-xs font-black text-slate-700 uppercase">${p.cliente_nombre}</span>
                            <span class="text-[10px] text-slate-400">${p.cliente_cedula || ''}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-xs font-bold text-navy-blue">${new Date(p.fecha_emision).toLocaleDateString()}</td>
                    <td class="px-6 py-4 text-xs text-slate-500">${p.fecha_vencimiento ? new Date(p.fecha_vencimiento).toLocaleDateString() : '-'} ${vencidoBadge}</td>
                    <td class="px-6 py-4 text-right font-bold text-slate-700">$${parseFloat(p.total).toLocaleString('es-CO', {minimumFractionDigits: 2})}</td>
                    <td class="px-6 py-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-black ${estadoColor}">${p.estado}</span></td>
                    <td class="px-6 py-4 text-right"><div class="flex gap-1 justify-end flex-wrap">${botonesEstado}${botonesGenericos}</div></td>
                </tr>`;
        }).join('');

        presupuestosTotalPages = result.total_paginas || 1;
        const total = result.total || 0;
        const start = (presupuestosPage - 1) * presupuestosLimit + 1;
        const end = Math.min(presupuestosPage * presupuestosLimit, total);

        document.getElementById('presupuestos-info').textContent = `Mostrando ${start} a ${end} de ${total} presupuestos - Página ${presupuestosPage} de ${presupuestosTotalPages}`;
        renderPresupuestosPagination(presupuestosPage, presupuestosTotalPages);
        document.getElementById('presupuestos-pagination').classList.remove('hidden');

        if (window.lucide) {
            lucide.createIcons();
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-16 text-center text-red-400 uppercase text-xs font-bold tracking-widest">Error al cargar los datos</td></tr>';
        document.getElementById('presupuestos-pagination').classList.add('hidden');
    }
}

function renderPresupuestosPagination(page, totalPages) {
    const ctrl = document.getElementById('presupuestos-pagination-controls');
    if (totalPages <= 1) {
        ctrl.innerHTML = '';
        return;
    }
    let html = `<button onclick="cargarPresupuestos(${Math.max(1, page - 1)})" class="px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 hover:bg-slate-100 ${page === 1 ? 'opacity-40 cursor-not-allowed' : ''}" ${page === 1 ? 'disabled' : ''}><i data-lucide="chevron-left" class="w-3 h-3"></i></button>`;
    for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || (i >= page - 1 && i <= page + 1)) {
            html += `<button onclick="cargarPresupuestos(${i})" class="px-3 py-1.5 rounded-lg text-xs font-bold border ${i === page ? 'bg-navy-blue text-white border-navy-blue' : 'border-slate-200 hover:bg-slate-100'}">${i}</button>`;
        } else if (i === page - 2 || i === page + 2) {
            html += `<span class="px-2 text-slate-400">...</span>`;
        }
    }
    html += `<button onclick="cargarPresupuestos(${Math.min(totalPages, page + 1)})" class="px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 hover:bg-slate-100 ${page === totalPages ? 'opacity-40 cursor-not-allowed' : ''}" ${page === totalPages ? 'disabled' : ''}><i data-lucide="chevron-right" class="w-3 h-3"></i></button>`;
    ctrl.innerHTML = html;
    if (window.lucide) {
        lucide.createIcons();
    }
}

function limpiarFiltrosPresupuesto() {
    document.getElementById('filter-estado').value = '';
    document.getElementById('filter-desde').value = '';
    document.getElementById('filter-hasta').value = '';
    document.getElementById('filter-search').value = '';
    cargarPresupuestos(1);
}

function abrirModalCrear() {
    document.getElementById('presupuestoModal').classList.remove('hidden');
    document.getElementById('formPresupuesto').reset();
    document.querySelectorAll('#formPresupuesto input.item-hidden-calc').forEach(el => el.remove());

    document.getElementById('presupuestoModalTitle').textContent = 'Nuevo Presupuesto';
    document.getElementById('presupuesto-id').value = '';
    document.getElementById('presupuesto-estado').value = 'BORRADOR';
    document.getElementById('presupuesto-tasa-iva').value = CONFIG_IVA_DEFAULT;
    document.getElementById('presupuesto-iva-activo').value = '0';

    ['cliente-id', 'cliente-cedula', 'cliente-nombre', 'cliente-telefono', 'cliente-email', 'cliente-direccion', 'vehiculo-placa', 'vehiculo-marca', 'vehiculo-modelo', 'vehiculo-anio', 'vehiculo-color', 'observaciones', 'condiciones'].forEach(f => {
        const el = document.getElementById(`presupuesto-${f}`);
        if (el) {
            el.value = '';
        }
    });

    cerrarDropdownClientesPresupuesto();
    cerrarDropdownClientesPresupuestoCedula();

    document.getElementById('presupuesto-fecha-emision').value = new Date().toISOString().split('T')[0];
    document.getElementById('presupuesto-validez-dias').value = 30;
    document.getElementById('presupuesto-items-body').innerHTML = '<tr id="empty-items-row"><td colspan="10" class="px-4 py-16 text-center text-slate-400 italic">No hay items agregados</td></tr>';
    itemCounter = 0;

    ocultarCamposVehiculo(false);
    actualizarTotalesPresupuesto();
    lucide.createIcons();
    cargarSugerenciasClientes();
    document.dispatchEvent(new Event('modalOpened'));
}

async function editarPresupuesto(id) {
    try {
        AppUtils.showLoading('Cargando presupuesto...');
        const res = await fetch(`${URLROOT}/presupuesto/obtener/${id}`);
        const result = await res.json();
        AppUtils.hideLoading();

        if (result.success && result.data) {
            abrirModalEditar(result.data);
        } else {
            AppUtils.showToast(result.mensaje || 'Error al cargar el presupuesto', 'error');
        }
    } catch (e) {
        AppUtils.hideLoading();
        AppUtils.showToast('Error de conexión', 'error');
    }
}

function cerrarModalPresupuesto() {
    const modal = document.getElementById('presupuestoModal');
    if (modal) {
        modal.classList.add('hidden');
    }
    document.querySelectorAll('#formPresupuesto input.item-hidden-calc').forEach(el => el.remove());
    cerrarDropdownClientesPresupuesto();
    cerrarDropdownClientesPresupuestoCedula();
}

async function cargarSugerenciasClientes() {
    try {
        const res = await fetch(`${URLROOT}/presupuesto/buscarClientes`);
        const data = await res.json();
        if (data.success) {
            window.clientesPresupuesto = data.data;
        }
    } catch (e) {
        console.error(e);
    }
}

async function mostrarDropdownClientesPresupuesto() {
    if (!window.clientesPresupuesto) {
        await cargarSugerenciasClientes();
    }
    renderizarDropdownClientesPresupuesto(window.clientesPresupuesto || []);
}

async function filtrarClientesPresupuesto(term) {
    if (!window.clientesPresupuesto) {
        await cargarSugerenciasClientes();
    }
    const t = (term || '').toLowerCase().trim();
    const todos = window.clientesPresupuesto || [];
    if (!t) {
        renderizarDropdownClientesPresupuesto(todos);
        document.getElementById('presupuesto-cliente-id').value = '';
        return;
    }
    const filtrados = todos.filter(c => {
        return (c.nombre || '').toLowerCase().includes(t) ||
               (c.id || '').toLowerCase().includes(t) ||
               (c.telefono || '').toLowerCase().includes(t) ||
               (c.email || '').toLowerCase().includes(t) ||
               (c.placa || '').toLowerCase().includes(t);
    });
    renderizarDropdownClientesPresupuesto(filtrados);
}

function renderizarDropdownClientesPresupuesto(clientes) {
    const input = document.getElementById('presupuesto-cliente-nombre');
    if (!input) {
        return;
    }
    const existing = document.getElementById('cliente-dropdown-float');
    if (existing) {
        existing.remove();
    }
    const rect = input.getBoundingClientRect();
    const dropdownWidth = Math.min(Math.max(rect.width, 520), Math.max(320, window.innerWidth - rect.left - 16));
    const alturaMax = Math.min(340, Math.max(180, window.innerHeight - rect.bottom - 20));

    const dropdown = document.createElement('div');
    dropdown.id = 'cliente-dropdown-float';
    dropdown.style.cssText = `position:fixed;top:${rect.bottom + 4}px;left:${rect.left}px;width:${dropdownWidth}px;max-height:${alturaMax}px;overflow-y:auto;z-index:100000;background:white;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.15);`;

    if (!clientes || clientes.length === 0) {
        dropdown.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron clientes</div>';
        document.body.appendChild(dropdown);
        return;
    }

    dropdown.innerHTML = clientes.map((c, index) => `
        <div class="p-3 hover:bg-emerald-50 cursor-pointer border-b border-slate-100 last:border-0 transition-colors" onclick="seleccionarClienteDesdeDropdown(${index})">
            <div class="font-bold text-xs text-slate-800 uppercase truncate">${c.nombre}</div>
            <div class="text-[10px] text-slate-400 font-mono mt-0.5">CC/NIT: ${c.id} ${c.telefono ? '· Tel: ' + c.telefono : ''}</div>
            ${(c.placa || c.marca || c.modelo) ? `<div class="text-[10px] text-blue-600 font-mono mt-0.5">🚗 ${c.placa || ''} ${c.marca || ''} ${c.modelo || ''}</div>` : ''}
        </div>
    `).join('');
    document.body.appendChild(dropdown);
    window._clientesDropdownActual = clientes;
}

function seleccionarClienteDesdeDropdown(index) {
    const c = (window._clientesDropdownActual || [])[index];
    if (!c) {
        return;
    }
    document.getElementById('presupuesto-cliente-id').value = c.id;
    document.getElementById('presupuesto-cliente-cedula').value = c.id;
    document.getElementById('presupuesto-cliente-nombre').value = c.nombre;
    document.getElementById('presupuesto-cliente-telefono').value = c.telefono || '';
    document.getElementById('presupuesto-cliente-email').value = c.email || '';
    document.getElementById('presupuesto-cliente-direccion').value = c.direccion || '';
    document.getElementById('presupuesto-vehiculo-placa').value = c.placa || '';
    document.getElementById('presupuesto-vehiculo-marca').value = c.marca || '';
    document.getElementById('presupuesto-vehiculo-modelo').value = c.modelo || '';
    document.getElementById('presupuesto-vehiculo-anio').value = c.anio || '';
    document.getElementById('presupuesto-vehiculo-color').value = c.color || '';
    cerrarDropdownClientesPresupuesto();
}

function cerrarDropdownClientesPresupuesto() {
    const dd = document.getElementById('cliente-dropdown-float');
    if (dd) {
        dd.remove();
    }
}

async function mostrarDropdownClientesPresupuestoCedula() {
    cerrarDropdownClientesPresupuesto();
    if (!window.clientesPresupuesto) {
        await cargarSugerenciasClientes();
    }
    renderizarDropdownClientesPresupuestoCedula(window.clientesPresupuesto || []);
}

async function filtrarClientesPresupuestoCedula(term) {
    if (!window.clientesPresupuesto) {
        await cargarSugerenciasClientes();
    }
    const t = (term || '').toLowerCase().trim();
    const todos = window.clientesPresupuesto || [];
    if (!t) {
        renderizarDropdownClientesPresupuestoCedula(todos);
        document.getElementById('presupuesto-cliente-id').value = '';
        return;
    }
    const filtrados = todos.filter(c => {
        return (c.id || '').toLowerCase().includes(t) ||
               (c.nombre || '').toLowerCase().includes(t) ||
               (c.telefono || '').toLowerCase().includes(t) ||
               (c.placa || '').toLowerCase().includes(t);
    });
    renderizarDropdownClientesPresupuestoCedula(filtrados);
}

function renderizarDropdownClientesPresupuestoCedula(clientes) {
    const input = document.getElementById('presupuesto-cliente-cedula');
    if (!input) {
        return;
    }
    const existing = document.getElementById('cliente-dropdown-float-cedula');
    if (existing) {
        existing.remove();
    }
    const rect = input.getBoundingClientRect();
    const dropdownWidth = Math.min(Math.max(rect.width, 520), Math.max(320, window.innerWidth - rect.left - 16));
    const alturaMax = Math.min(340, Math.max(180, window.innerHeight - rect.bottom - 20));

    const dropdown = document.createElement('div');
    dropdown.id = 'cliente-dropdown-float-cedula';
    dropdown.style.cssText = `position:fixed;top:${rect.bottom + 4}px;left:${rect.left}px;width:${dropdownWidth}px;max-height:${alturaMax}px;overflow-y:auto;z-index:100000;background:white;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.15);`;

    if (!clientes || clientes.length === 0) {
        dropdown.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs italic">No se encontraron clientes</div>';
        document.body.appendChild(dropdown);
        return;
    }

    dropdown.innerHTML = clientes.map((c, index) => `
        <div class="p-3 hover:bg-emerald-50 cursor-pointer border-b border-slate-100 last:border-0 transition-colors" onclick="seleccionarClienteDesdeDropdownCedula(${index})">
            <div class="text-sm font-black text-navy-blue font-mono">${c.id}</div>
            <div class="text-xs font-bold text-slate-700 uppercase truncate mt-0.5">${c.nombre}</div>
        </div>
    `).join('');
    document.body.appendChild(dropdown);
    window._clientesDropdownCedulaActual = clientes;
}

function seleccionarClienteDesdeDropdownCedula(index) {
    const c = (window._clientesDropdownCedulaActual || [])[index];
    if (!c) {
        return;
    }
    document.getElementById('presupuesto-cliente-id').value = c.id;
    document.getElementById('presupuesto-cliente-cedula').value = c.id;
    document.getElementById('presupuesto-cliente-nombre').value = c.nombre;
    document.getElementById('presupuesto-cliente-telefono').value = c.telefono || '';
    document.getElementById('presupuesto-cliente-email').value = c.email || '';
    document.getElementById('presupuesto-cliente-direccion').value = c.direccion || '';
    document.getElementById('presupuesto-vehiculo-placa').value = c.placa || '';
    document.getElementById('presupuesto-vehiculo-marca').value = c.marca || '';
    document.getElementById('presupuesto-vehiculo-modelo').value = c.modelo || '';
    document.getElementById('presupuesto-vehiculo-anio').value = c.anio || '';
    document.getElementById('presupuesto-vehiculo-color').value = c.color || '';
    cerrarDropdownClientesPresupuestoCedula();
}

function cerrarDropdownClientesPresupuestoCedula() {
    const dd = document.getElementById('cliente-dropdown-float-cedula');
    if (dd) {
        dd.remove();
    }
}

async function agregarItemPresupuestoConId(item, forcedId) {
    const currentItemId = forcedId;
    const tbody = document.getElementById('presupuesto-items-body');
    const emptyRow = document.getElementById('empty-items-row');
    if (emptyRow) {
        emptyRow.remove();
    }

    const aplicaIvaNum = (item?.aplica_iva === 1 || item?.aplica_iva === true || item?.aplica_iva === '1') ? 1 : 0;
    const ivaPctNum = Number(item?.iva_porcentaje ?? 0) > 0 ? Number(item.iva_porcentaje) : CONFIG_IVA_DEFAULT;

    const row = document.createElement('tr');
    row.className = 'hover:bg-slate-50 transition-colors';
    row.dataset.itemId = currentItemId;
    row.innerHTML = `
        <td class="px-4 py-3 text-center text-xs font-bold text-slate-500">${currentItemId}</td>
        <td class="px-4 py-3">
            <select name="items[${currentItemId}][tipo_item]" class="w-full bg-white border border-slate-200 rounded-lg py-2 px-3 text-sm outline-none focus:border-neon-green" onchange="actualizarTipoItem(this, ${currentItemId})">
                <option value="PRODUCTO">Producto</option>
                <option value="SERVICIO">Servicio</option>
            </select>
        </td>
        <td class="px-4 py-3" style="position: relative;">
            <div class="relative">
                <input type="text" id="item-producto-search-${currentItemId}" placeholder="Buscar producto..." autocomplete="off" class="w-full bg-white border border-slate-200 rounded-lg py-2 px-3 pr-8 text-sm outline-none focus:border-neon-green uppercase item-producto-search" oninput="filtrarProductosPresupuesto(${currentItemId}, this.value)" onfocus="mostrarDropdownProductos(${currentItemId})">
                <i data-lucide="search" class="absolute right-2 top-2.5 w-4 h-4 text-slate-300 pointer-events-none"></i>
                <input type="hidden" name="items[${currentItemId}][producto_id]" id="item-producto-${currentItemId}">
                <div id="item-producto-dropdown-${currentItemId}" class="hidden absolute z-[9999] left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl max-h-72 overflow-y-auto"></div>
                <input type="text" name="items[${currentItemId}][descripcion]" id="item-descripcion-${currentItemId}" placeholder="Descripción manual" class="w-full bg-white border border-slate-200 rounded-lg py-2 px-3 text-sm outline-none focus:border-neon-green hidden mt-1 uppercase" oninput="actualizarSubtotalItem(${currentItemId})">
                <div id="item-oferta-badge-${currentItemId}" class="hidden mt-1 flex items-center gap-1 text-[9px] font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded uppercase w-fit">
                    <i data-lucide="tag" class="w-3 h-3"></i>
                    <span>OFERTA <span id="item-oferta-pct-${currentItemId}">0</span>%</span>
                </div>
            </div>
        </td>
        <td class="px-4 py-3 text-center">
            <input type="number" name="items[${currentItemId}][cantidad]" value="${item?.cantidad || 1}" min="1" class="w-20 bg-white border border-slate-200 rounded-lg py-2 px-3 text-sm text-center outline-none focus:border-neon-green" oninput="actualizarSubtotalItem(${currentItemId})">
        </td>
        <td class="px-4 py-3 text-right">
            <input type="number" name="items[${currentItemId}][precio_unitario]" id="item-precio-${currentItemId}" value="${item?.precio_unitario || 0}" step="0.01" min="0" class="w-28 bg-white border border-slate-200 rounded-lg py-2 px-3 text-sm text-right outline-none focus:border-neon-green" oninput="actualizarSubtotalItem(${currentItemId})">
        </td>
        <td class="px-4 py-3 text-center">
            <input type="number" name="items[${currentItemId}][descuento_porcentaje]" value="${item?.descuento_porcentaje || 0}" step="0.01" min="0" max="100" class="w-20 bg-white border border-slate-200 rounded-lg py-2 px-3 text-sm text-center outline-none focus:border-neon-green" oninput="actualizarSubtotalItem(${currentItemId})">
        </td>
        <td class="px-4 py-3 text-right font-bold text-slate-700" data-role="subtotal">$0.00</td>
        <td class="px-4 py-3 text-center iva-cell" style="width: 140px;">
            ${typeof IVA_UI !== 'undefined' && typeof IVA_UI.renderRadio === 'function'
                ? IVA_UI.renderRadio({ id: currentItemId, nombre: item?.descripcion || '', iva_porcentaje: ivaPctNum, aplica_iva: aplicaIvaNum }, `items[${currentItemId}]`)
                : ''}
        </td>
        <td class="px-4 py-3 text-right font-bold text-slate-700" data-role="total">$0.00</td>
        <td class="px-4 py-3 text-center">
            <button type="button" onclick="eliminarItemPresupuesto(${currentItemId})" class="p-2 bg-red-100 hover:bg-red-500 hover:text-black text-red-600 rounded-lg transition-all" title="Eliminar"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
        </td>
    `;
    tbody.appendChild(row);

    const tipoSelect = row.querySelector(`select[name="items[${currentItemId}][tipo_item]"]`);
    tipoSelect.value = item?.tipo_item || 'PRODUCTO';

    if (item?.producto_id) {
        document.getElementById(`item-producto-${currentItemId}`).value = item.producto_id;
        const productos = await cargarProductosPresupuesto();
        const prod = productos.find(p => parseInt(p.id, 10) === parseInt(item.producto_id, 10));
        if (prod) {
            document.getElementById(`item-producto-search-${currentItemId}`).value = prod.nombre;
        }
    }

    document.getElementById(`item-descripcion-${currentItemId}`).value = item?.descripcion || '';
    row.querySelector(`input[name="items[${currentItemId}][cantidad]"]`).value = item?.cantidad || 1;
    document.getElementById(`item-precio-${currentItemId}`).value = item?.precio_unitario || 0;
    row.querySelector(`input[name="items[${currentItemId}][descuento_porcentaje]"]`).value = item?.descuento_porcentaje || 0;

    const ivaPctHidden = row.querySelector(`input[name="items[${currentItemId}][iva_porcentaje]"]`);
    if (ivaPctHidden) {
        ivaPctHidden.value = ivaPctNum;
    }

    const toggleGroup = row.querySelector('.iva-toggle-group');
    if (toggleGroup && typeof IVA_UI !== 'undefined') {
        IVA_UI.setValue(toggleGroup, String(aplicaIvaNum));
    }

    actualizarTipoItem(tipoSelect, currentItemId);
    actualizarSubtotalItem(currentItemId);
    if (window.lucide) {
        lucide.createIcons();
    }
}

async function agregarItemPresupuesto(item = null) {
    itemCounter++;
    await agregarItemPresupuestoConId(item || {
        tipo_item: 'PRODUCTO',
        cantidad: 1,
        precio_unitario: 0,
        descuento_porcentaje: 0,
        aplica_iva: 0,
        iva_porcentaje: CONFIG_IVA_DEFAULT
    }, itemCounter);
}

async function mostrarDropdownProductos(itemId) {
    const productos = await cargarProductosPresupuesto();
    renderizarDropdownProductos(itemId, productos);
}

async function filtrarProductosPresupuesto(itemId, term) {
    const productos = await cargarProductosPresupuesto();
    const termLower = (term || '').toLowerCase().trim();
    if (!termLower) {
        renderizarDropdownProductos(itemId, productos);
        document.getElementById(`item-producto-${itemId}`).value = '';
        return;
    }
    const filtrados = productos.filter(p => (p.nombre || '').toLowerCase().includes(termLower) || (p.codigo || '').toLowerCase().includes(termLower) || (p.marca || '').toLowerCase().includes(termLower));
    renderizarDropdownProductos(itemId, filtrados);
}

function renderizarDropdownProductos(itemId, productos) {
    const searchInput = document.getElementById(`item-producto-search-${itemId}`);
    if (!searchInput) {
        return;
    }
    const existingFloating = document.getElementById(`item-producto-dropdown-float-${itemId}`);
    if (existingFloating) {
        existingFloating.remove();
    }
    const rect = searchInput.getBoundingClientRect();
    const dropdownWidth = Math.min(Math.max(rect.width, 520), Math.max(320, window.innerWidth - rect.left - 16));
    const alturaMax = Math.min(300, Math.max(150, window.innerHeight - rect.bottom - 20));

    const dropdown = document.createElement('div');
    dropdown.id = `item-producto-dropdown-float-${itemId}`;
    dropdown.style.cssText = `position:fixed;top:${rect.bottom + 4}px;left:${rect.left}px;width:${dropdownWidth}px;max-height:${alturaMax}px;overflow-y:auto;z-index:100000;background:white;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.15);`;

    if (!productos || productos.length === 0) {
        dropdown.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs italic">Sin resultados</div>';
        document.body.appendChild(dropdown);
        return;
    }

    dropdown.innerHTML = productos.map(p => {
        const enOferta = parseInt(p.en_oferta_vigente, 10) === 1;
        const precioBase = parseFloat(p.precio || 0);
        const precioFinal = parseFloat(p.precio_final || p.precio);
        return `<div class="p-3 hover:bg-emerald-50 cursor-pointer border-b border-slate-100 last:border-0 flex justify-between items-center transition-colors" onclick="seleccionarProductoDesdeDropdown(${itemId}, ${p.id})">
            <div class="flex-1 min-w-0">
                <div class="font-bold text-xs text-slate-800 uppercase truncate">${p.nombre}</div>
                <div class="text-[10px] text-slate-400 font-mono mt-0.5">${p.codigo || ''} ${p.marca ? '· ' + p.marca : ''} · Stock: ${parseInt(p.stock || 0, 10)}</div>
            </div>
            <div class="ml-3 font-bold text-navy-blue text-sm">$${(enOferta ? precioFinal : precioBase).toLocaleString('es-CO', { minimumFractionDigits: 2 })}</div>
        </div>`;
    }).join('');
    document.body.appendChild(dropdown);
}

async function seleccionarProductoDesdeDropdown(itemId, productoId) {
    const productos = await cargarProductosPresupuesto();
    const p = productos.find(prod => parseInt(prod.id, 10) === parseInt(productoId, 10));
    if (!p) {
        return;
    }
    const enOferta = parseInt(p.en_oferta_vigente, 10) === 1;
    const precioBase = parseFloat(p.precio || 0);
    const precioFinal = enOferta ? parseFloat(p.precio_final) : precioBase;

    document.getElementById(`item-producto-${itemId}`).value = p.id;
    document.getElementById(`item-producto-search-${itemId}`).value = p.nombre;
    document.getElementById(`item-descripcion-${itemId}`).value = p.nombre;
    document.getElementById(`item-precio-${itemId}`).value = precioFinal;

    const floatDropdown = document.getElementById(`item-producto-dropdown-float-${itemId}`);
    if (floatDropdown) {
        floatDropdown.remove();
    }
    actualizarSubtotalItem(itemId);
}

function actualizarTipoItem(select, itemId) {
    const tipo = select.value;
    const searchInput = document.getElementById(`item-producto-search-${itemId}`);
    const dropdown = document.getElementById(`item-producto-dropdown-${itemId}`);
    const descripcionInput = document.getElementById(`item-descripcion-${itemId}`);
    const precioInput = document.getElementById(`item-precio-${itemId}`);

    if (tipo === 'SERVICIO') {
        if (searchInput) {
            searchInput.classList.add('hidden');
        }
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
        const floatDd = document.getElementById(`item-producto-dropdown-float-${itemId}`);
        if (floatDd) {
            floatDd.remove();
        }
        descripcionInput.classList.remove('hidden');
        descripcionInput.required = true;
        precioInput.readOnly = false;
        precioInput.classList.remove('bg-slate-100', 'cursor-not-allowed');
        document.getElementById(`item-producto-${itemId}`).value = '';
    } else {
        if (searchInput) {
            searchInput.classList.remove('hidden');
        }
        descripcionInput.classList.add('hidden');
        descripcionInput.required = false;
        precioInput.readOnly = true;
        precioInput.classList.add('bg-slate-100', 'cursor-not-allowed');
    }
    actualizarSubtotalItem(itemId);
}

function actualizarSubtotalItem(itemId) {
    const row = document.querySelector(`#presupuesto-items-body tr[data-item-id="${itemId}"]`);
    if (!row) {
        return;
    }

    const cantidad = parseFloat(row.querySelector(`input[name="items[${itemId}][cantidad]"]`)?.value) || 0;
    const precio = parseFloat(row.querySelector(`input[name="items[${itemId}][precio_unitario]"]`)?.value) || 0;
    const descuentoPct = parseFloat(row.querySelector(`input[name="items[${itemId}][descuento_porcentaje]"]`)?.value) || 0;
    const aplicaIva = parseInt(row.querySelector(`input[name="items[${itemId}][aplica_iva]"]`)?.value, 10) || 0;
    const pctInput = row.querySelector(`input[name="items[${itemId}][iva_porcentaje]"]`);
    let ivaPct = parseFloat(pctInput?.value) || 0;
    if (aplicaIva === 1 && ivaPct <= 0) {
        ivaPct = CONFIG_IVA_DEFAULT;
        if (pctInput) {
            pctInput.value = ivaPct;
        }
    }

    const calc = (typeof IVA_ITEM !== 'undefined' && typeof IVA_ITEM.calcItem === 'function')
        ? IVA_ITEM.calcItem(precio, cantidad, ivaPct, aplicaIva, descuentoPct)
        : {
            descuento_monto: (cantidad * precio) * (descuentoPct / 100),
            subtotal_linea: (cantidad * precio) - ((cantidad * precio) * (descuentoPct / 100)),
            iva_monto: aplicaIva === 1 ? ((cantidad * precio) - ((cantidad * precio) * (descuentoPct / 100))) * (ivaPct / 100) : 0,
            total_linea: ((cantidad * precio) - ((cantidad * precio) * (descuentoPct / 100))) + (aplicaIva === 1 ? ((cantidad * precio) - ((cantidad * precio) * (descuentoPct / 100))) * (ivaPct / 100) : 0)
        };

    const subtotalEl = row.querySelector('[data-role="subtotal"]');
    const totalEl = row.querySelector('[data-role="total"]');
    if (subtotalEl) {
        subtotalEl.textContent = '$' + calc.subtotal_linea.toLocaleString('es-CO', { minimumFractionDigits: 2 });
    }
    if (totalEl) {
        totalEl.textContent = '$' + calc.total_linea.toLocaleString('es-CO', { minimumFractionDigits: 2 });
    }

    row.querySelectorAll('input.item-hidden-calc').forEach(el => el.remove());
    const crearHidden = (field, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = `items[${itemId}][${field}]`;
        input.value = Number(value).toFixed(2);
        input.classList.add('item-hidden-calc');
        row.appendChild(input);
    };
    crearHidden('subtotal', calc.subtotal_linea);
    crearHidden('iva_monto', calc.iva_monto);
    crearHidden('total', calc.total_linea);
    crearHidden('descuento_monto', calc.descuento_monto);

    actualizarTotalesPresupuesto();
}

function actualizarTotalesPresupuesto() {
    const items = [];
    let algunIvaActivo = false;
    let tasaActiva = CONFIG_IVA_DEFAULT;

    document.querySelectorAll('#presupuesto-items-body tr[data-item-id]').forEach(row => {
        const itemId = row.dataset.itemId;
        const precio = parseFloat(row.querySelector(`input[name="items[${itemId}][precio_unitario]"]`)?.value) || 0;
        const cantidad = parseFloat(row.querySelector(`input[name="items[${itemId}][cantidad]"]`)?.value) || 0;
        const descuentoPct = parseFloat(row.querySelector(`input[name="items[${itemId}][descuento_porcentaje]"]`)?.value) || 0;
        const aplicaIva = parseInt(row.querySelector(`input[name="items[${itemId}][aplica_iva]"]`)?.value, 10) || 0;
        const pctRaw = parseFloat(row.querySelector(`input[name="items[${itemId}][iva_porcentaje]"]`)?.value) || 0;
        const ivaPct = aplicaIva === 1 ? (pctRaw > 0 ? pctRaw : CONFIG_IVA_DEFAULT) : 0;

        if (aplicaIva === 1) {
            algunIvaActivo = true;
            if (ivaPct > 0) {
                tasaActiva = ivaPct;
            }
        }

        items.push({
            precio,
            cantidad,
            descuento_porcentaje: descuentoPct,
            iva_porcentaje: ivaPct,
            aplica_iva: aplicaIva
        });
    });

    const resumen = (typeof IVA_ITEM !== 'undefined' && typeof IVA_ITEM.calcResumen === 'function')
        ? IVA_ITEM.calcResumen(items)
        : { subtotal_bruto: 0, base_imponible: 0, iva_total: 0, total_pagar: 0 };

    const setText = (id, value) => {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = '$' + Number(value).toLocaleString('es-CO', { minimumFractionDigits: 2 });
        }
    };
    const setValue = (id, value) => {
        const el = document.getElementById(id);
        if (el) {
            el.value = Number(value).toFixed(2);
        }
    };

    const pctDisplay = document.getElementById('presupuesto-iva-percent-display');
    if (pctDisplay) {
        pctDisplay.textContent = algunIvaActivo ? tasaActiva : 0;
    }

    const ivaActivoInput = document.getElementById('presupuesto-iva-activo');
    if (ivaActivoInput) {
        ivaActivoInput.value = algunIvaActivo ? '1' : '0';
    }
    const tasaIvaInput = document.getElementById('presupuesto-tasa-iva');
    if (tasaIvaInput) {
        tasaIvaInput.value = tasaActiva;
    }

    setText('presupuesto-subtotal-display', resumen.subtotal_bruto);
    setText('presupuesto-base-imponible-display', resumen.base_imponible);
    setText('presupuesto-iva-display', resumen.iva_total);
    setText('presupuesto-total-display', resumen.total_pagar);

    setValue('presupuesto-subtotal', resumen.subtotal_bruto);
    setValue('presupuesto-base-imponible', resumen.base_imponible);
    setValue('presupuesto-iva-monto', resumen.iva_total);
    setValue('presupuesto-total', resumen.total_pagar);
}

function eliminarItemPresupuesto(itemId) {
    const row = document.querySelector(`tr[data-item-id="${itemId}"]`);
    if (row) {
        row.remove();
    }
    const remainingRows = document.querySelectorAll('#presupuesto-items-body tr[data-item-id]');
    itemCounter = remainingRows.length;
    if (itemCounter === 0) {
        document.getElementById('presupuesto-items-body').innerHTML = '<tr id="empty-items-row"><td colspan="10" class="px-4 py-16 text-center text-slate-400 italic">No hay items agregados</td></tr>';
    }
    actualizarTotalesPresupuesto();
}

window.onIvaItemChange = (itemId) => {
    actualizarSubtotalItem(itemId);
};

async function guardarPresupuesto(estado) {
    actualizarTotalesPresupuesto();

    const placa = document.getElementById('presupuesto-vehiculo-placa').value.trim();
    const marca = document.getElementById('presupuesto-vehiculo-marca').value.trim();
    const modelo = document.getElementById('presupuesto-vehiculo-modelo').value.trim();
    const anio = document.getElementById('presupuesto-vehiculo-anio').value.trim();
    const color = document.getElementById('presupuesto-vehiculo-color').value.trim();

    if ((marca || modelo || anio || color) && !placa) {
        AppUtils.showToast('Debe indicar la PLACA del vehículo cuando completa marca, modelo, año o color', 'error');
        document.getElementById('presupuesto-vehiculo-placa').focus();
        return;
    }

    const form = document.getElementById('formPresupuesto');
    const formData = new FormData(form);
    formData.set('estado', estado);

    const filasItems = document.querySelectorAll('#presupuesto-items-body tr[data-item-id]');
    let itemsValidos = 0;

    filasItems.forEach(fila => {
        const itemId = fila.dataset.itemId;
        const productoId = (fila.querySelector(`input[name="items[${itemId}][producto_id]"]`)?.value || '').trim();
        const descripcion = (fila.querySelector(`input[name="items[${itemId}][descripcion]"]`)?.value || '').trim();
        const cantidad = parseInt(fila.querySelector(`input[name="items[${itemId}][cantidad]"]`)?.value || '0', 10) || 0;

        if (cantidad > 0 && (productoId !== '' || descripcion !== '')) {
            itemsValidos++;
        } else {
            fila.remove();
            for (const key of Array.from(formData.keys())) {
                if (key.startsWith(`items[${itemId}]`)) {
                    formData.delete(key);
                }
            }
        }
    });

    if (itemsValidos === 0) {
        AppUtils.showToast('Debe agregar al menos un item con descripción o producto', 'error');
        return;
    }

    const btn = form.querySelector(`button[onclick="guardarPresupuesto('${estado}')"]`);
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader" class="w-4 h-4 animate-spin"></i> Guardando...';

    try {
        const editId = document.getElementById('presupuesto-id').value;
        const res = await fetch(`${URLROOT}/presupuesto/${editId ? 'actualizar/' + editId : 'guardar'}`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: formData
        });
        const result = await res.json();

        if (result.success) {
            const idGuardado = result.presupuesto_id || parseInt(editId, 10) || null;
            AppUtils.showToast(result.mensaje, 'success');
            cerrarModalPresupuesto();
            cargarPresupuestos(presupuestosPage);
            actualizarStats();
            if (estado === 'ENVIADO' && idGuardado) {
                await enviarPresupuestoEmail(idGuardado, true);
            }
        } else {
            AppUtils.showToast(result.mensaje || 'Error al guardar', 'error');
        }
    } catch (e) {
        AppUtils.showToast('Error de conexión', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
        if (window.lucide) {
            lucide.createIcons();
        }
    }
}

async function abrirModalEditar(presupuesto) {
    document.getElementById('presupuestoModal').classList.remove('hidden');
    document.querySelectorAll('#formPresupuesto input.item-hidden-calc').forEach(el => el.remove());

    document.getElementById('presupuestoModalTitle').textContent = `Editar Presupuesto ${presupuesto.numero || ''}`;
    document.getElementById('presupuesto-id').value = presupuesto.id;
    document.getElementById('presupuesto-estado').value = presupuesto.estado;
    document.getElementById('presupuesto-tasa-iva').value = Number(presupuesto.tasa_iva ?? CONFIG_IVA_DEFAULT) || CONFIG_IVA_DEFAULT;
    document.getElementById('presupuesto-iva-activo').value = (parseInt(presupuesto.iva_activo, 10) === 1) ? '1' : '0';

    document.getElementById('presupuesto-cliente-id').value = presupuesto.cliente_id || '';
    document.getElementById('presupuesto-cliente-cedula').value = presupuesto.cliente_cedula || '';
    document.getElementById('presupuesto-cliente-nombre').value = presupuesto.cliente_nombre || '';
    document.getElementById('presupuesto-cliente-telefono').value = presupuesto.cliente_telefono || '';
    document.getElementById('presupuesto-cliente-email').value = presupuesto.cliente_email || '';
    document.getElementById('presupuesto-cliente-direccion').value = presupuesto.cliente_direccion || '';
    document.getElementById('presupuesto-vehiculo-placa').value = presupuesto.vehiculo_placa || '';
    document.getElementById('presupuesto-vehiculo-marca').value = presupuesto.vehiculo_marca || '';
    document.getElementById('presupuesto-vehiculo-modelo').value = presupuesto.vehiculo_modelo || '';
    document.getElementById('presupuesto-vehiculo-anio').value = presupuesto.vehiculo_anio || '';
    document.getElementById('presupuesto-vehiculo-color').value = presupuesto.vehiculo_color || '';
    document.getElementById('presupuesto-fecha-emision').value = presupuesto.fecha_emision || new Date().toISOString().split('T')[0];
    document.getElementById('presupuesto-validez-dias').value = presupuesto.validez_dias || 30;
    document.getElementById('presupuesto-observaciones').value = presupuesto.observaciones || '';
    document.getElementById('presupuesto-condiciones').value = presupuesto.condiciones || '';

    ocultarCamposVehiculo(false);

    const tbody = document.getElementById('presupuesto-items-body');
    tbody.innerHTML = '';
    itemCounter = 0;

    await cargarProductosPresupuesto();

    const itemsValidos = (presupuesto.items || []).filter(it => {
        const desc = String(it.descripcion || '').trim();
        const prodId = it.producto_id;
        return desc !== '' || (prodId !== null && prodId !== undefined && prodId !== 0 && prodId !== '0');
    });

    if (itemsValidos.length > 0) {
        for (let i = 0; i < itemsValidos.length; i++) {
            itemCounter = i + 1;
            await agregarItemPresupuestoConId(itemsValidos[i], itemCounter);
        }
    } else {
        tbody.innerHTML = '<tr id="empty-items-row"><td colspan="10" class="px-4 py-16 text-center text-slate-400 italic">No hay items agregados</td></tr>';
    }

    actualizarTotalesPresupuesto();
    if (window.lucide) {
        lucide.createIcons();
    }
    cargarSugerenciasClientes();
    document.dispatchEvent(new Event('modalOpened'));
}

function abrirModalRepuestos() {
    abrirModalCrear();
    document.getElementById('presupuestoModalTitle').textContent = 'Nuevo Presupuesto de Repuestos';
    ocultarCamposVehiculo(true);
}

function ocultarCamposVehiculo(ocultar) {
    document.querySelectorAll('[data-vehiculo-field]').forEach(el => {
        el.style.display = ocultar ? 'none' : '';
    });
}

async function enviarPresupuestoEmail(id, skipModal = false) {
    try {
        AppUtils.showLoading('Cargando datos del cliente...');
        const res = await fetch(`${URLROOT}/presupuesto/obtener/${id}`);
        const result = await res.json();
        AppUtils.hideLoading();
        if (!result.success || !result.data) {
            AppUtils.showToast('No se pudo cargar el presupuesto', 'error');
            return;
        }
        const p = result.data;
        const emailCliente = (p.cliente_email || '').trim();
        const nombreCliente = (p.cliente_nombre || '').trim();

        if (skipModal) {
            if (!emailCliente) {
                AppUtils.showToast('Guardado como ENVIADO. El cliente no tiene email registrado.', 'warning');
                return;
            }
            const resEnv = await fetch(`${URLROOT}/presupuesto/enviarEmail/${id}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({ destinatario_email: emailCliente, destinatario_nombre: nombreCliente })
            });
            const resultEnv = await resEnv.json();
            AppUtils.showToast(resultEnv.success ? 'Presupuesto guardado y enviado por email' : (resultEnv.mensaje || 'Falló el envío'), resultEnv.success ? 'success' : 'warning');
            return;
        }

        const { value: formValues } = await AppAlert.fire({
            title: 'Enviar Presupuesto por Email',
            html: `<div class="text-left space-y-3 pt-2">
                <input type="email" id="email-destinatario" class="app-alert-input w-full text-sm" value="${emailCliente.replace(/"/g, '&quot;')}" required>
                <input type="text" id="email-nombre" class="app-alert-input w-full text-sm" value="${nombreCliente.replace(/"/g, '&quot;')}">
            </div>`,
            showCancelButton: true,
            confirmButtonText: 'ENVIAR',
            preConfirm: () => {
                const email = document.getElementById('email-destinatario').value.trim();
                const nombre = document.getElementById('email-nombre').value.trim();
                if (!email || !AppValidation.isValidEmail(email)) {
                    AppAlert.showValidationMessage('Ingrese un email válido');
                    return false;
                }
                return { email, nombre };
            }
        });
        if (!formValues) {
            return;
        }
        const resEnv = await fetch(`${URLROOT}/presupuesto/enviarEmail/${id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ destinatario_email: formValues.email, destinatario_nombre: formValues.nombre })
        });
        const resultEnv = await resEnv.json();
        AppUtils.showToast(resultEnv.mensaje || 'Enviado', resultEnv.success ? 'success' : 'error');
        cargarPresupuestos(presupuestosPage);
        actualizarStats();
    } catch (e) {
        AppUtils.hideLoading();
        AppUtils.showToast('Error al enviar email', 'error');
    }
}

async function generarPDFPresupuesto(id) {
    const res = await fetch(`${URLROOT}/presupuesto/pdf/${id}`);
    const result = await res.json();
    if (result.success) {
        window.open(result.pdf_url, '_blank');
    } else {
        AppUtils.showToast(result.mensaje || 'Error al generar PDF', 'error');
    }
}

async function cambiarEstadoPresupuesto(id, estado) {
    const res = await fetch(`${URLROOT}/presupuesto/cambiarEstado/${id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify({ estado })
    });
    const result = await res.json();
    AppUtils.showToast(result.mensaje || 'Actualizado', result.success ? 'success' : 'error');
    cargarPresupuestos(presupuestosPage);
    actualizarStats();
}

async function eliminarPresupuesto(id) {
    const res = await fetch(`${URLROOT}/presupuesto/eliminar/${id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN }
    });
    const data = await res.json();
    AppUtils.showToast(data.mensaje || 'Eliminado', data.success ? 'success' : 'error');
    cargarPresupuestos(presupuestosPage);
    actualizarStats();
}

async function activarPresupuestoDesdeTabla(id) {
    const res = await fetch(`${URLROOT}/presupuesto/activar/${id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN }
    });
    const result = await res.json();
    AppUtils.showToast(result.mensaje || 'Activado', result.success ? 'success' : 'error');
    cargarPresupuestos(presupuestosPage);
    actualizarStats();
}

async function liberarInventarioDesdeTabla(id) {
    const res = await fetch(`${URLROOT}/presupuesto/liberarInventario/${id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify({ motivo: 'CANCELACION_MANUAL' })
    });
    const result = await res.json();
    AppUtils.showToast(result.mensaje || 'Liberado', result.success ? 'success' : 'error');
    cargarPresupuestos(presupuestosPage);
    actualizarStats();
}

async function resetearPresupuestoDesdeTabla(id, numero) {
    const res = await fetch(`${URLROOT}/presupuesto/resetear/${id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify({ estado_destino: 'BORRADOR', motivo: 'RESET_MANUAL_' + numero })
    });
    const result = await res.json();
    AppUtils.showToast(result.mensaje || 'Reseteado', result.success ? 'success' : 'error');
    cargarPresupuestos(presupuestosPage);
    actualizarStats();
}

async function convertirPresupuestoAVenta(id) {
    const row = document.querySelector(`#presupuestos-body tr[data-id="${id}"]`);
    const totalText = row?.querySelector('td:nth-child(5)')?.textContent || '0';
    const total = parseFloat(String(totalText).replace('$', '').replace(/\./g, '').replace(',', '.')) || 0;
    const res = await fetch(`${URLROOT}/presupuesto/convertirAVenta/${id}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify({ datos_pago: { pago_efectivo: total, pago_transferencia: 0 } })
    });
    const result = await res.json();
    AppUtils.showToast(result.mensaje || 'Convertido', result.success ? 'success' : 'error');
    cargarPresupuestos(presupuestosPage);
    actualizarStats();
}

document.addEventListener('DOMContentLoaded', () => {
    cargarPresupuestos(1);
    if (window.lucide) {
        lucide.createIcons();
    }
    if (typeof IVA_UI !== 'undefined') {
        IVA_UI.init();
    }
    const urlParams = new URLSearchParams(window.location.search);
    const editId = urlParams.get('edit');
    if (editId) {
        window.history.replaceState({}, document.title, window.location.pathname);
        editarPresupuesto(editId);
    }
});

document.addEventListener('click', (e) => {
    document.querySelectorAll('[id^="item-producto-dropdown-float-"]').forEach(dd => {
        const itemId = dd.id.replace('item-producto-dropdown-float-', '');
        const searchInput = document.getElementById(`item-producto-search-${itemId}`);
        if (searchInput && !searchInput.contains(e.target) && !dd.contains(e.target)) {
            dd.remove();
        }
    });
    const ddCli = document.getElementById('cliente-dropdown-float');
    const inCli = document.getElementById('presupuesto-cliente-nombre');
    if (ddCli && inCli && !inCli.contains(e.target) && !ddCli.contains(e.target)) {
        ddCli.remove();
    }
    const ddCed = document.getElementById('cliente-dropdown-float-cedula');
    const inCed = document.getElementById('presupuesto-cliente-cedula');
    if (ddCed && inCed && !inCed.contains(e.target) && !ddCed.contains(e.target)) {
        ddCed.remove();
    }
});
</script>