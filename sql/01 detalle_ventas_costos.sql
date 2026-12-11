-- 1. Crear la tabla auxiliar de costos históricos por detalle de venta
CREATE TABLE IF NOT EXISTS `detalle_ventas_costos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `detalle_venta_id` int(11) NOT NULL COMMENT 'FK a la tabla detalle_ventas (o ventas_detalle)',
  `producto_id` int(11) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `costo_unitario_real` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Costo del proveedor al momento de la venta',
  `precio_venta_unitario` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Precio al que se vendió',
  `ganancia_taller_unitaria` decimal(10,2) GENERATED ALWAYS AS (`precio_venta_unitario` - `costo_unitario_real`) STORED COMMENT 'Ganancia del taller por unidad',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_detalle_venta` (`detalle_venta_id`),
  KEY `idx_producto` (`producto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Migrar datos históricos (aproximación usando el costo actual del producto)
--    NOTA: Esto solo es una aproximación. Para datos exactos se necesitaría el historial de compras.
INSERT INTO `detalle_ventas_costos` (`detalle_venta_id`, `producto_id`, `cantidad`, `costo_unitario_real`, `precio_venta_unitario`)
SELECT 
    dv.id AS detalle_venta_id,
    dv.producto_id,
    dv.cantidad,
    IFNULL(p.costo, 0) AS costo_unitario_real, -- Usa el costo actual del producto como aproximación
    dv.precio_unitario AS precio_venta_unitario
FROM `detalle_ventas` dv
INNER JOIN `productos` p ON dv.producto_id = p.id
WHERE NOT EXISTS (
    SELECT 1 FROM `detalle_ventas_costos` dvc WHERE dvc.detalle_venta_id = dv.id
);