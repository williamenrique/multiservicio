<?php
/**
 * CONFIGURACIÓN GLOBAL DEL SISTEMA
 * Lee las constantes de ejecución desde .env; SITENAME se sincroniza con el
 * nombre de table_company_settings y el correo también se refleja en su tabla.
 */

// ============================================================================
// 1. LOCALIZAR Y LEER EL .env
// ============================================================================
// __FILE__ = C:\xampp\htdocs\multiservicio\app\Config\config.php
// dirname(__FILE__) = C:\xampp\htdocs\multiservicio\app\Config
// dirname(dirname(__FILE__)) = C:\xampp\htdocs\multiservicio\app
// dirname(dirname(dirname(__FILE__))) = C:\xampp\htdocs\multiservicio

$__envPath = dirname(dirname(dirname(__FILE__))) . '/.env';
require_once __DIR__ . '/../Core/EnvFile.php';
$__env = EnvFile::read($__envPath);

$__get = function($key, $default = '') use ($__env) {
    return isset($__env[$key]) && $__env[$key] !== '' ? $__env[$key] : $default;
};

// ============================================================================
// 2. DEFINIR CONSTANTES
// ============================================================================
if (!defined('DB_HOST')) define('DB_HOST', $__get('DB_HOST'));
if (!defined('DB_PORT')) define('DB_PORT', $__get('DB_PORT'));
if (!defined('DB_USER')) define('DB_USER', $__get('DB_USER'));
if (!defined('DB_PASS')) define('DB_PASS', $__get('DB_PASS'));
if (!defined('DB_NAME')) define('DB_NAME', $__get('DB_NAME'));

// Seguridad
if (!defined('METHOD')) define('METHOD', 'AES-256-CBC');
if (!defined('SECRET_KEY')) define('SECRET_KEY', $__get('SECRET_KEY', '$multi$erc10'));
if (!defined('SECRET_IV')) define('SECRET_IV', $__get('SECRET_IV', '20242025'));

// Rutas
if (!defined('APPROOT')) define('APPROOT', dirname(dirname(__FILE__)));
if (!defined('UPLOADS_DIR')) define('UPLOADS_DIR', dirname(APPROOT) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads');

if (!defined('URLROOT')) {
    $__urlroot = $__get('URLROOT');
    if ($__urlroot !== '') {
        define('URLROOT', rtrim($__urlroot, '/'));
    } else {
        $protocol = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $root = ($scriptName === '/') ? '' : $scriptName;
        $root = preg_replace('#/(?:assets|public_html)$#i', '', $root) ?? $root;
        define('URLROOT', $protocol . "://" . $host . $root);
    }
}

if (!defined('JSON_DIR')) define('JSON_DIR', APPROOT . '/../assets/json/');
if (!defined('SITENAME')) define('SITENAME', $__get('SITENAME'));
if (!defined('APPVERSION')) define('APPVERSION', '1.0.0');
if (!defined('ENVIRONMENT')) define('ENVIRONMENT', $__get('ENVIRONMENT', 'development'));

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
if (!defined('TIMEZONE')) define('TIMEZONE', $__get('TIMEZONE', 'America/Caracas'));
date_default_timezone_set(TIMEZONE);

// Email
if (!defined('MAIL_HOST')) define('MAIL_HOST', $__get('MAIL_HOST'));
if (!defined('MAIL_PORT')) define('MAIL_PORT', $__get('MAIL_PORT'));
if (!defined('MAIL_USERNAME')) define('MAIL_USERNAME', $__get('MAIL_USERNAME'));
if (!defined('MAIL_PASSWORD')) define('MAIL_PASSWORD', $__get('MAIL_PASSWORD'));
if (!defined('MAIL_ENCRYPTION')) define('MAIL_ENCRYPTION', $__get('MAIL_ENCRYPTION'));
if (!defined('MAIL_FROM_ADDRESS')) define('MAIL_FROM_ADDRESS', $__get('MAIL_FROM_ADDRESS'));
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', $__get('MAIL_FROM_NAME'));
if (!defined('MAIL_ADMIN')) define('MAIL_ADMIN', $__get('MAIL_ADMIN'));

// WhatsApp
if (!defined('WHATSAPP_API_URL')) define('WHATSAPP_API_URL', $__get('WHATSAPP_API_URL', 'http://localhost:3000/enviar-pedido'));
if (!defined('WHATSAPP_TIMEOUT')) define('WHATSAPP_TIMEOUT', (int)$__get('WHATSAPP_TIMEOUT', 10));
if (!defined('WHATSAPP_ADMIN_PHONE')) define('WHATSAPP_ADMIN_PHONE', $__get('WHATSAPP_ADMIN_PHONE'));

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
// Alias defensivo: compatibilidad con código legado que use APP_ROOT
if (!defined('APP_ROOT')) {
    define('APP_ROOT', APPROOT);
}