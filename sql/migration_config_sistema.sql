-- Migración: Agregar tabla table_config_sistema para modo mantenimiento/suspendido
-- Ejecutar en BD existente: mysql -u root -p multiservicio_3.0 < sql/migration_config_sistema.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- CONFIGURACIÓN DEL SISTEMA - Mantenimiento / Suspendido por pago
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_config_sistema` (
  `id` int(11) NOT NULL DEFAULT 1,
  `modo_mantenimiento` tinyint(1) NOT NULL DEFAULT 0,
  `mensaje_mantenimiento` text DEFAULT NULL,
  `inicio_mantenimiento` datetime DEFAULT NULL,
  `fin_mantenimiento` datetime DEFAULT NULL,
  `modo_suspendido_pago` tinyint(1) NOT NULL DEFAULT 0,
  `mensaje_suspendido` text DEFAULT NULL,
  `inicio_suspendido_pago` datetime DEFAULT NULL,
  `fin_suspendido_pago` datetime DEFAULT NULL,
  `ip_excluida_mantenimiento` varchar(45) DEFAULT NULL,
  `usuario_excluido_mantenimiento` int(11) DEFAULT NULL,
  `hash_sesion_excluida_mantenimiento` char(64) DEFAULT NULL,
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `table_config_sistema` (`id`, `modo_mantenimiento`, `mensaje_mantenimiento`, `modo_suspendido_pago`, `mensaje_suspendido`) VALUES
(1, 0, 'El sistema está en mantenimiento. Por favor intente más tarde.', 0, 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.');

SET FOREIGN_KEY_CHECKS = 1;