<?php
// Vista: taller/detalle_orden.php
// Datos esperados: $orden, $empresa, $user_role, $user_staff_id, $staff
?>
<script>
if (typeof URLROOT === 'undefined') {
    window.URLROOT = '<?php echo URLROOT; ?>';
}
</script>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-navy-blue p-6 rounded-xl border border-gray-800 shadow-lg flex flex-col md:flex-row justify-between items-center gap-4">
        <div class="flex items-center gap-4">
            <a href="<?php echo URLROOT; ?>/taller" class="text-gray-400 hover:text-white transition-colors" title="Volver">
                <i data-lucide="arrow-left" class="w-8 h-8"></i>
            </a>
            <div>
                <h2 class="text-2xl font-bold text-white flex items-center gap-2">
                    <i data-lucide="file-text" class="text-neon-green"></i> Orden de Servicio #<?php echo str_pad($orden->id, 6, '0', STR_PAD_LEFT); ?>
                </h2>
                <p class="text-gray-400"><?php echo htmlspecialchars($orden->cliente_nombre); ?> • <?php echo htmlspecialchars($orden->placa); ?> • <?php echo htmlspecialchars($orden->marca . ' ' . $orden->modelo); ?></p>
            </div>
        </div>
        <div class="flex gap-2 w-full md:w-auto flex-wrap">
            <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
            <button onclick="abrirModalEditar()" class="bg-yellow-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-yellow-700 transition flex items-center gap-2">
                <i data-lucide="edit" class="w-4 h-4"></i> Editar
            </button>
                
            <!-- BOTÓN REENVIAR COTIZACIÓN - VISIBLE SI HAY ITEMS Y NO ESTÁ APROBADA -->
            <?php if (($orden->estado_aprobacion === 'PENDIENTE' || $orden->estado_aprobacion === 'ENVIADA' || $orden->estado_aprobacion === 'RECHAZADA' || $orden->estado_aprobacion === 'MODIFICADA') && ($orden->total_general > 0)): ?>
            <button id="btnReenviarCotizacion" onclick="reenviarCotizacion()" class="bg-orange-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-orange-700 transition flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i> Reenviar Cotización
            </button>
            <?php endif; ?>
                
            <?php if ($orden->estado_aprobacion === 'PENDIENTE' || $orden->estado_aprobacion === 'ENVIADA'): ?>
            <button id="btnSolicitarAprobacion" onclick="solicitarAprobacion()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-blue-700 transition flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i> Enviar Aprobación
            </button>
            <button id="btnMarcarAprobada" onclick="marcarComoAprobada()" class="bg-emerald-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-emerald-700 transition flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Aprobar (Cliente confirmó)
            </button>
            <?php elseif ($orden->estado_aprobacion === 'APROBADA' || $orden->estado_aprobacion === 'NO_REQUERIDA'): ?>
            <a id="btnFacturarOrden" href="<?php echo URLROOT; ?>/facturacion?orden_id=<?php echo $orden->id; ?>" class="bg-neon-green text-navy-blue px-4 py-2 rounded-lg font-bold hover:brightness-110 transition flex items-center gap-2">
                <i data-lucide="file-plus" class="w-4 h-4"></i> Facturar
            </a>
            <?php endif; ?>
            <button onclick="crearCotizacionAdicional()" class="bg-orange-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-orange-700 transition flex items-center gap-2">
                <i data-lucide="plus-circle" class="w-4 h-4"></i> Cotización Adicional
            </button>
            <?php endif; ?>
            <button onclick="imprimirOrden()" class="bg-slate-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-slate-700 transition flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i> Imprimir
            </button>
            <button onclick="imprimirOrdenSinCostos()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-indigo-700 transition flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i> Imprimir Sin Costos
            </button>
            <button onclick="verLogAprobaciones()" class="bg-purple-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-purple-700 transition flex items-center gap-2">
                <i data-lucide="history" class="w-4 h-4"></i> Historial Aprob.
            </button>
        </div>
    </div>

    <!-- Estado y Aprobación -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="glass-card p-4 rounded-xl border-l-4 <?php echo $orden->estado === 'ENTREGADO' ? 'border-green-500' : ($orden->estado === 'CANCELADO' ? 'border-red-500' : 'border-blue-500'); ?>">
            <p class="text-xs font-bold text-slate-400 uppercase">Estado Orden</p>
            <p class="text-2xl font-black text-slate-800 mt-1">
                <span id="estadoOrdenBadge" class="px-3 py-1 rounded-full text-xs font-bold uppercase 
                    <?php 
                        $estadoColors = [
                            'RECIBIDO' => 'bg-amber-100 text-amber-800',
                            'DIAGNOSTICANDO' => 'bg-purple-100 text-purple-800',
                            'EN_REPARACION' => 'bg-blue-100 text-blue-800',
                            'LISTO' => 'bg-green-100 text-green-800',
                            'ENTREGADO' => 'bg-emerald-100 text-emerald-800',
                            'CANCELADO' => 'bg-red-100 text-red-800'
                        ];
                        echo $estadoColors[$orden->estado] ?? 'bg-gray-100 text-gray-800';
                    ?>">
                    <?php echo $orden->estado; ?>
                </span>
            </p>
        </div>
        
        <div class="glass-card p-4 rounded-xl border-l-4 <?php echo $orden->estado_aprobacion === 'APROBADA' ? 'border-green-500' : ($orden->estado_aprobacion === 'RECHAZADA' ? 'border-red-500' : 'border-amber-500'); ?>">
            <p class="text-xs font-bold text-slate-400 uppercase">Aprobación Cliente</p>
            <p class="text-2xl font-black text-slate-800 mt-1">
                <span id="estadoAprobacionBadge" class="px-3 py-1 rounded-full text-xs font-bold uppercase
                    <?php 
                        $aprobColors = [
                            'NO_REQUERIDA' => 'bg-gray-100 text-gray-800',
                            'PENDIENTE' => 'bg-amber-100 text-amber-800',
                            'ENVIADA' => 'bg-blue-100 text-blue-800',
                            'APROBADA' => 'bg-green-100 text-green-800',
                            'RECHAZADA' => 'bg-red-100 text-red-800',
                            'MODIFICADA' => 'bg-orange-100 text-orange-800'
                        ];
                        echo $aprobColors[$orden->estado_aprobacion] ?? 'bg-gray-100 text-gray-800';
                    ?>">
                    <?php echo $orden->estado_aprobacion; ?>
                </span>
            </p>
            <?php if ($orden->fecha_aprobacion_cliente): ?>
            <p class="text-xs text-slate-500 mt-1">Aprobado: <?php echo date('d/m/Y H:i', strtotime($orden->fecha_aprobacion_cliente)); ?></p>
            <?php endif; ?>
        </div>

        <div class="glass-card p-4 rounded-xl border-l-4 border-purple-500">
            <p class="text-xs font-bold text-slate-400 uppercase">Tipo de Orden</p>
            <p class="text-2xl font-black text-slate-800 mt-1">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-purple-100 text-purple-800">
                    <?php echo $orden->es_ajustable ? 'AJUSTABLE' : 'FIJA'; ?>
                </span>
            </p>
        </div>

        <div class="glass-card p-4 rounded-xl border-l-4 border-neon-green">
            <p class="text-xs font-bold text-slate-400 uppercase">Total General</p>
            <p class="text-2xl font-black text-neon-green mt-1">$<?php echo number_format($orden->total_general ?? 0, 2); ?></p>
            <p class="text-xs text-slate-500 mt-1">Rep: $<?php echo number_format($orden->total_repuestos ?? 0, 2); ?> | MO: $<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Columna Izquierda: Info Principal -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Info Vehículo y Cliente -->
            <div class="glass-card p-6 rounded-xl">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="car" class="text-blue-600"></i> Información del Vehículo y Cliente
                </h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div><span class="text-slate-400">Placa:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars($orden->placa); ?></span></div>
                    <div><span class="text-slate-400">Vehículo:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars($orden->marca . ' ' . $orden->modelo); ?></span></div>
                    <div><span class="text-slate-400">Año/Color:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars(($orden->anio ?? 'N/A') . ' / ' . ($orden->color ?? 'N/A')); ?></span></div>
                    <div><span class="text-slate-400">Kilometraje:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars($orden->kilometraje ?? 'N/A'); ?></span></div>
                    <div><span class="text-slate-400">Combustible:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars($orden->nivel_combustible ?? 'N/A'); ?></span></div>
                    <div><span class="text-slate-400">Fecha Ingreso:</span> <span class="font-bold text-navy-blue ml-2"><?php echo date('d/m/Y H:i', strtotime($orden->fecha_ingreso)); ?></span></div>
                    <div class="md:col-span-2"><span class="text-slate-400">Cliente:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars($orden->cliente_nombre); ?></span></div>
                    <div class="md:col-span-2"><span class="text-slate-400">Tel/Email:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars(($orden->cliente_telefono ?? 'N/A') . ' / ' . ($orden->cliente_email ?? 'N/A')); ?></span></div>
                    <div class="md:col-span-2"><span class="text-slate-400">Mecánico:</span> <span class="font-bold text-navy-blue ml-2"><?php echo htmlspecialchars($orden->mecanico_nombre ?? 'Sin asignar'); ?></span></div>
                    <div class="md:col-span-2"><span class="text-slate-400">Entrega Estimada:</span> <span class="font-bold text-navy-blue ml-2"><?php echo $orden->fecha_entrega_estimada ? date('d/m/Y H:i', strtotime($orden->fecha_entrega_estimada)) : 'No definida'; ?></span></div>
                </div>
            </div>

            <!-- Observaciones -->
            <?php if (!empty($orden->observaciones) || !empty($orden->diagnostico_entrada) || !empty($orden->diagnostico_salida)): ?>
            <div class="glass-card p-6 rounded-xl">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="file-text" class="text-purple-600"></i> Observaciones y Diagnósticos
                </h3>
                <div class="space-y-4">
                    <?php if (!empty($orden->diagnostico_entrada)): ?>
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <p class="text-xs font-bold text-blue-800 uppercase mb-1">Diagnóstico de Entrada</p>
                        <p class="text-sm text-blue-700 whitespace-pre-wrap"><?php echo htmlspecialchars($orden->diagnostico_entrada); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($orden->observaciones)): ?>
                    <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg">
                        <p class="text-xs font-bold text-amber-800 uppercase mb-1">Observaciones Generales</p>
                        <p class="text-sm text-amber-700 whitespace-pre-wrap"><?php echo htmlspecialchars($orden->observaciones); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($orden->diagnostico_salida)): ?>
                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                        <p class="text-xs font-bold text-green-800 uppercase mb-1">Diagnóstico de Salida</p>
                        <p class="text-sm text-green-700 whitespace-pre-wrap"><?php echo htmlspecialchars($orden->diagnostico_salida); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Repuestos / Items -->
            <div class="glass-card p-6 rounded-xl">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="package" class="text-purple-600"></i> Repuestos e Items (<span id="itemsCount"><?php echo count($orden->repuestos ?? []); ?></span>)
                    </h3>
                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                    <button onclick="mostrarFormItemManual('REPUESTO')" class="text-xs bg-purple-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1">
                        <i data-lucide="plus" class="w-3 h-3"></i> Agregar Item
                    </button>
                    <?php endif; ?>
                </div>
                
                <div id="itemsTableContainer" class="overflow-x-auto <?php echo empty($orden->repuestos) ? 'hidden' : ''; ?>">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="p-3 text-left font-bold text-slate-600 uppercase text-xs">#</th>
                                <th class="p-3 text-left font-bold text-slate-600 uppercase text-xs">Tipo</th>
                                <th class="p-3 text-left font-bold text-slate-600 uppercase text-xs">Descripción</th>
                                <th class="p-3 text-center font-bold text-slate-600 uppercase text-xs">Cant</th>
                                <th class="p-3 text-right font-bold text-slate-600 uppercase text-xs">Precio</th>
                                <th class="p-3 text-right font-bold text-slate-600 uppercase text-xs">IVA</th>
                                <th class="p-3 text-right font-bold text-slate-600 uppercase text-xs">Total</th>
                                <th class="p-3 text-center font-bold text-slate-600 uppercase text-xs">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="listaItems" class="divide-y divide-slate-100">
                            <?php foreach ($orden->repuestos as $index => $rep): ?>
                            <tr class="hover:bg-slate-50" data-id="<?php echo $rep->id; ?>">
                                <td class="p-3 text-slate-600"><?php echo $index + 1; ?></td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold <?php echo $rep->tipo_item === 'REPUESTO' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'; ?>">
                                        <?php echo $rep->tipo_item === 'REPUESTO' ? '🔧 Repuesto' : '👨‍🔧 Mano de Obra'; ?>
                                    </span>
                                </td>
                                <td class="p-3">
                                    <p class="font-medium text-navy-blue"><?php echo htmlspecialchars($rep->descripcion); ?></p>
                                    <?php if (!empty($rep->notas)): ?>
                                    <p class="text-[10px] text-slate-500"><?php echo htmlspecialchars($rep->notas); ?></p>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 text-center"><?php echo $rep->cantidad; ?></td>
                                <td class="p-3 text-right">$<?php echo number_format($rep->precio_unitario, 2); ?></td>
                                <td class="p-3 text-right">
                                    <div class="flex items-center gap-2">
                                        <label class="flex items-center gap-1 cursor-pointer">
                                            <input type="checkbox" class="item-iva-activo w-4 h-4 text-purple-600 border-purple-300 rounded focus:ring-purple-500" 
                                                   data-item-id="<?php echo $rep->id; ?>"
                                                   <?php echo (int)($rep->aplicar_iva ?? 0) === 1 ? 'checked' : ''; ?>
                                                   onchange="toggleIvaItem(this)">
                                            <span class="text-xs font-medium text-slate-700">IVA</span>
                                        </label>
                                        <div class="item-iva-container <?php echo (int)($rep->aplicar_iva ?? 0) === 1 ? '' : 'hidden'; ?> flex items-center gap-1">
                                            <span class="text-xs text-slate-500">%</span>
                                            <input type="number" class="item-iva w-full p-1 border border-slate-300 rounded text-xs text-center" 
                                                   value="<?php echo $rep->iva_porcentaje ?? 0; ?>" 
                                                   min="0" max="100" step="0.01"
                                                   data-item-id="<?php echo $rep->id; ?>"
                                                   oninput="actualizarIvaItem(this)">
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3 text-right font-bold text-navy-blue">$<?php echo number_format($rep->total, 2); ?></td>
                                <td class="p-3 text-center">
                                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                                    <button onclick="eliminarRepuestoOrden(<?php echo $rep->id; ?>)" class="text-rose-500 hover:text-rose-700 p-1" title="Eliminar">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-slate-50">
                            <tr class="font-bold">
                                <td colspan="6" class="p-3 text-right text-slate-600">Total Repuestos:</td>
                                <td id="tablaTotalRepuestos" class="p-3 text-right text-navy-blue">$<?php echo number_format($orden->total_repuestos ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr class="font-bold">
                                <td colspan="6" class="p-3 text-right text-slate-600">Total Mano de Obra:</td>
                                <td id="tablaTotalManoObra" class="p-3 text-right text-navy-blue">$<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr class="font-black text-lg bg-neon-green/10">
                                <td colspan="6" class="p-3 text-right text-neon-green">TOTAL GENERAL:</td>
                                <td id="tablaTotalGeneral" class="p-3 text-right text-neon-green font-black">$<?php echo number_format($orden->total_general ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div id="vacioPlaceholder" class="text-center py-8 text-slate-400 <?php echo !empty($orden->repuestos) ? 'hidden' : ''; ?>">
                    <i data-lucide="package" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                    <p>No hay repuestos ni items agregados</p>
                </div>
            </div>

            <!-- Servicios / Revisiones -->
            <?php if (!empty($orden->servicios)): ?>
            <div class="glass-card p-6 rounded-xl">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="wrench" class="text-blue-600"></i> Servicios / Revisiones (<?php echo count($orden->servicios); ?>)
                </h3>
                <div class="space-y-2">
                    <?php foreach ($orden->servicios as $index => $serv): ?>
                    <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-lg border border-slate-100">
                        <span class="text-xs font-black bg-blue-100 text-blue-700 px-2 py-0.5 rounded w-6 text-center"><?php echo $index + 1; ?></span>
                        <span class="flex-1 text-sm font-medium text-navy-blue"><?php echo htmlspecialchars($serv->descripcion); ?></span>
                        <span class="px-2 py-0.5 rounded text-xs font-bold 
                            <?php 
                                $servColors = [
                                    'PENDIENTE' => 'bg-amber-100 text-amber-800',
                                    'EN_PROCESO' => 'bg-blue-100 text-blue-800',
                                    'COMPLETADO' => 'bg-green-100 text-green-800',
                                    'CANCELADO' => 'bg-red-100 text-red-800'
                                ];
                                echo $servColors[$serv->estado] ?? 'bg-gray-100 text-gray-800';
                            ?>">
                            <?php echo $serv->estado; ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Checklist -->
            <?php if (!empty($orden->checklist)): ?>
            <div class="glass-card p-6 rounded-xl">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="clipboard-check" class="text-green-600"></i> Checklist de Entrada
                </h3>
                <div class="space-y-2">
                    <?php foreach ($orden->checklist as $item): ?>
                    <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-lg border border-slate-100">
                        <i data-lucide="<?php echo $item->estado ? 'check-circle-2' : 'circle'; ?>" class="w-5 h-5 <?php echo $item->estado ? 'text-green-500' : 'text-slate-400'; ?>"></i>
                        <span class="flex-1 text-sm font-medium text-navy-blue"><?php echo htmlspecialchars($item->item); ?></span>
                        <?php if (!empty($item->observacion)): ?>
                        <span class="text-[10px] text-slate-500 italic"><?php echo htmlspecialchars($item->observacion); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Adjuntos / Fotos -->
            <div class="glass-card p-6 rounded-xl">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="image" class="text-purple-600"></i> Adjuntos / Fotos (<span id="adjuntosCount"><?php echo count($orden->adjuntos ?? []); ?></span>)
                    </h3>
                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                    <label class="cursor-pointer bg-purple-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-purple-700 transition flex items-center gap-2">
                        <i data-lucide="upload" class="w-4 h-4"></i> Subir Foto
                        <input type="file" id="inputAdjunto" accept="image/*,application/pdf" class="hidden" onchange="subirAdjunto(this.files[0])">
                    </label>
                    <?php endif; ?>
                </div>
                
                <div id="adjuntos-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                    <?php if (!empty($orden->adjuntos)): ?>
                        <?php foreach ($orden->adjuntos as $adj): ?>
                        <div class="relative group bg-white border border-slate-200 rounded-xl overflow-hidden" data-adj-id="<?php echo $adj->id; ?>">
                            <?php if (str_starts_with($adj->mime_type, 'image/')): ?>
                            <img src="<?php echo URLROOT . '/' . $adj->ruta_archivo; ?>" alt="<?php echo htmlspecialchars($adj->nombre_archivo); ?>" class="w-full h-32 object-cover">
                            <?php else: ?>
                            <div class="w-full h-32 bg-slate-100 flex items-center justify-center">
                                <i data-lucide="file" class="w-12 h-12 text-slate-400"></i>
                            </div>
                            <?php endif; ?>
                            <div class="p-2">
                                <p class="text-xs font-medium text-navy-blue truncate"><?php echo htmlspecialchars($adj->nombre_archivo); ?></p>
                                <p class="text-[10px] text-slate-500"><?php echo $adj->tipo; ?> • <?php echo date('d/m/Y H:i', strtotime($adj->fecha_subida)); ?></p>
                                <?php if (!empty($adj->descripcion)): ?>
                                <p class="text-[10px] text-slate-600 mt-1 line-clamp-2"><?php echo htmlspecialchars($adj->descripcion); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button onclick="eliminarAdjunto(<?php echo $adj->id; ?>)" class="bg-red-500 text-white p-1 rounded hover:bg-red-600" title="Eliminar">
                                    <i data-lucide="trash-2" class="w-3 h-3"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="col-span-full text-center py-8 text-slate-400">
                        <i data-lucide="image" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                        <p>No hay adjuntos</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Cotizaciones Adicionales -->
            <div class="glass-card p-6 rounded-xl">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="calculator" class="text-orange-600"></i> Cotizaciones Adicionales (<span id="cotizacionesCount"><?php echo count($orden->cotizaciones_adicionales ?? []); ?></span>)
                    </h3>
                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                    <button onclick="crearCotizacionAdicional()" class="text-xs bg-orange-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1">
                        <i data-lucide="plus" class="w-3 h-3"></i> Nueva Cotización
                    </button>
                    <?php endif; ?>
                </div>
                
                <div class="space-y-4" id="cotizaciones-adicionales-list">
                    <?php foreach ($orden->cotizaciones_adicionales as $ca): ?>
                    <div class="border border-slate-200 rounded-xl overflow-hidden <?php echo $ca->estado === 'APROBADA' ? 'border-green-300 bg-green-50' : ($ca->estado === 'RECHAZADA' ? 'border-red-300 bg-red-50' : 'bg-amber-50 border-amber-200'); ?>" data-ca-id="<?php echo $ca->id; ?>">
                        <div class="p-4 border-b border-slate-200 flex justify-between items-start">
                            <div>
                                <p class="font-bold text-slate-800"><?php echo htmlspecialchars($ca->numero_cotizacion); ?></p>
                                <p class="text-xs text-slate-500"><?php echo date('d/m/Y H:i', strtotime($ca->fecha_creacion)); ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
                                <?php 
                                    $caColors = [
                                        'BORRADOR' => 'bg-gray-100 text-gray-800',
                                        'ENVIADA' => 'bg-blue-100 text-blue-800',
                                        'APROBADA' => 'bg-green-100 text-green-800',
                                        'RECHAZADA' => 'bg-red-100 text-red-800',
                                        'EXPIRADA' => 'bg-gray-100 text-gray-500'
                                    ];
                                    echo $caColors[$ca->estado] ?? 'bg-gray-100 text-gray-800';
                                ?>">
                                <?php echo $ca->estado; ?>
                            </span>
                        </div>
                        <div class="p-4">
                            <p class="text-sm text-slate-700 mb-2"><strong>Motivo:</strong> <?php echo htmlspecialchars($ca->motivo); ?></p>
                            <p class="text-sm text-slate-700 mb-3"><strong>Trabajos:</strong> <?php echo htmlspecialchars($ca->descripcion_trabajos_nuevos); ?></p>
                            <div class="grid grid-cols-3 gap-2 text-sm">
                                <div class="bg-white p-2 rounded border">
                                    <p class="text-xs text-slate-500">Repuestos Nuevos</p>
                                    <p class="font-bold text-purple-700">$<?php echo number_format($ca->total_repuestos_nuevos, 2); ?></p>
                                </div>
                                <div class="bg-white p-2 rounded border">
                                    <p class="text-xs text-slate-500">Mano de Obra Nueva</p>
                                    <p class="font-bold text-blue-700">$<?php echo number_format($ca->total_mano_obra_nueva, 2); ?></p>
                                </div>
                                <div class="bg-white p-2 rounded border border-2 border-orange-300">
                                    <p class="text-xs text-slate-500">Total Adicional</p>
                                    <p class="font-black text-orange-700">$<?php echo number_format($ca->total_adicional, 2); ?></p>
                                </div>
                            </div>
                            <div class="mt-3 pt-3 border-t border-slate-200 text-sm">
                                <p class="text-slate-600"><strong>Total Acumulado:</strong> <span class="font-black text-navy-blue">$<?php echo number_format($ca->total_acumulado, 2); ?></span></p>
                            </div>
                            <?php if ($ca->estado === 'ENVIADA' && ($ca->fecha_respuesta_cliente || $ca->aprobado_por_cliente !== null)): ?>
                            <div class="mt-3 p-3 bg-white rounded border">
                                <p class="text-xs text-slate-500">Respuesta cliente: <?php echo date('d/m/Y H:i', strtotime($ca->fecha_respuesta_cliente)); ?></p>
                                <p class="text-xs <?php echo $ca->aprobado_por_cliente ? 'text-green-700' : 'text-red-700'; ?>">
                                    <?php echo $ca->aprobado_por_cliente ? '✅ APROBADA' : '❌ RECHAZADA'; ?>
                                    <?php if (!empty($ca->comentario_cliente)): ?>
                                    - <?php echo htmlspecialchars($ca->comentario_cliente); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($ca->adjuntos)): ?>
                        <div class="px-4 pb-4 border-t border-slate-200">
                            <p class="text-xs font-bold text-slate-500 uppercase mb-2">Fotos de hallazgos:</p>
                            <div class="flex gap-2 overflow-x-auto">
                                <?php foreach ($ca->adjuntos as $adj): ?>
                                <img src="<?php echo URLROOT . '/' . $adj->ruta_archivo; ?>" alt="" class="h-20 w-auto object-cover rounded border">
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Acciones para cotizaciones en BORRADOR o ENVIADA -->
                        <?php if (in_array($ca->estado, ['BORRADOR', 'ENVIADA'])): ?>
                        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex gap-2">
                            <?php if ($ca->estado === 'ENVIADA'): ?>
                            <button onclick="aprobarCotizacionAdicional(<?php echo $ca->id; ?>)" class="flex-1 bg-emerald-600 text-white py-2 rounded-lg font-bold hover:bg-emerald-700 transition flex items-center justify-center gap-2">
                                <i data-lucide="check-circle" class="w-4 h-4"></i> Aprobar y Anexar
                            </button>
                            <button onclick="rechazarCotizacionAdicional(<?php echo $ca->id; ?>)" class="px-4 bg-red-600 text-white py-2 rounded-lg font-bold hover:bg-red-700 transition flex items-center gap-2">
                                <i data-lucide="x-circle" class="w-4 h-4"></i> Rechazar
                            </button>
                            <?php else: ?>
                            <button onclick="enviarCotizacionAdicional(<?php echo $ca->id; ?>)" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-bold hover:bg-blue-700 transition flex items-center justify-center gap-2">
                                <i data-lucide="send" class="w-4 h-4"></i> Enviar al Cliente
                            </button>
                            <?php endif; ?>
                            <button onclick="eliminarCotizacionAdicional(<?php echo $ca->id; ?>)" class="px-4 bg-rose-600 text-white py-2 rounded-lg font-bold hover:bg-rose-700 transition flex items-center gap-2">
                                <i data-lucide="trash-2" class="w-4 h-4"></i> Eliminar
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div id="cotizacionesVacioPlaceholder" class="text-center py-8 text-slate-400 <?php echo !empty($orden->cotizaciones_adicionales) ? 'hidden' : ''; ?>">
                    <i data-lucide="calculator" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                    <p>No hay cotizaciones adicionales</p>
                </div>
            </div>

            <!-- Historial de Aprobaciones (Trazabilidad) -->
            <?php if (!empty($orden->log_aprobaciones)): ?>
            <div class="glass-card p-6 rounded-xl">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="history" class="text-gray-600"></i> Historial de Aprobaciones (Trazabilidad)
                </h3>
                <div class="space-y-3">
                    <?php foreach ($orden->log_aprobaciones as $log): ?>
                    <div class="border-l-2 border-slate-200 pl-4 pb-4 relative">
                        <div class="absolute left-[-6px] top-0 w-2 h-2 rounded-full bg-slate-400"></div>
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-medium text-slate-800"><?php echo htmlspecialchars($log->tipo_evento); ?></p>
                                <p class="text-xs text-slate-500"><?php echo date('d/m/Y H:i', strtotime($log->fecha)); ?> • Por: <?php echo htmlspecialchars($log->usuario_staff_nombre ?? $log->usuario_username ?? $log->cliente_nombre ?? 'Sistema'); ?> (<?php echo $log->usuario_tipo; ?>)</p>
                                <?php if (!empty($log->detalle)): ?>
                                <p class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($log->detalle); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($log->montos_json)): ?>
                                <div class="mt-2 p-2 bg-slate-50 rounded text-xs font-mono">
                                    <?php 
                                        $montos = json_decode($log->montos_json, true);
                                        if ($montos) {
                                            echo "Repuestos: $" . number_format($montos['total_repuestos'] ?? 0, 2) . " | ";
                                            echo "MO: $" . number_format($montos['total_mano_obra'] ?? 0, 2) . " | ";
                                            echo "Total: $" . number_format($montos['total_general'] ?? 0, 2);
                                        }
                                    ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-600"><?php echo $log->estado_anterior; ?></span>
                                <i data-lucide="arrow-right" class="w-4 h-4 text-slate-400"></i>
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-neon-green/20 text-neon-green"><?php echo $log->estado_nuevo; ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Columna Derecha: Acciones y Resumen -->
        <div class="space-y-6">
            <!-- Acciones Rápidas -->
            <div class="glass-card p-6 rounded-xl">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Acciones Rápidas</h3>
                <div class="space-y-2">
                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                    <button onclick="abrirModalEditar()" class="w-full bg-yellow-600 text-white py-3 rounded-lg font-bold hover:bg-yellow-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="edit" class="w-5 h-5"></i> Editar Orden
                    </button>
                    <?php endif; ?>

                    <?php if ($orden->estado_aprobacion === 'PENDIENTE' || $orden->estado_aprobacion === 'ENVIADA'): ?>
                    <button onclick="solicitarAprobacion()" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="send" class="w-5 h-5"></i> Enviar/Reenviar Solicitud de Aprobación
                    </button>
                    <button onclick="marcarComoAprobada()" class="w-full bg-emerald-600 text-white py-3 rounded-lg font-bold hover:bg-emerald-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5"></i> Marcar como Aprobada (Comunicación con Cliente)
                    </button>
                    <?php elseif ($orden->estado_aprobacion === 'APROBADA' || $orden->estado_aprobacion === 'NO_REQUERIDA'): ?>
                    <a href="<?php echo URLROOT; ?>/facturacion?orden_id=<?php echo $orden->id; ?>" class="w-full bg-neon-green text-navy-blue py-3 rounded-lg font-bold hover:brightness-110 transition flex items-center justify-center gap-2 block text-center">
                        <i data-lucide="file-plus" class="w-5 h-5"></i> Generar Factura
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                    <button onclick="crearCotizacionAdicional()" class="w-full bg-orange-600 text-white py-3 rounded-lg font-bold hover:bg-orange-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i> Crear Cotización Adicional
                    </button>
                    
                    <button onclick="cambiarEstadoOrden()" class="w-full bg-purple-600 text-white py-3 rounded-lg font-bold hover:bg-purple-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="refresh-cw" class="w-5 h-5"></i> Cambiar Estado de Orden
                    </button>
                    <?php endif; ?>
                    
                    <button onclick="imprimirOrden()" class="w-full bg-slate-600 text-white py-3 rounded-lg font-bold hover:bg-slate-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="printer" class="w-5 h-5"></i> Imprimir Orden
                    </button>

                    <button onclick="imprimirOrdenSinCostos()" class="w-full bg-indigo-600 text-white py-3 rounded-lg font-bold hover:bg-indigo-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="printer" class="w-5 h-5"></i> Imprimir Sin Costos
                    </button>
                    
                    <button onclick="enviarEmailCliente()" class="w-full bg-green-600 text-white py-3 rounded-lg font-bold hover:bg-green-700 transition flex items-center justify-center gap-2">
                        <i data-lucide="mail" class="w-5 h-5"></i> Enviar Email al Cliente
                    </button>
                </div>
            </div>

            <!-- Resumen Financiero -->
            <div class="glass-card p-6 rounded-xl border-t-4 border-neon-green">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Resumen Financiero</h3>
                <div class="space-y-3 text-sm" id="resumenFinanciero">
                    <div class="flex justify-between"><span class="text-slate-600">Total Repuestos</span><span class="font-bold text-purple-700" id="totalRepuestos">$<?php echo number_format($orden->total_repuestos ?? 0, 2); ?></span></div>
                    <div class="flex justify-between"><span class="text-slate-600">Total Mano de Obra</span><span class="font-bold text-blue-700" id="totalManoObra">$<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></span></div>
                    <div class="flex justify-between text-lg border-t-2 border-slate-300 pt-3"><span class="font-black text-navy-blue">TOTAL GENERAL</span><span class="font-black text-neon-green" id="totalGeneral">$<?php echo number_format($orden->total_general ?? 0, 2); ?></span></div>
                </div>
                
                <?php if (!empty($orden->cotizaciones_adicionales)): ?>
                <div class="mt-4 pt-4 border-t border-slate-200">
                    <p class="text-xs font-bold text-slate-500 uppercase mb-2">Cotizaciones Adicionales Aprobadas</p>
                    <?php 
                        $totalAdicionales = 0;
                        foreach ($orden->cotizaciones_adicionales as $ca) {
                            if ($ca->estado === 'APROBADA') {
                                $totalAdicionales += $ca->total_adicional;
                            }
                        }
                    ?>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-600">Total Adicionales Aprobados</span>
                        <span class="font-bold text-orange-700" id="totalAdicionales">$<?php echo number_format($totalAdicionales, 2); ?></span>
                    </div>
                    <div class="flex justify-between text-lg font-black text-navy-blue">
                        <span>TOTAL CON ADICIONALES</span>
                        <span id="totalConAdicionales">$<?php echo number_format(($orden->total_general ?? 0) + $totalAdicionales, 2); ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Info Adicional -->
            <div class="glass-card p-6 rounded-xl">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Información Adicional</h3>
                <dl class="space-y-2 text-sm">
                    <dt class="text-slate-500">Creada el</dt>
                    <dd class="font-medium text-navy-blue"><?php echo date('d/m/Y H:i', strtotime($orden->fecha_ingreso)); ?></dd>
                    
                    <?php if ($orden->fecha_entrega_real): ?>
                    <dt class="text-slate-500">Entregada el</dt>
                    <dd class="font-medium text-green-700"><?php echo date('d/m/Y H:i', strtotime($orden->fecha_entrega_real)); ?></dd>
                    <?php endif; ?>
                    
                    <?php if ($orden->fecha_aprobacion_cliente): ?>
                    <dt class="text-slate-500">Aprobada por cliente</dt>
                    <dd class="font-medium text-blue-700"><?php echo date('d/m/Y H:i', strtotime($orden->fecha_aprobacion_cliente)); ?></dd>
                    <?php endif; ?>
                    
                    <dt class="text-slate-500">Orden ajustable</dt>
                    <dd class="font-medium <?php echo $orden->es_ajustable ? 'text-green-700' : 'text-red-700'; ?>">
                        <?php echo $orden->es_ajustable ? 'Sí (puede modificarse)' : 'No (presupuesto fijo)'; ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Modal para cambiar estado -->
