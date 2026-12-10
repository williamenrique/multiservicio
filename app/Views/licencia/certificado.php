<?php
// Los datos vienen del controlador
$payload = $data['payload'] ?? [];
$signature = $data['signature'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado de Licencia - <?php echo htmlspecialchars($payload['razon_social'] ?? ''); ?></title>
    <style>
        /* ESTA ES LA LÍNEA CLAVE PARA QUITAR LA URL AL IMPRIMIR */
        @page { 
            margin: 0; 
            size: auto;
        }

        body { 
            font-family: 'Helvetica', Arial, sans-serif; 
            background: #f8fafc; 
            padding: 40px; 
            margin: 0;
            -webkit-print-color-adjust: exact;
        }
        .certificate { 
            max-width: 800px; 
            margin: 0 auto; 
            background: white; 
            padding: 60px; 
            border: 8px solid #1e3a8a; 
            border-radius: 16px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2); 
            position: relative; 
        }
        .header { text-align: center; border-bottom: 2px solid #cbd5e1; padding-bottom: 30px; margin-bottom: 30px; }
        .title { color: #1e3a8a; font-size: 32px; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; margin: 0; }
        .subtitle { color: #64748b; font-size: 14px; margin-top: 8px; letter-spacing: 4px; }
        .company { font-size: 28px; font-weight: bold; color: #0f172a; margin: 30px 0 10px; text-align: center; }
        .rif { font-size: 18px; color: #475569; margin-bottom: 30px; text-align: center; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .field { padding: 15px; background: #f1f5f9; border-radius: 8px; border-left: 4px solid #3b82f6; }
        .field-label { font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; margin-bottom: 4px; }
        .field-value { font-size: 16px; color: #0f172a; font-weight: 600; font-family: monospace; }
        .footer { text-align: center; border-top: 2px solid #cbd5e1; padding-top: 30px; margin-top: 30px; font-size: 12px; color: #94a3b8; }
        .signature { font-family: monospace; font-size: 9px; word-break: break-all; color: #64748b; background: #f8fafc; padding: 10px; border-radius: 4px; }
        .seal { position: absolute; top: 20px; right: 20px; width: 100px; height: 100px; border: 3px solid #22c55e; border-radius: 50%; display: flex; align-items: center; justify-content: center; transform: rotate(-15deg); color: #22c55e; font-weight: bold; font-size: 10px; text-transform: uppercase; opacity: 0.7; }
        
        /* Estilos específicos para cuando se imprime */
        @media print { 
            body { 
                background: white; 
                padding: 0; 
            } 
            .certificate { 
                box-shadow: none; 
                border-width: 4px; 
                margin: 20px; /* Deja un margen para que no se corte el borde */
            } 
            /* Ocultar los encabezados y pies de página del navegador */
            .header, .footer { 
                -webkit-print-color-adjust: exact; 
            }
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="seal">VÁLIDO</div>
        <div class="header">
            <h1 class="title">Certificado de Licencia</h1>
            <p class="subtitle">MULTISERVICIO 3.0</p>
        </div>
        <div>
            <div class="company"><?php echo htmlspecialchars($payload['razon_social'] ?? 'N/A'); ?></div>
            <div class="rif">RIF: <?php echo htmlspecialchars($payload['rif'] ?? 'N/A'); ?></div>
        </div>
        <div class="grid">
            <div class="field">
                <div class="field-label">Tipo de Licencia</div>
                <div class="field-value"><?php echo htmlspecialchars($payload['type'] ?? 'N/A'); ?></div>
            </div>
            <div class="field">
                <div class="field-label">Nº de Renovación</div>
                <div class="field-value"><?php echo htmlspecialchars($payload['renewal_counter'] ?? 'N/A'); ?></div>
            </div>
            <div class="field">
                <div class="field-label">Fecha de Emisión</div>
                <div class="field-value"><?php echo htmlspecialchars($payload['fecha_emision'] ?? 'N/A'); ?></div>
            </div>
            <div class="field">
                <div class="field-label">Fecha de Vencimiento</div>
                <div class="field-value"><?php echo htmlspecialchars($payload['fecha_vencimiento'] ?? 'N/A'); ?></div>
            </div>
        </div>
        <div class="field">
            <div class="field-label">Install ID (Identificador Único)</div>
            <div class="field-value"><?php echo htmlspecialchars($payload['install_id'] ?? 'N/A'); ?></div>
        </div>
        <div style="margin-top: 20px;">
            <div class="field-label">Firma Digital</div>
            <div class="signature"><?php echo htmlspecialchars(substr($signature, 0, 100)); ?>...</div>
        </div>
        <div class="footer">
            Este documento certifica la validez de la licencia para la instalación mencionada.<br>
            <strong>Generado el <?php echo date('d/m/Y H:i:s'); ?></strong>
        </div>
    </div>
    <script>
        // Abre automáticamente el diálogo de impresión si se solicita
        if (window.location.search.includes('print=1')) {
            window.print();
        }
    </script>
</body>
</html>