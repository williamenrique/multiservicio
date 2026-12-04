<?php
namespace App\Services;

use PDOException;

final class WorkerHeartbeat {
    private const KEY = 'heartbeat_notificar_proveedores';
    private const STALE_AFTER_SECONDS = 129600;
    private const RUNNING_TIMEOUT_SECONDS = 900;

    public static function record(string $state): void {
        if (!in_array($state, ['running', 'ok', 'error'], true)) {
            throw new \InvalidArgumentException('Estado de latido no válido.');
        }

        $pdo = \Database::getInstance()->getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO table_system_flags (clave, valor, actualizado_en)
             VALUES (:key, :value, NOW())
             ON DUPLICATE KEY UPDATE valor = :updated_value, actualizado_en = NOW()"
        );
        $stmt->execute([
            ':key' => self::KEY,
            ':value' => $state,
            ':updated_value' => $state,
        ]);
    }

    public static function getStatus(): array {
        try {
            $pdo = \Database::getInstance()->getConnection();
            $stmt = $pdo->prepare(
                "SELECT valor, actualizado_en,
                        GREATEST(TIMESTAMPDIFF(SECOND, actualizado_en, NOW()), 0) AS age_seconds
                 FROM table_system_flags
                 WHERE clave = :key
                 LIMIT 1"
            );
            $stmt->execute([':key' => self::KEY]);
            $record = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('WorkerHeartbeat::getStatus falló: ' . $e->getMessage());
            return [
                'status' => 'error',
                'detail' => 'No se pudo consultar el latido de la tarea programada.',
                'last_run' => null,
            ];
        }

        if (!$record) {
            return [
                'status' => 'warning',
                'detail' => 'Sin ejecuciones CLI registradas. Configure la tarea diaria para empezar el monitoreo.',
                'last_run' => null,
            ];
        }

        $state = (string)($record['valor'] ?? '');
        $lastRun = (string)($record['actualizado_en'] ?? '');
        $age = max(0, (int)($record['age_seconds'] ?? 0));
        $elapsed = self::formatElapsed($age);

        if ($state === 'running') {
            $status = $age > self::RUNNING_TIMEOUT_SECONDS ? 'error' : 'warning';
            $detail = $age > self::RUNNING_TIMEOUT_SECONDS
                ? "La tarea parece detenida durante la ejecución. Inicio: {$lastRun}."
                : "Tarea en ejecución desde {$lastRun}.";
        } elseif ($state === 'ok' && $age <= self::STALE_AFTER_SECONDS) {
            $status = 'ok';
            $detail = "Última ejecución correcta: {$lastRun} (hace {$elapsed}).";
        } elseif ($state === 'ok') {
            $status = 'warning';
            $detail = "Sin señal reciente. Última ejecución correcta: {$lastRun} (hace {$elapsed}).";
        } elseif ($state === 'error') {
            $status = 'error';
            $detail = "La última ejecución finalizó con error: {$lastRun}. Revise el log de tareas.";
        } else {
            $status = 'error';
            $detail = 'El estado registrado para la tarea no es válido.';
        }

        return [
            'status' => $status,
            'detail' => $detail,
            'last_run' => $lastRun !== '' ? $lastRun : null,
        ];
    }

    private static function formatElapsed(int $seconds): string {
        if ($seconds < 60) {
            return "{$seconds} s";
        }
        if ($seconds < 3600) {
            return (string)floor($seconds / 60) . ' min';
        }
        if ($seconds < 86400) {
            return (string)floor($seconds / 3600) . ' h';
        }
        return (string)floor($seconds / 86400) . ' d';
    }
}
