<?php
/**
 * BillingService
 * Orquestador de lógica de negocio para facturación, abonos y devoluciones.
 * 
 * v3.1 (2026-10-21) — CONDICIÓN + SNAPSHOT:
 *   • procesarVentaCompleta() ahora persiste `condicion_item` en
 *     table_facturas_detalle. Es el snapshot histórico de la condición
 *     del repuesto al momento de la venta (NUEVO|USADO|SERVICIO).
 *   • El payload `$datos['items'][]` puede traer `condicion_item`. Si no
 *     viene, se infiere: SERVICIO si tipo=SERVICIO, NUEVO en otro caso.
 */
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

    /**
     * Procesa una venta completa (Cabecera, Detalles, Stock, Caja)
     * 
     * v3.1: persiste condicion_item en table_facturas_detalle.
     */
    public function procesarVentaCompleta($datos, $usuarioId) {
        try {
            $this->db->beginTransaction();

            // 1. Cálculos de totales
            $subtotal = 0;
            foreach($datos['items'] as $it) $subtotal += ($it['precio'] * $it['cantidad']);
            
            $tasaIva = (float)($datos['tasa_iva'] ?? 19);
            $iva = ($datos['aplicar_iva'] ?? false || !empty($datos['iva_activo'])) ? ($subtotal * ($tasaIva / 100)) : 0;
            $totalVenta = $subtotal + $iva;
            
            $pagoEfe = (float)($datos['pago_efectivo'] ?? 0);
            $pagoTra = (float)($datos['pago_transferencia'] ?? 0);
            $totalPagado = $pagoEfe + $pagoTra;

            // ─── FIX v3.10: Validar que el pago no exceda el total ───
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
                // ─── v3.1: resolver condicion_item ───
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
                    $this->db->query("INSERT INTO table_facturas_detalle
                                      (factura_id, producto_id, proveedor_id, mecanico_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item)
                                      VALUES (:vid, :pid, :prov, :mid, :desc, :cant, :pre, :costo, :cond)");
                    $this->db->bind(':vid', $ventaId);
                    $this->db->bind(':pid', $producto ? $item['id'] : null);
                    $this->db->bind(':prov', $origen['proveedor_id']);
                    $this->db->bind(':mid', $datos['mecanico_id'] ?? null);
                    $this->db->bind(':desc', mb_strtoupper($item['nombre'], 'UTF-8'));
                    $this->db->bind(':cant', $origen['cantidad']);
                    $this->db->bind(':pre', $item['precio']);
                    $this->db->bind(':costo', $item['costo_promedio'] ?? $item['ultimo_costo'] ?? 0);
                    $this->db->bind(':cond', $condicionItem);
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

            // 4. Registrar movimiento en el Libro Mayor (table_transacciones)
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

    /**
     * Registra un abono a una factura a crédito garantizando la transacción.
     */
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

    /**
     * Procesa la devolución de un ítem de factura.
     */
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
}