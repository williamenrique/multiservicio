-- ============================================================================
-- MIGRACIÓN COMPLETA: Órdenes de Servicio con Repuestos, Mano de Obra,
-- Aprobación de Cliente, Adjuntos y Cotizaciones Adicionales
-- v4.0 (2026-12-15)
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- 1. MODIFICACIONES A table_ordenes_servicio
-- ============================================================================

ALTER TABLE `table_ordenes_servicio`
  ADD COLUMN IF NOT EXISTS `es_ajustable` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Ajustable a cambios, 0 = Fija',
  ADD COLUMN IF NOT EXISTS `estado_aprobacion` enum('NO_REQUERIDA','PENDIENTE','ENVIADA','APROBADA','RECHAZADA','MODIFICADA') DEFAULT 'NO_REQUERIDA' COMMENT 'Estado de aprobación del cliente',
  ADD COLUMN IF NOT EXISTS `total_repuestos` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total de repuestos',
  ADD COLUMN IF NOT EXISTS `total_mano_obra` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total de mano de obra',
  ADD COLUMN IF NOT EXISTS `total_general` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total general (repuestos + mano de obra)',
  ADD COLUMN IF NOT EXISTS `fecha_aprobacion_cliente` datetime DEFAULT NULL COMMENT 'Fecha en que el cliente aprobó/rechazó',
  ADD COLUMN IF NOT EXISTS `aprobado_por_cliente` tinyint(1) DEFAULT NULL COMMENT '1 = Aprobado, 0 = Rechazado',
  ADD COLUMN IF NOT EXISTS `comentario_aprobacion` text DEFAULT NULL COMMENT 'Comentario del cliente al aprobar/rechazar',
  ADD COLUMN IF NOT EXISTS `cotizacion_adicional_activa_id` int(11) DEFAULT NULL COMMENT 'ID de cotización adicional activa',
  ADD COLUMN IF NOT EXISTS `ultima_cotizacion_enviada` datetime DEFAULT NULL COMMENT 'Fecha de última cotización enviada al cliente',
  ADD INDEX IF NOT EXISTS `idx_estado_aprobacion` (`estado_aprobacion`),
  ADD INDEX IF NOT EXISTS `idx_cotizacion_adicional` (`cotizacion_adicional_activa_id`);

-- ============================================================================
-- 2. NUEVA TABLA: Repuestos/Items de la Orden de Servicio
-- ============================================================================

CREATE TABLE IF NOT EXISTS `table_orden_repuestos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL COMMENT 'Referencia a table_inventario (NULL = repuesto manual)',
  `proveedor_id` varchar(50) DEFAULT NULL COMMENT 'Proveedor del repuesto',
  `descripcion` varchar(255) NOT NULL COMMENT 'Descripción del repuesto/servicio',
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `costo_unitario` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Costo para cálculo de margen',
  `condicion_item` enum('NUEVO','USADO','SERVICIO') DEFAULT 'NUEVO',
  `tipo_item` enum('REPUESTO','MANO_OBRA') NOT NULL DEFAULT 'REPUESTO' COMMENT 'Diferencia repuestos de mano de obra',
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `iva_porcentaje` decimal(5,2) DEFAULT 0.00,
  `iva_monto` decimal(15,2) DEFAULT 0.00,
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
  CONSTRAINT `table_orden_repuestos_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_orden_repuestos_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`) ON DELETE SET NULL,
  CONSTRAINT `table_orden_repuestos_ibfk_3` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 3. NUEVA TABLA: Adjuntos/Fotos de la Orden de Servicio
-- ============================================================================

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
  `subido_por_id` int(11) DEFAULT NULL COMMENT 'ID de usuario o cliente',
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `tipo` (`tipo`),
  KEY `subido_por_tipo` (`subido_por_tipo`),
  CONSTRAINT `table_orden_adjuntos_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `table_ordenes_servicio` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 4. NUEVA TABLA: Cotizaciones Adicionales (Reajustes de presupuesto)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `table_orden_cotizaciones_adicionales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `numero_cotizacion` varchar(30) NOT NULL COMMENT 'Formato: OS-{orden_id}-CA-{secuencial}',
  `motivo` text NOT NULL COMMENT 'Motivo del reajuste (hallazgo nuevo, daño adicional, etc.)',
  `descripcion_trabajos_nuevos` text NOT NULL COMMENT 'Detalle de lo que se montará/realizará',
  `total_repuestos_nuevos` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_mano_obra_nueva` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_adicional` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total de esta cotización adicional',
  `total_acumulado` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total orden + cotizaciones anteriores + esta',
  `estado` enum('BORRADOR','ENVIADA','APROBADA','RECHAZADA','EXPIRADA') DEFAULT 'BORRADOR',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_envio_cliente` datetime DEFAULT NULL,
  `fecha_respuesta_cliente` datetime DEFAULT NULL,
  `aprobado_por_cliente` tinyint(1) DEFAULT NULL,
  `comentario_cliente` text DEFAULT NULL,
  `usuario_creador_id` int(11) NOT NULL,
  `usuario_aprobador_id` int(11) DEFAULT NULL COMMENT 'Usuario que marca como aprobada en sistema',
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