<div id="modalEstado" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full">
        <div class="p-6 border-b">
            <h3 class="text-lg font-bold text-slate-800">Cambiar Estado de Orden</h3>
        </div>
        <div class="p-6 space-y-4">
            <select id="selectNuevoEstado" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-neon-green outline-none">
                <option value="RECIBIDO">📥 RECIBIDO</option>
                <option value="DIAGNOSTICANDO">🔍 DIAGNOSTICANDO</option>
                <option value="EN_REPARACION">🔧 EN REPARACIÓN</option>
                <option value="LISTO">✅ LISTO</option>
                <option value="ENTREGADO">🚗 ENTREGADO</option>
                <option value="CANCELADO">❌ CANCELADO</option>
            </select>
            <textarea id="comentarioEstado" placeholder="Comentario (opcional)" rows="3" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-neon-green outline-none"></textarea>
            <div class="flex gap-2">
                <button onclick="cerrarModalEstado()" class="flex-1 bg-slate-200 text-slate-700 py-2 rounded-lg font-bold hover:bg-slate-300">Cancelar</button>
                <button onclick="confirmarCambioEstado()" class="flex-1 bg-neon-green text-navy-blue py-2 rounded-lg font-bold hover:brightness-110">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para cotización adicional -->
<div id="modalCotizacion" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-xl max-w-3xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b flex justify-between items-center">
            <h3 class="text-lg font-bold text-slate-800">Nueva Cotización Adicional</h3>
            <button onclick="cerrarModalCotizacion()" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        <div class="p-6 space-y-4" id="cotizacionForm">
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Motivo del Reajuste *</label>
                <textarea id="ca_motivo" rows="3" placeholder="Ej: Al desarmar el motor se detectó daño en pistones..." class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-neon-green outline-none uppercase"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Descripción de Trabajos Nuevos *</label>
                <textarea id="ca_descripcion" rows="3" placeholder="Detalle de lo que se montará/realizará..." class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-neon-green outline-none uppercase"></textarea>
            </div>
            
            <div class="border-t border-slate-200 pt-4">
                <h4 class="font-bold text-slate-700 mb-3">Items de la Cotización</h4>
                
                <!-- Buscador de Repuestos/Productos -->
                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Buscar Repuesto/Producto</label>
                    <div class="relative">
                        <input type="text" id="ca_buscar_repuesto" placeholder="Escribe para buscar repuestos (código, nombre, categoría, marca)..." class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-neon-green outline-none" autocomplete="off">
                        <div id="ca_repuesto_results" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto"></div>
                    </div>
                </div>
                
                <div id="ca-items-container" class="space-y-2"></div>
                <button type="button" onclick="agregarItemCotizacion()" class="w-full bg-orange-600 text-white py-2 rounded-lg font-bold uppercase hover:bg-orange-700 transition flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Agregar Item Manual
                </button>
            </div>

            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                <div class="flex justify-between text-sm"><span class="text-slate-600">Subtotal Repuestos</span><span id="ca_total_repuestos" class="font-bold text-purple-700">$0.00</span></div>
                <div class="flex justify-between text-sm"><span class="text-slate-600">Subtotal Mano de Obra</span><span id="ca_total_mano_obra" class="font-bold text-blue-700">$0.00</span></div>
                <div class="flex justify-between text-lg border-t border-slate-200 pt-2"><span class="font-black text-navy-blue">TOTAL ADICIONAL</span><span id="ca_total_adicional" class="font-black text-orange-700">$0.00</span></div>
            </div>

            <div class="flex gap-2 pt-4 border-t border-slate-200">
                <button onclick="cerrarModalCotizacion()" class="flex-1 bg-slate-200 text-slate-700 py-2 rounded-lg font-bold hover:bg-slate-300">Cancelar</button>
                <button onclick="guardarCotizacionAdicional()" class="flex-1 bg-orange-600 text-white py-2 rounded-lg font-bold hover:bg-orange-700">Guardar Borrador</button>
                <button onclick="guardarYEnviarCotizacion()" class="flex-1 bg-green-600 text-white py-2 rounded-lg font-bold hover:bg-green-700">Guardar y Enviar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para agregar un ítem directamente a la orden -->
