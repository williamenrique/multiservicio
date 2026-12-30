<?php
/**
 * Modelo de Historial de Vehículos
 * Consolida información completa de todos los módulos por placa de vehículo
 */
class ModelHistorialVehiculos {
    private $db;

    public function __construct(Database $db = null) {
        $this->db = $db ?: Database::getInstance();
    }

    private function buildFilterClauses($search = null, $tipoFiltro = null) {
        $whereParts = [];
        $params     = [];

        if ($search) {
            $whereParts[] = "(v.placa LIKE :s1 OR v.marca LIKE :s2 OR v.modelo LIKE :s3 OR c.nombre LIKE :s4 OR c.id LIKE :s5 OR c.telefono LIKE :s6)";
            $like = "%{$search}%";
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
            $params[':s4'] = $like;
            $params[':s5'] = $like;
            $params[':s6'] = $like;
        }

        $having = "(total_ordenes + total_facturas + total_presupuestos + total_garantias + total_devoluciones) > 0";
        switch ($tipoFiltro) {
            case 'con_ordenes':
                $having = "total_ordenes > 0";
                break;
            case 'con_facturas':
                $having = "total_facturas > 0";
                break;
            case 'con_presupuestos':
                $having = "total_presupuestos > 0";
                break;
            case 'con_garantias':
                $having = "total_garantias > 0";
                break;
            case 'con_devoluciones':
                $having = "total_devoluciones > 0";
                break;
            case 'con_saldo':
                $having = "saldo_pendiente > 0";
                break;
        }

        $whereSql = !empty($whereParts) ? 'WHERE ' . implode(' AND ', $whereParts) : '';
        return [$whereSql, $having, $params];
    }

    private function getBaseSubquery($whereSql) {
        return "
            SELECT 
                v.placa,
                v.marca,
                v.modelo,
                v.anio,
                v.color,
                v.cliente_id,
                c.nombre AS cliente_nombre,
                c.telefono AS cliente_telefono,
                c.email AS cliente_email,
                COALESCE(os_agg.total_ordenes, 0) AS total_ordenes,
                os_agg.ultima_orden_estado,
                os_agg.ultimo_km,
                COALESCE(f_agg.total_facturas, 0) AS total_facturas,
                COALESCE(f_agg.total_facturado, 0) AS total_facturado,
                COALESCE(f_agg.saldo_pendiente, 0) AS saldo_pendiente,
                COALESCE(p_agg.total_presupuestos, 0) AS total_presupuestos,
                COALESCE(g_agg.total_garantias, 0) AS total_garantias,
                COALESCE(d_agg.total_devoluciones, 0) AS total_devoluciones,
                NULLIF(GREATEST(
                    COALESCE(os_agg.ultima_fecha, '1970-01-01 00:00:00'),
                    COALESCE(f_agg.ultima_fecha, '1970-01-01 00:00:00'),
                    COALESCE(p_agg.ultima_fecha, '1970-01-01 00:00:00'),
                    COALESCE(g_agg.ultima_fecha, '1970-01-01 00:00:00'),
                    COALESCE(d_agg.ultima_fecha, '1970-01-01 00:00:00')
                ), '1970-01-01 00:00:00') AS ultima_actividad
            FROM table_vehiculos v
            LEFT JOIN table_clientes c ON v.cliente_id = c.id
            LEFT JOIN (
                SELECT 
                    os1.placa,
                    COUNT(*) AS total_ordenes,
                    MAX(os1.fecha_ingreso) AS ultima_fecha,
                    (SELECT os2.estado FROM table_ordenes_servicio os2 WHERE os2.placa = os1.placa ORDER BY os2.fecha_ingreso DESC, os2.id DESC LIMIT 1) AS ultima_orden_estado,
                    (SELECT os3.kilometraje FROM table_ordenes_servicio os3 WHERE os3.placa = os1.placa AND os3.kilometraje IS NOT NULL AND os3.kilometraje != '' ORDER BY os3.fecha_ingreso DESC, os3.id DESC LIMIT 1) AS ultimo_km
                FROM table_ordenes_servicio os1
                GROUP BY os1.placa
            ) os_agg ON v.placa = os_agg.placa
            LEFT JOIN (
                SELECT 
                    placa,
                    COUNT(*) AS total_facturas,
                    SUM(CASE WHEN status != 'ANULADO' THEN total ELSE 0 END) AS total_facturado,
                    SUM(CASE WHEN status IN ('CREDITO', 'PENDIENTE') THEN saldo_pendiente ELSE 0 END) AS saldo_pendiente,
                    MAX(fecha) AS ultima_fecha
                FROM table_facturas
                WHERE placa IS NOT NULL AND placa != ''
                GROUP BY placa
            ) f_agg ON v.placa = f_agg.placa
            LEFT JOIN (
                SELECT 
                    vehiculo_placa,
                    COUNT(*) AS total_presupuestos,
                    MAX(fecha_creacion) AS ultima_fecha
                FROM table_presupuestos
                WHERE vehiculo_placa IS NOT NULL AND vehiculo_placa != ''
                GROUP BY vehiculo_placa
            ) p_agg ON v.placa = p_agg.vehiculo_placa
            LEFT JOIN (
                SELECT 
                    placa,
                    COUNT(*) AS total_garantias,
                    MAX(fecha) AS ultima_fecha
                FROM table_garantias
                WHERE placa IS NOT NULL AND placa != ''
                GROUP BY placa
            ) g_agg ON v.placa = g_agg.placa
            LEFT JOIN (
                SELECT 
                    f.placa,
                    COUNT(d.id) AS total_devoluciones,
                    MAX(d.fecha) AS ultima_fecha
                FROM table_devoluciones d
                INNER JOIN table_facturas f ON d.factura_id = f.id
                WHERE f.placa IS NOT NULL AND f.placa != ''
                GROUP BY f.placa
            ) d_agg ON v.placa = d_agg.placa
            $whereSql
        ";
    }

