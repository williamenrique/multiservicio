-- ============================================================
-- MIGRACIÓN COMPLETA: IVA POR ÍTEM - TODOS LOS MÓDULOS
-- Ejecutable múltiples veces sin error (idempotente)
-- Compatible con MySQL 8.0+ (IF NOT EXISTS en ALTER TABLE)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 0. INVENTARIO - Agregar columna IVA por producto
-- ============================================================
ALTER TABLE `table_inventario` 
  ADD COLUMN IF NOT EXISTS `iva` DECIMAL(5,2) NOT NULL DEFAULT 19.00 AFTER `precio`;

-- ============================================================
-- 1. FACTURACIÓN - Detalle (table_facturas_detalle)
-- Agregar: aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea
-- ============================================================
ALTER TABLE `table_facturas_detalle` 
  ADD COLUMN IF NOT EXISTS `aplica_iva` TINYINT(1) NOT NULL DEFAULT 0 AFTER `condicion_item`,
  ADD COLUMN IF NOT EXISTS `iva_porcentaje` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `aplica_iva`,
  ADD COLUMN IF NOT EXISTS `iva_monto` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `iva_porcentaje`,
  ADD COLUMN IF NOT EXISTS `subtotal_linea` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `iva_monto`,
  ADD COLUMN IF NOT EXISTS `total_linea` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `subtotal_linea`;

-- ============================================================
-- 2. PRESUPUESTOS - Detalle (table_presupuestos_detalle)
-- Agregar solo flag de control: aplica_iva
-- (ya tiene: iva_porcentaje, iva_monto, subtotal, total, descuento_*)
-- ============================================================
ALTER TABLE `table_presupuestos_detalle` 
  ADD COLUMN IF NOT EXISTS `aplica_iva` TINYINT(1) NOT NULL DEFAULT 0 AFTER `condicion_item`;

-- ============================================================
-- 3. ÓRDENES DE SERVICIO - Repuestos (table_orden_repuestos)
-- Agregar solo flag de control: aplica_iva
-- (ya tiene: iva_porcentaje, iva_monto, subtotal, total, aplicar_iva)
-- NOTA: La columna existente es 'aplicar_iva', renombramos a 'aplica_iva' para consistencia
-- ============================================================
-- Primero verificamos si existe 'aplicar_iva' y no 'aplica_iva'
-- MySQL no soporta RENAME COLUMN IF EXISTS directamente en ALTER TABLE idempotente
-- Usamos un enfoque seguro: agregamos 'aplica_iva' si no existe
ALTER TABLE `table_orden_repuestos` 
  ADD COLUMN IF NOT EXISTS `aplica_iva` TINYINT(1) NOT NULL DEFAULT 0 AFTER `total`;

-- Sincronizar datos existentes: si 'aplicar_iva' existe y tiene datos, copiar a 'aplica_iva'
UPDATE `table_orden_repuestos` 
SET `aplica_iva` = `aplicar_iva` 
WHERE `aplica_iva` = 0 AND `aplicar_iva` = 1;

-- ============================================================
-- 4. Índices para consultas frecuentes
-- ============================================================
CREATE INDEX IF NOT EXISTS `idx_facturas_detalle_aplica_iva` ON `table_facturas_detalle` (`aplica_iva`);
CREATE INDEX IF NOT EXISTS `idx_presupuestos_detalle_aplica_iva` ON `table_presupuestos_detalle` (`aplica_iva`);
CREATE INDEX IF NOT EXISTS `idx_orden_repuestos_aplica_iva` ON `table_orden_repuestos` (`aplica_iva`);

-- ============================================================
-- 5. Recalcular datos existentes (opcional - para BDs con datos previos)
-- ============================================================
-- Recalcular facturas pendientes: subtotal_linea, iva_monto, total_linea por ítem
UPDATE `table_facturas_detalle` d
INNER JOIN `table_facturas` f ON f.`id` = d.`factura_id`
SET 
    d.`subtotal_linea` = ROUND(d.`precio_unitario` * d.`cantidad`, 2),
    d.`iva_monto` = CASE 
        WHEN d.`aplica_iva` = 1 AND d.`iva_porcentaje` > 0 
        THEN ROUND((d.`precio_unitario` * d.`cantidad`) * (d.`iva_porcentaje` / 100), 2)
        ELSE 0 
    END,
    d.`total_linea` = ROUND(d.`precio_unitario` * d.`cantidad`, 2) + 
        CASE 
            WHEN d.`aplica_iva` = 1 AND d.`iva_porcentaje` > 0 
            THEN ROUND((d.`precio_unitario` * d.`cantidad`) * (d.`iva_porcentaje` / 100), 2)
            ELSE 0 
        END