<div id="modalItemManual" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" onclick="if (event.target === this) cerrarFormItemManual()">
    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h3 id="manualItemTitle" class="text-lg font-bold text-slate-800">Agregar repuesto</h3>
                <p class="text-xs text-slate-500">El ítem se guardará directamente en la orden de servicio</p>
            </div>
            <button type="button" onclick="cerrarFormItemManual()" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Cerrar">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div class="space-y-4 p-6">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="manual_item_tipo" class="mb-1 block text-xs font-bold uppercase text-slate-500">Tipo de ítem</label>
                    <select id="manual_item_tipo" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm" onchange="configurarTipoItemManual(this.value)">
                        <option value="REPUESTO">Repuesto</option>
                        <option value="MANO_OBRA">Mano de obra / Servicio</option>
                    </select>
                </div>
                <div>
                    <label for="manual_item_condicion" class="mb-1 block text-xs font-bold uppercase text-slate-500">Condición</label>
                    <select id="manual_item_condicion" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm">
                        <option value="NUEVO">Nuevo</option>
                        <option value="USADO">Usado</option>
                        <option value="SERVICIO">Servicio</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="manual_item_descripcion" class="mb-1 block text-xs font-bold uppercase text-slate-500">Descripción</label>
                <input id="manual_item_descripcion" type="text" maxlength="255" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm uppercase" placeholder="Descripción del repuesto o trabajo">
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                <div>
                    <label for="manual_item_cantidad" class="mb-1 block text-xs font-bold uppercase text-slate-500">Cantidad</label>
                    <input id="manual_item_cantidad" type="number" value="1" min="1" step="1" class="w-full rounded-lg border border-slate-300 p-2.5 text-center text-sm">
                </div>
                <div>
                    <label for="manual_item_precio" class="mb-1 block text-xs font-bold uppercase text-slate-500">Precio unitario</label>
                    <input id="manual_item_precio" type="number" value="0" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 p-2.5 text-right text-sm">
                </div>
                <div class="col-span-2 md:col-span-1">
                    <label for="manual_item_costo" class="mb-1 block text-xs font-bold uppercase text-slate-500">Costo</label>
                    <input id="manual_item_costo" type="number" value="0" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 p-2.5 text-right text-sm">
                </div>
            </div>
            <div class="rounded-xl bg-purple-50 p-3">
                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-purple-800">
                    <input id="manual_item_iva_activo" type="checkbox" class="h-4 w-4 rounded border-purple-300 text-purple-600" onchange="toggleIvaItemManual(this)">
                    Aplicar IVA a este ítem
                </label>
                <div id="manual_item_iva_container" class="mt-2 hidden items-center gap-2">
                    <span class="text-xs text-purple-700">Porcentaje configurado:</span>
                    <input id="manual_item_iva" type="number" min="0" max="100" step="0.01" class="w-24 rounded-lg border border-purple-200 p-1.5 text-center text-xs">
                    <span class="text-xs font-bold text-purple-700">%</span>
                </div>
            </div>
            <div>
                <label for="manual_item_notas" class="mb-1 block text-xs font-bold uppercase text-slate-500">Notas</label>
                <input id="manual_item_notas" type="text" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm uppercase" placeholder="Observaciones opcionales">
            </div>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" onclick="cerrarFormItemManual()" class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-300">Cancelar</button>
            <button id="manualItemSubmit" type="button" onclick="agregarItemManual()" class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-purple-700">
                <i data-lucide="plus" class="mr-1 inline h-4 w-4"></i> Agregar a la orden
            </button>
        </div>
    </div>
