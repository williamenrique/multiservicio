<?php
/**
 * Guardián de Mantenimiento y Suspensión por Pago
 * Permite el panel de mantenimiento y las rutas necesarias para salir o autenticarse desde ese panel.
 */
class MaintenanceGuard {

    /**
     * Evalúa si la petición actual debe bloquearse por mantenimiento o suspensión.
     * Retorna el estado público del bloqueo cuando aplica, o null si permite el acceso.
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

        if ($route === 'auth/login' && strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            return null;
        }

        $whitelistPrefixes = [
            'mantenimiento',
            'logout',
            'setup'
        ];

        foreach ($whitelistPrefixes as $prefix) {
            if ($route === $prefix || strpos($route, $prefix . '/') === 0) {
                return null;
            }
        }

        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->query("SELECT * FROM table_config_sistema WHERE id = 1 LIMIT 1");
            $config = $stmt ? $stmt->fetch(PDO::FETCH_OBJ) : null;
        } catch (\Throwable $e) {
            return null;
        }

        if (!$config) {
            return null;
        }

        self::synchronizeExpiredSchedules($pdo, $config);
        $maintenanceResult = self::resolveStatus((array)$config);

        if ($maintenanceResult === null) {
            return null;
        }

        $sessionHash = $config->hash_sesion_excluida_mantenimiento ?? null;
        $currentSessionId = session_id();
        if (
            empty($maintenanceResult['suspendido'])
            && is_string($sessionHash)
            && preg_match('/\A[a-f0-9]{64}\z/', $sessionHash)
            && $currentSessionId !== ''
            && hash_equals($sessionHash, hash('sha256', $currentSessionId))
        ) {
            return null;
        }

        return $maintenanceResult;
    }

    public static function synchronizeExpiredSchedules(PDO $pdo, ?object $config): void {
        if (!$config) {
            return;
        }

        $now = new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()));
        $schedules = [
            [
                'mode' => 'modo_mantenimiento',
                'start' => 'inicio_mantenimiento',
                'end' => 'fin_mantenimiento',
                'clear_exclusions' => true,
            ],
            [
                'mode' => 'modo_suspendido_pago',
                'start' => 'inicio_suspendido_pago',
                'end' => 'fin_suspendido_pago',
                'clear_exclusions' => false,
            ],
        ];

        foreach ($schedules as $schedule) {
            $startField = $schedule['start'];
            $endField = $schedule['end'];
            if (
                !property_exists($config, $startField)
                || !property_exists($config, $endField)
                || (int)($config->{$schedule['mode']} ?? 0) !== 1
                || empty($config->{$endField})
            ) {
                continue;
            }

            $end = self::parseDateTime($config->{$endField});
            if (!$end || $end > $now) {
                continue;
            }

            $clearExclusions = '';
            if ($schedule['clear_exclusions']) {
                $clearExclusions = ', ip_excluida_mantenimiento = NULL, usuario_excluido_mantenimiento = NULL';
                if (property_exists($config, 'hash_sesion_excluida_mantenimiento')) {
                    $clearExclusions .= ', hash_sesion_excluida_mantenimiento = NULL';
                }
            }
            $stmt = $pdo->prepare(
                "UPDATE table_config_sistema
                 SET {$schedule['mode']} = 0, {$schedule['start']} = NULL, {$schedule['end']} = NULL{$clearExclusions}
                 WHERE id = 1 AND {$schedule['mode']} = 1 AND {$schedule['end']} <= :now"
            );
            $stmt->execute([':now' => $now->format('Y-m-d H:i:s')]);

            if ($stmt->rowCount() > 0) {
                $config->{$schedule['mode']} = 0;
                $config->{$schedule['start']} = null;
                $config->{$schedule['end']} = null;
                if ($schedule['clear_exclusions']) {
                    $config->ip_excluida_mantenimiento = null;
                    $config->usuario_excluido_mantenimiento = null;
                    if (property_exists($config, 'hash_sesion_excluida_mantenimiento')) {
                        $config->hash_sesion_excluida_mantenimiento = null;
                    }
                }
            }
        }
    }

    public static function resolveStatus(array $config): ?array {
        $now = new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()));
        $suspended = self::isModeActive(
            (int)($config['modo_suspendido_pago'] ?? 0),
            $config['inicio_suspendido_pago'] ?? null,
            $config['fin_suspendido_pago'] ?? null,
            $now
        );
        $maintenance = self::isModeActive(
            (int)($config['modo_mantenimiento'] ?? 0),
            $config['inicio_mantenimiento'] ?? null,
            $config['fin_mantenimiento'] ?? null,
            $now
        );

        if (!$suspended && !$maintenance) {
            return null;
        }

        $endValue = $suspended
            ? ($config['fin_suspendido_pago'] ?? null)
            : ($config['fin_mantenimiento'] ?? null);
        $end = self::parseDateTime($endValue);

        return [
            'bloqueado' => true,
            'tipo' => $suspended ? 'suspendido' : 'mantenimiento',
            'titulo' => $suspended ? 'Servicio Suspendido' : 'Mantenimiento Programado',
            'mensaje' => $suspended
                ? ($config['mensaje_suspendido'] ?? 'El servicio ha sido suspendido por falta de pago.')
                : ($config['mensaje_mantenimiento'] ?? 'El sistema está en mantenimiento. Por favor intente más tarde.'),
            'suspendido' => $suspended,
            'disponible_en' => $end ? $end->format(DateTimeInterface::ATOM) : null,
        ];
    }

    private static function isModeActive(int $mode, $startValue, $endValue, DateTimeImmutable $now): bool {
        if ($mode !== 1) {
            return false;
        }
        if (empty($startValue) && empty($endValue)) {
            return true;
        }
        if (empty($startValue)) {
            $end = self::parseDateTime($endValue);
            return $end === null || $now < $end;
        }
        if (empty($endValue)) {
            return true;
        }

        $start = self::parseDateTime($startValue);
        $end = self::parseDateTime($endValue);
        if (!$start || !$end || $start >= $end) {
            return true;
        }

        return $now >= $start && $now < $end;
    }

    private static function parseDateTime($value): ?DateTimeImmutable {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $timezone = new DateTimeZone(date_default_timezone_get());
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', trim($value), $timezone);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            !$date
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d H:i:s') !== trim($value)
        ) {
            return null;
        }

        return $date;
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
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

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
                    'suspendido' => $suspendido,
                    'tipo' => $maintenanceResult['tipo'] ?? ($suspendido ? 'suspendido' : 'mantenimiento'),
                    'disponible_en' => $maintenanceResult['disponible_en'] ?? null,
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