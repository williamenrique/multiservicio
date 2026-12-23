-- Migración: Agregar columnas de IVA por ítem a tablas de detalle
-- Esta migración es idempotente y agrega columnas si no existen.
-- Basado en el patrón ya usado en Órdenes de Servicio.

-- 1. table_facturas_detalle - Agregar aplica_iva, subtotal_linea, total_linea
-- Estas columnas ya pueden existir en algunos entornos, por lo que usamos IF NOT EXISTS o alter table
ALTER TABLE table_facturas_detalle ADD COLUMN IF NOT EXISTS aplica_iva TINYINT(1) NOT NULL DEFAULT 0 AFTER condicion_item;
ALTER TABLE table_facturas_detalle ADD COLUMN IF NOT EXISTS subtotal_linea DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER aplica_iva;
ALTER TABLE table_facturas_detalle ADD COLUMN IF NOT EXISTS total_linea DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER subtotal_linea;

-- 2. table_presupuestos_detalle - Agregar aplica_iva, subtotal_linea, total_linea
ALTER TABLE table_presupuestos_detalle ADD COLUMN IF NOT EXISTS aplica_iva TINYINT(1) NOT NULL DEFAULT 0 AFTER condicion_item;
ALTER TABLE table_presupuestos_detalle ADD COLUMN IF NOT EXISTS subtotal_linea DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER aplica_iva;
ALTER TABLE table_presupuestos_detalle ADD COLUMN IF NOT EXISTS total_linea DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER subtotal_linea;

-- 3. table_orden_repuestos - Agregar aplica_iva (la tabla ya tiene iva_porcentaje, iva_monto, subtotal, total)
-- Los ítems de repuestos en Órdenes de Servicio ya registran IVA por línea en la tabla de detalle.
-- Agregamos el flag aplica_iva para control per-item consistente con Facturación y Presupuestos.
ALTER TABLE table_orden_repuestos ADD COLUMN IF NOT EXISTS aplica_iva TINYINT(1) NOT NULL DEFAULT 0 AFTER total_linea;

-- 4. table_orden_repuestos (cabecera) - Asegurar que tenga las columnas de resumen
-- Estas columnas deberían ya existir, pero las agregamos por si acaso
ALTER TABLE table_orden_repuestos ADD COLUMN IF NOT EXISTS subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER costo_unitario;
ALTER TABLE table_orden_repuestos ADD COLUMN IF NOT EXISTS iva_monto DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER subtotal;
ALTER TABLE table_orden_repuestos ADD COLUMN IF NOT EXISTS total DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER iva_monto;

-- 5. table_presupuestos (cabecera) - Asegurar que tenga las columnas de resumen
ALTER TABLE table_presupuestos ADD COLUMN IF NOT EXISTS subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER cliente_direccion;
ALTER TABLE table_presupuestos ADD COLUMN IF NOT EXISTS iva_monto DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER subtotal;
ALTER TABLE table_presupuestos ADD COLUMN IF NOT EXISTS total DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER iva_monto;

-- 6. table_facturas (cabecera) - Verificar columnas existentes
-- table_facturas ya tiene: subtotal, iva_monto, total por la estructura existente

-- Resumen: Las columnas agregadas permiten el control per-item de IVA:
-- - aplica_iva: Flag (0=NO, 1=SI) para activar/desactivar IVA en cada ítem
-- - iva_porcentaje: Porcentaje precargado desde catálogo (ej. 19.00)
-- - iva_monto: Monto de IVA calculado para el ítem
-- - subtotal_linea: subtotal del ítem (cantidad * precio_unitario)
-- - total_linea: total del ítem (subtotal_linea + iva_monto)

-- NOTA: Ejecutar este script una vez. Si las columnas ya existen, el IF NOT EXISTS
-- evitará errores. Para MySQL 8.0+, IF NOT EXISTS en ALTER TABLE está soportado.
-- Para versiones anteriores, puede ser necesario crear las tablas desde cero o
-- usar bloques try/catch en la aplicación PHP.