</div>

<!-- Side Panel para Historial de Aprobaciones -->
<div id="sidepanelAprobaciones" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="sidepanelAprobacionesTitle">
    <div id="sidepanelAprobacionesBackdrop" class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm opacity-0 transition-opacity duration-300" onclick="cerrarSidepanelAprobaciones()" aria-hidden="true"></div>
    <aside id="sidepanelAprobacionesDrawer" class="absolute inset-y-0 right-0 flex w-full max-w-2xl translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 ease-out">
        <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-5">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-100 text-purple-600">
                    <i data-lucide="history" class="h-5 w-5"></i>
                </div>
                <div>
                    <h3 id="sidepanelAprobacionesTitle" class="text-lg font-bold text-slate-800">Historial de aprobaciones</h3>
                    <p class="text-xs text-slate-500">Trazabilidad de cambios y decisiones de la orden</p>
                </div>
            </div>
            <button type="button" onclick="cerrarSidepanelAprobaciones()" class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Cerrar historial">
                <i data-lucide="x" class="h-6 w-6"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto bg-slate-50 p-6" id="sidepanelAprobacionesContent">
            <div class="py-16 text-center text-slate-400">
                <i data-lucide="loader-2" class="mx-auto mb-3 h-8 w-8 animate-spin"></i>
                <p class="text-sm">Cargando historial...</p>
            </div>
        </div>
    </aside>
</div>

<script src="<?php echo URL_JS; ?>taller_detalle_orden.js"></script>

<script>
// Variables globales
window.ordenId = <?php echo $orden->id; ?>;
window.ordenEstado = '<?php echo $orden->estado; ?>';
window.ordenEstadoAprobacion = '<?php echo $orden->estado_aprobacion; ?>';
window.tasaIvaEmpresa = Number(<?php echo json_encode((float)($empresa->iva ?? 0)); ?>) || 0;
window.caItems = [];
window.caItemVisual = 0;

// Helper para fetch seguro (igual que en nueva_orden.php)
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

// Funciones para modales
function abrirModalEditar() {
    window.location.href = `${URLROOT}/orden/editar/${window.ordenId}`;
}

function mostrarFormItemManual(tipo = 'REPUESTO') {
    const modal = document.getElementById('modalItemManual');
    document.getElementById('manual_item_tipo').value = tipo;
    document.getElementById('manual_item_descripcion').value = '';
    document.getElementById('manual_item_precio').value = 0;
    document.getElementById('manual_item_costo').value = 0;
    document.getElementById('manual_item_notas').value = '';
    document.getElementById('manual_item_iva_activo').checked = false;
    document.getElementById('manual_item_iva').value = window.tasaIvaEmpresa;
    document.getElementById('manual_item_iva_container').classList.add('hidden');
    configurarTipoItemManual(tipo);
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('manual_item_descripcion').focus(), 100);
}

function configurarTipoItemManual(tipo) {
    const esManoObra = tipo === 'MANO_OBRA';
    const cantidad = document.getElementById('manual_item_cantidad');
    const costo = document.getElementById('manual_item_costo');
    document.getElementById('manualItemTitle').textContent = esManoObra ? 'Agregar mano de obra' : 'Agregar repuesto';
    document.getElementById('manual_item_condicion').value = esManoObra ? 'SERVICIO' : 'NUEVO';
    document.getElementById('manual_item_condicion').disabled = esManoObra;
    cantidad.value = 1;
    cantidad.disabled = esManoObra;
    costo.disabled = esManoObra;
    if (esManoObra) costo.value = 0;
}

function toggleIvaItemManual(checkbox) {
    const container = document.getElementById('manual_item_iva_container');
    container.classList.toggle('hidden', !checkbox.checked);
    container.classList.toggle('flex', checkbox.checked);
    if (checkbox.checked && !(parseFloat(document.getElementById('manual_item_iva').value) > 0)) {
        document.getElementById('manual_item_iva').value = window.tasaIvaEmpresa;
    }
}

function cerrarFormItemManual() {
    const modal = document.getElementById('modalItemManual');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

async function agregarItemManual() {
    const tipo = document.getElementById('manual_item_tipo').value;
    const descripcion = document.getElementById('manual_item_descripcion').value.trim().toUpperCase();
    const cantidad = tipo === 'MANO_OBRA' ? 1 : Math.max(1, parseInt(document.getElementById('manual_item_cantidad').value, 10) || 1);
    const precio = Math.max(0, parseFloat(document.getElementById('manual_item_precio').value) || 0);
    const aplicarIva = document.getElementById('manual_item_iva_activo').checked;
    const ivaPorcentaje = aplicarIva ? Math.max(0, parseFloat(document.getElementById('manual_item_iva').value) || 0) : 0;

    if (!descripcion) {
        AppUtils.showToast('La descripción es obligatoria', 'warning');
        document.getElementById('manual_item_descripcion').focus();
        return;
    }

    const button = document.getElementById('manualItemSubmit');
    button.disabled = true;
    try {
        const res = await fetchJsonSeguro(`${URLROOT}/orden/agregarRepuesto`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
            body: JSON.stringify({
                orden_id: window.ordenId,
                item: {
                    tipo_item: tipo,
                    descripcion: descripcion,
                    cantidad: cantidad,
                    precio_unitario: precio,
                    costo_unitario: tipo === 'MANO_OBRA' ? 0 : Math.max(0, parseFloat(document.getElementById('manual_item_costo').value) || 0),
                    condicion_item: tipo === 'MANO_OBRA' ? 'SERVICIO' : document.getElementById('manual_item_condicion').value,
                    aplicar_iva: aplicarIva,
                    iva_porcentaje: ivaPorcentaje,
                    notas: document.getElementById('manual_item_notas').value.trim().toUpperCase()
                }
            })
        });
        if (!res.success) throw new Error(res.mensaje || 'No se pudo agregar el ítem');
        cerrarFormItemManual();
        await recargarItemsOrden();
        AppUtils.showToast('Ítem agregado a la orden', 'success');
    } catch (error) {
        console.error('Error agregando ítem:', error);
        AppUtils.showToast(error.message || 'Error al agregar el ítem', 'error');
    } finally {
        button.disabled = false;
    }
}

function imprimirOrdenSinCostos() {
    window.open(`${URLROOT}/orden/imprimirSinCostos/${window.ordenId}`, '_blank');
}

function cerrarModalEstado() {
    document.getElementById('modalEstado').classList.add('hidden');
    document.getElementById('modalEstado').classList.remove('flex');
}

function cambiarEstadoOrden() {
    document.getElementById('selectNuevoEstado').value = window.ordenEstado;
    document.getElementById('comentarioEstado').value = '';
    document.getElementById('modalEstado').classList.remove('hidden');
    document.getElementById('modalEstado').classList.add('flex');
}

function confirmarCambioEstado() {
    const nuevoEstado = document.getElementById('selectNuevoEstado').value;
    const comentario = document.getElementById('comentarioEstado').value;
    
    if (nuevoEstado === window.ordenEstado) {
        AppUtils.showToast('El estado es el mismo', 'warning');
        return;
    }

    fetch(`${URLROOT}/orden/actualizarEstado`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
        body: JSON.stringify({ orden_id: window.ordenId, estado: nuevoEstado, comentario })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast('Estado actualizado', 'success');
            actualizarEstadoOrdenUI(nuevoEstado);
            actualizarTotalesOrden();
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    })
    .catch(() => AppUtils.showToast('Error de conexión', 'error'));
    
    cerrarModalEstado();
}

