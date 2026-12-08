<div class="container mx-auto p-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-navy-blue tracking-tight"><?php echo $data['titulo']; ?></h1>
            <p class="text-gray-400 mt-1">Control de stock, repuestos y servicios del taller.</p>
        </div>
        <?php if($_SESSION['user_role'] === 'ADMINISTRADOR'): ?>
        <button id="btnOpenModal" class="bg-neon-green text-black font-black px-6 py-3 rounded-xl flex items-center gap-2 transition-all transform hover:scale-[1.05] active:scale-95 shadow-lg shadow-neon-green/40 uppercase tracking-widest text-xs">
            <i data-lucide="plus-circle"></i>
            NUEVO PRODUCTO
        </button>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="md:col-span-2 relative">
            <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-500"></i>
            <input type="text" id="searchInventory" placeholder="Filtrar por nombre, categoría o SKU..." 
                class="w-full bg-white border border-slate-200 rounded-xl py-4 pl-12 pr-4 text-slate-700 outline-none focus:border-neon-green transition-all shadow-sm">
        </div>
        <div class="flex items-center gap-4">
            <div class="flex-1 hidden md:flex items-center justify-between text-slate-500 text-sm bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-sm h-full">
                <div class="flex items-center gap-2">
                    <i data-lucide="box" class="w-4 h-4 text-slate-400"></i>
                    <span>Total:</span>
                </div>
                <strong id="totalCount" class="text-navy-blue text-lg"><?php echo $data['total_items'] ?? 0; ?></strong>
            </div>
            <div class="relative">
                <select id="limitSelector" class="appearance-none bg-white border border-slate-200 rounded-xl py-4 px-6 text-sm font-bold text-navy-blue outline-none focus:border-neon-green shadow-sm cursor-pointer">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <i data-lucide="chevron-down" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
            </div>
        </div>
    </div>

    <div class="glass-card rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table id="inventoryTable" class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] font-black uppercase tracking-widest border-b border-slate-100">
                        <th class="px-3 py-3">Imagen</th>
                        <th class="px-3 py-3">Código</th>
                        <th class="px-3 py-3">Producto</th>
                        <th class="px-3 py-3">Marca</th>
                        <th class="px-3 py-3">Categoría</th>
                        <th class="px-3 py-3">Condición</th>
                        <th class="px-3 py-3">Stock</th>
                        <th class="px-3 py-3 text-right">Precio</th>
                        <th class="px-3 py-3 text-center">Catálogo</th>
                        <th class="px-3 py-3 text-center">Oferta</th>
                        <th class="px-3 py-3 text-center">Estado</th>
                        <th class="px-3 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tableBody" class="divide-y divide-slate-100 text-sm text-slate-600">
                    <tr>
                        <td colspan="12" class="px-4 py-16 text-center text-slate-400 italic animate-pulse">SINCRONIZANDO INVENTARIO...</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <!-- Paginación Manual -->
        <div class="px-6 py-3 bg-white border-t border-slate-100 flex flex-col md:flex-row justify-between items-center gap-3">
            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                Mostrando <span id="startIndex">0</span> - <span id="endIndex">0</span> de <span id="totalItemsDisplay">0</span> productos
            </div>
            <div class="flex items-center gap-2" id="paginationControls">
                <!-- Los botones de navegación se generan dinámicamente -->
            </div>
        </div>
    </div>
</div>