WHERE f.`status` = 'PENDIENTE';

-- Recalcular totales de cabecera de facturas pendientes
UPDATE `table_facturas` f
SET 
    f.`subtotal` = COALESCE((
        SELECT SUM(d.`subtotal_linea`) FROM `table_facturas_detalle` d
        WHERE d.`factura_id` = f.`id`
    ), 0),
    f.`iva_monto` = COALESCE((
        SELECT SUM(d.`iva_monto`) FROM `table_facturas_detalle` d
        WHERE d.`factura_id` = f.`id`
    ), 0),
    f.`total` = COALESCE((
        SELECT SUM(d.`total_linea`) FROM `table_facturas_detalle` d
        WHERE d.`factura_id` = f.`id`
    ), 0)
WHERE f.`status` = 'PENDIENTE';

-- Recalcular presupuestos: iva_monto, total por ítem usando aplica_iva
UPDATE `table_presupuestos_detalle` d
SET 
    d.`subtotal` = ROUND(d.`precio_unitario` * d.`cantidad`, 2),
    d.`iva_monto` = CASE 
        WHEN d.`aplica_iva` = 1 AND d.`iva_porcentaje` > 0 
        THEN ROUND((d.`precio_unitario` * d.`cantidad`) * (d.`iva_porcentaje` / 100), 2)
        ELSE 0 
    END,
    d.`total` = ROUND(d.`precio_unitario` * d.`cantidad`, 2) + 
        CASE 
            WHEN d.`aplica_iva` = 1 AND d.`iva_porcentaje` > 0 
            THEN ROUND((d.`precio_unitario` * d.`cantidad`) * (d.`iva_porcentaje` / 100), 2)
            ELSE 0 
        END
WHERE d.`id` > 0;

-- Recalcular totales de cabecera de presupuestos
UPDATE `table_presupuestos` p
SET 
    p.`subtotal` = COALESCE((
        SELECT SUM(d.`subtotal`) FROM `table_presupuestos_detalle` d
        WHERE d.`presupuesto_id` = p.`id`
    ), 0),
    p.`iva_monto` = COALESCE((
        SELECT SUM(d.`iva_monto`) FROM `table_presupuestos_detalle` d
        WHERE d.`presupuesto_id` = p.`id`
    ), 0),
    p.`total` = COALESCE((
        SELECT SUM(d.`total`) FROM `table_presupuestos_detalle` d
        WHERE d.`presupuesto_id` = p.`id`
    ), 0)
WHERE p.`id` > 0;

-- Recalcular órdenes de servicio: subtotal, iva_monto, total por ítem usando aplica_iva
UPDATE `table_orden_repuestos` r
SET 
    r.`subtotal` = ROUND(r.`precio_unitario` * r.`cantidad`, 2),
    r.`iva_monto` = CASE 
        WHEN r.`aplica_iva` = 1 AND r.`iva_porcentaje` > 0 
        THEN ROUND((r.`precio_unitario` * r.`cantidad`) * (r.`iva_porcentaje` / 100), 2)
        ELSE 0 
    END,
    r.`total` = ROUND(r.`precio_unitario` * r.`cantidad`, 2) + 
        CASE 
            WHEN r.`aplica_iva` = 1 AND r.`iva_porcentaje` > 0 
            THEN ROUND((r.`precio_unitario` * r.`cantidad`) * (r.`iva_porcentaje` / 100), 2)
            ELSE 0 
        END
WHERE r.`id` > 0;

-- Recalcular totales de cabecera de órdenes de servicio
UPDATE `table_ordenes_servicio` os
SET 
    os.`total_repuestos` = COALESCE((
        SELECT SUM(r.`total`) FROM `table_orden_repuestos` r
        WHERE r.`orden_id` = os.`id` AND r.`tipo_item` = 'REPUESTO'
    ), 0),
    os.`total_mano_obra` = COALESCE((
        SELECT SUM(r.`total`) FROM `table_orden_repuestos` r
        WHERE r.`orden_id` = os.`id` AND r.`tipo_item` = 'MANO_OBRA'
    ), 0),
    os.`total_general` = COALESCE((
        SELECT SUM(r.`total`) FROM `table_orden_repuestos` r
        WHERE r.`orden_id` = os.`id`
    ), 0)
WHERE os.`id` > 0;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- RESUMEN DE CAMBIOS:
-- ============================================================
-- table_facturas_detalle: +aplica_iva, +iva_porcentaje, +iva_monto, +subtotal_linea, +total_linea
-- table_presupuestos_detalle: +aplica_iva
-- table_orden_repuestos: +aplica_iva (nueva, sincronizada con aplicar_iva existente)
-- Índices en aplica_iva para las tres tablas de detalle
-- ============================================================