<?php

// require_once APP_ROOT . '/app/Helpers/IvaHelper.php';
if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}

class ModelOrden {
    private $db;

    public function __construct(Database $db = null) {
        $this->db = $db ?: Database::getInstance();
    }

    public function crear($data) {
        $tasaIva = IvaHelper::getRate();
        $this->db->query("INSERT INTO table_ordenes_servicio 
                          (cliente_id, placa, mecanico_id, kilometraje, nivel_combustible, 
                           diagnostico_entrada, diagnostico_salida, observaciones, estado, 
                           fecha_entrega_estimada, es_ajustable, estado_aprobacion,
                           subtotal_base, iva_monto, total_repuestos, total_mano_obra, total_general, iva_activo, tasa_iva)
                          VALUES 
                          (:cid, :placa, :mid, :km, :comb, :diag, :diag_salida, :obs, 'RECIBIDO', 
                           :f_entrega, :es_ajustable, :estado_aprobacion,
                           :subtotal_base, :iva_monto, :total_repuestos, :total_mano_obra, :total_general, :iva_activo, :tasa_iva)");
        $this->db->bind(':cid', $data['cliente_id']);
        $this->db->bind(':placa', mb_strtoupper($data['placa'], 'UTF-8'));
        $this->db->bind(':mid', !empty($data['mecanico_id']) ? $data['mecanico_id'] : null);
        $this->db->bind(':km', $data['kilometraje']);
        $this->db->bind(':comb', mb_strtoupper($data['nivel_combustible'], 'UTF-8'));
        $this->db->bind(':diag', mb_strtoupper($data['observaciones_entrada'] ?? '', 'UTF-8'));
        $this->db->bind(':diag_salida', null);
        $this->db->bind(':obs', mb_strtoupper($data['observaciones'] ?? '', 'UTF-8'));
        $this->db->bind(':f_entrega', !empty($data['fecha_entrega']) ? $data['fecha_entrega'] : null);
        $this->db->bind(':es_ajustable', isset($data['es_ajustable']) ? (int)$data['es_ajustable'] : 1);
        $this->db->bind(':estado_aprobacion', $data['estado_aprobacion'] ?? 'PENDIENTE');
        $this->db->bind(':subtotal_base', $data['subtotal_base'] ?? 0.00);
        $this->db->bind(':iva_monto', $data['iva_monto'] ?? 0.00);
        $this->db->bind(':total_repuestos', $data['total_repuestos'] ?? 0.00);
        $this->db->bind(':total_mano_obra', $data['total_mano_obra'] ?? 0.00);
        $this->db->bind(':total_general', $data['total_general'] ?? 0.00);
        $this->db->bind(':iva_activo', isset($data['iva_activo']) ? (int)$data['iva_activo'] : 0);
        $this->db->bind(':tasa_iva', $data['tasa_iva'] ?? $tasaIva);
        if ($this->db->execute()) return $this->db->lastInsertId();
        return false;
    }

    public function guardarChecklist($ordenId, $items) {
        foreach ($items as $item) {
            $this->db->query("INSERT INTO table_orden_checklist (orden_id, item, estado, observacion) VALUES (:oid, :item, :estado, :obs)");
            $this->db->bind(':oid', $ordenId);
            $this->db->bind(':item', mb_strtoupper($item['item'], 'UTF-8'));
            $this->db->bind(':estado', 1);
            $this->db->bind(':obs', mb_strtoupper($item['nota'] ?? '', 'UTF-8'));
            $this->db->execute();
        }
        return true;
    }

    public function obtenerChecklist($ordenId) {
        $this->db->query("SELECT * FROM table_orden_checklist WHERE orden_id = :oid");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    public function obtenerResumenTaller() {
        $this->db->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'RECIBIDO' THEN 1 ELSE 0 END) as recibidos,
            SUM(CASE WHEN estado IN ('DIAGNOSTICANDO', 'EN_REPARACION') THEN 1 ELSE 0 END) as reparacion,
            SUM(CASE WHEN estado = 'LISTO' THEN 1 ELSE 0 END) as listos,
            SUM(CASE WHEN mecanico_id IS NULL THEN 1 ELSE 0 END) as sin_mecanico,
            SUM(CASE WHEN fecha_entrega_estimada < NOW() AND estado NOT IN ('LISTO', 'ENTREGADO') THEN 1 ELSE 0 END) as vencidas
            FROM table_ordenes_servicio 
            WHERE estado NOT IN ('ENTREGADO', 'ANULADO')");
        return $this->db->single();
    }

    public function actualizarEstado($id, $nuevoEstado, $comentario = '') {
        try {
            $this->db->beginTransaction();
            $this->db->query("SELECT estado FROM table_ordenes_servicio WHERE id = :id");
            $this->db->bind(':id', $id);
            $anterior = $this->db->single()->estado;
            $this->db->query("UPDATE table_ordenes_servicio SET estado = :estado WHERE id = :id");
            $this->db->bind(':estado', mb_strtoupper($nuevoEstado, 'UTF-8'));
            $this->db->bind(':id', $id);
            $this->db->execute();
            $this->db->query("INSERT INTO table_orden_estados_log (orden_id, estado_anterior, estado_nuevo, usuario_id, comentario) VALUES (:id, :ant, :nue, :uid, :com)");
            $this->db->bind(':id', $id);
            $this->db->bind(':ant', mb_strtoupper($anterior, 'UTF-8'));
            $this->db->bind(':nue', mb_strtoupper($nuevoEstado, 'UTF-8'));
            $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
            $this->db->bind(':com', mb_strtoupper($comentario, 'UTF-8'));
            $this->db->execute();
            return $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function obtenerLogsEstado($orden_id) {
        $this->db->query("SELECT l.*, s.nombre as usuario_nombre 
                          FROM table_orden_estados_log l
                          LEFT JOIN table_usuarios u ON l.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          WHERE l.orden_id = :id ORDER BY l.fecha ASC");
        $this->db->bind(':id', $orden_id);
        return $this->db->resultSet();
    }

    public function obtenerOrdenesActivas() {
        $this->db->query("SELECT os.*, v.placa, v.marca, v.modelo, s.nombre as mecanico_nombre,
                          c.nombre as cliente_nombre, c.telefono as cliente_telefono,
                          TIMESTAMPDIFF(MINUTE, NOW(), os.fecha_entrega_estimada) as minutos_restantes,
                          (SELECT status FROM table_facturas WHERE orden_id = os.id AND status != 'ANULADO' ORDER BY id DESC LIMIT 1) as factura_status
                          FROM table_ordenes_servicio os
                          INNER JOIN table_vehiculos v ON os.placa = v.placa
                          LEFT JOIN table_clientes c ON os.cliente_id = c.id
                          LEFT JOIN table_staff s ON os.mecanico_id = s.id
                          WHERE os.estado NOT IN ('ENTREGADO')
                          ORDER BY os.fecha_ingreso DESC");
        return $this->db->resultSet();
    }

    public function obtenerDetalleOrden($id) {
        $this->db->query("SELECT os.*, v.placa, v.marca, v.modelo, v.color, v.anio, 
                          c.nombre as cliente_nombre, c.telefono as cliente_telefono, c.email as cliente_email,
                          s.nombre as mecanico_nombre
                          FROM table_ordenes_servicio os
                          INNER JOIN table_vehiculos v ON os.placa = v.placa
                          LEFT JOIN table_clientes c ON os.cliente_id = c.id
                          LEFT JOIN table_staff s ON os.mecanico_id = s.id
                          WHERE os.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function obtenerHistorialExtendido($tipo, $valor) {
        $sql = "SELECT os.*, v.marca, v.modelo, s.nombre as mecanico_nombre, c.nombre as cliente_nombre
                FROM table_ordenes_servicio os
                INNER JOIN table_vehiculos v ON os.placa = v.placa
                LEFT JOIN table_clientes c ON os.cliente_id = c.id
                LEFT JOIN table_staff s ON os.mecanico_id = s.id ";
        if (strtoupper($tipo) === 'MECANICO') $sql .= "WHERE os.mecanico_id = :val ";
        elseif (strtoupper($tipo) === 'CLIENTE') $sql .= "WHERE os.cliente_id = :val ";
        else $sql .= "WHERE os.placa = :val ";
        $sql .= "ORDER BY os.fecha_ingreso DESC";
        $this->db->query($sql);
        $this->db->bind(':val', $valor);
        return $this->db->resultSet();
    }

    public function obtenerOrdenesCerradas($limit = 10, $offset = 0, $search = null) {
        $sql = "SELECT os.*, v.marca, v.modelo, s.nombre as mecanico_nombre, c.nombre as cliente_nombre
                FROM table_ordenes_servicio os
                INNER JOIN table_vehiculos v ON os.placa = v.placa
                LEFT JOIN table_clientes c ON os.cliente_id = c.id
                LEFT JOIN table_staff s ON os.mecanico_id = s.id
                WHERE os.estado = 'ENTREGADO'";
        $params = [];
        if ($search) {
            $sql .= " AND (os.id LIKE :search_id OR os.placa LIKE :search_placa OR c.nombre LIKE :search_cli OR s.nombre LIKE :search_mec)";
            $like = "%$search%";
            $params[':search_id'] = $like;
            $params[':search_placa'] = $like;
            $params[':search_cli'] = $like;
            $params[':search_mec'] = $like;
        }
        $sql .= " ORDER BY os.fecha_entrega_real DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = (int)$limit;
        $params[':offset'] = (int)$offset;
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return $this->db->resultSet();
    }

    public function contarCerradas($search = null) {
        $sql = "SELECT COUNT(*) as total FROM table_ordenes_servicio os
                LEFT JOIN table_clientes c ON os.cliente_id = c.id
                LEFT JOIN table_staff s ON os.mecanico_id = s.id
                WHERE os.estado = 'ENTREGADO'";
        $params = [];
        if ($search) {
            $sql .= " AND (os.id LIKE :search_id OR os.placa LIKE :search_placa OR c.nombre LIKE :search_cli OR s.nombre LIKE :search_mec)";
            $like = "%$search%";
            $params[':search_id'] = $like;
            $params[':search_placa'] = $like;
            $params[':search_cli'] = $like;
            $params[':search_mec'] = $like;
        }
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return (int)$this->db->single()->total;
    }

    public function obtenerVehiculosConCerradas($limit = 20, $offset = 0, $search = null) {
        $sql = "SELECT v.placa, v.marca, v.modelo, v.anio, v.color, v.cliente_id,
                c.nombre AS cliente_nombre, c.telefono AS cliente_telefono, c.email AS cliente_email,
                COUNT(DISTINCT os.id) AS total_ordenes, MAX(os.fecha_entrega_real) AS ultima_entrega,
                COALESCE(SUM(CASE WHEN f.status IN ('COMPLETADO', 'CREDITO') THEN f.total ELSE 0 END), 0) AS total_facturado,
                COALESCE(SUM(CASE WHEN f.status IN ('CREDITO', 'PENDIENTE') THEN f.saldo_pendiente ELSE 0 END), 0) AS saldo_pendiente,
                (SELECT os2.kilometraje FROM table_ordenes_servicio os2 WHERE os2.placa = v.placa AND os2.estado = 'ENTREGADO' AND os2.kilometraje IS NOT NULL AND os2.kilometraje != '' ORDER BY os2.fecha_entrega_real DESC LIMIT 1) AS ultimo_km
                FROM table_vehiculos v
                INNER JOIN table_clientes c ON v.cliente_id = c.id
                LEFT JOIN table_ordenes_servicio os ON os.placa = v.placa AND os.estado = 'ENTREGADO'
                LEFT JOIN table_facturas f ON f.placa = v.placa AND f.status != 'ANULADO'
                WHERE 1=1";
        $params = [];
        if ($search) {
            $sql .= " AND (v.placa LIKE :search_placa OR v.marca LIKE :search_marca OR v.modelo LIKE :search_modelo OR c.nombre LIKE :search_cli OR c.id LIKE :search_cedula)";
            $like = "%{$search}%";
            $params[':search_placa'] = $like;
            $params[':search_marca'] = $like;
            $params[':search_modelo'] = $like;
            $params[':search_cli'] = $like;
            $params[':search_cedula'] = $like;
        }
        $sql .= " GROUP BY v.placa, v.marca, v.modelo, v.anio, v.color, v.cliente_id, c.nombre, c.telefono, c.email HAVING total_ordenes > 0 ORDER BY ultima_entrega DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = (int)$limit;
        $params[':offset'] = (int)$offset;
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return $this->db->resultSet() ?: [];
    }

    public function contarVehiculosConCerradas($search = null) {
        $sql = "SELECT COUNT(*) as total FROM (SELECT v.placa FROM table_vehiculos v INNER JOIN table_clientes c ON v.cliente_id = c.id LEFT JOIN table_ordenes_servicio os ON os.placa = v.placa AND os.estado = 'ENTREGADO' WHERE 1=1";
        $params = [];
        if ($search) {
            $sql .= " AND (v.placa LIKE :search_placa OR v.marca LIKE :search_marca OR v.modelo LIKE :search_modelo OR c.nombre LIKE :search_cli OR c.id LIKE :search_cedula)";
            $like = "%{$search}%";
            $params[':search_placa'] = $like;
            $params[':search_marca'] = $like;
            $params[':search_modelo'] = $like;
            $params[':search_cli'] = $like;
            $params[':search_cedula'] = $like;
        }
        $sql .= " GROUP BY v.placa HAVING COUNT(os.id) > 0) as subq";
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return (int)$this->db->single()->total;
    }

    public function obtenerUltimoKilometrajePorPlaca($placa) {
        $this->db->query("SELECT kilometraje, fecha_ingreso, id FROM table_ordenes_servicio 
                          WHERE placa = :placa 
                            AND kilometraje IS NOT NULL 
                            AND TRIM(kilometraje) != ''
                          ORDER BY fecha_ingreso DESC, id DESC LIMIT 1");
        $this->db->bind(':placa', mb_strtoupper(trim($placa), 'UTF-8'));
        return $this->db->single();
    }

    public function guardarServicios($ordenId, $servicios, $reemplazar = true) {
        if ($reemplazar) {
            $this->db->query("DELETE FROM table_orden_servicios WHERE orden_id = :oid");
            $this->db->bind(':oid', $ordenId);
            $this->db->execute();
        }
        foreach ($servicios as $index => $servicio) {
            $descripcion = trim($servicio['descripcion'] ?? '');
            if (empty($descripcion)) continue;
            $this->db->query("INSERT INTO table_orden_servicios (orden_id, descripcion, estado, orden_visual) VALUES (:oid, :desc, :estado, :orden)");
            $this->db->bind(':oid', $ordenId);
            $this->db->bind(':desc', mb_strtoupper($descripcion, 'UTF-8'));
            $this->db->bind(':estado', mb_strtoupper($servicio['estado'] ?? 'PENDIENTE', 'UTF-8'));
            $this->db->bind(':orden', $servicio['orden_visual'] ?? ($index + 1));
            $this->db->execute();
        }
        return true;
    }

    public function agregarServicio($ordenId, $servicio) {
        $this->db->query("SELECT COALESCE(MAX(orden_visual), 0) as max_orden FROM table_orden_servicios WHERE orden_id = :oid");
        $this->db->bind(':oid', $ordenId);
        $result = $this->db->single();
        $nuevoOrden = ($result->max_orden ?? 0) + 1;
        $descripcion = trim($servicio['descripcion'] ?? '');
        if (empty($descripcion)) return false;
        $this->db->query("INSERT INTO table_orden_servicios (orden_id, descripcion, estado, orden_visual) VALUES (:oid, :desc, :estado, :orden)");
        $this->db->bind(':oid', $ordenId);
        $this->db->bind(':desc', mb_strtoupper($descripcion, 'UTF-8'));
        $this->db->bind(':estado', mb_strtoupper($servicio['estado'] ?? 'PENDIENTE', 'UTF-8'));
        $this->db->bind(':orden', $nuevoOrden);
        return $this->db->execute();
    }

    public function obtenerServicios($ordenId) {
        $this->db->query("SELECT * FROM table_orden_servicios WHERE orden_id = :oid ORDER BY orden_visual ASC, id ASC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    public function actualizarEstadoServicio($servicioId, $estado) {
        $estadosValidos = ['PENDIENTE', 'EN_PROCESO', 'COMPLETADO', 'CANCELADO'];
        $estado = mb_strtoupper($estado, 'UTF-8');
        if (!in_array($estado, $estadosValidos)) return false;
        $this->db->query("UPDATE table_orden_servicios SET estado = :estado WHERE id = :id");
        $this->db->bind(':estado', $estado);
        $this->db->bind(':id', $servicioId);
        return $this->db->execute();
    }

    public function completarServiciosPendientes($ordenId) {
        $this->db->query("UPDATE table_orden_servicios SET estado = 'COMPLETADO' WHERE orden_id = :oid AND estado IN ('PENDIENTE', 'EN_PROCESO')");
        $this->db->bind(':oid', $ordenId);
        return $this->db->execute();
    }

    public function eliminarServicio($servicioId) {
        $this->db->query("DELETE FROM table_orden_servicios WHERE id = :id");
        $this->db->bind(':id', $servicioId);
        return $this->db->execute();
    }

    public function obtenerItemsOrden($ordenId) {
        $this->db->query("SELECT fd.* FROM table_facturas_detalle fd INNER JOIN table_facturas f ON fd.factura_id = f.id WHERE f.orden_id = :oid AND f.status = 'PENDIENTE' ORDER BY fd.id ASC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    public function tieneFacturaProcesada($ordenId) {
        $this->db->query("SELECT COUNT(*) as total FROM table_facturas WHERE orden_id = :oid AND status IN ('COMPLETADO', 'CREDITO')");
        $this->db->bind(':oid', (int)$ordenId);
        return (int)$this->db->single()->total > 0;
    }

    public function eliminarOrdenCompleta($ordenId, $motivo = '') {
        $ordenId = (int)$ordenId;
        try {
            $this->db->beginTransaction();
            $this->db->query("SELECT id, estado FROM table_ordenes_servicio WHERE id = :id");
            $this->db->bind(':id', $ordenId);
            $orden = $this->db->single();
            if (!$orden) throw new Exception("La orden #{$ordenId} no existe.");
            if ($orden->estado === 'ENTREGADO') throw new Exception("No se puede eliminar una orden ENTREGADA.");
            if ($this->tieneFacturaProcesada($ordenId)) throw new Exception("No se puede eliminar: la orden ya tiene factura.");
            $this->db->query("SELECT id, presupuesto_activo_id FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE' LIMIT 1");
            $this->db->bind(':oid', $ordenId);
            $borrador = $this->db->single();
            if ($borrador && !empty($borrador->presupuesto_activo_id)) {
                try {
                    $pid = (int)$borrador->presupuesto_activo_id;
                    $this->db->query("UPDATE table_presupuestos_reservas SET estado = 'LIBERADA', cantidad_liberada = cantidad_reservada, fecha_liberacion = NOW(), usuario_liberacion_id = :uid WHERE presupuesto_id = :pid AND estado = 'RESERVADA'");
                    $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
                    $this->db->bind(':pid', $pid);
                    $this->db->execute();
                    $this->db->query("UPDATE table_presupuestos SET estado = 'BORRADOR' WHERE id = :pid AND estado IN ('ANEXADO','EN_PROCESO','ACTIVO','ACEPTADO')");
                    $this->db->bind(':pid', $pid);
                    $this->db->execute();
                } catch (Throwable $e) { error_log("eliminarOrdenCompleta: " . $e->getMessage()); }
            }
            $tablas = [
                'table_orden_repuestos', 'table_orden_servicios', 'table_orden_checklist',
                'table_orden_adjuntos', 'table_orden_cotizaciones_adicionales_detalle',
                'table_orden_cotizaciones_adjuntos', 'table_orden_cotizaciones_adicionales',
                'table_orden_estados_log', 'table_orden_aprobaciones_log'
            ];
            foreach ($tablas as $t) {
                $this->db->query("DELETE FROM {$t} WHERE orden_id = :oid");
                $this->db->bind(':oid', $ordenId);
                $this->db->execute();
            }
            $this->db->query("DELETE FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE'");
            $this->db->bind(':oid', $ordenId);
            $this->db->execute();
            $this->db->query("DELETE FROM table_ordenes_servicio WHERE id = :oid");
            $this->db->bind(':oid', $ordenId);
            $this->db->execute();
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Calcula el stock disponible real de un producto (misma lógica que ModelFacturacion::buscarItems).
     * Retorna array con datos del producto y stock_disponible, o null si no existe.
     */
    public function obtenerStockDisponibleProducto(int $productoId, ?int $excluirFacturaId = null): ?array {
        $this->db->query("SELECT id, nombre, stock, precio, costo_promedio, condicion FROM table_inventario WHERE id = :pid LIMIT 1");
        $this->db->bind(':pid', $productoId);
        $producto = $this->db->single();
        if (!$producto) {
            return null;
        }

        $sqlStock = "SELECT sp.proveedor_id, sp.cantidad,
                            COALESCE(SUM(CASE
                                WHEN v.id IS NOT NULL AND vd.factura_id != :factura_actual
                                THEN vd.cantidad ELSE 0 END), 0) as reservado
                     FROM table_stock_proveedor sp
                     INNER JOIN table_proveedores p ON p.id = sp.proveedor_id
                     LEFT JOIN table_facturas_detalle vd
                         ON vd.producto_id = sp.producto_id
                         AND vd.proveedor_id = sp.proveedor_id
                     LEFT JOIN table_facturas v
                         ON v.id = vd.factura_id
                         AND v.status = 'PENDIENTE'
                     WHERE sp.producto_id = :pid
                       AND sp.cantidad > 0
                     GROUP BY sp.proveedor_id, sp.cantidad";
        $this->db->query($sqlStock);
        $this->db->bind(':pid', $productoId);
        $this->db->bind(':factura_actual', (int)($excluirFacturaId ?? 0));
        $rows = $this->db->resultSet() ?: [];

        $disponibleTotal = 0;
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $disponibleTotal += max(0, (int)$row->cantidad - (int)$row->reservado);
            }
        }

        return [
            'id' => (int)$producto->id,
            'nombre' => (string)$producto->nombre,
            'stock' => (int)($producto->stock ?? 0),
            'stock_disponible' => $disponibleTotal,
            'precio' => (float)($producto->precio ?? 0),
            'costo_promedio' => (float)($producto->costo_promedio ?? 0),
            'condicion' => (string)($producto->condicion ?? 'NUEVO'),
        ];
    }

    /**
     * Guarda repuestos/servicios de la orden.
     * Usa la nueva columna 'aplica_iva' (estándar unificado).
     */
    public function guardarRepuestos($ordenId, $items, $reemplazar = true, $ivaActivoOrden = null) {
        if ($reemplazar) {
            $this->db->query("DELETE FROM table_orden_repuestos WHERE orden_id = :oid");
            $this->db->bind(':oid', $ordenId);
            $this->db->execute();
        }

        // Si no me pasan el iva_activo de la orden, leerlo de la cabecera
        if ($ivaActivoOrden === null) {
            $this->db->query("SELECT iva_activo FROM table_ordenes_servicio WHERE id = :oid");
            $this->db->bind(':oid', $ordenId);
            $row = $this->db->single();
            $ivaActivoOrden = $row ? (int)$row->iva_activo : 0;
        }

        $tasaNegocio = IvaHelper::getRate();
        $cantidadPorProducto = [];

        // Si no reemplazamos, considerar cantidades ya guardadas en la orden para validar acumulado
        if (!$reemplazar) {
            $this->db->query("SELECT producto_id, SUM(cantidad) as total_cant
                              FROM table_orden_repuestos
                              WHERE orden_id = :oid AND tipo_item = 'REPUESTO' AND producto_id IS NOT NULL
                              GROUP BY producto_id");
            $this->db->bind(':oid', $ordenId);
            foreach ($this->db->resultSet() ?: [] as $prev) {
                $cantidadPorProducto[(int)$prev->producto_id] = (int)$prev->total_cant;
            }
        }

        foreach ($items as $index => $item) {
            $descripcion = trim($item['descripcion'] ?? '');
            if (empty($descripcion)) continue;

            $rawCantidad = $item['cantidad'] ?? null;
            if (!is_numeric($rawCantidad) || (int)$rawCantidad < 1 || (float)$rawCantidad != (int)$rawCantidad) {
                throw new Exception("La cantidad para '{$descripcion}' debe ser un número entero mayor o igual a 1.");
            }
            $cantidad = (int)$rawCantidad;
            $precioUnitario = (float)($item['precio_unitario'] ?? 0);
            $costoUnitario = (float)($item['costo_unitario'] ?? 0);
            $condicionItem = $item['condicion_item'] ?? 'NUEVO';
            $tipoItem = strtoupper($item['tipo_item'] ?? 'REPUESTO');
            $proveedorId = !empty($item['proveedor_id']) ? $item['proveedor_id'] : null;
            $productoId = !empty($item['producto_id']) ? (int)$item['producto_id'] : null;
            $notas = $item['notas'] ?? null;
            $ordenVisual = $item['orden_visual'] ?? ($index + 1);

            if ($tipoItem === 'MANO_OBRA') {
                $cantidad = 1;
            }

            // Validar stock real para repuestos (no mano de obra) que tengan producto_id
            if ($tipoItem === 'REPUESTO' && $productoId) {
                $infoStock = $this->obtenerStockDisponibleProducto($productoId);
                if (!$infoStock) {
                    throw new Exception("El producto ID {$productoId} no existe en inventario.");
                }
                $stockDisponible = $infoStock['stock_disponible'];
                if ($stockDisponible <= 0) {
                    throw new Exception("El producto '{$infoStock['nombre']}' no tiene stock disponible.");
                }
                $acumulado = ($cantidadPorProducto[$productoId] ?? 0) + $cantidad;
                if ($acumulado > $stockDisponible) {
                    throw new Exception("Cantidad solicitada ({$acumulado}) supera el stock disponible ({$stockDisponible}) para '{$infoStock['nombre']}'.");
                }
                $cantidadPorProducto[$productoId] = $acumulado;
                if ($costoUnitario <= 0 && $infoStock['costo_promedio'] > 0) {
                    $costoUnitario = $infoStock['costo_promedio'];
                }
            }

            // Estándar unificado: aplica_iva (0/1). Compatibilidad legacy con aplicar_iva / iva_activo.
            if (array_key_exists('aplica_iva', $item)) {
                $aplicarIva = ($item['aplica_iva'] === true || $item['aplica_iva'] === 1 || $item['aplica_iva'] === '1');
            } elseif ($ivaActivoOrden === 0) {
                $aplicarIva = false;
            } elseif (array_key_exists('aplicar_iva', $item)) {
                $aplicarIva = (bool)$item['aplicar_iva'];
            } elseif (array_key_exists('iva_activo', $item)) {
                $aplicarIva = (bool)$item['iva_activo'];
            } else {
                $aplicarIva = isset($item['iva_porcentaje']) && (float)$item['iva_porcentaje'] > 0;
            }

            // La tasa de IVA siempre viene de la base de datos (table_company_settings.iva)
            $calc = IvaHelper::calcItem($precioUnitario, $cantidad, $tipoItem, $aplicarIva, $tasaNegocio);

            $this->db->query("INSERT INTO table_orden_repuestos 
                              (orden_id, producto_id, proveedor_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, tipo_item, subtotal, aplica_iva, iva_porcentaje, iva_monto, total, orden_visual, notas)
                              VALUES (:oid, :pid, :prov, :desc, :cant, :precio, :costo, :cond, :tipo,
                                      :subtotal, :aplica_iva, :iva_pct, :iva_monto, :total, :orden, :notas)");
            $this->db->bind(':oid', $ordenId);
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':prov', $proveedorId);
            $this->db->bind(':desc', mb_strtoupper($descripcion, 'UTF-8'));
            $this->db->bind(':cant', $cantidad);
            $this->db->bind(':precio', $precioUnitario);
            $this->db->bind(':costo', $costoUnitario);
            $this->db->bind(':cond', mb_strtoupper($condicionItem, 'UTF-8'));
            $this->db->bind(':tipo', $tipoItem);
            $this->db->bind(':subtotal', $calc['subtotal']);
            $this->db->bind(':aplica_iva', $calc['aplicar_iva']); // Solo columna estándar
            $this->db->bind(':iva_pct', $calc['iva_porcentaje']);
            $this->db->bind(':iva_monto', $calc['iva_monto']);
            $this->db->bind(':total', $calc['total']);
            $this->db->bind(':orden', $ordenVisual);
            $this->db->bind(':notas', $notas ? mb_strtoupper($notas, 'UTF-8') : null);
            $this->db->execute();
        }
        $this->recalcularTotalesOrden($ordenId);
        return true;
    }

    /**
     * Actualiza campos puntuales de una orden (ej. mecanico_id, fecha_entrega_estimada, observaciones, diagnostico_salida).
     * Retorna el detalle actualizado de la orden.
     */
    public function actualizarOrden(int $ordenId, array $datos) {
        if ($ordenId <= 0) {
            throw new Exception('ID de orden inválido.');
        }
        $actual = $this->obtenerDetalleOrden($ordenId);
        if (!$actual) {
            throw new Exception("La orden #{$ordenId} no existe.");
        }

        $camposPermitidos = [
            'mecanico_id',
            'fecha_entrega_estimada',
            'observaciones',
            'diagnostico_salida',
            'diagnostico_entrada',
            'kilometraje',
            'nivel_combustible',
            'es_ajustable'
        ];

        $sets = [];
        $binds = [':id' => $ordenId];
        foreach ($camposPermitidos as $campo) {
            if (!array_key_exists($campo, $datos)) continue;
            $valor = $datos[$campo];
            if ($campo === 'mecanico_id') {
                $valor = (empty($valor) || $valor === '0') ? null : $valor;
            } elseif (in_array($campo, ['observaciones', 'diagnostico_salida', 'diagnostico_entrada', 'nivel_combustible'], true) && $valor !== null) {
                $valor = mb_strtoupper(trim((string)$valor), 'UTF-8');
            } elseif ($campo === 'fecha_entrega_estimada') {
                $valor = trim((string)$valor) === '' ? null : str_replace('T', ' ', trim((string)$valor));
            } elseif ($campo === 'es_ajustable') {
                $valor = (int)$valor ? 1 : 0;
            }
            $sets[] = "{$campo} = :{$campo}";
            $binds[":{$campo}"] = $valor;
        }

        if (!empty($sets)) {
            $this->db->query("UPDATE table_ordenes_servicio SET " . implode(', ', $sets) . " WHERE id = :id");
            foreach ($binds as $k => $v) {
                $this->db->bind($k, $v);
            }
            if (!$this->db->execute()) {
                throw new Exception("No se pudo actualizar la orden #{$ordenId}.");
            }
            if (array_key_exists('mecanico_id', $datos) && function_exists('logAction')) {
                logAction('TALLER', 'ASIGNAR_MECANICO', "O.S. #{$ordenId} → " . ($binds[':mecanico_id'] ?? 'SIN ASIGNAR'));
            }
        }

        return $this->obtenerDetalleOrden($ordenId);
    }

    public function obtenerRepuestos($ordenId) {
        $this->db->query("SELECT orep.*, i.nombre as producto_nombre, i.codigo as producto_codigo, 
                                 i.marca as producto_marca, p.nombre as proveedor_nombre
                          FROM table_orden_repuestos orep
                          LEFT JOIN table_inventario i ON orep.producto_id = i.id
                          LEFT JOIN table_proveedores p ON orep.proveedor_id = p.id
                          WHERE orep.orden_id = :oid
                          ORDER BY orep.tipo_item DESC, orep.orden_visual ASC, orep.id ASC");
        $this->db->bind(':oid', $ordenId);
        $rows = $this->db->resultSet() ?: [];
        foreach ($rows as $row) {
            if (strtoupper($row->tipo_item ?? '') === 'REPUESTO' && !empty($row->producto_id)) {
                $info = $this->obtenerStockDisponibleProducto((int)$row->producto_id);
                $row->stock_disponible = $info ? (int)$info['stock_disponible'] : 0;
            } else {
                $row->stock_disponible = 0;
            }
        }
        return $rows;
    }

    public function actualizarRepuesto($itemId, $data) {
        $this->db->query("SELECT orden_id, cantidad, precio_unitario, tipo_item, producto_id FROM table_orden_repuestos WHERE id = :id");
        $this->db->bind(':id', $itemId);
        $item = $this->db->single();
        if (!$item) return false;

        $cantidad = max(1, (int)($data['cantidad'] ?? $item->cantidad));
        $precioUnitario = (float)($data['precio_unitario'] ?? $item->precio_unitario);
        $tipoItem = strtoupper($data['tipo_item'] ?? $item->tipo_item);
        $productoId = $item->producto_id ?? null;

        // Validar stock real para repuestos que tengan producto_id
        if ($tipoItem === 'REPUESTO' && $productoId) {
            $infoStock = $this->obtenerStockDisponibleProducto((int)$productoId);
            if ($infoStock) {
                $stockDisponible = $infoStock['stock_disponible'];
                if ($stockDisponible <= 0) {
                    throw new Exception("El producto '{$infoStock['nombre']}' no tiene stock disponible.");
                }
                if ($cantidad > $stockDisponible) {
                    throw new Exception("Cantidad solicitada ({$cantidad}) supera el stock disponible ({$stockDisponible}) para '{$infoStock['nombre']}'.");
                }
            }
        }

        $aplicarIva = array_key_exists('aplica_iva', $data)
            ? (bool)$data['aplica_iva']
            : (array_key_exists('aplicar_iva', $data)
                ? (bool)$data['aplicar_iva']
                : (array_key_exists('iva_activo', $data)
                    ? (bool)$data['iva_activo']
                    : (isset($data['iva_porcentaje']) && (float)$data['iva_porcentaje'] > 0)));

        $tasaItem = (isset($data['iva_porcentaje']) && $data['iva_porcentaje'] !== null && $data['iva_porcentaje'] !== '')
            ? (float)$data['iva_porcentaje']
            : IvaHelper::getRate();

        $calc = IvaHelper::calcItem($precioUnitario, $cantidad, $tipoItem, $aplicarIva, $tasaItem);

        $this->db->query("UPDATE table_orden_repuestos 
                          SET cantidad = :cant, precio_unitario = :precio, costo_unitario = :costo,
                              condicion_item = :cond, tipo_item = :tipo, subtotal = :subtotal,
                              aplica_iva = :aplica_iva, iva_porcentaje = :iva_pct, iva_monto = :iva_monto, total = :total,
                              notas = :notas
                          WHERE id = :id");
        $this->db->bind(':cant', $cantidad);
        $this->db->bind(':precio', $precioUnitario);
        $this->db->bind(':costo', (float)($data['costo_unitario'] ?? 0));
        $this->db->bind(':cond', mb_strtoupper($data['condicion_item'] ?? 'NUEVO', 'UTF-8'));
        $this->db->bind(':tipo', $tipoItem);
        $this->db->bind(':subtotal', $calc['subtotal']);
        $this->db->bind(':aplica_iva', $calc['aplicar_iva']);
        $this->db->bind(':iva_pct', $calc['iva_porcentaje']);
        $this->db->bind(':iva_monto', $calc['iva_monto']);
        $this->db->bind(':total', $calc['total']);
        $this->db->bind(':notas', $data['notas'] ? mb_strtoupper($data['notas'], 'UTF-8') : null);
        $this->db->bind(':id', $itemId);
        $result = $this->db->execute();
        if ($result) $this->recalcularTotalesOrden($item->orden_id);
        return $result;
    }

    /** FIX: selecciona cantidad y precio_unitario para que el recálculo no dé 0. */
    public function actualizarIvaItem($itemId, $ivaPorcentaje, $aplicarIva = null) {
        $this->db->query("SELECT orden_id, cantidad, precio_unitario, tipo_item FROM table_orden_repuestos WHERE id = :id");
        $this->db->bind(':id', $itemId);
        $item = $this->db->single();
        if (!$item) return false;

        $cantidad = max(1, (int)$item->cantidad);
        $precioUnitario = (float)$item->precio_unitario;
        $tipoItem = strtoupper($item->tipo_item ?? 'REPUESTO');
        $aplicarIva = $aplicarIva === null ? ((float)$ivaPorcentaje > 0) : (bool)$aplicarIva;

        $calc = IvaHelper::calcItem($precioUnitario, $cantidad, $tipoItem, $aplicarIva, (float)$ivaPorcentaje);

        $this->db->query("UPDATE table_orden_repuestos 
                          SET iva_porcentaje = :iva_pct, iva_monto = :iva_monto, total = :total, aplica_iva = :aplica_iva
                          WHERE id = :id");
        $this->db->bind(':iva_pct', $calc['iva_porcentaje']);
        $this->db->bind(':iva_monto', $calc['iva_monto']);
        $this->db->bind(':total', $calc['total']);
        $this->db->bind(':aplica_iva', $calc['aplicar_iva']);
        $this->db->bind(':id', $itemId);
        $result = $this->db->execute();
        if ($result) {
            $this->recalcularTotalesOrden($item->orden_id);
            return ['orden_id' => $item->orden_id];
        }
        return false;
    }

    public function obtenerRepuestoPorId($itemId) {
        $this->db->query("SELECT * FROM table_orden_repuestos WHERE id = :id");
        $this->db->bind(':id', $itemId);
        return $this->db->single();
    }

    /**
     * Recalcula totales de la cabecera de la orden incluyendo subtotal_base, iva_monto e iva_activo.
     */
    private function recalcularTotalesOrden($ordenId) {
        $totales = $this->obtenerTotales($ordenId);
        $ivaMonto = (float)($totales->iva_monto ?? 0);
        $this->db->query("UPDATE table_ordenes_servicio 
                          SET subtotal_base = :sb, iva_monto = :im, 
                              total_repuestos = :tr, total_mano_obra = :tmo, total_general = :tg,
                              iva_activo = :iva_act
                          WHERE id = :oid");
        $this->db->bind(':sb', (float)($totales->subtotal_base ?? 0));
        $this->db->bind(':im', $ivaMonto);
        $this->db->bind(':tr', (float)($totales->total_repuestos ?? 0));
        $this->db->bind(':tmo', (float)($totales->total_mano_obra ?? 0));
        $this->db->bind(':tg', (float)($totales->total_general ?? 0));
        $this->db->bind(':iva_act', $ivaMonto > 0 ? 1 : 0);
        $this->db->bind(':oid', $ordenId);
        $this->db->execute();
    }

    public function subirAdjunto($ordenId, $data) {
        $this->db->query("INSERT INTO table_orden_adjuntos 
                          (orden_id, tipo, nombre_archivo, ruta_archivo, mime_type, tamano_bytes, descripcion, subido_por_tipo, subido_por_id)
                          VALUES (:oid, :tipo, :nombre, :ruta, :mime, :tamano, :desc, :subido_tipo, :subido_id)");
        $this->db->bind(':oid', $ordenId);
        $this->db->bind(':tipo', $data['tipo']);
        $this->db->bind(':nombre', $data['nombre_archivo']);
        $this->db->bind(':ruta', $data['ruta_archivo']);
        $this->db->bind(':mime', $data['mime_type'] ?? null);
        $this->db->bind(':tamano', $data['tamano_bytes'] ?? null);
        $this->db->bind(':desc', !empty($data['descripcion']) ? mb_strtoupper($data['descripcion'], 'UTF-8') : null);
        $this->db->bind(':subido_tipo', $data['subido_por_tipo'] ?? 'MECANICO');
        $this->db->bind(':subido_id', $data['subido_por_id'] ?? null);
        if ($this->db->execute()) return $this->db->lastInsertId();
        return false;
    }

    public function obtenerAdjuntos($ordenId, $tipo = null) {
        $sql = "SELECT * FROM table_orden_adjuntos WHERE orden_id = :oid";
        $params = [':oid' => $ordenId];
        if ($tipo) { $sql .= " AND tipo = :tipo"; $params[':tipo'] = $tipo; }
        $sql .= " ORDER BY fecha_subida DESC";
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return $this->db->resultSet();
    }

    public function eliminarAdjunto($adjuntoId) {
        $this->db->query("SELECT ruta_archivo FROM table_orden_adjuntos WHERE id = :id");
        $this->db->bind(':id', $adjuntoId);
        $adjunto = $this->db->single();
        if ($adjunto && file_exists($adjunto->ruta_archivo)) @unlink($adjunto->ruta_archivo);
        $this->db->query("DELETE FROM table_orden_adjuntos WHERE id = :id");
        $this->db->bind(':id', $adjuntoId);
        return $this->db->execute();
    }

    public function actualizarEstadoAprobacion($ordenId, $estado, $data = []) {
        $sets = ["estado_aprobacion = :estado"];
        $binds = [':oid' => $ordenId, ':estado' => mb_strtoupper($estado, 'UTF-8')];
        if (isset($data['aprobado_por_cliente'])) { $sets[] = "aprobado_por_cliente = :aprobado"; $binds[':aprobado'] = (int)$data['aprobado_por_cliente']; }
        if (isset($data['comentario_aprobacion'])) { $sets[] = "comentario_aprobacion = :comentario"; $binds[':comentario'] = mb_strtoupper($data['comentario_aprobacion'], 'UTF-8'); }
        if (isset($data['fecha_aprobacion_cliente'])) { $sets[] = "fecha_aprobacion_cliente = :fecha_aprobacion"; $binds[':fecha_aprobacion'] = $data['fecha_aprobacion_cliente']; }
        $this->db->query("UPDATE table_ordenes_servicio SET " . implode(', ', $sets) . " WHERE id = :oid");
        foreach ($binds as $k => $v) $this->db->bind($k, $v);
        return $this->db->execute();
    }

    public function registrarLogAprobacion($ordenId, $tipoEvento, $estadoAnterior, $estadoNuevo, $usuarioTipo, $usuarioId = null, $detalle = null, $montos = null) {
        $this->db->query("INSERT INTO table_orden_aprobaciones_log 
                          (orden_id, tipo_evento, estado_anterior, estado_nuevo, usuario_tipo, usuario_id, detalle, montos_json, ip_address, user_agent)
                          VALUES (:oid, :tipo, :ant, :nue, :utipo, :uid, :det, :montos, :ip, :ua)");
        $this->db->bind(':oid', $ordenId);
        $this->db->bind(':tipo', $tipoEvento);
        $this->db->bind(':ant', $estadoAnterior);
        $this->db->bind(':nue', $estadoNuevo);
        $this->db->bind(':utipo', $usuarioTipo);
        $this->db->bind(':uid', $usuarioId);
        $this->db->bind(':det', $detalle ? mb_strtoupper($detalle, 'UTF-8') : null);
        $this->db->bind(':montos', $montos ? json_encode($montos) : null);
        $this->db->bind(':ip', $_SERVER['REMOTE_ADDR'] ?? null);
        $this->db->bind(':ua', $_SERVER['HTTP_USER_AGENT'] ?? null);
        return $this->db->execute();
    }

    public function obtenerLogAprobaciones($ordenId) {
        $this->db->query("SELECT l.*, u.username as usuario_username, s.nombre as usuario_staff_nombre, c.nombre as cliente_nombre
                          FROM table_orden_aprobaciones_log l
                          LEFT JOIN table_usuarios u ON l.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          LEFT JOIN table_clientes c ON l.usuario_id = c.id AND l.usuario_tipo = 'CLIENTE'
                          WHERE l.orden_id = :oid ORDER BY l.fecha ASC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    public function crearCotizacionAdicional($data) {
        $this->db->query("SELECT COUNT(*) as total FROM table_orden_cotizaciones_adicionales WHERE orden_id = :oid");
        $this->db->bind(':oid', $data['orden_id']);
        $count = (int)$this->db->single()->total;
        $numeroCotizacion = "OS-{$data['orden_id']}-CA-" . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
        $this->db->query("SELECT total_general FROM table_ordenes_servicio WHERE id = :oid");
        $this->db->bind(':oid', $data['orden_id']);
        $orden = $this->db->single();
        $totalOrden = $orden->total_general ?? 0;
        $this->db->query("SELECT SUM(total_adicional) as suma FROM table_orden_cotizaciones_adicionales WHERE orden_id = :oid AND estado = 'APROBADA'");
        $this->db->bind(':oid', $data['orden_id']);
        $aprobadas = $this->db->single();
        $totalAcumulado = $totalOrden + ($aprobadas->suma ?? 0) + ($data['total_adicional'] ?? 0);
        $this->db->query("INSERT INTO table_orden_cotizaciones_adicionales 
                          (orden_id, numero_cotizacion, motivo, descripcion_trabajos_nuevos, iva_activo, tasa_iva, total_repuestos_nuevos, total_mano_obra_nueva, total_adicional, total_acumulado, estado, usuario_creador_id)
                          VALUES (:oid, :num, :motivo, :desc, :iva_act, :tasa_iva, :trn, :tmo, :ta, :tac, :estado, :uid)");
        $this->db->bind(':oid', $data['orden_id']);
        $this->db->bind(':num', $numeroCotizacion);
        $this->db->bind(':motivo', mb_strtoupper($data['motivo'], 'UTF-8'));
        $this->db->bind(':desc', mb_strtoupper($data['descripcion_trabajos_nuevos'], 'UTF-8'));
        $this->db->bind(':iva_act', isset($data['iva_activo']) ? (int)$data['iva_activo'] : 0);
        $this->db->bind(':tasa_iva', $data['tasa_iva'] ?? IvaHelper::getRate());
        $this->db->bind(':trn', $data['total_repuestos_nuevos'] ?? 0);
        $this->db->bind(':tmo', $data['total_mano_obra_nueva'] ?? 0);
        $this->db->bind(':ta', $data['total_adicional'] ?? 0);
        $this->db->bind(':tac', $totalAcumulado);
        $this->db->bind(':estado', $data['estado'] ?? 'BORRADOR');
        $this->db->bind(':uid', $data['usuario_creador_id']);
        if ($this->db->execute()) {
            $cotizacionId = $this->db->lastInsertId();
            $this->db->query("UPDATE table_ordenes_servicio SET cotizacion_adicional_activa_id = :caid, ultima_cotizacion_enviada = NOW(), estado_aprobacion = 'MODIFICADA' WHERE id = :oid");
            $this->db->bind(':caid', $cotizacionId);
            $this->db->bind(':oid', $data['orden_id']);
            $this->db->execute();
            return $cotizacionId;
        }
        return false;
    }

    public function guardarCotizacionAdicionalItems($cotizacionId, $items) {
        $tasaNegocio = IvaHelper::getRate();
        foreach ($items as $index => $item) {
            $descripcion = trim($item['descripcion'] ?? '');
            if (empty($descripcion)) continue;
            $cantidad = max(1, (int)($item['cantidad'] ?? 1));
            $precioUnitario = (float)($item['precio_unitario'] ?? 0);
            $costoUnitario = (float)($item['costo_unitario'] ?? 0);
            $condicionItem = $item['condicion_item'] ?? 'NUEVO';
            $tipoItem = strtoupper($item['tipo_item'] ?? 'REPUESTO');
            $proveedorId = !empty($item['proveedor_id']) ? $item['proveedor_id'] : null;
            $productoId = !empty($item['producto_id']) ? (int)$item['producto_id'] : null;
            $notas = $item['notas'] ?? null;
            $ordenVisual = $item['orden_visual'] ?? ($index + 1);
            $esNuevoHallazgo = isset($item['es_nuevo_hallazgo']) ? (int)$item['es_nuevo_hallazgo'] : 1;

            $aplicarIva = array_key_exists('aplica_iva', $item)
                ? (bool)$item['aplica_iva']
                : (array_key_exists('aplicar_iva', $item)
                    ? (bool)$item['aplicar_iva']
                    : (array_key_exists('iva_activo', $item)
                        ? (bool)$item['iva_activo']
                        : (isset($item['iva_porcentaje']) && (float)$item['iva_porcentaje'] > 0)));
            $tasaItem = (isset($item['iva_porcentaje']) && $item['iva_porcentaje'] !== null && $item['iva_porcentaje'] !== '')
                ? (float)$item['iva_porcentaje']
                : $tasaNegocio;

            $calc = IvaHelper::calcItem($precioUnitario, $cantidad, $tipoItem, $aplicarIva, $tasaItem);

            $this->db->query("INSERT INTO table_orden_cotizaciones_adicionales_detalle 
                              (cotizacion_adicional_id, producto_id, proveedor_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, tipo_item, subtotal, aplica_iva, iva_porcentaje, iva_monto, total, orden_visual, notas, es_nuevo_hallazgo)
                              VALUES (:caid, :pid, :prov, :desc, :cant, :precio, :costo, :cond, :tipo, :subtotal, :aplica_iva, :iva_pct, :iva_monto, :total, :orden, :notas, :es_nuevo)");
            $this->db->bind(':caid', $cotizacionId);
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':prov', $proveedorId);
            $this->db->bind(':desc', mb_strtoupper($descripcion, 'UTF-8'));
            $this->db->bind(':cant', $cantidad);
            $this->db->bind(':precio', $precioUnitario);
            $this->db->bind(':costo', $costoUnitario);
            $this->db->bind(':cond', mb_strtoupper($condicionItem, 'UTF-8'));
            $this->db->bind(':tipo', $tipoItem);
            $this->db->bind(':subtotal', $calc['subtotal']);
            $this->db->bind(':aplica_iva', $calc['aplicar_iva']);
            $this->db->bind(':iva_pct', $calc['iva_porcentaje']);
            $this->db->bind(':iva_monto', $calc['iva_monto']);
            $this->db->bind(':total', $calc['total']);
            $this->db->bind(':orden', $ordenVisual);
            $this->db->bind(':notas', $notas ? mb_strtoupper($notas, 'UTF-8') : null);
            $this->db->bind(':es_nuevo', $esNuevoHallazgo);
            $this->db->execute();
        }
        return true;
    }

    public function obtenerCotizacionAdicional($cotizacionId) {
        $this->db->query("SELECT ca.*, os.placa, os.cliente_id, c.nombre as cliente_nombre, c.email as cliente_email, u.username as creador_username, s.nombre as creador_nombre
                          FROM table_orden_cotizaciones_adicionales ca
                          INNER JOIN table_ordenes_servicio os ON ca.orden_id = os.id
                          LEFT JOIN table_clientes c ON os.cliente_id = c.id
                          LEFT JOIN table_usuarios u ON ca.usuario_creador_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          WHERE ca.id = :id");
        $this->db->bind(':id', $cotizacionId);
        $cotizacion = $this->db->single();
        if ($cotizacion) {
            $cotizacion->items = $this->obtenerCotizacionAdicionalItems($cotizacionId);
            $cotizacion->adjuntos = $this->obtenerCotizacionAdicionalAdjuntos($cotizacionId);
        }
        return $cotizacion;
    }

    public function obtenerCotizacionAdicionalItems($cotizacionId) {
        $this->db->query("SELECT cad.*, i.nombre as producto_nombre, i.codigo as producto_codigo, i.marca as producto_marca, p.nombre as proveedor_nombre
                          FROM table_orden_cotizaciones_adicionales_detalle cad
                          LEFT JOIN table_inventario i ON cad.producto_id = i.id
                          LEFT JOIN table_proveedores p ON cad.proveedor_id = p.id
                          WHERE cad.cotizacion_adicional_id = :caid ORDER BY cad.tipo_item DESC, cad.orden_visual ASC, cad.id ASC");
        $this->db->bind(':caid', $cotizacionId);
        return $this->db->resultSet();
    }

    public function obtenerCotizacionAdicionalAdjuntos($cotizacionId) {
        $this->db->query("SELECT * FROM table_orden_cotizaciones_adjuntos WHERE cotizacion_adicional_id = :caid ORDER BY fecha_subida DESC");
        $this->db->bind(':caid', $cotizacionId);
        return $this->db->resultSet();
    }

    public function obtenerCotizacionesAdicionales($ordenId) {
        $this->db->query("SELECT * FROM table_orden_cotizaciones_adicionales WHERE orden_id = :oid ORDER BY fecha_creacion DESC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    public function actualizarEstadoCotizacionAdicional($cotizacionId, $estado, $data = []) {
        $sets = ["estado = :estado"];
        $binds = [':caid' => $cotizacionId, ':estado' => mb_strtoupper($estado, 'UTF-8')];
        if (isset($data['aprobado_por_cliente'])) { $sets[] = "aprobado_por_cliente = :aprobado"; $binds[':aprobado'] = (int)$data['aprobado_por_cliente']; $sets[] = "fecha_respuesta_cliente = NOW()"; }
        if (isset($data['comentario_cliente'])) { $sets[] = "comentario_cliente = :comentario"; $binds[':comentario'] = mb_strtoupper($data['comentario_cliente'], 'UTF-8'); }
        if (isset($data['usuario_aprobador_id'])) { $sets[] = "usuario_aprobador_id = :uap"; $sets[] = "fecha_aprobacion_sistema = NOW()"; $binds[':uap'] = $data['usuario_aprobador_id']; }
        if (isset($data['fecha_envio_cliente'])) { $sets[] = "fecha_envio_cliente = :fenv"; $binds[':fenv'] = $data['fecha_envio_cliente']; }
        $this->db->query("UPDATE table_orden_cotizaciones_adicionales SET " . implode(', ', $sets) . " WHERE id = :caid");
        foreach ($binds as $k => $v) $this->db->bind($k, $v);
        $result = $this->db->execute();
        if ($result && $estado === 'APROBADA') {
            $this->db->query("SELECT orden_id FROM table_orden_cotizaciones_adicionales WHERE id = :caid");
            $this->db->bind(':caid', $cotizacionId);
            $ca = $this->db->single();
            if ($ca) {
                $this->db->query("UPDATE table_ordenes_servicio SET cotizacion_adicional_activa_id = NULL, estado_aprobacion = 'APROBADA' WHERE id = :oid");
                $this->db->bind(':oid', $ca->orden_id);
                $this->db->execute();
            }
        }
        return $result;
    }

    public function subirAdjuntoCotizacionAdicional($cotizacionId, $data) {
        $this->db->query("INSERT INTO table_orden_cotizaciones_adjuntos 
                          (cotizacion_adicional_id, nombre_archivo, ruta_archivo, mime_type, tamano_bytes, descripcion)
                          VALUES (:caid, :nombre, :ruta, :mime, :tamano, :desc)");
        $this->db->bind(':caid', $cotizacionId);
        $this->db->bind(':nombre', $data['nombre_archivo']);
        $this->db->bind(':ruta', $data['ruta_archivo']);
        $this->db->bind(':mime', $data['mime_type'] ?? null);
        $this->db->bind(':tamano', $data['tamano_bytes'] ?? null);
        $this->db->bind(':desc', !empty($data['descripcion']) ? mb_strtoupper($data['descripcion'], 'UTF-8') : null);
        if ($this->db->execute()) return $this->db->lastInsertId();
        return false;
    }

    public function obtenerDetalleParaFacturacion($ordenId) {
        $orden = $this->obtenerDetalleOrden($ordenId);
        if (!$orden) return null;
        $orden->repuestos = $this->obtenerRepuestos($ordenId);
        $orden->servicios = $this->obtenerServicios($ordenId);
        $orden->totales = $this->obtenerTotales($ordenId);
        $orden->adjuntos = $this->obtenerAdjuntos($ordenId);
        $orden->cotizaciones_adicionales = $this->obtenerCotizacionesAdicionales($ordenId);
        $orden->log_aprobaciones = $this->obtenerLogAprobaciones($ordenId);
        return $orden;
    }

    public function tieneRepuestos($ordenId) {
        $this->db->query("SELECT COUNT(*) as total FROM table_orden_repuestos WHERE orden_id = :oid");
        $this->db->bind(':oid', $ordenId);
        return (int)$this->db->single()->total > 0;
    }

    public function obtenerOrdenesPendientesAprobacion() {
        $this->db->query("SELECT os.*, c.nombre as cliente_nombre, c.email as cliente_email, v.marca, v.modelo
                          FROM table_ordenes_servicio os
                          LEFT JOIN table_clientes c ON os.cliente_id = c.id
                          INNER JOIN table_vehiculos v ON os.placa = v.placa
                          WHERE os.estado_aprobacion IN ('PENDIENTE', 'ENVIADA')
                          ORDER BY os.fecha_ingreso DESC");
        return $this->db->resultSet();
    }

    /**
     * Obtiene totales de la orden incluyendo subtotal_base e iva_monto.
     */
    public function obtenerTotales($ordenId) {
        $this->db->query("SELECT 
                            COALESCE(SUM(subtotal), 0) as subtotal_base,
                            COALESCE(SUM(CASE WHEN aplica_iva = 1 THEN iva_monto ELSE 0 END), 0) as iva_monto,
                            COALESCE(SUM(CASE WHEN tipo_item = 'REPUESTO' THEN total ELSE 0 END), 0) as total_repuestos,
                            COALESCE(SUM(CASE WHEN tipo_item = 'MANO_OBRA' THEN total ELSE 0 END), 0) as total_mano_obra,
                            COALESCE(SUM(total), 0) as total_general,
                            COALESCE(SUM(iva_monto), 0) as total_iva
                          FROM table_orden_repuestos WHERE orden_id = :oid");
        $this->db->bind(':oid', $ordenId);
        return $this->db->single();
    }

    public function eliminarRepuesto($itemId) {
        $this->db->query("SELECT orden_id FROM table_orden_repuestos WHERE id = :id");
        $this->db->bind(':id', $itemId);
        $item = $this->db->single();
        if (!$item) return false;
        $this->db->query("DELETE FROM table_orden_repuestos WHERE id = :id");
        $this->db->bind(':id', $itemId);
        $result = $this->db->execute();
        if ($result) $this->recalcularTotalesOrden($item->orden_id);
        return $result;
    }

    /**
     * Sincroniza borrador de factura desde la orden.
     * Convención:
     *   factura.subtotal  = Σ subtotal (sin IVA)
     *   factura.iva_monto = Σ iva_monto de items con aplica_iva = 1
     *   factura.total     = subtotal + iva_monto
     */
    public function sincronizarBorradorFacturaDesdeOrden($ordenId, $usuarioId = null) {
        $orden = $this->obtenerDetalleParaFacturacion($ordenId);
        if (!$orden) return null;
        $repuestos = $orden->repuestos ?: [];

        if (empty($repuestos)) {
            $this->db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE' LIMIT 1");
            $this->db->bind(':oid', $ordenId);
            $exist = $this->db->single();
            if ($exist) {
                $this->db->query("DELETE FROM table_facturas WHERE id = :fid");
                $this->db->bind(':fid', (int)$exist->id);
                $this->db->execute();
            }
            return null;
        }

        $sumSubtotal = 0.0;
        $sumIva = 0.0;
        foreach ($repuestos as $rep) {
            $sumSubtotal += (float)($rep->subtotal ?? 0);
            // Solo sumar IVA de items que tienen aplica_iva = 1
            $aplicaIvaItem = (int)($rep->aplica_iva ?? 0);
            $sumIva += $aplicaIvaItem > 0 ? ((float)$rep->iva_monto ?? 0) : 0;
        }
        $sumSubtotal = round($sumSubtotal, 2);
        $sumIva = round($sumIva, 2);
        $totalFactura = round($sumSubtotal + $sumIva, 2);

        // Leer iva_activo y tasa_iva de la orden
        $ivaActivoOrden = (int)($orden->iva_activo ?? 0);
        $tasaIvaOrden = (float)($orden->tasa_iva ?? 0);

        $this->db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE' ORDER BY id DESC LIMIT 1");
        $this->db->bind(':oid', $ordenId);
        $existente = $this->db->single();
        $modeloVehiculo = trim(($orden->marca ?? '') . ' ' . ($orden->modelo ?? ''));
        $observaciones = $orden->diagnostico_salida ?: ($orden->observaciones ?: '');

        if ($existente) {
            $facturaId = (int)$existente->id;
            $this->db->query("UPDATE table_facturas SET 
                                cliente_id = :cid, placa = :placa, modelo_vehiculo = :mod, 
                                usuario_id = COALESCE(:uid, usuario_id), 
                                subtotal = :sub, iva_monto = :iva, total = :tot, 
                                saldo_pendiente = :saldo, status = 'PENDIENTE', origen = 'TALLER', 
                                observaciones = :obs, iva_activo = :iva_act, tasa_iva = :tasa_iva
                              WHERE id = :fid");
            $this->db->bind(':cid', $orden->cliente_id);
            $this->db->bind(':placa', $orden->placa);
            $this->db->bind(':mod', $modeloVehiculo);
            $this->db->bind(':uid', $usuarioId);
            $this->db->bind(':sub', $sumSubtotal);
            $this->db->bind(':iva', $sumIva);
            $this->db->bind(':tot', $totalFactura);
            $this->db->bind(':saldo', $totalFactura);
            $this->db->bind(':obs', $observaciones);
            $this->db->bind(':iva_act', $ivaActivoOrden);
            $this->db->bind(':tasa_iva', $tasaIvaOrden);
            $this->db->bind(':fid', $facturaId);
            $this->db->execute();
        } else {
            $this->db->query("INSERT INTO table_facturas 
                              (orden_id, cliente_id, placa, modelo_vehiculo, usuario_id, subtotal, iva_monto, total, pago_efectivo, pago_transferencia, saldo_pendiente, status, origen, observaciones, fecha, iva_activo, tasa_iva)
                              VALUES (:oid, :cid, :placa, :mod, :uid, :sub, :iva, :tot, 0, 0, :saldo, 'PENDIENTE', 'TALLER', :obs, NOW(), :iva_act, :tasa_iva)");
            $this->db->bind(':oid', $ordenId);
            $this->db->bind(':cid', $orden->cliente_id);
            $this->db->bind(':placa', $orden->placa);
            $this->db->bind(':mod', $modeloVehiculo);
            $this->db->bind(':uid', $usuarioId);
            $this->db->bind(':sub', $sumSubtotal);
            $this->db->bind(':iva', $sumIva);
            $this->db->bind(':tot', $totalFactura);
            $this->db->bind(':saldo', $totalFactura);
            $this->db->bind(':obs', $observaciones);
            $this->db->bind(':iva_act', $ivaActivoOrden);
            $this->db->bind(':tasa_iva', $tasaIvaOrden);
            $this->db->execute();
            $facturaId = (int)$this->db->lastInsertId();
        }

        $this->db->query("DELETE FROM table_facturas_detalle WHERE factura_id = :fid");
        $this->db->bind(':fid', $facturaId);
        $this->db->execute();

        foreach ($repuestos as $rep) {
            $cantidad = max(1, (int)$rep->cantidad);
            $precioUnitario = (float)$rep->precio_unitario;
            $ivaPorcentaje = (float)($rep->iva_porcentaje ?? 0);
            $ivaMonto = (float)($rep->iva_monto ?? 0);
            $aplicaIva = (int)($rep->aplica_iva ?? 0);
            $productoId = !empty($rep->producto_id) ? (int)$rep->producto_id : null;
            $proveedorId = !empty($rep->proveedor_id) ? $rep->proveedor_id : null;
            $condicion = ($rep->tipo_item === 'MANO_OBRA') ? 'SERVICIO' : ($rep->condicion_item ?: 'NUEVO');
            $esOferta = !empty($rep->en_oferta_vigente) ? 1 : 0;
            $ofertaPorcentaje = (float)($rep->oferta_porcentaje ?? 0);
            $precioOriginal = $esOferta && $ofertaPorcentaje > 0
                ? round($precioUnitario / (1 - $ofertaPorcentaje / 100), 2)
                : $precioUnitario;

            $subtotalLinea = round($precioUnitario * $cantidad, 2);
            $totalLinea = $subtotalLinea + ($aplicaIva ? $ivaMonto : 0);

            $this->db->query("INSERT INTO table_facturas_detalle 
                              (factura_id, producto_id, proveedor_id, mecanico_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea, en_oferta, oferta_porcentaje, precio_original)
                              VALUES (:fid, :pid, :prov, :mid, :desc, :cant, :pre, :costo, :cond, :aplica_iva, :iva_pct, :iva_monto, :subtotal_linea, :total_linea, :en_oferta, :oferta_pct, :precio_orig)");
            $this->db->bind(':fid', $facturaId);
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':prov', $proveedorId);
            $this->db->bind(':mid', $orden->mecanico_id ?: null);
            $this->db->bind(':desc', mb_strtoupper($rep->descripcion, 'UTF-8'));
            $this->db->bind(':cant', $cantidad);
            $this->db->bind(':pre', $precioUnitario);
            $this->db->bind(':costo', (float)($rep->costo_unitario ?? 0));
            $this->db->bind(':cond', $condicion);
            $this->db->bind(':aplica_iva', $aplicaIva);
            $this->db->bind(':iva_pct', $ivaPorcentaje);
            $this->db->bind(':iva_monto', $ivaMonto);
            $this->db->bind(':subtotal_linea', $subtotalLinea);
            $this->db->bind(':total_linea', $totalLinea);
            $this->db->bind(':en_oferta', $esOferta);
            $this->db->bind(':oferta_pct', $ofertaPorcentaje);
            $this->db->bind(':precio_orig', $precioOriginal);
            $this->db->execute();
        }
        return $facturaId;
    }

    public function quitarBorradorPendienteDeOrden($ordenId) {
        $this->db->query("DELETE FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE'");
        $this->db->bind(':oid', $ordenId);
        return $this->db->execute();
    }
}