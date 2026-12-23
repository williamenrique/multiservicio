# Instruccion Completa: IVA por Item (Articulo/Servicio) en Facturacion, Presupuestos, Venta de Repuestos y Ordenes de Servicio

## Estado Actual (Diagnostico)

### Tablas de Base de Datos

| Tabla | Estado Actual | Columnas IVA Existentes | Columnas Faltantes |
|-------|--------------|------------------------|-------------------|
| `table_facturas_detalle` | INCOMPLETO | `condicion_item`, `costo_unitario` | `aplica_iva`, `iva_porcentaje`, `iva_monto`, `subtotal_linea`, `total_linea` |
| `table_presupuestos_detalle` | PARCIAL | `iva_porcentaje`, `iva_monto`, `subtotal`, `total`, `descuento_*` | `aplica_iva` (flag de control) |
| `table_orden_repuestos` | PARCIAL | `iva_porcentaje`, `iva_monto`, `subtotal`, `total` | `aplica_iva` (flag de control) |
| `table_facturas` (cabecera) | COMPLETO | `subtotal`, `iva_monto`, `total`, `iva_activo`, `tasa_iva` | - |
| `table_presupuestos` (cabecera) | COMPLETO | `subtotal`, `iva_monto`, `total`, `iva_activo`, `tasa_iva` | - |
| `table_ordenes_servicio` (cabecera) | COMPLETO | `total_repuestos`, `total_mano_obra`, `total_general` | - |

### Modulos Frontend

| Modulo | Estado IVA | Problema Principal |
|--------|-----------|-------------------|
| **Facturacion** (`facturacion/index.php`) | SOLO GLOBAL | Checkbox global `pos-iva-toggle`, no per-item |
| **Presupuestos** (`presupuesto/index.php`) | MIXTO | Checkbox global en modal + columnas per-item sin flag `aplica_iva` |
| **Venta Repuestos** (`venta/index.php`) | SOLO GLOBAL | Checkbox global `pos-iva-toggle`, no per-item |
| **Ordenes de Servicio** (`taller/nueva_orden.php`) | PARCIAL | Checkbox `item_aplicar_iva` por item pero hardcoded a tasa empresa, no desde BD |

### JavaScript Existente
- `assets/js/iva-item.js` - Modulo base de calculo (BIEN DISENADO)
- `assets/js/facturacion-per-item.js` - Extension para facturacion (NO INTEGRADA COMPLETAMENTE)
- `assets/js/facturacion.js` - Logica principal facturacion (usa IVA global)
- `assets/js/taller_nueva_orden.js` - Logica OS (checkbox per-item pero tasa fija)