<?php if (!defined('URLROOT')) exit('No direct script access allowed'); ?>
<style>
    #clientes-view table th,
    #clientes-view #tableBody td {
        padding-top: 7px !important;
        padding-bottom: 7px !important;
        padding-left: 14px !important;
        padding-right: 14px !important;
        line-height: 1.2 !important;
        vertical-align: middle !important;
    }
    #clientes-view #tableBody td p,
    #clientes-view #tableBody td div,
    #clientes-view #tableBody td span {
        line-height: 1.2 !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
    }
    #clientes-view #tableBody button {
        padding: 5px !important;
    }
</style>

<div id="clientes-view" class="container mx-auto px-4 sm:px-6 py-3 space-y-3">
    <!-- Encabezado compacto -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-navy-blue tracking-tight leading-tight"><?php echo htmlspecialchars($data['titulo'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="text-slate-500 text-xs">Gestión centralizada de la base de datos de clientes.</p>
        </div>
        <button type="button" id="btnOpenModal" class="bg-neon-green text-black font-black px-4 py-2 rounded-xl flex items-center gap-2 transition-all hover:brightness-95 active:scale-[0.98] shadow-xs uppercase tracking-wider text-xs <?php echo (s($data['user_role']) !== 'ADMINISTRADOR') ? 'hidden' : ''; ?>">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            NUEVO CLIENTE
        </button>
    </div>

    <!-- Barra de búsqueda y contador compacta -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center">
        <div class="lg:col-span-8 relative">
            <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
            <input type="text" id="searchClient" placeholder="Buscar por nombre, identificación o teléfono..."
                class="w-full h-9 bg-white border border-slate-200 rounded-xl pl-9 pr-3 text-xs sm:text-sm text-slate-700 placeholder-slate-400 outline-none focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all shadow-2xs">
        </div>
        <div class="lg:col-span-4 flex items-center gap-2">
            <div class="flex-1 h-9 flex items-center justify-between text-slate-500 text-xs bg-white border border-slate-200 rounded-xl px-3 shadow-2xs">
                <div class="flex items-center gap-1.5 font-semibold">
                    <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>Total:</span>
                </div>
                <strong id="totalCount" class="text-navy-blue text-sm font-black font-mono">0</strong>
            </div>
            <select id="limitSelector" title="Registros por página" class="h-9 bg-white border border-slate-200 rounded-xl px-2.5 text-xs font-bold text-navy-blue outline-none focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 shadow-2xs cursor-pointer">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
        </div>
    </div>

    <!-- Contenedor de Tabla Compacta -->
    <div class="glass-card rounded-2xl overflow-hidden shadow-md border border-slate-200/80 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-slate-200 text-[20px] font-black uppercase tracking-widest">
                        <th class="whitespace-nowrap">ID / Identificación</th>
                        <th>Nombre Completo</th>
                        <th>Contacto</th>
                        <th>Ubicación</th>
                        <th class="text-right whitespace-nowrap">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tableBody" class="divide-y divide-slate-100 text-xs text-slate-700">
                    <tr id="loadingRow">
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400 italic tracking-wider animate-pulse font-medium text-xs">CARGANDO BASE DE DATOS...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pie de Tabla Compacto -->
        <div class="px-4 py-2 bg-slate-50 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-2">
            <div class="text-[11px] font-bold text-slate-500">
                Mostrando <span id="startIndex" class="text-slate-700 font-mono">0</span> – <span id="endIndex" class="text-slate-700 font-mono">0</span> de <span id="totalItemsDisplay" class="text-slate-700 font-mono">0</span> clientes
            </div>
            <div class="flex items-center gap-1.5" id="paginationControls"></div>
        </div>
    </div>
</div>

<!-- Modal de Registro / Edición -->
<div id="clientModal" class="fixed inset-0 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden border border-slate-200 max-h-[92vh] flex flex-col">
        <div class="px-5 py-3 border-b border-slate-800 flex justify-between items-center bg-navy-blue shrink-0">
            <h2 id="modalTitle" class="text-sm sm:text-base font-extrabold text-white uppercase tracking-wider">Registrar Cliente</h2>
            <button type="button" id="btnCloseModal" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="formCliente" class="p-4 sm:p-5 space-y-3 overflow-y-auto text-xs sm:text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="clientId" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">ID Fiscal / Cédula</label>
                    <input type="text" name="id" id="clientId" required placeholder="Ej: 12345678"
                        class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 font-mono outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all uppercase">
                </div>
                <div>
                    <label for="clientPhone" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Teléfono</label>
                    <input type="text" name="telefono" id="clientPhone" required placeholder="0412..."
                        class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 font-mono outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all">
                </div>
            </div>

            <div>
                <label for="clientName" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Nombre o Razón Social</label>
                <input type="text" name="nombre" id="clientName" required placeholder="Nombre completo"
                    class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all uppercase">
            </div>

            <div>
                <label for="clientEmail" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Email</label>
                <input type="email" name="email" id="clientEmail" placeholder="correo@ejemplo.com"
                    class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all">
            </div>

            <div>
                <label for="clientAddress" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Dirección Corta</label>
                <textarea name="direccion" id="clientAddress" rows="2" placeholder="Ciudad o dirección específica"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2 px-3 text-xs text-slate-700 outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all resize-none uppercase"></textarea>
            </div>

            <!-- Sección de Vehículo (Opcional) -->
            <div class="border-t border-slate-200 pt-3">
                <h3 class="text-[11px] font-black text-slate-600 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <i data-lucide="car" class="w-3.5 h-3.5 text-navy-blue"></i>
                    Datos del Vehículo (Opcional)
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label for="clientVehiculoPlaca" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Placa</label>
                        <input type="text" name="vehiculo_placa" id="clientVehiculoPlaca" placeholder="ABC123"
                            class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 font-mono outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all uppercase">
                    </div>
                    <div>
                        <label for="clientVehiculoMarca" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Marca</label>
                        <input type="text" name="vehiculo_marca" id="clientVehiculoMarca" placeholder="Toyota"
                            class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all uppercase">
                    </div>
                    <div>
                        <label for="clientVehiculoModelo" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Modelo</label>
                        <input type="text" name="vehiculo_modelo" id="clientVehiculoModelo" placeholder="Corolla"
                            class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all uppercase">
                    </div>
                    <div>
                        <label for="clientVehiculoAnio" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Año</label>
                        <input type="number" name="vehiculo_anio" id="clientVehiculoAnio" placeholder="2020" min="1900" max="2099"
                            class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 font-mono outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all">
                    </div>
                    <div class="col-span-2">
                        <label for="clientVehiculoColor" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Color</label>
                        <input type="text" name="vehiculo_color" id="clientVehiculoColor" placeholder="Blanco"
                            class="w-full h-9 bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs text-slate-700 outline-none focus:bg-white focus:border-neon-green focus:ring-2 focus:ring-neon-green/20 transition-all uppercase">
                    </div>
                </div>
            </div>

            <div class="pt-3 flex gap-2.5 border-t border-slate-100">
                <button type="button" id="btnCancel" class="flex-1 h-9 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 transition-all uppercase text-[11px] tracking-wider">
                    Cancelar
                </button>
                <button type="submit" id="btnSave" class="flex-1 h-9 bg-neon-green text-black font-black rounded-xl hover:brightness-95 active:scale-[0.98] transition-all uppercase text-[11px] tracking-wider flex items-center justify-center gap-1.5">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

<script src="<?php echo URL_JS; ?>clientes.js"></script>