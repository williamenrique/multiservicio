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
            <?php if ($orden->estado_aprobacion === 'PENDIENTE' || $orden->estado_aprobacion === 'ENVIADA'): ?>
            <button onclick="solicitarAprobacion()" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-blue-700 transition flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i> Enviar Aprobación
            </button>
            <button onclick="marcarComoAprobada()" class="bg-emerald-600 text-white px-4 py-2 rounded-lg font-bold hover:bg-emerald-700 transition flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Marcar Aprobada
            </button>
            <?php elseif ($orden->estado_aprobacion === 'APROBADA' || $orden->estado_aprobacion === 'NO_REQUERIDA'): ?>
            <a href="<?php echo URLROOT; ?>/facturacion?orden_id=<?php echo $orden->id; ?>" class="bg-neon-green text-navy-blue px-4 py-2 rounded-lg font-bold hover:brightness-110 transition flex items-center gap-2">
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
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase 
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
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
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
                        <i data-lucide="package" class="text-purple-600"></i> Repuestos e Items (<?php echo count($orden->repuestos ?? []); ?>)
                    </h3>
                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                    <button onclick="mostrarFormItemManual('REPUESTO')" class="text-xs bg-purple-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1">
                        <i data-lucide="plus" class="w-3 h-3"></i> Agregar Item
                    </button>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($orden->repuestos)): ?>
                <div class="overflow-x-auto">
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
                        <tbody class="divide-y divide-slate-100">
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
                                <td class="p-3 text-right"><?php echo $rep->iva_porcentaje; ?>%</td>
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
                                <td class="p-3 text-right text-navy-blue">$<?php echo number_format($orden->total_repuestos ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr class="font-bold">
                                <td colspan="6" class="p-3 text-right text-slate-600">Total Mano de Obra:</td>
                                <td class="p-3 text-right text-navy-blue">$<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr class="font-black text-lg bg-neon-green/10">
                                <td colspan="6" class="p-3 text-right text-neon-green">TOTAL GENERAL:</td>
                                <td class="p-3 text-right text-neon-green font-black">$<?php echo number_format($orden->total_general ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-8 text-slate-400">
                    <i data-lucide="package" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                    <p>No hay repuestos ni items agregados</p>
                </div>
                <?php endif; ?>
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
                        <i data-lucide="image" class="text-purple-600"></i> Adjuntos / Fotos (<?php echo count($orden->adjuntos ?? []); ?>)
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
                        <div class="relative group bg-white border border-slate-200 rounded-xl overflow-hidden">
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
                        <i data-lucide="calculator" class="text-orange-600"></i> Cotizaciones Adicionales (<?php echo count($orden->cotizaciones_adicionales ?? []); ?>)
                    </h3>
                    <?php if ($orden->estado !== 'ENTREGADO' && $orden->estado !== 'CANCELADO'): ?>
                    <button onclick="crearCotizacionAdicional()" class="text-xs bg-orange-600 text-white px-2 py-1 rounded-lg font-black uppercase hover:scale-105 transition-all flex items-center gap-1">
                        <i data-lucide="plus" class="w-3 h-3"></i> Nueva Cotización
                    </button>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($orden->cotizaciones_adicionales)): ?>
                <div class="space-y-4">
                    <?php foreach ($orden->cotizaciones_adicionales as $ca): ?>
                    <div class="border border-slate-200 rounded-xl overflow-hidden <?php echo $ca->estado === 'APROBADA' ? 'border-green-300 bg-green-50' : ($ca->estado === 'RECHAZADA' ? 'border-red-300 bg-red-50' : 'bg-amber-50 border-amber-200'); ?>">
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
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8 text-slate-400">
                    <i data-lucide="calculator" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                    <p>No hay cotizaciones adicionales</p>
                </div>
                <?php endif; ?>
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
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between"><span class="text-slate-600">Total Repuestos</span><span class="font-bold text-purple-700">$<?php echo number_format($orden->total_repuestos ?? 0, 2); ?></span></div>
                    <div class="flex justify-between"><span class="text-slate-600">Total Mano de Obra</span><span class="font-bold text-blue-700">$<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></span></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2"><span class="text-slate-600">IVA (19%)</span><span class="font-bold text-slate-700">$<?php echo number_format(($orden->total_general ?? 0) * 0.19 / 1.19, 2); ?></span></div>
                    <div class="flex justify-between text-lg border-t-2 border-slate-300 pt-3"><span class="font-black text-navy-blue">TOTAL GENERAL</span><span class="font-black text-neon-green">$<?php echo number_format($orden->total_general ?? 0, 2); ?></span></div>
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
                        <span class="font-bold text-orange-700">$<?php echo number_format($totalAdicionales, 2); ?></span>
                    </div>
                    <div class="flex justify-between text-lg font-black text-navy-blue">
                        <span>TOTAL CON ADICIONALES</span>
                        <span>$<?php echo number_format(($orden->total_general ?? 0) + $totalAdicionales, 2); ?></span>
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
                <div id="ca-items-container" class="space-y-2"></div>
                <button type="button" onclick="agregarItemCotizacion()" class="w-full bg-orange-600 text-white py-2 rounded-lg font-bold uppercase hover:bg-orange-700 transition flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Agregar Item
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

<script src="<?php echo URL_JS; ?>taller_detalle_orden.js"></script>

<script>
// Variables globales
window.ordenId = <?php echo $orden->id; ?>;
window.ordenEstado = '<?php echo $orden->estado; ?>';
window.ordenEstadoAprobacion = '<?php echo $orden->estado_aprobacion; ?>';
window.caItems = [];
window.caItemVisual = 0;

// Funciones para modales
function abrirModalEditar() {
    window.location.href = `${URLROOT}/orden/editar/${window.ordenId}`;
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
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' },
        body: JSON.stringify({ orden_id: window.ordenId, estado: nuevoEstado, comentario })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast('Estado actualizado', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    })
    .catch(() => AppUtils.showToast('Error de conexión', 'error'));
    
    cerrarModalEstado();
}

