<?php
/**
 * Modelo de Presupuestos
 * Gestiona la creación, edición y seguimiento de presupuestos/cotizaciones.
 */
class ModelPresupuesto {
    private $db;

    public function __construct($db = null) {
        $this->db = $db ?: Database::getInstance();
    }

    private function obtenerTasaIvaConfiguracion() {
        $this->db->query("SELECT iva FROM table_company_settings WHERE id = 1 LIMIT 1");
        $row = $this->db->single();
        return ($row && isset($row->iva)) ? (float)$row->iva : 19.00;
    }

    private function generarNumero() {
        $year = date('Y');

        $this->db->query("SELECT MAX(CAST(SUBSTRING(numero, -4) AS UNSIGNED)) as ultimo
                          FROM table_presupuestos
                          WHERE numero LIKE :pattern");
        $this->db->bind(':pattern', "PRES-$year-%");
        $row = $this->db->single();

        $ultimo = (int)($row->ultimo ?? 0);
        $siguiente = $ultimo + 1;

        $intentos = 0;
        while ($intentos < 9999) {
            $candidato = sprintf("PRES-%s-%04d", $year, $siguiente);

            $this->db->query("SELECT COUNT(*) as cnt FROM table_presupuestos WHERE numero = :num");
            $this->db->bind(':num', $candidato);
            $existe = (int)$this->db->single()->cnt > 0;

            if (!$existe) {
                return $candidato;
            }
            $siguiente++;
            $intentos++;
        }

        return sprintf("PRES-%s-%04d", $year, $siguiente);
    }

    private function calcularFechaVencimiento($data) {
        if (!empty($data['fecha_vencimiento'])) {
            return $data['fecha_vencimiento'];
        }
        $fechaEmision = !empty($data['fecha_emision']) ? $data['fecha_emision'] : date('Y-m-d');
        $validezDias = (int)($data['validez_dias'] ?? 30);
        if ($validezDias <= 0) {
            $validezDias = 30;
        }
        return date('Y-m-d', strtotime("$fechaEmision + $validezDias days"));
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

    private function resolverCondicionProducto($productoId) {
        if (empty($productoId)) {
            return null;
        }

        $this->db->query("SELECT condicion FROM table_inventario WHERE id = :id");
        $this->db->bind(':id', (int)$productoId);
        $row = $this->db->single();
        if ($row && !empty($row->condicion)) {
            $c = strtoupper(trim((string)$row->condicion));
            return in_array($c, ['NUEVO', 'USADO'], true) ? $c : 'NUEVO';
        }
        return null;
    }

    private function stockDisponibleProducto($productoId) {
        $this->db->query("SELECT
                          (i.stock
                           - COALESCE((
                                SELECT SUM(vd.cantidad)
                                FROM table_facturas_detalle vd
                                JOIN table_facturas v ON vd.factura_id = v.id
                                WHERE vd.producto_id = i.id AND v.status = 'PENDIENTE'
                             ), 0)
                           - COALESCE((
                                SELECT SUM(pr.cantidad_reservada)
                                FROM table_presupuestos_reservas pr
                                JOIN table_presupuestos p ON pr.presupuesto_id = p.id
                                WHERE pr.producto_id = i.id
                                  AND pr.estado = 'RESERVADA'
                                  AND p.estado IN ('ACEPTADO', 'ACTIVO')
                             ), 0)
                          ) as stock_disponible,
                          i.nombre
                          FROM table_inventario i WHERE i.id = :id");
        $this->db->bind(':id', $productoId);
        return $this->db->single();
    }

    private function reservarStockPresupuesto($id) {
        $this->db->query("SELECT COUNT(*) as cnt FROM table_presupuestos_reservas
                          WHERE presupuesto_id = :id AND estado IN ('RESERVADA', 'FACTURADA')");
        $this->db->bind(':id', (int)$id);
        if ((int)$this->db->single()->cnt > 0) {
            return true;
        }

        $this->db->query("SELECT pd.producto_id, pd.cantidad, i.nombre
                          FROM table_presupuestos_detalle pd
                          INNER JOIN table_inventario i ON pd.producto_id = i.id
                          WHERE pd.presupuesto_id = :id AND pd.tipo_item = 'PRODUCTO'");
        $this->db->bind(':id', (int)$id);
        $items = $this->db->resultSet();

        foreach ($items as $item) {
            $stockInfo = $this->stockDisponibleProducto($item->producto_id);
            if (!$stockInfo || $stockInfo->stock_disponible < $item->cantidad) {
                $disponible = $stockInfo ? $stockInfo->stock_disponible : 0;
                throw new Exception("Stock insuficiente para '{$item->nombre}'. Disponible: {$disponible}, Requerido: {$item->cantidad}");
            }
        }

        foreach ($items as $item) {
            $this->db->query("INSERT INTO table_presupuestos_reservas
                              (presupuesto_id, producto_id, cantidad_reservada, estado)
                              VALUES (:pid, :producto_id, :cant, 'RESERVADA')");
            $this->db->bind(':pid', (int)$id);
            $this->db->bind(':producto_id', $item->producto_id);
            $this->db->bind(':cant', $item->cantidad);
            $this->db->execute();
        }

        return true;
    }

    private function liberarReservasSinStock($id) {
        $this->db->query("UPDATE table_presupuestos_reservas
                          SET estado = 'LIBERADA',
                              cantidad_liberada = cantidad_reservada,
                              fecha_liberacion = NOW(),
                              usuario_liberacion_id = :uid
                          WHERE presupuesto_id = :pid AND estado = 'RESERVADA'");
        $this->db->bind(':pid', (int)$id);
        $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
        $this->db->execute();
    }

    private function descontarStockFisicoReal($id, $referencia = null) {
        require_once __DIR__ . '/ModelInventario.php';
        $inventarioModel = new ModelInventario($this->db);
        $this->db->query("SELECT pd.producto_id, pd.cantidad, i.nombre, i.stock
                          FROM table_presupuestos_detalle pd
                          INNER JOIN table_inventario i ON pd.producto_id = i.id
                          WHERE pd.presupuesto_id = :id AND pd.tipo_item = 'PRODUCTO'");
        $this->db->bind(':id', (int)$id);
        $items = $this->db->resultSet();
        $origenesPorProducto = [];

        $this->db->query("DELETE FROM table_presupuesto_stock_origen WHERE presupuesto_id = :id");
        $this->db->bind(':id', (int)$id);
        $this->db->execute();

        foreach ($items as $item) {
            $stockAnterior = (int)$item->stock;

            $asignaciones = $inventarioModel->descontarStockPorOrigenes($item->producto_id, $item->cantidad);
            $origenesPorProducto[$item->producto_id] = array_merge(
                $origenesPorProducto[$item->producto_id] ?? [],
                $asignaciones
            );
            foreach ($asignaciones as $asignacion) {
                $this->db->query("INSERT INTO table_presupuesto_stock_origen
                                  (presupuesto_id, producto_id, proveedor_id, cantidad)
                                  VALUES (:presupuesto_id, :producto_id, :proveedor_id, :cantidad)");
                $this->db->bind(':presupuesto_id', (int)$id);
                $this->db->bind(':producto_id', (int)$item->producto_id);
                $this->db->bind(':proveedor_id', $asignacion['proveedor_id']);
                $this->db->bind(':cantidad', $asignacion['cantidad']);
                $this->db->execute();
            }

            $this->db->query("UPDATE table_inventario SET stock = stock - :cant WHERE id = :pid AND stock >= :disponible");
            $this->db->bind(':cant', $item->cantidad);
            $this->db->bind(':pid', $item->producto_id);
            $this->db->bind(':disponible', $item->cantidad);
            $this->db->execute();
            if ($this->db->rowCount() !== 1) {
                throw new Exception("Stock físico insuficiente para '{$item->nombre}'.");
            }

            $stockMovimiento = $stockAnterior;
            foreach ($asignaciones as $asignacion) {
                $stockSiguiente = $stockMovimiento - (int)$asignacion['cantidad'];
                $inventarioModel->registrarMovimiento(
                    $item->producto_id,
                    'SALIDA_VENTA',
                    $asignacion['cantidad'],
                    $referencia ?? $id,
                    mb_strtoupper("PRESUPUESTO #$id - SALIDA DE STOCK", 'UTF-8'),
                    $asignacion['proveedor_id'],
                    $stockMovimiento,
                    $stockSiguiente
                );
                $stockMovimiento = $stockSiguiente;
            }
        }

        $this->db->query("UPDATE table_presupuestos_reservas
                          SET estado = 'FACTURADA',
                              cantidad_liberada = cantidad_reservada,
                              fecha_liberacion = NOW(),
                              usuario_liberacion_id = :uid
                          WHERE presupuesto_id = :pid AND estado = 'RESERVADA'");
        $this->db->bind(':pid', (int)$id);
        $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
        $this->db->execute();

        return $origenesPorProducto;
    }

    private function devolverStockFisico($id) {
        require_once __DIR__ . '/ModelInventario.php';
        $inventarioModel = new ModelInventario($this->db);
        $this->db->query("SELECT producto_id, proveedor_id, cantidad
                          FROM table_presupuesto_stock_origen
                          WHERE presupuesto_id = :id");
        $this->db->bind(':id', (int)$id);
        $origenes = $this->db->resultSet();

        if (empty($origenes)) {
            $this->db->query("SELECT producto_id, 'LOCAL' AS proveedor_id, cantidad_reservada AS cantidad
                              FROM table_presupuestos_reservas
                              WHERE presupuesto_id = :id AND estado = 'FACTURADA'");
            $this->db->bind(':id', (int)$id);
            $origenes = $this->db->resultSet();
        }

        foreach ($origenes as $origen) {
            $this->db->query("SELECT stock FROM table_inventario WHERE id = :id");
            $this->db->bind(':id', $origen->producto_id);
            $stockAnterior = (int)$this->db->single()->stock;

            $this->db->query("UPDATE table_inventario SET stock = stock + :cant WHERE id = :pid");
            $this->db->bind(':cant', $origen->cantidad);
            $this->db->bind(':pid', $origen->producto_id);
            $this->db->execute();
            $inventarioModel->incrementarStockProveedor($origen->producto_id, $origen->proveedor_id, $origen->cantidad);

            $this->db->query("SELECT stock FROM table_inventario WHERE id = :id");
            $this->db->bind(':id', $origen->producto_id);
            $stockActual = (int)$this->db->single()->stock;

            $inventarioModel->registrarMovimiento(
                $origen->producto_id,
                'DEVOLUCION',
                $origen->cantidad,
                $id,
                mb_strtoupper("LIBERACIÓN PRESUPUESTO #$id - REINGRESO DE STOCK", 'UTF-8'),
                $origen->proveedor_id,
                $stockAnterior,
                $stockActual
            );
        }

        $this->db->query("UPDATE table_presupuestos_reservas
                          SET estado = 'LIBERADA', fecha_liberacion = NOW(), usuario_liberacion_id = :uid
                          WHERE presupuesto_id = :id AND estado = 'FACTURADA'");
        $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
        $this->db->bind(':id', (int)$id);
        $this->db->execute();

        $this->db->query("DELETE FROM table_presupuesto_stock_origen WHERE presupuesto_id = :id");
        $this->db->bind(':id', (int)$id);
        $this->db->execute();
    }

    public function listar($limit = 20, $offset = 0, $filters = []) {
        $where = "WHERE 1=1";
        $params = [];

        if (!empty($filters['estado'])) {
            $where .= " AND p.estado = :estado";
            $params[':estado'] = $filters['estado'];
        }
        if (!empty($filters['cliente_id'])) {
            $where .= " AND p.cliente_id = :cliente_id";
            $params[':cliente_id'] = $filters['cliente_id'];
        }
        if (!empty($filters['desde'])) {
            $where .= " AND p.fecha_emision >= :desde";
            $params[':desde'] = $filters['desde'];
        }
        if (!empty($filters['hasta'])) {
            $where .= " AND p.fecha_emision <= :hasta";
            $params[':hasta'] = $filters['hasta'];
        }
        if (!empty($filters['search'])) {
            $where .= " AND (p.numero LIKE :search_num
                        OR p.cliente_nombre LIKE :search_cli
                        OR p.cliente_cedula LIKE :search_ced)";
            $like = "%{$filters['search']}%";
            $params[':search_num'] = $like;
            $params[':search_cli'] = $like;
            $params[':search_ced'] = $like;
        }

        $this->db->query("SELECT COUNT(*) as total FROM table_presupuestos p $where");
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        $total = (int)$this->db->single()->total;

        $this->db->query("SELECT p.*, u.username as usuario_nombre, s.email as usuario_email
                          FROM table_presupuestos p
                          LEFT JOIN table_usuarios u ON p.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          $where
                          ORDER BY p.fecha_creacion DESC
                          LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        $this->db->bind(':limit', (int)$limit);
        $this->db->bind(':offset', (int)$offset);

        return ['data' => $this->db->resultSet(), 'total' => $total];
    }

    public function obtenerCompleto($id) {
        $this->db->query("SELECT p.*, u.username as usuario_nombre, s.nombre as staff_nombre, s.email as usuario_email
                          FROM table_presupuestos p
                          LEFT JOIN table_usuarios u ON p.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          WHERE p.id = :id");
        $this->db->bind(':id', (int)$id);
        $presupuesto = $this->db->single();

        if (!$presupuesto) {
            return null;
        }

        $this->db->query("SELECT
                            pd.*,
                            i.nombre as producto_nombre,
                            i.codigo as producto_codigo,
                            i.imagen as producto_imagen,
                            i.costo_promedio,
                            i.stock as stock_actual,
                            i.precio as producto_precio_actual,
                            i.oferta_porcentaje,
                            CASE
                                WHEN i.oferta_activa = 1
                                     AND i.oferta_porcentaje > 0
                                     AND (i.oferta_fecha_inicio IS NULL OR i.oferta_fecha_inicio <= CURDATE())
                                     AND (i.oferta_fecha_fin IS NULL OR i.oferta_fecha_fin >= CURDATE())
                                THEN 1
                                ELSE 0
                            END as en_oferta_vigente
                          FROM table_presupuestos_detalle pd
                          LEFT JOIN table_inventario i ON pd.producto_id = i.id
                          WHERE pd.presupuesto_id = :id
                          ORDER BY pd.orden_visual, pd.id");
        $this->db->bind(':id', (int)$id);
        $items = $this->db->resultSet();

        $baseImponible = 0.0;
        foreach ($items as $it) {
            $it->aplica_iva = (int)($it->aplica_iva ?? 0);
            $it->iva_porcentaje = (float)($it->iva_porcentaje ?? 0);
            if ($it->aplica_iva === 1) {
                $baseImponible = round($baseImponible + (float)($it->subtotal ?? 0), 2);
            }
            $it->en_oferta = false;
            $it->precio_base = null;

            if ($it->producto_id && (int)$it->en_oferta_vigente === 1) {
                $precioGuardado = (float)$it->precio_unitario;
                $precioBaseActual = (float)$it->producto_precio_actual;

                if ($precioGuardado < $precioBaseActual - 0.01) {
                    $it->en_oferta = true;
                    $it->precio_base = $precioBaseActual;
                }
            }
        }
        $presupuesto->base_imponible = $baseImponible;
        $presupuesto->items = $items;

        return $presupuesto;
    }

    public function crear($data) {
        try {
            $this->db->beginTransaction();

            $tasaConfig = $this->obtenerTasaIvaConfiguracion();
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

            foreach ($itemsNormalizados as $it) {
                $this->db->query("INSERT INTO table_presupuestos_detalle
                                  (presupuesto_id, producto_id, tipo_item, condicion_item, aplica_iva, descripcion, cantidad,
                                   precio_unitario, descuento_porcentaje, descuento_monto, subtotal,
                                   iva_porcentaje, iva_monto, total, orden_visual, notas)
                                  VALUES
                                  (:pid, :producto_id, :tipo_item, :condicion_item, :aplica_iva, :descripcion, :cantidad,
                                   :precio_unitario, :descuento_porcentaje, :descuento_monto, :subtotal,
                                   :iva_porcentaje, :iva_monto, :total, :orden_visual, :notas)");

                $this->db->bind(':pid', $presupuestoId);
                $this->db->bind(':producto_id', $it['producto_id']);
                $this->db->bind(':tipo_item', $it['tipo_item']);
                $this->db->bind(':condicion_item', $it['condicion_item']);
                $this->db->bind(':aplica_iva', $it['aplica_iva']);
                $this->db->bind(':descripcion', mb_strtoupper($it['descripcion'], 'UTF-8'));
                $this->db->bind(':cantidad', $it['cantidad']);
                $this->db->bind(':precio_unitario', $it['precio_unitario']);
                $this->db->bind(':descuento_porcentaje', $it['descuento_porcentaje']);
                $this->db->bind(':descuento_monto', $it['descuento_monto']);
                $this->db->bind(':subtotal', $it['subtotal']);
                $this->db->bind(':iva_porcentaje', $it['iva_porcentaje']);
                $this->db->bind(':iva_monto', $it['iva_monto']);
                $this->db->bind(':total', $it['total']);
                $this->db->bind(':orden_visual', $it['orden_visual']);
                $this->db->bind(':notas', !empty($it['notas']) ? mb_strtoupper($it['notas'], 'UTF-8') : null);

                if (!$this->db->execute()) {
                    throw new Exception("Error al insertar item del presupuesto");
                }
            }

            $this->db->commit();
            return $presupuestoId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function actualizar($id, $data) {
        try {
            $this->db->beginTransaction();

            $tasaConfig = $this->obtenerTasaIvaConfiguracion();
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

            $this->db->query("UPDATE table_presupuestos SET
                              cliente_id = :cliente_id,
                              cliente_nombre = :cliente_nombre,
                              cliente_cedula = :cliente_cedula,
                              cliente_telefono = :cliente_telefono,
                              cliente_email = :cliente_email,
                              cliente_direccion = :cliente_direccion,
                              vehiculo_placa = :vehiculo_placa,
                              vehiculo_marca = :vehiculo_marca,
                              vehiculo_modelo = :vehiculo_modelo,
                              vehiculo_anio = :vehiculo_anio,
                              vehiculo_color = :vehiculo_color,
                              subtotal = :subtotal,
                              iva_monto = :iva_monto,
                              total = :total,
                              iva_activo = :iva_activo,
                              tasa_iva = :tasa_iva,
                              estado = :estado,
                              validez_dias = :validez_dias,
                              fecha_emision = :fecha_emision,
                              fecha_vencimiento = :fecha_vencimiento,
                              observaciones = :observaciones,
                              condiciones = :condiciones
                              WHERE id = :id");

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
            $this->db->bind(':id', (int)$id);

            if (!$this->db->execute()) {
                throw new Exception("Error al actualizar la cabecera del presupuesto");
            }

            $this->db->query("DELETE FROM table_presupuestos_detalle WHERE presupuesto_id = :id");
            $this->db->bind(':id', (int)$id);
            $this->db->execute();

            foreach ($itemsNormalizados as $it) {
                $this->db->query("INSERT INTO table_presupuestos_detalle
                                  (presupuesto_id, producto_id, tipo_item, condicion_item, aplica_iva, descripcion, cantidad,
                                   precio_unitario, descuento_porcentaje, descuento_monto, subtotal,
                                   iva_porcentaje, iva_monto, total, orden_visual, notas)
                                  VALUES
                                  (:pid, :producto_id, :tipo_item, :condicion_item, :aplica_iva, :descripcion, :cantidad,
                                   :precio_unitario, :descuento_porcentaje, :descuento_monto, :subtotal,
                                   :iva_porcentaje, :iva_monto, :total, :orden_visual, :notas)");

                $this->db->bind(':pid', (int)$id);
                $this->db->bind(':producto_id', $it['producto_id']);
                $this->db->bind(':tipo_item', $it['tipo_item']);
                $this->db->bind(':condicion_item', $it['condicion_item']);
                $this->db->bind(':aplica_iva', $it['aplica_iva']);
                $this->db->bind(':descripcion', mb_strtoupper($it['descripcion'], 'UTF-8'));
                $this->db->bind(':cantidad', $it['cantidad']);
                $this->db->bind(':precio_unitario', $it['precio_unitario']);
                $this->db->bind(':descuento_porcentaje', $it['descuento_porcentaje']);
                $this->db->bind(':descuento_monto', $it['descuento_monto']);
                $this->db->bind(':subtotal', $it['subtotal']);
                $this->db->bind(':iva_porcentaje', $it['iva_porcentaje']);
                $this->db->bind(':iva_monto', $it['iva_monto']);
                $this->db->bind(':total', $it['total']);
                $this->db->bind(':orden_visual', $it['orden_visual']);
                $this->db->bind(':notas', !empty($it['notas']) ? mb_strtoupper($it['notas'], 'UTF-8') : null);

                if (!$this->db->execute()) {
                    throw new Exception("Error al insertar item del presupuesto");
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cambiarEstado($id, $estado) {
        $estadosValidos = ['BORRADOR', 'ENVIADO', 'ACTIVO', 'EN_PROCESO', 'ANEXADO', 'ACEPTADO', 'RECHAZADO', 'EXPIRADO', 'CONVERTIDO'];
        if (!in_array($estado, $estadosValidos)) {
            throw new Exception("Estado no válido: $estado");
        }

        $this->db->query("UPDATE table_presupuestos SET estado = :estado WHERE id = :id");
        $this->db->bind(':estado', $estado);
        $this->db->bind(':id', (int)$id);
        return $this->db->execute();
    }

    public function eliminar($id) {
        $this->db->query("SELECT estado FROM table_presupuestos WHERE id = :id");
        $this->db->bind(':id', (int)$id);
        $presupuesto = $this->db->single();

        if (!$presupuesto) {
            throw new Exception("Presupuesto no encontrado");
        }

        if ($presupuesto->estado !== 'BORRADOR') {
            throw new Exception("Solo se pueden eliminar presupuestos en estado BORRADOR");
        }

        $this->db->query("DELETE FROM table_presupuestos WHERE id = :id");
        $this->db->bind(':id', (int)$id);
        return $this->db->execute();
    }

    public function obtenerEstadisticas($desde = null, $hasta = null) {
        $where = "WHERE 1=1";
        $params = [];

        if ($desde) {
            $where .= " AND fecha_emision >= :desde";
            $params[':desde'] = $desde;
        }
        if ($hasta) {
            $where .= " AND fecha_emision <= :hasta";
            $params[':hasta'] = $hasta;
        }

        $this->db->query("SELECT
                            COUNT(*) as total,
                            SUM(CASE WHEN estado = 'BORRADOR' THEN 1 ELSE 0 END) as borradores,
                            SUM(CASE WHEN estado = 'ENVIADO' THEN 1 ELSE 0 END) as enviados,
                            SUM(CASE WHEN estado = 'ACTIVO' THEN 1 ELSE 0 END) as activos,
                            SUM(CASE WHEN estado IN ('ANEXADO', 'EN_PROCESO') THEN 1 ELSE 0 END) as en_proceso,
                            SUM(CASE WHEN estado = 'ACEPTADO' THEN 1 ELSE 0 END) as aceptados,
                            SUM(CASE WHEN estado = 'RECHAZADO' THEN 1 ELSE 0 END) as rechazados,
                            SUM(CASE WHEN estado = 'EXPIRADO' THEN 1 ELSE 0 END) as expirados,
                            SUM(CASE WHEN estado = 'CONVERTIDO' THEN 1 ELSE 0 END) as convertidos,
                            COALESCE(SUM(CASE WHEN estado IN ('ACEPTADO','CONVERTIDO') THEN total ELSE 0 END), 0) as monto_aceptado
                          FROM table_presupuestos $where");
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->single();
    }

    public function obtenerProductosInventario($search = null) {
        $sql = "SELECT i.id, i.codigo, i.nombre, i.marca, i.precio, i.costo_promedio, i.stock,
                       i.oferta_activa, i.oferta_porcentaje, i.oferta_fecha_inicio, i.oferta_fecha_fin,
                       CASE
                           WHEN i.oferta_activa = 1
                                AND i.oferta_porcentaje > 0
                                AND (i.oferta_fecha_inicio IS NULL OR i.oferta_fecha_inicio <= CURDATE())
                                AND (i.oferta_fecha_fin IS NULL OR i.oferta_fecha_fin >= CURDATE())
                           THEN ROUND(i.precio * (1 - i.oferta_porcentaje / 100), 2)
                           ELSE i.precio
                       END as precio_final,
                       CASE
                           WHEN i.oferta_activa = 1
                                AND i.oferta_porcentaje > 0
                                AND (i.oferta_fecha_inicio IS NULL OR i.oferta_fecha_inicio <= CURDATE())
                                AND (i.oferta_fecha_fin IS NULL OR i.oferta_fecha_fin >= CURDATE())
                           THEN 1
                           ELSE 0
                       END as en_oferta_vigente
                FROM table_inventario i
                WHERE i.estado = 'ACTIVO'";

        $params = [];
        if ($search) {
            $sql .= " AND (i.nombre LIKE :search_nom
                        OR i.codigo LIKE :search_cod
                        OR i.categoria LIKE :search_cat)";
            $like = "%$search%";
            $params[':search_nom'] = $like;
            $params[':search_cod'] = $like;
            $params[':search_cat'] = $like;
        }

        $sql .= " ORDER BY i.nombre ASC LIMIT 50";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->resultSet();
    }

    public function obtenerClientes($search = null) {
        $sql = "SELECT c.id, c.nombre, c.telefono, c.email, c.direccion,
                       v.placa, v.marca, v.modelo, v.anio, v.color
                FROM table_clientes c
                LEFT JOIN (
                    SELECT cliente_id, placa, marca, modelo, anio, color
                    FROM table_vehiculos
                    WHERE placa IN (
                        SELECT MIN(placa) FROM table_vehiculos GROUP BY cliente_id
                    )
                ) v ON c.id = v.cliente_id
                WHERE 1=1";

        $params = [];
        if ($search) {
            $sql .= " AND (c.nombre LIKE :search_nom
                        OR c.id LIKE :search_id
                        OR c.telefono LIKE :search_tel
                        OR c.email LIKE :search_email)";
            $like = "%$search%";
            $params[':search_nom'] = $like;
            $params[':search_id'] = $like;
            $params[':search_tel'] = $like;
            $params[':search_email'] = $like;
        }

        $sql .= " ORDER BY c.nombre ASC LIMIT 50";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->resultSet();
    }

    public function activar($id, $usuarioId) {
        try {
            $this->db->beginTransaction();

            $this->reservarStockPresupuesto($id);

            $this->db->query("UPDATE table_presupuestos
                              SET estado = 'ACTIVO',
                                  fecha_activacion = NOW(),
                                  usuario_activacion_id = :uid
                              WHERE id = :id AND estado IN ('BORRADOR', 'ENVIADO')");
            $this->db->bind(':id', (int)$id);
            $this->db->bind(':uid', (int)$usuarioId);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function liberarInventario($id, $usuarioId, $motivo = 'CANCELACION') {
        try {
            $this->db->beginTransaction();

            $this->devolverStockFisico($id);

            $this->db->query("UPDATE table_presupuestos_reservas
                              SET estado = 'LIBERADA',
                                  cantidad_liberada = cantidad_reservada,
                                  fecha_liberacion = NOW(),
                                  usuario_liberacion_id = :uid
                              WHERE presupuesto_id = :id AND estado = 'RESERVADA'");
            $this->db->bind(':uid', (int)$usuarioId);
            $this->db->bind(':id', (int)$id);
            $this->db->execute();

            $this->db->query("UPDATE table_presupuestos SET estado = 'BORRADOR'
                              WHERE id = :id
                              AND estado IN ('ACTIVO', 'ANEXADO', 'ACEPTADO', 'EN_PROCESO', 'ENVIADO')");
            $this->db->bind(':id', (int)$id);
            $this->db->execute();

            $this->db->query("UPDATE table_facturas
                              SET presupuesto_activo_id = NULL
                              WHERE presupuesto_activo_id = :pid
                                AND status = 'PENDIENTE'");
            $this->db->bind(':pid', (int)$id);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function buscarActivos($search = null) {
        $sql = "SELECT p.*, c.nombre as cliente_nombre, c.telefono as cliente_telefono, c.email as cliente_email
                FROM table_presupuestos p
                LEFT JOIN table_clientes c ON p.cliente_id = c.id
                WHERE p.estado NOT IN ('CONVERTIDO', 'RECHAZADO', 'EXPIRADO', 'ANEXADO')";

        $params = [];
        if ($search) {
            $sql .= " AND (p.numero LIKE :search_num
                        OR p.cliente_nombre LIKE :search_cli
                        OR p.cliente_cedula LIKE :search_ced
                        OR p.vehiculo_placa LIKE :search_placa)";
            $like = "%$search%";
            $params[':search_num'] = $like;
            $params[':search_cli'] = $like;
            $params[':search_ced'] = $like;
            $params[':search_placa'] = $like;
        }

        $sql .= " ORDER BY p.fecha_emision DESC, p.id DESC LIMIT 50";

        $this->db->query($sql);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->resultSet();
    }

    public function obtenerParaAnexar($id) {
        $presupuesto = $this->obtenerCompleto($id);

        if (!$presupuesto) {
            return null;
        }

        if (in_array($presupuesto->estado, ['CONVERTIDO', 'RECHAZADO', 'EXPIRADO', 'ANEXADO'])) {
            return null;
        }

        $itemsNormalizados = [];
        foreach ($presupuesto->items as $item) {
            $itemsNormalizados[] = [
                'id'             => $item->producto_id,
                'nombre'         => $item->descripcion,
                'descripcion'    => $item->descripcion,
                'precio'         => (float)$item->precio_unitario,
                'precio_unitario'=> (float)$item->precio_unitario,
                'cantidad'       => (int)$item->cantidad,
                'tipo'           => $item->tipo_item === 'SERVICIO' ? 'SERVICIO' : 'PRODUCTO',
                'tipo_item'      => $item->tipo_item,
                'producto_id'    => $item->producto_id,
                'condicion_item' => $item->condicion_item ?? null,
                'costo_promedio' => (float)($item->costo_promedio ?? 0),
                'notas'          => $item->notas,
                'aplica_iva'     => (int)($item->aplica_iva ?? 0),
                'iva_porcentaje' => (float)($item->iva_porcentaje ?? 0),
                'iva_monto'      => (float)($item->iva_monto ?? 0),
                'subtotal'       => (float)($item->subtotal ?? 0),
                'total'          => (float)($item->total ?? 0),
            ];
        }

        $presupuesto->items_normalizados = $itemsNormalizados;

        return $presupuesto;
    }

    public function obtenerActivoCompleto($id) {
        return $this->obtenerParaAnexar($id);
    }

    public function iniciarProceso($id, $crearReservas = true) {
        try {
            $this->db->beginTransaction();

            $this->db->query("SELECT estado FROM table_presupuestos WHERE id = :id");
            $this->db->bind(':id', (int)$id);
            $presupuesto = $this->db->single();

            if (!$presupuesto) {
                throw new Exception("Presupuesto no encontrado");
            }

            if (in_array($presupuesto->estado, ['CONVERTIDO', 'RECHAZADO', 'EXPIRADO'])) {
                throw new Exception("El presupuesto está {$presupuesto->estado} y no puede anexarse");
            }

            if ($presupuesto->estado === 'ANEXADO') {
                $this->db->commit();
                return true;
            }

            $this->liberarReservasSinStock($id);

            $this->db->query("UPDATE table_presupuestos SET estado = 'ANEXADO' WHERE id = :id");
            $this->db->bind(':id', (int)$id);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function puedeAnexar($id) {
        $this->db->query("SELECT estado FROM table_presupuestos WHERE id = :id");
        $this->db->bind(':id', (int)$id);
        $presupuesto = $this->db->single();
        if (!$presupuesto) {
            return false;
        }
        return !in_array($presupuesto->estado, ['CONVERTIDO', 'RECHAZADO', 'EXPIRADO', 'ANEXADO']);
    }

    public function aceptar($id, $usuarioId) {
        try {
            $this->db->beginTransaction();

            $this->db->query("SELECT estado FROM table_presupuestos WHERE id = :id");
            $this->db->bind(':id', (int)$id);
            $presupuesto = $this->db->single();

            if (!$presupuesto) {
                throw new Exception("Presupuesto no encontrado");
            }

            if (in_array($presupuesto->estado, ['CONVERTIDO', 'RECHAZADO', 'EXPIRADO'])) {
                throw new Exception("El presupuesto está {$presupuesto->estado} y no puede aceptarse");
            }

            if ($presupuesto->estado === 'ACEPTADO') {
                $this->db->commit();
                return true;
            }

            $this->reservarStockPresupuesto($id);

            $this->db->query("UPDATE table_presupuestos
                              SET estado = 'ACEPTADO',
                                  fecha_activacion = NOW(),
                                  usuario_activacion_id = :uid
                              WHERE id = :id");
            $this->db->bind(':id', (int)$id);
            $this->db->bind(':uid', (int)$usuarioId);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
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
                if (!$producto) {
                    $asignaciones[] = ['proveedor_id' => null, 'cantidad' => (int)$item->cantidad];
                }

                $qtyTotal = max(1, (int)$item->cantidad);
                foreach ($asignaciones as $asignacion) {
                    $qtyFrac = (int)$asignacion['cantidad'];
                    $ratio = $qtyFrac / $qtyTotal;
                    $subLinea = round((float)$item->subtotal * $ratio, 2);
                    $ivaLinea = round((float)$item->iva_monto * $ratio, 2);
                    $totLinea = round($subLinea + $ivaLinea, 2);

                    $this->db->query("INSERT INTO table_facturas_detalle
                                      (factura_id, producto_id, proveedor_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea)
                                      VALUES
                                      (:fid, :pid, :prov, :desc, :cant, :pre, :costo, :cond, :aplica_iva, :iva_pct, :iva_monto, :sub_linea, :tot_linea)");

                    $this->db->bind(':fid', $ventaId);
                    $this->db->bind(':pid', $producto ? $item->producto_id : null);
                    $this->db->bind(':prov', $asignacion['proveedor_id']);
                    $this->db->bind(':desc', mb_strtoupper($item->descripcion, 'UTF-8'));
                    $this->db->bind(':cant', $qtyFrac);
                    $this->db->bind(':pre', $item->precio_unitario);
                    $costoUnitario = 0.0;
                    if ($producto && $item->producto_id) {
                        $proveedorId = $asignacion['proveedor_id'] ?? null;
                        $costoUnitario = $this->resolverCostoRealProducto($item->producto_id, $proveedorId);
                    }
                    $this->db->bind(':costo', $costoUnitario);
                    $this->db->bind(':cond', $condicionItem);
                    $this->db->bind(':aplica_iva', (int)($item->aplica_iva ?? 0));
                    $this->db->bind(':iva_pct', (float)($item->iva_porcentaje ?? 0));
                    $this->db->bind(':iva_monto', $ivaLinea);
                    $this->db->bind(':sub_linea', $subLinea);
                    $this->db->bind(':tot_linea', $totLinea);
                    $this->db->execute();
                }
            }

            $totalPagadoHoy = $pagoEfectivo + $pagoTransferencia;
            if ($totalPagadoHoy > 0.005) {
                $this->db->query("INSERT INTO table_transacciones
                                  (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id)
                                  VALUES (1, 'INGRESO', 'VENTA', :monto, :ref, :desc, :uid)");
                $this->db->bind(':monto', $totalPagadoHoy);
                $this->db->bind(':ref', $ventaId);
                $this->db->bind(':desc', "VENTA POR PRESUPUESTO #{$presupuesto->numero} (EFE: $pagoEfectivo, TRA: $pagoTransferencia)");
                $this->db->bind(':uid', $usuarioId);
                $this->db->execute();
            }

            $this->db->query("UPDATE table_presupuestos SET estado = 'CONVERTIDO' WHERE id = :id");
            $this->db->bind(':id', (int)$id);
            $this->db->execute();

            $this->db->commit();
            return ['venta_id' => $ventaId, 'status' => $status];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function marcarComoConvertido($id, $ventaId = null, $usuarioId = null) {
        try {
            $this->db->beginTransaction();

            $this->db->query("UPDATE table_presupuestos_reservas
                              SET estado = 'FACTURADA',
                                  cantidad_liberada = cantidad_reservada,
                                  fecha_liberacion = NOW(),
                                  usuario_liberacion_id = :uid
                              WHERE presupuesto_id = :pid
                                AND estado IN ('RESERVADA', 'FACTURADA')");
            $this->db->bind(':pid', (int)$id);
            $this->db->bind(':uid', $usuarioId ?? ($_SESSION['user_id'] ?? null));
            $this->db->execute();

            $this->db->query("UPDATE table_presupuestos
                              SET estado = 'CONVERTIDO'
                              WHERE id = :id
                                AND estado IN ('ANEXADO', 'ACTIVO', 'ACEPTADO', 'EN_PROCESO', 'ENVIADO')");
            $this->db->bind(':id', (int)$id);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function obtenerReservas($id) {
        $this->db->query("SELECT pr.*, i.nombre as producto_nombre, i.codigo as producto_codigo, i.stock as stock_actual
                          FROM table_presupuestos_reservas pr
                          LEFT JOIN table_inventario i ON pr.producto_id = i.id
                          WHERE pr.presupuesto_id = :id
                          ORDER BY pr.fecha_reserva");
        $this->db->bind(':id', (int)$id);
        return $this->db->resultSet();
    }

    public function obtenerInfoBasica($id) {
        $this->db->query("SELECT
                            p.id, p.numero,
                            p.cliente_id, p.cliente_nombre, p.cliente_cedula,
                            p.cliente_telefono, p.cliente_email, p.cliente_direccion,
                            p.vehiculo_placa, p.vehiculo_marca, p.vehiculo_modelo,
                            p.vehiculo_anio, p.vehiculo_color,
                            p.subtotal, p.iva_monto, p.total, p.iva_activo, p.tasa_iva,
                            p.estado, p.validez_dias,
                            p.fecha_emision, p.fecha_vencimiento, p.fecha_activacion,
                            p.observaciones, p.condiciones,
                            p.usuario_id,
                            COALESCE(u.username, s.nombre, 'SISTEMA') as usuario_nombre
                          FROM table_presupuestos p
                          LEFT JOIN table_usuarios u ON p.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          WHERE p.id = :id");
        $this->db->bind(':id', (int)$id);
        return $this->db->single();
    }

    public function resetearDesdeAnexado($id, $usuarioId, $estadoDestino = 'BORRADOR', $motivo = 'RESET_MANUAL') {
        $estadoDestino = strtoupper(trim($estadoDestino));
        if (!in_array($estadoDestino, ['BORRADOR', 'ENVIADO'], true)) {
            throw new Exception("Estado destino no válido: $estadoDestino");
        }

        try {
            $this->db->beginTransaction();

            $this->db->query("SELECT id, numero, estado FROM table_presupuestos WHERE id = :id");
            $this->db->bind(':id', (int)$id);
            $presupuesto = $this->db->single();

            if (!$presupuesto) {
                throw new Exception("Presupuesto no encontrado.");
            }

            $estadoActual = strtoupper($presupuesto->estado);

            if (in_array($estadoActual, ['CONVERTIDO', 'RECHAZADO', 'EXPIRADO'], true)) {
                throw new Exception("El presupuesto está en estado $estadoActual y no puede resetearse.");
            }

            if (in_array($estadoActual, ['BORRADOR', 'ENVIADO'], true)) {
                $this->db->commit();
                return true;
            }

            $this->db->query("UPDATE table_presupuestos_reservas
                              SET estado = 'LIBERADA',
                                  cantidad_liberada = cantidad_reservada,
                                  fecha_liberacion = NOW(),
                                  usuario_liberacion_id = :uid
                              WHERE presupuesto_id = :pid
                                AND estado = 'RESERVADA'");
            $this->db->bind(':uid', (int)$usuarioId);
            $this->db->bind(':pid', (int)$id);
            $this->db->execute();

            $this->db->query("UPDATE table_presupuestos
                              SET estado = :estado,
                                  fecha_activacion = NULL,
                                  usuario_activacion_id = NULL
                              WHERE id = :id");
            $this->db->bind(':estado', $estadoDestino);
            $this->db->bind(':id', (int)$id);
            $this->db->execute();

            $this->db->commit();

            try {
                logAction(
                    'PRESUPUESTO',
                    'RESET_DESDE_ANEXADO',
                    "Presupuesto #{$presupuesto->numero} (ID {$id}) reseteado de {$estadoActual} a {$estadoDestino}. Motivo: {$motivo}"
                );
            } catch (\Throwable $e) {
                error_log("resetearDesdeAnexado logAction falló: " . $e->getMessage());
            }

            return true;
        } catch (Exception $e) {
            if ($this->db) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function resolverCostoRealProducto($productoId, $proveedorId = null) {
        if (empty($productoId)) {
            return 0.0;
        }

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

        return 0.0;
    }
}