// Función global para solicitar aprobación
window.solicitarAprobacion = function solicitarAprobacion() {
    fetch(`${URLROOT}/orden/solicitarAprobacion/${window.ordenId}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' }
    })
    .then(r => r.json())
    .then(res => {
        AppUtils.showToast(res.mensaje, res.success ? 'success' : 'error');
        if (res.success) actualizarEstadoAprobacionUI('ENVIADA');
    });
};

// Función global para aprobar orden - definida explícitamente en window para evitar problemas de scope
window.marcarComoAprobada = async function marcarComoAprobada() {
    const confirmed = await AppUtils.confirmAction(
        '¿Marcar esta orden como APROBADA?',
        'Esto:\n• Cambiará el estado de aprobación a APROBADA\n• Registrará la aprobación en el historial\n• Enviará email de confirmación al cliente\n• Creará/actualizará el borrador en Facturación con los repuestos y mano de obra\n\n¿Continuar?',
        async () => {
            const response = await fetch(`${URLROOT}/orden/marcarAprobada`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
                body: JSON.stringify({ orden_id: window.ordenId })
            });
            const res = await response.json();
            AppUtils.showToast(res.mensaje, res.success ? 'success' : 'error');
            if (res.success) actualizarEstadoAprobacionUI('APROBADA');
        },
        'question',
        'Sí, aprobar',
        '#10b981',
        'Cancelar'
    );
};

function crearCotizacionAdicional() {
    window.caItems = [];
    window.caItemVisual = 0;
    window.caLastRepuestoResults = [];
    document.getElementById('ca_motivo').value = '';
    document.getElementById('ca_descripcion').value = '';
    document.getElementById('ca-items-container').innerHTML = '';
    document.getElementById('ca_buscar_repuesto').value = '';
    document.getElementById('ca_repuesto_results').classList.add('hidden');
    actualizarTotalesCotizacion();
    document.getElementById('modalCotizacion').classList.remove('hidden');
    document.getElementById('modalCotizacion').classList.add('flex');
    
    // Inicializar buscador de repuestos
    initCABuscarRepuestos();
}

function initCABuscarRepuestos() {
    const input = document.getElementById('ca_buscar_repuesto');
    const results = document.getElementById('ca_repuesto_results');
    if (!input || !results) return;
    
    let searchTimer;
    
    input.addEventListener('focus', function() {
        if (this.value.trim().length === 0) this.dispatchEvent(new Event('input'));
    });
    
    input.addEventListener('input', function() {
        const term = this.value.trim();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(async () => {
            if (term.length < 2) {
                results.classList.add('hidden');
                return;
            }
            try {
                const data = await fetchJsonSeguro(`${URLROOT}/orden/buscarRepuestos?term=${encodeURIComponent(term)}`);
                if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                    window.caLastRepuestoResults = data.data;
                    results.innerHTML = data.data.map((item, idx) => {
                        const precioFinal = Number(item.precio_final || item.precio || 0);
                        const precioOriginal = Number(item.precio || 0);
                        const tienePromo = item.en_oferta_vigente && item.oferta_porcentaje > 0;
                        const proveedor = item.proveedor_nombre || 'Sin proveedor';
                        const esPropio = item.es_propio ? ' (PROPIO)' : '';
                        return `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0 flex items-center gap-3 group"
                                 onclick="caSeleccionarRepuestoPorIndex(${idx})">
                                <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center text-purple-700 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                    <i data-lucide="package" class="w-4 h-4"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-black text-navy-blue uppercase truncate">${item.nombre}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest truncate">${item.categoria || 'Sin categoría'} • ${item.marca || 'Sin marca'}</p>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[10px] text-neon-green font-bold">Stock: ${item.stock_disponible || item.stock || 0}</span>
                                        <span class="text-[10px] text-slate-500">|</span>
                                        ${tienePromo ? `
                                            <span class="text-[10px] text-rose-600 font-bold line-through">$${precioOriginal.toFixed(2)}</span>
                                            <span class="text-[10px] text-neon-green font-bold bg-green-100 px-1.5 py-0.5 rounded">$${precioFinal.toFixed(2)}</span>
                                            <span class="text-[9px] bg-rose-100 text-rose-700 px-1.5 py-0.5 rounded font-bold">-${item.oferta_porcentaje}%</span>
                                        ` : `<span class="text-[10px] text-neon-green font-bold">$${precioFinal.toFixed(2)}</span>`}
                                        <span class="text-[10px] text-slate-500">|</span>
                                        <span class="text-[10px] text-blue-600 font-medium truncate max-w-[150px]">${proveedor}${esPropio}</span>
                                    </div>
                                </div>
                            </div>`;
                    }).join('');
                    results.classList.remove('hidden');
                    if (window.lucide) lucide.createIcons();
                } else {
                    results.classList.add('hidden');
                }
            } catch (e) {
                console.error('Error buscando repuestos:', e);
                results.classList.add('hidden');
                AppUtils.showToast('No se pudieron buscar repuestos.', 'error');
            }
        }, 300);
    });
    
    // Cerrar resultados al hacer clic fuera
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !results.contains(e.target)) {
            results.classList.add('hidden');
        }
    });
}

window.caSeleccionarRepuestoPorIndex = function(idx) {
    const item = (window.caLastRepuestoResults || [])[idx];
    if (!item) return;
    caSeleccionarRepuesto(item);
};

window.caSeleccionarRepuesto = function(item) {
    const results = document.getElementById('ca_repuesto_results');
    const input = document.getElementById('ca_buscar_repuesto');
    results?.classList.add('hidden');
    if (input) input.value = '';
    
    // Agregar item con los datos del producto
    agregarItemCotizacion({
        tipo_item: 'REPUESTO',
        descripcion: item.nombre || '',
        cantidad: 1,
        precio_unitario: item.precio_final || item.precio || 0,
        costo_unitario: item.costo_promedio || 0,
        iva_porcentaje: window.tasaIvaEmpresa,
        iva_activo: false,
        condicion_item: item.condicion || 'NUEVO',
        notas: `Código: ${item.codigo || 'N/A'} | Marca: ${item.marca || 'N/A'} | Proveedor: ${item.proveedor_nombre || 'N/A'}${item.es_propio ? ' (PROPIO)' : ''}`,
        producto_id: item.id || null,
        proveedor_id: item.proveedor_id || null
    });
};

function cerrarModalCotizacion() {
    document.getElementById('modalCotizacion').classList.add('hidden');
    document.getElementById('modalCotizacion').classList.remove('flex');
}

function agregarItemCotizacion(item = null) {
    window.caItemVisual++;
    const container = document.getElementById('ca-items-container');
    const div = document.createElement('div');
    div.className = 'ca-item-row flex flex-col gap-2 p-3 bg-orange-50 border border-orange-200 rounded-xl';
    div.dataset.index = window.caItems.length;
    
    const tipo = item?.tipo_item || 'REPUESTO';
    const desc = item?.descripcion || '';
    const cant = item?.cantidad || 1;
    const precio = item?.precio_unitario || 0;
    const costo = item?.costo_unitario || 0;
    const cond = item?.condicion_item || (tipo === 'MANO_OBRA' ? 'SERVICIO' : 'NUEVO');
    const notas = item?.notas || '';
    const prodId = item?.producto_id || '';
    const provId = item?.proveedor_id || '';
    const ivaActivo = item?.iva_activo === true;
    const ivaPorcentaje = item?.iva_porcentaje ?? window.tasaIvaEmpresa ?? 0;
    
    div.innerHTML = `
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-2">
                <span class="text-xs font-black bg-orange-100 text-orange-700 px-2 py-0.5 rounded w-6 text-center">${window.caItemVisual}</span>
                <select class="ca-tipo w-auto p-1 border border-orange-300 rounded text-xs bg-white" onchange="actualizarItemCotizacion(this)">
                    <option value="REPUESTO" ${tipo === 'REPUESTO' ? 'selected' : ''}>🔧 Repuesto</option>
                    <option value="MANO_OBRA" ${tipo === 'MANO_OBRA' ? 'selected' : ''}>👨‍🔧 Mano de Obra</option>
                </select>
            </div>
            <button type="button" onclick="eliminarItemCotizacion(this)" class="text-rose-500 hover:text-rose-700"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
        </div>
        <input type="text" class="ca-descripcion w-full p-2 border border-orange-300 rounded text-xs uppercase" placeholder="Descripción" value="${desc}" oninput="actualizarItemCotizacion(this)">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
            <input type="number" class="ca-cantidad w-full p-2 border border-orange-300 rounded text-xs text-center" value="${cant}" min="1" oninput="actualizarItemCotizacion(this)">
            <input type="number" class="ca-precio w-full p-2 border border-orange-300 rounded text-xs text-right" value="${precio}" step="0.01" min="0" oninput="actualizarItemCotizacion(this)">
            <input type="number" class="ca-costo w-full p-2 border border-orange-300 rounded text-xs text-right" value="${costo}" step="0.01" min="0" oninput="actualizarItemCotizacion(this)">
            
            <!-- IVA Toggle + Porcentaje -->
            <div class="md:col-span-2 flex items-center gap-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" class="ca-iva-activo w-4 h-4 text-orange-600 border-orange-300 rounded focus:ring-orange-500" ${ivaActivo ? 'checked' : ''} onchange="toggleIvaCotizacion(this)">
                    <span class="text-xs font-medium text-slate-700">IVA</span>
                </label>
                <div class="ca-iva-container ${!ivaActivo ? 'hidden' : ''} flex items-center gap-2">
                    <span class="text-xs text-slate-500">%</span>
                    <input type="number" class="ca-iva w-full p-2 border border-orange-300 rounded text-xs text-center" value="${ivaPorcentaje}" min="0" max="100" step="0.01" oninput="actualizarItemCotizacion(this)">
                </div>
            </div>
            
            <select class="ca-condicion w-full p-2 border border-orange-300 rounded text-xs bg-white" onchange="actualizarItemCotizacion(this)">
                <option value="NUEVO" ${cond === 'NUEVO' ? 'selected' : ''}>Nuevo</option>
                <option value="USADO" ${cond === 'USADO' ? 'selected' : ''}>Usado</option>
                <option value="SERVICIO" ${cond === 'SERVICIO' ? 'selected' : ''}>Servicio</option>
            </select>
        </div>
        <input type="text" class="ca-notas w-full p-2 border border-orange-300 rounded text-xs uppercase" placeholder="Notas" value="${notas}" oninput="actualizarItemCotizacion(this)">
        <input type="hidden" class="ca-producto-id" value="${prodId}">
        <input type="hidden" class="ca-proveedor-id" value="${provId}">
    `;
    container.appendChild(div);
    if (window.lucide) lucide.createIcons();
    
    if (!item) {
        window.caItems.push({});
        actualizarItemCotizacion(div.querySelector('.ca-descripcion'));
    } else {
        // Inicializar el item en caItems con los datos del producto seleccionado
        actualizarItemCotizacion(div.querySelector('.ca-descripcion'));
    }
}

function toggleIvaCotizacion(checkbox) {
    const container = checkbox.closest('.ca-item-row').querySelector('.ca-iva-container');
    const ivaInput = checkbox.closest('.ca-item-row').querySelector('.ca-iva');
    if (checkbox.checked) {
        container.classList.remove('hidden');
        if (!(parseFloat(ivaInput.value) > 0)) ivaInput.value = window.tasaIvaEmpresa;
    } else {
        container.classList.add('hidden');
        ivaInput.value = 0;
    }
    actualizarItemCotizacion(checkbox);
}

function actualizarItemCotizacion(input) {
    const row = input.closest('.ca-item-row');
    const index = parseInt(row.dataset.index);
    
    const tipo = row.querySelector('.ca-tipo').value;
    const descripcion = row.querySelector('.ca-descripcion').value.trim().toUpperCase();
    const cantidad = parseInt(row.querySelector('.ca-cantidad').value) || 1;
    const precio = parseFloat(row.querySelector('.ca-precio').value) || 0;
    const costo = parseFloat(row.querySelector('.ca-costo').value) || 0;
    const ivaActivo = row.querySelector('.ca-iva-activo')?.checked || false;
    const iva = ivaActivo ? (parseFloat(row.querySelector('.ca-iva').value) || 0) : 0;
    const condicion = row.querySelector('.ca-condicion').value;
    const notas = row.querySelector('.ca-notas').value.trim().toUpperCase();
    const producto_id = row.querySelector('.ca-producto-id').value || null;
    const proveedor_id = row.querySelector('.ca-proveedor-id').value || null;
    
    const subtotal = precio * cantidad;
    const ivaMonto = subtotal * (iva / 100);
    const total = subtotal + ivaMonto;
    
    window.caItems[index] = {
        orden_visual: index + 1,
        producto_id: producto_id ? parseInt(producto_id) : null,
        proveedor_id: proveedor_id || null,
        descripcion: descripcion,
        cantidad: cantidad,
        precio_unitario: precio,
        costo_unitario: costo,
        condicion_item: condicion,
        tipo_item: tipo,
        iva_porcentaje: iva,
        iva_activo: ivaActivo,
        iva_monto: ivaMonto,
        subtotal: subtotal,
        total: total,
        notas: notas,
        es_nuevo_hallazgo: 1
    };
    
    actualizarTotalesCotizacion();
}

function actualizarTotalesCotizacion() {
    let totalRepuestos = 0;
    let totalManoObra = 0;
    
    window.caItems.forEach(item => {
        if (item.tipo_item === 'REPUESTO') totalRepuestos += item.total;
        else totalManoObra += item.total;
    });
    
    document.getElementById('ca_total_repuestos').textContent = '$' + totalRepuestos.toFixed(2);
    document.getElementById('ca_total_mano_obra').textContent = '$' + totalManoObra.toFixed(2);
    document.getElementById('ca_total_adicional').textContent = '$' + (totalRepuestos + totalManoObra).toFixed(2);
}

// Actualizar totales de la orden dinámicamente vía AJAX
function actualizarTotalesOrden() {
    fetch(`${URLROOT}/orden/obtenerTotales/${window.ordenId}`)
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data) {
                const t = res.data;

                document.getElementById('totalRepuestos').textContent = '$' + Number(t.total_repuestos || 0).toFixed(2);
                document.getElementById('totalManoObra').textContent = '$' + Number(t.total_mano_obra || 0).toFixed(2);
                document.getElementById('totalGeneral').textContent = '$' + Number(t.total_general || 0).toFixed(2);

                const elAd = document.getElementById('totalAdicionales');
                if (elAd) elAd.textContent = '$' + Number(t.total_adicionales || 0).toFixed(2);
                const elConAd = document.getElementById('totalConAdicionales');
                if (elConAd) elConAd.textContent = '$' + Number(t.total_con_adicionales || 0).toFixed(2);
            }
        })
        .catch(() => {});
}

// Función para actualizar la UI del estado de la orden
function actualizarEstadoOrdenUI(nuevoEstado) {
    window.ordenEstado = nuevoEstado;
    const badgeColors = {
        'RECIBIDO': 'bg-amber-100 text-amber-800',
        'DIAGNOSTICANDO': 'bg-purple-100 text-purple-800',
        'EN_REPARACION': 'bg-blue-100 text-blue-800',
        'LISTO': 'bg-green-100 text-green-800',
        'ENTREGADO': 'bg-emerald-100 text-emerald-800',
        'CANCELADO': 'bg-red-100 text-red-800'
    };
    const badgeClass = badgeColors[nuevoEstado] || 'bg-gray-100 text-gray-800';
    document.getElementById('estadoOrdenBadge').className = badgeClass;
}

// Función para actualizar la UI del estado de aprobación
function actualizarEstadoAprobacionUI(nuevoEstado) {
    window.ordenEstadoAprobacion = nuevoEstado;
    const badgeColors = {
        'NO_REQUERIDA': 'bg-gray-100 text-gray-800',
        'PENDIENTE': 'bg-amber-100 text-amber-800',
        'ENVIADA': 'bg-blue-100 text-blue-800',
        'APROBADA': 'bg-green-100 text-green-800',
        'RECHAZADA': 'bg-red-100 text-red-800',
        'MODIFICADA': 'bg-orange-100 text-orange-800'
    };
    const badgeClass = badgeColors[nuevoEstado] || 'bg-gray-100 text-gray-800';
    document.getElementById('estadoAprobacionBadge').className = badgeClass;
    
    // Mostrar/ocultar botones según el estado
    const btnSolicitar = document.getElementById('btnSolicitarAprobacion');
    const btnMarcarAprobada = document.getElementById('btnMarcarAprobada');
    const btnReenviar = document.getElementById('btnReenviarCotizacion');
    const btnFacturar = document.getElementById('btnFacturarOrden');
    
    if (nuevoEstado === 'APROBADA') {
        btnSolicitar.classList.add('hidden');
        btnMarcarAprobada.classList.add('hidden');
        btnReenviar.classList.add('hidden');
        btnFacturar.classList.remove('hidden');
    } else if (nuevoEstado === 'ENVIADA') {
        btnSolicitar.classList.add('hidden');
        btnMarcarAprobada.classList.add('hidden');
        btnReenviar.classList.remove('hidden');
        btnFacturar.classList.add('hidden');
    } else {
        btnSolicitar.classList.remove('hidden');
        btnMarcarAprobada.classList.remove('hidden');
        btnReenviar.classList.remove('hidden');
        btnFacturar.classList.add('hidden');
    }
}

// Recargar items de la orden dinámicamente
async function recargarItemsOrden() {
    try {
        const response = await fetch(`${URLROOT}/orden/obtenerRepuestos/${window.ordenId}`);
        if (!response.ok) throw new Error('Error al cargar items');
        
        const res = await response.json();
        if (!res.success) throw new Error(res.mensaje || 'Error al cargar items');
        
        const repuestos = res.data;
        const tbodyEl = document.getElementById('listaItems');
        const vacioPlaceholderEl = document.getElementById('vacioPlaceholder');
        const tableContainer = document.getElementById('itemsTableContainer');
        const itemsCount = document.getElementById('itemsCount');
        if (itemsCount) itemsCount.textContent = repuestos ? repuestos.length : 0;
        
        if (!repuestos || repuestos.length === 0) {
            if (tbodyEl) tbodyEl.innerHTML = '';
            if (tableContainer) tableContainer.classList.add('hidden');
            if (vacioPlaceholderEl) vacioPlaceholderEl.classList.remove('hidden');
            // Actualizar totales a cero si no hay items
            if (res.totales) {
                actualizarTotalesOrdenDesdeRespuesta(res.totales);
            }
            return;
        }
        
        if (vacioPlaceholderEl) vacioPlaceholderEl.classList.add('hidden');
        if (tableContainer) tableContainer.classList.remove('hidden');
        
        let html = '';
        repuestos.forEach((rep, index) => {
            const tipoBadge = rep.tipo_item === 'REPUESTO' 
                ? '<span class="px-2 py-0.5 rounded text-xs font-bold bg-purple-100 text-purple-700">🔧 Repuesto</span>'
                : '<span class="px-2 py-0.5 rounded text-xs font-bold bg-blue-100 text-blue-700">👨‍🔧 Mano de Obra</span>';
            
            const ivaActivo = Number(rep.aplicar_iva ?? 0) === 1;
            const ivaContainerClass = ivaActivo ? '' : 'hidden';
            
            const deleteBtn = (window.ordenEstado !== 'ENTREGADO' && window.ordenEstado !== 'CANCELADO')
                ? `<button onclick="eliminarRepuestoOrden(${rep.id})" class="text-rose-500 hover:text-rose-700 p-1" title="Eliminar"><i data-lucide="trash-2" class="w-4 h-4"></i></button>`
                : '';
            
            html += `
                <tr class="hover:bg-slate-50" data-id="${rep.id}">
                    <td class="p-3 text-slate-600">${index + 1}</td>
                    <td class="p-3">${tipoBadge}</td>
                    <td class="p-3">
                        <p class="font-medium text-navy-blue">${rep.descripcion}</p>
                        ${rep.notas ? `<p class="text-[10px] text-slate-500">${rep.notas}</p>` : ''}
                    </td>
                    <td class="p-3 text-center">${rep.cantidad}</td>
                    <td class="p-3 text-right">$${Number(rep.precio_unitario).toFixed(2)}</td>
                    <td class="p-3 text-right">
                        <div class="flex items-center gap-2">
                            <label class="flex items-center gap-1 cursor-pointer">
                                <input type="checkbox" class="item-iva-activo w-4 h-4 text-purple-600 border-purple-300 rounded focus:ring-purple-500" 
                                       data-item-id="${rep.id}"
                                       ${ivaActivo ? 'checked' : ''}
                                       onchange="toggleIvaItem(this)">
                                <span class="text-xs font-medium text-slate-700">IVA</span>
                            </label>
                            <div class="item-iva-container ${ivaActivo ? '' : 'hidden'} flex items-center gap-1">
                                <span class="text-xs text-slate-500">%</span>
                                <input type="number" class="item-iva w-full p-1 border border-slate-300 rounded text-xs text-center" 
                                       value="${rep.iva_porcentaje ?? 0}" 
                                       min="0" max="100" step="0.01"
                                       data-item-id="${rep.id}"
                                       oninput="actualizarIvaItem(this)">
                            </div>
                        </div>
                    </td>
                    <td class="p-3 text-right font-bold text-navy-blue">$${Number(rep.total).toFixed(2)}</td>
                    <td class="p-3 text-center">${deleteBtn}</td>
                </tr>
            `;
        });
        
        if (tbodyEl) tbodyEl.innerHTML = html;
        
        if (window.lucide) lucide.createIcons();
        
        // Actualizar totales si vienen en la respuesta
        if (res.totales) {
            actualizarTotalesOrdenDesdeRespuesta(res.totales);
        }
        
    } catch (error) {
        console.error('Error recargando items:', error);
        AppUtils.showToast('Error al recargar items', 'error');
    }
}

// Actualizar totales de la orden desde respuesta del servidor
function actualizarTotalesOrdenDesdeRespuesta(totales) {
    const totalRepuestos = Number(totales.total_repuestos || 0);
    const totalManoObra = Number(totales.total_mano_obra || 0);
    const totalGeneral = Number(totales.total_general || 0);   // ya incluye IVA

    document.getElementById('totalRepuestos').textContent = '$' + totalRepuestos.toFixed(2);
    document.getElementById('totalManoObra').textContent = '$' + totalManoObra.toFixed(2);
    document.getElementById('totalGeneral').textContent = '$' + totalGeneral.toFixed(2);

    const tablaRepuestos = document.getElementById('tablaTotalRepuestos');
    const tablaManoObra = document.getElementById('tablaTotalManoObra');
    const tablaGeneral = document.getElementById('tablaTotalGeneral');
    if (tablaRepuestos) tablaRepuestos.textContent = '$' + totalRepuestos.toFixed(2);
    if (tablaManoObra) tablaManoObra.textContent = '$' + totalManoObra.toFixed(2);
    if (tablaGeneral) tablaGeneral.textContent = '$' + totalGeneral.toFixed(2);

    const totalAdicionalesEl = document.getElementById('totalAdicionales');
    const totalConAdicionalesEl = document.getElementById('totalConAdicionales');
    if (totalAdicionalesEl && totalConAdicionalesEl) {
        const totalAdicionales = Number(String(totalAdicionalesEl.textContent).replace(/[^0-9.,-]/g, '').replace(',', '')) || 0;
        totalConAdicionalesEl.textContent = '$' + (totalGeneral + totalAdicionales).toFixed(2);
    }
}

// Toggle IVA por item individual (en la tabla de repuestos)
function toggleIvaItem(checkbox) {
    const itemId = checkbox.dataset.itemId;
    const container = checkbox.closest('td').querySelector('.item-iva-container');
    const ivaInput = checkbox.closest('td').querySelector('.item-iva');
    const aplicarIva = checkbox.checked;
    // Mostrar/ocultar input
    if (aplicarIva) {
        container.classList.remove('hidden');
        // Si el input está vacío, usar la tasa por defecto de la empresa
        if (!(parseFloat(ivaInput.value) > 0)) {
            ivaInput.value = window.tasaIvaEmpresa;
        }
    } else {
        container.classList.add('hidden');
        ivaInput.value = 0;
    }
    // Actualizar en servidor: enviar porcentaje y el flag aplicar_iva
    actualizarIvaItemServidor(itemId, ivaInput.value, aplicarIva);
}

// Actualizar IVA por item individual (input porcentaje)
function actualizarIvaItem(input) {
    const itemId = input.dataset.itemId;
    const ivaActivo = input.closest('td').querySelector('.item-iva-activo')?.checked ?? false;
    const ivaPorcentaje = ivaActivo ? (parseFloat(input.value) || 0) : 0;
    
    actualizarIvaItemServidor(itemId, ivaPorcentaje, ivaActivo);
}

// Actualizar IVA de item en servidor
async function actualizarIvaItemServidor(itemId, ivaPorcentaje, aplicarIva) {
    try {
        const response = await fetch(`${URLROOT}/orden/actualizarIvaItem`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
            body: JSON.stringify({ item_id: itemId, iva_porcentaje: ivaPorcentaje, aplicar_iva: aplicarIva })
        });
        const res = await response.json();
        if (res.success) {
            // Actualizar totales en la UI
            if (res.totales) {
                actualizarTotalesOrdenDesdeRespuesta(res.totales);
            }
            // Actualizar el total del item en la fila
            const row = document.querySelector(`tr[data-id="${itemId}"]`);
            if (row && res.item_total) {
                const totalCell = row.querySelector('td:nth-child(7)');
                if (totalCell) totalCell.textContent = '$' + Number(res.item_total).toFixed(2);
            }
        } else {
            AppUtils.showToast(res.mensaje || 'Error al actualizar IVA', 'error');
        }
    } catch (e) {
        console.error('Error actualizando IVA item:', e);
        AppUtils.showToast('Error de conexión', 'error');
    }
}

// Sincronizar facturación con la orden actual
async function sincronizarFacturacionConOrden() {
    try {
        const resp = await fetch(`${URLROOT}/orden/sincronizarFacturacion/${window.ordenId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' }
        });
        const res = await resp.json();
        if (res.success && res.totales) {
            actualizarTotalesOrdenDesdeRespuesta(res.totales);
        }
        return res;
    } catch (e) {
        console.error('Error sincronizando facturación:', e);
        return null;
    }
}

