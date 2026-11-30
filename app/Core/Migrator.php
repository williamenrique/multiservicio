<?php
class Migrator {
    private $sqlFile;

    public function __construct() {
        $this->sqlFile = APPROOT . '/Config/schema.sql';
    }

    public function ejecutarPendientes($db = null): array {
        $log = [];

        if (!file_exists($this->sqlFile)) {
            return [['ok' => false, 'message' => 'No se encontró schema.sql en: ' . $this->sqlFile]];
        }

        $creds = SetupHelper::obtenerCredenciales();
        if (empty($creds) || empty($creds['name'])) {
            return [['ok' => false, 'message' => 'No hay credenciales de BD válidas.']];
        }

        try {
            if ($db instanceof PDO) {
                $pdo = $db;
            } else {
                $dsn = "mysql:host={$creds['host']};port={$creds['port']};dbname={$creds['name']};charset=utf8mb4";
                $pdo = new PDO($dsn, $creds['user'], $creds['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 10,
                    PDO::ATTR_EMULATE_PREPARES => true,
                ]);
            }
        } catch (Throwable $e) {
            return [['ok' => false, 'message' => 'No se pudo conectar a la BD (' . $creds['name'] . '): ' . $e->getMessage()]];
        }

        $sql = file_get_contents($this->sqlFile);
        if ($sql === false || trim($sql) === '') {
            return [['ok' => false, 'message' => 'schema.sql está vacío.']];
        }

        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $sql = preg_replace('/^\s*#.*$/m', '', $sql);

        try {
            $pdo->exec($sql);
            return [['ok' => true, 'message' => 'Schema ejecutado correctamente.']];
        } catch (PDOException $e) {
            $log[] = ['ok' => false, 'message' => 'exec() falló: ' . $e->getMessage() . ' — Fallback...'];
        }

        $queries = $this->dividirSql($sql);
        $total = count($queries);
        $okCount = 0;
        $errCount = 0;

        foreach ($queries as $i => $q) {
            $q = trim($q);
            if ($q === '') continue;
            try {
                $pdo->exec($q);
                $okCount++;
                $log[] = ['ok' => true, 'message' => "Sentencia #" . ($i + 1) . "/{$total}: OK"];
            } catch (PDOException $e) {
                $errCount++;
                $log[] = [
                    'ok' => false,
                    'message' => "Sentencia #" . ($i + 1) . "/{$total} falló: " . $e->getMessage()
                                 . ' — Query: ' . substr($q, 0, 150) . '...'
                ];
            }
        }

        $log[] = ['ok' => $errCount === 0, 'message' => "Resumen: {$okCount} OK, {$errCount} errores de {$total}."];
        return $log;
    }

    private function dividirSql(string $sql): array {
        $queries = [];
        $current = '';
        $inString = false;
        $stringChar = '';
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $char = $sql[$i];
            if (!$inString && ($char === "'" || $char === '"')) {
                $inString = true; $stringChar = $char; $current .= $char; continue;
            }
            if ($inString && $char === $stringChar) {
                $prev = $i > 0 ? $sql[$i - 1] : '';
                if ($prev !== '\\') { $inString = false; $stringChar = ''; }
                $current .= $char; continue;
            }
            if (!$inString && $char === ';') { $queries[] = $current; $current = ''; continue; }
            $current .= $char;
        }
        if (trim($current) !== '') $queries[] = $current;
        return $queries;
    }
}