-- ============================================================================
-- MULTISERVICIO -- SCHEMA COMPLETO v4.3 (2026-12-29) CORREGIDO Y OPTIMIZADO
-- Incluye IVA por item unificado (aplica_iva), iva_monto en ordenes y facturas,
-- cotizaciones adicionales con IVA por item, indices de rendimiento
-- Fixes: elimina columna legacy aplicar_iva, corrige migracion, anade constraints
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- 1. ROLES Y SEGURIDAD
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `table_roles` (`id`, `nombre_rol`, `descripcion`) VALUES
(1, 'ADMINISTRADOR', 'Acceso total al sistema'),
(2, 'MECANICO', 'Acceso a taller y ordenes de servicio'),
(3, 'CAJERO', 'Acceso a facturacion y ventas');

CREATE TABLE IF NOT EXISTS `table_company_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `name` varchar(100) NOT NULL,
  `nit` varchar(50) DEFAULT NULL,
  `iva` decimal(5,2) DEFAULT 19.00,
  `direccion` text DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `dias_garantia_devolucion` int(11) DEFAULT 5,
  `dias_garantia_servicio` int(11) NOT NULL DEFAULT 15,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_staff` (
  `id` varchar(50) NOT NULL,
  `cedula` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `cargo` varchar(50) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT 'img/default.png',
  `foto_frente` varchar(255) DEFAULT 'img/default.png',
  `estado` enum('ACTIVO','INACTIVO') DEFAULT 'ACTIVO',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `cedula` (`cedula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `staff_id` varchar(50) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role_id` int(11) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') DEFAULT 'ACTIVO',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `staff_id` (`staff_id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `table_usuarios_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `table_staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_usuarios_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `table_roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_usuario_sessions` (
  `usuario_id` int(11) NOT NULL,
  `tipo` enum('WEB','APP') NOT NULL DEFAULT 'APP',
  `session_id` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `usuario_agent` text DEFAULT NULL,
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`usuario_id`,`tipo`),
  UNIQUE KEY `uk_usuario_tipo` (`usuario_id`,`tipo`),
  KEY `idx_sessions_tipo` (`tipo`),
  CONSTRAINT `table_usuario_sessions_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_recuperaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `tipo` varchar(50) DEFAULT 'RECUPERACION',
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `table_recuperaciones_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `modulo` varchar(50) DEFAULT NULL,
  `accion` varchar(50) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_fecha` (`fecha`),
  KEY `idx_audit_modulo` (`modulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 2. CLIENTES Y VEHICULOS
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_clientes` (
  `id` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `nombre` (`nombre`),
  KEY `telefono` (`telefono`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_vehiculos` (
  `placa` varchar(20) NOT NULL,
  `cliente_id` varchar(50) DEFAULT NULL,
  `marca` varchar(50) DEFAULT NULL,
  `modelo` varchar(50) DEFAULT NULL,
  `anio` int(4) DEFAULT NULL,
  `color` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`placa`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `table_vehiculos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `table_clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 3. PROVEEDORES E INVENTARIO
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_proveedores` (
  `id` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `es_propio` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Proveedor local/propio del negocio (stock propio)',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `table_proveedores` (`id`, `nombre`, `es_propio`) VALUES
('LOCAL', 'STOCK PROPIO (Negocio)', 1)
ON DUPLICATE KEY UPDATE `es_propio` = 1;

CREATE TABLE IF NOT EXISTS `table_inventario` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `categoria` varchar(50) DEFAULT NULL,
  `condicion` enum('NUEVO','USADO') NOT NULL DEFAULT 'NUEVO',
  `visible_catalogo` tinyint(1) NOT NULL DEFAULT 0,
  `stock` int(11) DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 5,
  `ultimo_costo` decimal(15,2) DEFAULT 0.00,
  `costo_promedio` decimal(15,2) DEFAULT 0.00,
  `precio` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva` decimal(5,2) NOT NULL DEFAULT 19.00,
  `imagen` varchar(255) DEFAULT NULL,
  `dias_garantia` int(11) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') DEFAULT 'ACTIVO',
  `oferta_activa` tinyint(1) DEFAULT 0,
  `oferta_porcentaje` decimal(5,2) DEFAULT 0.00,
  `oferta_fecha_inicio` date DEFAULT NULL,
  `oferta_fecha_fin` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_codigo_marca` (`codigo`,`marca`),
  KEY `nombre` (`nombre`),
  KEY `categoria` (`categoria`),
  KEY `oferta_activa` (`oferta_activa`),
  KEY `idx_condicion` (`condicion`),
  KEY `idx_visible_catalogo` (`visible_catalogo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_stock_proveedor` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `proveedor_id` varchar(50) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_producto_proveedor` (`producto_id`, `proveedor_id`),
  KEY `producto_id` (`producto_id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `idx_stock_proveedor_resolucion` (`producto_id`, `proveedor_id`, `cantidad`),
  CONSTRAINT `table_stock_proveedor_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_stock_proveedor_ibfk_2` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `table_stock_proveedor` (`producto_id`, `proveedor_id`, `cantidad`)
SELECT i.`id`, 'LOCAL', i.`stock`
FROM `table_inventario` i
LEFT JOIN `table_stock_proveedor` sp ON sp.`producto_id` = i.`id`
WHERE i.`stock` > 0 AND sp.`id` IS NULL;

CREATE TABLE IF NOT EXISTS `table_kardex` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) DEFAULT NULL,
  `proveedor_id` varchar(50) DEFAULT NULL,
  `tipo_movimiento` enum('ENTRADA_COMPRA','SALIDA_VENTA','AJUSTE_MANUAL','DEVOLUCION','GARANTIA') DEFAULT NULL,
  `cantidad` int(11) NOT NULL,
  `stock_anterior` int(11) NOT NULL,
  `stock_actual` int(11) NOT NULL,
  `referencia_id` varchar(50) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_kardex_fecha` (`fecha`),
  CONSTRAINT `table_kardex_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_kardex_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`),
  CONSTRAINT `table_kardex_ibfk_3` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 4. LICENCIAS
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_licencias` (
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

-- ============================================================================
-- 5. COMPRAS Y ABONOS A PROVEEDORES
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_compras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proveedor_id` varchar(50) DEFAULT NULL,
  `total` decimal(15,2) NOT NULL,
  `pagado` decimal(15,2) DEFAULT 0.00,
  `fecha_vencimiento` date DEFAULT NULL,
  `status` enum('PENDIENTE','PAGADO','ANULADO') DEFAULT 'PENDIENTE',
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_compras_status` (`status`),
  CONSTRAINT `table_compras_ibfk_1` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`),
  CONSTRAINT `table_compras_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_compras_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compra_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `cantidad` int(11) NOT NULL,
  `costo_unitario` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `compra_id` (`compra_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `table_compras_detalle_ibfk_1` FOREIGN KEY (`compra_id`) REFERENCES `table_compras` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_compras_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_abonos_proveedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compra_id` int(11) NOT NULL,
  `monto` decimal(15,2) NOT NULL,
  `metodo_pago` enum('EFECTIVO','TRANSFERENCIA') DEFAULT 'EFECTIVO',
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `compra_id` (`compra_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `table_abonos_proveedores_ibfk_1` FOREIGN KEY (`compra_id`) REFERENCES `table_compras` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_abonos_proveedores_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 6. ORDENES DE SERVICIO (v4.3 con IVA por item unificado)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_ordenes_servicio` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` varchar(50) DEFAULT NULL,
  `placa` varchar(20) NOT NULL,
  `mecanico_id` varchar(50) DEFAULT NULL,
  `kilometraje` varchar(20) DEFAULT NULL,
  `nivel_combustible` varchar(20) DEFAULT NULL,
  `diagnostico_entrada` text DEFAULT NULL,
  `diagnostico_salida` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('RECIBIDO','DIAGNOSTICANDO','EN_REPARACION','LISTO','ENTREGADO','CANCELADO') DEFAULT 'RECIBIDO',
  `fecha_ingreso` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_entrega_estimada` datetime DEFAULT NULL,
  `fecha_entrega_real` datetime DEFAULT NULL,
  `es_ajustable` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Ajustable a cambios, 0 = Fija',
  `estado_aprobacion` enum('NO_REQUERIDA','PENDIENTE','ENVIADA','APROBADA','RECHAZADA','MODIFICADA') DEFAULT 'NO_REQUERIDA',
  `subtotal_base` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Suma de subtotales sin IVA',
  `iva_monto` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Suma de IVA de items con aplica_iva=1',
  `total_repuestos` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_mano_obra` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_general` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva_activo` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = IVA habilitado/activo en la orden',
  `tasa_iva` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Tasa de IVA configurada al momento de crear la orden',
  `fecha_aprobacion_cliente` datetime DEFAULT NULL,
  `aprobado_por_cliente` tinyint(1) DEFAULT NULL,
  `comentario_aprobacion` text DEFAULT NULL,
  `cotizacion_adicional_activa_id` int(11) DEFAULT NULL,
  `ultima_cotizacion_enviada` datetime DEFAULT NULL,
  `factura_id` int(11) DEFAULT NULL COMMENT 'Factura generada al aprobar y facturar',
  `fecha_facturacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `mecanico_id` (`mecanico_id`),
  KEY `placa` (`placa`),
  KEY `estado` (`estado`),
  KEY `idx_estado_aprobacion` (`estado_aprobacion`),
  KEY `idx_cotizacion_adicional` (`cotizacion_adicional_activa_id`),
  KEY `idx_orden_factura` (`factura_id`),
  CONSTRAINT `table_ordenes_servicio_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `table_clientes` (`id`),
  CONSTRAINT `table_ordenes_servicio_ibfk_2` FOREIGN KEY (`placa`) REFERENCES `table_vehiculos` (`placa`),
  CONSTRAINT `table_ordenes_servicio_ibfk_3` FOREIGN KEY (`mecanico_id`) REFERENCES `table_staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_checklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `item` varchar(100) NOT NULL,
  `estado` tinyint(1) DEFAULT 0,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  CONSTRAINT `table_orden_checklist_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_estados_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `estado_anterior` varchar(50) DEFAULT NULL,
  `estado_nuevo` varchar(50) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `comentario` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `table_orden_estados_log_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_orden_estados_log_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_servicios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `estado` enum('PENDIENTE','EN_PROCESO','COMPLETADO','CANCELADO') DEFAULT 'PENDIENTE',
  `orden_visual` int(11) DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `estado` (`estado`),
  CONSTRAINT `table_orden_servicios_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_repuestos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `proveedor_id` varchar(50) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `costo_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `condicion_item` enum('NUEVO','USADO','SERVICIO') DEFAULT 'NUEVO',
  `tipo_item` enum('REPUESTO','MANO_OBRA') NOT NULL DEFAULT 'REPUESTO',
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `aplica_iva` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Aplicar IVA al item, 0 = Exento (ESTANDAR UNICO)',
  `iva_porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `iva_monto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `orden_visual` int(11) DEFAULT 0,
  `notas` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `producto_id` (`producto_id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `tipo_item` (`tipo_item`),
  KEY `idx_orden_repuestos_aplica_iva` (`aplica_iva`),
  KEY `idx_orden_repuestos_orden_tipo` (`orden_id`, `tipo_item`),
  CONSTRAINT `table_orden_repuestos_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_orden_repuestos_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`) ON DELETE SET NULL,
  CONSTRAINT `table_orden_repuestos_ibfk_3` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_orden_repuestos_aplica_iva` CHECK (`aplica_iva` IN (0,1)),
  CONSTRAINT `chk_orden_repuestos_iva_pct` CHECK (`iva_porcentaje` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_adjuntos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `tipo` enum('FOTO_DANADO','FOTO_REPUESTO','FOTO_TRABAJO','DOCUMENTO','OTRO') NOT NULL DEFAULT 'FOTO_DANADO',
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_archivo` varchar(500) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `tamano_bytes` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `subido_por_tipo` enum('CLIENTE','MECANICO','SISTEMA') NOT NULL DEFAULT 'MECANICO',
  `subido_por_id` int(11) DEFAULT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `tipo` (`tipo`),
  KEY `subido_por_tipo` (`subido_por_tipo`),
  CONSTRAINT `table_orden_adjuntos_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_cotizaciones_adicionales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `numero_cotizacion` varchar(30) NOT NULL,
  `motivo` text NOT NULL,
  `descripcion_trabajos_nuevos` text NOT NULL,
  `iva_activo` tinyint(1) NOT NULL DEFAULT 0,
  `tasa_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `total_repuestos_nuevos` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_mano_obra_nueva` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_adicional` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_acumulado` decimal(15,2) NOT NULL DEFAULT 0.00,
  `estado` enum('BORRADOR','ENVIADA','APROBADA','RECHAZADA','EXPIRADA') DEFAULT 'BORRADOR',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_envio_cliente` datetime DEFAULT NULL,
  `fecha_respuesta_cliente` datetime DEFAULT NULL,
  `aprobado_por_cliente` tinyint(1) DEFAULT NULL,
  `comentario_cliente` text DEFAULT NULL,
  `usuario_creador_id` int(11) NOT NULL,
  `usuario_aprobador_id` int(11) DEFAULT NULL,
  `fecha_aprobacion_sistema` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_numero_cotizacion` (`numero_cotizacion`),
  KEY `orden_id` (`orden_id`),
  KEY `estado` (`estado`),
  KEY `usuario_creador_id` (`usuario_creador_id`),
  CONSTRAINT `table_orden_cotizaciones_adicionales_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_orden_cotizaciones_adicionales_ibfk_2` FOREIGN KEY (`usuario_creador_id`) REFERENCES `table_usuarios` (`id`),
  CONSTRAINT `table_orden_cotizaciones_adicionales_ibfk_3` FOREIGN KEY (`usuario_aprobador_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_cotizaciones_adicionales_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cotizacion_adicional_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `proveedor_id` varchar(50) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `costo_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `condicion_item` enum('NUEVO','USADO','SERVICIO') DEFAULT 'NUEVO',
  `tipo_item` enum('REPUESTO','MANO_OBRA') NOT NULL DEFAULT 'REPUESTO',
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `aplica_iva` tinyint(1) NOT NULL DEFAULT 0,
  `iva_porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `iva_monto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `orden_visual` int(11) DEFAULT 0,
  `notas` text DEFAULT NULL,
  `es_nuevo_hallazgo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `cotizacion_adicional_id` (`cotizacion_adicional_id`),
  KEY `producto_id` (`producto_id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `idx_ca_detalle_aplica_iva` (`aplica_iva`),
  CONSTRAINT `table_orden_cotizaciones_adicionales_detalle_ibfk_1` FOREIGN KEY (`cotizacion_adicional_id`) REFERENCES `table_orden_cotizaciones_adicionales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_orden_cotizaciones_adicionales_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`) ON DELETE SET NULL,
  CONSTRAINT `table_orden_cotizaciones_adicionales_detalle_ibfk_3` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_ca_detalle_aplica_iva` CHECK (`aplica_iva` IN (0,1)),
  CONSTRAINT `chk_ca_detalle_iva_pct` CHECK (`iva_porcentaje` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_cotizaciones_adjuntos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cotizacion_adicional_id` int(11) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_archivo` varchar(500) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `tamano_bytes` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cotizacion_adicional_id` (`cotizacion_adicional_id`),
  CONSTRAINT `table_orden_cotizaciones_adjuntos_ibfk_1` FOREIGN KEY (`cotizacion_adicional_id`) REFERENCES `table_orden_cotizaciones_adicionales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_orden_aprobaciones_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `tipo_evento` enum('SOLICITUD_ENVIADA','APROBADA_CLIENTE','RECHAZADA_CLIENTE','MODIFICADA_MECANICO','REENVIO_COTIZACION','COTIZACION_ENVIADA','COTIZACION_APROBADA','COTIZACION_RECHAZADA','COTIZACION_ELIMINADA','APROBADA_SISTEMA','FACTURADA') NOT NULL,
  `estado_anterior` varchar(50) DEFAULT NULL,
  `estado_nuevo` varchar(50) NOT NULL,
  `usuario_tipo` enum('CLIENTE','MECANICO','SISTEMA') NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `detalle` text DEFAULT NULL,
  `montos_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `tipo_evento` (`tipo_evento`),
  KEY `usuario_tipo` (`usuario_tipo`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `table_orden_aprobaciones_log_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 7. PRESUPUESTOS
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_presupuestos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL,
  `cliente_id` varchar(50) DEFAULT NULL,
  `cliente_nombre` varchar(150) NOT NULL,
  `cliente_cedula` varchar(20) DEFAULT NULL,
  `cliente_telefono` varchar(20) DEFAULT NULL,
  `cliente_email` varchar(150) DEFAULT NULL,
  `cliente_direccion` text DEFAULT NULL,
  `vehiculo_placa` varchar(20) DEFAULT NULL,
  `vehiculo_marca` varchar(50) DEFAULT NULL,
  `vehiculo_modelo` varchar(100) DEFAULT NULL,
  `vehiculo_anio` int(4) DEFAULT NULL,
  `vehiculo_color` varchar(30) DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva_monto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva_activo` tinyint(1) DEFAULT 0,
  `tasa_iva` decimal(5,2) DEFAULT 19.00,
  `estado` enum('BORRADOR','ENVIADO','ACTIVO','EN_PROCESO','ANEXADO','ACEPTADO','RECHAZADO','EXPIRADO','CONVERTIDO') DEFAULT 'BORRADOR',
  `validez_dias` int(11) DEFAULT 30,
  `fecha_emision` date NOT NULL DEFAULT curdate(),
  `fecha_vencimiento` date DEFAULT NULL,
  `fecha_activacion` datetime DEFAULT NULL,
  `usuario_activacion_id` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `condiciones` text DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_numero` (`numero`),
  KEY `usuario_id` (`usuario_id`),
  KEY `usuario_activacion_id` (`usuario_activacion_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `estado` (`estado`),
  KEY `fecha_emision` (`fecha_emision`),
  KEY `fecha_vencimiento` (`fecha_vencimiento`),
  CONSTRAINT `table_presupuestos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `table_clientes` (`id`),
  CONSTRAINT `table_presupuestos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`),
  CONSTRAINT `table_presupuestos_ibfk_3` FOREIGN KEY (`usuario_activacion_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_presupuestos_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `presupuesto_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `tipo_item` enum('PRODUCTO','SERVICIO') NOT NULL DEFAULT 'PRODUCTO',
  `condicion_item` enum('NUEVO','USADO','SERVICIO') DEFAULT NULL,
  `aplica_iva` tinyint(1) NOT NULL DEFAULT 0,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `descuento_porcentaje` decimal(5,2) DEFAULT 0.00,
  `descuento_monto` decimal(15,2) DEFAULT 0.00,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva_porcentaje` decimal(5,2) DEFAULT 0.00,
  `iva_monto` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `orden_visual` int(11) DEFAULT 0,
  `notas` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `presupuesto_id` (`presupuesto_id`),
  KEY `producto_id` (`producto_id`),
  KEY `idx_presupuestos_detalle_aplica_iva` (`aplica_iva`),
  KEY `idx_presupuestos_detalle_presupuesto_tipo` (`presupuesto_id`, `tipo_item`),
  CONSTRAINT `table_presupuestos_detalle_ibfk_1` FOREIGN KEY (`presupuesto_id`) REFERENCES `table_presupuestos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_presupuestos_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`),
  CONSTRAINT `chk_presupuestos_detalle_aplica_iva` CHECK (`aplica_iva` IN (0,1)),
  CONSTRAINT `chk_presupuestos_detalle_iva_pct` CHECK (`iva_porcentaje` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_presupuestos_reservas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `presupuesto_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad_reservada` int(11) NOT NULL DEFAULT 0,
  `cantidad_liberada` int(11) DEFAULT 0,
  `estado` enum('RESERVADA','LIBERADA','FACTURADA') DEFAULT 'RESERVADA',
  `fecha_reserva` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_liberacion` datetime DEFAULT NULL,
  `usuario_liberacion_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_liberacion_id` (`usuario_liberacion_id`),
  KEY `presupuesto_id` (`presupuesto_id`),
  KEY `producto_id` (`producto_id`),
  KEY `estado` (`estado`),
  CONSTRAINT `table_presupuestos_reservas_ibfk_1` FOREIGN KEY (`presupuesto_id`) REFERENCES `table_presupuestos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_presupuestos_reservas_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`),
  CONSTRAINT `table_presupuestos_reservas_ibfk_3` FOREIGN KEY (`usuario_liberacion_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_presupuesto_stock_origen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `presupuesto_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `proveedor_id` varchar(50) NOT NULL,
  `cantidad` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `presupuesto_id` (`presupuesto_id`),
  KEY `producto_id` (`producto_id`),
  KEY `proveedor_id` (`proveedor_id`),
  CONSTRAINT `table_presupuesto_stock_origen_ibfk_1` FOREIGN KEY (`presupuesto_id`) REFERENCES `table_presupuestos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_presupuesto_stock_origen_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`),
  CONSTRAINT `table_presupuesto_stock_origen_ibfk_3` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 8. FACTURAS
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_facturas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) DEFAULT NULL,
  `presupuesto_activo_id` int(11) DEFAULT NULL,
  `cliente_id` varchar(50) DEFAULT NULL,
  `placa` varchar(20) DEFAULT NULL,
  `modelo_vehiculo` varchar(100) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva_monto` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `pago_efectivo` decimal(15,2) DEFAULT 0.00,
  `pago_transferencia` decimal(15,2) DEFAULT 0.00,
  `saldo_pendiente` decimal(15,2) DEFAULT 0.00,
  `status` enum('COMPLETADO','CREDITO','ANULADO','PENDIENTE') DEFAULT 'COMPLETADO',
  `estado_gestion` enum('NUEVO','GESTIONADO','PROMETIDO','ACUERDO_PAGO','JUDICIAL') DEFAULT 'NUEVO',
  `origen` enum('MOSTRADOR','CATALOGO','TALLER','GARANTIA','PRESUPUESTO') DEFAULT 'MOSTRADOR',
  `observaciones` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `iva_activo` tinyint(1) DEFAULT 0,
  `tasa_iva` decimal(5,2) DEFAULT 19.00,
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `presupuesto_activo_id` (`presupuesto_activo_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_estado_gestion` (`estado_gestion`),
  KEY `idx_facturas_status` (`status`),
  KEY `idx_facturas_orden_status` (`orden_id`, `status`),
  CONSTRAINT `table_facturas_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`),
  CONSTRAINT `table_facturas_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `table_clientes` (`id`),
  CONSTRAINT `table_facturas_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`),
  CONSTRAINT `table_facturas_ibfk_4` FOREIGN KEY (`presupuesto_activo_id`) REFERENCES `table_presupuestos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_facturas_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `proveedor_id` varchar(50) DEFAULT NULL,
  `mecanico_id` varchar(50) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(15,2) NOT NULL,
  `costo_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `condicion_item` enum('NUEVO','USADO','SERVICIO') DEFAULT NULL,
  `aplica_iva` tinyint(1) NOT NULL DEFAULT 0,
  `iva_porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `iva_monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal_linea` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_linea` decimal(12,2) NOT NULL DEFAULT 0.00,
  `en_oferta` tinyint(1) DEFAULT 0,
  `oferta_porcentaje` decimal(5,2) DEFAULT 0.00,
  `precio_original` decimal(15,2) DEFAULT 0.00,
  `pago_nomina_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `factura_id` (`factura_id`),
  KEY `producto_id` (`producto_id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `mecanico_id` (`mecanico_id`),
  KEY `idx_facturas_detalle_aplica_iva` (`aplica_iva`),
  KEY `idx_facturas_detalle_factura_prod_prov` (`factura_id`, `producto_id`, `proveedor_id`),
  CONSTRAINT `table_facturas_detalle_ibfk_1` FOREIGN KEY (`factura_id`) REFERENCES `table_facturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_facturas_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`),
  CONSTRAINT `table_facturas_detalle_ibfk_3` FOREIGN KEY (`mecanico_id`) REFERENCES `table_staff` (`id`),
  CONSTRAINT `chk_facturas_detalle_aplica_iva` CHECK (`aplica_iva` IN (0,1)),
  CONSTRAINT `chk_facturas_detalle_iva_pct` CHECK (`iva_porcentaje` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_abonos_clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_id` int(11) DEFAULT NULL,
  `monto` decimal(15,2) NOT NULL,
  `metodo_pago` enum('EFECTIVO','TRANSFERENCIA') NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `factura_id` (`factura_id`),
  KEY `idx_abonos_usuario` (`usuario_id`),
  KEY `idx_abonos_fecha` (`fecha`),
  CONSTRAINT `table_abonos_clientes_ibfk_1` FOREIGN KEY (`factura_id`) REFERENCES `table_facturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_abonos_clientes_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 9. DEVOLUCIONES Y GARANTIAS
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_devoluciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `monto_devuelto` decimal(15,2) DEFAULT NULL,
  `destino` enum('STOCK','DANADO') DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `dias_garantia_aplicado` int(11) DEFAULT NULL,
  `dias_transcurridos` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `factura_id` (`factura_id`),
  KEY `producto_id` (`producto_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_devoluciones_fecha` (`fecha`),
  CONSTRAINT `table_devoluciones_ibfk_1` FOREIGN KEY (`factura_id`) REFERENCES `table_facturas` (`id`),
  CONSTRAINT `table_devoluciones_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`),
  CONSTRAINT `table_devoluciones_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_garantias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_original_id` int(11) NOT NULL,
  `factura_garantia_id` int(11) DEFAULT NULL,
  `cliente_id` varchar(50) DEFAULT NULL,
  `placa` varchar(20) DEFAULT NULL,
  `marca_vehiculo` varchar(50) DEFAULT NULL,
  `modelo_vehiculo` varchar(100) DEFAULT NULL,
  `tipo_garantia` enum('SERVICIO','REPUESTO','MIXTO') NOT NULL DEFAULT 'SERVICIO',
  `motivo` varchar(255) NOT NULL,
  `monto_mano_obra` decimal(15,2) DEFAULT 0.00,
  `monto_repuesto` decimal(15,2) DEFAULT 0.00,
  `monto_total` decimal(15,2) DEFAULT 0.00,
  `destino_repuesto` enum('STOCK','DANADO','N/A') NOT NULL DEFAULT 'N/A',
  `dias_garantia_servicio` int(11) DEFAULT NULL,
  `dias_garantia_repuesto` int(11) DEFAULT NULL,
  `dias_transcurridos` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `factura_garantia_id` (`factura_garantia_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `factura_original_id` (`factura_original_id`),
  KEY `tipo_garantia` (`tipo_garantia`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `table_garantias_ibfk_1` FOREIGN KEY (`factura_original_id`) REFERENCES `table_facturas` (`id`),
  CONSTRAINT `table_garantias_ibfk_2` FOREIGN KEY (`factura_garantia_id`) REFERENCES `table_facturas` (`id`),
  CONSTRAINT `table_garantias_ibfk_3` FOREIGN KEY (`cliente_id`) REFERENCES `table_clientes` (`id`),
  CONSTRAINT `table_garantias_ibfk_4` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_garantias_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `garantia_id` int(11) NOT NULL,
  `factura_detalle_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `monto_base` decimal(15,2) NOT NULL DEFAULT 0.00,
  `monto_iva` decimal(15,2) NOT NULL DEFAULT 0.00,
  `monto_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tipo_item` enum('SERVICIO','REPUESTO') NOT NULL DEFAULT 'SERVICIO',
  `accion` enum('DEVOLVER','AUMENTAR','REEMPLAZAR') NOT NULL DEFAULT 'DEVOLVER',
  `destino` enum('STOCK','DANADO','N/A') NOT NULL DEFAULT 'N/A',
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `garantia_id` (`garantia_id`),
  KEY `tipo_item` (`tipo_item`),
  CONSTRAINT `table_garantias_detalle_ibfk_1` FOREIGN KEY (`garantia_id`) REFERENCES `table_garantias` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_garantias_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 10. CAJA, GASTOS, NOMINA, TRANSACCIONES
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_gastos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria` varchar(50) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `monto` decimal(15,2) NOT NULL,
  `metodo_pago` varchar(50) DEFAULT 'EFECTIVO',
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_cuentas_pago` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `tipo` enum('EFECTIVO','BANCO','VIRTUAL') DEFAULT 'EFECTIVO',
  `saldo_actual` decimal(15,2) DEFAULT 0.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `table_cuentas_pago` (`id`, `nombre`, `tipo`, `saldo_actual`) VALUES
(1, 'CAJA PRINCIPAL', 'EFECTIVO', 0.00);

CREATE TABLE IF NOT EXISTS `table_transacciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cuenta_id` int(11) DEFAULT NULL,
  `tipo` enum('INGRESO','EGRESO') NOT NULL,
  `categoria` enum('VENTA','GASTO','NOMINA','COMPRA_PROVEEDOR','ABONO_CLIENTE','ABONO_PROVEEDOR','DEVOLUCION','GARANTIA') NOT NULL,
  `monto` decimal(15,2) NOT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `cuenta_id` (`cuenta_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `categoria` (`categoria`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `table_transacciones_ibfk_1` FOREIGN KEY (`cuenta_id`) REFERENCES `table_cuentas_pago` (`id`),
  CONSTRAINT `table_transacciones_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_pagos_empleados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `staff_id` varchar(50) DEFAULT NULL,
  `monto` decimal(15,2) NOT NULL,
  `monto_base` decimal(15,2) DEFAULT NULL,
  `tipo` enum('ADELANTO','PAGO_NOMINA') DEFAULT 'PAGO_NOMINA',
  `metodo_pago` varchar(50) DEFAULT NULL,
  `modo_calculo` varchar(30) DEFAULT 'FIJO',
  `factor_calculo` decimal(15,2) DEFAULT 0.00,
  `notas` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `staff_id` (`staff_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `table_pagos_empleados_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `table_staff` (`id`),
  CONSTRAINT `table_pagos_empleados_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 11. EMAILS
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_emails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('FACTURA','PRESUPUESTO','NOTIFICACION','RECUPERACION','ORDEN_SERVICIO','ORDEN_SERVICIO_APROBACION','COTIZACION_ADICIONAL','PEDIDO_CATALOGO','RESUMEN_MENSUAL','ALERTA_PROVEEDOR','GARANTIA','OTRO') NOT NULL DEFAULT 'OTRO',
  `destinatario_email` varchar(150) NOT NULL,
  `destinatario_nombre` varchar(150) DEFAULT NULL,
  `asunto` varchar(255) NOT NULL,
  `cuerpo_html` longtext NOT NULL,
  `cuerpo_texto` longtext DEFAULT NULL,
  `adjuntos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `referencia_tipo` enum('FACTURA','PRESUPUESTO','ORDEN','CLIENTE','PEDIDO_CATALOGO','PROVEEDOR','GARANTIA','NINGUNO') DEFAULT 'NINGUNO',
  `referencia_id` int(11) DEFAULT NULL,
  `estado` enum('ENVIADO','FALLIDO','PENDIENTE') NOT NULL DEFAULT 'PENDIENTE',
  `error_mensaje` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_envio` timestamp NULL DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `tipo` (`tipo`),
  KEY `estado` (`estado`),
  KEY `fecha_creacion` (`fecha_creacion`),
  KEY `referencia_tipo` (`referencia_tipo`,`referencia_id`),
  CONSTRAINT `table_emails_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `table_email_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('FACTURA','PRESUPUESTO','NOTIFICACION','RECUPERACION','ORDEN_SERVICIO','ORDEN_SERVICIO_APROBACION','ORDEN_SERVICIO_APROBADA','COTIZACION_ADICIONAL','COTIZACION_ADICIONAL_APROBADA','PEDIDO_CATALOGO','RESUMEN_MENSUAL','ALERTA_PROVEEDOR','GARANTIA','OTRO') NOT NULL DEFAULT 'OTRO',
  `asunto` varchar(255) NOT NULL,
  `cuerpo_html` longtext NOT NULL,
  `variables_disponibles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tipo` (`tipo`),
  KEY `activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `table_email_templates` (`nombre`, `tipo`, `asunto`, `cuerpo_html`, `variables_disponibles`, `activo`) VALUES
('Aprobacion Orden de Servicio', 'ORDEN_SERVICIO_APROBACION', '{asunto_prefix}Solicitud de Aprobacion - Orden {id_formateado}', '<div style="font-family: Arial, sans-serif; max-width: 700px; margin: 0 auto; padding: 20px; background: #f8f9fa;"><div style="background: white; border-radius: 8px; padding: 30px;"><h1>{empresa_nombre}</h1>{es_nueva_cotizacion_texto}<p>Estimado/a <strong>{cliente_nombre}</strong>,</p><p>Orden para <strong>{placa}</strong> ({vehiculo}).</p><div><h3>Orden #{id_formateado}</h3><p>Mecanico: {mecanico_nombre}</p><p>Entrega: {fecha_entrega_estimada}</p></div><table><tbody>{items_html}</tbody><tfoot><tr><td>Total Repuestos:</td><td>${total_repuestos}</td></tr><tr><td>Total Mano de Obra:</td><td>${total_mano_obra}</td></tr><tr><td>IVA:</td><td>${total_iva}</td></tr><tr><td>TOTAL GENERAL:</td><td>${total_general}</td></tr></tfoot></table><a href="{url_aprobar}">APROBAR</a> <a href="{url_rechazar}">RECHAZAR</a></div></div>', 'orden_id,id_formateado,cliente_nombre,placa,vehiculo,items_html,total_repuestos,total_mano_obra,total_iva,total_general,observaciones,fecha_entrega_estimada,mecanico_nombre,url_aprobar,url_rechazar,es_ajustable_texto,empresa_nombre,empresa_telefono,empresa_direccion,asunto_prefix,es_nueva_cotizacion_texto', 1),
('Confirmacion Aprobacion Orden de Servicio', 'ORDEN_SERVICIO_APROBADA', 'Orden de Servicio #{id_formateado} APROBADA', '<html><body><h1>{empresa_nombre}</h1><p>Orden <strong>#{id_formateado}</strong> para <strong>{placa}</strong> APROBADA.</p><p>Total: ${total_general}</p><p>Fecha: {fecha_aprobacion}</p></body></html>', 'orden_id,id_formateado,cliente_nombre,placa,total_general,fecha_aprobacion,empresa_nombre,empresa_telefono,empresa_direccion', 1),
('Orden de Servicio Creada', 'ORDEN_SERVICIO', 'Orden de Servicio #{id_formateado} - {empresa_nombre}', '<html><body><h1>{empresa_nombre}</h1><p>Orden para <strong>{placa}</strong> ({vehiculo}).</p><table><tbody>{items_html}</tbody></table><p>Total: ${total}</p></body></html>', 'orden_id,id_formateado,cliente_nombre,placa,vehiculo,kilometraje,nivel_combustible,mecanico_nombre,fecha_ingreso,fecha_entrega_estimada,observaciones,items_html,total,empresa_nombre,empresa_telefono,empresa_direccion', 1),
('Cotizacion Adicional', 'COTIZACION_ADICIONAL', 'Nueva Cotizacion Adicional - {cotizacion_numero} - Orden {id_formateado}', '<html><body><h1>{empresa_nombre}</h1><p>Motivo: {motivo}</p><table><tbody>{items_nuevos_html}</tbody><tfoot><tr><td>Total Adicional:</td><td>${total_adicional}</td></tr><tr><td>Total Acumulado:</td><td>${total_acumulado}</td></tr></tfoot></table><a href="{url_aprobar}">APROBAR</a> <a href="{url_rechazar}">RECHAZAR</a></body></html>', 'orden_id,id_formateado,cotizacion_numero,cliente_nombre,placa,vehiculo,motivo,descripcion_trabajos_nuevos,items_nuevos_html,total_repuestos_nuevos,total_mano_obra_nueva,total_adicional,total_acumulado,url_aprobar,url_rechazar,empresa_nombre,empresa_telefono,empresa_direccion', 1),
('Confirmacion Cotizacion Adicional Aprobada', 'COTIZACION_ADICIONAL_APROBADA', 'Cotizacion Adicional APROBADA - Orden #{id_formateado}', '<html><body><h1>{empresa_nombre}</h1><p>Cotizacion {cotizacion_numero} APROBADA.</p><p>Total Adicional: ${total_adicional}</p><p>Total Acumulado: ${total_acumulado}</p></body></html>', 'orden_id,id_formateado,cotizacion_numero,cliente_nombre,placa,total_adicional,total_acumulado,fecha_aprobacion,empresa_nombre,empresa_telefono,empresa_direccion', 1);

CREATE TABLE IF NOT EXISTS `table_config_email` (
  `id` tinyint unsigned NOT NULL DEFAULT 1,
  `smtp_host` varchar(255) NOT NULL DEFAULT '',
  `smtp_port` smallint unsigned NOT NULL DEFAULT 587,
  `smtp_username` varchar(255) NOT NULL DEFAULT '',
  `smtp_password` text NOT NULL,
  `smtp_encryption` varchar(10) NOT NULL DEFAULT 'tls',
  `from_address` varchar(255) NOT NULL DEFAULT '',
  `from_name` varchar(255) NOT NULL DEFAULT '',
  `admin_email` varchar(255) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 12. PEDIDOS DE CLIENTES (CATALOGO)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `pedidos_clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_cliente` varchar(150) NOT NULL,
  `cedula` varchar(20) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `estado` enum('PENDIENTE','PROCESADO','CANCELADO') DEFAULT 'PENDIENTE',
  `usuario_procesa` int(11) DEFAULT NULL,
  `fecha_pedido` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_procesado` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `estado` (`estado`),
  KEY `fecha_pedido` (`fecha_pedido`),
  KEY `usuario_procesa` (`usuario_procesa`),
  CONSTRAINT `pedidos_clientes_ibfk_1` FOREIGN KEY (`usuario_procesa`) REFERENCES `table_usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pedido_detalles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pedido_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `pedido_id` (`pedido_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `pedido_detalles_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos_clientes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pedido_detalles_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 13. FLAGS DEL SISTEMA Y CONFIG MANTENIMIENTO
-- ============================================================================
CREATE TABLE IF NOT EXISTS `table_system_flags` (
  `clave` varchar(120) NOT NULL,
  `valor` varchar(255) DEFAULT NULL,
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `table_system_flags` (`clave`, `valor`) VALUES
('schema_version', '4.3'),
('setup_completado', '0');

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
(1, 0, 'El sistema esta en mantenimiento. Por favor intente mas tarde.', 0, 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.');

CREATE TABLE IF NOT EXISTS `table_mantenimiento_metricas` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ram_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `disk_used_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `db_latency_ms` decimal(8,2) NOT NULL DEFAULT 0.00,
  `registrado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_registrado_en` (`registrado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `table_mantenimiento_plantillas` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tipo` enum('mantenimiento','suspendido') NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `mensaje` text NOT NULL,
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `table_mantenimiento_plantillas` (`id`, `tipo`, `titulo`, `mensaje`) VALUES
(1, 'mantenimiento', 'Mantenimiento programado', 'Estamos realizando tareas de mantenimiento programado y optimizacion del sistema. Volveremos en breve.'),
(2, 'mantenimiento', 'Actualizacion de modulos', 'Actualizando modulos y catalogos. Por favor aguarde unos minutos antes de reintentar.'),
(3, 'suspendido', 'Vencimiento de cuota', 'El servicio se encuentra temporalmente suspendido por vencimiento de cuota. Comuniquese con administracion para regularizar.');

-- ============================================================================
-- 14. MIGRACIONES DE COMPATIBILIDAD (para BDs existentes)
-- ============================================================================
ALTER TABLE `table_ordenes_servicio` ADD COLUMN IF NOT EXISTS `subtotal_base` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `estado_aprobacion`;
ALTER TABLE `table_ordenes_servicio` ADD COLUMN IF NOT EXISTS `iva_monto` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `subtotal_base`;
ALTER TABLE `table_ordenes_servicio` ADD COLUMN IF NOT EXISTS `iva_activo` tinyint(1) NOT NULL DEFAULT 0 AFTER `total_general`;
ALTER TABLE `table_ordenes_servicio` ADD COLUMN IF NOT EXISTS `tasa_iva` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `iva_activo`;
ALTER TABLE `table_ordenes_servicio` ADD COLUMN IF NOT EXISTS `factura_id` int(11) DEFAULT NULL;
ALTER TABLE `table_ordenes_servicio` ADD COLUMN IF NOT EXISTS `fecha_facturacion` datetime DEFAULT NULL;
ALTER TABLE `table_ordenes_servicio` ADD KEY IF NOT EXISTS `idx_orden_factura` (`factura_id`);

ALTER TABLE `table_orden_repuestos` ADD COLUMN IF NOT EXISTS `aplica_iva` tinyint(1) NOT NULL DEFAULT 0 AFTER `subtotal`;
-- Migración de legacy 'aplicar_iva' → 'aplica_iva' (solo si existe la columna legacy)
-- Se omite en instalación limpia; para BDs existentes ejecutar manualmente:
-- UPDATE `table_orden_repuestos` SET `aplica_iva` = `aplicar_iva` WHERE `aplica_iva` = 0 AND `aplicar_iva` = 1;
ALTER TABLE `table_orden_repuestos` ADD KEY IF NOT EXISTS `idx_orden_repuestos_aplica_iva` (`aplica_iva`);
ALTER TABLE `table_orden_repuestos` ADD KEY IF NOT EXISTS `idx_orden_repuestos_orden_tipo` (`orden_id`, `tipo_item`);

ALTER TABLE `table_orden_cotizaciones_adicionales` ADD COLUMN IF NOT EXISTS `iva_activo` tinyint(1) NOT NULL DEFAULT 0 AFTER `descripcion_trabajos_nuevos`;
ALTER TABLE `table_orden_cotizaciones_adicionales` ADD COLUMN IF NOT EXISTS `tasa_iva` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `iva_activo`;

ALTER TABLE `table_orden_cotizaciones_adicionales_detalle` ADD COLUMN IF NOT EXISTS `aplica_iva` tinyint(1) NOT NULL DEFAULT 0 AFTER `subtotal`;
ALTER TABLE `table_orden_cotizaciones_adicionales_detalle` ADD KEY IF NOT EXISTS `idx_ca_detalle_aplica_iva` (`aplica_iva`);

ALTER TABLE `table_facturas` ADD COLUMN IF NOT EXISTS `iva_activo` tinyint(1) DEFAULT 0;
ALTER TABLE `table_facturas` ADD COLUMN IF NOT EXISTS `tasa_iva` decimal(5,2) DEFAULT 19.00;
ALTER TABLE `table_facturas` ADD KEY IF NOT EXISTS `idx_facturas_orden_status` (`orden_id`, `status`);

-- ============================================================================
-- 15. SANEAMIENTO Y RECALCULO (para BDs existentes) -- CORREGIDO
-- ============================================================================
UPDATE `table_ordenes_servicio` os
SET os.`tasa_iva` = COALESCE((SELECT cs.`iva` FROM `table_company_settings` cs WHERE cs.`id` = 1), 0)
WHERE os.`tasa_iva` = 0;

UPDATE `table_orden_repuestos`
SET `subtotal` = ROUND(`precio_unitario` * `cantidad`, 2),
    `iva_monto` = CASE WHEN `aplica_iva` = 1
                       THEN ROUND((`precio_unitario` * `cantidad`) * (`iva_porcentaje` / 100), 2)
                       ELSE 0 END,
    `total` = ROUND(`precio_unitario` * `cantidad`, 2)
            + CASE WHEN `aplica_iva` = 1
                   THEN ROUND((`precio_unitario` * `cantidad`) * (`iva_porcentaje` / 100), 2)
                   ELSE 0 END;

UPDATE `table_ordenes_servicio` os
SET os.`subtotal_base` = COALESCE((
        SELECT SUM(r.`subtotal`) FROM `table_orden_repuestos` r WHERE r.`orden_id` = os.`id`
    ), 0),
    os.`iva_monto` = COALESCE((
        SELECT SUM(r.`iva_monto`) FROM `table_orden_repuestos` r WHERE r.`orden_id` = os.`id`
    ), 0),
    os.`total_repuestos` = COALESCE((
        SELECT SUM(r.`total`) FROM `table_orden_repuestos` r
        WHERE r.`orden_id` = os.`id` AND r.`tipo_item` = 'REPUESTO'
    ), 0),
    os.`total_mano_obra` = COALESCE((
        SELECT SUM(r.`total`) FROM `table_orden_repuestos` r
        WHERE r.`orden_id` = os.`id` AND r.`tipo_item` = 'MANO_OBRA'
    ), 0)
WHERE os.`id` > 0;

UPDATE `table_ordenes_servicio`
SET `total_general` = `total_repuestos` + `total_mano_obra`
WHERE `id` > 0;

UPDATE `table_facturas_detalle` d
INNER JOIN `table_facturas` f ON f.`id` = d.`factura_id`
SET d.`subtotal_linea` = ROUND(d.`precio_unitario` * d.`cantidad`, 2),
    d.`iva_monto` = CASE WHEN d.`aplica_iva` = 1
                         THEN ROUND((d.`precio_unitario` * d.`cantidad`) * (d.`iva_porcentaje` / 100), 2)
                         ELSE 0 END,
    d.`total_linea` = ROUND(d.`precio_unitario` * d.`cantidad`, 2)
                        + CASE WHEN d.`aplica_iva` = 1
                               THEN ROUND((d.`precio_unitario` * d.`cantidad`) * (d.`iva_porcentaje` / 100), 2)
                               ELSE 0 END
WHERE f.`status` = 'PENDIENTE';

UPDATE `table_facturas` f
SET f.`subtotal` = COALESCE((
        SELECT SUM(d.`subtotal_linea`) FROM `table_facturas_detalle` d WHERE d.`factura_id` = f.`id`
    ), 0),
    f.`iva_monto` = COALESCE((
        SELECT SUM(d.`iva_monto`) FROM `table_facturas_detalle` d WHERE d.`factura_id` = f.`id`
    ), 0)
WHERE f.`status` = 'PENDIENTE';

UPDATE `table_facturas`
SET `total` = `subtotal` + `iva_monto`,
    `saldo_pendiente` = (`subtotal` + `iva_monto`) - (`pago_efectivo` + `pago_transferencia`)
WHERE `status` = 'PENDIENTE';

SET FOREIGN_KEY_CHECKS = 1;