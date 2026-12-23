<?php
/**
 * BillingService
 * Orquestador de lógica de negocio para facturación, abonos y devoluciones.
 * 
 * v3.3 (2026-12-11) — FIX DEFINITIVO COSTO VS OFERTA:
 *   • obtenerCostoRealProducto() busca en table_compras_detalle y toma
 *     el último costo de compra REAL del proveedor.
 *   • Se ignora absolutamente cualquier costo o precio que venga del
 *     frontend ($item['costo_promedio'] o similares) para evitar que
 *     las ofertas de venta contaminen el costo del proveedor.
 *   • Si no se encuentra historial de compra, usa el costo_promedio o
 *     ultimo_costo del inventario, pero NUNCA el precio de venta.
 */
// Cargar IvaHelper de forma robusta
if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}

/**
 * Obtiene la tasa de IVA de forma segura con fallback
 */
function getIvaRateSafe(): float {
    if (class_exists('IvaHelper')) {
        return IvaHelper::getRate();
    }
    // Fallback: leer directamente de BD
    try {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT iva FROM table_company_settings WHERE id = 1 LIMIT 1");
        $row = $stmt ? $stmt->single() : null;
        return ($row && isset($row->iva) && $row->iva !== null) ? (float)str_replace(',', '.', $row->iva) : 19.0;
    } catch (Throwable $e) {
        return 19.0;
    }
}

class BillingService {
    private $db;
    private $facturaModel;
    private $invModel;
    private $cajaModel;

    public function __construct() {
        $this->db = new Database();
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
                    // ─── v3.3: Costo REAL ESTRICTO desde BD ───
                    $costoProveedor = 0;
                    if ($producto) {
                        $costoProveedor = $this->obtenerCostoRealProducto(
                            (int)$item['id'],
                            $origen['proveedor_id']
                        );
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

    private function resolverOrigenesStock($productoId, $cantidad, $proveedorSeleccionado, $facturaActualId) {
        if ($cantidad <= 0) {
            throw new Exception('La cantidad del artículo debe ser mayor a cero.');
        }

        $this->db->query("SELECT sp.proveedor_id, sp.cantidad, p.es_propio, sp.fecha_creacion,
                                 COALESCE((
                                     SELECT SUM(vd.cantidad)
                                     FROM table_facturas_detalle vd
                                     INNER JOIN table_facturas v ON vd.factura_id = v.id
                                     WHERE vd.producto_id = sp.producto_id
                                       AND vd.proveedor_id = sp.proveedor_id
                                       AND v.status = 'PENDIENTE'
                                       AND vd.factura_id != :factura_actual
                                 ), 0) as reservado
                          FROM table_stock_proveedor sp
                          INNER JOIN table_proveedores p ON p.id = sp.proveedor_id
                          WHERE sp.producto_id = :producto_id AND sp.cantidad > 0
                          ORDER BY p.es_propio DESC, sp.fecha_creacion ASC, sp.proveedor_id ASC");
        $this->db->bind(':factura_actual', (int)$facturaActualId);
        $this->db->bind(':producto_id', $productoId);
        $origenes = $this->db->resultSet();

        if ($proveedorSeleccionado !== null && $proveedorSeleccionado !== '') {
            foreach ($origenes as $origen) {
                if ((string)$origen->proveedor_id !== (string)$proveedorSeleccionado) {
                    continue;
                }
                if ((int)$origen->cantidad - (int)$origen->reservado < $cantidad) {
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
            if ($disponible === 0) {
                continue;
            }
            $asignado = min($porAsignar, $disponible);
            $resultado[] = [
                'proveedor_id' => $origen->proveedor_id,
                'cantidad' => $asignado
            ];
            $porAsignar -= $asignado;
            if ($porAsignar === 0) {
                break;
            }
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
     * v3.3: Resuelve el costo real de un producto ESTRICTAMENTE desde BD.
     * 
     * Prioridad:
     *   1. table_compras_detalle (mismo proveedor)
     *   2. table_compras_detalle (cualquier proveedor)
     *   3. 0.00 (NO usa costo_promedio/ultimo_costo del inventario porque
     *      esos valores pueden estar contaminados por ofertas/descuentos de venta)
     * 
     * NUNCA usa el precio de venta ni ofertas.
     */
    private function obtenerCostoRealProducto($productoId, $proveedorId = null) {
        if (empty($productoId)) {
            return 0.0;
        }

        // 1) Último costo de compra del mismo proveedor
        if (!empty($proveedorId)) {
            $this->db->query("SELECT cd.costo_unitario
                              FROM table_compras_detalle cd
                              INNER JOIN table_compras c ON c.id = cd.compra_id
                              WHERE cd.producto_id = :pid
                                AND c.proveedor_id = :prov
                                AND c.status IN ('PENDIENTE','PAGADO')
                                AND cd.costo_unitario > 0
                              ORDER BY c.fecha DESC, cd.id DESC
                              LIMIT 1");
            $this->db->bind(':pid', (int)$productoId);
            $this->db->bind(':prov', $proveedorId);
            $row = $this->db->single();
            if ($row && (float)$row->costo_unitario > 0) {
                return (float)$row->costo_unitario;
            }
        }

        // 2) Último costo de compra de cualquier proveedor
        $this->db->query("SELECT cd.costo_unitario
                          FROM table_compras_detalle cd
                          INNER JOIN table_compras c ON c.id = cd.compra_id
                          WHERE cd.producto_id = :pid
                            AND c.status IN ('PENDIENTE','PAGADO')
                            AND cd.costo_unitario > 0
                          ORDER BY c.fecha DESC, cd.id DESC
                          LIMIT 1");
        $this->db->bind(':pid', (int)$productoId);
        $row = $this->db->single();
        if ($row && (float)$row->costo_unitario > 0) {
            return (float)$row->costo_unitario;
        }

        // 3) NO hay fallback a costo_promedio/ultimo_costo del inventario
        // porque esos valores pueden estar contaminados por ofertas de venta
        return 0.0;
    }
}