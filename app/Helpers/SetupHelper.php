<?php
class SetupHelper {

    public static function getEnvPath(): string {
        return dirname(APPROOT) . '/.env';
    }

    public static function getLegacyConfigPath(): string {
        return APPROOT . '/Config/config.local.php';
    }

    public static function hayConfigValida(): bool {
        if (file_exists(self::getEnvPath())) {
            $env = self::leerEnv();
            if (!empty($env['DB_HOST']) && !empty($env['DB_NAME']) && !empty($env['DB_USER'])) {
                return true;
            }
        }
        $legacy = self::getLegacyConfigPath();
        if (file_exists($legacy)) {
            $content = @file_get_contents($legacy);
            if ($content && preg_match("/define\(\s*'DB_NAME'\s*,\s*'([^']+)'\s*\)/", $content, $m)) {
                if (trim($m[1]) !== '') return true;
            }
        }
        return false;
    }

    public static function hayLockFile(): bool {
        return file_exists(APPROOT . '/Config/installed.lock');
    }

    public static function dbExisteYEsAccesible(): bool {
        $creds = self::obtenerCredenciales();
        if (!$creds) return false;

        try {
            $dsn = "mysql:host={$creds['host']};port={$creds['port']};dbname={$creds['name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $creds['user'], $creds['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 3,
            ]);

            $stmt = $pdo->query("SHOW TABLES LIKE 'table_usuarios'");
            return $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function isInstalled(): bool {
        if (self::hayLockFile()) return true;
        if (!self::dbExisteYEsAccesible()) return false;

        try {
            $creds = self::obtenerCredenciales();
            $dsn = "mysql:host={$creds['host']};port={$creds['port']};dbname={$creds['name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $creds['user'], $creds['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $stmt = $pdo->query("SELECT COUNT(*) FROM table_usuarios LIMIT 1");
            if ((int)$stmt->fetchColumn() > 0) {
                self::crearLock();
                return true;
            }
        } catch (Throwable $e) {
            return false;
        }
        return false;
    }

    public static function crearLock(): void {
        @file_put_contents(APPROOT . '/Config/installed.lock', date('Y-m-d H:i:s'));
    }

    public static function obtenerCredenciales(): array {
        if (file_exists(self::getEnvPath())) {
            $env = self::leerEnv();
            if (!empty($env['DB_NAME'])) {
                return [
                    'host' => $env['DB_HOST'] ?? '127.0.0.1',
                    'port' => $env['DB_PORT'] ?? '3306',
                    'name' => $env['DB_NAME'],
                    'user' => $env['DB_USER'] ?? 'root',
                    'pass' => $env['DB_PASS'] ?? '',
                ];
            }
        }

        $legacy = self::getLegacyConfigPath();
        if (file_exists($legacy)) {
            $content = @file_get_contents($legacy);
            $host = preg_match("/define\(\s*'DB_HOST'\s*,\s*'([^']*)'\s*\)/", $content, $h) ? $h[1] : '127.0.0.1';
            $name = preg_match("/define\(\s*'DB_NAME'\s*,\s*'([^']*)'\s*\)/", $content, $n) ? $n[1] : '';
            $user = preg_match("/define\(\s*'DB_USER'\s*,\s*'([^']*)'\s*\)/", $content, $u) ? $u[1] : 'root';
            $pass = preg_match("/define\(\s*'DB_PASS'\s*,\s*'([^']*)'\s*\)/", $content, $p) ? $p[1] : '';
            $port = preg_match("/define\(\s*'DB_PORT'\s*,\s*'([^']*)'\s*\)/", $content, $pt) ? $pt[1] : '3306';

            if ($name !== '') {
                return compact('host', 'port', 'name', 'user', 'pass');
            }
        }

        return [];
    }

    private static function leerEnv(): array {
        $path = self::getEnvPath();
        if (!file_exists($path)) return [];

        $env = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim($v);
        }
        return $env;
    }
}