<?php
/**
 * BillingService v3.4 (2026-12-29) — OPTIMIZADO PARA RENDIMIENTO
 * 
 * Cambios críticos:
 *   ✅ Batch fetch de costos reales (elimina N+1 en obtenerCostoRealProducto)
 *   ✅ Optimizado resolverOrigenesStock (elimina subquery correlacionada)
 *   ✅ Usa Database::getInstance() singleton (no new Database())
 *   ✅ Caché de costos por request
 *   ✅ IVA por ítem con aplica_iva estándar
 */

if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}

function getIvaRateSafe(): float {
    if (class_exists('IvaHelper')) {
        return IvaHelper::getRate();
    }
    try {
        $db = Database::getInstance();
        $db->query("SELECT iva FROM table_company_settings WHERE id = 1 LIMIT 1");
        $row = $db->single();
        return ($row && isset($row->iva) && $row->iva !== null) ? (float)str_replace(',', '.', $row->iva) : 0.0;
    } catch (Throwable $e) {
        return 0.0;
    }
}

class BillingService {
    private $db;
    private $facturaModel;
    private $invModel;
    private $cajaModel;
    
    // Caché de costos por request: [productoId][proveedorId] => costo
    private array $costCache = [];

    public function __construct() {
        $this->db = Database::getInstance();
        require_once APPROOT . '/Models/ModelFacturacion.php';
        require_once APPROOT . '/Models/ModelInventario.php';
        require_once APPROOT . '/Models/ModelCaja.php';
        
        $this->facturaModel = new ModelFacturacion($this->db);
        $this->invModel = new ModelInventario($this->db);
        $this->cajaModel = new ModelCaja($this->db);
    }

