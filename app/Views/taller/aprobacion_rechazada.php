<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aprobación Rechazada</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fef2f2; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: white; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-width: 500px; width: 100%; padding: 40px; text-align: center; }
        .icon { font-size: 64px; margin-bottom: 20px; }
        h1 { color: #dc2626; font-size: 24px; margin: 0 0 10px; }
        p { color: #4b5563; line-height: 1.6; }
        .info { background: #fef2f2; border-left: 4px solid #ef4444; padding: 15px; margin: 20px 0; text-align: left; border-radius: 0 8px 8px 0; }
        .info strong { color: #991b1b; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">❌</div>
        <h1>Orden Rechazada</h1>
        <p>Hemos recibido tu rechazo. Si deseas más información o negociar cambios, contáctanos.</p>
        <?php if (isset($orden)): ?>
        <div class="info">
            <p><strong>Orden #:</strong> OS-<?php echo str_pad($orden->id, 6, '0', STR_PAD_LEFT); ?></p>
            <p><strong>Vehículo:</strong> <?php echo htmlspecialchars($orden->placa); ?></p>
            <?php if (!empty($comentario)): ?>
            <p><strong>Tu comentario:</strong> <?php echo htmlspecialchars($comentario); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <p style="margin-top: 30px; font-size: 12px; color: #9ca3af;">Puedes cerrar esta ventana.</p>
    </div>
</body>
</html>