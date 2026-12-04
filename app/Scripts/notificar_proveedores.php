<?php
/**
 * Script: notificar_proveedores.php
 * 
 * Verifica las facturas de proveedores próximas a vencer y envía
 * una alerta por correo al administrador.
 * 
 * Uso:
 *   - Desde navegador:   https://tudominio/app/Scripts/notificar_proveedores.php
 *   - Desde terminal:    php c:\xampp\htdocs\multiservicio\app\Scripts\notificar_proveedores.php
 *   - Tarea programada:  php c:\xampp\htdocs\multiservicio\app\Scripts\notificar_proveedores.php
 * 
 * Se recomienda ejecutar 1 vez al día.
 */

// ─── Arrancar el framework ────────────────────────────────────────
require_once __DIR__ . '/../../app/Config/config.php';
require_once __DIR__ . '/../../app/Helpers/helpers.php';
require_once __DIR__ . '/../Core/Database.php';
require_once __DIR__ . '/../../vendor/autoload.php';

registerSystemErrorHandler();
registerSystemFatalErrorHandler('WORKER');
logSystemEvent('INFO', 'WORKER', 'Proceso de notificación de proveedores iniciado.', [
    'SCRIPT' => basename(__FILE__),
    'SAPI' => PHP_SAPI,
]);

// Autoload personalizado (mismo que en index.php)
spl_autoload_register(function ($className) {
    $prefixes = [
        'App\\Services\\' => __DIR__ . '/../Services/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $className, $len) === 0) {
            $relativeClass = substr($className, $len);
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
            if (file_exists($file)) { require $file; return; }
        }
    }
    // Modelos sin namespace
    $file = __DIR__ . '/../Models/' . $className . '.php';
    if (file_exists($file)) { require $file; return; }
});

$recordHeartbeat = static function(string $state): void {
    if (PHP_SAPI !== 'cli') {
        return;
    }

    try {
        \App\Services\WorkerHeartbeat::record($state);
    } catch (Throwable $e) {
        error_log('notificar_proveedores.php: No se pudo registrar el latido: ' . $e->getMessage());
        logSystemEvent('ERROR', 'WORKER', 'No se pudo registrar el latido del proceso.', [
            'SCRIPT' => basename(__FILE__),
            'ERROR' => $e->getMessage(),
        ]);
    }
};
$finish = static function(int $exitCode) use ($recordHeartbeat): void {
    logSystemEvent($exitCode === 0 ? 'INFO' : 'ERROR', 'WORKER', 'Proceso finalizado.', [
        'SCRIPT' => basename(__FILE__),
        'EXIT_CODE' => $exitCode,
    ]);
    $recordHeartbeat($exitCode === 0 ? 'ok' : 'error');
    exit($exitCode);
};

if (PHP_SAPI === 'cli') {
    $recordHeartbeat('running');
}

// ─── Configuración ────────────────────────────────────────────────
$diasLimite = 7; // Días hacia adelante para considerar "próximo a vencer"

// ─── Obtener proveedores con deudas ──────────────────────────────
try {
    $modelProveedor = new ModelProveedor();
    $proveedores = $modelProveedor->listarDeudas();
} catch (Exception $e) {
    error_log("notificar_proveedores.php: Error al consultar deudas: " . $e->getMessage());
    logSystemEvent('ERROR', 'WORKER', 'Error al consultar deudas de proveedores.', [
        'SCRIPT' => basename(__FILE__),
        'ERROR' => $e->getMessage(),
    ]);
    if (php_sapi_name() === 'cli') {
        echo "Error: " . $e->getMessage() . "\n";
    } else {
        http_response_code(500);
        echo "Error interno";
    }
    $finish(1);
}

if (empty($proveedores)) {
    logSystemEvent('INFO', 'WORKER', 'No hay proveedores con deudas pendientes.', [
        'SCRIPT' => basename(__FILE__),
    ]);
    if (php_sapi_name() === 'cli') {
        echo "No hay proveedores con deudas pendientes.\n";
    } else {
        echo "No hay proveedores con deudas pendientes.";
    }
    $finish(0);
}

// ─── Filtrar solo los que vencen dentro del límite o ya están vencidos ──
$hoy = new DateTime();
$proveedoresFiltrados = [];

foreach ($proveedores as $prov) {
    $prov = (object) $prov;
    $fechaVenc = $prov->proximo_vencimiento ?? null;

    if (empty($fechaVenc)) {
        continue; // Sin fecha de vencimiento, lo saltamos
    }

    try {
        $fechaObj = new DateTime($fechaVenc);
        $diff = $hoy->diff($fechaObj);
        $diasRestantes = (int)$diff->format('%r%a');

        // Incluir si: está vencido (días negativos), vence hoy (0), o vence dentro del límite
        if ($diasRestantes <= $diasLimite) {
            $proveedoresFiltrados[] = $prov;
        }
    } catch (Exception $e) {
        // Fecha inválida, ignorar este proveedor
        continue;
    }
}

if (empty($proveedoresFiltrados)) {
    logSystemEvent('INFO', 'WORKER', 'No hay vencimientos dentro del período revisado.', [
        'SCRIPT' => basename(__FILE__),
        'DIAS_LIMITE' => $diasLimite,
    ]);
    if (php_sapi_name() === 'cli') {
        echo "No hay proveedores con vencimiento en los próximos {$diasLimite} días.\n";
    } else {
        echo "No hay proveedores con vencimiento en los próximos {$diasLimite} días.";
    }
    $finish(0);
}

// ─── Enviar correo al administrador ──────────────────────────────
try {
    $emailService = new \App\Services\EmailService();
    $resultado = $emailService->notificarProveedoresVencimiento($proveedoresFiltrados, $diasLimite);

    if ($resultado) {
        $msg = "Alerta enviada correctamente. " . count($proveedoresFiltrados) . " proveedor(es) notificado(s).";
        logSystemEvent('INFO', 'WORKER', $msg, [
            'SCRIPT' => basename(__FILE__),
            'PROVEEDORES_NOTIFICADOS' => count($proveedoresFiltrados),
        ]);
        if (php_sapi_name() === 'cli') {
            echo $msg . "\n";
        } else {
            echo $msg;
        }
        $finish(0);
    } else {
        $msg = "Error al enviar el correo de alerta.";
        logSystemEvent('ERROR', 'WORKER', $msg, [
            'SCRIPT' => basename(__FILE__),
            'PROVEEDORES' => count($proveedoresFiltrados),
        ]);
        if (php_sapi_name() === 'cli') {
            echo $msg . "\n";
        } else {
            http_response_code(500);
            echo $msg;
        }
        $finish(1);
    }
} catch (Exception $e) {
    error_log("notificar_proveedores.php: Error al enviar correo: " . $e->getMessage());
    logSystemEvent('ERROR', 'WORKER', 'Error al enviar el correo de alerta.', [
        'SCRIPT' => basename(__FILE__),
        'ERROR' => $e->getMessage(),
    ]);
    if (php_sapi_name() === 'cli') {
        echo "Error: " . $e->getMessage() . "\n";
    } else {
        http_response_code(500);
        echo "Error al enviar correo";
    }
    $finish(1);
}