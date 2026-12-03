<?php
/**
 * CONFIGURACIÓN GLOBAL DEL SISTEMA
 * Lee el .env directamente con parse_ini_file() — sin Dotenv, sin $_ENV.
 */

// ============================================================================
// 1. LOCALIZAR Y LEER EL .env
// ============================================================================
// __FILE__ = C:\xampp\htdocs\multiservicio\app\Config\config.php
// dirname(__FILE__) = C:\xampp\htdocs\multiservicio\app\Config
// dirname(dirname(__FILE__)) = C:\xampp\htdocs\multiservicio\app
// dirname(dirname(dirname(__FILE__))) = C:\xampp\htdocs\multiservicio

$__envPath = dirname(dirname(dirname(__FILE__))) . '/.env';
$__env = [];

if (file_exists($__envPath)) {
    $__parsed = @parse_ini_file($__envPath, false, INI_SCANNER_RAW);
    if (is_array($__parsed)) {
        $__env = $__parsed;
    }
}

$__get = function($key, $default = '') use ($__env) {
    return isset($__env[$key]) && $__env[$key] !== '' ? $__env[$key] : $default;
};

// ============================================================================
// 2. DIAGNÓSTICO: ?debug=env
// ============================================================================
if (isset($_GET['debug']) && $_GET['debug'] === 'env') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "=== .env path ===\n";
    echo $__envPath . "\n";
    echo "Existe: " . (file_exists($__envPath) ? 'SI' : 'NO') . "\n\n";
    echo "=== .env contenido parseado ===\n";
    echo "DB_HOST: " . $__get('DB_HOST', 'NO DEFINIDO') . "\n";
    echo "DB_NAME: " . $__get('DB_NAME', 'NO DEFINIDO') . "\n";
    echo "DB_USER: " . $__get('DB_USER', 'NO DEFINIDO') . "\n";
    echo "DB_PASS: " . ($__get('DB_PASS', '') === '' ? '(vacío)' : '***') . "\n";
    echo "\n=== Constantes finales ===\n";
    echo "DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NO DEFINIDO') . "\n";
    echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NO DEFINIDO') . "\n";
    exit;
}

// ============================================================================
// 3. DEFINIR CONSTANTES
// ============================================================================
if (!defined('DB_HOST')) define('DB_HOST', $__get('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost'));
if (!defined('DB_PORT')) define('DB_PORT', $__get('DB_PORT', $_ENV['DB_PORT'] ?? '3306'));
if (!defined('DB_USER')) define('DB_USER', $__get('DB_USER', $_ENV['DB_USER'] ?? 'root'));
if (!defined('DB_PASS')) define('DB_PASS', $__get('DB_PASS', $_ENV['DB_PASS'] ?? ''));
if (!defined('DB_NAME')) define('DB_NAME', $__get('DB_NAME', $_ENV['DB_NAME'] ?? 'multiservicio_3.0'));

// Seguridad
if (!defined('METHOD')) define('METHOD', 'AES-256-CBC');
if (!defined('SECRET_KEY')) define('SECRET_KEY', $__get('SECRET_KEY', $_ENV['SECRET_KEY'] ?? '$multi$erc10'));
if (!defined('SECRET_IV')) define('SECRET_IV', $__get('SECRET_IV', $_ENV['SECRET_IV'] ?? '20242025'));

// Rutas
if (!defined('APPROOT')) define('APPROOT', dirname(dirname(__FILE__)));

if (!defined('URLROOT')) {
    $__urlroot = $__get('URLROOT', $_ENV['URLROOT'] ?? '');
    if ($__urlroot !== '') {
        define('URLROOT', $__urlroot);
    } else {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $root = ($scriptName === '/') ? '' : $scriptName;
        // Remover /assets si está al final (nueva estructura producción)
        $root = rtrim($root, '/assets');
        $root = rtrim($root, '/public_html');
        define('URLROOT', $protocol . "://" . $host . $root);
    }
}

if (!defined('JSON_DIR')) define('JSON_DIR', APPROOT . '/../assets/json/');
if (!defined('SITENAME')) define('SITENAME', $__get('SITENAME', $_ENV['SITENAME'] ?? 'Taller Pro'));
if (!defined('APPVERSION')) define('APPVERSION', '1.0.0');
if (!defined('ENVIRONMENT')) define('ENVIRONMENT', $__get('ENVIRONMENT', $_ENV['ENVIRONMENT'] ?? 'development'));

