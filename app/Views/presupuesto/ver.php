<?php if (!defined('URLROOT')) exit('No direct script access allowed'); ?>
<div class="container mx-auto p-6 space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
        <div>
            <a href="<?php echo URLROOT; ?>/presupuesto" class="text-slate-500 hover:text-navy-blue transition-colors flex items-center gap-2 text-sm font-semibold mb-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Volver a Presupuestos
            </a>
            <h1 class="text-3xl font-extrabold text-navy-blue tracking-tight"><?php echo $data['titulo']; ?></h1>
        </div>
        <div class="flex items-center gap-3">
            <?php if ($presupuesto->estado === 'BORRADOR'): ?>
            <button onclick="editarPresupuesto(<?php echo $presupuesto->id; ?>)" class="bg-slate-600 text-white px-5 py-3 rounded-xl flex items-center gap-2 transition-all hover:bg-slate-700 text-sm font-semibold shadow-sm">
                <i data-lucide="edit-3" class="w-4 h-4"></i> Editar
            </button>
            <?php endif; ?>
            <?php if (in_array($presupuesto->estado, ['BORRADOR', 'ENVIADO', 'ACTIVO', 'EN_PROCESO', 'ACEPTADO'])): ?>
            <button onclick="enviarPresupuestoEmail(<?php echo $presupuesto->id; ?>)" class="bg-blue-600 text-white px-5 py-3 rounded-xl flex items-center gap-2 transition-all hover:bg-blue-700 text-sm font-semibold shadow-sm">
                <i data-lucide="mail" class="w-4 h-4"></i> <?php echo $presupuesto->estado === 'BORRADOR' ? 'Enviar' : 'Reenviar'; ?>
            </button>
            <?php endif; ?>
            <button onclick="generarPDFPresupuesto(<?php echo $presupuesto->id; ?>)" class="bg-purple-600 text-white px-5 py-3 rounded-xl flex items-center gap-2 transition-all hover:bg-purple-700 text-sm font-semibold shadow-sm">
                <i data-lucide="file-text" class="w-4 h-4"></i> PDF
            </button>
        </div>
    </div>

    <div id="presupuesto-header-bloque" class="bg-gradient-to-r from-navy-blue to-slate-800 text-white rounded-3xl p-6 sm:p-8 shadow-xl" style="background: linear-gradient(to right, #1e3a5f, #1e293b);">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <span class="bg-white/20 backdrop-blur-sm px-4 py-1.5 rounded-full text-sm font-black uppercase tracking-wider text-white">
                        <?php echo s($presupuesto->numero); ?>
                    </span>
                    <span class="px-3 py-1.5 rounded-full text-sm font-black uppercase tracking-wider bg-white/90 text-navy-blue">
                        <?php echo s($presupuesto->estado); ?>
                    </span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight mb-2 text-white">Presupuesto / Cotización</h2>
                <p class="text-slate-200 text-sm">Creado el <?php echo date('d/m/Y', strtotime($presupuesto->fecha_creacion)); ?> por <?php echo s($presupuesto->staff_nombre ?? $presupuesto->usuario_nombre ?? 'Sistema'); ?></p>
            </div>
            <div class="text-right md:text-left">
                <div class="text-4xl font-extrabold text-neon-green">$<?php echo number_format($presupuesto->total ?? 0, 2, ',', '.'); ?></div>
                <p class="text-slate-300 text-sm mt-1">Total con IVA</p>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-6 border-t border-white/20">
            <div>
                <p class="text-[10px] font-black text-slate-300 uppercase tracking-wider">Fecha Emisión</p>
                <p class="font-bold text-white"><?php echo date('d/m/Y', strtotime($presupuesto->fecha_emision)); ?></p>
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-300 uppercase tracking-wider">Vencimiento</p>
                <p class="font-bold text-white"><?php echo $presupuesto->fecha_vencimiento ? date('d/m/Y', strtotime($presupuesto->fecha_vencimiento)) : 'N/A'; ?></p>
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-300 uppercase tracking-wider">Validez</p>
                <p class="font-bold text-white"><?php echo $presupuesto->validez_dias; ?> días</p>
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-300 uppercase tracking-wider">IVA</p>
                <p class="font-bold text-white"><?php echo ((int)($presupuesto->iva_activo ?? 0) === 1) ? ($presupuesto->tasa_iva . '%') : 'No aplica'; ?></p>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-6">
            <div class="glass-card rounded-2xl p-6 shadow-xl border border-slate-100">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Cliente</h3>
                <p class="font-bold text-slate-700 text-lg"><?php echo s($presupuesto->cliente_nombre); ?></p>
                <?php if ($presupuesto->cliente_cedula): ?><p class="font-mono text-slate-600 text-sm mt-1">CC/NIT: <?php echo s($presupuesto->cliente_cedula); ?></p><?php endif; ?>
                <?php if ($presupuesto->cliente_telefono): ?><p class="text-slate-600 text-sm mt-1">Tel: <?php echo s($presupuesto->cliente_telefono); ?></p><?php endif; ?>
                <?php if ($presupuesto->cliente_email): ?><p class="text-slate-600 text-sm mt-1">Email: <?php echo s($presupuesto->cliente_email); ?></p><?php endif; ?>
            </div>

            <div id="presupuesto-info-bloque" class="glass-card rounded-2xl p-6 shadow-xl border border-slate-100">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Detalles del Presupuesto</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">Estado</span><span class="font-bold"><?php echo s($presupuesto->estado); ?></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">IVA Configurado</span><span class="font-bold"><?php echo s($presupuesto->tasa_iva ?? 0); ?>%</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">IVA Activo</span><span class="font-bold"><?php echo ((int)($presupuesto->iva_activo ?? 0) === 1) ? 'SÍ' : 'NO'; ?></span></div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <div class="glass-card rounded-2xl overflow-hidden shadow-xl border border-slate-100">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-[11px] font-black uppercase tracking-widest border-b border-slate-100">
                                <th class="px-6 py-4">#</th>
                                <th class="px-6 py-4">Tipo</th>
                                <th class="px-6 py-4">Descripción</th>
                                <th class="px-6 py-4 text-center">Cant.</th>
                                <th class="px-6 py-4 text-right">P. Unitario</th>
                                <th class="px-6 py-4 text-center">Desc. %</th>
                                <th class="px-6 py-4 text-right">Subtotal</th>
                                <th class="px-6 py-4 text-center">IVA</th>
                                <th class="px-6 py-4 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (!empty($presupuesto->items)): ?>
                                <?php foreach ($presupuesto->items as $index => $detalle): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 text-center text-xs font-bold text-slate-500"><?php echo $index + 1; ?></td>
                                    <td class="px-6 py-4 text-xs font-black uppercase"><?php echo s($detalle->tipo_item); ?></td>
                                    <td class="px-6 py-4 font-medium text-slate-700"><?php echo s($detalle->descripcion); ?></td>
                                    <td class="px-6 py-4 text-center font-bold text-slate-700"><?php echo $detalle->cantidad; ?></td>
                                    <td class="px-6 py-4 text-right font-bold text-slate-700">$<?php echo number_format($detalle->precio_unitario, 2, ',', '.'); ?></td>
                                    <td class="px-6 py-4 text-center text-xs font-bold text-slate-600"><?php echo $detalle->descuento_porcentaje > 0 ? $detalle->descuento_porcentaje . '%' : '-'; ?></td>
                                    <td class="px-6 py-4 text-right font-bold text-slate-700">$<?php echo number_format($detalle->subtotal, 2, ',', '.'); ?></td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ((int)($detalle->aplica_iva ?? 0) === 1): ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">IVA ON (<?php echo s($detalle->iva_porcentaje); ?>%)</span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">IVA OFF</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right font-extrabold text-navy-blue">$<?php echo number_format($detalle->total, 2, ',', '.'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="glass-card rounded-2xl overflow-hidden shadow-xl border border-slate-100">
                <div class="p-6 bg-gradient-to-r from-navy-blue to-slate-800 text-white rounded-2xl" style="background: linear-gradient(to right, #1e3a5f, #1e293b);">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div class="text-center">
                            <p class="text-[10px] font-black uppercase tracking-wider opacity-70 text-white">Subtotal Bruto</p>
                            <p class="text-2xl font-extrabold text-white">$<?php echo number_format($presupuesto->subtotal ?? 0, 2, ',', '.'); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-[10px] font-black uppercase tracking-wider opacity-70 text-white">Base Imponible</p>
                            <p class="text-2xl font-extrabold text-white">$<?php echo number_format($presupuesto->base_imponible ?? 0, 2, ',', '.'); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-[10px] font-black uppercase tracking-wider opacity-70 text-white">IVA Total (<?php echo ((int)($presupuesto->iva_activo ?? 0) === 1) ? s($presupuesto->tasa_iva ?? 0) : 0; ?>%)</p>
                            <p class="text-2xl font-extrabold text-white">$<?php echo number_format($presupuesto->iva_monto ?? 0, 2, ',', '.'); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-[10px] font-black uppercase tracking-wider opacity-70 text-white">Total a Pagar</p>
                            <p class="text-3xl font-extrabold text-neon-green">$<?php echo number_format($presupuesto->total ?? 0, 2, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo URL_JS; ?>iva-item.js"></script>
<script>
const PRESUPUESTO_ID = <?php echo (int)$presupuesto->id; ?>;

function editarPresupuesto(id) {
    window.location.href = `${URLROOT}/presupuesto?edit=${id}`;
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

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        lucide.createIcons();
    }
});
</script>