function eliminarItemCotizacion(btn) {
    const row = btn.closest('.ca-item-row');
    const index = parseInt(row.dataset.index);
    window.caItems.splice(index, 1);
    row.remove();
    
    // Reordenar
    document.querySelectorAll('.ca-item-row').forEach((r, i) => {
        r.dataset.index = i;
        r.querySelector('span').textContent = i + 1;
    });
    window.caItemVisual = window.caItems.length;
    actualizarTotalesCotizacion();
}

function guardarCotizacionAdicional(enviar = false) {
    const motivo = document.getElementById('ca_motivo').value.trim().toUpperCase();
    const descripcion = document.getElementById('ca_descripcion').value.trim().toUpperCase();
    
    if (!motivo || !descripcion) {
        AppUtils.showToast('Motivo y descripción son obligatorios', 'warning');
        return;
    }
    
    if (window.caItems.length === 0) {
        AppUtils.showToast('Debe agregar al menos un item', 'warning');
        return;
    }
    
    const itemsValidos = window.caItems.filter(i => i.descripcion);
    if (itemsValidos.length === 0) {
        AppUtils.showToast('Los items deben tener descripción', 'warning');
        return;
    }
    
    fetch(`${URLROOT}/orden/crearCotizacionAdicional`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
        body: JSON.stringify({
            orden_id: window.ordenId,
            motivo: motivo,
            descripcion_trabajos_nuevos: descripcion,
            items: itemsValidos
        })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast(res.mensaje, 'success');
            cerrarModalCotizacion();
            // Actualizar lista de cotizaciones dinámicamente
            if (res.cotizacion) {
                agregarCotizacionALista(res.cotizacion);
            }
            if (enviar && res.cotizacion_id) {
                setTimeout(() => enviarCotizacionAdicional(res.cotizacion_id), 500);
            }
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    })
    .catch(() => AppUtils.showToast('Error de conexión', 'error'));
}