<!-- Modal Producto -->
<div id="inventoryModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4 z-50 hidden overflow-y-auto">
    <div class="bg-white w-full max-w-3xl rounded-3xl shadow-2xl overflow-hidden my-auto">
        <div class="p-4 sm:p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50 sticky top-0 z-10">
            <h2 id="modalTitle" class="text-lg sm:text-xl font-bold text-navy-blue uppercase tracking-wider">Registrar Producto</h2>
            <button id="btnCloseModal" class="text-gray-500 hover:text-navy-blue"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        
        <form id="formInventory" class="p-4 sm:p-6 space-y-5" enctype="multipart/form-data">
            <input type="hidden" name="id" id="prodId">
            
            <!-- Sección: Imagen -->
            <div class="flex flex-col sm:flex-row items-center gap-4">
                <div class="relative group cursor-pointer shrink-0" onclick="document.getElementById('fileInput').click()">
                    <div id="imagePreview" class="w-28 h-28 sm:w-32 sm:h-32 bg-slate-100 rounded-2xl border-2 border-dashed border-slate-200 flex items-center justify-center overflow-hidden group-hover:border-neon-green transition-all">
                        <i data-lucide="image" class="w-8 h-8 text-slate-300"></i>
                    </div>
                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity rounded-2xl">
                        <i data-lucide="upload" class="text-white w-6 h-6"></i>
                    </div>
                    <input type="file" name="imagen_archivo" id="fileInput" class="hidden" accept="image/*">
                </div>
                <div class="w-full">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1 ml-1">O pega una URL de imagen externa</label>
                    <input type="text" name="imagen" id="prodImagen" placeholder="https://ejemplo.com/imagen.jpg" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2 px-4 text-xs outline-none focus:border-neon-green transition-all">
                </div>
            </div>

            <!-- Sección: Datos principales (2 columnas en desktop) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Código</label>
                    <div class="relative">
                        <input type="text" name="codigo" id="prodCodigo" autocomplete="off"
                            placeholder="Ej: BOMGAS-001"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green uppercase transition-all">
                        <!-- Lista desplegable personalizada con scroll neón -->
                        <div id="codigoDropdown" class="hidden absolute top-full left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl overflow-hidden">
                            <div id="codigoDropdownList" class="max-h-48 overflow-y-auto custom-scrollbar-neon"></div>
                            <div id="codigoDropdownEmpty" class="hidden px-4 py-3 text-xs text-slate-400 italic text-center">Sin resultados</div>
                        </div>
                        <span id="codigoSugerencia" class="text-[10px] text-neon-green font-bold hidden ml-1"></span>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Marca</label>
                    <div class="relative">
                        <input type="text" name="marca" id="prodMarca" autocomplete="off"
                            placeholder="Buscar o escribir marca..."
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green uppercase transition-all">
                        <!-- Lista desplegable de marcas -->
                        <div id="marcaDropdown" class="hidden absolute top-full left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl overflow-hidden">
                            <div id="marcaDropdownList" class="max-h-48 overflow-y-auto custom-scrollbar-neon"></div>
                            <div id="marcaDropdownEmpty" class="hidden px-4 py-3 text-xs text-slate-400 italic text-center">Sin resultados</div>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Nombre del Producto / Servicio</label>
                <input type="text" name="nombre" id="prodNombre" required class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green uppercase transition-all">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Descripción</label>
                <textarea name="descripcion" id="prodDescripcion" rows="2"
                    placeholder="Descripción del producto o servicio..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green uppercase transition-all resize-none"></textarea>
            </div>

            <!-- Sección: Categoría, Condición y Visibilidad -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Categoría</label>
                    <select name="categoria" id="prodCategoria" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all">
                        <option value="MECANICA">MECÁNICA</option>
                        <option value="REPUESTOS">REPUESTOS</option>
                        <option value="LUBRICANTES">LUBRICANTES</option>
                        <option value="ELECTRICIDAD">ELECTRICIDAD</option>
                        <option value="OTROS">OTROS</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Condición</label>
                    <select name="condicion" id="prodCondicion" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all">
                        <option value="NUEVO">NUEVO</option>
                        <option value="USADO">USADO</option>
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">USADO: garantía fija de 5 días.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Catálogo Público</label>
                    <label class="flex items-center gap-2 cursor-pointer bg-slate-50 border border-slate-200 rounded-xl py-3 px-4">
                        <input type="checkbox" name="visible_catalogo" id="prodVisibleCatalogo" value="1" class="w-5 h-5 rounded border-slate-300 text-neon-green focus:ring-neon-green cursor-pointer">
                        <span class="text-xs font-bold text-slate-600 uppercase">Visible</span>
                    </label>
                    <p class="text-[10px] text-slate-400 mt-1">Desmarcado = solo uso interno.</p>
                </div>
            </div>

            <!-- Sección: Stock y Precio (3 columnas en desktop) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Existencia</label>
                    <input type="number" name="stock" id="prodStock" min="0" placeholder="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all">
                    <p class="text-[10px] text-slate-400 mt-1">Déjelo vacío para registrar el producto sin existencias.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Mínimo (Alerta)</label>
                    <input type="number" name="stock_minimo" id="prodStockMin" required class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Días de Garantía</label>
                    <input type="number" name="dias_garantia" id="prodDiasGarantia" min="1" placeholder="Vacío = global" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all">
                    <p class="text-[10px] text-slate-400 mt-1">Ignorado si es USADO.</p>
                </div>
            </div>

            <!-- Sección: Precio -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Precio de Venta</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">$</span>
                        <input type="number" step="0.01" name="precio" id="prodPrecio" required class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 pl-8 pr-4 outline-none focus:border-neon-green transition-all">
                    </div>
                </div>
            </div>

            <div class="pt-2 flex gap-3">
                <button type="button" id="btnCancel" class="flex-1 bg-slate-100 text-slate-600 font-bold py-3 rounded-xl hover:bg-slate-200 uppercase text-xs">Cancelar</button>
                <button type="submit" class="flex-1 bg-neon-green text-black font-black py-3 rounded-xl hover:scale-[1.02] uppercase text-xs flex items-center justify-center gap-2">Guardar Item</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Oferta -->
