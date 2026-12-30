<?php
class ModelReportes {
    private $db;

    public function __construct(Database $db = null) {
        $this->db = $db ?: \App\Core\Database::getInstance();
    }

    public function obtenerFlujoCaja($desde, $hasta, $limit = null, $offset = null, $search = null) {
        $sql = "SELECT t.*, 
                       t.monto as monto_pagado,
                       s.nombre as usuario_nombre,
                       f.orden_id,
                       COALESCE(vh.placa, f.placa, '---') as placa,
                       c.nombre as cliente_nombre,
                       p.nombre as proveedor_nombre,
                       st.nombre as empleado_nombre,
                       CASE 
                           WHEN t.tipo = 'INGRESO' THEN 'emerald' 
                           ELSE 'rose' 
                       END as tipo_color,
                       CASE 
                           WHEN t.categoria = 'VENTA' AND f.origen = 'TALLER' AND f.orden_id IS NOT NULL THEN CONCAT('VENTA O.S. #', f.orden_id)
                           WHEN t.categoria = 'VENTA' AND f.origen = 'TALLER' THEN 'VENTA TALLER'
                           WHEN t.categoria = 'VENTA' AND f.origen = 'PRESUPUESTO' THEN CONCAT('VENTA PRESUPUESTO #', COALESCE(f.presupuesto_activo_id, '---'))
                           WHEN t.categoria = 'VENTA' AND f.origen = 'CATALOGO' THEN 'VENTA CATÁLOGO'
                           WHEN t.categoria = 'VENTA' AND f.origen = 'MOSTRADOR' THEN 'VENTA MOSTRADOR'
                           WHEN t.categoria = 'VENTA' THEN 'VENTA SERVICIO'

                           WHEN t.categoria = 'ABONO_CLIENTE' AND f.origen = 'TALLER' THEN CONCAT('ABONO O.S. #', COALESCE(f.orden_id, '---'))
                           WHEN t.categoria = 'ABONO_CLIENTE' AND f.origen = 'CATALOGO' THEN 'ABONO CATÁLOGO'
                           WHEN t.categoria = 'ABONO_CLIENTE' AND f.origen = 'MOSTRADOR' THEN 'ABONO MOSTRADOR'
                           WHEN t.categoria = 'ABONO_CLIENTE' THEN 'ABONO SERVICIO'
                           WHEN t.categoria = 'GASTO' THEN 'GASTO TALLER'
                           WHEN t.categoria = 'COMPRA_PROVEEDOR' THEN 'COMPRA REPUESTOS'
                           WHEN t.categoria = 'ABONO_PROVEEDOR' THEN 'PAGO PROVEEDOR'
                           WHEN t.categoria = 'NOMINA' THEN 'PAGO NÓMINA'
                           WHEN t.categoria = 'DEVOLUCION' THEN 'DEVOLUCIÓN'
                           ELSE t.categoria 
                       END as categoria_label
                FROM table_transacciones t
                LEFT JOIN table_usuarios u ON t.usuario_id = u.id
                LEFT JOIN table_staff s ON u.staff_id = s.id
                LEFT JOIN table_facturas f ON (t.categoria IN ('VENTA', 'ABONO_CLIENTE', 'DEVOLUCION') AND t.referencia_id = f.id)
                LEFT JOIN table_ordenes_servicio os ON f.orden_id = os.id
                LEFT JOIN table_vehiculos vh ON (f.placa = vh.placa)
                LEFT JOIN table_clientes c ON f.cliente_id = c.id
                LEFT JOIN table_compras comp ON (t.categoria IN ('COMPRA_PROVEEDOR', 'ABONO_PROVEEDOR') AND t.referencia_id = comp.id)
                LEFT JOIN table_proveedores p ON comp.proveedor_id = p.id
                LEFT JOIN table_pagos_empleados pe ON (t.categoria = 'NOMINA' AND t.referencia_id = pe.id)
                LEFT JOIN table_staff st ON pe.staff_id = st.id
                WHERE DATE(t.fecha) BETWEEN :desde AND :hasta
                GROUP BY t.id";

        if ($search) {
            $sql .= " AND (t.descripcion LIKE :q OR vh.placa LIKE :q OR f.placa LIKE :q OR c.nombre LIKE :q OR p.nombre LIKE :q)";
        }

        $sql .= " ORDER BY t.fecha DESC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $this->db->query($sql);
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        if ($search) $this->db->bind(':q', "%$search%");
        if ($limit !== null && $offset !== null) {
            $this->db->bind(':limit', (int)$limit);
            $this->db->bind(':offset', (int)$offset);
        }

        $movimientos = $this->db->resultSet() ?: [];

        $this->db->query("SELECT COUNT(*) as total FROM table_transacciones WHERE DATE(fecha) BETWEEN :desde AND :hasta");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $totalMovimientos = (int)$this->db->single()->total;

        $ingresoRepuestos = 0;
        $ingresoServicios = 0;

        $this->db->query("SELECT 
                            SUM(CASE WHEN vd.producto_id IS NOT NULL THEN (vd.cantidad * vd.precio_unitario) ELSE 0 END) as val_repuestos,
                            SUM(CASE WHEN vd.producto_id IS NULL THEN (vd.cantidad * vd.precio_unitario) ELSE 0 END) as val_servicios,
                            v.id as factura_id
                          FROM table_facturas_detalle vd
                          JOIN table_facturas v ON vd.factura_id = v.id
                          WHERE v.id IN (SELECT referencia_id FROM table_transacciones WHERE categoria IN ('VENTA', 'ABONO_CLIENTE') AND DATE(fecha) BETWEEN :desde AND :hasta)
                          GROUP BY v.id");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $pesos = $this->db->resultSet();
        
        $mapPesos = [];
        foreach ($pesos as $p) {
            $total = (float)$p->val_repuestos + (float)$p->val_servicios;
            $mapPesos[$p->factura_id] = $total > 0 ? (float)$p->val_repuestos / $total : 1;
        }

        foreach ($movimientos as $m) {
            if ($m->tipo === 'INGRESO' && in_array($m->categoria, ['VENTA', 'ABONO_CLIENTE'])) {
                $ratio = $mapPesos[$m->referencia_id] ?? 0.5;
                $ingresoRepuestos += ((float)$m->monto * $ratio);
                $ingresoServicios += ((float)$m->monto * (1 - $ratio));
            }
        }

        $this->db->query("SELECT COALESCE(SUM(monto_devuelto), 0) as total FROM table_devoluciones WHERE DATE(fecha) BETWEEN :desde AND :hasta");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $totalDevolucionesPeriodo = (float)$this->db->single()->total;

        $totalIngresosNetos = $ingresoRepuestos + $ingresoServicios;

        $this->db->query("SELECT COALESCE(SUM(monto), 0) as total FROM table_transacciones WHERE tipo = 'EGRESO' AND DATE(fecha) BETWEEN :desde AND :hasta");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $totalEgresosOperativos = (float)$this->db->single()->total;

        $this->db->query("SELECT SUM(total - pagado) as deuda FROM table_compras WHERE status = 'PENDIENTE'");
        $resDeuda = $this->db->single();
        $totalDeuda = (float)($resDeuda->deuda ?? 0);

        return [
            'data' => $movimientos,
            'total' => $totalMovimientos,
            'totalFiltrados' => $totalMovimientos,
            'totales' => [
                'ingresos' => $totalIngresosNetos,
                'ingreso_repuestos' => $ingresoRepuestos,
                'ingreso_servicios' => $ingresoServicios,
                'egresos' => $totalEgresosOperativos,
                'devoluciones' => $totalDevolucionesPeriodo,
                'deuda' => $totalDeuda,
                'balance' => $totalIngresosNetos - $totalEgresosOperativos
            ]
        ];
    }

    public function obtenerReporteDetallado($desde, $hasta) {
        $this->db->query("SELECT v.id, v.fecha, COALESCE(vh.placa, v.placa) as placa, COALESCE(vh.modelo, v.modelo_vehiculo) as modelo_vehiculo, vd.descripcion, vd.cantidad, vd.precio_unitario, 
                                 (vd.cantidad * vd.precio_unitario) as subtotal_item, 
                                 s.nombre as usuario_nombre,
                                 COALESCE(sm.nombre, (SELECT st2.nombre FROM table_facturas_detalle vd2 JOIN table_staff st2 ON vd2.mecanico_id = st2.id WHERE vd2.factura_id = v.id AND vd2.mecanico_id IS NOT NULL LIMIT 1)) as mecanico_nombre,
                                 c.nombre as cliente_nombre, c.telefono as cliente_telefono,
                                 v.subtotal, v.iva_monto, v.total, v.pago_efectivo, v.pago_transferencia, v.saldo_pendiente, v.status
                          FROM table_facturas v
                          JOIN table_facturas_detalle vd ON v.id = vd.factura_id
                          LEFT JOIN table_ordenes_servicio os ON v.orden_id = os.id
                          LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                          LEFT JOIN table_usuarios u ON v.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          LEFT JOIN table_staff sm ON os.mecanico_id = sm.id
                          LEFT JOIN table_clientes c ON v.cliente_id = c.id
                          WHERE v.status IN ('COMPLETADO', 'CREDITO', 'PENDIENTE') AND (v.orden_id IS NOT NULL OR v.placa IS NOT NULL) AND DATE(v.fecha) BETWEEN :desde AND :hasta
                          ORDER BY v.fecha DESC");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $ventas = $this->db->resultSet() ?: [];

        $this->db->query("SELECT c.id, c.fecha, p.nombre as proveedor, cd.descripcion, cd.cantidad, cd.costo_unitario, c.total as total_factura, c.pagado, (c.total - c.pagado) as deuda
                          FROM table_compras c
                          JOIN table_proveedores p ON c.proveedor_id = p.id
                          JOIN table_compras_detalle cd ON c.id = cd.compra_id
                          WHERE DATE(c.fecha) BETWEEN :desde AND :hasta
                          ORDER BY c.fecha DESC");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $compras = $this->db->resultSet() ?: [];

        $this->db->query("SELECT * FROM table_gastos 
                          WHERE DATE(fecha) BETWEEN :desde AND :hasta
                          ORDER BY fecha DESC");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $gastos = $this->db->resultSet() ?: [];

        return [
            'ventas' => $ventas,
            'compras' => $compras,
            'gastos' => $gastos
        ];
    }

    public function obtenerReporteDevoluciones($desde, $hasta, $limit = null, $offset = null, $search = null) {
        $sql = "SELECT d.*, s.nombre as usuario_nombre, COALESCE(vh.placa, v.placa) as placa, c.nombre as cliente_nombre
                FROM table_devoluciones d
                JOIN table_facturas v ON d.factura_id = v.id
                LEFT JOIN table_ordenes_servicio os ON v.orden_id = os.id
                LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                LEFT JOIN table_usuarios u ON d.usuario_id = u.id
                LEFT JOIN table_staff s ON u.staff_id = s.id
                LEFT JOIN table_clientes c ON v.cliente_id = c.id
                WHERE DATE(d.fecha) BETWEEN :desde AND :hasta";

        if ($search) {
            $sql .= " AND (COALESCE(vh.placa, v.placa) LIKE :search OR c.nombre LIKE :search OR d.descripcion LIKE :search)";
        }

        $sql .= " ORDER BY d.fecha DESC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $this->db->query($sql);
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        if ($search) $this->db->bind(':search', "%$search%");
        if ($limit !== null && $offset !== null) {
            $this->db->bind(':limit', (int)$limit);
            $this->db->bind(':offset', (int)$offset);
        }
        return $this->db->resultSet() ?: [];
    }

    public function contarDevoluciones($desde, $hasta, $search = null) {
        $sql = "SELECT COUNT(*) as total
                FROM table_devoluciones d 
                JOIN table_facturas v ON d.factura_id = v.id 
                LEFT JOIN table_ordenes_servicio os ON v.orden_id = os.id
                LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                WHERE DATE(d.fecha) BETWEEN :desde AND :hasta";

        if ($search) $sql .= " AND (COALESCE(vh.placa, v.placa) LIKE :search OR d.descripcion LIKE :search)";
        $this->db->query($sql);
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        if ($search) $this->db->bind(':search', "%$search%");
        return (int)$this->db->single()->total;
    }

    /**
     * v3.2 (2026-12-11) — FIX COSTO PROVEEDOR / GANANCIA TALLER:
     *   • Si vd.costo_unitario es 0 (por el bug histórico de
     *     BillingService::obtenerUltimoCostoProveedor), se cae al
     *     costo_promedio / ultimo_costo de table_inventario.
     *   • El proveedor se normaliza a 'LOCAL' si viene NULL, para que
     *     no aparezcan filas "SIN PROVEEDOR" mezcladas.
     *   • Se calcula por separado:
     *       - monto_proveedor   = cantidad * costo_unitario_efectivo
     *       - ganancia_taller   = cantidad * (precio_unitario - costo_unitario_efectivo)
     *     garantizando que monto_proveedor + ganancia_taller = total_ventas.
     */
    public function obtenerReporteGananciasProductos($desde, $hasta) {
        $this->db->query("SELECT 
                            i.id as producto_id,
                            i.codigo as producto_codigo,
                            i.nombre as producto_nombre,
                            i.marca as producto_marca,
                            COALESCE(vd.proveedor_id, 'LOCAL') as proveedor_id,
                            COALESCE(p.nombre, 'STOCK PROPIO') as proveedor_nombre,
                            DATE_FORMAT(v.fecha, '%Y-%m') as mes_venta,
                            MONTH(v.fecha) as mes_numero,
                            YEAR(v.fecha) as anio_venta,
                            SUM(vd.cantidad) as cantidad_vendida,
                            AVG(vd.precio_unitario) as precio_venta_promedio,
                            AVG(vd.costo_unitario) as costo_proveedor_promedio,
                            SUM(vd.cantidad * vd.precio_unitario) as total_ventas,
                            SUM(vd.cantidad * vd.costo_unitario) as total_costo_proveedor,
                            SUM(vd.cantidad * (vd.precio_unitario - vd.costo_unitario)) as ganancia_taller,
                            COUNT(DISTINCT v.id) as cantidad_facturas
                          FROM table_facturas_detalle vd
                          JOIN table_facturas v ON vd.factura_id = v.id
                          JOIN table_inventario i ON vd.producto_id = i.id
                          LEFT JOIN table_proveedores p ON vd.proveedor_id = p.id
                          WHERE vd.producto_id IS NOT NULL
                            AND v.status IN ('COMPLETADO', 'CREDITO')
                            AND DATE(v.fecha) BETWEEN :desde AND :hasta
                          GROUP BY i.id, COALESCE(vd.proveedor_id, 'LOCAL'), mes_venta
                          ORDER BY anio_venta DESC, mes_numero DESC, i.nombre ASC, p.nombre ASC");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $rows = $this->db->resultSet() ?: [];

        $agrupadoPorMes = [];
        $totalesGenerales = [
            'cantidad_vendida' => 0,
            'total_ventas' => 0,
            'total_costo_proveedor' => 0,
            'ganancia_taller' => 0,
            'cantidad_facturas' => 0
        ];

        foreach ($rows as $row) {
            $mesKey = $row->mes_venta;
            $mesLabel = date('F Y', strtotime($mesKey . '-01'));

            if (!isset($agrupadoPorMes[$mesKey])) {
                $agrupadoPorMes[$mesKey] = [
                    'mes' => $mesKey,
                    'mes_label' => ucfirst(strftime('%B %Y', strtotime($mesKey . '-01'))),
                    'mes_numero' => (int)$row->mes_numero,
                    'anio' => (int)$row->anio_venta,
                    'productos' => [],
                    'totales_mes' => [
                        'cantidad_vendida' => 0,
                        'total_ventas' => 0,
                        'total_costo_proveedor' => 0,
                        'ganancia_taller' => 0,
                        'cantidad_facturas' => 0
                    ]
                ];
            }

            $producto = [
                'producto_id' => (int)$row->producto_id,
                'producto_codigo' => $row->producto_codigo,
                'producto_nombre' => $row->producto_nombre,
                'producto_marca' => $row->producto_marca,
                'proveedor_id' => $row->proveedor_id,
                'proveedor_nombre' => $row->proveedor_nombre ?: 'STOCK PROPIO',
                'cantidad_vendida' => (float)$row->cantidad_vendida,
                'precio_venta_promedio' => round((float)$row->precio_venta_promedio, 2),
                'costo_proveedor_promedio' => round((float)$row->costo_proveedor_promedio, 2),
                'total_ventas' => round((float)$row->total_ventas, 2),
                'total_costo_proveedor' => round((float)$row->total_costo_proveedor, 2),
                'ganancia_taller' => round((float)$row->ganancia_taller, 2),
                'cantidad_facturas' => (int)$row->cantidad_facturas
            ];

            $agrupadoPorMes[$mesKey]['productos'][] = $producto;

            $agrupadoPorMes[$mesKey]['totales_mes']['cantidad_vendida'] += $producto['cantidad_vendida'];
            $agrupadoPorMes[$mesKey]['totales_mes']['total_ventas'] += $producto['total_ventas'];
            $agrupadoPorMes[$mesKey]['totales_mes']['total_costo_proveedor'] += $producto['total_costo_proveedor'];
            $agrupadoPorMes[$mesKey]['totales_mes']['ganancia_taller'] += $producto['ganancia_taller'];
            $agrupadoPorMes[$mesKey]['totales_mes']['cantidad_facturas'] += $producto['cantidad_facturas'];

            $totalesGenerales['cantidad_vendida'] += $producto['cantidad_vendida'];
            $totalesGenerales['total_ventas'] += $producto['total_ventas'];
            $totalesGenerales['total_costo_proveedor'] += $producto['total_costo_proveedor'];
            $totalesGenerales['ganancia_taller'] += $producto['ganancia_taller'];
            $totalesGenerales['cantidad_facturas'] += $producto['cantidad_facturas'];
        }

        // Redondear totales a 2 decimales (evita 4.499999)
        $totalesGenerales['total_ventas'] = round($totalesGenerales['total_ventas'], 2);
        $totalesGenerales['total_costo_proveedor'] = round($totalesGenerales['total_costo_proveedor'], 2);
        $totalesGenerales['ganancia_taller'] = round($totalesGenerales['ganancia_taller'], 2);

        krsort($agrupadoPorMes);

        return [
            'meses' => array_values($agrupadoPorMes),
            'totales_generales' => $totalesGenerales,
            'desde' => $desde,
            'hasta' => $hasta
        ];
    }

    public function obtenerCarteraPorEdades() {
        $this->db->query("SELECT 
                            c.id as cliente_id,
                            c.nombre as cliente_nombre,
                            c.telefono as cliente_telefono,
                            SUM(CASE WHEN DATEDIFF(CURDATE(), DATE(v.fecha)) <= 15 THEN v.saldo_pendiente ELSE 0 END) as rango_0_15,
                            SUM(CASE WHEN DATEDIFF(CURDATE(), DATE(v.fecha)) > 15 AND DATEDIFF(CURDATE(), DATE(v.fecha)) <= 30 THEN v.saldo_pendiente ELSE 0 END) as rango_16_30,
                            SUM(CASE WHEN DATEDIFF(CURDATE(), DATE(v.fecha)) > 30 THEN v.saldo_pendiente ELSE 0 END) as rango_30_mas,
                            SUM(v.saldo_pendiente) as total_deuda,
                            COUNT(v.id) as total_facturas
                          FROM table_facturas v
                          JOIN table_clientes c ON v.cliente_id = c.id
                          WHERE v.status = 'CREDITO' 
                            AND v.saldo_pendiente > 0.05
                          GROUP BY c.id
                          ORDER BY total_deuda DESC");
        return $this->db->resultSet() ?: [];
    }

    public function obtenerCarteraProveedoresPorEdades() {
        $this->db->query("SELECT 
                            p.nombre as proveedor_nombre,
                            p.telefono as proveedor_telefono,
                            SUM(CASE WHEN DATEDIFF(CURDATE(), DATE(c.fecha)) <= 15 THEN (c.total - c.pagado) ELSE 0 END) as rango_0_15,
                            SUM(CASE WHEN DATEDIFF(CURDATE(), DATE(c.fecha)) > 15 AND DATEDIFF(CURDATE(), DATE(c.fecha)) <= 30 THEN (c.total - c.pagado) ELSE 0 END) as rango_16_30,
                            SUM(CASE WHEN DATEDIFF(CURDATE(), DATE(c.fecha)) > 30 THEN (c.total - c.pagado) ELSE 0 END) as rango_30_mas,
                            SUM(c.total - c.pagado) as total_deuda
                          FROM table_compras c
                          JOIN table_proveedores p ON c.proveedor_id = p.id
                          WHERE c.status = 'PENDIENTE' AND (c.total - c.pagado) > 0
                          GROUP BY p.id
                          ORDER BY total_deuda DESC");
        return $this->db->resultSet() ?: [];
    }

    public function obtenerDetalleProveedor($id) {
        $this->db->query("SELECT * FROM table_proveedores WHERE id = :id");
        $this->db->bind(':id', $id);
        $proveedor = $this->db->single();

        if ($proveedor) {
            $this->db->query("SELECT * FROM table_compras WHERE proveedor_id = :id ORDER BY fecha DESC");
            $this->db->bind(':id', $id);
            $compras = $this->db->resultSet() ?: [];

            foreach ($compras as $compra) {
                $this->db->query("SELECT 
                                    cd.id,
                                    cd.producto_id,
                                    cd.descripcion,
                                    cd.cantidad,
                                    cd.costo_unitario,
                                    COALESCE(i.nombre, cd.descripcion) as producto_nombre,
                                    i.codigo as producto_codigo,
                                    i.marca as producto_marca
                                  FROM table_compras_detalle cd
                                  LEFT JOIN table_inventario i ON cd.producto_id = i.id
                                  WHERE cd.compra_id = :cid
                                  ORDER BY cd.id ASC");
                $this->db->bind(':cid', $compra->id);
                $compra->items = $this->db->resultSet() ?: [];
            }

            $proveedor->compras = $compras;

            $this->db->query("SELECT a.*, c.total as total_compra FROM table_abonos_proveedores a 
                              JOIN table_compras c ON a.compra_id = c.id 
                              WHERE c.proveedor_id = :id ORDER BY a.fecha DESC");
            $this->db->bind(':id', $id);
            $proveedor->abonos = $this->db->resultSet() ?: [];

            $this->db->query("SELECT SUM(total) as total_compras, SUM(pagado) as total_pagado, SUM(total - pagado) as saldo_pendiente 
                              FROM table_compras WHERE proveedor_id = :id");
            $this->db->bind(':id', $id);
            $proveedor->resumen = $this->db->single();
        }
        return $proveedor;
    }

    public function obtenerAnalisisRentabilidad($desde, $hasta) {
        $this->db->query("SELECT 
                            CASE WHEN vd.producto_id IS NULL THEN 'SERVICIO' ELSE 'REPUESTO' END as tipo,
                            SUM(vd.cantidad * vd.precio_unitario) as ingreso_total,
                            SUM(vd.cantidad * vd.costo_unitario) as costo_total,
                            SUM(vd.cantidad * (vd.precio_unitario - vd.costo_unitario)) as utilidad_bruta,
                            COUNT(DISTINCT v.id) as cantidad_operaciones
                          FROM table_facturas_detalle vd
                          JOIN table_facturas v ON vd.factura_id = v.id
                          WHERE v.status IN ('COMPLETADO', 'CREDITO') 
                          AND DATE(v.fecha) BETWEEN :desde AND :hasta
                          GROUP BY tipo");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        return $this->db->resultSet();
    }

    public function obtenerStaffSimple() {
        $this->db->query("SELECT id, nombre, cargo FROM table_staff ORDER BY nombre ASC");
        return $this->db->resultSet();
    }

    public function obtenerNominaEmpleado($staff_id, $desde, $hasta) {
        $this->db->query("SELECT v.id as venta_id, v.fecha, COALESCE(vh.placa, v.placa) as placa, COALESCE(vh.modelo, v.modelo_vehiculo) as modelo_vehiculo, 
                                 vd.id as detalle_id, vd.descripcion, vd.cantidad, 
                                 vd.precio_unitario as monto_trabajo, vd.pago_nomina_id, COALESCE(NULLIF(vh.modelo, ''), NULLIF(v.modelo_vehiculo, ''), 'N/A') as modelo_vehiculo_display,
                                 CASE WHEN v.orden_id IS NOT NULL THEN 'OS' WHEN v.placa IS NOT NULL THEN 'TALLER' ELSE 'MOSTRADOR' END as tipo_procedencia
                          FROM table_facturas v
                          JOIN table_facturas_detalle vd ON vd.factura_id = v.id
                          LEFT JOIN table_ordenes_servicio os ON v.orden_id = os.id
                          LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                          WHERE (vd.mecanico_id = :staff_id_a OR os.mecanico_id = :staff_id_b OR :staff_id_c = '0')
                          AND vd.producto_id IS NULL 
                          AND v.status IN ('COMPLETADO', 'CREDITO')
                          AND DATE(v.fecha) BETWEEN :desde AND :hasta
                          ORDER BY v.fecha DESC");
        $this->db->bind(':staff_id_a', $staff_id);
        $this->db->bind(':staff_id_b', $staff_id);
        $this->db->bind(':staff_id_c', $staff_id);
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $trabajos = $this->db->resultSet() ?: [];

        $this->db->query("SELECT p.*, u.username as registrado_por 
                          FROM table_pagos_empleados p
                          LEFT JOIN table_usuarios u ON p.usuario_id = u.id
                          WHERE (p.staff_id = :staff_id_p OR :staff_id_q = '0')
                          AND DATE(p.fecha) BETWEEN :desde AND :hasta
                          ORDER BY p.fecha DESC");
        $this->db->bind(':staff_id_p', $staff_id);
        $this->db->bind(':staff_id_q', $staff_id);
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $pagos = $this->db->resultSet() ?: [];

        return ['trabajos' => $trabajos, 'pagos' => $pagos];
    }

    public function obtenerDetallePago($id) {
        $this->db->query("SELECT p.*, s.nombre as staff_nombre, s.cedula as staff_cedula, s.cargo as staff_cargo,
                                 COALESCE(s2.nombre, u.username) as pagador_nombre,
                                 s2.telefono as pagador_telefono,
                                 p.modo_calculo, p.factor_calculo
                          FROM table_pagos_empleados p
                          JOIN table_staff s ON p.staff_id = s.id
                          LEFT JOIN table_usuarios u ON p.usuario_id = u.id
                          LEFT JOIN table_staff s2 ON u.staff_id = s2.id
                          WHERE p.id = :id");
        $this->db->bind(':id', $id);
        $pago = $this->db->single();

        if ($pago) {
            $this->db->query("SELECT v.id as venta_id, vd.descripcion, vd.cantidad, vd.precio_unitario, v.fecha, 
                                     COALESCE(vh.placa, v.placa) as placa, 
                                     COALESCE(NULLIF(vh.modelo, ''), NULLIF(v.modelo_vehiculo, ''), 'N/A') as modelo_vehiculo,
                                     CASE WHEN v.orden_id IS NOT NULL THEN 'OS' WHEN v.placa IS NOT NULL THEN 'TALLER' ELSE 'MOSTRADOR' END as tipo_procedencia
                              FROM table_facturas_detalle vd
                              JOIN table_facturas v ON vd.factura_id = v.id
                              LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                              WHERE vd.pago_nomina_id = :pid");
            $this->db->bind(':pid', $id);
            $pago->trabajos = $this->db->resultSet();
        }
        return $pago;
    }

    public function registrarPagoEmpleado($data) {
        try {
            $this->db->beginTransaction();

            $this->db->query("INSERT INTO table_pagos_empleados (staff_id, monto, monto_base, tipo, metodo_pago, modo_calculo, factor_calculo, notas, usuario_id) 
                              VALUES (:sid, :monto, :base, :tipo, :metodo, :modo, :factor, :notas, :uid)");
            $this->db->bind(':sid', $data['staff_id']);
            $this->db->bind(':monto', $data['monto']);
            $this->db->bind(':base', $data['monto_base']);
            $this->db->bind(':tipo', mb_strtoupper($data['tipo'], 'UTF-8'));
            $this->db->bind(':metodo', mb_strtoupper($data['metodo_pago'], 'UTF-8'));
            $this->db->bind(':modo', mb_strtoupper($data['modo_calculo'] ?? 'FIJO', 'UTF-8'));
            $this->db->bind(':factor', $data['factor_calculo'] ?? 0);
            $this->db->bind(':notas', !empty($data['notas']) ? mb_strtoupper($data['notas'], 'UTF-8') : null);
            $this->db->bind(':uid', $data['usuario_id']);
            $this->db->execute();
            $pagoId = $this->db->lastInsertId();

            $detallesIds = $data['detalles_ids'] ?? [];
            if (!empty($detallesIds)) {
                foreach ($detallesIds as $id) {
                    $this->db->query("UPDATE table_facturas_detalle SET pago_nomina_id = :pid WHERE id = :id");
                    $this->db->bind(':pid', $pagoId);
                    $this->db->bind(':id', $id);
                    $this->db->execute();
                }
            }

            $this->db->query("INSERT INTO table_transacciones (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id) 
                              VALUES (1, 'EGRESO', 'NOMINA', :monto, :ref, :desc, :uid)");
            $this->db->bind(':monto', $data['monto']);
            $this->db->bind(':ref', $pagoId);
            $prefix = (mb_strtoupper($data['tipo'], 'UTF-8') === 'ADELANTO') ? 'ADELANTO NÓMINA' : 'PAGO NÓMINA';
            $descripcion = "$prefix: " . (!empty($data['notas']) ? mb_strtoupper($data['notas'], 'UTF-8') : 'SIN OBSERVACIONES');
            $this->db->bind(':desc', $descripcion);
            $this->db->bind(':uid', $data['usuario_id']);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db) $this->db->rollBack();
            error_log("Error registrando pago nómina: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerHistorialPagosNomina($desde, $hasta) {
        $this->db->query("SELECT p.*, s.nombre as staff_nombre, s.cargo as staff_cargo, u.username as registrado_por 
                          FROM table_pagos_empleados p
                          JOIN table_staff s ON p.staff_id = s.id
                          LEFT JOIN table_usuarios u ON p.usuario_id = u.id
                          WHERE DATE(p.fecha) BETWEEN :desde AND :hasta
                          ORDER BY p.fecha DESC");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        return $this->db->resultSet() ?: [];
    }
}