function solicitarAprobacion() {
    fetch(`${URLROOT}/orden/solicitarAprobacion/${window.ordenId}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' }
    })
    .then(r => r.json())
    .then(res => {
        AppUtils.showToast(res.mensaje, res.success ? 'success' : 'error');
        if (res.success) setTimeout(() => location.reload(), 1500);
    });
}

function marcarComoAprobada() {
    if (!confirm('¿Marcar esta orden como APROBADA?\n\nEsto:\n• Cambiará el estado de aprobación a APROBADA\n• Registrará la aprobación en el historial\n• Enviará email de confirmación al cliente\n• Creará/actualizará el borrador en Facturación con los repuestos y mano de obra\n\n¿Continuar?')) return;

    fetch(`${URLROOT}/orden/marcarAprobada`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' },
        body: JSON.stringify({ orden_id: window.ordenId })
    })
    .then(r => r.json())
    .then(res => {
        AppUtils.showToast(res.mensaje, res.success ? 'success' : 'error');
        if (res.success) setTimeout(() => location.reload(), 1500);
    });
}

function crearCotizacionAdicional() {
    window.caItems = [];
    window.caItemVisual = 0;
    document.getElementById('ca_motivo').value = '';
    document.getElementById('ca_descripcion').value = '';
    document.getElementById('ca-items-container').innerHTML = '';
    actualizarTotalesCotizacion();
    document.getElementById('modalCotizacion').classList.remove('hidden');
    document.getElementById('modalCotizacion').classList.add('flex');
}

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
    const iva = item?.iva_porcentaje || 19;
    const cond = item?.condicion_item || (tipo === 'MANO_OBRA' ? 'SERVICIO' : 'NUEVO');
    const notas = item?.notas || '';
    const prodId = item?.producto_id || '';
    const provId = item?.proveedor_id || '';
    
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
            <input type="number" class="ca-iva w-full p-2 border border-orange-300 rounded text-xs text-center" value="${iva}" min="0" max="100" step="0.01" oninput="actualizarItemCotizacion(this)">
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
    }
}

function actualizarItemCotizacion(input) {
    const row = input.closest('.ca-item-row');
    const index = parseInt(row.dataset.index);
    
    const tipo = row.querySelector('.ca-tipo').value;
    const descripcion = row.querySelector('.ca-descripcion').value.trim().toUpperCase();
    const cantidad = parseInt(row.querySelector('.ca-cantidad').value) || 1;
    const precio = parseFloat(row.querySelector('.ca-precio').value) || 0;
    const costo = parseFloat(row.querySelector('.ca-costo').value) || 0;
    const iva = parseFloat(row.querySelector('.ca-iva').value) || 0;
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
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' },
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
            if (enviar && res.cotizacion_id) {
                setTimeout(() => enviarCotizacionAdicional(res.cotizacion_id), 500);
            } else {
                setTimeout(() => location.reload(), 1000);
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
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' }
    })
    .then(r => r.json())
    .then(res => {
        AppUtils.showToast(res.mensaje, res.success ? 'success' : 'error');
        if (res.success) setTimeout(() => location.reload(), 1500);
    });
}

function eliminarRepuestoOrden(itemId) {
    if (!confirm('¿Eliminar este repuesto/item?')) return;
    
    fetch(`${URLROOT}/orden/eliminarRepuesto`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' },
        body: JSON.stringify({ item_id: itemId })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast('Item eliminado', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    });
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
        headers: { 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' },
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast('Foto subida', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    });
}

function eliminarAdjunto(adjuntoId) {
    if (!confirm('¿Eliminar este adjunto?')) return;
    
    fetch(`${URLROOT}/orden/eliminarAdjunto`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo $_SESSION['csrf_token']; ?>' },
        body: JSON.stringify({ adjunto_id: adjuntoId })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast('Adjunto eliminado', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    });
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

function verLogAprobaciones() {
    fetch(`${URLROOT}/orden/logAprobaciones/${window.ordenId}`)
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data.length > 0) {
                let html = '<div class="space-y-3 max-h-96 overflow-y-auto">';
                res.data.forEach(log => {
                    const montos = log.montos_json ? JSON.parse(log.montos_json) : null;
                    html += `
                        <div class="border-l-2 border-slate-200 pl-4 pb-4 relative">
                            <div class="absolute left-[-6px] top-0 w-2 h-2 rounded-full bg-slate-400"></div>
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-medium text-slate-800">${log.tipo_evento}</p>
                                    <p class="text-xs text-slate-500">${new Date(log.fecha).toLocaleString()} • Por: ${log.usuario_staff_nombre || log.usuario_username || log.cliente_nombre || 'Sistema'} (${log.usuario_tipo})</p>
                                    ${log.detalle ? `<p class="text-sm text-slate-600 mt-1">${log.detalle}</p>` : ''}
                                    ${montos ? `<div class="mt-2 p-2 bg-slate-50 rounded text-xs font-mono">Repuestos: $${Number(montos.total_repuestos||0).toFixed(2)} | MO: $${Number(montos.total_mano_obra||0).toFixed(2)} | Total: $${Number(montos.total_general||0).toFixed(2)}</div>` : ''}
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
                AppAlert.fire({
                    title: 'Historial de Aprobaciones',
                    html: html,
                    width: '700px',
                    showConfirmButton: true,
                    confirmButtonText: 'Cerrar',
                    didOpen: () => { if (window.lucide) lucide.createIcons(); }
                });
            } else {
                AppUtils.showToast('No hay historial de aprobaciones', 'info');
            }
        });
}
</script>