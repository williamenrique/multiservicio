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
                    'name' => SITENAME,
                    'nit' => null,
                    'iva' => 19.00,
                    'logo' => null,
                    'direccion' => null,
                    'telefono' => null
                ];
            } catch (Throwable $e) {
                $companyCache = (object) [
                    'name' => SITENAME,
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

function logSystemEvent($level, $context, $message, array $details = []) {
    try {
        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir) && !@mkdir($logDir, 0777, true) && !is_dir($logDir)) {
            throw new RuntimeException('No se pudo crear el directorio de logs.');
        }

        $singleLine = static function ($value) {
            return trim(str_replace(["\r", "\n"], ' ', (string)$value));
        };
        $level = strtoupper($singleLine($level));
        if (!in_array($level, ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'EXCEPTION', 'CRITICAL'], true)) {
            $level = 'INFO';
        }

        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $uri = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($uri) || $uri === '') {
            $uri = '/' . trim((string)($_GET['url'] ?? ''), '/');
        }

        $fields = [
            'Usuario' => $_SESSION['user_nick'] ?? '-',
            'IP' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'URI' => $uri,
            'Mensaje' => $message,
            'REQUEST_URI' => $uri,
            'SCRIPT_NAME' => $_SERVER['SCRIPT_NAME'] ?? '/index.php',
            'URLROOT' => defined('URLROOT') ? URLROOT : '',
            'METHOD' => $_SERVER['REQUEST_METHOD'] ?? '',
        ];
        foreach ($details as $key => $value) {
            $key = preg_replace('/[^A-Z0-9_]/', '_', strtoupper((string)$key));
            if ($key !== '' && !array_key_exists($key, $fields)) {
                $fields[$key] = $value;
            }
        }

        $lines = [
            '============================================================',
            sprintf(
                '[%s] [%s] [%s]',
                date('Y-m-d H:i:s'),
                $level,
                $singleLine(mb_strtoupper($context, 'UTF-8'))
            ),
        ];

        if (array_key_exists('Usuario', $fields) && array_key_exists('IP', $fields)) {
            $lines[] = 'Usuario: ' . $singleLine($fields['Usuario']) . ' | IP: ' . $singleLine($fields['IP']);
            unset($fields['Usuario'], $fields['IP']);
        }
        foreach ($fields as $key => $value) {
            $lines[] = $singleLine($key) . ': ' . $singleLine($value);
        }
        $lines[] = '------------------------------------------------------------';

        $logFile = $logDir . 'audit_' . date('Y-m-d') . '.log';
        if (@file_put_contents($logFile, implode("\n", $lines) . "\n", FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('No se pudo escribir el archivo de log.');
        }
    } catch (Throwable $e) {
        error_log('logSystemEvent falló: ' . $e->getMessage());
    }
}

function registerSystemErrorHandler($context = 'PHP') {
    set_error_handler(static function ($severity, $message, $file, $line) use ($context) {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        if (in_array($severity, [E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
            return false;
        }

        $warningLevels = [
            E_WARNING,
            E_USER_WARNING,
            E_NOTICE,
            E_USER_NOTICE,
            E_DEPRECATED,
            E_USER_DEPRECATED,
            E_STRICT,
            E_CORE_WARNING,
            E_COMPILE_WARNING,
        ];
        $level = in_array($severity, $warningLevels, true) ? 'WARNING' : 'ERROR';
        logSystemEvent($level, $context, $message, [
            'ARCHIVO' => $file,
            'LINEA' => $line,
        ]);

        // Return true to suppress PHP's default error handler output
        // This prevents warnings/notices from corrupting JSON responses
        return true;
    });
}

function registerSystemFatalErrorHandler($context = 'PHP') {
    register_shutdown_function(static function () use ($context) {
        $lastError = error_get_last();
        $fatalLevels = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
        if ($lastError && in_array($lastError['type'], $fatalLevels, true)) {
            logSystemEvent('ERROR', $context, $lastError['message'], [
                'ARCHIVO' => $lastError['file'],
                'LINEA' => $lastError['line'],
            ]);
        }
    });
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
        logSystemEvent('ERROR', 'AUDITORIA', 'No se pudo registrar la acción de auditoría.', [
            'MODULO' => $modulo,
            'ACCION' => $accion,
            'ERROR' => $e->getMessage(),
        ]);
    }

    $module = mb_strtoupper($modulo, 'UTF-8');
    $action = mb_strtoupper($accion, 'UTF-8');
    $description = trim(str_replace(["\r", "\n"], ' ', (string)$descripcion));
    logSystemEvent('INFO', $module, $action . ($description !== '' ? ': ' . $description : ''));
}
