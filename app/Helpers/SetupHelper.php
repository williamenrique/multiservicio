<?php
class SetupHelper {

    public static function getEnvPath(): string {
        return dirname(APPROOT) . '/.env';
    }

    public static function hayConfigValida(): bool {
        if (file_exists(self::getEnvPath())) {
            $env = self::leerEnv();
            if (!empty($env['DB_HOST']) && !empty($env['DB_NAME']) && !empty($env['DB_USER'])) {
                return true;
            }
        }
        return false;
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
        if (!self::dbExisteYEsAccesible()) return false;

        try {
            $creds = self::obtenerCredenciales();
            $dsn = "mysql:host={$creds['host']};port={$creds['port']};dbname={$creds['name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $creds['user'], $creds['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $stmt = $pdo->query("SELECT COUNT(*) FROM table_usuarios LIMIT 1");
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function obtenerCredenciales(): array {
        if (file_exists(self::getEnvPath())) {
            $env = self::leerEnv();
            $name = trim((string)($env['DB_NAME'] ?? ''));
            if ($name !== '') {
                return [
                    'host' => !empty($env['DB_HOST']) ? $env['DB_HOST'] : '127.0.0.1',
                    'port' => !empty($env['DB_PORT']) ? $env['DB_PORT'] : '3306',
                    'name' => $name,
                    'user' => !empty($env['DB_USER']) ? $env['DB_USER'] : 'root',
                    'pass' => $env['DB_PASS'] ?? '',
                ];
            }
        }

        return [];
    }

    private static function leerEnv(): array {
        return EnvFile::read(self::getEnvPath());
    }
}