function guardarYEnviarCotizacion() {
    guardarCotizacionAdicional(true);
}

function enviarCotizacionAdicional(cotizacionId) {
    fetch(`${URLROOT}/orden/enviarCotizacionAdicional/${cotizacionId}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' }
    })
    .then(r => r.json())
    .then(res => {
        AppUtils.showToast(res.mensaje, res.success ? 'success' : 'error');
        if (res.success) actualizarCotizacionEnLista(cotizacionId, 'ENVIADA');
    });
}

function eliminarRepuestoOrden(itemId) {
    AppUtils.confirmAction(
        '¿Eliminar este repuesto/item?',
        '',
        async () => {
            const response = await fetch(`${URLROOT}/orden/eliminarRepuesto`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
                body: JSON.stringify({ item_id: itemId })
            });
            const res = await response.json();
            if (res.success) {
                AppUtils.showToast('Item eliminado', 'success');
                await recargarItemsOrden();
                if (res.totales) {
                    actualizarTotalesOrdenDesdeRespuesta(res.totales);
                }
                // Sincronizar facturación si hay borrador
                await sincronizarFacturacionConOrden();
            } else {
                AppUtils.showToast(res.mensaje || 'Error', 'error');
            }
        }
    );
}

function subirAdjunto(file) {
    if (!file) return;
    
    const formData = new FormData();
    formData.append('orden_id', window.ordenId);
    formData.append('archivo', file);
    formData.append('tipo', 'FOTO_DANADO');
    formData.append('descripcion', 'Foto subida desde detalle de orden');
    
    fetch(`${URLROOT}/orden/subirAdjunto`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast('Foto subida', 'success');
            // Agregar adjunto al grid dinámicamente
            const grid = document.getElementById('adjuntos-grid');
            if (grid) {
                const card = document.createElement('div');
                card.className = 'relative group bg-white border border-slate-200 rounded-xl overflow-hidden';
                card.dataset.adjId = res.adjunto_id;
                const isImage = file.type.startsWith('image/');
                card.innerHTML = `
                    ${isImage ? `<img src="${URLROOT}/${res.ruta}" alt="${file.name}" class="w-full h-32 object-cover">` : '<div class="w-full h-32 bg-slate-100 flex items-center justify-center"><i data-lucide="file" class="w-12 h-12 text-slate-400"></i></div>'}
                    <div class="p-2">
                        <p class="text-xs font-medium text-navy-blue truncate">${file.name}</p>
                        <p class="text-[10px] text-slate-500">${file.type} • ${new Date().toLocaleString('es-ES')}</p>
                    </div>
                    <div class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button onclick="eliminarAdjunto(${res.adjunto_id})" class="bg-red-500 text-white p-1 rounded hover:bg-red-600" title="Eliminar">
                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                        </button>
                    </div>
                `;
                // Remover placeholder si existe
                const placeholder = grid.querySelector('.text-center.py-8');
                if (placeholder) placeholder.remove();
                grid.appendChild(card);
                if (window.lucide) lucide.createIcons();
            }
            // Actualizar contador
            const countEl = document.querySelector('h3.flex.items-center.gap-2');
            if (countEl) {
                const currentCount = parseInt(countEl.textContent.match(/\((\d+)\)/)?.[1] || '0');
                countEl.innerHTML = countEl.innerHTML.replace(/\(\d+\)/, `(${currentCount + 1})`);
            }
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    });
}

function eliminarAdjunto(adjuntoId) {
    AppUtils.confirmAction(
        '¿Eliminar este adjunto?',
        '',
        async () => {
            const response = await fetch(`${URLROOT}/orden/eliminarAdjunto`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
                body: JSON.stringify({ adjunto_id: adjuntoId })
            });
            const res = await response.json();
            if (res.success) {
                AppUtils.showToast('Adjunto eliminado', 'success');
            actualizarAdjuntosUI();
            } else {
                AppUtils.showToast(res.mensaje || 'Error', 'error');
            }
        }
    );
}

// Side Panel para Historial de Aprobaciones
function verLogAprobaciones() {
    const panel = document.getElementById('sidepanelAprobaciones');
    const backdrop = document.getElementById('sidepanelAprobacionesBackdrop');
    const drawer = document.getElementById('sidepanelAprobacionesDrawer');
    const content = document.getElementById('sidepanelAprobacionesContent');

    clearTimeout(panel._closeTimer);
    panel.classList.remove('hidden');
    panel.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    content.innerHTML = '<div class="py-16 text-center text-slate-400"><i data-lucide="loader-2" class="mx-auto mb-3 h-8 w-8 animate-spin"></i><p class="text-sm">Cargando historial...</p></div>';
    if (window.lucide) lucide.createIcons();

    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            drawer.classList.remove('translate-x-full');
        });
    });
    
    fetch(`${URLROOT}/orden/logAprobaciones/${window.ordenId}`)
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data.length > 0) {
                let html = '<div class="space-y-3">';
                res.data.forEach(log => {
                    const montos = log.montos_json ? JSON.parse(log.montos_json) : null;
                    const tipoIcon = {
                        'SOLICITUD_ENVIADA': '📤',
                        'APROBADA_CLIENTE': '✅',
                        'RECHAZADA_CLIENTE': '❌',
                        'MODIFICADA_MECANICO': '🔧',
                        'COTIZACION_ENVIADA': '📋',
                        'COTIZACION_APROBADA': '✅',
                        'COTIZACION_RECHAZADA': '❌',
                        'APROBADA_SISTEMA': '✅',
                        'FACTURADA': '🧾',
                        'REENVIO_COTIZACION': '🔄'
                    };
                    const icon = tipoIcon[log.tipo_evento] || '📝';
                    html += `
                        <div class="border-l-2 border-slate-200 pl-4 pb-4 relative">
                            <div class="absolute left-[-6px] top-0 w-2 h-2 rounded-full bg-slate-400"></div>
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-medium text-slate-800 flex items-center gap-2">
                                        <span class="text-lg">${icon}</span>
                                        ${log.tipo_evento}
                                    </p>
                                    <p class="text-xs text-slate-500">${new Date(log.fecha).toLocaleString()} • Por: ${log.usuario_staff_nombre || log.usuario_username || log.cliente_nombre || 'Sistema'} (${log.usuario_tipo})</p>
${log.detalle ? `<p class="text-sm text-slate-600 mt-1">${log.detalle}</p>` : ''}
${montos ? `<div class="mt-3 grid grid-cols-3 gap-2 rounded-xl bg-slate-100 p-3 text-xs"><div><span class="block text-slate-500">Repuestos</span><strong class="text-slate-800">$${Number(montos.total_repuestos || 0).toFixed(2)}</strong></div><div><span class="block text-slate-500">Mano de obra</span><strong class="text-slate-800">$${Number(montos.total_mano_obra || 0).toFixed(2)}</strong></div><div><span class="block text-slate-500">Total</span><strong class="text-purple-700">$${Number(montos.total_general || 0).toFixed(2)}</strong></div></div>` : ''}
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-600">${log.estado_anterior}</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4 text-slate-400"></i>
                                    <span class="px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-700">${log.estado_nuevo}</span>
                                </div>
                            </div>
                        </div>`;
                });
                html += '</div>';
                content.innerHTML = html;
                if (window.lucide) lucide.createIcons();
            } else {
                content.innerHTML = '<div class="text-center text-slate-400 py-8"><i data-lucide="history" class="w-12 h-12 mx-auto mb-2 opacity-50"></i><p>No hay historial de aprobaciones</p></div>';
                if (window.lucide) lucide.createIcons();
            }
        })
        .catch(() => {
            content.innerHTML = '<div class="text-center text-red-500 py-8"><i data-lucide="alert-circle" class="w-12 h-12 mx-auto mb-2"></i><p>Error al cargar historial</p></div>';
        });
}

function cerrarSidepanelAprobaciones() {
    const panel = document.getElementById('sidepanelAprobaciones');
    const backdrop = document.getElementById('sidepanelAprobacionesBackdrop');
    const drawer = document.getElementById('sidepanelAprobacionesDrawer');

    backdrop.classList.add('opacity-0');
    drawer.classList.add('translate-x-full');
    document.body.style.overflow = '';

    clearTimeout(panel._closeTimer);
    panel._closeTimer = setTimeout(() => {
        panel.classList.add('hidden');
        panel.setAttribute('aria-hidden', 'true');
    }, 300);
}

document.addEventListener('keydown', event => {
    const panel = document.getElementById('sidepanelAprobaciones');
    if (event.key === 'Escape' && panel && !panel.classList.contains('hidden')) {
        cerrarSidepanelAprobaciones();
    }
});

// Acciones para Cotizaciones Adicionales
async function aprobarCotizacionAdicional(cotizacionId) {
    AppUtils.confirmAction(
        '¿Aprobar esta cotización adicional?',
        'Esto anexará los items a la orden de servicio y actualizará el borrador en facturación.',
        async () => {
            try {
                const response = await fetch(`${URLROOT}/orden/aprobarCotizacionAdicional`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
                    body: JSON.stringify({ cotizacion_id: cotizacionId, accion: 'aprobar' })
                });
                const res = await response.json();
                if (res.success) {
                    AppUtils.showToast('Cotización aprobada y anexada a la orden', 'success');
                    // Actualizar UI dinámicamente
                    actualizarCotizacionEnLista(cotizacionId, 'APROBADA');
                    // Actualizar totales de la orden dinámicamente
                    actualizarTotalesOrden();
                    // Recargar items de la orden dinámicamente
                    await recargarItemsOrden();
                } else {
                    AppUtils.showToast(res.mensaje || 'Error al aprobar', 'error');
                }
            } catch (e) {
                AppUtils.showToast('Error de conexión', 'error');
            }
        },
        'question',
        'Sí, aprobar',
        '#10b981',
        'Cancelar'
    );
}

async function rechazarCotizacionAdicional(cotizacionId) {
    const { value: comentario } = await AppAlert.fire({
        title: 'Rechazar Cotización',
        html: '<p class="text-left">¿Rechazar esta cotización adicional?</p><textarea id="ca_rechazo_comentario" class="w-full p-3 border border-slate-300 rounded-lg mt-2" rows="3" placeholder="Motivo del rechazo (opcional)"></textarea>',
        showCancelButton: true,
        confirmButtonText: 'Sí, rechazar',
        confirmButtonColor: '#ef4444',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            return document.getElementById('ca_rechazo_comentario').value;
        }
    });
    
    if (comentario === undefined) return;
    
    try {
        const response = await fetch(`${URLROOT}/orden/aprobarCotizacionAdicional`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
            body: JSON.stringify({ cotizacion_id: cotizacionId, accion: 'rechazar', comentario })
        });
        const res = await response.json();
        if (res.success) {
            AppUtils.showToast('Cotización rechazada', 'success');
            actualizarCotizacionEnLista(cotizacionId, 'RECHAZADA');
            actualizarTotalesOrden();
        } else {
            AppUtils.showToast(res.mensaje || 'Error al rechazar', 'error');
        }
    } catch (e) {
        AppUtils.showToast('Error de conexión', 'error');
    }
}

async function eliminarCotizacionAdicional(cotizacionId) {
    AppUtils.confirmAction(
        '¿Eliminar esta cotización adicional?',
        'Esta acción no se puede deshacer.',
        async () => {
            try {
                const response = await fetch(`${URLROOT}/orden/eliminarCotizacionAdicional`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' },
                    body: JSON.stringify({ cotizacion_id: cotizacionId })
                });
                const res = await response.json();
                if (res.success) {
                    AppUtils.showToast('Cotización eliminada', 'success');
                    // Eliminar del DOM
                    const el = document.querySelector(`[data-ca-id="${cotizacionId}"]`);
                    if (el) el.remove();
                    // Actualizar contador
                    const countEl = document.getElementById('cotizacionesCount');
                    if (countEl) countEl.textContent = Math.max(0, document.querySelectorAll('[data-ca-id]').length);
                    if (document.querySelectorAll('[data-ca-id]').length === 0) {
                        document.getElementById('cotizacionesVacioPlaceholder').classList.remove('hidden');
                    }
                } else {
                    AppUtils.showToast(res.mensaje || 'Error al eliminar', 'error');
                }
            } catch (e) {
                AppUtils.showToast('Error de conexión', 'error');
            }
        }
    );
}

function actualizarCotizacionEnLista(cotizacionId, nuevoEstado) {
    const el = document.querySelector(`[data-ca-id="${cotizacionId}"]`);
    if (!el) return;
    
    const estadoColors = {
        'APROBADA': 'border-green-300 bg-green-50',
        'RECHAZADA': 'border-red-300 bg-red-50',
        'ENVIADA': 'bg-amber-50 border-amber-200',
        'BORRADOR': 'bg-amber-50 border-amber-200'
    };
    const badgeColors = {
        'APROBADA': 'bg-green-100 text-green-800',
        'RECHAZADA': 'bg-red-100 text-red-800',
        'ENVIADA': 'bg-blue-100 text-blue-800',
        'BORRADOR': 'bg-gray-100 text-gray-800'
    };
    
    el.className = `border border-slate-200 rounded-xl overflow-hidden ${estadoColors[nuevoEstado] || ''}`;
    el.querySelector('span.px-3').className = `px-3 py-1 rounded-full text-xs font-bold uppercase ${badgeColors[nuevoEstado] || ''}`;
    el.querySelector('span.px-3').textContent = nuevoEstado;
    
    // Actualizar botones de acción según el nuevo estado
    const accionesDiv = el.querySelector('.px-4.py-3.border-t');
    if (accionesDiv) {
        // Remover botones previos
        accionesDiv.innerHTML = '';
        
        // Agregar botones según el estado
        const botones = {
            'BORRADOR': `
                <button onclick="enviarCotizacionAdicional(${cotizacionId})" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-bold hover:bg-blue-700 transition flex items-center justify-center gap-2">
                    <i data-lucide="send" class="w-4 h-4"></i> Enviar al Cliente
                </button>
                <button onclick="eliminarCotizacionAdicional(${cotizacionId})" class="px-4 bg-rose-600 text-white py-2 rounded-lg font-bold hover:bg-rose-700 transition flex items-center justify-center gap-2">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> Eliminar
                </button>
            `,
            'ENVIADA': `
                <button onclick="aprobarCotizacionAdicional(${cotizacionId})" class="flex-1 bg-emerald-600 text-white py-2 rounded-lg font-bold hover:bg-emerald-700 transition flex items-center justify-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i> Aprobar y Anexar
                </button>
                <button onclick="rechazarCotizacionAdicional(${cotizacionId})" class="px-4 bg-red-600 text-white py-2 rounded-lg font-bold hover:bg-red-700 transition flex items-center justify-center gap-2">
                    <i data-lucide="x-circle" class="w-4 h-4"></i> Rechazar
                </button>
            `,
            'APROBADA': '',
            'RECHAZADA': ''
        };
        
        if (botones[nuevoEstado]) {
            accionesDiv.innerHTML = botones[nuevoEstado];
        }
    }
}

// Agregar cotización nueva a la lista dinámicamente
function agregarCotizacionALista(ca) {
    const container = document.getElementById('cotizaciones-adicionales-list');
    if (!container) return;
    
    // Si estaba el mensaje "No hay cotizaciones", eliminarlo
    const emptyMsg = container.querySelector('.text-center.py-8');
    if (emptyMsg) emptyMsg.remove();
    
    const estadoColors = {
        'BORRADOR': 'bg-amber-50 border-amber-200',
        'ENVIADA': 'bg-amber-50 border-amber-200',
        'APROBADA': 'border-green-300 bg-green-50',
        'RECHAZADA': 'border-red-300 bg-red-50',
        'EXPIRADA': 'bg-gray-100 border-gray-200'
    };
    const badgeColors = {
        'BORRADOR': 'bg-gray-100 text-gray-800',
        'ENVIADA': 'bg-blue-100 text-blue-800',
        'APROBADA': 'bg-green-100 text-green-800',
        'RECHAZADA': 'bg-red-100 text-red-800',
        'EXPIRADA': 'bg-gray-100 text-gray-500'
    };
    
    const div = document.createElement('div');
    div.className = `border border-slate-200 rounded-xl overflow-hidden ${estadoColors[ca.estado] || ''}`;
    div.dataset.caId = ca.id;
    
    const fechaCreacion = ca.fecha_creacion ? new Date(ca.fecha_creacion).toLocaleString('es-ES', {day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'}) : '';
    
    div.innerHTML = `
        <div class="p-4 border-b border-slate-200 flex justify-between items-start">
            <div>
                <p class="font-bold text-slate-800">${ca.numero_cotizacion}</p>
                <p class="text-xs text-slate-500">${fechaCreacion}</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase ${badgeColors[ca.estado] || ''}">
                ${ca.estado}
            </span>
        </div>
        <div class="p-4">
            <p class="text-sm text-slate-700 mb-2"><strong>Motivo:</strong> ${ca.motivo}</p>
            <p class="text-sm text-slate-700 mb-3"><strong>Trabajos:</strong> ${ca.descripcion_trabajos_nuevos}</p>
            <div class="grid grid-cols-3 gap-2 text-sm">
                <div class="bg-white p-2 rounded border">
                    <p class="text-xs text-slate-500">Repuestos Nuevos</p>
                    <p class="font-bold text-purple-700">$${Number(ca.total_repuestos_nuevos).toFixed(2)}</p>
                </div>
                <div class="bg-white p-2 rounded border">
                    <p class="text-xs text-slate-500">Mano de Obra Nueva</p>
                    <p class="font-bold text-blue-700">$${Number(ca.total_mano_obra_nueva).toFixed(2)}</p>
                </div>
                <div class="bg-white p-2 rounded border border-2 border-orange-300">
                    <p class="text-xs text-slate-500">Total Adicional</p>
                    <p class="font-black text-orange-700">$${Number(ca.total_adicional).toFixed(2)}</p>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-200 text-sm">
                <p class="text-slate-600"><strong>Total Acumulado:</strong> <span class="font-black text-navy-blue">$${Number(ca.total_acumulado).toFixed(2)}</span></p>
            </div>
        </div>
        ${ca.adjuntos && ca.adjuntos.length > 0 ? `
        <div class="px-4 pb-4 border-t border-slate-200">
            <p class="text-xs font-bold text-slate-500 uppercase mb-2">Fotos de hallazgos:</p>
            <div class="flex gap-2 overflow-x-auto">
                ${ca.adjuntos.map(adj => `<img src="${URLROOT}/${adj.ruta_archivo}" alt="" class="h-20 w-auto object-cover rounded border">`).join('')}
            </div>
        </div>` : ''}
        
        <!-- Acciones para cotizaciones en BORRADOR o ENVIADA -->
        ${['BORRADOR', 'ENVIADA'].includes(ca.estado) ? `
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex gap-2">
            ${ca.estado === 'ENVIADA' ? `
            <button onclick="aprobarCotizacionAdicional(${ca.id})" class="flex-1 bg-emerald-600 text-white py-2 rounded-lg font-bold hover:bg-emerald-700 transition flex items-center justify-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Aprobar y Anexar
            </button>
            <button onclick="rechazarCotizacionAdicional(${ca.id})" class="px-4 bg-red-600 text-white py-2 rounded-lg font-bold hover:bg-red-700 transition flex items-center gap-2">
                <i data-lucide="x-circle" class="w-4 h-4"></i> Rechazar
            </button>` : `
            <button onclick="enviarCotizacionAdicional(${ca.id})" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-bold hover:bg-blue-700 transition flex items-center justify-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i> Enviar al Cliente
            </button>`}
            <button onclick="eliminarCotizacionAdicional(${ca.id})" class="px-4 bg-rose-600 text-white py-2 rounded-lg font-bold hover:bg-rose-700 transition flex items-center gap-2">
                <i data-lucide="trash-2" class="w-4 h-4"></i> Eliminar
            </button>
        </div>` : ''}
    `;
    
    container.prepend(div);
    if (window.lucide) lucide.createIcons();
    
    // Actualizar contador y ocultar placeholder
    const countEl = document.getElementById('cotizacionesCount');
    if (countEl) countEl.textContent = document.querySelectorAll('[data-ca-id]').length;
    const placeholder = document.getElementById('cotizacionesVacioPlaceholder');
    if (placeholder) placeholder.classList.add('hidden');
}

function imprimirOrden() {
    window.open(`${URLROOT}/orden/imprimir/${window.ordenId}`, '_blank');
}

function imprimirOrdenSinCostos() {
    window.open(`${URLROOT}/orden/imprimirSinCostos/${window.ordenId}`, '_blank');
}

function enviarEmailCliente() {
    AppUtils.showToast('Función en desarrollo', 'info');
}

function reenviarCotizacion() {
    AppUtils.confirmAction(
        '¿Reenviar la cotización al cliente?',
        'Esto reseteará el estado a PENDIENTE y enviará un nuevo email al cliente para que apruebe o rechace.',
        async () => {
            const response = await fetch(`${URLROOT}/orden/reenviarCotizacion/${window.ordenId}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo json_encode($_SESSION['csrf_token'] ?? "", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' }
            });
            const res = await response.json();
            AppUtils.showToast(res.mensaje, res.success ? 'success' : 'error');
            if (res.success) actualizarEstadoAprobacionUI('ENVIADA');
        },
        'warning',
        'Sí, reenviar',
        '#f59e0b',
        'Cancelar'
    );
}
</script>