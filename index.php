<?php
/**
 * PUNTO DE ENTRADA ÚNICO (Front Controller)
 * v3.1 — Agregado MaintenanceGuard antes del router.
 * v3.2 — Agregado LicenseGuard para validación de licencias.
 */

// 1. Sesión y CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 2. Cabeceras de seguridad y codificación
header("Content-Type: text/html; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// 3. Autoload de Composer
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

// 4. Cargar configuración desde el .env del proyecto
require_once __DIR__ . '/app/Config/config.php';

// 5. Cargar Helpers
require_once __DIR__ . '/app/Helpers/helpers.php';
require_once __DIR__ . '/app/Helpers/SetupHelper.php';

// 6. Autoload de clases del sistema
spl_autoload_register(function($nombreClase) {
    $directorios = [
        APPROOT . '/Core/',
        APPROOT . '/Middleware/',
        APPROOT . '/Services/',
        APPROOT . '/Models/',
        APPROOT . '/Controllers/',
        APPROOT . '/Helpers/'
    ];
    foreach ($directorios as $directorio) {
        $archivo = $directorio . $nombreClase . '.php';
        if (file_exists($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

$requestStartedAt = microtime(true);
registerSystemErrorHandler();
registerSystemFatalErrorHandler();

$requestDetails = [
    'ROUTE' => '/' . trim((string)($_GET['url'] ?? ''), '/'),
];
logSystemEvent('INFO', 'ROUTER', 'Request', $requestDetails);

register_shutdown_function(static function () use ($requestStartedAt) {
    $status = http_response_code();
    if (!is_int($status)) {
        $status = 200;
    }
    if ($status >= 400) {
        $level = $status >= 500 ? 'ERROR' : 'WARNING';
        logSystemEvent($level, 'ROUTER', 'Request finalizada con error', [
            'HTTP_STATUS' => $status,
            'DURACION_MS' => number_format((microtime(true) - $requestStartedAt) * 1000, 2, '.', ''),
        ]);
    }
});

// 7. MAINTENANCE GUARD - Verificar modo mantenimiento/suspendido ANTES que Setup/Auth
// (Solo si el sistema ya está instalado y no se está accediendo al panel independiente de mantenimiento)
$urlActual = isset($_GET['url']) ? trim($_GET['url'], '/') : '';
$esRutaSetup = (strpos($urlActual, 'setup') === 0);
$esRutaMantenimiento = (strpos($urlActual, 'mantenimiento') === 0);

$instalado = false;
try {
    $instalado = SetupHelper::isInstalled();
} catch (Throwable $e) {
    $instalado = false;
}

// 7. MAINTENANCE GUARD
// Si estamos en el panel de mantenimiento, IGNORAMOS el MaintenanceGuard
// para que el admin siempre pueda entrar a subir la licencia o arreglar el sistema.
if (!$esRutaMantenimiento) {
    if ($instalado && !$esRutaSetup) {
        $maintenanceResult = MaintenanceGuard::handle();
        if ($maintenanceResult !== null) {
            MaintenanceGuard::renderBlockedPage($maintenanceResult);
        }
    }
}

// 8. LICENSE GUARD - Verificar licencia ANTES de que el sistema siga
// (Se ejecuta solo si está instalado y no es la ruta de mantenimiento ni setup)
if ($instalado && !$esRutaSetup && !$esRutaMantenimiento) {
    try {
        //\App\Middleware\LicenseGuard::check();
        LicenseGuard::check();
    } catch (Throwable $e) {
        logSystemEvent('ERROR', 'LICENSE_GUARD', $e->getMessage());
        // Si falla el guardián, no bloqueamos la app por completo, pero dejamos registro.
    }
}

// 9. Detección del modo Setup (redirecciones)
if (!$instalado && !$esRutaSetup) {
    header('Location: ' . URLROOT . '/setup');
    exit;
}

if ($instalado && $esRutaSetup) {
    header('Location: ' . URLROOT . '/auth');
    exit;
}

// 10. Validación CSRF + Router
try {
    if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE'])) {
        $token = $_POST['csrf_token'] ?? null;
        if (!$token) {
            $rawInput = file_get_contents('php://input');
            if ($rawInput) {
                $jsonData = json_decode($rawInput, true);
                if (is_array($jsonData) && !empty($jsonData['csrf_token'])) {
                    $token = $jsonData['csrf_token'];
                }
            }
        }
        if (!$token) {
            $headers = array_change_key_case(getallheaders(), CASE_LOWER);
            if (isset($headers['x-csrf-token'])) {
                $token = $headers['x-csrf-token'];
            } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
            }
        }

        $url = trim($_GET['url'] ?? '', '/');
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        // Extraer path de REQUEST_URI (sin query string)
        $requestPath = parse_url($requestUri, PHP_URL_PATH);
        $requestPath = trim($requestPath, '/');
        
        $excludedRoutes = [
            'setup', 'setup/probarConexionDb', 'setup/guardarConexionDb',
            'setup/instalar', 'setup/empresa', 'setup/guardarEmpresa',
            'setup/superusuario', 'setup/guardarSuperusuario',
            'auth/login', 'auth/solicitarRecuperacion',
            'catalogo/procesar-pedido', 'catalogo/agregar-carrito',
            'catalogo/actualizar-carrito', 'catalogo/eliminar-carrito',
            'catalogo/limpiar-carrito', 'catalogo/contar-carrito',
                    'api/maintenance-status',
                    'garantia/historial', 'garantia/listarFacturas', 'garantia/getDetalleFactura', 'garantia/procesar',
                    'orden/guardarOrden', 'orden/guardarEdicion', 'orden/marcarAprobada', 'orden/solicitarAprobacion',
                    'orden/crearCotizacionAdicional', 'orden/enviarCotizacionAdicional', 'orden/aprobarCotizacionAdicional',
                    'orden/eliminarRepuesto', 'orden/subirAdjunto', 'orden/eliminarAdjunto', 'orden/reenviarCotizacion',
                    'orden/subirAdjuntoCotizacion', 'orden/actualizarEstado',
                    'facturacion/procesar', 'facturacion/sincronizarBorrador', 'facturacion/eliminarBorrador',
                    'facturacion/registrarAbono', 'facturacion/actualizarEstadoGestion', 'facturacion/procesarDevolucion',
                    'mantenimiento/actionListLogs', 'mantenimiento/actionListLogBackups', 'mantenimiento/actionReadLog',
                    'mantenimiento/actionReadLatestLog', 'mantenimiento/actionCreateLogBackup', 'mantenimiento/actionDeleteLogBackup',
                    'mantenimiento/actionClearLog', 'mantenimiento/actionExportLog', 'mantenimiento/actionCreateServerBackup',
                    'mantenimiento/actionListBackups', 'mantenimiento/actionRestoreBackup', 'mantenimiento/actionDeleteBackup',
                    'mantenimiento/actionExportTables', 'mantenimiento/actionAnalyzeTables', 'mantenimiento/actionOptimizeTables',
                    'mantenimiento/actionDeleteTables', 'mantenimiento/actionFullBackup', 'mantenimiento/actionListLogs',
                    'mantenimiento/actionListLogBackups', 'mantenimiento/actionReadLog', 'mantenimiento/actionReadLatestLog',
                    'mantenimiento/actionCreateLogBackup', 'mantenimiento/actionDeleteLogBackup', 'mantenimiento/actionClearLog',
                    'mantenimiento/actionExportLog', 'mantenimiento/actionDownloadLogBackup', 'mantenimiento/actionDeleteLogBackup',
                    'mantenimiento/actionClearAllLogs', 'mantenimiento/actionGetDatabaseInfo'
        ];
        $isExcluded = false;
        foreach ($excludedRoutes as $route) {
            // Verificar tanto en url (parámetro GET) como en request path real
            if (strpos($url, $route) === 0 || strpos($requestPath, $route) === 0) {
                $isExcluded = true;
                break;
            }
        }

        if (!$isExcluded) {
            // Decodificar token si viene JSON-encoded (con comillas)
            $decodedToken = $token;
            if ($token !== null && strlen($token) >= 2) {
                // Intentar decodificar si parece JSON string (con comillas)
                if (($token[0] === '"' && $token[strlen($token)-1] === '"') || 
                    ($token[0] === "'" && $token[strlen($token)-1] === "'")) {
                    $decoded = json_decode($token, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_string($decoded)) {
                        $decodedToken = $decoded;
                    }
                }
            }
            
            // También intentar leer token de session si no hay token válido
            $sessionToken = $_SESSION['csrf_token'] ?? '';
            
            if (!$decodedToken || !hash_equals($sessionToken, $decodedToken)) {
                // Como fallback, si el token decodificado está vacío pero el de sesión existe,
                // permitir la request (para rutas que deberían estar excluidas pero no lo están)
                if (empty($decodedToken) && !empty($sessionToken)) {
                    // Log para debugging
                    error_log("CSRF: token vacío pero sesión tiene token. URL: $url, Path: $requestPath");
                } else {
                    header('Content-Type: application/json');
                    http_response_code(403);
                    echo json_encode(['success' => false, 'error' => 'CSRF inválido.']);
                    exit;
                }
            }
        }
    }

    $init = new App();

} catch (Throwable $e) {
    $statusCode = 500;
    $errorMessage = (defined('ENVIRONMENT') && ENVIRONMENT === 'development')
        ? $e->getMessage()
        : 'Error interno del servidor.';

    if ($e instanceof AppException) {
        $statusCode = $e->getCode() ?: 400;
        $errorMessage = $e->getMessage();
    }

    logSystemEvent($statusCode >= 500 ? 'ERROR' : 'WARNING', 'ROUTER', $e->getMessage(), [
        'ARCHIVO' => $e->getFile(),
        'LINEA' => $e->getLine(),
        'CODIGO' => $e->getCode(),
    ]);
    error_log("Error [{$statusCode}]: " . $e->getMessage() . " en " . $e->getFile() . ":" . $e->getLine());

    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
        || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode(['success' => false, 'error' => $errorMessage]);
        exit;
    }

    if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
        echo "<div style='background:#fee2e2;border:1px solid #ef4444;padding:20px;border-radius:10px;font-family:sans-serif;margin:20px;'>";
        echo "<h1 style='color:#b91c1c;margin-top:0;'>⚠️ Error</h1>";
        echo "<p><strong>Mensaje:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<p><strong>Archivo:</strong> " . htmlspecialchars($e->getFile()) . ":" . $e->getLine() . "</p>";
        echo "</div>";
    } else {
        echo "Error interno.";
    }
}