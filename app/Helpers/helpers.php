<?php

/**
 * HELPERS GLOBALES DEL SISTEMA
 * 
 * v2.1 (2026-10-09):
 *   • FIX P1-07: renderView() cachea la configuración de empresa (query
 *     solo se ejecuta 1 vez por request, no en cada render).
 *   • FIX P1-08: logAction() envuelto en try/catch — si falla la auditoría,
 *     NO rompe la acción principal del usuario.
 * 
 * v2.2 (2026-11-30):
 *   • FIX SETUP LAYOUT: renderView() ahora excluye las vistas de 'setup/'
 *     del layout del dashboard. Antes el wizard de instalación cargaba
 *     el header/sidebar del sistema, provocando warnings de variables
 *     de sesión inexistentes y un diseño roto.
 */

/**
 * Encripta una cadena de texto usando AES-256-CBC
 */
function encryption($string) {
    if (empty($string)) return '';
    
    $key = hash('sha256', SECRET_KEY);
    $iv = substr(hash('sha256', SECRET_IV), 0, 16);
    $output = openssl_encrypt($string, METHOD, $key, 0, $iv);
    return $output ? base64_encode($output) : '';
}

/**
 * Desencripta una cadena previamente encriptada
 */
function decryption($string) {
    if (empty($string)) return '';
    
    $key = hash('sha256', SECRET_KEY);
    $iv = substr(hash('sha256', SECRET_IV), 0, 16);
    $output = openssl_decrypt(base64_decode($string), METHOD, $key, 0, $iv);
    return $output ?: '';
}

/**
 * Redirecciona a una página específica dentro del sistema
 */
function redirect($page) {
    header('location: ' . URLROOT . '/' . $page);
    exit();
}

/**
 * Sanitiza cadenas de texto para evitar ataques XSS al imprimir en HTML
 * @param string $html String a sanear.
 * @return string String saneado.
 */
function s(?string $html): string {
    return htmlspecialchars($html ?? '');
}

/**
 * Genera un token CSRF único para la sesión del usuario
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Función centralizada para renderizar vistas con layout (header/footer) opcional.
 * 
 * FIX P1-07: La configuración de empresa se cachea en una variable static
 * para evitar ejecutar la query en cada llamada dentro del mismo request.
 * En la práctica, esto ahorra 1 query por cada `renderView()` invocado.
 * 
 * FIX SETUP LAYOUT: Se agregó la exclusión de 'setup/' para que el wizard
 * de instalación no cargue el header/sidebar del dashboard.
 */
function renderView($view, $data = []) {
    static $companyCache = null;
    
    $viewPath = APPROOT . '/Views/' . $view . '.php';
    
    if (file_exists($viewPath)) {
        extract($data);

        // Determinar si usar el layout del dashboard.
        // Las vistas de login, errores, públicas y el wizard de setup NO deben cargar header/footer.
        $useLayout = (
            strpos($view, 'auth/') === false && 
            strpos($view, 'errores/') === false && 
            strpos($view, 'public/') === false &&
            strpos($view, 'setup/') === false // <-- FIX: Excluir setup
        );

        // Cargar configuración de empresa solo la primera vez por request
        // y SOLO si se va a usar el layout (el setup no necesita esta query)
        if ($useLayout && $companyCache === null) {
            try {
                $db = Database::getInstance();
                $db->query("SELECT * FROM table_company_settings WHERE id = 1");
                $result = $db->single();
                $companyCache = $result ?: (object) [
                    'name' => 'TALLER PRO',
                    'nit' => null,
                    'iva' => 19.00,
                    'logo' => null,
                    'direccion' => null,
                    'telefono' => null
                ];
            } catch (Throwable $e) {
                $companyCache = (object) [
                    'name' => 'TALLER PRO',
                    'nit' => null,
                    'iva' => 19.00,
                    'logo' => null,
                    'direccion' => null,
                    'telefono' => null
                ];
            }
        }
        $company = $companyCache;

        if ($useLayout && file_exists(APPROOT . '/Views/inc/header.php')) {
            require_once APPROOT . '/Views/inc/header.php';
        }

        require_once $viewPath;

        if ($useLayout && file_exists(APPROOT . '/Views/inc/footer.php')) {
            require_once APPROOT . '/Views/inc/footer.php';
        }
    } else {
        throw new AppException("Error: La vista '{$view}' no existe.", 404);
    }
}

/**
 * Detecta el origen de la petición: 'WEB' o 'APP'.
 * Estrategia:
 *  1. Header personalizado X-Client-Type (enviado por la app).
 *  2. User-Agent con patrones típicos de apps móviles (okhttp, Dalvik, Android, etc.).
 *  3. Content-Type application/json como indicio de app.
 *  4. Por defecto: 'WEB'.
 * @return string 'WEB' | 'APP'
 */
function detectarTipoCliente() {
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);

    // 1. Header personalizado
    if (isset($headers['x-client-type'])) {
        $tipo = strtoupper(trim($headers['x-client-type']));
        if (in_array($tipo, ['WEB', 'APP'], true)) {
            return $tipo;
        }
    }

    // 2. User-Agent heurístico
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $appPatterns = ['okhttp', 'Dalvik', 'Android', 'UnityPlayer', 'FBAN', 'MobileApp', 'Dart', 'Flutter'];
    foreach ($appPatterns as $pattern) {
        if (stripos($ua, $pattern) !== false) {
            return 'APP';
        }
    }

    // 3. Content-Type JSON como indicio de app
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        // Si además no hay cookies de sesión típicas de navegador, asumimos APP
        if (empty($_COOKIE) && stripos($ua, 'Mozilla') === false) {
            return 'APP';
        }
    }

    // 4. Por defecto: WEB
    return 'WEB';
}

/**
 * Registra una acción en la bitácora de auditoría.
 * 
 * FIX P1-08: Envuelto en try/catch. Si falla el registro de auditoría,
 * se registra el error en el log del servidor pero NO interrumpe el
 * flujo principal de la aplicación.
 * 
 * @param string $modulo Nombre del módulo (AUTH, PERSONAL, INVENTARIO, etc.)
 * @param string $accion Acción realizada (LOGIN, CREATE, UPDATE, DELETE)
 * @param string $descripcion Detalle textual de lo que se hizo
 * @return bool  true si se registró, false si falló
 */
function logAction($modulo, $accion, $descripcion = '') {
    try {
        $db = Database::getInstance();
        $db->query("INSERT INTO table_audit_logs (usuario_id, modulo, accion, descripcion, ip_address, fecha) 
                    VALUES (:uid, :mod, :acc, :des, :ip, NOW())");
        $db->bind(':uid', $_SESSION['user_id'] ?? null);
        $db->bind(':mod', mb_strtoupper($modulo, 'UTF-8'));
        $db->bind(':acc', mb_strtoupper($accion, 'UTF-8'));
        $db->bind(':des', $descripcion);
        $db->bind(':ip', $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return $db->execute();
    } catch (Throwable $e) {
        error_log("logAction falló: " . $e->getMessage());
        return false;
    }
}