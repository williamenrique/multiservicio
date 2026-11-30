<?php
/**
 * PUNTO DE ENTRADA ÚNICO (Front Controller)
 * v3.0 — Carga Dotenv, detecta Setup, valida CSRF, ejecuta router.
 */

// 1. Sesión y CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 2. Cabeceras de seguridad
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// 3. Autoload de Composer
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

// 4. Cargar .env si existe (sin die si no existe)
if (class_exists('Dotenv\Dotenv')) {
    $envPath = dirname(__DIR__);
    if (file_exists($envPath . '/.env')) {
        try {
            $dotenv = Dotenv\Dotenv::createMutable($envPath);
            $dotenv->load();
        } catch (Throwable $e) {
            error_log("Error cargando .env: " . $e->getMessage());
        }
    }
}

// 5. Cargar configuración
require_once __DIR__ . '/../app/Config/config.php';

// 6. Cargar Helpers
require_once __DIR__ . '/../app/Helpers/helpers.php';
require_once __DIR__ . '/../app/Helpers/SetupHelper.php';

// 7. Autoload de clases del sistema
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

// 8. Detección del modo Setup
$urlActual = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$esRutaSetup = (strpos($urlActual, 'setup') === 0);

$instalado = false;
try {
    $instalado = SetupHelper::isInstalled();
} catch (Throwable $e) {
    $instalado = false;
}

if (!$instalado && !$esRutaSetup) {
    header('Location: ' . URLROOT . '/setup');
    exit;
}

if ($instalado && $esRutaSetup) {
    header('Location: ' . URLROOT . '/auth');
    exit;
}

// 9. Validación CSRF + Router
try {
    if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE'])) {
        $token = $_POST['csrf_token'] ?? null;
        if (!$token) {
            $headers = array_change_key_case(getallheaders(), CASE_LOWER);
            if (isset($headers['x-csrf-token'])) {
                $token = $headers['x-csrf-token'];
            } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
            }
        }

        $url = $_GET['url'] ?? '';
        $excludedRoutes = [
            'setup', 'setup/probarConexionDb', 'setup/guardarConexionDb',
            'setup/instalar', 'setup/empresa', 'setup/guardarEmpresa',
            'setup/superusuario', 'setup/guardarSuperusuario',
            'auth/login', 'auth/solicitarRecuperacion',
            'catalogo/procesar-pedido', 'catalogo/agregar-carrito',
            'catalogo/actualizar-carrito', 'catalogo/eliminar-carrito',
            'catalogo/limpiar-carrito', 'catalogo/contar-carrito'
        ];
        $isExcluded = false;
        foreach ($excludedRoutes as $route) {
            if (strpos($url, $route) === 0) { $isExcluded = true; break; }
        }

        if (!$isExcluded && (!$token || $token !== ($_SESSION['csrf_token'] ?? ''))) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'CSRF inválido.']);
            exit;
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