<?php
/**
 * Guardián de Mantenimiento y Suspensión por Pago
 * Permite siempre el acceso a /mantenimiento, /auth, /logout y /setup.
 */
class MaintenanceGuard {

    /**
     * Evalúa si la petición actual debe bloquearse por mantenimiento o suspensión.
     * Retorna array con ['titulo' => ..., 'mensaje' => ..., 'suspendido' => bool] si bloquea,
     * o null si permite el acceso.
     */
    public static function handle(): ?array {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $rawUrl = $_GET['url'] ?? '';
        if ($rawUrl === '' && isset($_SERVER['REQUEST_URI'])) {
            $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
            if ($scriptDir !== '/' && $scriptDir !== '\\' && strpos($path, $scriptDir) === 0) {
                $path = substr($path, strlen($scriptDir));
            }
            $rawUrl = $path;
        }

        $route = strtolower(trim($rawUrl, '/'));

        $whitelistPrefixes = [
            'mantenimiento',
            'auth',
            'logout',
            'setup'
        ];

        foreach ($whitelistPrefixes as $prefix) {
            if ($route === $prefix || strpos($route, $prefix . '/') === 0) {
                return null;
            }
        }

        try {
            $db = Database::getInstance();
            $db->query("SELECT * FROM table_config_sistema WHERE id = 1 LIMIT 1");
            $config = $db->single();
        } catch (\Throwable $e) {
            return null;
        }

        if (!$config) {
            return null;
        }

        $modoSuspendido = (int)($config->modo_suspendido_pago ?? 0) === 1;
        $modoMantenimiento = (int)($config->modo_mantenimiento ?? 0) === 1;

        if (!$modoSuspendido && !$modoMantenimiento) {
            return null;
        }

        if ($modoMantenimiento && !$modoSuspendido) {
            $currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            $currentRoleId = isset($_SESSION['user_role_id']) ? (int)$_SESSION['user_role_id'] : null;
            $currentIp = $_SERVER['REMOTE_ADDR'] ?? '';

            $excludedUserId = !empty($config->usuario_excluido_mantenimiento) ? (int)$config->usuario_excluido_mantenimiento : null;
            $excludedIp = !empty($config->ip_excluida_mantenimiento) ? trim($config->ip_excluida_mantenimiento) : null;

            $isBypassSession = !empty($_SESSION['maintenance_bypass']);
            $isAdmin = ($currentRoleId === 1);
            $isExcludedUser = ($currentUserId !== null && $excludedUserId !== null && $currentUserId === $excludedUserId);
            $isExcludedIp = ($excludedIp !== null && $excludedIp !== '' && $currentIp === $excludedIp);

            if ($isBypassSession || $isAdmin || $isExcludedUser || $isExcludedIp) {
                return null;
            }
        }

        return [
            'titulo' => $modoSuspendido ? 'Servicio Suspendido' : 'Mantenimiento Programado',
            'mensaje' => $modoSuspendido
                ? ($config->mensaje_suspendido ?? 'El servicio ha sido suspendido por falta de pago.')
                : ($config->mensaje_mantenimiento ?? 'El sistema está en mantenimiento. Por favor intente más tarde.'),
            'suspendido' => $modoSuspendido
        ];
    }

    /**
     * Renderiza la respuesta de bloqueo (JSON para AJAX o vista/HTML para navegador) y finaliza.
     */
    public static function renderBlockedPage(array $maintenanceResult): void {
        $titulo = $maintenanceResult['titulo'] ?? 'Mantenimiento Programado';
        $mensaje = $maintenanceResult['mensaje'] ?? 'El sistema está en mantenimiento. Por favor intente más tarde.';
        $suspendido = !empty($maintenanceResult['suspendido']);

        $isAjax = (
            (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
            (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
            (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
        );

        http_response_code(503);

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'maintenance' => true,
                'error' => $mensaje
            ]);
            exit;
        }

        if (defined('APPROOT')) {
            $vistaMantenimiento = APPROOT . '/Views/errors/mantenimiento.php';
            if (file_exists($vistaMantenimiento)) {
                $data = [
                    'titulo' => $titulo,
                    'mensaje' => $mensaje,
                    'suspendido' => $suspendido
                ];
                require $vistaMantenimiento;
                exit;
            }
        }

        echo "<!DOCTYPE html><html lang=\"es\"><head><meta charset=\"UTF-8\"><title>" . htmlspecialchars($titulo) . "</title></head><body><h1>" . htmlspecialchars($titulo) . "</h1><p>" . htmlspecialchars($mensaje) . "</p></body></html>";
        exit;
    }

    /**
     * Alias directo para verificar y bloquear en una sola llamada.
     */
    public static function check(): void {
        $result = self::handle();
        if ($result !== null) {
            self::renderBlockedPage($result);
        }
    }
}