    public function procesarVentaCompleta($datos, $usuarioId) {
        try {
            $this->db->beginTransaction();

            // 1. Cálculos de totales POR ÍTEM (IVA por ítem)
            $subtotal = 0;
            $iva = 0.0;
            foreach ($datos['items'] as $it) {
                $precio = (float)($it['precio'] ?? 0);
                $cantidad = (int)($it['cantidad'] ?? 0);
                $sub = round($precio * $cantidad, 2);
                $subtotal += $sub;

                // IVA POR ÍTEM: usar aplica_iva (0/1) del payload
                $aplicaIva = isset($it['aplica_iva']) ? (int)$it['aplica_iva'] : 0;
                $ivaPct = isset($it['iva_porcentaje']) ? (float)$it['iva_porcentaje'] : 0;
                $ivaMonto = isset($it['iva_monto']) ? (float)$it['iva_monto'] : 0;
                
                if ($aplicaIva === 1) {
                    if ($ivaMonto > 0) {
                        $iva += $ivaMonto;
                    } elseif ($ivaPct > 0) {
                        $iva += round($sub * ($ivaPct / 100), 2);
                    }
                }
            }
            $subtotal = round($subtotal, 2);
            $iva = round($iva, 2);
            $totalVenta = round($subtotal + $iva, 2);

            $pagoEfe = (float)($datos['pago_efectivo'] ?? 0);
            $pagoTra = (float)($datos['pago_transferencia'] ?? 0);
            $totalPagado = $pagoEfe + $pagoTra;

            if ($totalPagado > $totalVenta + 0.01) {
                throw new Exception(
                    "El pago total ($" . number_format($totalPagado, 2) . ") " .
                    "excede el total de la factura ($" . number_format($totalVenta, 2) . "). " .
                    "Ajuste los montos."
                );
            }

            $saldoPendiente = $totalVenta - $totalPagado;
            
            $status = ($saldoPendiente > 0.05) ? 'CREDITO' : 'COMPLETADO';
            $totales = [
                'subtotal' => $subtotal, 
                'iva' => $iva, 
                'total' => $totalVenta, 
                'saldo' => max(0, $saldoPendiente)
            ];

            // 2. Guardar Cabecera
            $ventaId = $this->facturaModel->guardarCabeceraVenta($datos, $status, $totales, $usuarioId);

            // 3. Limpiar y registrar detalles
            $this->db->query("DELETE FROM table_facturas_detalle WHERE factura_id = :vid");
            $this->db->bind(':vid', $ventaId);
            $this->db->execute();

            // ════════════════════════════════════════════════════════════════
            // OPTIMIZACIÓN: Pre-cargar TODOS los costos reales en UNA sola query
            // ═══════════════════════════════════════════════════════════════
            $productosConProveedores = [];
            foreach ($datos['items'] as $item) {
                if (isset($item['tipo']) && strtoupper($item['tipo']) === 'SERVICIO') continue;
                $pid = (int)$item['id'];
                $prov = $item['proveedor_id'] ?? null;
                if (!isset($this->costCache[$pid])) {
                    $this->costCache[$pid] = [];
                }
                if (!isset($this->costCache[$pid][$prov])) {
                    $productosConProveedores[] = [$pid, $prov];
                }
            }
            if (!empty($productosConProveedores)) {
                $this->prefetchCostosReales($productosConProveedores);
            }

            foreach ($datos['items'] as $item) {
                if (isset($item['tipo']) && strtoupper($item['tipo']) === 'SERVICIO') {
                    $condicionItem = 'SERVICIO';
                } else {
                    $rawCond = strtoupper(trim((string)($item['condicion_item'] ?? '')));
                    $condicionItem = in_array($rawCond, ['NUEVO', 'USADO'], true) ? $rawCond : 'NUEVO';
                }

                $producto = strtoupper($item['tipo'] ?? '') === 'PRODUCTO';
                $origenes = $producto && $status !== 'PENDIENTE'
                    ? $this->resolverOrigenesStock(
                        (int)$item['id'],
                        (int)$item['cantidad'],
                        $item['proveedor_id'] ?? null,
                        (int)($datos['id_db'] ?? 0)
                    )
                    : [[
                        'proveedor_id' => $producto ? ($item['proveedor_id'] ?? null) : null,
                        'cantidad' => (int)$item['cantidad']
                    ]];

                foreach ($origenes as $origen) {
                    // ─── v3.4: Costo REAL desde CACHÉ (pre-cargado) ───
                    $costoProveedor = 0;
                    if ($producto) {
                        $pid = (int)$item['id'];
                        $prov = $origen['proveedor_id'];
                        $costoProveedor = $this->costCache[$pid][$prov] ?? 0.0;
                    }

                    // IVA POR ÍTEM: calcular subtotal_linea, iva_monto, total_linea
                    $precio = (float)$item['precio'];
                    $cantidad = (int)$origen['cantidad'];
                    $aplicaIva = isset($item['aplica_iva']) ? (int)$item['aplica_iva'] : 0;
                    $ivaPct = isset($item['iva_porcentaje']) ? (float)$item['iva_porcentaje'] : 0;
                    $ivaMonto = isset($item['iva_monto']) ? (float)$item['iva_monto'] : 0;
                    $subtotalLinea = round($precio * $cantidad, 2);
                
                    if ($aplicaIva === 1) {
                        if ($ivaMonto == 0 && $ivaPct > 0) {
                            $ivaMonto = round($subtotalLinea * ($ivaPct / 100), 2);
                        }
                    } else {
                        $ivaPct = 0;
                        $ivaMonto = 0;
                    }
                    $totalLinea = round($subtotalLinea + $ivaMonto, 2);

                    $this->db->query("INSERT INTO table_facturas_detalle
                                          (factura_id, producto_id, proveedor_id, mecanico_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, 
                                           aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea)
                                          VALUES (:vid, :pid, :prov, :mid, :desc, :cant, :pre, :costo, :cond, 
                                                  :aplica_iva, :iva_pct, :iva_monto, :subtotal_linea, :total_linea)");
                    $this->db->bind(':vid', $ventaId);
                    $this->db->bind(':pid', $producto ? $item['id'] : null);
                    $this->db->bind(':prov', $origen['proveedor_id']);
                    $this->db->bind(':mid', $datos['mecanico_id'] ?? null);
                    $this->db->bind(':desc', mb_strtoupper($item['nombre'], 'UTF-8'));
                    $this->db->bind(':cant', $origen['cantidad']);
                    $this->db->bind(':pre', $item['precio']);
                    $this->db->bind(':costo', $costoProveedor);
                    $this->db->bind(':cond', $condicionItem);
                    $this->db->bind(':aplica_iva', $aplicaIva);
                    $this->db->bind(':iva_pct', $ivaPct);
                    $this->db->bind(':iva_monto', $ivaMonto);
                    $this->db->bind(':subtotal_linea', $subtotalLinea);
                    $this->db->bind(':total_linea', $totalLinea);
                    $this->db->execute();

                    if ($producto && $status !== 'PENDIENTE') {
                        if (!$this->invModel->descontarStockProveedor(
                            (int)$item['id'],
                            $origen['proveedor_id'],
                            (int)$origen['cantidad']
                        )) {
                            throw new Exception('El stock de ese proveedor cambió. Actualice la factura e intente de nuevo.');
                        }

                        $this->db->query("UPDATE table_inventario
                                          SET stock = stock - :cant
                                          WHERE id = :pid AND stock >= :cantidad_disponible");
                        $this->db->bind(':cant', (int)$origen['cantidad']);
                        $this->db->bind(':pid', (int)$item['id']);
                        $this->db->bind(':cantidad_disponible', (int)$origen['cantidad']);
                        $this->db->execute();
                        if ($this->db->rowCount() === 0) {
                            throw new Exception('El stock general del artículo cambió. Actualice la factura e intente de nuevo.');
                        }

                        $this->invModel->registrarMovimiento(
                            $item['id'],
                            'SALIDA_VENTA',
                            (int)$origen['cantidad'],
                            $ventaId,
                            "Venta Factura #$ventaId",
                            $origen['proveedor_id']
                        );
                    }
                }
            }

            // 4. Registrar movimiento en el Libro Mayor
            $totalPagadoHoy = $pagoEfe + $pagoTra;
            if ($totalPagadoHoy > 0 && $status !== 'PENDIENTE') {
                $this->db->query("INSERT INTO table_transacciones (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id) 
                                  VALUES (1, 'INGRESO', 'VENTA', :monto, :ref, :desc, :uid)");
                $this->db->bind(':monto', $totalPagadoHoy);
                $this->db->bind(':ref', $ventaId);
                $this->db->bind(':desc', "VENTA FACTURA #$ventaId (EFE: $pagoEfe, TRA: $pagoTra)");
                $this->db->bind(':uid', $usuarioId);
                $this->db->execute();
            }

            $this->db->commit();
            return $ventaId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Pre-carga TODOS los costos reales en UNA sola query usando IN (...)
     * Elimina N+1 queries (2 queries por producto → 1 query total)
     */
    private function prefetchCostosReales(array $productosConProveedores): void {
        if (empty($productosConProveedores)) return;

        // Construir placeholders para IN clause
        $placeholders = [];
        $params = [];
        foreach ($productosConProveedores as $i => [$pid, $prov]) {
            $phPid = ":pid_$i";
            $phProv = ":prov_$i";
            $placeholders[] = "($phPid, $phProv)";
            $params[$phPid] = $pid;
            $params[$phProv] = $prov;
        }
        $inClause = implode(', ', $placeholders);

        // Query única: último costo de compra por (producto, proveedor)
        $sql = "SELECT cd.producto_id, c.proveedor_id, cd.costo_unitario
                FROM table_compras_detalle cd
                INNER JOIN table_compras c ON c.id = cd.compra_id
                WHERE (cd.producto_id, c.proveedor_id) IN ($inClause)
                  AND c.status IN ('PENDIENTE','PAGADO')
                  AND cd.costo_unitario > 0
                ORDER BY c.fecha DESC, cd.id DESC";

        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        $rows = $this->db->resultSet();

        // Tomar el primero por (producto, proveedor) = último costo
        $seen = [];
        foreach ($rows as $row) {
            $key = $row->producto_id . '|' . $row->proveedor_id;
            if (!isset($seen[$key])) {
                $this->costCache[$row->producto_id][$row->proveedor_id] = (float)$row->costo_unitario;
                $seen[$key] = true;
            }
        }

        // Fallback para productos sin costo en compras: buscar cualquier proveedor
        $missing = [];
        foreach ($productosConProveedores as [$pid, $prov]) {
            if (!isset($this->costCache[$pid][$prov])) {
                $missing[] = $pid;
            }
        }

        if (!empty($missing)) {
            $uniqueMissing = array_unique($missing);
            $phs = implode(', ', array_map(fn($i) => ":pid_miss_$i", array_keys($uniqueMissing)));
            $params2 = [];
            foreach ($uniqueMissing as $i => $pid) {
                $params2[":pid_miss_$i"] = $pid;
            }

            $sql2 = "SELECT cd.producto_id, c.proveedor_id, cd.costo_unitario
                     FROM table_compras_detalle cd
                     INNER JOIN table_compras c ON c.id = cd.compra_id
                     WHERE cd.producto_id IN ($phs)
                       AND c.status IN ('PENDIENTE','PAGADO')
                       AND cd.costo_unitario > 0
                     ORDER BY c.fecha DESC, cd.id DESC";

            $this->db->query($sql2);
            foreach ($params2 as $k => $v) $this->db->bind($k, $v);
            $rows2 = $this->db->resultSet();

            $seen2 = [];
            foreach ($rows2 as $row) {
                $key = $row->producto_id . '|' . $row->proveedor_id;
                if (!isset($seen2[$key])) {
                    $this->costCache[$row->producto_id][$row->proveedor_id] = (float)$row->costo_unitario;
                    $seen2[$key] = true;
                }
            }
        }
    }

    /**
     * v3.4: Resuelve orígenes de stock SIN subquery correlacionada.
     * Usa una sola query con JOIN y agregación.
     */
    private function resolverOrigenesStock($productoId, $cantidad, $proveedorSeleccionado, $facturaActualId) {
        if ($cantidad <= 0) {
            throw new Exception('La cantidad del artículo debe ser mayor a cero.');
        }

        // Query optimizada: stock disponible = cantidad - reservado (PENDIENTE en otras facturas)
        // Usa LEFT JOIN + COALESCE en lugar de subquery correlacionada
        $sql = "SELECT sp.proveedor_id, sp.cantidad, p.es_propio, sp.fecha_creacion,
                       COALESCE(SUM(CASE 
                           WHEN vd.factura_id != :factura_actual 
                           THEN vd.cantidad ELSE 0 END), 0) as reservado
                FROM table_stock_proveedor sp
                INNER JOIN table_proveedores p ON p.id = sp.proveedor_id
                LEFT JOIN table_facturas_detalle vd 
                    ON vd.producto_id = sp.producto_id 
                    AND vd.proveedor_id = sp.proveedor_id
                LEFT JOIN table_facturas v ON v.id = vd.factura_id
                    AND v.status = 'PENDIENTE'
                WHERE sp.producto_id = :producto_id 
                  AND sp.cantidad > 0
                GROUP BY sp.proveedor_id, sp.cantidad, p.es_propio, sp.fecha_creacion
                ORDER BY p.es_propio DESC, sp.fecha_creacion ASC, sp.proveedor_id ASC";

        $this->db->query($sql);
        $this->db->bind(':factura_actual', (int)$facturaActualId);
        $this->db->bind(':producto_id', $productoId);
        $origenes = $this->db->resultSet();

        if ($proveedorSeleccionado !== null && $proveedorSeleccionado !== '') {
            foreach ($origenes as $origen) {
                if ((string)$origen->proveedor_id !== (string)$proveedorSeleccionado) {
                    continue;
                }
                $disponible = max(0, (int)$origen->cantidad - (int)$origen->reservado);
                if ($disponible < $cantidad) {
                    throw new Exception('No hay suficiente stock disponible de ese proveedor.');
                }
                return [[
                    'proveedor_id' => $origen->proveedor_id,
                    'cantidad' => $cantidad
                ]];
            }
            throw new Exception('El proveedor seleccionado ya no tiene stock disponible para este artículo.');
        }

        $porAsignar = $cantidad;
        $resultado = [];
        foreach ($origenes as $origen) {
            $disponible = max(0, (int)$origen->cantidad - (int)$origen->reservado);
            if ($disponible === 0) continue;
            $asignado = min($porAsignar, $disponible);
            $resultado[] = [
                'proveedor_id' => $origen->proveedor_id,
                'cantidad' => $asignado
            ];
            $porAsignar -= $asignado;
            if ($porAsignar === 0) break;
        }

        if ($porAsignar > 0) {
            throw new Exception('No hay suficiente stock disponible entre los proveedores para completar la venta.');
        }
        return $resultado;
    }

    public function registrarAbonoSeguro($ventaId, $monto, $metodo) {
        try {
            $this->db->beginTransaction();
            $res = $this->facturaModel->registrarAbono($ventaId, $monto, $metodo);
            if (!$res) throw new Exception("No se pudo registrar el abono.");
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function procesarDevolucionSegura($input) {
        try {
            $this->db->beginTransaction();
            
            $res = $this->facturaModel->procesarDevolucion($input['factura_id'], $input['detalle_id'], $input['destino']);
            
            if (!$res) throw new Exception("Error interno al procesar la devolución en el modelo.");

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error en BillingService::procesarDevolucionSegura: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * v3.4: Obtiene costo real desde CACHÉ (pre-cargado por prefetchCostosReales).
     * Ya NO hace queries individuales.
     */
    private function obtenerCostoRealProducto($productoId, $proveedorId = null) {
        if (empty($productoId)) return 0.0;
        
        $provKey = $proveedorId ?? 'NULL';
        return $this->costCache[$productoId][$provKey] ?? 0.0;
    }
}