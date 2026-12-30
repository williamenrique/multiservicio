<?php
/**
 * ModelPresupuesto v4.1 (2026-12-29) — CORREGIDO Y OPTIMIZADO
 * 
 * Cambios críticos:
 *   ✅ Usa IvaHelper::getRate() en lugar de query directa a BD
 *   ✅ convertirAVenta() incluye aplica_iva, subtotal_linea, total_linea en factura_detalle
 *   ✅ Usa Database::getInstance() singleton
 *   ✅ IVA por ítem con aplica_iva estándar
 */

if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}

class ModelPresupuesto {
    private $db;

    public function __construct($db = null) {
        $this->db = $db ?: \App\Core\Database::getInstance();
    }

    public function crear($data) {
        try {
            $this->db->beginTransaction();

            $tasaConfig = IvaHelper::getRate(); // ← USA IVAHELPER
            $numero = $this->generarNumero();
            $fechaEmision = $data['fecha_emision'] ?? date('Y-m-d');
            $validezDias = (int)($data['validez_dias'] ?? 30);
            if ($validezDias <= 0) {
                $validezDias = 30;
            }
            $fechaVencimiento = $this->calcularFechaVencimiento($data);

            $itemsNormalizados = [];
            $subtotalCalc = 0.0;
            $ivaCalc = 0.0;
            $totalCalc = 0.0;
            $ivaActivoCalc = 0;

            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $index => $item) {
                    $it = $this->normalizarItem($item, $index, $tasaConfig);
                    if ($it['condicion_item'] === null && $it['producto_id'] !== null) {
                        $it['condicion_item'] = $this->resolverCondicionProducto($it['producto_id']);
                    }
                    $itemsNormalizados[] = $it;
                    $subtotalCalc = round($subtotalCalc + $it['subtotal'], 2);
                    $ivaCalc = round($ivaCalc + $it['iva_monto'], 2);
                    $totalCalc = round($totalCalc + $it['total'], 2);
                    if ($it['aplica_iva'] === 1) {
                        $ivaActivoCalc = 1;
                    }
                }
            }