// Assets (nueva estructura: assets/ en DocumentRoot)
if (!defined('URL_CSS')) define('URL_CSS', URLROOT . '/assets/css/');
if (!defined('URL_JS')) define('URL_JS', URLROOT . '/assets/js/');
if (!defined('URL_IMG')) define('URL_IMG', URLROOT . '/assets/img/');
if (!defined('URL_UPLOADS')) define('URL_UPLOADS', URLROOT . '/assets/uploads/');
if (!defined('URL_SOUND')) define('URL_SOUND', URLROOT . '/assets/sound/');

// Errores
if (ENVIRONMENT == 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Zona horaria
date_default_timezone_set($__get('TIMEZONE', $_ENV['TIMEZONE'] ?? 'America/Caracas'));

// Email
// SMTP values come from .env; the maintenance panel keeps this file synchronized.
$__mailEnv = [];
foreach (@file($__envPath, FILE_IGNORE_NEW_LINES) ?: [] as $__line) {
    if (!preg_match('/^\s*(MAIL_HOST|MAIL_PORT|MAIL_USERNAME|MAIL_PASSWORD|MAIL_ENCRYPTION|MAIL_FROM_ADDRESS|MAIL_FROM_NAME|MAIL_ADMIN)\s*=\s*(.*?)\s*$/', $__line, $__matches)) {
        continue;
    }

    $__key = $__matches[1];
    $__rawValue = $__matches[2];
    if (strlen($__rawValue) >= 2 && $__rawValue[0] === '"' && substr($__rawValue, -1) === '"') {
        $__mailEnv[$__key] = stripcslashes(substr($__rawValue, 1, -1));
    } elseif (strlen($__rawValue) >= 2 && $__rawValue[0] === "'" && substr($__rawValue, -1) === "'") {
        $__mailEnv[$__key] = substr($__rawValue, 1, -1);
    } else {
        $__mailEnv[$__key] = $__rawValue;
    }
}
$__mailGet = function($key, $default = '') use ($__mailEnv) {
    return isset($__mailEnv[$key]) && $__mailEnv[$key] !== '' ? $__mailEnv[$key] : $default;
};

if (!defined('MAIL_HOST')) define('MAIL_HOST', $__mailGet('MAIL_HOST', 'smtp.gmail.com'));
if (!defined('MAIL_PORT')) define('MAIL_PORT', $__mailGet('MAIL_PORT', '587'));
if (!defined('MAIL_USERNAME')) define('MAIL_USERNAME', $__mailGet('MAIL_USERNAME', ''));
if (!defined('MAIL_PASSWORD')) define('MAIL_PASSWORD', $__mailGet('MAIL_PASSWORD', ''));
if (!defined('MAIL_ENCRYPTION')) define('MAIL_ENCRYPTION', $__mailGet('MAIL_ENCRYPTION', 'tls'));
if (!defined('MAIL_FROM_ADDRESS')) define('MAIL_FROM_ADDRESS', $__mailGet('MAIL_FROM_ADDRESS', ''));
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', $__mailGet('MAIL_FROM_NAME', SITENAME));
if (!defined('MAIL_ADMIN')) define('MAIL_ADMIN', $__mailGet('MAIL_ADMIN', ''));

// WhatsApp
if (!defined('WHATSAPP_API_URL')) define('WHATSAPP_API_URL', $__get('WHATSAPP_API_URL', $_ENV['WHATSAPP_API_URL'] ?? 'http://localhost:3000/enviar-pedido'));
if (!defined('WHATSAPP_TIMEOUT')) define('WHATSAPP_TIMEOUT', (int)$__get('WHATSAPP_TIMEOUT', $_ENV['WHATSAPP_TIMEOUT'] ?? 10));
if (!defined('WHATSAPP_ADMIN_PHONE')) define('WHATSAPP_ADMIN_PHONE', $__get('WHATSAPP_ADMIN_PHONE', $_ENV['WHATSAPP_ADMIN_PHONE'] ?? ''));

// Normalización getallheaders
if (!function_exists('getallheaders')) {
    function getallheaders() {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$headerName] = $value;
            } elseif ($name == 'CONTENT_TYPE') {
                $headers['Content-Type'] = $value;
            } elseif ($name == 'CONTENT_LENGTH') {
                $headers['Content-Length'] = $value;
            }
        }
        return $headers;
    }
}