    public function listarVehiculos($limit = 20, $offset = 0, $search = null, $tipoFiltro = null) {
        [$whereSql, $having, $params] = $this->buildFilterClauses($search, $tipoFiltro);
        $base = $this->getBaseSubquery($whereSql);

        $sql = "
            SELECT * FROM ($base) AS resumen
            WHERE $having
            ORDER BY ultima_actividad DESC, placa ASC
            LIMIT :limit OFFSET :offset
        ";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        $this->db->bind(':limit', (int)$limit);
        $this->db->bind(':offset', (int)$offset);

        return $this->db->resultSet();
    }

    public function contarVehiculos($search = null, $tipoFiltro = null) {
        [$whereSql, $having, $params] = $this->buildFilterClauses($search, $tipoFiltro);
        $base = $this->getBaseSubquery($whereSql);

        $sql = "SELECT COUNT(*) AS total FROM ($base) AS resumen WHERE $having";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }

        $result = $this->db->single();
        return (int)($result->total ?? 0);
    }

    public function obtenerEstadisticasGlobales($search = null, $tipoFiltro = null) {
        [$whereSql, $having, $params] = $this->buildFilterClauses($search, $tipoFiltro);
        $base = $this->getBaseSubquery($whereSql);

        $sql = "
            SELECT 
                COUNT(*) AS total_vehiculos,
                COALESCE(SUM(total_ordenes), 0) AS total_ordenes,
                COALESCE(SUM(total_facturas), 0) AS total_facturas,
                COALESCE(SUM(total_presupuestos), 0) AS total_presupuestos,
                COALESCE(SUM(total_garantias + total_devoluciones), 0) AS total_garantias,
                COALESCE(SUM(total_facturado), 0) AS total_facturado,
                COALESCE(SUM(saldo_pendiente), 0) AS total_saldo_pendiente
            FROM ($base) AS resumen
            WHERE $having
        ";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }

        $row = $this->db->single();
        return [
            'total_vehiculos'       => (int)($row->total_vehiculos ?? 0),
            'total_ordenes'         => (int)($row->total_ordenes ?? 0),
            'total_facturas'        => (int)($row->total_facturas ?? 0),
            'total_presupuestos'    => (int)($row->total_presupuestos ?? 0),
            'total_garantias'       => (int)($row->total_garantias ?? 0),
            'total_facturado'       => (float)($row->total_facturado ?? 0),
            'total_saldo_pendiente' => (float)($row->total_saldo_pendiente ?? 0),
        ];
    }

    public function buscarVehiculos($term, $limit = 15) {
        $like      = "%{$term}%";
        $startLike = "{$term}%";

        $this->db->query("
            SELECT 
                v.placa,
                v.marca,
                v.modelo,
                v.anio,
                v.color,
                v.cliente_id,
                c.nombre AS cliente_nombre,
                (SELECT COUNT(*) FROM table_ordenes_servicio os WHERE os.placa = v.placa) AS total_ordenes,
                (SELECT COUNT(*) FROM table_facturas f WHERE f.placa = v.placa) AS total_facturas,
                (SELECT COUNT(*) FROM table_presupuestos p WHERE p.vehiculo_placa = v.placa) AS total_presupuestos
            FROM table_vehiculos v
            LEFT JOIN table_clientes c ON v.cliente_id = c.id
            WHERE v.placa LIKE :term_placa
               OR v.marca LIKE :term_marca
               OR v.modelo LIKE :term_modelo
               OR c.nombre LIKE :term_cliente
               OR c.id LIKE :term_cedula
            ORDER BY 
                CASE
                    WHEN v.placa = :term_exact THEN 1
                    WHEN v.placa LIKE :term_start THEN 2
                    ELSE 3
                END,
                v.placa ASC
            LIMIT :limit
        ");

        $this->db->bind(':term_placa', $like);
        $this->db->bind(':term_marca', $like);
        $this->db->bind(':term_modelo', $like);
        $this->db->bind(':term_cliente', $like);
        $this->db->bind(':term_cedula', $like);
        $this->db->bind(':term_exact', strtoupper($term));
        $this->db->bind(':term_start', $startLike);
        $this->db->bind(':limit', (int)$limit);

        return $this->db->resultSet();
    }

    public function obtenerHistorialPorPlaca($placa) {
        $placa = strtoupper(trim($placa));

        $this->db->query("
            SELECT 
                v.*,
                c.nombre AS cliente_nombre,
                c.telefono AS cliente_telefono,
                c.email AS cliente_email,
                c.direccion AS cliente_direccion,
                c.fecha_registro AS cliente_fecha_registro
            FROM table_vehiculos v
            LEFT JOIN table_clientes c ON v.cliente_id = c.id
            WHERE v.placa = :placa
        ");
        $this->db->bind(':placa', $placa);
        $vehiculo = $this->db->single();

        if (!$vehiculo) {
            return null;
        }

        $historial = [
            'vehiculo'         => $vehiculo,
            'resumen_financiero' => [
                'total_invertido'              => 0,
                'total_pagado'                 => 0,
                'saldo_pendiente'              => 0,
                'ultimo_km'                    => null,
                'ultimo_km_fecha'              => null,
                'ultimo_cambio_aceite_km'      => null,
                'ultimo_cambio_aceite_fecha'   => null,
                'ultimo_cambio_aceite_detalle' => null,
                'proximo_cambio_aceite_km'     => null,
                'km_restantes_aceite'          => null,
                'intervalo_aceite_km'          => 5000,
                'ultima_visita'                => null
            ],
            'ordenes_servicio' => [],
            'facturas'         => [],
            'presupuestos'     => [],
            'garantias'        => [],
            'devoluciones'     => [],
            'timeline'         => []
        ];

        // 1. Facturas + ítems detallados, separando vinculadas a orden vs directas
        $this->db->query("
            SELECT 
                f.*,
                CONCAT('FAC-', LPAD(f.id, 4, '0')) AS id_formateado,
                sv.nombre AS vendedor_nombre,
                p.numero AS presupuesto_numero
            FROM table_facturas f
            LEFT JOIN table_usuarios u ON f.usuario_id = u.id
            LEFT JOIN table_staff sv ON u.staff_id = sv.id
            LEFT JOIN table_presupuestos p ON f.presupuesto_activo_id = p.id
            WHERE f.placa = :placa
            ORDER BY f.fecha DESC, f.id DESC
        ");
        $this->db->bind(':placa', $placa);
        $facturas = $this->db->resultSet() ?: [];

        $facturasPorOrden = [];
        $facturasDirectas = [];

        foreach ($facturas as $f) {
            $this->db->query("
                SELECT 
                    fd.id,
                    fd.descripcion,
                    fd.cantidad,
                    fd.precio_unitario,
                    fd.condicion_item,
                    i.codigo AS producto_codigo,
                    sm.nombre AS mecanico_item_nombre
                FROM table_facturas_detalle fd
                LEFT JOIN table_inventario i ON fd.producto_id = i.id
                LEFT JOIN table_staff sm ON fd.mecanico_id = sm.id
                WHERE fd.factura_id = :factura_id
                ORDER BY fd.id ASC
            ");
            $this->db->bind(':factura_id', $f->id);
            $f->detalles = $this->db->resultSet() ?: [];

            if ($f->status !== 'ANULADO') {
                $historial['resumen_financiero']['total_invertido'] += (float)$f->total;
                $historial['resumen_financiero']['total_pagado']    += ((float)$f->pago_efectivo + (float)$f->pago_transferencia);
                if (in_array($f->status, ['CREDITO', 'PENDIENTE'], true)) {
                    $historial['resumen_financiero']['saldo_pendiente'] += (float)$f->saldo_pendiente;
                }
            }

            if (!empty($f->orden_id)) {
                $facturasPorOrden[(int)$f->orden_id] = $f;
            } else {
                $facturasDirectas[] = $f;
            }
        }
        $historial['facturas'] = $facturas;

        // 2. Órdenes de Servicio + tareas + factura asociada completa
        $this->db->query("
            SELECT 
                os.*,
                sm.nombre AS mecanico_nombre,
                sm.cargo AS mecanico_cargo
            FROM table_ordenes_servicio os
            LEFT JOIN table_staff sm ON os.mecanico_id = sm.id
            WHERE os.placa = :placa
            ORDER BY os.fecha_ingreso DESC, os.id DESC
        ");
        $this->db->bind(':placa', $placa);
        $ordenes = $this->db->resultSet() ?: [];

        foreach ($ordenes as $os) {
            $this->db->query("
                SELECT id, descripcion, estado 
                FROM table_orden_servicios 
                WHERE orden_id = :orden_id 
                ORDER BY orden_visual ASC, id ASC
            ");
            $this->db->bind(':orden_id', $os->id);
            $os->servicios = $this->db->resultSet() ?: [];

            $this->db->query("
                SELECT id, descripcion, cantidad, precio_unitario, tipo_item, condicion_item
                FROM table_orden_repuestos
                WHERE orden_id = :orden_id
                ORDER BY orden_visual ASC, id ASC
            ");
            $this->db->bind(':orden_id', $os->id);
            $os->repuestos = $this->db->resultSet() ?: [];

            $facVinculada = $facturasPorOrden[(int)$os->id] ?? null;
            $os->factura_asociada = $facVinculada;
            $os->factura_asociada_id = $facVinculada ? $facVinculada->id : null;
            $os->factura_asociada_formateada = $facVinculada ? $facVinculada->id_formateado : null;
            $os->factura_asociada_total = $facVinculada ? (float)$facVinculada->total : null;
            $os->factura_asociada_status = $facVinculada ? $facVinculada->status : null;

            $kmDigits = preg_replace('/[^0-9]/', '', (string)($os->kilometraje ?? ''));
            $kmNum = $kmDigits !== '' ? (int)$kmDigits : null;

            if ($historial['resumen_financiero']['ultimo_km'] === null && $kmNum !== null) {
                $historial['resumen_financiero']['ultimo_km'] = $os->kilometraje;
                $historial['resumen_financiero']['ultimo_km_fecha'] = $os->fecha_ingreso;
            }

            // Detección de cambio de aceite (diagnóstico, observaciones, servicios, repuestos y factura)
            if ($historial['resumen_financiero']['ultimo_cambio_aceite_km'] === null) {
                $textoOs = strtoupper(
                    ($os->diagnostico_entrada ?? '') . ' ' .
                    ($os->diagnostico_salida ?? '') . ' ' .
                    ($os->observaciones ?? '')
                );
                foreach ($os->servicios as $srv) {
                    $textoOs .= ' ' . strtoupper($srv->descripcion ?? '');
                }
                foreach ($os->repuestos as $rep) {
                    $textoOs .= ' ' . strtoupper($rep->descripcion ?? '');
                }
                if ($facVinculada && !empty($facVinculada->detalles)) {
                    foreach ($facVinculada->detalles as $det) {
                        $textoOs .= ' ' . strtoupper($det->descripcion ?? '');
                    }
                }
                if ($kmNum !== null && (strpos($textoOs, 'ACEITE') !== false || strpos($textoOs, 'LUBRICANTE') !== false)) {
                    $historial['resumen_financiero']['ultimo_cambio_aceite_km'] = $kmNum;
                    $historial['resumen_financiero']['ultimo_cambio_aceite_fecha'] = $os->fecha_ingreso;
                    $historial['resumen_financiero']['ultimo_cambio_aceite_detalle'] = 'Orden #' . $os->id;
                }
            }
        }

        // Calcular próximo cambio de aceite estimado (intervalo 5,000 km)
        $ultimoKmNum = null;
        if ($historial['resumen_financiero']['ultimo_km'] !== null) {
            $uDigits = preg_replace('/[^0-9]/', '', (string)$historial['resumen_financiero']['ultimo_km']);
            $ultimoKmNum = $uDigits !== '' ? (int)$uDigits : null;
        }
        $baseAceiteKm = $historial['resumen_financiero']['ultimo_cambio_aceite_km'] ?? $ultimoKmNum;
        if ($baseAceiteKm !== null) {
            $proximoKm = $baseAceiteKm + (int)$historial['resumen_financiero']['intervalo_aceite_km'];
            $historial['resumen_financiero']['proximo_cambio_aceite_km'] = $proximoKm;
            if ($ultimoKmNum !== null) {
                $historial['resumen_financiero']['km_restantes_aceite'] = $proximoKm - $ultimoKmNum;
            }
        }
        $historial['ordenes_servicio'] = $ordenes;

        // 3. Presupuestos
        $this->db->query("
            SELECT 
                p.*,
                sv.nombre AS vendedor_nombre
            FROM table_presupuestos p
            LEFT JOIN table_usuarios u ON p.usuario_id = u.id
            LEFT JOIN table_staff sv ON u.staff_id = sv.id
            WHERE p.vehiculo_placa = :placa
            ORDER BY p.fecha_emision DESC, p.id DESC
        ");
        $this->db->bind(':placa', $placa);
        $presupuestos = $this->db->resultSet() ?: [];

        foreach ($presupuestos as $p) {
            $this->db->query("
                SELECT 
                    id,
                    tipo_item,
                    condicion_item,
                    descripcion,
                    cantidad,
                    precio_unitario,
                    total
                FROM table_presupuestos_detalle
                WHERE presupuesto_id = :presupuesto_id
                ORDER BY orden_visual ASC, id ASC
            ");
            $this->db->bind(':presupuesto_id', $p->id);
            $p->detalles = $this->db->resultSet() ?: [];
        }
        $historial['presupuestos'] = $presupuestos;

        // 4. Garantías
        $this->db->query("
            SELECT 
                g.*,
                CONCAT('FAC-', LPAD(g.factura_original_id, 4, '0')) AS factura_formateada,
                CASE WHEN g.factura_garantia_id IS NOT NULL THEN CONCAT('FAC-', LPAD(g.factura_garantia_id, 4, '0')) ELSE NULL END AS factura_garantia_formateada,
                sv.nombre AS usuario_nombre
            FROM table_garantias g
            LEFT JOIN table_usuarios u ON g.usuario_id = u.id
            LEFT JOIN table_staff sv ON u.staff_id = sv.id
            WHERE g.placa = :placa
            ORDER BY g.fecha DESC, g.id DESC
        ");
        $this->db->bind(':placa', $placa);
        $garantias = $this->db->resultSet() ?: [];

        foreach ($garantias as $g) {
            $this->db->query("
                SELECT id, descripcion, cantidad, monto_total, tipo_item, accion, destino
                FROM table_garantias_detalle
                WHERE garantia_id = :garantia_id
                ORDER BY id ASC
            ");
            $this->db->bind(':garantia_id', $g->id);
            $g->detalles = $this->db->resultSet() ?: [];
        }
        $historial['garantias'] = $garantias;

        // 5. Devoluciones
        $this->db->query("
            SELECT 
                d.*,
                CONCAT('FAC-', LPAD(f.id, 4, '0')) AS factura_formateada,
                sv.nombre AS usuario_nombre
            FROM table_devoluciones d
            INNER JOIN table_facturas f ON d.factura_id = f.id
            LEFT JOIN table_usuarios u ON d.usuario_id = u.id
            LEFT JOIN table_staff sv ON u.staff_id = sv.id
            WHERE f.placa = :placa
            ORDER BY d.fecha DESC, d.id DESC
        ");
        $this->db->bind(':placa', $placa);
        $historial['devoluciones'] = $this->db->resultSet() ?: [];

        // 6. Timeline unificado: Orden + Factura vinculada en UNA sola tarjeta; facturas directas aparte
        $timeline = [];

        foreach ($historial['ordenes_servicio'] as $os) {
            $fac = $os->factura_asociada ?? null;
            $subParts = [];
            if (!empty($os->kilometraje)) $subParts[] = 'Km: ' . $os->kilometraje;
            if (!empty($os->nivel_combustible)) $subParts[] = 'Comb.: ' . $os->nivel_combustible;
            $subParts[] = $os->diagnostico_entrada ?: 'Sin diagnóstico de entrada';
            if ($fac) {
                $subParts[] = 'Facturada en ' . $fac->id_formateado . ' (' . $fac->status . ')';
            }

            $tituloOs = 'Orden de Servicio #' . str_pad($os->id, 4, '0', STR_PAD_LEFT);
            if ($fac) {
                $tituloOs .= ' · ' . $fac->id_formateado;
            }

            $timeline[] = [
                'fecha'           => $fac ? $fac->fecha : $os->fecha_ingreso,
                'fecha_orden'     => $os->fecha_ingreso,
                'tipo'            => 'ORDEN_SERVICIO',
                'consolidada'     => (bool)$fac,
                'titulo'          => $tituloOs,
                'subtitulo'       => implode(' · ', $subParts),
                'estado'          => $os->estado ?: 'RECIBIDO',
                'estado_factura'  => $fac ? ($fac->status ?: 'COMPLETADO') : null,
                'mecanico'        => $os->mecanico_nombre,
                'vendedor'        => $fac ? $fac->vendedor_nombre : null,
                'monto'           => $fac ? (float)$fac->total : null,
                'id'              => $os->id,
                'url'             => $fac ? (URLROOT . '/facturas/ver/' . $fac->id) : (URLROOT . '/taller/historial/ORDEN/' . $os->id),
                'datos_completos' => $os
            ];
        }

        foreach ($facturasDirectas as $f) {
            $origenLabel = $f->origen ?: 'MOSTRADOR';
            $extra = $f->presupuesto_numero ? ' · ' . $f->presupuesto_numero : '';

            $timeline[] = [
                'fecha'           => $f->fecha,
                'tipo'            => 'FACTURA',
                'consolidada'     => false,
                'titulo'          => 'Factura ' . $f->id_formateado,
                'subtitulo'       => "Facturación directa · Origen: {$origenLabel}{$extra}" . ($f->observaciones ? " · {$f->observaciones}" : ''),
                'estado'          => $f->status ?: 'COMPLETADO',
                'mecanico'        => null,
                'vendedor'        => $f->vendedor_nombre,
                'monto'           => (float)$f->total,
                'id'              => $f->id,
                'url'             => URLROOT . '/facturas/ver/' . $f->id,
                'datos_completos' => $f
            ];
        }

        foreach ($historial['presupuestos'] as $p) {
            $timeline[] = [
                'fecha'           => $p->fecha_creacion ?: $p->fecha_emision,
                'tipo'            => 'PRESUPUESTO',
                'consolidada'     => false,
                'titulo'          => 'Presupuesto ' . ($p->numero ?: '#' . $p->id),
                'subtitulo'       => ($p->observaciones ?: 'Cotización de repuestos/servicios') . ($p->fecha_vencimiento ? ' · Vence: ' . $p->fecha_vencimiento : ''),
                'estado'          => $p->estado ?: 'BORRADOR',
                'mecanico'        => null,
                'vendedor'        => $p->vendedor_nombre,
                'monto'           => (float)$p->total,
                'id'              => $p->id,
                'url'             => URLROOT . '/presupuesto/ver/' . $p->id,
                'datos_completos' => $p
            ];
        }

        foreach ($historial['garantias'] as $g) {
            $timeline[] = [
                'fecha'           => $g->fecha,
                'tipo'            => 'GARANTIA',
                'consolidada'     => false,
                'titulo'          => 'Garantía #' . str_pad($g->id, 4, '0', STR_PAD_LEFT) . ' (' . ($g->tipo_garantia ?? 'SERVICIO') . ')',
                'subtitulo'       => 'Ref: ' . ($g->factura_formateada ?? 'N/A') . ' · Motivo: ' . ($g->motivo ?: 'Sin especificar'),
                'estado'          => $g->tipo_garantia ?: 'SERVICIO',
                'mecanico'        => null,
                'vendedor'        => $g->usuario_nombre,
                'monto'           => (float)($g->monto_total ?? 0),
                'id'              => $g->id,
                'url'             => URLROOT . '/garantia/detalle/' . $g->id,
                'datos_completos' => $g
            ];
        }

        foreach ($historial['devoluciones'] as $d) {
            $timeline[] = [
                'fecha'           => $d->fecha,
                'tipo'            => 'DEVOLUCION',
                'consolidada'     => false,
                'titulo'          => 'Devolución #' . str_pad($d->id, 4, '0', STR_PAD_LEFT) . ' (' . ($d->cantidad ?? 1) . 'x ' . ($d->descripcion ?? 'Ítem') . ')',
                'subtitulo'       => 'Ref: ' . ($d->factura_formateada ?? 'N/A') . ' · Motivo: ' . ($d->motivo ?: 'Sin motivo'),
                'estado'          => $d->destino ?: 'STOCK',
                'mecanico'        => null,
                'vendedor'        => $d->usuario_nombre,
                'monto'           => (float)($d->monto_devuelto ?? 0),
                'id'              => $d->id,
                'url'             => URLROOT . '/devoluciones/detalle/' . $d->id,
                'datos_completos' => $d
            ];
        }

        usort($timeline, function($a, $b) {
            return strtotime($b['fecha'] ?? '1970-01-01') - strtotime($a['fecha'] ?? '1970-01-01');
        });

        if (!empty($timeline)) {
            $historial['resumen_financiero']['ultima_visita'] = $timeline[0]['fecha'];
        }

        $historial['timeline'] = $timeline;

        return $historial;
    }
}