-- ============================================================================
-- 5. NUEVA TABLA: Detalle de Cotizaciones Adicionales (Items)
-- ============================================================================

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
  `iva_porcentaje` decimal(5,2) DEFAULT 0.00,
  `iva_monto` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `orden_visual` int(11) DEFAULT 0,
  `notas` text DEFAULT NULL,
  `es_nuevo_hallazgo` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Item por hallazgo nuevo, 0 = Item original modificado',
  PRIMARY KEY (`id`),
  KEY `cotizacion_adicional_id` (`cotizacion_adicional_id`),
  KEY `producto_id` (`producto_id`),
  KEY `proveedor_id` (`proveedor_id`),
  CONSTRAINT `table_orden_cotizaciones_adicionales_detalle_ibfk_1` FOREIGN KEY (`cotizacion_adicional_id`) REFERENCES `table_orden_cotizaciones_adicionales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `table_orden_cotizaciones_adicionales_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `table_inventario` (`id`) ON DELETE SET NULL,
  CONSTRAINT `table_orden_cotizaciones_adicionales_detalle_ibfk_3` FOREIGN KEY (`proveedor_id`) REFERENCES `table_proveedores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 6. NUEVA TABLA: Adjuntos de Cotizaciones Adicionales (Fotos de daños nuevos)
-- ============================================================================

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

-- ============================================================================
-- 7. NUEVA TABLA: Historial de Aprobaciones (Trazabilidad completa)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `table_orden_aprobaciones_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `tipo_evento` enum('SOLICITUD_ENVIADA','APROBADA_CLIENTE','RECHAZADA_CLIENTE','MODIFICADA_MECANICO','COTIZACION_ENVIADA','COTIZACION_APROBADA','COTIZACION_RECHAZADA','APROBADA_SISTEMA','FACTURADA') NOT NULL,
  `estado_anterior` varchar(50) DEFAULT NULL,
  `estado_nuevo` varchar(50) NOT NULL,
  `usuario_tipo` enum('CLIENTE','MECANICO','SISTEMA') NOT NULL,
  `usuario_id` int(11) DEFAULT NULL COMMENT 'ID de usuario (mecánico) o cliente',
  `detalle` text DEFAULT NULL COMMENT 'Detalle del cambio: montos, items, comentarios',
  `montos_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'JSON con totales: repuestos, mano_obra, total',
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
-- 8. ACTUALIZAR table_emails: Agregar tipo ORDEN_SERVICIO_APROBACION y COTIZACION_ADICIONAL
-- ============================================================================

ALTER TABLE `table_emails` 
  MODIFY COLUMN `tipo` enum('FACTURA','PRESUPUESTO','NOTIFICACION','RECUPERACION','ORDEN_SERVICIO','ORDEN_SERVICIO_APROBACION','COTIZACION_ADICIONAL','PEDIDO_CATALOGO','RESUMEN_MENSUAL','ALERTA_PROVEEDOR','GARANTIA','OTRO') NOT NULL DEFAULT 'OTRO';

ALTER TABLE `table_email_templates` 
  MODIFY COLUMN `tipo` enum('FACTURA','PRESUPUESTO','NOTIFICACION','RECUPERACION','ORDEN_SERVICIO','ORDEN_SERVICIO_APROBACION','COTIZACION_ADICIONAL','PEDIDO_CATALOGO','RESUMEN_MENSUAL','ALERTA_PROVEEDOR','GARANTIA','OTRO') NOT NULL DEFAULT 'OTRO';

-- ============================================================================
-- 9. ACTUALIZAR table_facturas: Vincular con cotizaciones adicionales
-- ============================================================================

ALTER TABLE `table_facturas`
  ADD COLUMN IF NOT EXISTS `cotizacion_adicional_origen_id` int(11) DEFAULT NULL COMMENT 'Si la factura viene de una cotización adicional aprobada',
  ADD INDEX IF NOT EXISTS `idx_cotizacion_adicional_origen` (`cotizacion_adicional_origen_id`);

-- Agregar FK por separado (MariaDB no soporta ADD CONSTRAINT IF NOT EXISTS)
SET @fk_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
                  WHERE CONSTRAINT_SCHEMA = DATABASE() 
                  AND TABLE_NAME = 'table_facturas' 
                  AND CONSTRAINT_NAME = 'table_facturas_ibfk_5');
SET @sql = IF(@fk_exists = 0, 
    'ALTER TABLE `table_facturas` ADD CONSTRAINT `table_facturas_ibfk_5` FOREIGN KEY (`cotizacion_adicional_origen_id`) REFERENCES `table_orden_cotizaciones_adicionales` (`id`) ON DELETE SET NULL',
    'SELECT "FK table_facturas_ibfk_5 ya existe"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 10. INSERTAR PLANTILLAS DE EMAIL POR DEFECTO
-- ============================================================================

-- Plantilla: Solicitud de Aprobación de Orden de Servicio
INSERT IGNORE INTO `table_email_templates` (`nombre`, `tipo`, `asunto`, `cuerpo_html`, `variables_disponibles`, `activo`) VALUES
('Solicitud Aprobación Orden de Servicio', 'ORDEN_SERVICIO_APROBACION', 
 'Solicitud de Aprobación - Orden de Servicio #{orden_id}',
 '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
  <div style="background: linear-gradient(135deg, #1e3a5f 0%, #2c5f8a 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
    <h1 style="margin: 0; font-size: 24px;">📋 Solicitud de Aprobación</h1>
    <p style="margin: 10px 0 0; opacity: 0.9;">Orden de Servicio #{id_formateado}</p>
  </div>
  <div style="background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef; border-top: none;">
    <p>Hola <strong>{cliente_nombre}</strong>,</p>
    <p>Hemos preparado la <strong>Orden de Servicio</strong> para tu vehículo <strong>{placa}</strong> ({vehiculo}). Te solicitamos revisar y aprobar el presupuesto detallado a continuación:</p>
    
    <div style="background: white; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin: 20px 0;">
      <h3 style="margin-top: 0; color: #1e3a5f; border-bottom: 2px solid #28a745; padding-bottom: 10px;">📋 Detalle del Presupuesto</h3>
      <table style="width: 100%; border-collapse: collapse;">
        <thead>
          <tr style="background: #1e3a5f; color: white;">
            <th style="padding: 10px; text-align: left;">Concepto</th>
            <th style="padding: 10px; text-align: center;">Cant.</th>
            <th style="padding: 10px; text-align: right;">Precio Unit.</th>
            <th style="padding: 10px; text-align: right;">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          {items_html}
        </tbody>
        <tfoot>
          <tr style="background: #f8f9fa; font-weight: bold;">
            <td colspan="3" style="padding: 10px; text-align: right;">Total Repuestos:</td>
            <td style="padding: 10px; text-align: right;">${total_repuestos}</td>
          </tr>
          <tr style="background: #f8f9fa; font-weight: bold;">
            <td colspan="3" style="padding: 10px; text-align: right;">Total Mano de Obra:</td>
            <td style="padding: 10px; text-align: right;">${total_mano_obra}</td>
          </tr>
          <tr style="background: #28a745; color: white;">
            <td colspan="3" style="padding: 12px; text-align: right;">TOTAL GENERAL:</td>
            <td style="padding: 12px; text-align: right;">${total_general}</td>
          </tr>
        </tfoot>
      </table>
    </div>

    <p><strong>Observaciones:</strong> {observaciones}</p>
    <p><strong>Fecha estimada de entrega:</strong> {fecha_entrega_estimada}</p>
    <p><strong>Técnico asignado:</strong> {mecanico_nombre}</p>

    <div style="text-align: center; margin: 30px 0;">
      <a href="{url_aprobar}" style="background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; margin: 0 10px;">✅ APROBAR</a>
      <a href="{url_rechazar}" style="background: #dc3545; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; margin: 0 10px;">❌ RECHAZAR</a>
    </div>

    <p style="font-size: 12px; color: #6c757d; text-align: center;">Esta orden es <strong>{es_ajustable_texto}</strong>. Si durante el trabajo se detectan nuevos hallazgos, te enviaremos una cotización adicional para tu aprobación.</p>

    <hr style="border: none; border-top: 1px solid #dee2e6; margin: 20px 0;">
    <p style="font-size: 12px; color: #6c757d; text-align: center;">{empresa_nombre}<br>{empresa_telefono}<br>{empresa_direccion}</p>
  </div>
</body>
</html>',
 '["orden_id", "id_formateado", "cliente_nombre", "placa", "vehiculo", "items_html", "total_repuestos", "total_mano_obra", "total_general", "observaciones", "fecha_entrega_estimada", "mecanico_nombre", "url_aprobar", "url_rechazar", "es_ajustable_texto", "empresa_nombre", "empresa_telefono", "empresa_direccion"]', 1),

-- Plantilla: Confirmación de Aprobación
('Confirmación Aprobación Orden de Servicio', 'ORDEN_SERVICIO_APROBACION',
 '✅ Orden de Servicio #{orden_id} APROBADA',
 '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
  <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
    <h1 style="margin: 0; font-size: 24px;">✅ Orden Aprobada</h1>
    <p style="margin: 10px 0 0; opacity: 0.9;">Orden de Servicio #{id_formateado}</p>
  </div>
  <div style="background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef; border-top: none;">
    <p>Hola <strong>{cliente_nombre}</strong>,</p>
    <p>Tu <strong>Orden de Servicio #{id_formateado}</strong> para el vehículo <strong>{placa}</strong> ha sido <strong style="color: #28a745;">APROBADA</strong>.</p>
    <p>Nuestro equipo iniciará los trabajos según lo acordado. Te mantendremos informado sobre el progreso.</p>
    
    <div style="background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px; margin: 20px 0;">
      <p style="margin: 0; color: #155724;"><strong>Total Aprobado: ${total_general}</strong></p>
      <p style="margin: 5px 0 0; font-size: 14px; color: #155724;">Fecha de aprobación: {fecha_aprobacion}</p>
    </div>

    <hr style="border: none; border-top: 1px solid #dee2e6; margin: 20px 0;">
    <p style="font-size: 12px; color: #6c757d; text-align: center;">{empresa_nombre}<br>{empresa_telefono}</p>
  </div>
</body>
</html>',
 '["orden_id", "id_formateado", "cliente_nombre", "placa", "total_general", "fecha_aprobacion", "empresa_nombre", "empresa_telefono"]', 1),

-- Plantilla: Cotización Adicional (Reajuste)
('Cotización Adicional - Reajuste Orden de Servicio', 'COTIZACION_ADICIONAL',
 '🔧 Cotización Adicional - Orden de Servicio #{orden_id}',
 '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
  <div style="background: linear-gradient(135deg, #fd7e14 0%, #e85d04 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
    <h1 style="margin: 0; font-size: 24px;">🔧 Cotización Adicional</h1>
    <p style="margin: 10px 0 0; opacity: 0.9;">Orden de Servicio #{id_formateado} - Cotización #{cotizacion_numero}</p>
  </div>
  <div style="background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef; border-top: none;">
    <p>Hola <strong>{cliente_nombre}</strong>,</p>
    <p>Durante la revisión/ejecución de los trabajos en tu vehículo <strong>{placa}</strong> ({vehiculo}), hemos detectado <strong>nuevos hallazgos</strong> que requieren tu aprobación:</p>

    <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin: 20px 0;">
      <p style="margin: 0; color: #856404;"><strong>Motivo:</strong> {motivo}</p>
    </div>

    <h3 style="color: #1e3a5f; border-bottom: 2px solid #fd7e14; padding-bottom: 10px;">📋 Trabajos Adicionales Requeridos</h3>
    <table style="width: 100%; border-collapse: collapse;">
      <thead>
        <tr style="background: #fd7e14; color: white;">
          <th style="padding: 10px; text-align: left;">Concepto</th>
          <th style="padding: 10px; text-align: center;">Cant.</th>
          <th style="padding: 10px; text-align: right;">Precio Unit.</th>
          <th style="padding: 10px; text-align: right;">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        {items_nuevos_html}
      </tbody>
      <tfoot>
        <tr style="background: #f8f9fa; font-weight: bold;">
          <td colspan="3" style="padding: 10px; text-align: right;">Total Repuestos Nuevos:</td>
          <td style="padding: 10px; text-align: right;">${total_repuestos_nuevos}</td>
        </tr>
        <tr style="background: #f8f9fa; font-weight: bold;">
          <td colspan="3" style="padding: 10px; text-align: right;">Total Mano de Obra Nueva:</td>
          <td style="padding: 10px; text-align: right;">${total_mano_obra_nueva}</td>
        </tr>
        <tr style="background: #fd7e14; color: white;">
          <td colspan="3" style="padding: 12px; text-align: right;">TOTAL ADICIONAL:</td>
          <td style="padding: 12px; text-align: right;">${total_adicional}</td>
        </tr>
        <tr style="background: #1e3a5f; color: white;">
          <td colspan="3" style="padding: 12px; text-align: right;">TOTAL ACUMULADO (Orden + Adicionales):</td>
          <td style="padding: 12px; text-align: right;">${total_acumulado}</td>
        </tr>
      </tfoot>
    </table>

    <div style="text-align: center; margin: 30px 0;">
      <a href="{url_aprobar}" style="background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; margin: 0 10px;">✅ APROBAR ADICIONAL</a>
      <a href="{url_rechazar}" style="background: #dc3545; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; margin: 0 10px;">❌ RECHAZAR</a>
    </div>

    <p style="font-size: 12px; color: #6c757d; text-align: center;">Adjuntamos fotos de los daños/hallazgos encontrados para tu referencia.</p>

    <hr style="border: none; border-top: 1px solid #dee2e6; margin: 20px 0;">
    <p style="font-size: 12px; color: #6c757d; text-align: center;">{empresa_nombre}<br>{empresa_telefono}<br>{empresa_direccion}</p>
  </div>
</body>
</html>',
 '["orden_id", "id_formateado", "cotizacion_numero", "cliente_nombre", "placa", "vehiculo", "motivo", "items_nuevos_html", "total_repuestos_nuevos", "total_mano_obra_nueva", "total_adicional", "total_acumulado", "url_aprobar", "url_rechazar", "empresa_nombre", "empresa_telefono", "empresa_direccion"]', 1),

-- Plantilla: Confirmación Cotización Adicional Aprobada
('Confirmación Cotización Adicional Aprobada', 'COTIZACION_ADICIONAL',
 '✅ Cotización Adicional APROBADA - Orden #{orden_id}',
 '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
  <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
    <h1 style="margin: 0; font-size: 24px;">✅ Cotización Adicional Aprobada</h1>
    <p style="margin: 10px 0 0; opacity: 0.9;">Orden de Servicio #{id_formateado}</p>
  </div>
  <div style="background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef; border-top: none;">
    <p>Hola <strong>{cliente_nombre}</strong>,</p>
    <p>Has aprobado la <strong>Cotización Adicional #{cotizacion_numero}</strong> para tu vehículo <strong>{placa}</strong>.</p>
    <p>Los trabajos adicionales se agregarán a tu Orden de Servicio y se procederá a su ejecución.</p>
    
    <div style="background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px; margin: 20px 0;">
      <p style="margin: 0; color: #155724;"><strong>Total Adicional Aprobado: ${total_adicional}</strong></p>
      <p style="margin: 5px 0 0; font-size: 14px; color: #155724;">Total acumulado de la orden: ${total_acumulado}</p>
      <p style="margin: 5px 0 0; font-size: 14px; color: #155724;">Fecha de aprobación: {fecha_aprobacion}</p>
    </div>

    <hr style="border: none; border-top: 1px solid #dee2e6; margin: 20px 0;">
    <p style="font-size: 12px; color: #6c757d; text-align: center;">{empresa_nombre}<br>{empresa_telefono}</p>
  </div>
</body>
</html>',
 '["orden_id", "id_formateado", "cotizacion_numero", "cliente_nombre", "placa", "total_adicional", "total_acumulado", "fecha_aprobacion", "empresa_nombre", "empresa_telefono"]', 1);

-- ============================================================================
-- 11. ACTUALIZAR VERSION DEL ESQUEMA
-- ============================================================================

UPDATE `table_system_flags` SET `valor` = '4.0' WHERE `clave` = 'schema_version';

SET FOREIGN_KEY_CHECKS = 1;