<div id="ofertaModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4 z-50 hidden overflow-y-auto">
    <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden my-auto">
        <div class="p-4 sm:p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50 sticky top-0 z-10">
            <h2 id="ofertaModalTitle" class="text-lg sm:text-xl font-bold text-navy-blue uppercase tracking-wider">Configurar Oferta</h2>
            <button id="btnCloseOfertaModal" class="text-gray-500 hover:text-navy-blue"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        
        <form id="formOferta" class="p-4 sm:p-6 space-y-5">
            <input type="hidden" name="id" id="ofertaProdId">
            <input type="hidden" name="oferta_activa" id="ofertaActiva" value="1">
            
            <div id="ofertaProductoInfo" class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                <p class="text-xs font-bold text-slate-400 uppercase mb-1">Producto seleccionado</p>
                <p id="ofertaProdNombre" class="font-bold text-slate-700 uppercase">-</p>
                <p id="ofertaProdStock" class="text-sm text-slate-500">Stock: -</p>
                <p id="ofertaProdPrecio" class="text-sm text-navy-blue font-bold">Precio: -</p>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Porcentaje de Descuento (%)</label>
                <div class="relative">
                    <input type="number" step="0.01" min="1" max="100" name="oferta_porcentaje" id="ofertaPorcentaje" required 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all text-center text-xl font-bold">
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold">%</span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Ej: 15 = 15% de descuento. Máximo 100%.</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Fecha Inicio</label>
                    <input type="date" name="oferta_fecha_inicio" id="ofertaFechaInicio" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all">
                    <p class="text-[10px] text-slate-400 mt-1">Vacío = inicio inmediato</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Fecha Fin</label>
                    <input type="date" name="oferta_fecha_fin" id="ofertaFechaFin" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-neon-green transition-all">
                    <p class="text-[10px] text-slate-400 mt-1">Vacío = sin fecha de fin</p>
                </div>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-800">
                <i data-lucide="alert-triangle" class="w-4 h-4 inline mr-1"></i>
                <strong>Requisito:</strong> El producto debe tener stock mayor a 1 unidad para activar oferta.
            </div>

            <div class="pt-2 flex gap-3">
                <button type="button" id="btnCancelOferta" class="flex-1 bg-slate-100 text-slate-600 font-bold py-3 rounded-xl hover:bg-slate-200 uppercase text-xs">Cancelar</button>
                <button type="button" id="btnEliminarOferta" class="flex-1 bg-red-500 text-white font-bold py-3 rounded-xl hover:scale-[1.02] uppercase text-xs flex items-center justify-center gap-2 hidden">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> Eliminar Oferta
                </button>
                <button type="submit" class="flex-1 bg-amber-500 text-white font-black py-3 rounded-xl hover:scale-[1.02] uppercase text-xs flex items-center justify-center gap-2">
                    <i data-lucide="tag" class="w-4 h-4"></i> Guardar Oferta
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Previene el error de currentData is not defined antes de cargar el JS de inventario
    window.currentData = [];
</script>
<script src="<?php echo URL_JS; ?>inventario.js"></script>