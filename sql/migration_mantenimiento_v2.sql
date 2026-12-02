-- Migración opcional para historial persistente de métricas en BD y plantillas de mensajes
CREATE TABLE IF NOT EXISTS `table_mantenimiento_metricas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ram_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `disk_used_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `db_latency_ms` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `registrado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_registrado_en` (`registrado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `table_mantenimiento_plantillas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo` ENUM('mantenimiento', 'suspendido') NOT NULL,
    `titulo` VARCHAR(100) NOT NULL,
    `mensaje` TEXT NOT NULL,
    `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `table_mantenimiento_plantillas` (`id`, `tipo`, `titulo`, `mensaje`) VALUES
(1, 'mantenimiento', 'Mantenimiento programado', 'Estamos realizando tareas de mantenimiento programado y optimización del sistema. Volveremos en breve.'),
(2, 'mantenimiento', 'Actualización de módulos', 'Actualizando módulos y catálogos. Por favor aguarde unos minutos antes de reintentar.'),
(3, 'suspendido', 'Vencimiento de cuota', 'El servicio se encuentra temporalmente suspendido por vencimiento de cuota. Comuníquese con administración para regularizar.');