<?php
// Vista: taller/detalle_orden.php
// Datos esperados: $orden, $empresa, $user_role, $user_staff_id, $staff
?>
<script>
if (typeof URLROOT === 'undefined') {
    window.URLROOT = '<?php echo URLROOT; ?>';
}
</script>
<style>
.iva-switch-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.2rem 0.55rem;
    border-radius: 9999px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    border: 1px solid transparent;
}
.iva-switch-pill.is-on {
    background: rgba(57, 255, 20, 0.14);
    color: #0f172a;
    border-color: #39FF14;
}
.iva-switch-pill.is-off {
    background: #f1f5f9;
    color: #64748b;
    border-color: #cbd5e1;
}
</style>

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
                                <th class="p-3 text-center font-bold text-slate-600 uppercase text-xs">IVA %</th>
                                <th class="p-3 text-right font-bold text-slate-600 uppercase text-xs">IVA $</th>
                                <th class="p-3 text-right font-bold text-slate-600 uppercase text-xs">Total</th>
                                <th class="p-3 text-center font-bold text-slate-600 uppercase text-xs">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="listaItems" class="divide-y divide-slate-100">
                            <?php foreach ($orden->repuestos as $index => $rep): ?>
                            <?php 
                                $ivaOn = (int)($rep->aplica_iva ?? 0) === 1;
                                $ivaPct = $ivaOn ? (float)($rep->iva_porcentaje ?? 0) : 0;
                                $subtotal = (float)$rep->precio_unitario * (int)$rep->cantidad;
                                $ivaMonto = $ivaOn ? round($subtotal * ($ivaPct / 100), 2) : 0;
                            ?>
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
                                <td class="p-3 text-center">
                                    <span class="iva-switch-pill <?php echo $ivaOn ? 'is-on' : 'is-off'; ?>">
                                        <?php echo $ivaOn ? 'ON ' . (float)$rep->iva_porcentaje . '%' : 'OFF'; ?>
                                    </span>
                                </td>
                                <td class="p-3 text-right font-mono text-emerald-700">$<?php echo number_format($ivaMonto, 2); ?></td>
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
                                <td colspan="7" class="p-3 text-right text-slate-600">Total Repuestos:</td>
                                <td id="tablaTotalRepuestos" class="p-3 text-right text-navy-blue">$<?php echo number_format($orden->total_repuestos ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr class="font-bold">
                                <td colspan="7" class="p-3 text-right text-slate-600">Total Mano de Obra:</td>
                                <td id="tablaTotalManoObra" class="p-3 text-right text-navy-blue">$<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></td>
                                <td></td>
                            </tr>
                            <tr class="font-black text-lg bg-neon-green/10">
                                <td colspan="7" class="p-3 text-right text-neon-green">TOTAL GENERAL:</td>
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
                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-700"><?php echo $serv->estado; ?></span>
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
                            <div class="w-full h-32 bg-slate-100 flex items-center justify-center"><i data-lucide="file" class="w-12 h-12 text-slate-400"></i></div>
                            <?php endif; ?>
                            <div class="p-2">
                                <p class="text-xs font-medium text-navy-blue truncate"><?php echo htmlspecialchars($adj->nombre_archivo); ?></p>
                                <p class="text-[10px] text-slate-500"><?php echo $adj->tipo; ?> • <?php echo date('d/m/Y H:i', strtotime($adj->fecha_subida)); ?></p>
                            </div>
                            <div class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button onclick="eliminarAdjunto(<?php echo $adj->id; ?>)" class="bg-red-500 text-white p-1 rounded hover:bg-red-600" title="Eliminar"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="col-span-full text-center py-8 text-slate-400"><i data-lucide="image" class="w-12 h-12 mx-auto mb-2 opacity-50"></i><p>No hay adjuntos</p></div>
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
                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-white text-slate-800"><?php echo $ca->estado; ?></span>
                        </div>
                        <div class="p-4">
                            <p class="text-sm text-slate-700 mb-2"><strong>Motivo:</strong> <?php echo htmlspecialchars($ca->motivo); ?></p>
                            <p class="text-sm text-slate-700 mb-3"><strong>Trabajos:</strong> <?php echo htmlspecialchars($ca->descripcion_trabajos_nuevos); ?></p>
                            <div class="grid grid-cols-3 gap-2 text-sm">
                                <div class="bg-white p-2 rounded border"><p class="text-xs text-slate-500">Repuestos Nuevos</p><p class="font-bold text-purple-700">$<?php echo number_format($ca->total_repuestos_nuevos, 2); ?></p></div>
                                <div class="bg-white p-2 rounded border"><p class="text-xs text-slate-500">Mano de Obra Nueva</p><p class="font-bold text-blue-700">$<?php echo number_format($ca->total_mano_obra_nueva, 2); ?></p></div>
                                <div class="bg-white p-2 rounded border border-2 border-orange-300"><p class="text-xs text-slate-500">Total Adicional</p><p class="font-black text-orange-700">$<?php echo number_format($ca->total_adicional, 2); ?></p></div>
                            </div>
                        </div>
                        <?php if (in_array($ca->estado, ['BORRADOR', 'ENVIADA'])): ?>
                        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex gap-2">
                            <?php if ($ca->estado === 'ENVIADA'): ?>
                            <button onclick="aprobarCotizacionAdicional(<?php echo $ca->id; ?>)" class="flex-1 bg-emerald-600 text-white py-2 rounded-lg font-bold hover:bg-emerald-700 transition">Aprobar y Anexar</button>
                            <button onclick="rechazarCotizacionAdicional(<?php echo $ca->id; ?>)" class="px-4 bg-red-600 text-white py-2 rounded-lg font-bold hover:bg-red-700 transition">Rechazar</button>
                            <?php else: ?>
                            <button onclick="enviarCotizacionAdicional(<?php echo $ca->id; ?>)" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-bold hover:bg-blue-700 transition">Enviar al Cliente</button>
                            <?php endif; ?>
                            <button onclick="eliminarCotizacionAdicional(<?php echo $ca->id; ?>)" class="px-4 bg-rose-600 text-white py-2 rounded-lg font-bold hover:bg-rose-700 transition">Eliminar</button>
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
        </div>

        <!-- Columna Derecha -->
        <div class="space-y-6">
            <div class="glass-card p-6 rounded-xl border-t-4 border-neon-green">
                <h3 class="text-lg font-bold text-slate-800 mb-4 border-b pb-2">Resumen Financiero</h3>
                <div class="space-y-3 text-sm" id="resumenFinanciero">
                    <div class="flex justify-between"><span class="text-slate-600">Total Repuestos</span><span class="font-bold text-purple-700" id="totalRepuestos">$<?php echo number_format($orden->total_repuestos ?? 0, 2); ?></span></div>
                    <div class="flex justify-between"><span class="text-slate-600">Total Mano de Obra</span><span class="font-bold text-blue-700" id="totalManoObra">$<?php echo number_format($orden->total_mano_obra ?? 0, 2); ?></span></div>
                    <div class="flex justify-between text-lg border-t-2 border-slate-300 pt-3"><span class="font-black text-navy-blue">TOTAL GENERAL</span><span class="font-black text-neon-green" id="totalGeneral">$<?php echo number_format($orden->total_general ?? 0, 2); ?></span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para cambiar estado -->
<div id="modalEstado" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full">
        <div class="p-6 border-b"><h3 class="text-lg font-bold text-slate-800">Cambiar Estado de Orden</h3></div>
        <div class="p-6 space-y-4">
            <select id="selectNuevoEstado" class="w-full p-3 border border-slate-300 rounded-lg">
                <option value="RECIBIDO">RECIBIDO</option>
                <option value="DIAGNOSTICANDO">DIAGNOSTICANDO</option>
                <option value="EN_REPARACION">EN REPARACIÓN</option>
                <option value="LISTO">LISTO</option>
                <option value="ENTREGADO">ENTREGADO</option>
                <option value="CANCELADO">CANCELADO</option>
            </select>
            <textarea id="comentarioEstado" placeholder="Comentario (opcional)" rows="3" class="w-full p-3 border border-slate-300 rounded-lg"></textarea>
            <div class="flex gap-2">
                <button onclick="cerrarModalEstado()" class="flex-1 bg-slate-200 text-slate-700 py-2 rounded-lg font-bold">Cancelar</button>
                <button onclick="confirmarCambioEstado()" class="flex-1 bg-neon-green text-navy-blue py-2 rounded-lg font-bold">Confirmar</button>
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
                <textarea id="ca_motivo" rows="3" class="w-full p-3 border border-slate-300 rounded-lg uppercase"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Descripción de Trabajos Nuevos *</label>
                <textarea id="ca_descripcion" rows="3" class="w-full p-3 border border-slate-300 rounded-lg uppercase"></textarea>
            </div>
            <div class="border-t border-slate-200 pt-4">
                <h4 class="font-bold text-slate-700 mb-3">Items de la Cotización</h4>
                <div class="mb-4 relative">
                    <input type="text" id="ca_buscar_repuesto" placeholder="Escribe para buscar repuestos..." class="w-full p-3 border border-slate-300 rounded-lg" autocomplete="off">
                    <div id="ca_repuesto_results" class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto"></div>
                </div>
                <div id="ca-items-container" class="space-y-2"></div>
                <button type="button" onclick="agregarItemCotizacion()" class="w-full mt-2 bg-orange-600 text-white py-2 rounded-lg font-bold uppercase hover:bg-orange-700 transition">+ Agregar Item Manual</button>
            </div>
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                <div class="flex justify-between text-sm"><span>Subtotal Repuestos</span><span id="ca_total_repuestos" class="font-bold text-purple-700">$0.00</span></div>
                <div class="flex justify-between text-sm"><span>Subtotal Mano de Obra</span><span id="ca_total_mano_obra" class="font-bold text-blue-700">$0.00</span></div>
                <div class="flex justify-between text-lg border-t pt-2"><span class="font-black text-navy-blue">TOTAL ADICIONAL</span><span id="ca_total_adicional" class="font-black text-orange-700">$0.00</span></div>
            </div>
            <div class="flex gap-2 pt-4 border-t">
                <button onclick="cerrarModalCotizacion()" class="flex-1 bg-slate-200 text-slate-700 py-2 rounded-lg font-bold">Cancelar</button>
                <button onclick="guardarCotizacionAdicional()" class="flex-1 bg-orange-600 text-white py-2 rounded-lg font-bold">Guardar Borrador</button>
                <button onclick="guardarYEnviarCotizacion()" class="flex-1 bg-green-600 text-white py-2 rounded-lg font-bold">Guardar y Enviar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para agregar un ítem directamente a la orden (mismo switch propio IVA) -->
<div id="modalItemManual" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" onclick="if (event.target === this) cerrarFormItemManual()">
    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h3 id="manualItemTitle" class="text-lg font-bold text-slate-800">Agregar repuesto</h3>
                <p class="text-xs text-slate-500">El ítem se guardará directamente en la orden de servicio</p>
            </div>
            <button type="button" onclick="cerrarFormItemManual()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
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
                <input id="manual_item_descripcion" type="text" maxlength="255" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm uppercase">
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
            <div class="rounded-xl bg-purple-50 p-3 flex flex-wrap items-center justify-between gap-3">
                <div id="manual_item_iva_switch_mount"></div>
                <div id="manual_item_iva_container" class="hidden items-center gap-2">
                    <span class="text-xs text-purple-700">Tasa:</span>
                    <input id="manual_item_iva" type="number" min="0" max="100" step="0.01" class="w-24 rounded-lg border border-purple-200 p-1.5 text-center text-xs">
                    <span class="text-xs font-bold text-purple-700">%</span>
                </div>
            </div>
            <div>
                <label for="manual_item_notas" class="mb-1 block text-xs font-bold uppercase text-slate-500">Notas</label>
                <input id="manual_item_notas" type="text" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm uppercase">
            </div>
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" onclick="cerrarFormItemManual()" class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-bold text-slate-700">Cancelar</button>
            <button id="manualItemSubmit" type="button" onclick="agregarItemManual()" class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-bold text-white hover:bg-purple-700">Agregar a la orden</button>
        </div>
    </div>
</div>

<!-- Side Panel para Historial de Aprobaciones -->
<div id="sidepanelAprobaciones" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-hidden="true">
    <div id="sidepanelAprobacionesBackdrop" class="absolute inset-0 bg-slate-950/50 opacity-0 transition-opacity duration-300" onclick="cerrarSidepanelAprobaciones()"></div>
    <aside id="sidepanelAprobacionesDrawer" class="absolute inset-y-0 right-0 flex w-full max-w-2xl translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 ease-out">
        <div class="flex items-center justify-between border-b px-6 py-5">
            <h3 class="text-lg font-bold text-slate-800">Historial de aprobaciones</h3>
            <button type="button" onclick="cerrarSidepanelAprobaciones()" class="rounded-xl p-2 text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-6 w-6"></i></button>
        </div>
        <div class="flex-1 overflow-y-auto bg-slate-50 p-6" id="sidepanelAprobacionesContent"></div>
    </aside>
</div>

<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script src="<?php echo URL_JS; ?>taller_detalle_orden.js"></script>
<script>
window.ordenId = <?php echo $orden->id; ?>;
window.ordenEstado = '<?php echo $orden->estado; ?>';
window.ordenEstadoAprobacion = '<?php echo $orden->estado_aprobacion; ?>';
window.tasaIvaEmpresa = Number(<?php echo json_encode((float)($empresa->iva ?? 0)); ?>) || 0;
window.CSRF_TOKEN_ORDEN = <?php echo json_encode(trim((string)($_SESSION['csrf_token'] ?? '')), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
window.caItems = [];
window.caItemVisual = 0;

function renderSwitchIVA(id, checked, onChangeCode) {
    const isOn = Boolean(checked);
    return `
        <span class="iva-toggle-group" role="group" aria-label="Aplicar IVA">
            <label class="iva-toggle-wrapper">
                <input type="checkbox" id="${id}" role="switch" class="iva-toggle"
                       aria-checked="${isOn ? 'true' : 'false'}"
                       ${isOn ? 'checked' : ''}
                       onchange="${onChangeCode}">
                <span class="iva-toggle-label">${isOn ? 'ON' : 'OFF'}</span>
            </label>
        </span>`;
}

function syncSwitchVisual(input) {
    if (!input) return;
    const on = Boolean(input.checked);
    input.setAttribute('aria-checked', on ? 'true' : 'false');
    const lbl = input.closest('.iva-toggle-wrapper')?.querySelector('.iva-toggle-label');
    if (lbl) lbl.textContent = on ? 'ON' : 'OFF';
}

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
    document.getElementById('manual_item_iva').value = window.tasaIvaEmpresa;
    document.getElementById('manual_item_iva_container').classList.add('hidden');
    document.getElementById('manual_item_iva_switch_mount').innerHTML = renderSwitchIVA(
        'manual_item_iva_activo',
        false,
        'toggleIvaItemManual(this)'
    );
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
    syncSwitchVisual(checkbox);
    const container = document.getElementById('manual_item_iva_container');
    const ivaInput = document.getElementById('manual_item_iva');
    container.classList.toggle('hidden', !checkbox.checked);
    container.classList.toggle('flex', checkbox.checked);
    if (checkbox.checked && !(parseFloat(ivaInput.value) > 0)) {
        ivaInput.value = window.tasaIvaEmpresa;
    } else if (!checkbox.checked) {
        ivaInput.value = 0;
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
    const aplicarIva = !!document.getElementById('manual_item_iva_activo')?.checked;
    const ivaPorcentaje = aplicarIva ? Math.max(0, parseFloat(document.getElementById('manual_item_iva').value) || 0) : 0;

    if (!descripcion) {
        AppUtils.showToast('La descripción es obligatoria', 'warning');
        return;
    }

    const button = document.getElementById('manualItemSubmit');
    button.disabled = true;
    try {
        const res = await fetchJsonSeguro(`${URLROOT}/orden/agregarRepuesto`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN_ORDEN },
            body: JSON.stringify({
                orden_id: window.ordenId,
                item: {
                    tipo_item: tipo,
                    descripcion,
                    cantidad,
                    precio_unitario: precio,
                    costo_unitario: tipo === 'MANO_OBRA' ? 0 : Math.max(0, parseFloat(document.getElementById('manual_item_costo').value) || 0),
                    condicion_item: tipo === 'MANO_OBRA' ? 'SERVICIO' : document.getElementById('manual_item_condicion').value,
                    aplica_iva: aplicarIva ? 1 : 0,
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
        AppUtils.showToast(error.message || 'Error al agregar el ítem', 'error');
    } finally {
        button.disabled = false;
    }
}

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
    initCABuscarRepuestos();
}

function cerrarModalCotizacion() {
    document.getElementById('modalCotizacion').classList.add('hidden');
    document.getElementById('modalCotizacion').classList.remove('flex');
}

function initCABuscarRepuestos() {
    const input = document.getElementById('ca_buscar_repuesto');
    const results = document.getElementById('ca_repuesto_results');
    if (!input || !results) return;
    let searchTimer;
    input.oninput = function() {
        const term = this.value.trim();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(async () => {
            if (term.length < 2) { results.classList.add('hidden'); return; }
            try {
                const data = await fetchJsonSeguro(`${URLROOT}/orden/buscarRepuestos?term=${encodeURIComponent(term)}`);
                if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                    window.caLastRepuestoResults = data.data;
                    results.innerHTML = data.data.map((item, idx) => `
                        <div class="p-3 hover:bg-slate-50 cursor-pointer border-b text-xs" onclick="caSeleccionarRepuestoPorIndex(${idx})">
                            <p class="font-black text-navy-blue uppercase">${item.nombre}</p>
                            <p class="text-slate-500">$${Number(item.precio_final || item.precio || 0).toFixed(2)}</p>
                        </div>`).join('');
                    results.classList.remove('hidden');
                } else {
                    results.classList.add('hidden');
                }
            } catch (_) { results.classList.add('hidden'); }
        }, 300);
    };
}

window.caSeleccionarRepuestoPorIndex = function(idx) {
    const item = (window.caLastRepuestoResults || [])[idx];
    if (!item) return;
    document.getElementById('ca_repuesto_results')?.classList.add('hidden');
    document.getElementById('ca_buscar_repuesto').value = '';
    agregarItemCotizacion({
        tipo_item: 'REPUESTO',
        descripcion: item.nombre || '',
        cantidad: 1,
        precio_unitario: item.precio_final || item.precio || 0,
        costo_unitario: item.costo_promedio || 0,
        iva_porcentaje: window.tasaIvaEmpresa,
        iva_activo: false,
        condicion_item: item.condicion || 'NUEVO',
        notas: `Código: ${item.codigo || 'N/A'}`,
        producto_id: item.id || null,
        proveedor_id: item.proveedor_id || null
    });
};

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
    const ivaPorcentaje = ivaActivo ? (item?.iva_porcentaje ?? window.tasaIvaEmpresa ?? 0) : 0;

    const subtotal = precio * cant;
    const ivaMonto = ivaActivo ? Math.round(subtotal * (ivaPorcentaje / 100) * 100) / 100 : 0;
    const total = subtotal + ivaMonto;

    div.innerHTML = `
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-2">
                <span class="text-xs font-black bg-orange-100 text-orange-700 px-2 py-0.5 rounded w-6 text-center">${window.caItemVisual}</span>
                <select class="ca-tipo p-1 border border-orange-300 rounded text-xs bg-white" onchange="actualizarItemCotizacion(this)">
                    <option value="REPUESTO" ${tipo === 'REPUESTO' ? 'selected' : ''}>🔧 Repuesto</option>
                    <option value="MANO_OBRA" ${tipo === 'MANO_OBRA' ? 'selected' : ''}>👨‍🔧 Mano de Obra</option>
                </select>
            </div>
            <button type="button" onclick="eliminarItemCotizacion(this)" class="text-rose-500 hover:text-rose-700"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
        </div>
        <input type="text" class="ca-descripcion w-full p-2 border border-orange-300 rounded text-xs uppercase" placeholder="Descripción" value="${desc}" oninput="actualizarItemCotizacion(this)">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-2 items-center">
            <input type="number" class="ca-cantidad w-full p-2 border border-orange-300 rounded text-xs text-center" value="${cant}" min="1" oninput="actualizarItemCotizacion(this)">
            <input type="number" class="ca-precio w-full p-2 border border-orange-300 rounded text-xs text-right" value="${precio}" step="0.01" min="0" oninput="actualizarItemCotizacion(this)">
            <input type="number" class="ca-costo w-full p-2 border border-orange-300 rounded text-xs text-right" value="${costo}" step="0.01" min="0" oninput="actualizarItemCotizacion(this)">
            <div class="md:col-span-2 flex items-center gap-2 flex-wrap">
                ${renderSwitchIVA('', ivaActivo, 'toggleIvaCotizacion(this)')}
                <div class="ca-iva-container ${!ivaActivo ? 'hidden' : ''} flex items-center gap-1">
                    <input type="number" class="ca-iva w-20 p-1.5 border border-orange-300 rounded text-xs text-center" value="${ivaPorcentaje}" min="0" max="100" step="0.01" oninput="actualizarItemCotizacion(this)">
                    <span class="text-xs text-slate-500">%</span>
                </div>
                <select class="ca-condicion p-1.5 border border-orange-300 rounded text-xs bg-white" onchange="actualizarItemCotizacion(this)">
                    <option value="NUEVO" ${cond === 'NUEVO' ? 'selected' : ''}>Nuevo</option>
                    <option value="USADO" ${cond === 'USADO' ? 'selected' : ''}>Usado</option>
                    <option value="SERVICIO" ${cond === 'SERVICIO' ? 'selected' : ''}>Servicio</option>
                </select>
            </div>
        </div>
        <div class="flex items-center gap-2 text-xs font-mono text-emerald-700 ca-iva-display">
            <span>IVA: $${ivaMonto.toFixed(2)}</span>
            <span class="text-slate-500">|</span>
            <span class="font-black">Total: $${total.toFixed(2)}</span>
        </div>
        <input type="text" class="ca-notas w-full p-2 border border-orange-300 rounded text-xs uppercase" placeholder="Notas" value="${notas}" oninput="actualizarItemCotizacion(this)">
        <input type="hidden" class="ca-producto-id" value="${prodId}">
        <input type="hidden" class="ca-proveedor-id" value="${provId}">`;
    container.appendChild(div);
    if (window.lucide) lucide.createIcons();
    window.caItems.push({});
    actualizarItemCotizacion(div.querySelector('.ca-descripcion'));
}

function toggleIvaCotizacion(checkbox) {
    syncSwitchVisual(checkbox);
    const row = checkbox.closest('.ca-item-row');
    const container = row.querySelector('.ca-iva-container');
    const ivaInput = row.querySelector('.ca-iva');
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
    const index = parseInt(row.dataset.index, 10);
    const tipo = row.querySelector('.ca-tipo').value;
    const descripcion = row.querySelector('.ca-descripcion').value.trim().toUpperCase();
    const cantidad = parseInt(row.querySelector('.ca-cantidad').value, 10) || 1;
    const precio = parseFloat(row.querySelector('.ca-precio').value) || 0;
    const costo = parseFloat(row.querySelector('.ca-costo').value) || 0;
    const ivaActivo = !!row.querySelector('.iva-toggle')?.checked;
    const iva = ivaActivo ? (parseFloat(row.querySelector('.ca-iva').value) || 0) : 0;
    const subtotal = precio * cantidad;
    const ivaMonto = ivaActivo ? Math.round(subtotal * (iva / 100) * 100) / 100 : 0;
    const total = subtotal + ivaMonto;

    // Actualizar display de IVA $ y Total en la fila
    const ivaDisplay = row.querySelector('.ca-iva-display');
    if (ivaDisplay) {
        ivaDisplay.textContent = `IVA: $${ivaMonto.toFixed(2)} | Total: $${total.toFixed(2)}`;
    }

    window.caItems[index] = {
        orden_visual: index + 1,
        producto_id: row.querySelector('.ca-producto-id').value ? parseInt(row.querySelector('.ca-producto-id').value, 10) : null,
        proveedor_id: row.querySelector('.ca-proveedor-id').value || null,
        descripcion,
        cantidad,
        precio_unitario: precio,
        costo_unitario: costo,
        condicion_item: row.querySelector('.ca-condicion').value,
        tipo_item: tipo,
        iva_porcentaje: iva,
        aplica_iva: ivaActivo ? 1 : 0,
        iva_activo: ivaActivo,
        iva_monto: ivaMonto,
        subtotal,
        total: subtotal + ivaMonto,
        notas: row.querySelector('.ca-notas').value.trim().toUpperCase(),
        es_nuevo_hallazgo: 1
    };
    actualizarTotalesCotizacion();
}

function actualizarTotalesCotizacion() {
    let totalRepuestos = 0, totalManoObra = 0;
    window.caItems.forEach(item => {
        if (item.tipo_item === 'REPUESTO') totalRepuestos += Number(item.total || 0);
        else totalManoObra += Number(item.total || 0);
    });
    document.getElementById('ca_total_repuestos').textContent = '$' + totalRepuestos.toFixed(2);
    document.getElementById('ca_total_mano_obra').textContent = '$' + totalManoObra.toFixed(2);
    document.getElementById('ca_total_adicional').textContent = '$' + (totalRepuestos + totalManoObra).toFixed(2);
}

function eliminarItemCotizacion(btn) {
    const row = btn.closest('.ca-item-row');
    const index = parseInt(row.dataset.index, 10);
    window.caItems.splice(index, 1);
    row.remove();
    document.querySelectorAll('.ca-item-row').forEach((r, i) => {
        r.dataset.index = i;
        r.querySelector('span').textContent = i + 1;
    });
    window.caItemVisual = window.caItems.length;
    actualizarTotalesCotizacion();
}

async function recargarItemsOrden() {
    const res = await fetchJsonSeguro(`${URLROOT}/orden/obtenerRepuestos/${window.ordenId}`);
    if (!res.success) return;
    const repuestos = res.data || [];
    const tbody = document.getElementById('listaItems');
    const countEl = document.getElementById('itemsCount');
    if (countEl) countEl.textContent = repuestos.length;
    if (!repuestos.length) {
        if (tbody) tbody.innerHTML = '';
        document.getElementById('itemsTableContainer')?.classList.add('hidden');
        document.getElementById('vacioPlaceholder')?.classList.remove('hidden');
        return;
    }
    document.getElementById('vacioPlaceholder')?.classList.add('hidden');
    document.getElementById('itemsTableContainer')?.classList.remove('hidden');
    tbody.innerHTML = repuestos.map((rep, index) => {
        const ivaOn = Number(rep.aplica_iva ?? 0) === 1;
        return `
            <tr class="hover:bg-slate-50" data-id="${rep.id}">
                <td class="p-3 text-slate-600">${index + 1}</td>
                <td class="p-3"><span class="px-2 py-0.5 rounded text-xs font-bold ${rep.tipo_item === 'REPUESTO' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'}">${rep.tipo_item === 'REPUESTO' ? '🔧 Repuesto' : '👨‍🔧 Mano de Obra'}</span></td>
                <td class="p-3"><p class="font-medium text-navy-blue">${rep.descripcion}</p></td>
                <td class="p-3 text-center">${rep.cantidad}</td>
                <td class="p-3 text-right">$${Number(rep.precio_unitario).toFixed(2)}</td>
                <td class="p-3 text-center"><span class="iva-switch-pill ${ivaOn ? 'is-on' : 'is-off'}">${ivaOn ? 'ON ' + Number(rep.iva_porcentaje || 0) + '%' : 'OFF'}</span></td>
                <td class="p-3 text-right font-bold text-navy-blue">$${Number(rep.total).toFixed(2)}</td>
                <td class="p-3 text-center"><button onclick="eliminarRepuestoOrden(${rep.id})" class="text-rose-500 hover:text-rose-700 p-1"><i data-lucide="trash-2" class="w-4 h-4"></i></button></td>
            </tr>`;
    }).join('');
    if (window.lucide) lucide.createIcons();
    if (res.totales) {
        document.getElementById('totalRepuestos').textContent = '$' + Number(res.totales.total_repuestos || 0).toFixed(2);
        document.getElementById('totalManoObra').textContent = '$' + Number(res.totales.total_mano_obra || 0).toFixed(2);
        document.getElementById('totalGeneral').textContent = '$' + Number(res.totales.total_general || 0).toFixed(2);
        document.getElementById('tablaTotalRepuestos').textContent = '$' + Number(res.totales.total_repuestos || 0).toFixed(2);
        document.getElementById('tablaTotalManoObra').textContent = '$' + Number(res.totales.total_mano_obra || 0).toFixed(2);
        document.getElementById('tablaTotalGeneral').textContent = '$' + Number(res.totales.total_general || 0).toFixed(2);
    }
}

function guardarCotizacionAdicional(enviar = false) {
    const motivo = document.getElementById('ca_motivo').value.trim().toUpperCase();
    const descripcion = document.getElementById('ca_descripcion').value.trim().toUpperCase();
    if (!motivo || !descripcion) return AppUtils.showToast('Motivo y descripción son obligatorios', 'warning');
    const itemsValidos = window.caItems.filter(i => i && i.descripcion);
    if (!itemsValidos.length) return AppUtils.showToast('Debe agregar al menos un item', 'warning');

    fetch(`${URLROOT}/orden/crearCotizacionAdicional`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN_ORDEN },
        body: JSON.stringify({ orden_id: window.ordenId, motivo, descripcion_trabajos_nuevos: descripcion, items: itemsValidos })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            AppUtils.showToast(res.mensaje, 'success');
            cerrarModalCotizacion();
            recargarItemsOrden();
            if (enviar && res.cotizacion_id) setTimeout(() => enviarCotizacionAdicional(res.cotizacion_id), 400);
        } else {
            AppUtils.showToast(res.mensaje || 'Error', 'error');
        }
    });
}
function guardarYEnviarCotizacion() { guardarCotizacionAdicional(true); }
function imprimirOrden() { window.open(`${URLROOT}/orden/imprimir/${window.ordenId}`, '_blank'); }
function imprimirOrdenSinCostos() { window.open(`${URLROOT}/orden/imprimirSinCostos/${window.ordenId}`, '_blank'); }
function cerrarModalEstado() { document.getElementById('modalEstado').classList.add('hidden'); }
function cerrarSidepanelAprobaciones() { document.getElementById('sidepanelAprobaciones').classList.add('hidden'); document.body.style.overflow = ''; }
</script>