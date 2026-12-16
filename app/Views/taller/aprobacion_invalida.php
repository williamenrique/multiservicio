<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enlace Inválido</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fef3c7; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: white; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-width: 500px; width: 100%; padding: 40px; text-align: center; }
        .icon { font-size: 64px; margin-bottom: 20px; }
        h1 { color: #d97706; font-size: 24px; margin: 0 0 10px; }
        p { color: #4b5563; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">⚠️</div>
        <h1>Enlace Inválido</h1>
        <p><?php echo htmlspecialchars($mensaje ?? 'Este enlace de aprobación no es válido o ha expirado.'); ?></p>
        <p style="margin-top: 20px; font-size: 13px; color: #6b7280;">Si necesitas aprobar una orden, solicita un nuevo enlace al taller.</p>
    </div>
</body>
</html>