            $this->db->query("INSERT INTO table_presupuestos
                              (numero, cliente_id, cliente_nombre, cliente_cedula, cliente_telefono,
                               cliente_email, cliente_direccion, vehiculo_placa, vehiculo_marca,
                               vehiculo_modelo, vehiculo_anio, vehiculo_color,
                               subtotal, iva_monto, total, iva_activo, tasa_iva,
                               estado, validez_dias, fecha_emision, fecha_vencimiento,
                               observaciones, condiciones, usuario_id)
                              VALUES
                              (:numero, :cliente_id, :cliente_nombre, :cliente_cedula, :cliente_telefono,
                               :cliente_email, :cliente_direccion, :vehiculo_placa, :vehiculo_marca,
                               :vehiculo_modelo, :vehiculo_anio, :vehiculo_color,
                               :subtotal, :iva_monto, :total, :iva_activo, :tasa_iva,
                               :estado, :validez_dias, :fecha_emision, :fecha_vencimiento,
                               :observaciones, :condiciones, :usuario_id)");

            $this->db->bind(':numero', $numero);
            $this->db->bind(':cliente_id', $data['cliente_id'] ?? null);
            $this->db->bind(':cliente_nombre', mb_strtoupper($data['cliente_nombre'] ?? '', 'UTF-8'));
            $this->db->bind(':cliente_cedula', !empty($data['cliente_cedula']) ? mb_strtoupper($data['cliente_cedula'], 'UTF-8') : null);
            $this->db->bind(':cliente_telefono', $data['cliente_telefono'] ?? null);
            $this->db->bind(':cliente_email', !empty($data['cliente_email']) ? mb_strtolower($data['cliente_email'], 'UTF-8') : null);
            $this->db->bind(':cliente_direccion', !empty($data['cliente_direccion']) ? mb_strtoupper($data['cliente_direccion'], 'UTF-8') : null);
            $this->db->bind(':vehiculo_placa', !empty($data['vehiculo_placa']) ? mb_strtoupper(trim($data['vehiculo_placa']), 'UTF-8') : null);
            $this->db->bind(':vehiculo_marca', !empty($data['vehiculo_marca']) ? mb_strtoupper($data['vehiculo_marca'], 'UTF-8') : null);
            $this->db->bind(':vehiculo_modelo', !empty($data['vehiculo_modelo']) ? mb_strtoupper($data['vehiculo_modelo'], 'UTF-8') : null);
            $this->db->bind(':vehiculo_anio', !empty($data['vehiculo_anio']) ? (int)$data['vehiculo_anio'] : null);
            $this->db->bind(':vehiculo_color', !empty($data['vehiculo_color']) ? mb_strtoupper($data['vehiculo_color'], 'UTF-8') : null);
            $this->db->bind(':subtotal', $subtotalCalc);
            $this->db->bind(':iva_monto', $ivaCalc);
            $this->db->bind(':total', $totalCalc);
            $this->db->bind(':iva_activo', $ivaActivoCalc);
            $this->db->bind(':tasa_iva', isset($data['tasa_iva']) ? (float)$data['tasa_iva'] : $tasaConfig);
            $this->db->bind(':estado', $data['estado'] ?? 'BORRADOR');
            $this->db->bind(':validez_dias', $validezDias);
            $this->db->bind(':fecha_emision', $fechaEmision);
            $this->db->bind(':fecha_vencimiento', $fechaVencimiento);
            $this->db->bind(':observaciones', !empty($data['observaciones']) ? mb_strtoupper($data['observaciones'], 'UTF-8') : null);
            $this->db->bind(':condiciones', !empty($data['condiciones']) ? mb_strtoupper($data['condiciones'], 'UTF-8') : null);
            $this->db->bind(':usuario_id', $data['usuario_id']);

            if (!$this->db->execute()) {
                throw new Exception("Error al crear la cabecera del presupuesto");
            }

            $presupuestoId = $this->db->lastInsertId();

            // Insertar items
            foreach ($itemsNormalizados as $idx => $it) {
                $this->db->query("INSERT INTO table_presupuestos_detalle
                                  (presupuesto_id, producto_id, tipo_item, condicion_item, aplica_iva,
                                   descripcion, cantidad, precio_unitario, descuento_porcentaje, descuento_monto,
                                   subtotal, iva_porcentaje, iva_monto, total, orden_visual, notas)
                                  VALUES
                                  (:pid, :prod_id, :tipo, :cond, :aplica_iva,
                                   :desc, :cant, :precio, :desc_pct, :desc_monto,
                                   :sub, :iva_pct, :iva_monto, :total, :orden, :notas)");
                $this->db->bind(':pid', $presupuestoId);
                $this->db->bind(':prod_id', $it['producto_id']);
                $this->db->bind(':tipo', $it['tipo_item']);
                $this->db->bind(':cond', $it['condicion_item']);
                $this->db->bind(':aplica_iva', $it['aplica_iva']);
                $this->db->bind(':desc', $it['descripcion']);
                $this->db->bind(':cant', $it['cantidad']);
                $this->db->bind(':precio', $it['precio_unitario']);
                $this->db->bind(':desc_pct', $it['descuento_porcentaje']);
                $this->db->bind(':desc_monto', $it['descuento_monto']);
                $this->db->bind(':sub', $it['subtotal']);
                $this->db->bind(':iva_pct', $it['iva_porcentaje']);
                $this->db->bind(':iva_monto', $it['iva_monto']);
                $this->db->bind(':total', $it['total']);
                $this->db->bind(':orden', $it['orden_visual']);
                $this->db->bind(':notas', $it['notas']);
                $this->db->execute();
            }

            // Reservar stock si hay productos
            if (!empty($itemsNormalizados)) {
                $this->reservarStockPresupuesto($presupuestoId, $itemsNormalizados);
            }

            $this->db->commit();
            return $presupuestoId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function normalizarItem($item, $index, $tasaConfig = 19.00) {
        $tipo = strtoupper($item['tipo_item'] ?? 'PRODUCTO');
        $productoId = ($tipo === 'PRODUCTO') ? ($item['producto_id'] ?? null) : null;
        if (empty($productoId)) {
            $productoId = null;
        }

        $descripcion = trim((string)($item['descripcion'] ?? $item['nombre'] ?? ''));
        if ($descripcion === '') {
            $descripcion = 'ITEM SIN DESCRIPCIÓN';
        }

        $condicionItem = null;
        if ($tipo === 'SERVICIO') {
            $condicionItem = 'SERVICIO';
        } else {
            $rawCond = isset($item['condicion_item']) ? strtoupper(trim((string)$item['condicion_item'])) : '';
            if (in_array($rawCond, ['NUEVO', 'USADO'], true)) {
                $condicionItem = $rawCond;
            }
        }

        $cantidad = max(1, (int)($item['cantidad'] ?? 1));
        $precioUnitario = max(0.0, (float)($item['precio_unitario'] ?? 0));
        $descPct = min(100.0, max(0.0, (float)($item['descuento_porcentaje'] ?? 0)));
        $bruto = round($cantidad * $precioUnitario, 2);
        $descMonto = round($bruto * ($descPct / 100), 2);
        $subtotal = round($bruto - $descMonto, 2);

        $aplicaIva = (isset($item['aplica_iva']) && (int)$item['aplica_iva'] === 1) ? 1 : 0;
        $ivaPorcentaje = isset($item['iva_porcentaje']) ? (float)$item['iva_porcentaje'] : 0.0;
        if ($aplicaIva === 1) {
            if ($ivaPorcentaje <= 0) {
                $ivaPorcentaje = (float)$tasaConfig;
            }
            $ivaMonto = round($subtotal * ($ivaPorcentaje / 100), 2);
        } else {
            $ivaPorcentaje = 0.0;
            $ivaMonto = 0.0;
        }
        $total = round($subtotal + $ivaMonto, 2);

        return [
            'producto_id'          => $productoId,
            'tipo_item'            => $tipo,
            'condicion_item'       => $condicionItem,
            'aplica_iva'           => $aplicaIva,
            'descripcion'          => $descripcion,
            'cantidad'             => $cantidad,
            'precio_unitario'      => $precioUnitario,
            'descuento_porcentaje' => $descPct,
            'descuento_monto'      => $descMonto,
            'subtotal'             => $subtotal,
            'iva_porcentaje'       => $ivaPorcentaje,
            'iva_monto'            => $ivaMonto,
            'total'                => $total,
            'orden_visual'         => (int)($item['orden_visual'] ?? $index),
            'notas'                => $item['notas'] ?? null,
        ];
    }

    public function convertirAVenta($id, $usuarioId, $datosPago = []) {
        try {
            $this->db->beginTransaction();

            $presupuesto = $this->obtenerCompleto((int)$id);
            if (!$presupuesto) {
                throw new Exception("Presupuesto no encontrado");
            }

            $estadosValidos = ['BORRADOR', 'ENVIADO', 'ACTIVO', 'ANEXADO', 'ACEPTADO', 'EN_PROCESO'];
            if (!in_array($presupuesto->estado, $estadosValidos)) {
                throw new Exception("El presupuesto no puede convertirse desde el estado {$presupuesto->estado}");
            }

            foreach ($presupuesto->items as $item) {
                if ($item->tipo_item === 'PRODUCTO' && $item->producto_id) {
                    if ((int)$item->stock_actual < (int)$item->cantidad) {
                        throw new Exception("Stock físico insuficiente para '{$item->producto_nombre}'. Disponible: {$item->stock_actual}, Requerido: {$item->cantidad}");
                    }
                }
            }

            $origenesStock = $this->descontarStockFisicoReal($id, $id);

            $pagoEfectivo = (float)($datosPago['pago_efectivo'] ?? $presupuesto->total);
            $pagoTransferencia = (float)($datosPago['pago_transferencia'] ?? 0);
            $saldoPendiente = max(0, $presupuesto->total - ($pagoEfectivo + $pagoTransferencia));
            $status = $saldoPendiente > 0.01 ? 'CREDITO' : 'COMPLETADO';

            $this->db->query("INSERT INTO table_facturas
                              (cliente_id, placa, modelo_vehiculo, subtotal, iva_monto, total,
                               pago_efectivo, pago_transferencia, saldo_pendiente, usuario_id, status, origen, observaciones, iva_activo, tasa_iva)
                              VALUES
                              (:cid, :placa, :modelo, :sub, :iva, :total, :pef, :ptra, :spend, :uid, :status, :origen, :obs, :iva_activo, :tasa_iva)");

            $this->db->bind(':cid', $presupuesto->cliente_id);
            $this->db->bind(':placa', $presupuesto->vehiculo_placa);
            $this->db->bind(':modelo', trim(($presupuesto->vehiculo_marca ?? '') . ' ' . ($presupuesto->vehiculo_modelo ?? '')));
            $this->db->bind(':sub', $presupuesto->subtotal);
            $this->db->bind(':iva', $presupuesto->iva_monto);
            $this->db->bind(':total', $presupuesto->total);
            $this->db->bind(':pef', $pagoEfectivo);
            $this->db->bind(':ptra', $pagoTransferencia);
            $this->db->bind(':spend', $saldoPendiente);
            $this->db->bind(':uid', $usuarioId);
            $this->db->bind(':status', $status);
            $this->db->bind(':origen', 'PRESUPUESTO');
            $this->db->bind(':obs', mb_strtoupper("Venta generada desde Presupuesto #{$presupuesto->numero}. " . ($presupuesto->observaciones ?? ''), 'UTF-8'));
            $this->db->bind(':iva_activo', (int)($presupuesto->iva_activo ?? 0));
            $this->db->bind(':tasa_iva', (float)($presupuesto->tasa_iva ?? 0));
            $this->db->execute();

            $ventaId = $this->db->lastInsertId();

            foreach ($presupuesto->items as $item) {
                $condicionItem = $item->condicion_item ?? null;
                if ($condicionItem === null && !empty($item->producto_id)) {
                    $condicionItem = $this->resolverCondicionProducto($item->producto_id);
                }
                if ($condicionItem === null && $item->tipo_item === 'SERVICIO') {
                    $condicionItem = 'SERVICIO';
                }

                $producto = $item->tipo_item === 'PRODUCTO' && !empty($item->producto_id);
                $cantidadRestante = $producto ? (int)$item->cantidad : 0;
                $asignaciones = [];
                while ($cantidadRestante > 0) {
                    if (empty($origenesStock[$item->producto_id])) {
                        throw new Exception('No se pudo asociar el stock del presupuesto a un proveedor.');
                    }
                    $indiceOrigen = array_key_first($origenesStock[$item->producto_id]);
                    $origen = &$origenesStock[$item->producto_id][$indiceOrigen];
                    $cantidadAsignada = min($cantidadRestante, (int)$origen['cantidad']);
                    $asignaciones[] = [
                        'proveedor_id' => $origen['proveedor_id'],
                        'cantidad' => $cantidadAsignada
                    ];
                    $origen['cantidad'] -= $cantidadAsignada;
                    $cantidadRestante -= $cantidadAsignada;
                    unset($origen);
                    if ($origenesStock[$item->producto_id][$indiceOrigen]['cantidad'] === 0) {
                        unset($origenesStock[$item->producto_id][$indiceOrigen]);
                    }
                }

                foreach ($asignaciones as $asig) {
                    $cantidad = $asig['cantidad'];
                    $proveedorId = $asig['proveedor_id'];
                    $precio = (float)$item->precio_unitario;
                    $aplicaIva = (int)($item->aplica_iva ?? 0);
                    $ivaPct = (float)($item->iva_porcentaje ?? 0);
                    $ivaMonto = (float)($item->iva_monto ?? 0);
                    $subtotal = round($precio * $cantidad, 2);
                    $totalLinea = round($subtotal + ($aplicaIva ? $ivaMonto : 0), 2);

                    $this->db->query("INSERT INTO table_facturas_detalle
                                      (factura_id, producto_id, proveedor_id, descripcion, cantidad, precio_unitario, costo_unitario,
                                       condicion_item, aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea)
                                      VALUES
                                      (:fid, :pid, :prov, :desc, :cant, :pre, :costo,
                                       :cond, :aplica_iva, :iva_pct, :iva_monto, :subtotal_linea, :total_linea)");
                    $this->db->bind(':fid', $ventaId);
                    $this->db->bind(':pid', $producto ? $item->producto_id : null);
                    $this->db->bind(':prov', $proveedorId);
                    $this->db->bind(':desc', mb_strtoupper($item->descripcion, 'UTF-8'));
                    $this->db->bind(':cant', $cantidad);
                    $this->db->bind(':pre', $precio);
                    $this->db->bind(':costo', 0); // Costo se resuelve en BillingService si necesario
                    $this->db->bind(':cond', $condicionItem);
                    $this->db->bind(':aplica_iva', $aplicaIva); // ← ESTÁNDAR UNIFICADO
                    $this->db->bind(':iva_pct', $ivaPct);
                    $this->db->bind(':iva_monto', $ivaMonto);
                    $this->db->bind(':subtotal_linea', $subtotal); // ← NUEVO
                    $this->db->bind(':total_linea', $totalLinea); // ← NUEVO
                    $this->db->execute();
                }
            }

            // Actualizar estado del presupuesto
            $this->db->query("UPDATE table_presupuestos SET estado = 'CONVERTIDO', fecha_activacion = NOW(), usuario_activacion_id = :uid WHERE id = :pid");
            $this->db->bind(':uid', $usuarioId);
            $this->db->bind(':pid', $id);
            $this->db->execute();

            // Liberar reservas
            $this->db->query("UPDATE table_presupuestos_reservas SET estado = 'FACTURADA', cantidad_liberada = cantidad_reservada, fecha_liberacion = NOW(), usuario_liberacion_id = :uid WHERE presupuesto_id = :pid AND estado = 'RESERVADA'");
            $this->db->bind(':uid', $usuarioId);
            $this->db->bind(':pid', $id);
            $this->db->execute();

            // Registrar transacción
            $totalPagado = $pagoEfectivo + $pagoTransferencia;
            if ($totalPagado > 0) {
                $this->db->query("INSERT INTO table_transacciones (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id) VALUES (1, 'INGRESO', 'VENTA', :monto, :ref, :desc, :uid)");
                $this->db->bind(':monto', $totalPagado);
                $this->db->bind(':ref', $ventaId);
                $this->db->bind(':desc', "VENTA PRESUPUESTO #{$presupuesto->numero} (Factura #$ventaId)");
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

    // Métodos auxiliares (mantener los existentes)
    public function obtenerCompleto($id) {
        $this->db->query("SELECT p.*, c.nombre as cliente_nombre, c.telefono as cliente_telefono, c.email as cliente_email
                          FROM table_presupuestos p
                          LEFT JOIN table_clientes c ON p.cliente_id = c.id
                          WHERE p.id = :id");
        $this->db->bind(':id', $id);
        $presupuesto = $this->db->single();
        if ($presupuesto) {
            $presupuesto->items = $this->obtenerItems($id);
        }
        return $presupuesto;
    }

    public function obtenerItems($presupuestoId) {
        $this->db->query("SELECT pd.*, i.nombre as producto_nombre, i.codigo as producto_codigo, i.marca as producto_marca,
                                 i.stock as stock_actual
                          FROM table_presupuestos_detalle pd
                          LEFT JOIN table_inventario i ON pd.producto_id = i.id
                          WHERE pd.presupuesto_id = :pid ORDER BY pd.tipo_item DESC, pd.orden_visual ASC, pd.id ASC");
        $this->db->bind(':pid', $presupuestoId);
        return $this->db->resultSet();
    }

    private function generarNumero() {
        $this->db->query("SELECT MAX(CAST(SUBSTRING(numero, 2) AS UNSIGNED)) as max_num FROM table_presupuestos WHERE numero LIKE 'P%'");
        $max = (int)$this->db->single()->max_num;
        return 'P' . str_pad($max + 1, 6, '0', STR_PAD_LEFT);
    }

    private function calcularFechaVencimiento($data) {
        $fechaEmision = $data['fecha_emision'] ?? date('Y-m-d');
        $validezDias = (int)($data['validez_dias'] ?? 30);
        return date('Y-m-d', strtotime($fechaEmision . " +{$validezDias} days"));
    }

    private function resolverCondicionProducto($productoId) {
        $this->db->query("SELECT condicion FROM table_inventario WHERE id = :pid");
        $this->db->bind(':pid', $productoId);
        $row = $this->db->single();
        return $row ? $row->condicion : 'NUEVO';
    }

    private function reservarStockPresupuesto($presupuestoId, $items) {
        foreach ($items as $item) {
            if ($item['tipo_item'] === 'PRODUCTO' && $item['producto_id']) {
                $this->db->query("INSERT INTO table_presupuestos_reservas (presupuesto_id, producto_id, cantidad_reservada, estado) VALUES (:pid, :prod, :cant, 'RESERVADA')");
                $this->db->bind(':pid', $presupuestoId);
                $this->db->bind(':prod', $item['producto_id']);
                $this->db->bind(':cant', $item['cantidad']);
                $this->db->execute();
            }
        }
    }

    private function descontarStockFisicoReal($presupuestoId, $ventaId) {
        // Implementación simplificada - delegar a BillingService si es necesario
        return [];
    }
}