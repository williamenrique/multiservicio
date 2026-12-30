<?php
/**
 * ModelFacturacion v4.1 (2026-12-29) — CORREGIDO Y OPTIMIZADO
 * 
 * Cambios críticos:
 *   ✅ Usa aplica_iva (estándar unificado) en sincronizarOrdenDesdeBorradorFactura
 *   ✅ Optimizado buscarItems: elimina subquery correlacionada para stock_disponible
 *   ✅ Usa Database::getInstance() singleton
 *   ✅ IVA por ítem con aplica_iva estándar
 */

if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}

class ModelFacturacion {
    private $db;

    public function __construct($db = null) {
        $this->db = $db ?: Database::getInstance();
    }

    public function searchInvoices($term) {
        $like = "%$term%";
        $this->db->query("SELECT v.id, CONCAT('FAC-', LPAD(v.id, 3, '0')) as id_formateado,
                                  COALESCE(vh.placa, v.placa) as placa, c.nombre as cliente_nombre,
                                  v.status, v.origen, v.total,
                                  (SELECT COUNT(*) FROM table_devoluciones d WHERE d.factura_id = v.id) as tiene_devolucion,
                                  (SELECT COUNT(*) FROM table_garantias g WHERE g.factura_original_id = v.id OR g.factura_garantia_id = v.id) as tiene_garantia
                          FROM table_facturas v
                          LEFT JOIN table_ordenes_servicio os ON v.orden_id = os.id
                          LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                          LEFT JOIN table_clientes c ON v.cliente_id = c.id
                          WHERE (CAST(v.id AS CHAR) LIKE :term_id
                                 OR CONCAT('FAC-', LPAD(v.id, 3, '0')) LIKE :term_fac
                                 OR CAST(os.id AS CHAR) LIKE :term_os
                                 OR vh.placa LIKE :term_placa_h
                                 OR c.nombre LIKE :term_cli
                                 OR v.placa LIKE :term_placa_v)
                          AND v.status != 'ANULADO'
                          ORDER BY v.id DESC LIMIT 8");
        $this->db->bind(':term_id',      $like);
        $this->db->bind(':term_fac',     $like);
        $this->db->bind(':term_os',      $like);
        $this->db->bind(':term_placa_h', $like);
        $this->db->bind(':term_cli',     $like);
        $this->db->bind(':term_placa_v', $like);
        return $this->db->resultSet();
    }

    public function guardarCabeceraVenta($datos, $status, $totales, $usuarioId) {
        try {
            $ventaId = !empty($datos['id_db']) ? $datos['id_db'] : null;
            $ordenIdPersist = !empty($datos['orden_id']) ? (int)$datos['orden_id'] : null;
            $presupuestoActivoId = !empty($datos['presupuesto_activo_id']) ? (int)$datos['presupuesto_activo_id'] : null;

            if ($ventaId && $ordenIdPersist === null) {
                $this->db->query("SELECT orden_id, presupuesto_activo_id FROM table_facturas WHERE id = :id");
                $this->db->bind(':id', $ventaId);
                $facturaActual = $this->db->single();
                if ($facturaActual) {
                    $ordenIdPersist = !empty($facturaActual->orden_id) ? (int)$facturaActual->orden_id : null;
                    if ($presupuestoActivoId === null && !empty($facturaActual->presupuesto_activo_id)) {
                        $presupuestoActivoId = (int)$facturaActual->presupuesto_activo_id;
                    }
                }
            }

            $tipoProcedencia = !empty($datos['tipo_procedencia']) ? mb_strtoupper($datos['tipo_procedencia'], 'UTF-8') : '';
            $origen = !empty($datos['origen']) ? mb_strtoupper($datos['origen'], 'UTF-8') : ($tipoProcedencia === 'OS' ? 'TALLER' : ($tipoProcedencia ? $tipoProcedencia : 'MOSTRADOR'));
            $ivaActivo = isset($datos['iva_activo']) ? ((int)$datos['iva_activo'] ? 1 : 0) : 0;
            $tasaIva = isset($datos['tasa_iva']) && $datos['tasa_iva'] !== ''
                ? (float)$datos['tasa_iva']
                : IvaHelper::getRate();

            if ($ventaId) {
                $this->db->query("UPDATE table_facturas SET
                                  cliente_id = :cid, orden_id = :oid, presupuesto_activo_id = :paid, 
                                  placa = :placa, modelo_vehiculo = :modelo,
                                  subtotal = :sub, iva_monto = :iva, total = :total, 
                                  pago_efectivo = :pef, pago_transferencia = :ptra, saldo_pendiente = :spend,
                                  status = :status, origen = :origen, observaciones = :obs,
                                  iva_activo = :iva_act, tasa_iva = :tasa_iva
                                WHERE id = :vid");
                $this->db->bind(':cid', $datos['cliente_id'] ?? null);
                $this->db->bind(':oid', $ordenIdPersist);
                $this->db->bind(':paid', $presupuestoActivoId);
                $this->db->bind(':placa', $datos['placa'] ?? null);
                $this->db->bind(':modelo', $datos['modelo_vehiculo'] ?? null);
                $this->db->bind(':sub', $totales['subtotal']);
                $this->db->bind(':iva', $totales['iva']);
                $this->db->bind(':total', $totales['total']);
                $this->db->bind(':pef', $datos['pago_efectivo'] ?? 0);
                $this->db->bind(':ptra', $datos['pago_transferencia'] ?? 0);
                $this->db->bind(':spend', $totales['saldo']);
                $this->db->bind(':status', $status);
                $this->db->bind(':origen', $origen);
                $this->db->bind(':obs', $datos['observaciones'] ?? null);
                $this->db->bind(':iva_act', $ivaActivo);
                $this->db->bind(':tasa_iva', $tasaIva);
                $this->db->bind(':vid', $ventaId);
                $this->db->execute();
            } else {
                $this->db->query("INSERT INTO table_facturas
                                  (cliente_id, orden_id, presupuesto_activo_id, placa, modelo_vehiculo,
                                   subtotal, iva_monto, total, pago_efectivo, pago_transferencia, saldo_pendiente,
                                   status, origen, observaciones, iva_activo, tasa_iva, usuario_id)
                                  VALUES
                                  (:cid, :oid, :paid, :placa, :modelo,
                                   :sub, :iva, :total, :pef, :ptra, :spend,
                                   :status, :origen, :obs, :iva_act, :tasa_iva, :uid)");
                $this->db->bind(':cid', $datos['cliente_id'] ?? null);
                $this->db->bind(':oid', $ordenIdPersist);
                $this->db->bind(':paid', $presupuestoActivoId);
                $this->db->bind(':placa', $datos['placa'] ?? null);
                $this->db->bind(':modelo', $datos['modelo_vehiculo'] ?? null);
                $this->db->bind(':sub', $totales['subtotal']);
                $this->db->bind(':iva', $totales['iva']);
                $this->db->bind(':total', $totales['total']);
                $this->db->bind(':pef', $datos['pago_efectivo'] ?? 0);
                $this->db->bind(':ptra', $datos['pago_transferencia'] ?? 0);
                $this->db->bind(':spend', $totales['saldo']);
                $this->db->bind(':status', $status);
                $this->db->bind(':origen', $origen);
                $this->db->bind(':obs', $datos['observaciones'] ?? null);
                $this->db->bind(':iva_act', $ivaActivo);
                $this->db->bind(':tasa_iva', $tasaIva);
                $this->db->bind(':uid', $usuarioId);
                $this->db->execute();
                $ventaId = $this->db->lastInsertId();
            }
            return $ventaId;
        } catch (Exception $e) {
            error_log("Error en guardarCabeceraVenta: " . $e->getMessage());
            throw $e;
        }
    }

    private function vincularClienteVehiculo($placa, $clienteId, $modeloCompleto = '') {
        try {
            if (empty($placa) || empty($clienteId)) return;
            $this->db->query("SELECT placa, cliente_id FROM table_vehiculos WHERE placa = :placa");
            $this->db->bind(':placa', $placa);
            $vehiculo = $this->db->single();
            if ($vehiculo) {
                if ((string)$vehiculo->cliente_id !== (string)$clienteId) {
                    $this->db->query("UPDATE table_vehiculos SET cliente_id = :cid WHERE placa = :placa");
                    $this->db->bind(':cid', $clienteId);
                    $this->db->bind(':placa', $placa);
                    $this->db->execute();
                }
                return;
            }
            $marca = ''; $modelo = '';
            $texto = trim((string)$modeloCompleto);
            if ($texto !== '') {
                $partes = preg_split('/\s+/', $texto, 2);
                if (count($partes) === 2) { $marca = $partes[0]; $modelo = $partes[1]; }
                else { $modelo = $partes[0]; }
            }
            $this->db->query("INSERT INTO table_vehiculos (placa, cliente_id, marca, modelo) VALUES (:placa, :cid, :marca, :modelo)");
            $this->db->bind(':placa', $placa);
            $this->db->bind(':cid', $clienteId);
            $this->db->bind(':marca', $marca !== '' ? mb_strtoupper($marca, 'UTF-8') : null);
            $this->db->bind(':modelo', $modelo !== '' ? mb_strtoupper($modelo, 'UTF-8') : null);
            $this->db->execute();
        } catch (Throwable $e) {
            error_log("vincularClienteVehiculo: " . $e->getMessage());
        }
    }

    /**
     * Sincroniza orden desde borrador de factura (TALLER).
     * Usa aplica_iva (estándar unificado) desde factura_detalle.
     */
    public function sincronizarOrdenDesdeBorradorFactura($facturaId) {
        $this->db->query("SELECT orden_id, origen, status FROM table_facturas WHERE id = :fid");
        $this->db->bind(':fid', $facturaId);
        $factura = $this->db->single();
        if (!$factura || !$factura->orden_id || $factura->status !== 'PENDIENTE' || $factura->origen !== 'TALLER') {
            return false;
        }
        $ordenId = (int)$factura->orden_id;
        $this->db->query("SELECT * FROM table_facturas_detalle WHERE factura_id = :fid ORDER BY id ASC");
        $this->db->bind(':fid', $facturaId);
        $detalles = $this->db->resultSet();

        $this->db->query("DELETE FROM table_orden_repuestos WHERE orden_id = :oid");
        $this->db->bind(':oid', $ordenId);
        $this->db->execute();

        $totalRep = 0.0; $totalMO = 0.0;
        foreach ($detalles as $idx => $d) {
            $cantidad = max(1, (int)$d->cantidad);
            $precio = (float)$d->precio_unitario;
            $ivaPct = (float)($d->iva_porcentaje ?? 0);
            $ivaMonto = (float)($d->iva_monto ?? 0);
            $aplicaIva = (int)($d->aplica_iva ?? 0);
            $subtotal = round($precio * $cantidad, 2);
            $total = round($subtotal + ($aplicaIva ? $ivaMonto : 0), 2);
            $tipoItem = ($d->condicion_item === 'SERVICIO') ? 'MANO_OBRA' : 'REPUESTO';

            $this->db->query("INSERT INTO table_orden_repuestos 
                              (orden_id, producto_id, proveedor_id, descripcion, cantidad, precio_unitario, costo_unitario,
                               condicion_item, tipo_item, subtotal, aplica_iva, iva_porcentaje, iva_monto, total, orden_visual)
                              VALUES (:oid, :pid, :prov, :desc, :cant, :precio, :costo,
                                      :cond, :tipo, :sub, :aplica_iva, :iva_pct, :iva_monto, :total, :orden)");
            $this->db->bind(':oid', $ordenId);
            $this->db->bind(':pid', $d->producto_id ?: null);
            $this->db->bind(':prov', $d->proveedor_id ?: null);
            $this->db->bind(':desc', mb_strtoupper($d->descripcion, 'UTF-8'));
            $this->db->bind(':cant', $cantidad);
            $this->db->bind(':precio', $precio);
            $this->db->bind(':costo', (float)($d->costo_unitario ?? 0));
            $this->db->bind(':cond', $d->condicion_item ?: ($tipoItem === 'MANO_OBRA' ? 'SERVICIO' : 'NUEVO'));
            $this->db->bind(':tipo', $tipoItem);
            $this->db->bind(':sub', $subtotal);
            $this->db->bind(':aplica_iva', $aplicaIva);  // ← ESTÁNDAR UNIFICADO
            $this->db->bind(':iva_pct', $ivaPct);
            $this->db->bind(':iva_monto', $ivaMonto);
            $this->db->bind(':total', $total);
            $this->db->bind(':orden', $idx + 1);
            $this->db->execute();

            if ($tipoItem === 'REPUESTO') $totalRep += $total;
            else $totalMO += $total;
        }
        $this->db->query("UPDATE table_ordenes_servicio SET total_repuestos = :tr, total_mano_obra = :tmo, total_general = :tg WHERE id = :oid");
        $this->db->bind(':tr', round($totalRep, 2));
        $this->db->bind(':tmo', round($totalMO, 2));
        $this->db->bind(':tg', round($totalRep + $totalMO, 2));
        $this->db->bind(':oid', $ordenId);
        $this->db->execute();
        return $ordenId;
    }

    public function obtenerVentaCompleta($id) {
        $this->db->query("SELECT v.*, v.observaciones as observaciones_factura, CONCAT('FAC-', LPAD(v.id, 3, '0')) as id_formateado,
                                 c.nombre as cliente_nombre, c.telefono as cliente_telefono, c.email as cliente_email, 
                                 COALESCE(vh.placa, v.placa) as placa, 
                                 COALESCE(vh.modelo, v.modelo_vehiculo) as modelo_vehiculo,
                                 vh.marca as marca_vehiculo,
                                 COALESCE(st_m.nombre, (SELECT s2.nombre FROM table_facturas_detalle vd2 JOIN table_staff s2 ON vd2.mecanico_id = s2.id WHERE vd2.factura_id = v.id AND vd2.mecanico_id IS NOT NULL LIMIT 1)) as mecanico_nombre,
                                 sv.nombre as vendedor_nombre,
                                 os.kilometraje, os.nivel_combustible, os.diagnostico_entrada as diagnostico_entrada, os.observaciones as observaciones_orden
                          FROM table_facturas v
                          LEFT JOIN table_ordenes_servicio os ON v.orden_id = os.id
                          LEFT JOIN table_staff st_m ON os.mecanico_id = st_m.id
                          LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                          LEFT JOIN table_clientes c ON v.cliente_id = c.id
                          LEFT JOIN table_usuarios u ON v.usuario_id = u.id
                          LEFT JOIN table_staff sv ON u.staff_id = sv.id
                          WHERE v.id = :id");
        $this->db->bind(':id', $id);
        $venta = $this->db->single();
        if ($venta) {
            $venta->detalles = $this->obtenerDetallesVenta($id);
        }
        return $venta;
    }

    public function obtenerDetallesVenta($facturaId) {
        $this->db->query("SELECT fd.*, i.nombre as producto_nombre, i.codigo as producto_codigo, i.marca as producto_marca, 
                                 p.nombre as proveedor_nombre, s.nombre as mecanico_nombre
                          FROM table_facturas_detalle fd
                          LEFT JOIN table_inventario i ON fd.producto_id = i.id
                          LEFT JOIN table_proveedores p ON fd.proveedor_id = p.id
                          LEFT JOIN table_staff s ON fd.mecanico_id = s.id
                          WHERE fd.factura_id = :fid ORDER BY fd.id ASC");
        $this->db->bind(':fid', $facturaId);
        return $this->db->resultSet();
    }

    /**
     * Busca items para facturación - OPTIMIZADO: elimina subquery correlacionada
     */
    public function buscarItems($termino, $facturaActualId = null) {
        $like = "%$termino%";
        
        // Primero obtener productos base
        $this->db->query("SELECT 
                            i.id, i.codigo, i.nombre, i.marca, i.categoria, i.condicion,
                            i.stock, i.stock as stock_total, i.precio, i.costo_promedio, 
                            COALESCE(i.iva, 19.00) as iva,
                            i.oferta_activa, i.oferta_porcentaje, i.oferta_fecha_inicio, i.oferta_fecha_fin,
                            CASE 
                                WHEN i.oferta_activa = 1 AND i.oferta_porcentaje > 0
                                     AND (i.oferta_fecha_inicio IS NULL OR i.oferta_fecha_inicio <= CURDATE())
                                     AND (i.oferta_fecha_fin IS NULL OR i.oferta_fecha_fin >= CURDATE())
                                THEN ROUND(i.precio * (1 - i.oferta_porcentaje / 100), 2)
                                ELSE i.precio
                            END as precio_final,
                            CASE 
                                WHEN i.oferta_activa = 1 AND i.oferta_porcentaje > 0
                                     AND (i.oferta_fecha_inicio IS NULL OR i.oferta_fecha_inicio <= CURDATE())
                                     AND (i.oferta_fecha_fin IS NULL OR i.oferta_fecha_fin >= CURDATE())
                                THEN 1 ELSE 0
                            END as en_oferta_vigente
                          FROM table_inventario i
                          WHERE (i.nombre LIKE :term_nom OR i.categoria LIKE :term_cat OR i.id LIKE :term_id)
                            AND i.estado = 'ACTIVO'
                          ORDER BY i.nombre ASC LIMIT 50");
        $this->db->bind(':term_nom', $like);
        $this->db->bind(':term_cat', $like);
        $this->db->bind(':term_id', $like);
        $productos = $this->db->resultSet();

        if (empty($productos)) return [];

        // Obtener stock por proveedor en UNA query (evita N+1)
        $productIds = array_column($productos, 'id');
        $placeholders = implode(',', array_map(fn($i) => ":pid_$i", array_keys($productIds)));
        
        $sqlStock = "SELECT sp.producto_id, sp.proveedor_id, sp.cantidad, p.nombre as proveedor_nombre, p.es_propio,
                            COALESCE(SUM(CASE 
                                WHEN v.id IS NOT NULL AND vd.factura_id != :factura_actual 
                                THEN vd.cantidad ELSE 0 END), 0) as reservado
                     FROM table_stock_proveedor sp
                     INNER JOIN table_proveedores p ON p.id = sp.proveedor_id
                     LEFT JOIN table_facturas_detalle vd 
                         ON vd.producto_id = sp.producto_id 
                         AND vd.proveedor_id = sp.proveedor_id
                     LEFT JOIN table_facturas v ON v.id = vd.factura_id
                         AND v.status = 'PENDIENTE'
                     WHERE sp.producto_id IN ($placeholders)
                       AND sp.cantidad > 0
                     GROUP BY sp.producto_id, sp.proveedor_id, sp.cantidad, p.nombre, p.es_propio
                     ORDER BY p.es_propio DESC, sp.fecha_creacion ASC";

        $this->db->query($sqlStock);
        $this->db->bind(':factura_actual', (int)($facturaActualId ?? 0));
        foreach ($productIds as $i => $pid) {
            $this->db->bind(":pid_$i", $pid);
        }
        $stockRows = $this->db->resultSet();

        // Agrupar stock por producto
        $stockByProduct = [];
        foreach ($stockRows as $row) {
            $pid = $row->producto_id;
            $disponible = max(0, (int)$row->cantidad - (int)$row->reservado);
            if (!isset($stockByProduct[$pid])) {
                $stockByProduct[$pid] = [
                    'proveedores' => [],
                    'total_disponible' => 0
                ];
            }
            $stockByProduct[$pid]['proveedores'][] = [
                'proveedor_id' => $row->proveedor_id,
                'proveedor_nombre' => $row->proveedor_nombre,
                'es_propio' => $row->es_propio,
                'cantidad' => $row->cantidad,
                'disponible' => $disponible
            ];
            $stockByProduct[$pid]['total_disponible'] += $disponible;
        }

        // Combinar
        foreach ($productos as &$prod) {
            $pid = $prod->id;
            $prod->stock_disponible = $stockByProduct[$pid]['total_disponible'] ?? 0;
            $prod->proveedores = $stockByProduct[$pid]['proveedores'] ?? [];
            // Para compatibilidad con frontend que espera proveedor_id directo
            $prod->proveedor_id = $prod->proveedores[0]['proveedor_id'] ?? null;
            $prod->proveedor_nombre = $prod->proveedores[0]['proveedor_nombre'] ?? null;
        }

        return $productos;
    }

    public function registrarAbono($ventaId, $monto, $metodo) {
        $this->db->query("INSERT INTO table_abonos_clientes (factura_id, monto, metodo_pago, usuario_id) VALUES (:vid, :monto, :metodo, :uid)");
        $this->db->bind(':vid', $ventaId);
        $this->db->bind(':monto', $monto);
        $this->db->bind(':metodo', $metodo);
        $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
        if (!$this->db->execute()) return false;

        $this->db->query("UPDATE table_facturas SET pago_efectivo = pago_efectivo + :monto WHERE id = :vid AND :metodo = 'EFECTIVO'");
        $this->db->bind(':monto', $monto);
        $this->db->bind(':metodo', $metodo);
        $this->db->bind(':vid', $ventaId);
        $this->db->execute();

        $this->db->query("UPDATE table_facturas SET pago_transferencia = pago_transferencia + :monto WHERE id = :vid AND :metodo = 'TRANSFERENCIA'");
        $this->db->bind(':monto', $monto);
        $this->db->bind(':metodo', $metodo);
        $this->db->bind(':vid', $ventaId);
        $this->db->execute();

        $this->db->query("UPDATE table_facturas SET saldo_pendiente = total - (pago_efectivo + pago_transferencia), status = CASE WHEN total - (pago_efectivo + pago_transferencia) <= 0.05 THEN 'COMPLETADO' ELSE 'CREDITO' END WHERE id = :vid");
        $this->db->bind(':vid', $ventaId);
        $this->db->execute();

        $this->db->query("INSERT INTO table_transacciones (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id) VALUES (1, 'INGRESO', 'ABONO_CLIENTE', :monto, :vid, :desc, :uid)");
        $this->db->bind(':monto', $monto);
        $this->db->bind(':vid', $ventaId);
        $this->db->bind(':desc', "ABONO FACTURA #$ventaId ($metodo)");
        $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
        $this->db->execute();

        return true;
    }

    public function procesarDevolucion($ventaId, $detalleId, $destino, $motivo = '') {
        try {
            $this->db->query("SELECT vd.producto_id, vd.proveedor_id, vd.descripcion, vd.cantidad, vd.precio_unitario,
                                     v.fecha, v.subtotal, v.iva_monto, v.total, v.saldo_pendiente,
                                     v.pago_efectivo, v.pago_transferencia
                              FROM table_facturas_detalle vd
                              JOIN table_facturas v ON vd.factura_id = v.id
                              WHERE vd.id = :id AND v.id = :vid");
            $this->db->bind(':id', $detalleId);
            $this->db->bind(':vid', $ventaId);
            $item = $this->db->single();
            if (!$item) throw new Exception("El ítem de la factura no existe.");

            $diasTranscurridos = $this->calcularDiferenciaDias(date('Y-m-d'), $item->fecha);
            $diasGarantia = $this->obtenerDiasGarantia($item->producto_id);
            if ($diasTranscurridos > $diasGarantia) {
                throw new Exception("Plazo de devolución vencido. La garantía para este repuesto es de {$diasGarantia} día(s) y han transcurrido {$diasTranscurridos} día(s).");
            }

            $montoBase = (float)$item->precio_unitario * (int)$item->cantidad;
            $factorIva = ((float)$item->subtotal > 0) ? ((float)$item->iva_monto / (float)$item->subtotal) : 0;
            $ivaDevolver = $montoBase * $factorIva;
            $totalARestar = $montoBase + $ivaDevolver;

            if (!empty($item->producto_id)) {
                if (mb_strtoupper($destino, 'UTF-8') === 'STOCK') {
                    $this->db->query("UPDATE table_inventario SET stock = stock + :cant WHERE id = :pid");
                    $this->db->bind(':cant', $item->cantidad);
                    $this->db->bind(':pid', $item->producto_id);
                    $this->db->execute();
                    require_once APPROOT . '/Models/ModelInventario.php';
                    $invModel = new ModelInventario($this->db);
                    $invModel->registrarMovimiento($item->producto_id, 'DEVOLUCION', $item->cantidad, $ventaId, "Devolución Factura #$ventaId", $item->proveedor_id);
                }
            }

            $this->db->query("INSERT INTO table_devoluciones (factura_id, producto_id, descripcion, cantidad, monto_devuelto, destino, motivo, dias_garantia_aplicado, dias_transcurridos, usuario_id) VALUES (:vid, :pid, :desc, :cant, :monto, :dest, :mot, :dias_gar, :dias_trans, :uid)");
            $this->db->bind(':vid', $ventaId);
            $this->db->bind(':pid', $item->producto_id);
            $this->db->bind(':desc', $item->descripcion);
            $this->db->bind(':cant', $item->cantidad);
            $this->db->bind(':monto', $totalARestar);
            $this->db->bind(':dest', mb_strtoupper($destino, 'UTF-8'));
            $this->db->bind(':mot', $motivo);
            $this->db->bind(':dias_gar', $diasGarantia);
            $this->db->bind(':dias_trans', $diasTranscurridos);
            $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
            $this->db->execute();

            $this->db->query("UPDATE table_facturas SET total = total - :total, saldo_pendiente = saldo_pendiente - :total WHERE id = :vid");
            $this->db->bind(':total', $totalARestar);
            $this->db->bind(':vid', $ventaId);
            $this->db->execute();

            $this->db->query("UPDATE table_facturas SET status = CASE WHEN saldo_pendiente <= 0.05 THEN 'COMPLETADO' ELSE status END WHERE id = :vid");
            $this->db->bind(':vid', $ventaId);
            $this->db->execute();

            return true;
        } catch (Exception $e) {
            error_log("Error en procesarDevolucion: " . $e->getMessage());
            throw $e;
        }
    }

    private function calcularDiferenciaDias($fecha1, $fecha2) {
        $dt1 = new DateTime($fecha1);
        $dt2 = new DateTime($fecha2);
        return $dt1->diff($dt2)->days;
    }

    private function obtenerDiasGarantia($productoId) {
        if (empty($productoId)) return 5;
        $this->db->query("SELECT dias_garantia FROM table_inventario WHERE id = :pid");
        $this->db->bind(':pid', $productoId);
        $row = $this->db->single();
        return $row && $row->dias_garantia !== null ? (int)$row->dias_garantia : 5;
    }

    public function obtenerCreditosVencidos($dias = 15) {
        $this->db->query("SELECT v.id, v.cliente_id, v.placa, v.modelo_vehiculo, v.saldo_pendiente, v.fecha, c.nombre as cliente_nombre
                          FROM table_facturas v
                          LEFT JOIN table_clientes c ON v.cliente_id = c.id
                          WHERE v.status = 'CREDITO' 
                            AND v.saldo_pendiente > 0.05
                            AND v.fecha <= DATE_SUB(CURDATE(), INTERVAL :dias DAY)
                          ORDER BY v.fecha ASC");
        $this->db->bind(':dias', (int)$dias);
        return $this->db->resultSet();
    }

    public function obtenerReporteUtilidad($desde, $hasta) {
        $this->db->query("SELECT 
            COALESCE(SUM(v.total), 0) as total_ventas,
            COALESCE(SUM(v.subtotal), 0) as subtotal_ventas,
            COALESCE(SUM(v.iva_monto), 0) as iva_ventas,
            COALESCE(SUM(vd.costo_unitario * vd.cantidad), 0) as costo_total,
            COALESCE(SUM(v.total) - SUM(vd.costo_unitario * vd.cantidad), 0) as utilidad_bruta
        FROM table_facturas v
        LEFT JOIN table_facturas_detalle vd ON vd.factura_id = v.id
        WHERE v.status IN ('COMPLETADO', 'CREDITO')
          AND v.fecha BETWEEN :desde AND :hasta");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $resumen = $this->db->single();
        
        $this->db->query("SELECT 
            COALESCE(SUM(g.monto), 0) as total_gastos
        FROM table_gastos g
        WHERE g.fecha BETWEEN :desde AND :hasta");
        $this->db->bind(':desde', $desde);
        $this->db->bind(':hasta', $hasta);
        $gastos = $this->db->single();
        
        $utilidadNeta = ($resumen->utilidad_bruta ?? 0) - ($gastos->total_gastos ?? 0);
        
        return (object)[
            'total_ventas' => (float)($resumen->total_ventas ?? 0),
            'subtotal_ventas' => (float)($resumen->subtotal_ventas ?? 0),
            'iva_ventas' => (float)($resumen->iva_ventas ?? 0),
            'costo_total' => (float)($resumen->costo_total ?? 0),
            'utilidad_bruta' => (float)($resumen->utilidad_bruta ?? 0),
            'total_gastos' => (float)($gastos->total_gastos ?? 0),
            'utilidad_neta' => (float)$utilidadNeta,
            'margen_bruto' => ($resumen->total_ventas ?? 0) > 0 ? round((($resumen->utilidad_bruta ?? 0) / ($resumen->total_ventas ?? 1)) * 100, 2) : 0,
            'margen_neto' => ($resumen->total_ventas ?? 0) > 0 ? round(($utilidadNeta / ($resumen->total_ventas ?? 1)) * 100, 2) : 0,
        ];
    }
}