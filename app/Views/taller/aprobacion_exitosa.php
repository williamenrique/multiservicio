<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aprobación Exitosa</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0fdf4; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: white; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-width: 500px; width: 100%; padding: 40px; text-align: center; }
        .icon { font-size: 64px; margin-bottom: 20px; }
        h1 { color: #16a34a; font-size: 24px; margin: 0 0 10px; }
        p { color: #4b5563; line-height: 1.6; }
        .info { background: #f0fdf4; border-left: 4px solid #22c55e; padding: 15px; margin: 20px 0; text-align: left; border-radius: 0 8px 8px 0; }
        .info strong { color: #166534; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">✅</div>
        <h1>¡Orden Aprobada!</h1>
        <p>Gracias por tu aprobación. Hemos recibido tu confirmación correctamente.</p>
        <?php if (isset($orden)): ?>
        <div class="info">
            <p><strong>Orden #:</strong> OS-<?php echo str_pad($orden->id, 6, '0', STR_PAD_LEFT); ?></p>
            <p><strong>Vehículo:</strong> <?php echo htmlspecialchars($orden->placa); ?> - <?php echo htmlspecialchars($orden->marca . ' ' . $orden->modelo); ?></p>
            <p><strong>Total:</strong> $<?php echo number_format($orden->total_general ?? 0, 2); ?></p>
        </div>
        <?php endif; ?>
        <?php if (!empty($mensaje)): ?>
        <p style="color: #6b7280; font-size: 14px;"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>
        <p style="margin-top: 30px; font-size: 12px; color: #9ca3af;">Puedes cerrar esta ventana. Te mantendremos informado sobre el avance de tu orden.</p>
    </div>
</body>
</html>