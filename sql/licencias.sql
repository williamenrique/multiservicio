CREATE TABLE `table_licencias` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `install_id` char(36) NOT NULL,
  `tipo` enum('TRIAL','ACTIVACION','RENOVACION') NOT NULL,
  `renewal_counter` int NOT NULL DEFAULT 0,
  `payload_json` longtext NOT NULL,
  `signature` text,
  `fecha_inicio` date NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `estado` enum('VIGENTE','VENCIDA','REEMPLAZADA') DEFAULT 'VIGENTE',
  `archivo_original` varchar(255),
  `subida_por` int,
  `creado_en` timestamp DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_estado` (`estado`),
  INDEX `idx_vencimiento` (`fecha_vencimiento`)
);