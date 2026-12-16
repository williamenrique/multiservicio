<?php
    $meses = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
    $fecha_dt = strtotime($orden->fecha_ingreso);
    $fecha_elegante = date('d', $fecha_dt) . " de " . $meses[date('n', $fecha_dt)-1] . " del " . date('Y', $fecha_dt);
    $hora_elegante = date('h:i A', $fecha_dt);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>ORDEN DE SERVICIO #<?php echo $orden->id; ?> - <?php echo strtoupper($orden->placa); ?> (SIN COSTOS)</title>
    <style>
    @page { margin: 15px 20px 15px 20px; }
    body { font-family: 'Helvetica', 'Arial', sans-serif; color: #1e293b; font-size: 10px; line-height: 1.5; background: #fff; margin: 0; padding: 0; }
    .page-content { width: 100%; box-sizing: border-box; position: relative; min-height: 100vh; padding-bottom: 100px; }
    .section-box { margin: 6px 0 8px 0; padding: 6px 4px; background: #fafbfc; }
    .section-title { font-size: 8px; font-weight: 800; text-transform: uppercase; color: #1e40af; border-bottom: 1.5px solid #dbeafe; padding: 4px 8px; margin: 0 0 6px 0; background: #f0f4ff; }
    .info-table { width: 100%; border-collapse: collapse; }
    .info-table td { padding: 4px 6px; vertical-align: top; }
    .label-min { font-size: 8px; color: #6b7280; text-transform: uppercase; font-weight: 700; }
    .val-text { font-size: 11px; font-weight: 700; color: #111827; }
    .servicios-table { width: 100%; border-collapse: collapse; margin-top: 3px; font-size: 9px; background: #fff; }
    .servicios-table th { background: #eff6ff; border-bottom: 2px solid #3b82f6; padding: 6px 8px; text-align: left; font-size: 8px; text-transform: uppercase; color: #1e40af; }
    .servicios-table td { padding: 6px 8px; border-bottom: 1px solid #eef2f6; font-size: 9px; }
    .estado-badge { display: inline-block; padding: 3px 10px; border-radius: 9999px; font-size: 8px; font-weight: 700; text-transform: uppercase; }
    .estado-pendiente { background: #fef3c7; color: #92400e; }
    .estado-en_proceso { background: #dbeafe; color: #1e40af; }
    .estado-completado { background: #d1fae5; color: #065f46; }
    .estado-cancelado { background: #fee2e2; color: #991b1b; }
    .items-table { width: 100%; border-collapse: collapse; margin-top: 3px; background: #fff; }
    .items-table th { border-bottom: 2px solid #0f172a; padding: 6px 8px; text-align: left; font-size: 9px; text-transform: uppercase; color: #0f172a; background: #f1f5f9; }
    .items-table td { padding: 6px 8px; border-bottom: 1px solid #eef2f6; font-size: 10px; }
    .signature-section { position: absolute; bottom: 60px; left: 20px; right: 20px; padding-top: 10px; border-top: 1px solid #e2e8f0; }
    .signature-table { width: 100%; border-collapse: collapse; }
    .signature-line { border-top: 1.5px solid #0f172a; padding-top: 8px; text-align: center; font-weight: 700; font-size: 9px; color: #334155; text-transform: uppercase; }
    .main-footer { width: 100%; text-align: center; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 6px; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="page-content">
        <?php if(file_exists(APPROOT . '/Views/pdf/inc/header.php')): ?>
        <?php
            $titulo_documento = 'ORDEN DE SERVICIO (SIN COSTOS)';
            $documento_numero = '#' . $orden->id;
            $fecha_documento = $fecha_elegante . ' - ' . $hora_elegante;
            $doc_color = "#3b82f6";
            $status_documento = $orden->estado;
            require_once APPROOT . '/Views/pdf/inc/header.php';
        ?>
        <?php endif; ?>

        <div class="section-box">
            <div class="section-title">Datos del Vehículo y Cliente</div>
            <table width="100%" class="info-table">
                <tr>
                    <td width="50%"><span class="label-min">Marca y Modelo:</span><br><span class="val-text"><?php echo $orden->marca . ' ' . $orden->modelo; ?></span></td>
                    <td width="25%"><span class="label-min">Placa:</span><br><span class="val-text"><?php echo $orden->placa; ?></span></td>
                    <td width="25%" style="text-align: right;"><span class="label-min">Kilometraje:</span><br><span class="val-text"><?php echo number_format($orden->kilometraje); ?> KM</span></td>
                </tr>
                <tr>
                    <td style="padding-top: 10px;"><span class="label-min">Propietario:</span><br><span class="val-text"><?php echo $orden->cliente_nombre ?? 'N/A'; ?></span></td>
                    <td style="padding-top: 10px;"><span class="label-min">Combustible:</span><br><span class="val-text"><?php echo $orden->nivel_combustible; ?></span></td>
                    <td></td>
                </tr>
            </table>
        </div>

        <?php if(!empty($orden->checklist)): ?>
        <div class="section-box">
            <div class="section-title">Inventario de Recepción (Checklist)</div>
            <div class="checklist-list">
                <?php foreach($orden->checklist as $chk): ?>
                <div class="checklist-item">
                    <span style="color:#10b981;">[✓]</span> <strong><?php echo strtoupper($chk->item); ?></strong>
                    <?php if($chk->observacion): ?> — <?php echo htmlspecialchars($chk->observacion); ?><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if(!empty($orden->servicios)): ?>
        <div class="section-box">
            <div class="section-title">Servicios / Revisiones Programados</div>
            <table class="servicios-table">
                <thead>
                    <tr><th width="5%">#</th><th width="70%">Descripción del Servicio</th><th width="25%">Estado</th></tr>
                </thead>
                <tbody>
                    <?php foreach($orden->servicios as $index => $serv): ?>
                    <tr>
                        <td style="text-align:center;"><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($serv->descripcion); ?></td>
                        <td style="text-align:center;"><span class="estado-badge estado-<?php echo strtolower($serv->estado); ?>"><?php echo $serv->estado; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <div class="section-box">
            <div class="section-title">Motivo de Ingreso y Diagnóstico Técnico</div>
            <div class="diagnostico-box">
                <div class="label-min">OBSERVACIÓN DE ENTRADA:</div>
                <?php echo nl2br(htmlspecialchars($orden->observaciones_entrada)); ?>
            </div>
        </div>

        <?php if(!empty($orden->items)): ?>
        <div class="section-box">
            <div class="section-title">Repuestos y Mano de Obra (Sin Costos)</div>
            <table class="items-table">
                <thead>
                    <tr><th width="75%">Descripción</th><th width="25%" style="text-align:center;">Cant.</th></tr>
                </thead>
                <tbody>
                    <?php foreach($orden->items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item->descripcion); ?> <small>(<?php echo $item->tipo_item === 'REPUESTO' ? 'Repuesto' : 'Mano de Obra'; ?>)</small></td>
                        <td style="text-align:center;"><?php echo $item->cantidad; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <div class="signature-section">
            <table class="signature-table">
                <tr>
                    <td class="signature-line">Firma del Técnico Responsable</td>
                    <td width="20%"></td>
                    <td class="signature-line">Firma de Conformidad Cliente</td>
                </tr>
            </table>
        </div>

        <div class="main-footer">
            <?php echo htmlspecialchars(SITENAME, ENT_QUOTES, 'UTF-8'); ?> | Generado el: <?php echo date('d/m/Y h:i A'); ?>
        </div>
    </div>
</body>
</html>