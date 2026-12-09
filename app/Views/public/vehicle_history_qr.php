<?php
$cssBase = defined('URL_CSS') ? rtrim(URL_CSS, '/') : (URLROOT . '/css');
$mant = $mantenimiento_aceite ?? [];
$eventos = $eventos_unificados ?? [];
$totalOrdenesCount = count($historial ?? []);
$totalFacturasCount = count($facturas ?? []);
$totalPostventaCount = count($garantias ?? []) + count($devoluciones ?? []);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo s($titulo); ?> | <?php echo s(SITENAME); ?></title>
    <link rel="stylesheet" href="<?php echo URLROOT; ?>/assets/css/tailwind.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?php echo $cssBase; ?>/styles.css">
    <style>
        body {
            background: radial-gradient(circle at top left, #1e293b 0%, #0f172a 55%, #1e1b4b 100%);
            min-height: 100vh;
            padding: 1.5rem;
        }
        .surface-card {
            background: #ffffff;
            box-shadow: 0 24px 60px rgba(2, 6, 23, 0.35);
        }
        .text-primary { color: #4f46e5; }
    </style>
</head>
<body class="font-sans text-slate-800 antialiased">

    <div class="w-full max-w-5xl mx-auto surface-card rounded-3xl border border-slate-200/80 p-6 sm:p-8 space-y-7">
        <!-- Encabezado -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-indigo-600 to-slate-900 flex items-center justify-center shadow-md shrink-0">
                    <i data-lucide="car" class="text-white w-7 h-7"></i>
                </div>
                <div>
                    <p class="text-[11px] font-black uppercase tracking-widest text-indigo-600"><?php echo s(SITENAME); ?></p>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Expediente Público del Vehículo</h1>
                    <p class="text-xs sm:text-sm text-slate-500">Historial consolidado de taller, facturación, garantías y devoluciones</p>
                </div>
            </div>

            <?php if ($vehiculo): ?>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" onclick="toggleModal('qrModal')" class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold px-4 py-2.5 rounded-xl transition-colors text-xs uppercase">
                    <i data-lucide="qr-code" class="w-4 h-4 text-indigo-600"></i> Ver QR
                </button>
                <a href="<?php echo URLROOT; ?>/consultas/generateVehicleQr/<?php echo urlencode($vehiculo->placa); ?>"
                   download="QR_<?php echo s($vehiculo->placa); ?>.png"
                   class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white font-bold px-4 py-2.5 rounded-xl transition-colors text-xs uppercase">
                    <i data-lucide="download" class="w-4 h-4 text-amber-300"></i> Descargar QR
                </a>
                <?php if(isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'ADMINISTRADOR'): ?>
                    <a href="<?php echo URLROOT; ?>/taller/nuevaOrden?placa=<?php echo urlencode($vehiculo->placa); ?>"
                       class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2.5 rounded-xl transition-colors text-xs uppercase shadow-xs">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i> Nueva O.S.
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($vehiculo): ?>
            <!-- Banner de Identificación del Vehículo -->
            <div class="bg-slate-900 text-white rounded-2xl p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-3 mb-2">
                        <span class="px-3.5 py-1 bg-amber-300 text-slate-950 rounded-lg font-mono text-2xl sm:text-3xl font-black tracking-wider">
                            <?php echo s($vehiculo->placa); ?>
                        </span>
                        <span class="px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-200 text-xs font-extrabold uppercase">
                            <?php echo s($vehiculo->marca); ?>
                        </span>
                    </div>
                    <p class="text-slate-200 font-semibold text-sm sm:text-base uppercase">
                        <?php echo s($vehiculo->modelo); ?> · <?php echo s($vehiculo->anio ?? 'N/A'); ?> · <?php echo s($vehiculo->color ?: 'N/A'); ?>
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2.5 sm:gap-3 text-center shrink-0">
                    <div class="bg-white/5 border border-white/10 rounded-xl px-3.5 py-2.5">
                        <p class="text-[10px] uppercase font-bold text-slate-400">Órdenes</p>
                        <p class="text-lg font-black text-white"><?php echo $totalOrdenesCount; ?></p>
                    </div>
                    <div class="bg-white/5 border border-white/10 rounded-xl px-3.5 py-2.5">
                        <p class="text-[10px] uppercase font-bold text-slate-400">Facturas</p>
                        <p class="text-lg font-black text-emerald-300"><?php echo $totalFacturasCount; ?></p>
                    </div>
                    <div class="bg-white/5 border border-white/10 rounded-xl px-3.5 py-2.5">
                        <p class="text-[10px] uppercase font-bold text-slate-400">Gar./Dev.</p>
                        <p class="text-lg font-black text-amber-300"><?php echo $totalPostventaCount; ?></p>
                    </div>
                </div>
            </div>

            <!-- Kilometraje y Próximo Cambio de Aceite -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Último Kilometraje</p>
                    <p class="text-2xl font-black text-slate-900 font-mono mt-1">
                        <?php echo isset($mant['ultimo_km']) && $mant['ultimo_km'] !== null ? number_format((int)$mant['ultimo_km']) . ' KM' : 'Sin registro'; ?>
                    </p>
                    <p class="text-xs text-slate-500 mt-1">
                        <?php echo !empty($mant['ultimo_km_fecha']) ? 'Registrado el ' . date('d/m/Y', strtotime($mant['ultimo_km_fecha'])) : 'Se registra en cada ingreso a taller'; ?>
                    </p>
                </div>

                <div class="bg-amber-50/70 p-4 rounded-2xl border border-amber-200/80">
                    <p class="text-[10px] font-black text-amber-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="droplets" class="w-3.5 h-3.5"></i> Próximo Cambio de Aceite (Est.)
                    </p>
                    <p class="text-2xl font-black text-amber-950 font-mono mt-1">
                        <?php echo isset($mant['proximo_cambio_aceite_km']) && $mant['proximo_cambio_aceite_km'] !== null ? number_format((int)$mant['proximo_cambio_aceite_km']) . ' KM' : 'No estimable'; ?>
                    </p>
                    <p class="text-xs text-amber-800/85 mt-1">
                        <?php
                        if (isset($mant['km_restantes_aceite']) && $mant['km_restantes_aceite'] !== null) {
                            $rest = (int)$mant['km_restantes_aceite'];
                            echo $rest >= 0
                                ? 'Restan aprox. ' . number_format($rest) . ' km (cada ' . number_format((int)($mant['intervalo_km'] ?? 5000)) . ' km)'
                                : 'Excedido por aprox. ' . number_format(abs($rest)) . ' km';
                        } else {
                            echo 'Intervalo de referencia: ' . number_format((int)($mant['intervalo_km'] ?? 5000)) . ' km';
                        }
                        ?>
                    </p>
                </div>

                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Referencia de Aceite</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">
                        <?php
                        if (!empty($mant['ultimo_cambio_aceite_km'])) {
                            echo 'Último registro: ' . number_format((int)$mant['ultimo_cambio_aceite_km']) . ' KM';
                        } elseif (!empty($mant['ultimo_cambio_aceite_detalle'])) {
                            echo s($mant['ultimo_cambio_aceite_detalle']);
                        } else {
                            echo 'Sin registro explícito de aceite';
                        }
                        ?>
                    </p>
                    <p class="text-xs text-slate-500 mt-1">
                        <?php echo !empty($mant['ultimo_cambio_aceite_fecha']) ? 'Fecha: ' . date('d/m/Y', strtotime($mant['ultimo_cambio_aceite_fecha'])) : 'Cálculo orientativo según historial'; ?>
                    </p>
                </div>
            </div>

            <!-- Cronología Consolidada -->
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="history" class="text-indigo-600 w-5 h-5"></i> Historial Consolidado de Intervenciones
                    </h2>
                    <span class="text-xs font-semibold text-slate-500"><?php echo count($eventos); ?> evento(s)</span>
                </div>

                <?php if (empty($eventos)): ?>
                    <div class="bg-slate-50 p-12 rounded-2xl text-center border border-dashed border-slate-300">
                        <i data-lucide="calendar-x" class="w-12 h-12 text-slate-400 mx-auto mb-3"></i>
                        <p class="text-slate-600 font-semibold">No hay intervenciones registradas para este vehículo</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($eventos as $ev):
                            $badgeClass = match($ev['categoria']) {
                                'ORDEN_FACTURADA' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                'ORDEN'           => 'bg-blue-100 text-blue-800 border-blue-200',
                                'FACTURA_DIRECTA' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'GARANTIA'        => 'bg-teal-100 text-teal-800 border-teal-200',
                                'DEVOLUCION'      => 'bg-rose-100 text-rose-800 border-rose-200',
                                default           => 'bg-slate-100 text-slate-800 border-slate-200'
                            };
                        ?>
                        <article class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-extrabold px-2.5 py-1 rounded-lg border <?php echo $badgeClass; ?>">
                                        <?php echo s($ev['etiqueta']); ?>
                                    </span>
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                                        <?php echo s($ev['estado']); ?>
                                    </span>
                                    <?php if (!empty($ev['estado_factura'])): ?>
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            FACTURA: <?php echo s($ev['estado_factura']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-xs text-slate-500 font-mono flex items-center gap-1">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                                    <?php echo !empty($ev['fecha']) ? date('d/m/Y H:i', strtotime($ev['fecha'])) : '—'; ?>
                                </span>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <h3 class="font-bold text-slate-900 text-base"><?php echo s($ev['titulo']); ?></h3>
                                    <p class="text-xs sm:text-sm text-slate-600"><?php echo s($ev['subtitulo']); ?></p>
                                    <?php if (!empty($ev['diagnostico_salida'])): ?>
                                        <p class="text-xs text-slate-600"><strong class="text-slate-800">Diagnóstico salida:</strong> <?php echo s($ev['diagnostico_salida']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($ev['tecnico'])): ?>
                                        <p class="text-xs text-indigo-700 font-semibold">Técnico: <?php echo s($ev['tecnico']); ?></p>
                                    <?php endif; ?>
                                </div>

                                <?php if ($ev['monto'] !== null): ?>
                                    <div class="bg-slate-50 border border-slate-200/80 rounded-xl px-4 py-2.5 text-left sm:text-right shrink-0">
                                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Total</span>
                                        <span class="text-lg font-black text-slate-900 font-mono">
                                            <?php echo number_format((float)$ev['monto'], 2, ',', '.'); ?>
                                        </span>
                                        <?php if (isset($ev['saldo_pendiente']) && (float)$ev['saldo_pendiente'] > 0): ?>
                                            <span class="text-[11px] font-bold text-rose-600 block">
                                                Pendiente: <?php echo number_format((float)$ev['saldo_pendiente'], 2, ',', '.'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($ev['servicios'])): ?>
                                <div class="pt-3 border-t border-slate-100">
                                    <p class="text-[11px] font-bold text-slate-500 uppercase mb-2">Trabajos / Servicios Solicitados</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        <?php foreach ($ev['servicios'] as $srv): ?>
                                            <span class="text-xs bg-slate-50 border border-slate-200 text-slate-700 px-2.5 py-1 rounded-lg">
                                                <?php echo s($srv->descripcion); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($ev['items'])): ?>
                                <div class="pt-3 border-t border-slate-100">
                                    <p class="text-[11px] font-bold text-slate-500 uppercase mb-2">Detalle Facturado (Repuestos y Mano de Obra)</p>
                                    <div class="divide-y divide-slate-100 border border-slate-200/70 rounded-xl overflow-hidden" style="padding: 0 10px;">
                                        <?php foreach ($ev['items'] as $item):
                                            $subItem = (float)($item->cantidad ?? 0) * (float)($item->precio_unitario ?? 0);
                                        ?>
                                            <div class="flex justify-between items-center bg-slate-50/60 px-3.5 py-2 text-xs">
                                                <div class="pr-3">
                                                    <span class="font-semibold text-slate-800"><?php echo s($item->descripcion); ?></span>
                                                    <span class="text-slate-500 ml-1.5">x<?php echo s($item->cantidad); ?></span>
                                                </div>
                                                <span class="font-mono font-bold text-slate-900 shrink-0">
                                                    <?php echo number_format($subItem, 2, ',', '.'); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <!-- Botón Descargar QR del Vehículo -->
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Acceso Público por QR</span>
                                <a href="<?php echo URLROOT; ?>/consultas/generateVehicleQr/<?php echo urlencode($vehiculo->placa); ?>"
                                   download="QR_<?php echo s($vehiculo->placa); ?>.png"
                                   target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition-colors">
                                    <i data-lucide="download" class="w-3.5 h-3.5"></i> Descargar QR
                                </a>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="bg-slate-50 p-12 rounded-2xl text-center border border-dashed border-slate-300">
                <i data-lucide="car-off" class="w-16 h-16 text-slate-400 mx-auto mb-3"></i>
                <p class="text-slate-700 font-bold text-lg mb-1">Vehículo no encontrado</p>
                <p class="text-slate-500 text-sm">La placa consultada no existe en el sistema.</p>
            </div>
        <?php endif; ?>

        <div class="pt-5 border-t border-slate-200 text-center">
            <p class="text-sm text-slate-500">© <?php echo date('Y'); ?> <?php echo s(SITENAME); ?>. Todos los derechos reservados.</p>
            <p class="text-xs text-slate-400 mt-1">Consulta pública por QR — La estimación del próximo cambio de aceite es orientativa.</p>
        </div>
    </div>

    <!-- Modal del QR -->
    <div id="qrModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-xs">
        <div class="bg-white w-full max-w-sm rounded-2xl p-7 border border-slate-200 shadow-2xl text-center relative">
            <button type="button" onclick="toggleModal('qrModal')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
            <h3 class="text-lg font-bold text-slate-900 mb-1">Código QR del Vehículo</h3>
            <p class="text-xs text-slate-500 mb-5">Escanea para abrir este historial consolidado</p>
            <div class="bg-white p-4 rounded-xl border border-slate-200 inline-block shadow-xs mb-4">
                <img src="<?php echo URLROOT; ?>/consultas/generateVehicleQr/<?php echo urlencode($vehiculo->placa); ?>"
                     alt="QR Historial" class="w-44 h-44 mx-auto"
                     onerror="this.src='https://placehold.co/200x200?text=Error+QR';">
            </div>
            <p class="text-xs text-slate-500 font-medium">Placa: <span class="font-bold text-indigo-600"><?php echo s($vehiculo->placa); ?></span></p>
        </div>
    </div>

    <script>
        if (window.lucide) lucide.createIcons();

        function toggleModal(id) {
            document.getElementById(id).classList.toggle('hidden');
        }

        document.addEventListener('click', (e) => {
            const modal = document.getElementById('qrModal');
            if (modal && !modal.contains(e.target) && e.target.closest('[onclick*="toggleModal"]') === null) {
                modal.classList.add('hidden');
            }
        });
    </script>
</body>
</html>