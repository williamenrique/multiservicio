<?php

/**
 * HELPERS GLOBALES DEL SISTEMA
 *
 * v2.1 (2026-10-09):
 *   • FIX P1-07: renderView() cachea la configuración de empresa.
 *   • FIX P1-08: logAction() envuelto en try/catch.
 *
 * v2.2 (2026-11-30):
 *   • FIX SETUP LAYOUT: renderView() excluye las vistas de 'setup/'.
 *
 * v2.3 (2026-12-01):
 *   • FIX MANTENIMIENTO LAYOUT: renderView() excluye 'mantenimiento/' para
 *     renderizar un panel independiente sin sidebar ni navbar.
 */

function encryption($string) {
    if (empty($string)) return '';

    $key = hash('sha256', SECRET_KEY);
    $iv = substr(hash('sha256', SECRET_IV), 0, 16);
    $output = openssl_encrypt($string, METHOD, $key, 0, $iv);
    return $output ? base64_encode($output) : '';
}

function decryption($string) {
    if (empty($string)) return '';

    $key = hash('sha256', SECRET_KEY);
    $iv = substr(hash('sha256', SECRET_IV), 0, 16);
    $output = openssl_decrypt(base64_decode($string), METHOD, $key, 0, $iv);
    return $output ?: '';
}

function redirect($page) {
    header('location: ' . URLROOT . '/' . ltrim($page, '/'));
    exit();
}

function s(?string $html): string {
    return htmlspecialchars($html ?? '', ENT_QUOTES, 'UTF-8');
}

function mediaUrl(?string $path): string {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^(?:https?://|data:)#i', $path)) return $path;

    $relative = ltrim(str_replace('\\', '/', $path), '/');
    if (strpos($relative, 'uploads/') === 0) {
        return URL_UPLOADS . substr($relative, strlen('uploads/'));
    }
    return rtrim(URLROOT, '/') . '/' . $relative;
}

function uploadFilePath(string $path): ?string {
    $relative = ltrim(str_replace('\\', '/', trim($path)), '/');
    if (strpos($relative, 'assets/uploads/') === 0) {
        $relative = substr($relative, strlen('assets/uploads/'));
    } elseif (strpos($relative, 'uploads/') === 0) {
        $relative = substr($relative, strlen('uploads/'));
    } else {
        return null;
    }

    if ($relative === '' || preg_match('#(^|/)\.\.?(/|$)#', $relative)) return null;

    $base = realpath(UPLOADS_DIR);
    if ($base === false) return null;
    $file = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
    if ($file === false || !is_file($file)) return null;

    $basePrefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    return strncmp($file, $basePrefix, strlen($basePrefix)) === 0 ? $file : null;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function renderView($view, $data = []) {
    static $companyCache = null;

    $viewPath = APPROOT . '/Views/' . $view . '.php';

    if (file_exists($viewPath)) {
        extract($data);

        $useLayout = (
            strpos($view, 'auth/') === false &&
            strpos($view, 'errores/') === false &&
            strpos($view, 'public/') === false &&
            strpos($view, 'setup/') === false &&
            strpos($view, 'mantenimiento/') === false
        );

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

function detectarTipoCliente() {
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);

    if (isset($headers['x-client-type'])) {
        $tipo = strtoupper(trim($headers['x-client-type']));
        if (in_array($tipo, ['WEB', 'APP'], true)) {
            return $tipo;
        }
    }

    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $appPatterns = ['okhttp', 'Dalvik', 'Android', 'UnityPlayer', 'FBAN', 'MobileApp', 'Dart', 'Flutter'];
    foreach ($appPatterns as $pattern) {
        if (stripos($ua, $pattern) !== false) {
            return 'APP';
        }
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        if (empty($_COOKIE) && stripos($ua, 'Mozilla') === false) {
            return 'APP';
        }
    }

    return 'WEB';
}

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
        $db->execute();
    } catch (Throwable $e) {
        error_log("logAction falló: " . $e->getMessage());
    }
    
    // También escribir a archivo de log
    try {
        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile = $logDir . 'audit_' . date('Y-m-d') . '.log';
        $user = $_SESSION['user_nick'] ?? 'Sistema';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $line = sprintf("[%s] [%s] [%s] [%s] %s - IP: %s\n",
            date('Y-m-d H:i:s'),
            mb_strtoupper($modulo, 'UTF-8'),
            mb_strtoupper($accion, 'UTF-8'),
            $user,
            $descripcion,
            $ip
        );
        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) {
        // Silencioso - no romper el flujo principal
    }
}