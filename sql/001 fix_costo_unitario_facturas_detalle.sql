-- ============================================================================
-- FIX COSTO UNITARIO HISTÓRICO EN table_facturas_detalle
-- Fecha: 2026-12-11
--
-- Problema: BillingService::obtenerUltimoCostoProveedor() consultaba
-- v.proveedor_id en table_facturas (columna inexistente), por lo que
-- SIEMPRE devolvía 0 y todos los repuestos se guardaban con
-- costo_unitario = 0.00. Esto inflaba la "ganancia del taller" en el
-- reporte de Ganancias por Producto.
--
-- Solución: recalcular costo_unitario con el último costo de compra real:
--   1. table_compras_detalle del mismo producto + mismo proveedor.
--   2. table_compras_detalle del mismo producto (cualquier proveedor).
--   3. table_inventario.costo_promedio.
--   4. table_inventario.ultimo_costo.
-- Solo se actualizan filas con producto_id NOT NULL y costo_unitario <= 0,
-- para no tocar servicios ni datos ya correctos.
--
-- ⚠️ HAZ UN BACKUP ANTES DE EJECUTAR EN PRODUCCIÓN.
-- ============================================================================

START TRANSACTION;

-- PASO 1: Ver cuántas filas están en 0 (solo informativo)
SELECT COUNT(*) AS filas_en_cero
FROM table_facturas_detalle
WHERE producto_id IS NOT NULL AND (costo_unitario IS NULL OR costo_unitario <= 0);

-- PASO 2: Actualizar con el último costo del MISMO proveedor
UPDATE table_facturas_detalle vd
INNER JOIN (
    SELECT cd.producto_id, c.proveedor_id, cd.costo_unitario
    FROM table_compras_detalle cd
    INNER JOIN table_compras c ON c.id = cd.compra_id
    INNER JOIN (
        SELECT cd2.producto_id, c2.proveedor_id, MAX(c2.fecha) AS max_fecha
        FROM table_compras_detalle cd2
        INNER JOIN table_compras c2 ON c2.id = cd2.compra_id
        WHERE c2.status IN ('PENDIENTE','PAGADO')
          AND cd2.costo_unitario > 0
        GROUP BY cd2.producto_id, c2.proveedor_id
    ) ult ON ult.producto_id = cd.producto_id
         AND ult.proveedor_id = c.proveedor_id
         AND ult.max_fecha = c.fecha
    WHERE c.status IN ('PENDIENTE','PAGADO')
      AND cd.costo_unitario > 0
) prov ON prov.producto_id = vd.producto_id
      AND prov.proveedor_id = vd.proveedor_id
SET vd.costo_unitario = prov.costo_unitario
WHERE vd.producto_id IS NOT NULL
  AND (vd.costo_unitario IS NULL OR vd.costo_unitario <= 0)
  AND vd.proveedor_id IS NOT NULL;

-- PASO 3: Actualizar con el último costo de CUALQUIER proveedor
UPDATE table_facturas_detalle vd
INNER JOIN (
    SELECT cd.producto_id, cd.costo_unitario
    FROM table_compras_detalle cd
    INNER JOIN table_compras c ON c.id = cd.compra_id
    INNER JOIN (
        SELECT cd2.producto_id, MAX(c2.fecha) AS max_fecha
        FROM table_compras_detalle cd2
        INNER JOIN table_compras c2 ON c2.id = cd2.compra_id
        WHERE c2.status IN ('PENDIENTE','PAGADO')
          AND cd2.costo_unitario > 0
        GROUP BY cd2.producto_id
    ) ult ON ult.producto_id = cd.producto_id
         AND ult.max_fecha = c.fecha
    WHERE c.status IN ('PENDIENTE','PAGADO')
      AND cd.costo_unitario > 0
) gen ON gen.producto_id = vd.producto_id
SET vd.costo_unitario = gen.costo_unitario
WHERE vd.producto_id IS NOT NULL
  AND (vd.costo_unitario IS NULL OR vd.costo_unitario <= 0);

-- PASO 4: Fallback a costo_promedio del inventario
UPDATE table_facturas_detalle vd
INNER JOIN table_inventario i ON i.id = vd.producto_id
SET vd.costo_unitario = i.costo_promedio
WHERE vd.producto_id IS NOT NULL
  AND (vd.costo_unitario IS NULL OR vd.costo_unitario <= 0)
  AND i.costo_promedio > 0;

-- PASO 5: Fallback a ultimo_costo del inventario
UPDATE table_facturas_detalle vd
INNER JOIN table_inventario i ON i.id = vd.producto_id
SET vd.costo_unitario = i.ultimo_costo
WHERE vd.producto_id IS NOT NULL
  AND (vd.costo_unitario IS NULL OR vd.costo_unitario <= 0)
  AND i.ultimo_costo > 0;

-- PASO 6: Verificación final
SELECT 
    COUNT(*) AS total_items_producto,
    SUM(CASE WHEN costo_unitario <= 0 THEN 1 ELSE 0 END) AS aun_en_cero,
    SUM(CASE WHEN costo_unitario > 0 THEN 1 ELSE 0 END) AS ya_corregidos
FROM table_facturas_detalle
WHERE producto_id IS NOT NULL;

COMMIT;

-- ============================================================================
-- FIN DEL SCRIPT
-- ============================================================================