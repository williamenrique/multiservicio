<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title><?php echo mb_strtoupper($titulo_pestaña ?? 'REPORTE', 'UTF-8'); ?></title>
<style>
    @page { margin: 18px 20px 28px; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #1e293b; font-size: 10px; line-height: 1.5; background-color: #fff; }
    
    .hero { border-bottom: 3px solid #10b981; padding: 10px 0 20px; margin-bottom: 20px; }
    .big { font-size: 22px; font-weight: 900; color: #0f172a; text-transform: uppercase; letter-spacing: -0.01em; }
    
    .label-min { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 700; letter-spacing: 0.1em; margin-bottom: 2px; }
    .muted { color: #94a3b8; font-size: 9px; }
    
    .summary-row { display: table; width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    .summary-cell { display: table-cell; width: 25%; padding: 0 8px; }
    .summary-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 14px 10px; text-align: center; min-height: 80px; }
    .stat-label { font-size: 7.5px; color: #166534; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em; margin-bottom: 6px; display: block; }
    .stat-value { font-size: 16px; font-weight: 900; color: #15803d; }
    .stat-value-blue { color: #1e40af; }
    .stat-value-amber { color: #b45309; }
    .stat-value-indigo { color: #4338ca; }
    
    .section-box { border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #fff; margin-bottom: 15px; }
    .section-title { background: #f0fdf4; color: #166534; padding: 10px 14px; font-size: 9px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; border-bottom: 1px solid #bbf7d0; }
    .section-content { padding: 0; }
    
    .items-table { width: 100%; border-collapse: collapse; font-size: 9px; }
    .items-table th { background: #166534; color: #fff; text-align: left; padding: 10px 8px; font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.05em; }
    .items-table td { border-bottom: 1px solid #f1f5f9; padding: 8px 6px; color: #334155; vertical-align: middle; font-size: 9px; }
    .items-table tr:nth-child(even) { background-color: #f8fafc; }
    .items-table tr.month-header { background: #f0fdf4 !important; }
    .items-table tr.month-header td { background: #f0fdf4 !important; color: #166534; font-weight: 900; font-size: 9px; text-transform: uppercase; border-top: 2px solid #10b981; }
    .items-table tr.subtotal-row { background: #f0fdf4 !important; font-weight: 900; }
    .items-table tr.subtotal-row td { background: #f0fdf4 !important; color: #166534; border-top: 1px solid #bbf7d0; }
    .items-table tr.grand-total { background: #0f172a !important; }
    .items-table tr.grand-total td { background: #0f172a !important; color: #fff !important; font-weight: 900; font-size: 10px; border-top: 2px solid #10b981; }
    
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .font-bold { font-weight: 900; }
    .text-blue { color: #1e40af; }
    .text-amber { color: #b45309; }
    .text-emerald { color: #15803d; }
    .text-slate { color: #64748b; }
    
    .product-name { font-weight: 800; text-transform: uppercase; color: #1e293b; }
    .product-code { font-size: 7px; color: #64748b; font-family: monospace; }
    .product-brand { font-size: 7.5px; color: #94a3b8; }
    .supplier-name { font-size: 7.5px; color: #475569; font-weight: 600; }
</style>
</head>
<body>
<div style="padding: 0;">
    <?php if(file_exists(APPROOT . '/Views/pdf/inc/header.php')): ?>
        <?php require_once APPROOT . '/Views/pdf/inc/header.php'; ?>
    <?php endif; ?>

    <div class="hero">
        <div class="label-min" style="color: #10b981;">Ganancias por Producto</div>
        <div class="big"><?php echo mb_strtoupper($titulo_documento ?? '', 'UTF-8'); ?></div>
        <div class="muted">Periodo de consulta: <?php echo date('d/m/Y', strtotime($desde)); ?> al <?php echo date('d/m/Y', strtotime($hasta)); ?></div>
    </div>

    <div class="summary-row">
        <div class="summary-cell">
            <div class="summary-box">
                <span class="stat-label">Total Vendido</span>
                <div class="stat-value stat-value-blue">$ <?php echo number_format($totales['total_ventas'] ?? 0, 2, ',', '.'); ?></div>
            </div>
        </div>
        <div class="summary-cell">
            <div class="summary-box">
                <span class="stat-label">Costo Proveedor</span>
                <div class="stat-value stat-value-amber">$ <?php echo number_format($totales['total_costo_proveedor'] ?? 0, 2, ',', '.'); ?></div>
            </div>
        </div>
        <div class="summary-cell">
            <div class="summary-box">
                <span class="stat-label">Ganancia Taller</span>
                <div class="stat-value">$ <?php echo number_format($totales['ganancia_taller'] ?? 0, 2, ',', '.'); ?></div>
            </div>
        </div>
        <div class="summary-cell">
            <div class="summary-box">
                <span class="stat-label">Productos Vendidos</span>
                <div class="stat-value stat-value-indigo"><?php echo number_format($totales['cantidad_vendida'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>

    <?php if(!empty($meses)): ?>
        <?php foreach ($meses as $mes): ?>
            <div class="section-box">
                <div class="section-title"><?php echo mb_strtoupper($mes['mes_label'], 'UTF-8'); ?></div>
                <div class="section-content">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th width="25%">Producto</th>
                                <th width="15%">Proveedor</th>
                                <th width="10%" class="text-center">Cant.</th>
                                <th width="12%" class="text-right">P. Venta</th>
                                <th width="12%" class="text-right">Costo Prov.</th>
                                <th width="12%" class="text-right">Total Ventas</th>
                                <th width="12%" class="text-right">Total Costo</th>
                                <th width="12%" class="text-right">Ganancia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mes['productos'] as $prod): ?>
                                <tr>
                                    <td>
                                        <div class="product-name"><?php echo htmlspecialchars($prod['producto_nombre']); ?></div>
                                        <?php if(!empty($prod['producto_codigo'])): ?>
                                            <div class="product-code"><?php echo htmlspecialchars($prod['producto_codigo']); ?></div>
                                        <?php endif; ?>
                                        <?php if(!empty($prod['producto_marca'])): ?>
                                            <div class="product-brand"><?php echo htmlspecialchars($prod['producto_marca']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="supplier-name"><?php echo htmlspecialchars($prod['proveedor_nombre'] ?? 'SIN PROVEEDOR'); ?></td>
                                    <td class="text-center font-bold"><?php echo number_format($prod['cantidad_vendida'], 0, ',', '.'); ?></td>
                                    <td class="text-right font-bold text-blue">$ <?php echo number_format($prod['precio_venta_promedio'], 2, ',', '.'); ?></td>
                                    <td class="text-right font-bold text-amber">$ <?php echo number_format($prod['costo_proveedor_promedio'], 2, ',', '.'); ?></td>
                                    <td class="text-right font-bold text-blue">$ <?php echo number_format($prod['total_ventas'], 2, ',', '.'); ?></td>
                                    <td class="text-right font-bold text-amber">$ <?php echo number_format($prod['total_costo_proveedor'], 2, ',', '.'); ?></td>
                                    <td class="text-right font-bold text-emerald">$ <?php echo number_format($prod['ganancia_taller'], 2, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="subtotal-row">
                                <td colspan="3" class="font-bold">SUBTOTAL <?php echo mb_strtoupper($mes['mes_label'], 'UTF-8'); ?></td>
                                <td class="text-right"><?php echo number_format($mes['totales_mes']['cantidad_vendida'] ?? 0, 0, ',', '.'); ?></td>
                                <td class="text-right">-</td>
                                <td class="text-right font-bold text-blue">$ <?php echo number_format($mes['totales_mes']['total_ventas'] ?? 0, 2, ',', '.'); ?></td>
                                <td class="text-right font-bold text-amber">$ <?php echo number_format($mes['totales_mes']['total_costo_proveedor'] ?? 0, 2, ',', '.'); ?></td>
                                <td class="text-right font-bold text-emerald">$ <?php echo number_format($mes['totales_mes']['ganancia_taller'] ?? 0, 2, ',', '.'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="section-box">
            <div class="section-title">Sin Datos</div>
            <div class="section-content" style="padding: 30px; text-align: center; color: #94a3b8; font-style: italic;">
                No hay datos de ganancias en este periodo.
            </div>
        </div>
    <?php endif; ?>

    <div class="section-box">
        <div class="section-title">TOTAL GENERAL</div>
        <div class="section-content">
            <table class="items-table">
                <thead>
                    <tr>
                        <th width="40%">Concepto</th>
                        <th width="10%" class="text-center">Cant.</th>
                        <th width="12%" class="text-right">P. Promedio</th>
                        <th width="12%" class="text-right">Total Ventas</th>
                        <th width="12%" class="text-right">Total Costo</th>
                        <th width="12%" class="text-right">Ganancia</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="grand-total">
                        <td class="font-bold">TOTAL GENERAL</td>
                        <td class="text-center font-bold"><?php echo number_format($totales['cantidad_vendida'] ?? 0, 0, ',', '.'); ?></td>
                        <td class="text-right font-bold">$ <?php echo ($totales['cantidad_vendida'] ?? 0) > 0 ? number_format(($totales['total_ventas'] ?? 0) / ($totales['cantidad_vendida'] ?? 1), 2, ',', '.') : '0,00'; ?></td>
                        <td class="text-right font-bold text-blue">$ <?php echo number_format($totales['total_ventas'] ?? 0, 2, ',', '.'); ?></td>
                        <td class="text-right font-bold text-amber">$ <?php echo number_format($totales['total_costo_proveedor'] ?? 0, 2, ',', '.'); ?></td>
                        <td class="text-right font-bold text-emerald">$ <?php echo number_format($totales['ganancia_taller'] ?? 0, 2, ',', '.'); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top: 30px; text-align: center; color: #94a3b8; font-size: 9px;">
        Este reporte es un documento contable oficial generado por el sistema <strong><?php echo htmlspecialchars(SITENAME, ENT_QUOTES, 'UTF-8'); ?></strong>.<br>
        Fecha de generacion: <?php echo date('d/m/Y h:i A'); ?>
    </div>
</div>
</body>
</html>