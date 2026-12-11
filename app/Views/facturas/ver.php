<!-- multiservicio 3.0 -->
<div class="container mx-auto p-5">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 mb-5">
        <div>
            <h1 class="text-2xl font-extrabold text-navy-blue tracking-tight"><?php echo $data['titulo']; ?></h1>
            <p class="text-gray-400 text-xs mt-0.5">Detalle completo de la factura.</p>
        </div>
        <div class="flex gap-2.5">
            <button onclick="window.history.back()" class="bg-slate-100 text-slate-600 font-bold px-4 py-2 rounded-xl hover:bg-slate-200 uppercase text-[11px] flex items-center gap-1.5 transition-all">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Volver
            </button>
            <button onclick="imprimirFactura()" class="bg-green-600 text-white font-bold px-4 py-2 rounded-xl hover:bg-green-700 uppercase text-[11px] flex items-center gap-1.5 transition-all">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i> Imprimir PDF
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
        <!-- Info Principal -->
        <div class="lg:col-span-2 glass-card rounded-2xl p-5 shadow-xl">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">N° Factura</p>
                    <p class="font-mono font-bold text-xl text-navy-blue"><?php echo $data['factura']->id_formateado; ?></p>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Fecha</p>
                    <p class="font-bold text-sm text-slate-700">
                        <?php $fecha = new DateTime($data['factura']->fecha); echo $fecha->format('d/m/Y H:i:s'); ?>
                    </p>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Estado</p>
                    <p class="font-bold text-sm text-slate-700">
                        <?php 
                            $status = $data['factura']->status;
                            $badgeClass = ''; $icon = '';
                            switch ($status) {
                                case 'COMPLETADO': $badgeClass = 'bg-green-100 text-green-800'; $icon = 'check-circle'; break;
                                case 'CREDITO': $badgeClass = 'bg-amber-100 text-amber-800'; $icon = 'clock'; break;
                                case 'ANULADO': $badgeClass = 'bg-red-100 text-red-800'; $icon = 'x-circle'; break;
                                default: $badgeClass = 'bg-slate-100 text-slate-800'; $icon = 'help-circle';
                            }
                        ?>
                        <span id="estadoBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold <?php echo $badgeClass; ?>">
                            <i data-lucide="<?php echo $icon; ?>" class="w-3 h-3 mr-1"></i><?php echo $status; ?>
                        </span>
                    </p>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Tipo / Procedencia</p>
                    <p class="font-bold text-sm text-slate-700">
                        <?php 
                            $origen = $data['factura']->origen ?? '';
                            $tipo = $data['factura']->tipo_procedencia;
                            $badgeClass = ''; $icon = '';
                            if ($origen === 'PRESUPUESTO') { $badgeClass = 'bg-violet-100 text-violet-800'; $icon = 'file-text'; $tipo = 'PRESUPUESTO'; }
                            else {
                                switch ($tipo) {
                                    case 'OS': $badgeClass = 'bg-blue-100 text-blue-800'; $icon = 'clipboard-list'; break;
                                    case 'TALLER': $badgeClass = 'bg-purple-100 text-purple-800'; $icon = 'wrench'; break;
                                    case 'MOSTRADOR': $badgeClass = 'bg-green-100 text-green-800'; $icon = 'shopping-cart'; break;
                                    case 'GARANTIA': $badgeClass = 'bg-indigo-100 text-indigo-800'; $icon = 'shield-check'; break;
                                    default: $badgeClass = 'bg-slate-100 text-slate-800'; $icon = 'help-circle';
                                }
                            }
                        ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold <?php echo $badgeClass; ?>">
                            <i data-lucide="<?php echo $icon; ?>" class="w-3 h-3 mr-1"></i><?php echo $tipo; ?>
                        </span>
                    </p>
                </div>
            </div>

            <!-- Cliente y Vehículo -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4 p-3 bg-slate-50 rounded-xl border border-slate-100">
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Cliente</p>
                    <p class="font-bold text-slate-700 text-base leading-snug"><?php echo s($data['factura']->cliente_nombre ?? 'Consumidor Final'); ?></p>
                    <?php if (!empty($data['factura']->cliente_telefono)): ?>
                    <p class="text-xs text-slate-500 mt-0.5"><i data-lucide="phone" class="w-3.5 h-3.5 inline mr-1"></i><?php echo s($data['factura']->cliente_telefono); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($data['factura']->cliente_email)): ?>
                    <p class="text-xs text-slate-500 mt-0.5"><i data-lucide="mail" class="w-3.5 h-3.5 inline mr-1"></i><?php echo s($data['factura']->cliente_email); ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Vehículo</p>
                    <?php if (!empty($data['factura']->placa)): ?>
                    <p class="font-bold text-slate-700 text-base leading-snug"><?php echo s($data['factura']->placa); ?></p>
                    <?php if (!empty($data['factura']->marca_vehiculo)): ?>
                    <p class="text-xs text-slate-500 mt-0.5"><?php echo s($data['factura']->marca_vehiculo); ?> <?php echo s($data['factura']->modelo_vehiculo ?? ''); ?></p>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="text-xs text-slate-400 italic">Sin vehículo asociado</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Vendedor y Mecánico -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-3 bg-slate-50 rounded-xl border border-slate-100">
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Vendedor / Cajero</p>
                    <p class="font-bold text-xs text-slate-700"><?php echo s($data['factura']->vendedor_nombre ?? 'SISTEMA'); ?></p>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase mb-0.5">Mecánico Responsable</p>
                    <p class="font-bold text-xs text-slate-700"><?php echo s($data['factura']->mecanico_nombre ?? 'N/A'); ?></p>
                </div>
            </div>

            <!-- Observaciones -->
            <?php if (!empty($data['factura']->observaciones) || !empty($data['factura']->diagnostico_entrada) || !empty($data['factura']->diagnostico_salida)): ?>
            <div class="space-y-2.5 mt-4">
                <?php if (!empty($data['factura']->diagnostico_entrada)): ?>
                <div class="p-3 bg-blue-50 border border-blue-100 rounded-xl">
                    <p class="text-[10px] font-bold text-blue-800 uppercase mb-1">Diagnóstico de Entrada</p>
                    <p class="text-xs text-slate-700 whitespace-pre-wrap leading-relaxed"><?php echo s($data['factura']->diagnostico_entrada); ?></p>
                </div>
                <?php endif; ?>
                <?php if (!empty($data['factura']->observaciones)): ?>
                <div class="p-3 bg-amber-50 border border-amber-100 rounded-xl">
                    <p class="text-[10px] font-bold text-amber-800 uppercase mb-1">Observaciones</p>
                    <p class="text-xs text-slate-700 whitespace-pre-wrap leading-relaxed"><?php echo s($data['factura']->observaciones); ?></p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Resumen Financiero -->
        <div class="glass-card rounded-2xl p-5 shadow-xl sticky top-24 h-fit">
            <h3 class="text-sm font-bold text-navy-blue uppercase tracking-wider mb-3 border-b border-slate-100 pb-2.5 flex items-center gap-2">
                <i data-lucide="calculator" class="w-4 h-4"></i> Resumen Financiero
            </h3>
            
            <div class="space-y-2 mb-3">
                <div class="flex justify-between text-xs">
                    <span class="text-slate-500">Subtotal</span>
                                <span class="font-bold text-slate-700" id="montoSubtotal"><?php echo number_format($data['factura']->subtotal, 2, ',', '.'); ?></span>
                </div>
                <?php if ($data['factura']->iva_monto > 0): ?>
                <div class="flex justify-between text-xs" id="rowIva">
                    <span class="text-slate-500">IVA (19%)</span>
                                <span class="font-bold text-slate-700" id="montoIva"><?php echo number_format($data['factura']->iva_monto, 2, ',', '.'); ?></span>
                </div>
                <?php endif; ?>
                <div class="flex justify-between text-base font-bold text-navy-blue border-t border-slate-100 pt-2.5">
                    <span>TOTAL</span>
                                <span id="montoTotal"><?php echo number_format($data['factura']->total, 2, ',', '.'); ?></span>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-3 space-y-2">
                <p class="text-[10px] font-bold text-gray-400 uppercase mb-1.5">Forma de Pago</p>
                <div class="space-y-1.5" id="formasPago">
                    <div class="flex justify-between text-xs" id="rowEfectivo" style="<?php echo $data['factura']->pago_efectivo > 0 ? '' : 'display:none;'; ?>">
                        <span class="text-slate-500 flex items-center gap-1.5"><i data-lucide="dollar-sign" class="w-3.5 h-3.5"></i> Efectivo</span>
                                    <span class="font-bold text-green-700" id="montoEfectivo"><?php echo number_format($data['factura']->pago_efectivo, 2, ',', '.'); ?></span>
                    </div>
                    <div class="flex justify-between text-xs" id="rowTransferencia" style="<?php echo $data['factura']->pago_transferencia > 0 ? '' : 'display:none;'; ?>">
                        <span class="text-slate-500 flex items-center gap-1.5"><i data-lucide="credit-card" class="w-3.5 h-3.5"></i> Transferencia</span>
                                    <span class="font-bold text-blue-700" id="montoTransferencia"><?php echo number_format($data['factura']->pago_transferencia, 2, ',', '.'); ?></span>
                    </div>
                    <div class="flex justify-between text-xs text-red-600 font-bold" id="rowSaldo" style="<?php echo ($data['factura']->saldo_pendiente ?? 0) > 0 ? '' : 'display:none;'; ?>">
                        <span class="flex items-center gap-1.5"><i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Saldo Pendiente</span>
                                    <span id="montoSaldo"><?php echo number_format($data['factura']->saldo_pendiente ?? 0, 2, ',', '.'); ?></span>
                    </div>
                </div>

                <?php if (($data['factura']->saldo_pendiente ?? 0) > 0.05 && $data['factura']->status === 'CREDITO'): ?>
                <div class="mt-3 pt-3 border-t border-slate-100 space-y-2.5"
                     id="abonoForm"
                     data-factura-id="<?php echo (int)$data['factura']->id; ?>"
                     data-saldo="<?php echo (float)$data['factura']->saldo_pendiente; ?>"
                     data-pago-efectivo="<?php echo (float)$data['factura']->pago_efectivo; ?>"
                     data-pago-transferencia="<?php echo (float)$data['factura']->pago_transferencia; ?>"
                     data-total="<?php echo (float)$data['factura']->total; ?>">

                    <p class="text-[10px] font-bold text-gray-400 uppercase flex items-center gap-1.5">
                        <i data-lucide="hand-coins" class="w-3.5 h-3.5"></i> Registrar Abono
                    </p>

                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Monto</label>
                            <input type="number" id="abonoMonto" min="0.01" step="0.01"
                                   max="<?php echo (float)$data['factura']->saldo_pendiente; ?>"
                                   placeholder="0.00"
                                   class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-navy-blue text-xs focus:ring-2 focus:ring-emerald-400 outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Método</label>
                            <select id="abonoMetodo" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-xs text-slate-700 focus:ring-2 focus:ring-emerald-400 outline-none">
                                <option value="EFECTIVO">EFECTIVO</option>
                                <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                            </select>
                        </div>
                    </div>

                    <p id="abonoError" class="hidden text-[11px] text-rose-600 font-bold"></p>

                    <button type="button" id="btnRegistrarAbono" disabled
                            class="w-full bg-emerald-500 hover:bg-emerald-600 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-black py-2.5 rounded-xl uppercase text-[11px] flex items-center justify-center gap-1.5 transition-all">
                        <i data-lucide="hand-coins" class="w-3.5 h-3.5"></i> Registrar Abono
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Historial de Abonos -->
    <div id="historial-abonos-wrapper">
        <?php if (!empty($data['factura']->abonos)): ?>
        <div class="glass-card rounded-2xl overflow-hidden shadow-xl mb-4">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm font-bold text-navy-blue uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4"></i> Historial de Abonos (<?php echo count($data['factura']->abonos); ?>)
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-[10px] font-black uppercase tracking-widest border-b border-slate-100">
                            <th class="px-4 py-2.5">Fecha</th>
                            <th class="px-4 py-2.5">Método</th>
                            <th class="px-4 py-2.5">Registrado por</th>
                            <th class="px-4 py-2.5 text-right">Monto</th>
                            <th class="px-4 py-2.5 text-right">Recibo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-600">
                        <?php foreach ($data['factura']->abonos as $abono): ?>
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-4 py-2.5"><?php echo date('d/m/Y H:i', strtotime($abono->fecha)); ?></td>
                            <td class="px-4 py-2.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $abono->metodo_pago === 'EFECTIVO' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'; ?>">
                                    <?php echo $abono->metodo_pago; ?>
                                </span>
                            </td>
                            <td class="px-4 py-2.5"><?php echo s($abono->usuario_nombre ?? 'SISTEMA'); ?></td>
                            <td class="px-4 py-2.5 text-right font-black text-emerald-600">
                                $<?php echo number_format($abono->monto, 2, ',', '.'); ?>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <a href="<?php echo URLROOT; ?>/facturacion/imprimirReciboAbono/<?php echo $abono->id; ?>" 
                                   target="_blank"
                                   class="inline-flex items-center gap-1 text-blue-600 hover:bg-blue-50 px-2 py-1 rounded-lg transition-all">
                                    <i data-lucide="printer" class="w-3.5 h-3.5"></i> PDF
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Items de la Factura -->
    <div class="glass-card rounded-2xl overflow-hidden shadow-xl">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-navy-blue uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="list" class="w-4 h-4"></i> Detalle de Items (<?php echo count($data['factura']->items ?? []); ?>)
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[10px] font-black uppercase tracking-widest border-b border-slate-100">
                        <th class="px-3 py-2.5">#</th>
                        <th class="px-3 py-2.5">Descripción</th>
                        <th class="px-3 py-2.5 text-center">Tipo</th>
                        <th class="px-3 py-2.5 text-center">Condición</th>
                        <th class="px-3 py-2.5 text-center">Cant.</th>
                        <th class="px-3 py-2.5 text-right">Precio Unit.</th>
                        <th class="px-3 py-2.5 text-right">Subtotal</th>
                        <th class="px-3 py-2.5 text-center">Garantía</th>
                        <th class="px-3 py-2.5 text-center">Mecánico</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-600">
                    <?php if (!empty($data['factura']->items)): ?>
                        <?php 
                            $index = 1;
                            $gruposGarantia = ['NUEVO' => [], 'USADO' => [], 'SERVICIO' => []];
                            foreach ($data['factura']->items as $item): 
                                $tipo = $item->producto_id ? 'PRODUCTO' : 'SERVICIO';
                                $badgeClass = $tipo === 'PRODUCTO' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800';
                                $icon = $tipo === 'PRODUCTO' ? 'package' : 'wrench';

                                // Condición
                                $condRaw = strtoupper(trim((string)($item->condicion_item ?? $item->producto_condicion_actual ?? '')));
                                if ($condRaw === '') $condRaw = $item->producto_id ? 'NUEVO' : 'SERVICIO';
                                if ($condRaw === 'SERVICIO') {
                                    $condBadge = 'bg-blue-100 text-blue-800'; $condLabel = 'SERVICIO';
                                } elseif ($condRaw === 'USADO') {
                                    $condBadge = 'bg-amber-100 text-amber-800'; $condLabel = 'USADO';
                                } else {
                                    $condBadge = 'bg-emerald-100 text-emerald-800'; $condLabel = 'NUEVO';
                                }

                                // Garantía
                                $diasGar = isset($item->dias_garantia_aplicado) ? (int)$item->dias_garantia_aplicado : 0;
                                if ($diasGar <= 0) {
                                    if ($condRaw === 'USADO') $diasGar = 5;
                                    elseif ($condRaw === 'SERVICIO') $diasGar = 15;
                                    else {
                                        $dProd = isset($item->producto_dias_garantia) ? (int)$item->producto_dias_garantia : 0;
                                        $diasGar = $dProd > 0 ? $dProd : 15;
                                    }
                                }
                                $garantiaTxt = $diasGar . ' día' . ($diasGar === 1 ? '' : 's');

                                // Acumular para el bloque
                                $gruposGarantia[$condRaw][] = [
                                    'descripcion' => $item->descripcion,
                                    'dias' => $diasGar,
                                ];
                        ?>
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-3 py-2 text-center font-mono text-slate-400"><?php echo $index++; ?></td>
                            <td class="px-3 py-2 font-medium text-slate-700"><?php echo s($item->descripcion); ?></td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $badgeClass; ?>">
                                    <i data-lucide="<?php echo $icon; ?>" class="w-3 h-3 mr-1"></i><?php echo $tipo; ?>
                                </span>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase <?php echo $condBadge; ?>">
                                    <?php echo $condLabel; ?>
                                </span>
                            </td>
                            <td class="px-3 py-2 text-center font-bold text-navy-blue"><?php echo (int)$item->cantidad; ?></td>
                            <td class="px-3 py-2 text-right font-mono"><?php echo number_format($item->precio_unitario, 2, ',', '.'); ?></td>
                                                        <td class="px-3 py-2 text-right font-bold text-navy-blue"><?php echo number_format($item->precio_unitario * $item->cantidad, 2, ',', '.'); ?></td>
                            <td class="px-3 py-2 text-center font-black text-slate-700"><?php echo $garantiaTxt; ?></td>
                            <td class="px-3 py-2 text-center text-slate-500"><?php echo s($item->mecanico_nombre ?? '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="px-8 py-12 text-center text-slate-400 italic">No hay items en esta factura</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php
            // Bloque "Condiciones de Garantía" agrupado por condición
            $hayGarantias = false;
            foreach ($gruposGarantia as $g) { if (!empty($g)) { $hayGarantias = true; break; } }
        ?>
        <?php if (!empty($data['factura']->items) && $hayGarantias): ?>
        <div class="m-4 mt-2 p-3.5 bg-amber-50 border border-amber-200 rounded-xl">
            <h4 class="text-[11px] font-black text-amber-900 uppercase tracking-widest mb-2 flex items-center gap-1.5">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Condiciones de Garantía
            </h4>
            <ul class="space-y-1 text-[11px] text-amber-900">
                <?php if (!empty($gruposGarantia['NUEVO'])): ?>
                    <?php foreach ($gruposGarantia['NUEVO'] as $g): ?>
                        <li class="flex items-start gap-2">
                            <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-700 uppercase mt-0.5">NUEVO</span>
                            <span><strong><?php echo s($g['descripcion']); ?></strong> — <strong><?php echo $g['dias']; ?> día<?php echo $g['dias'] === 1 ? '' : 's'; ?></strong> desde la fecha de factura.</span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($gruposGarantia['USADO'])): ?>
                    <?php foreach ($gruposGarantia['USADO'] as $g): ?>
                        <li class="flex items-start gap-2">
                            <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-200 text-amber-800 uppercase mt-0.5">USADO</span>
                            <span><strong><?php echo s($g['descripcion']); ?></strong> — <strong><?php echo $g['dias']; ?> día<?php echo $g['dias'] === 1 ? '' : 's'; ?></strong> desde la fecha de factura.</span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($gruposGarantia['SERVICIO'])): ?>
                    <?php foreach ($gruposGarantia['SERVICIO'] as $g): ?>
                        <li class="flex items-start gap-2">
                            <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-black bg-blue-100 text-blue-700 uppercase mt-0.5">SERVICIO</span>
                            <span><strong><?php echo s($g['descripcion']); ?></strong> — <strong><?php echo $g['dias']; ?> día<?php echo $g['dias'] === 1 ? '' : 's'; ?></strong> desde la fecha de factura.</span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
            <p class="mt-2 text-[10px] text-amber-700 italic">
                * Los repuestos USADOS tienen garantía fija de 5 días. Los NUEVOS y SERVICIOS varían según la política del taller.
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function imprimirFactura() {
        window.open('<?php echo URLROOT; ?>/facturas/imprimir/<?php echo $data['factura']->id; ?>', '_blank');
    }

    function fmtNum(n) {
        return new Intl.NumberFormat('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(n || 0);
    }

    async function refrescarHistorialAbonos() {
        try {
            const url = window.location.pathname + window.location.search;
            const res = await fetch(url, { cache: 'no-store' });
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nuevo = doc.getElementById('historial-abonos-wrapper');
            const actual = document.getElementById('historial-abonos-wrapper');
            if (nuevo && actual) {
                actual.innerHTML = nuevo.innerHTML;
                if (window.lucide) lucide.createIcons();
            }
        } catch (e) {
            console.error('Error al refrescar historial de abonos:', e);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('abonoForm');
        if (!form) { if (window.lucide) lucide.createIcons(); return; }

        const facturaId = parseInt(form.dataset.facturaId, 10);
        let   pagoEfectivo = parseFloat(form.dataset.pagoEfectivo) || 0;
        let   pagoTransfer = parseFloat(form.dataset.pagoTransferencia) || 0;
        let   saldoActual  = parseFloat(form.dataset.saldo) || 0;
        const totalFactura = parseFloat(form.dataset.total) || 0;

        const inputMonto = document.getElementById('abonoMonto');
        const selectMetodo = document.getElementById('abonoMetodo');
        const btnAbono = document.getElementById('btnRegistrarAbono');
        const errorMsg = document.getElementById('abonoError');

        function setError(msg) {
            if (!msg) {
                errorMsg.classList.add('hidden'); errorMsg.textContent = '';
                inputMonto.classList.remove('border-rose-400');
            } else {
                errorMsg.textContent = msg; errorMsg.classList.remove('hidden');
                inputMonto.classList.add('border-rose-400');
            }
        }

        function validarMonto() {
            const valor = parseFloat(inputMonto.value);
            const esNumero = !isNaN(valor);
            const mayorCero = esNumero && valor > 0;
            const menorIgualSaldo = esNumero && valor <= (saldoActual + 0.001);
            const valido = esNumero && mayorCero && menorIgualSaldo;
            btnAbono.disabled = !valido;

            if (!inputMonto.value) setError('');
            else if (!esNumero || !mayorCero) setError('El monto debe ser mayor a 0.');
            else if (!menorIgualSaldo) setError('El monto no puede superar el saldo (' + fmtNum(saldoActual) + ').');
            else setError('');
            return valido;
        }

        function setLoading(on) {
            if (on) {
                btnAbono.disabled = true;
                btnAbono.dataset.originalHtml = btnAbono.innerHTML;
                btnAbono.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i> Procesando...';
                if (window.lucide) lucide.createIcons();
            } else {
                if (btnAbono.dataset.originalHtml) btnAbono.innerHTML = btnAbono.dataset.originalHtml;
                if (window.lucide) lucide.createIcons();
            }
        }

        function refrescarResumen(monto, metodo) {
            if (metodo === 'EFECTIVO') pagoEfectivo += monto; else pagoTransfer += monto;
            saldoActual = Math.max(0, totalFactura - pagoEfectivo - pagoTransfer);
            form.dataset.pagoEfectivo = pagoEfectivo;
            form.dataset.pagoTransferencia = pagoTransfer;
            form.dataset.saldo = saldoActual;

            if (pagoEfectivo > 0) {
                document.getElementById('montoEfectivo').textContent = fmtNum(pagoEfectivo);
                document.getElementById('rowEfectivo').style.display = '';
            }
            if (pagoTransfer > 0) {
                document.getElementById('montoTransferencia').textContent = fmtNum(pagoTransfer);
                document.getElementById('rowTransferencia').style.display = '';
            }
            if (saldoActual > 0.05) {
                document.getElementById('montoSaldo').textContent = fmtNum(saldoActual);
                document.getElementById('rowSaldo').style.display = '';
            } else {
                document.getElementById('rowSaldo').style.display = 'none';
                const badge = document.getElementById('estadoBadge');
                if (badge) {
                    badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-green-100 text-green-800';
                    badge.innerHTML = '<i data-lucide="check-circle" class="w-3 h-3 mr-1"></i>COMPLETADO';
                }
                form.style.display = 'none';
            }
            if (saldoActual > 0.05) {
                inputMonto.max = saldoActual.toFixed(2);
                inputMonto.value = '';
                validarMonto();
            }
            if (window.lucide) lucide.createIcons();
        }

        inputMonto.addEventListener('input', validarMonto);
        selectMetodo.addEventListener('change', validarMonto);

        btnAbono.addEventListener('click', async () => {
            if (!validarMonto()) return;
            const monto = parseFloat(inputMonto.value);
            const metodo = selectMetodo.value;
            setLoading(true);

            try {
                const res = await fetch(`${URLROOT}/facturacion/registrarAbono`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({ venta_id: facturaId, monto, metodo })
                });
                const data = await res.json();
                setLoading(false);

                if (data.success) {
                    AppUtils.showToast(data.mensaje || 'Pago registrado');
                    refrescarResumen(monto, metodo);
                    await refrescarHistorialAbonos();
                } else {
                    AppUtils.showToast(data.mensaje || 'Error', 'error');
                    validarMonto();
                }
            } catch (e) {
                setLoading(false); validarMonto();
                console.error(e);
                AppUtils.showToast('Error de conexión', 'error');
            }
        });

        validarMonto();
        if (window.lucide) lucide.createIcons();
    });
</script>