<?php
/**
 * Modelo de Órdenes de Servicio
 * 
 * v4.0 (2026-12-15) — Sistema completo de Órdenes de Servicio:
 *   • Repuestos/Items con buscador (tipo facturación)
 *   • Mano de obra separada
 *   • Aprobación de cliente por email con trazabilidad
 *   • Adjuntos/Fotos de piezas dañadas
 *   • Cotizaciones adicionales (reajustes) con fotos de hallazgos
 *   • Totales: repuestos + mano de obra + IVA
 *   • Flag es_ajustable para órdenes fijas o modificables
 */
class ModelOrden {
    private $db;

    public function __construct($db = null) {
        $this->db = $db ?: new Database();
    }

    public function crear($data) {
        $this->db->query("INSERT INTO table_ordenes_servicio 
                          (cliente_id, placa, mecanico_id, kilometraje, nivel_combustible, 
                           diagnostico_entrada, diagnostico_salida, observaciones, estado, 
                           fecha_entrega_estimada, es_ajustable, estado_aprobacion,
                           total_repuestos, total_mano_obra, total_general)
                          VALUES 
                          (:cid, :placa, :mid, :km, :comb, :diag, :diag_salida, :obs, 'RECIBIDO', 
                           :f_entrega, :es_ajustable, :estado_aprobacion,
                           :total_repuestos, :total_mano_obra, :total_general)");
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
        $this->db->bind(':estado_aprobacion', $data['estado_aprobacion'] ?? 'NO_REQUERIDA');
        $this->db->bind(':total_repuestos', $data['total_repuestos'] ?? 0.00);
        $this->db->bind(':total_mano_obra', $data['total_mano_obra'] ?? 0.00);
        $this->db->bind(':total_general', $data['total_general'] ?? 0.00);
        
        if($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function guardarChecklist($ordenId, $items) {
        foreach ($items as $item) {
            $this->db->query("INSERT INTO table_orden_checklist (orden_id, item, estado, observacion) 
                              VALUES (:oid, :item, :estado, :obs)");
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

            $this->db->query("INSERT INTO table_orden_estados_log (orden_id, estado_anterior, estado_nuevo, usuario_id, comentario) 
                              VALUES (:id, :ant, :nue, :uid, :com)");
            $this->db->bind(':id', $id);
            $this->db->bind(':ant', mb_strtoupper($anterior, 'UTF-8'));
            $this->db->bind(':nue', mb_strtoupper($nuevoEstado, 'UTF-8'));
            $this->db->bind(':uid', $_SESSION['user_id']);
            $this->db->bind(':com', mb_strtoupper($comentario, 'UTF-8'));
            $this->db->execute();

            return $this->db->commit();
        } catch (Exception $e) { $this->db->rollBack(); return false; }
    }

    public function obtenerLogsEstado($orden_id) {
        $this->db->query("SELECT l.*, s.nombre as usuario_nombre 
                          FROM table_orden_estados_log l
                          LEFT JOIN table_usuarios u ON l.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          WHERE l.orden_id = :id 
                          ORDER BY l.fecha ASC");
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
                          INNER JOIN table_clientes c ON v.cliente_id = c.id
                          LEFT JOIN table_staff s ON os.mecanico_id = s.id
                          WHERE os.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function obtenerHistorialExtendido($tipo, $valor) {
        $sql = "SELECT os.*, v.marca, v.modelo, s.nombre as mecanico_nombre, c.nombre as cliente_nombre
                FROM table_ordenes_servicio os
                INNER JOIN table_vehiculos v ON os.placa = v.placa
                INNER JOIN table_clientes c ON v.cliente_id = c.id
                LEFT JOIN table_staff s ON os.mecanico_id = s.id ";
        
        if (strtoupper($tipo) === 'MECANICO') {
            $sql .= "WHERE os.mecanico_id = :val ";
        } elseif (strtoupper($tipo) === 'CLIENTE') {
            $sql .= "WHERE os.cliente_id = :val ";
        } else {
            $sql .= "WHERE os.placa = :val ";
        }
        
        $sql .= "ORDER BY os.fecha_ingreso DESC";
        $this->db->query($sql);
        $this->db->bind(':val', $valor);
        return $this->db->resultSet();
    }

    public function obtenerOrdenesCerradas($limit = 10, $offset = 0, $search = null) {
        $sql = "SELECT os.*, v.marca, v.modelo, s.nombre as mecanico_nombre, c.nombre as cliente_nombre
                FROM table_ordenes_servicio os
                INNER JOIN table_vehiculos v ON os.placa = v.placa
                INNER JOIN table_clientes c ON os.cliente_id = c.id
                LEFT JOIN table_staff s ON os.mecanico_id = s.id
                WHERE os.estado = 'ENTREGADO'";
        
        $params = [];
        if ($search) {
            $sql .= " AND (os.id LIKE :search_id 
                        OR os.placa LIKE :search_placa 
                        OR c.nombre LIKE :search_cli 
                        OR s.nombre LIKE :search_mec)";
            $like = "%$search%";
            $params[':search_id']    = $like;
            $params[':search_placa'] = $like;
            $params[':search_cli']   = $like;
            $params[':search_mec']   = $like;
        }

        $sql .= " ORDER BY os.fecha_entrega_real DESC LIMIT :limit OFFSET :offset";
        $params[':limit']  = (int)$limit;
        $params[':offset'] = (int)$offset;
        
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        
        return $this->db->resultSet();
    }

    public function contarCerradas($search = null) {
        $sql = "SELECT COUNT(*) as total FROM table_ordenes_servicio os
                INNER JOIN table_clientes c ON os.cliente_id = c.id
                LEFT JOIN table_staff s ON os.mecanico_id = s.id
                WHERE os.estado = 'ENTREGADO'";
        
        $params = [];
        if ($search) {
            $sql .= " AND (os.id LIKE :search_id 
                        OR os.placa LIKE :search_placa 
                        OR c.nombre LIKE :search_cli 
                        OR s.nombre LIKE :search_mec)";
            $like = "%$search%";
            $params[':search_id']    = $like;
            $params[':search_placa'] = $like;
            $params[':search_cli']   = $like;
            $params[':search_mec']   = $like;
        }
        
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return (int)$this->db->single()->total;
    }

    /**
     * Obtener vehículos únicos con sus órdenes cerradas (ENTREGADO) y facturas directas completadas
     * Agrupa por placa para mostrar historial consolidado por vehículo
     */
    public function obtenerVehiculosConCerradas($limit = 20, $offset = 0, $search = null) {
        // Subconsulta para órdenes de servicio entregadas
        $sql = "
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
                COUNT(DISTINCT os.id) AS total_ordenes,
                MAX(os.fecha_entrega_real) AS ultima_entrega,
                COALESCE(SUM(CASE WHEN f.status IN ('COMPLETADO', 'CREDITO') THEN f.total ELSE 0 END), 0) AS total_facturado,
                COALESCE(SUM(CASE WHEN f.status IN ('CREDITO', 'PENDIENTE') THEN f.saldo_pendiente ELSE 0 END), 0) AS saldo_pendiente,
                (SELECT os2.kilometraje FROM table_ordenes_servicio os2 
                 WHERE os2.placa = v.placa AND os2.estado = 'ENTREGADO' 
                 AND os2.kilometraje IS NOT NULL AND os2.kilometraje != '' 
                 ORDER BY os2.fecha_entrega_real DESC LIMIT 1) AS ultimo_km
            FROM table_vehiculos v
            INNER JOIN table_clientes c ON v.cliente_id = c.id
            LEFT JOIN table_ordenes_servicio os ON os.placa = v.placa AND os.estado = 'ENTREGADO'
            LEFT JOIN table_facturas f ON f.placa = v.placa AND f.status != 'ANULADO'
            WHERE 1=1
        ";

        $params = [];
        if ($search) {
            $sql .= " AND (v.placa LIKE :search_placa 
                          OR v.marca LIKE :search_marca 
                          OR v.modelo LIKE :search_modelo 
                          OR c.nombre LIKE :search_cli 
                          OR c.id LIKE :search_cedula)";
            $like = "%{$search}%";
            $params[':search_placa']  = $like;
            $params[':search_marca']  = $like;
            $params[':search_modelo'] = $like;
            $params[':search_cli']    = $like;
            $params[':search_cedula'] = $like;
        }

        $sql .= "
            GROUP BY v.placa, v.marca, v.modelo, v.anio, v.color, v.cliente_id, c.nombre, c.telefono, c.email
            HAVING total_ordenes > 0
            ORDER BY ultima_entrega DESC
            LIMIT :limit OFFSET :offset
        ";

        $params[':limit']  = (int)$limit;
        $params[':offset'] = (int)$offset;

        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);

        return $this->db->resultSet() ?: [];
    }

    /**
     * Contar total de vehículos que tienen órdenes cerradas
     */
    public function contarVehiculosConCerradas($search = null) {
        $sql = "
            SELECT COUNT(*) as total FROM (
                SELECT v.placa
                FROM table_vehiculos v
                INNER JOIN table_clientes c ON v.cliente_id = c.id
                LEFT JOIN table_ordenes_servicio os ON os.placa = v.placa AND os.estado = 'ENTREGADO'
                WHERE 1=1
        ";

        $params = [];
        if ($search) {
            $sql .= " AND (v.placa LIKE :search_placa 
                          OR v.marca LIKE :search_marca 
                          OR v.modelo LIKE :search_modelo 
                          OR c.nombre LIKE :search_cli 
                          OR c.id LIKE :search_cedula)";
            $like = "%{$search}%";
            $params[':search_placa']  = $like;
            $params[':search_marca']  = $like;
            $params[':search_modelo'] = $like;
            $params[':search_cli']    = $like;
            $params[':search_cedula'] = $like;
        }

        $sql .= "
                GROUP BY v.placa
                HAVING COUNT(os.id) > 0
            ) as subq
        ";

        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return (int)$this->db->single()->total;
    }

    public function obtenerUltimoKilometrajePorPlaca($placa) {
        $this->db->query("SELECT kilometraje FROM table_ordenes_servicio WHERE placa = :placa ORDER BY fecha_ingreso DESC LIMIT 1");
        $this->db->bind(':placa', mb_strtoupper($placa, 'UTF-8'));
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

            $this->db->query("INSERT INTO table_orden_servicios (orden_id, descripcion, estado, orden_visual) 
                              VALUES (:oid, :desc, :estado, :orden)");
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

        $this->db->query("INSERT INTO table_orden_servicios (orden_id, descripcion, estado, orden_visual) 
                          VALUES (:oid, :desc, :estado, :orden)");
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
        if (!in_array($estado, $estadosValidos)) {
            return false;
        }

        $this->db->query("UPDATE table_orden_servicios SET estado = :estado WHERE id = :id");
        $this->db->bind(':estado', $estado);
        $this->db->bind(':id', $servicioId);
        return $this->db->execute();
    }

    public function completarServiciosPendientes($ordenId) {
        $this->db->query("UPDATE table_orden_servicios 
                          SET estado = 'COMPLETADO' 
                          WHERE orden_id = :oid AND estado IN ('PENDIENTE', 'EN_PROCESO')");
        $this->db->bind(':oid', $ordenId);
        return $this->db->execute();
    }

    public function eliminarServicio($servicioId) {
        $this->db->query("DELETE FROM table_orden_servicios WHERE id = :id");
        $this->db->bind(':id', $servicioId);
        return $this->db->execute();
    }

    public function obtenerItemsOrden($ordenId) {
        $this->db->query("SELECT fd.* FROM table_facturas_detalle fd
                          INNER JOIN table_facturas f ON fd.factura_id = f.id
                          WHERE f.orden_id = :oid AND f.status = 'PENDIENTE'
                          ORDER BY fd.id ASC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    public function tieneFacturaProcesada($ordenId) {
        $this->db->query("SELECT COUNT(*) as total 
                          FROM table_facturas 
                          WHERE orden_id = :oid 
                            AND status IN ('COMPLETADO', 'CREDITO')");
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

            if (!$orden) {
                throw new Exception("La orden #{$ordenId} no existe.");
            }

            if ($orden->estado === 'ENTREGADO') {
                throw new Exception("No se puede eliminar una orden ENTREGADA. Use el historial de órdenes cerradas.");
            }

            if ($this->tieneFacturaProcesada($ordenId)) {
                throw new Exception("No se puede eliminar: la orden ya tiene una factura emitida (COMPLETADO o CREDITO).");
            }

            $this->db->query("SELECT id, presupuesto_activo_id 
                              FROM table_facturas 
                              WHERE orden_id = :oid AND status = 'PENDIENTE' 
                              LIMIT 1");
            $this->db->bind(':oid', $ordenId);
            $borrador = $this->db->single();

            if ($borrador && !empty($borrador->presupuesto_activo_id)) {
                try {
                    $pid = (int)$borrador->presupuesto_activo_id;

                    $this->db->query("SELECT COUNT(*) as total FROM table_presupuestos WHERE id = :pid");
                    $this->db->bind(':pid', $pid);
                    if ((int)$this->db->single()->total > 0) {
                        $this->db->query("UPDATE table_presupuestos_reservas 
                                          SET estado = 'LIBERADA',
                                              cantidad_liberada = cantidad_reservada,
                                              fecha_liberacion = NOW(),
                                              usuario_liberacion_id = :uid
                                          WHERE presupuesto_id = :pid AND estado = 'RESERVADA'");
                        $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
                        $this->db->bind(':pid', $pid);
                        $this->db->execute();

                        $this->db->query("UPDATE table_presupuestos 
                                          SET estado = 'BORRADOR' 
                                          WHERE id = :pid 
                                            AND estado IN ('ANEXADO', 'EN_PROCESO', 'ACTIVO', 'ACEPTADO')");
                        $this->db->bind(':pid', $pid);
                        $this->db->execute();
                    }
                } catch (Throwable $e) {
                    error_log("eliminarOrdenCompleta: error liberando presupuesto: " . $e->getMessage());
                }
            }

            if ($borrador) {
                $this->db->query("DELETE FROM table_facturas WHERE id = :fid");
                $this->db->bind(':fid', (int)$borrador->id);
                $this->db->execute();
            }

            $this->db->query("DELETE FROM table_ordenes_servicio WHERE id = :id");
            $this->db->bind(':id', $ordenId);
            $this->db->execute();

            $this->db->commit();

            $desc = "Orden #{$ordenId} eliminada (estado previo: {$orden->estado}). Motivo: " . ($motivo ?: 'NO ESPECIFICADO');
            logAction('TALLER', 'DELETE_OS', $desc);

            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("eliminarOrdenCompleta falló: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Actualiza campos editables de la orden de servicio.
     * 
     * v2.4 (2026-10-13):
     *   • `fecha_entrega_estimada` debe ser ESTRICTAMENTE MAYOR a la fecha/hora
     *     actual (no solo a fecha_ingreso). Se normaliza a `Y-m-d H:i:s`.
     *   • Se devuelven los valores efectivamente persistidos para que el
     *     controlador pueda exponerlos al frontend.
     * 
     * @param int   $ordenId
     * @param array $datos  Campos a actualizar: mecanico_id, fecha_entrega_estimada,
     *                      observaciones, diagnostico_salida
     * @return array Datos persistidos: ['mecanico_id' => ..., 'fecha_entrega_estimada' => ...]
     */
    public function actualizarOrden($ordenId, $datos) {
        $ordenId = (int)$ordenId;

        $this->db->query("SELECT id, estado, fecha_ingreso, fecha_entrega_estimada FROM table_ordenes_servicio WHERE id = :id");
        $this->db->bind(':id', $ordenId);
        $orden = $this->db->single();

        if (!$orden) {
            throw new Exception("La orden #{$ordenId} no existe.");
        }

        if (in_array($orden->estado, ['ENTREGADO', 'CANCELADO'], true)) {
            throw new Exception("No se puede editar una orden en estado {$orden->estado}.");
        }

        $sets = [];
        $binds = [':id' => $ordenId];
        $resultado = [
            'mecanico_id' => $orden->mecanico_id ?? null,
            'fecha_entrega_estimada' => $orden->fecha_entrega_estimada,
        ];

        // ─── mecanico_id ───
        if (array_key_exists('mecanico_id', $datos)) {
            $mid = !empty($datos['mecanico_id']) ? $datos['mecanico_id'] : null;
            $sets[] = "mecanico_id = :mid";
            $binds[':mid'] = $mid;
            $resultado['mecanico_id'] = $mid;
        }

        // ─── fecha_entrega_estimada (v2.4: > ahora, formato Y-m-d H:i:s) ───
        if (array_key_exists('fecha_entrega_estimada', $datos)) {
            $fecha = trim((string)$datos['fecha_entrega_estimada']);

            if ($fecha === '') {
                $binds[':fed'] = null;
                $sets[] = "fecha_entrega_estimada = :fed";
                $resultado['fecha_entrega_estimada'] = null;
            } else {
                // Normalizar: aceptar 'Y-m-d\TH:i' o 'Y-m-d H:i:s'
                $fecha = str_replace('T', ' ', $fecha);
                // Si viene 'YYYY-MM-DD HH:MM' (sin segundos), agregar ':00'
                if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $fecha)) {
                    $fecha .= ':00';
                }

                $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $fecha);
                if (!$dt) {
                    throw new Exception("Formato de fecha inválido. Use Y-m-d H:i:s.");
                }

                // Validación: fecha > AHORA (no solo > fecha_ingreso)
                $ahora = new \DateTime();
                if ($dt <= $ahora) {
                    throw new Exception("La fecha de entrega debe ser mayor a la fecha y hora actual.");
                }

                // Validación adicional: fecha > fecha_ingreso
                if ($dt->format('Y-m-d H:i:s') < $orden->fecha_ingreso) {
                    throw new Exception("La fecha de entrega no puede ser anterior a la fecha de ingreso.");
                }

                $fechaNormalizada = $dt->format('Y-m-d H:i:s');
                $binds[':fed'] = $fechaNormalizada;
                $sets[] = "fecha_entrega_estimada = :fed";
                $resultado['fecha_entrega_estimada'] = $fechaNormalizada;
            }
        }

        // ─── observaciones ───
        if (array_key_exists('observaciones', $datos)) {
            $obs = mb_strtoupper(trim((string)$datos['observaciones']), 'UTF-8');
            $sets[] = "observaciones = :obs";
            $binds[':obs'] = $obs;
        }

        // ─── diagnostico_salida ───
        if (array_key_exists('diagnostico_salida', $datos)) {
            $ds = mb_strtoupper(trim((string)$datos['diagnostico_salida']), 'UTF-8');
            $sets[] = "diagnostico_salida = :ds";
            $binds[':ds'] = $ds;
        }

        if (empty($sets)) {
            return $resultado;
        }

        $sql = "UPDATE table_ordenes_servicio SET " . implode(', ', $sets) . " WHERE id = :id";
        $this->db->query($sql);
        foreach ($binds as $key => $val) {
            $this->db->bind($key, $val);
        }

        $this->db->execute();
        return $resultado;
    }

    // =========================================================================
    // MÉTODOS NUEVOS v4.0: REPUESTOS/ITEMS DE LA ORDEN
    // =========================================================================

    /**
     * Guarda los repuestos/items de la orden (repuestos + mano de obra)
     * @param int $ordenId
     * @param array $items Array de items con: producto_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, tipo_item (REPUESTO|MANO_OBRA), proveedor_id, notas
     * @param bool $reemplazar Si true, elimina items previos
     * @return bool
     */
    public function guardarRepuestos($ordenId, $items, $reemplazar = true) {
        if ($reemplazar) {
            $this->db->query("DELETE FROM table_orden_repuestos WHERE orden_id = :oid");
            $this->db->bind(':oid', $ordenId);
            $this->db->execute();
        }

        $totalRepuestos = 0.00;
        $totalManoObra = 0.00;

        foreach ($items as $index => $item) {
            $descripcion = trim($item['descripcion'] ?? '');
            if (empty($descripcion)) continue;

            $cantidad = (int)($item['cantidad'] ?? 1);
            $precioUnitario = (float)($item['precio_unitario'] ?? 0);
            $costoUnitario = (float)($item['costo_unitario'] ?? 0);
            $condicionItem = $item['condicion_item'] ?? 'NUEVO';
            $tipoItem = $item['tipo_item'] ?? 'REPUESTO';
            $proveedorId = !empty($item['proveedor_id']) ? $item['proveedor_id'] : null;
            $productoId = !empty($item['producto_id']) ? (int)$item['producto_id'] : null;
            $ivaPorcentaje = (float)($item['iva_porcentaje'] ?? 0);
            $notas = $item['notas'] ?? null;
            $ordenVisual = $item['orden_visual'] ?? ($index + 1);

            $subtotal = $precioUnitario * $cantidad;
            $ivaMonto = $subtotal * ($ivaPorcentaje / 100);
            $total = $subtotal + $ivaMonto;

            if ($tipoItem === 'REPUESTO') {
                $totalRepuestos += $total;
            } else {
                $totalManoObra += $total;
            }

            $this->db->query("INSERT INTO table_orden_repuestos 
                              (orden_id, producto_id, proveedor_id, descripcion, cantidad, 
                               precio_unitario, costo_unitario, condicion_item, tipo_item,
                               subtotal, iva_porcentaje, iva_monto, total, orden_visual, notas)
                              VALUES 
                              (:oid, :pid, :prov, :desc, :cant, :precio, :costo, :cond, :tipo,
                               :subtotal, :iva_pct, :iva_monto, :total, :orden, :notas)");
            $this->db->bind(':oid', $ordenId);
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':prov', $proveedorId);
            $this->db->bind(':desc', mb_strtoupper($descripcion, 'UTF-8'));
            $this->db->bind(':cant', $cantidad);
            $this->db->bind(':precio', $precioUnitario);
            $this->db->bind(':costo', $costoUnitario);
            $this->db->bind(':cond', mb_strtoupper($condicionItem, 'UTF-8'));
            $this->db->bind(':tipo', mb_strtoupper($tipoItem, 'UTF-8'));
            $this->db->bind(':subtotal', $subtotal);
            $this->db->bind(':iva_pct', $ivaPorcentaje);
            $this->db->bind(':iva_monto', $ivaMonto);
            $this->db->bind(':total', $total);
            $this->db->bind(':orden', $ordenVisual);
            $this->db->bind(':notas', $notas ? mb_strtoupper($notas, 'UTF-8') : null);
            $this->db->execute();
        }

        // Actualizar totales en la orden
        $totalGeneral = $totalRepuestos + $totalManoObra;
        $this->db->query("UPDATE table_ordenes_servicio 
                          SET total_repuestos = :tr, total_mano_obra = :tmo, total_general = :tg
                          WHERE id = :oid");
        $this->db->bind(':tr', $totalRepuestos);
        $this->db->bind(':tmo', $totalManoObra);
        $this->db->bind(':tg', $totalGeneral);
        $this->db->bind(':oid', $ordenId);
        $this->db->execute();

        return true;
    }

    /**
     * Obtiene los repuestos/items de una orden
     * @param int $ordenId
     * @return array
     */
    public function obtenerRepuestos($ordenId) {
        $this->db->query("SELECT orep.*, i.nombre as producto_nombre, i.codigo as producto_codigo, 
                                 i.marca as producto_marca, p.nombre as proveedor_nombre
                          FROM table_orden_repuestos orep
                          LEFT JOIN table_inventario i ON orep.producto_id = i.id
                          LEFT JOIN table_proveedores p ON orep.proveedor_id = p.id
                          WHERE orep.orden_id = :oid
                          ORDER BY orep.tipo_item DESC, orep.orden_visual ASC, orep.id ASC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    /**
     * Obtiene totales calculados de una orden
     * @param int $ordenId
     * @return object|null
     */
    public function obtenerTotales($ordenId) {
        $this->db->query("SELECT 
                            SUM(CASE WHEN tipo_item = 'REPUESTO' THEN total ELSE 0 END) as total_repuestos,
                            SUM(CASE WHEN tipo_item = 'MANO_OBRA' THEN total ELSE 0 END) as total_mano_obra,
                            SUM(total) as total_general,
                            SUM(iva_monto) as total_iva
                          FROM table_orden_repuestos 
                          WHERE orden_id = :oid");
        $this->db->bind(':oid', $ordenId);
        return $this->db->single();
    }

    /**
     * Elimina un repuesto/item específico
     * @param int $itemId
     * @return bool
     */
    public function eliminarRepuesto($itemId) {
        $this->db->query("SELECT orden_id FROM table_orden_repuestos WHERE id = :id");
        $this->db->bind(':id', $itemId);
        $item = $this->db->single();
        
        if (!$item) return false;

        $this->db->query("DELETE FROM table_orden_repuestos WHERE id = :id");
        $this->db->bind(':id', $itemId);
        $result = $this->db->execute();

        if ($result) {
            $this->recalcularTotalesOrden($item->orden_id);
        }
        return $result;
    }

    /**
     * Recalcula totales de la orden basado en sus items
     * @param int $ordenId
     * @return void
     */
    private function recalcularTotalesOrden($ordenId) {
        $totales = $this->obtenerTotales($ordenId);
        $this->db->query("UPDATE table_ordenes_servicio 
                          SET total_repuestos = :tr, total_mano_obra = :tmo, total_general = :tg
                          WHERE id = :oid");
        $this->db->bind(':tr', $totales->total_repuestos ?? 0);
        $this->db->bind(':tmo', $totales->total_mano_obra ?? 0);
        $this->db->bind(':tg', $totales->total_general ?? 0);
        $this->db->bind(':oid', $ordenId);
        $this->db->execute();
    }

    // =========================================================================
    // MÉTODOS NUEVOS v4.0: ADJUNTOS/FOTOS
    // =========================================================================

    /**
     * Sube un adjunto/foto a la orden
     * @param int $ordenId
     * @param array $data: tipo, nombre_archivo, ruta_archivo, mime_type, tamano_bytes, descripcion, subido_por_tipo, subido_por_id
     * @return int|false ID del adjunto insertado
     */
    public function subirAdjunto($ordenId, $data) {
        $this->db->query("INSERT INTO table_orden_adjuntos 
                          (orden_id, tipo, nombre_archivo, ruta_archivo, mime_type, tamano_bytes, 
                           descripcion, subido_por_tipo, subido_por_id)
                          VALUES 
                          (:oid, :tipo, :nombre, :ruta, :mime, :tamano, :desc, :subido_tipo, :subido_id)");
        $this->db->bind(':oid', $ordenId);
        $this->db->bind(':tipo', $data['tipo']);
        $this->db->bind(':nombre', $data['nombre_archivo']);
        $this->db->bind(':ruta', $data['ruta_archivo']);
        $this->db->bind(':mime', $data['mime_type'] ?? null);
        $this->db->bind(':tamano', $data['tamano_bytes'] ?? null);
        $this->db->bind(':desc', $data['descripcion'] ? mb_strtoupper($data['descripcion'], 'UTF-8') : null);
        $this->db->bind(':subido_tipo', $data['subido_por_tipo'] ?? 'MECANICO');
        $this->db->bind(':subido_id', $data['subido_por_id'] ?? null);
        
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Obtiene adjuntos de una orden
     * @param int $ordenId
     * @param string|null $tipo Filtrar por tipo
     * @return array
     */
    public function obtenerAdjuntos($ordenId, $tipo = null) {
        $sql = "SELECT * FROM table_orden_adjuntos WHERE orden_id = :oid";
        $params = [':oid' => $ordenId];
        
        if ($tipo) {
            $sql .= " AND tipo = :tipo";
            $params[':tipo'] = $tipo;
        }
        
        $sql .= " ORDER BY fecha_subida DESC";
        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);
        return $this->db->resultSet();
    }

    /**
     * Elimina un adjunto
     * @param int $adjuntoId
     * @return bool
     */
    public function eliminarAdjunto($adjuntoId) {
        $this->db->query("SELECT ruta_archivo FROM table_orden_adjuntos WHERE id = :id");
        $this->db->bind(':id', $adjuntoId);
        $adjunto = $this->db->single();
        
        if ($adjunto && file_exists($adjunto->ruta_archivo)) {
            @unlink($adjunto->ruta_archivo);
        }

        $this->db->query("DELETE FROM table_orden_adjuntos WHERE id = :id");
        $this->db->bind(':id', $adjuntoId);
        return $this->db->execute();
    }

    // =========================================================================
    // MÉTODOS NUEVOS v4.0: APROBACIÓN DE CLIENTE
    // =========================================================================

    /**
     * Actualiza estado de aprobación de la orden
     * @param int $ordenId
     * @param string $estado PENDIENTE|ENVIADA|APROBADA|RECHAZADA|MODIFICADA
     * @param array $data Datos adicionales: aprobado_por_cliente, comentario_aprobacion
     * @return bool
     */
    public function actualizarEstadoAprobacion($ordenId, $estado, $data = []) {
        $sets = ["estado_aprobacion = :estado"];
        $binds = [':oid' => $ordenId, ':estado' => mb_strtoupper($estado, 'UTF-8')];

        if (isset($data['aprobado_por_cliente'])) {
            $sets[] = "aprobado_por_cliente = :aprobado";
            $binds[':aprobado'] = (int)$data['aprobado_por_cliente'];
        }
        if (isset($data['comentario_aprobacion'])) {
            $sets[] = "comentario_aprobacion = :comentario";
            $binds[':comentario'] = mb_strtoupper($data['comentario_aprobacion'], 'UTF-8');
        }
        if (isset($data['fecha_aprobacion_cliente'])) {
            $sets[] = "fecha_aprobacion_cliente = :fecha_aprobacion";
            $binds[':fecha_aprobacion'] = $data['fecha_aprobacion_cliente'];
        }

        $sql = "UPDATE table_ordenes_servicio SET " . implode(', ', $sets) . " WHERE id = :oid";
        $this->db->query($sql);
        foreach ($binds as $k => $v) $this->db->bind($k, $v);
        return $this->db->execute();
    }

    /**
     * Registra evento en log de aprobaciones (trazabilidad)
     * @param int $ordenId
     * @param string $tipoEvento
     * @param string $estadoAnterior
     * @param string $estadoNuevo
     * @param string $usuarioTipo CLIENTE|MECANICO|SISTEMA
     * @param int|null $usuarioId
     * @param string|null $detalle
     * @param array|null $montos
     * @return bool
     */
    public function registrarLogAprobacion($ordenId, $tipoEvento, $estadoAnterior, $estadoNuevo, $usuarioTipo, $usuarioId = null, $detalle = null, $montos = null) {
        $this->db->query("INSERT INTO table_orden_aprobaciones_log 
                          (orden_id, tipo_evento, estado_anterior, estado_nuevo, 
                           usuario_tipo, usuario_id, detalle, montos_json, ip_address, user_agent)
                          VALUES 
                          (:oid, :tipo, :ant, :nue, :utipo, :uid, :det, :montos, :ip, :ua)");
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

    /**
     * Obtiene historial de aprobaciones de una orden
     * @param int $ordenId
     * @return array
     */
    public function obtenerLogAprobaciones($ordenId) {
        $this->db->query("SELECT l.*, 
                                 u.username as usuario_username,
                                 s.nombre as usuario_staff_nombre,
                                 c.nombre as cliente_nombre
                          FROM table_orden_aprobaciones_log l
                          LEFT JOIN table_usuarios u ON l.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          LEFT JOIN table_clientes c ON l.usuario_id = c.id AND l.usuario_tipo = 'CLIENTE'
                          WHERE l.orden_id = :oid
                          ORDER BY l.fecha ASC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    // =========================================================================
    // MÉTODOS NUEVOS v4.0: COTIZACIONES ADICIONALES (REAJUSTES)
    // =========================================================================

    /**
     * Crea una cotización adicional (reajuste)
     * @param array $data
     * @return int|false ID de la cotización creada
     */
    public function crearCotizacionAdicional($data) {
        // Generar número de cotización: OS-{orden_id}-CA-{secuencial}
        $this->db->query("SELECT COUNT(*) as total FROM table_orden_cotizaciones_adicionales WHERE orden_id = :oid");
        $this->db->bind(':oid', $data['orden_id']);
        $count = (int)$this->db->single()->total;
        $secuencial = $count + 1;
        $numeroCotizacion = "OS-{$data['orden_id']}-CA-" . str_pad($secuencial, 3, '0', STR_PAD_LEFT);

        // Calcular total acumulado (orden + cotizaciones anteriores aprobadas + esta)
        $this->db->query("SELECT total_general FROM table_ordenes_servicio WHERE id = :oid");
        $this->db->bind(':oid', $data['orden_id']);
        $orden = $this->db->single();
        $totalOrden = $orden->total_general ?? 0;

        $this->db->query("SELECT SUM(total_adicional) as suma FROM table_orden_cotizaciones_adicionales 
                          WHERE orden_id = :oid AND estado = 'APROBADA'");
        $this->db->bind(':oid', $data['orden_id']);
        $aprobadas = $this->db->single();
        $totalAprobadas = $aprobadas->suma ?? 0;

        $totalAcumulado = $totalOrden + $totalAprobadas + ($data['total_adicional'] ?? 0);

        $this->db->query("INSERT INTO table_orden_cotizaciones_adicionales 
                          (orden_id, numero_cotizacion, motivo, descripcion_trabajos_nuevos,
                           total_repuestos_nuevos, total_mano_obra_nueva, total_adicional, total_acumulado,
                           estado, usuario_creador_id)
                          VALUES 
                          (:oid, :num, :motivo, :desc, :trn, :tmo, :ta, :tac, :estado, :uid)");
        $this->db->bind(':oid', $data['orden_id']);
        $this->db->bind(':num', $numeroCotizacion);
        $this->db->bind(':motivo', mb_strtoupper($data['motivo'], 'UTF-8'));
        $this->db->bind(':desc', mb_strtoupper($data['descripcion_trabajos_nuevos'], 'UTF-8'));
        $this->db->bind(':trn', $data['total_repuestos_nuevos'] ?? 0);
        $this->db->bind(':tmo', $data['total_mano_obra_nueva'] ?? 0);
        $this->db->bind(':ta', $data['total_adicional'] ?? 0);
        $this->db->bind(':tac', $totalAcumulado);
        $this->db->bind(':estado', $data['estado'] ?? 'BORRADOR');
        $this->db->bind(':uid', $data['usuario_creador_id']);

        if ($this->db->execute()) {
            $cotizacionId = $this->db->lastInsertId();
            
            // Actualizar orden con cotización activa
            $this->db->query("UPDATE table_ordenes_servicio 
                              SET cotizacion_adicional_activa_id = :caid, 
                                  ultima_cotizacion_enviada = NOW(),
                                  estado_aprobacion = 'MODIFICADA'
                              WHERE id = :oid");
            $this->db->bind(':caid', $cotizacionId);
            $this->db->bind(':oid', $data['orden_id']);
            $this->db->execute();

            return $cotizacionId;
        }
        return false;
    }

    /**
     * Guarda items de una cotización adicional
     * @param int $cotizacionId
     * @param array $items
     * @return bool
     */
    public function guardarCotizacionAdicionalItems($cotizacionId, $items) {
        foreach ($items as $index => $item) {
            $descripcion = trim($item['descripcion'] ?? '');
            if (empty($descripcion)) continue;

            $cantidad = (int)($item['cantidad'] ?? 1);
            $precioUnitario = (float)($item['precio_unitario'] ?? 0);
            $costoUnitario = (float)($item['costo_unitario'] ?? 0);
            $condicionItem = $item['condicion_item'] ?? 'NUEVO';
            $tipoItem = $item['tipo_item'] ?? 'REPUESTO';
            $proveedorId = !empty($item['proveedor_id']) ? $item['proveedor_id'] : null;
            $productoId = !empty($item['producto_id']) ? (int)$item['producto_id'] : null;
            $ivaPorcentaje = (float)($item['iva_porcentaje'] ?? 0);
            $notas = $item['notas'] ?? null;
            $ordenVisual = $item['orden_visual'] ?? ($index + 1);
            $esNuevoHallazgo = isset($item['es_nuevo_hallazgo']) ? (int)$item['es_nuevo_hallazgo'] : 1;

            $subtotal = $precioUnitario * $cantidad;
            $ivaMonto = $subtotal * ($ivaPorcentaje / 100);
            $total = $subtotal + $ivaMonto;

            $this->db->query("INSERT INTO table_orden_cotizaciones_adicionales_detalle 
                              (cotizacion_adicional_id, producto_id, proveedor_id, descripcion, cantidad,
                               precio_unitario, costo_unitario, condicion_item, tipo_item,
                               subtotal, iva_porcentaje, iva_monto, total, orden_visual, notas, es_nuevo_hallazgo)
                              VALUES 
                              (:caid, :pid, :prov, :desc, :cant, :precio, :costo, :cond, :tipo,
                               :subtotal, :iva_pct, :iva_monto, :total, :orden, :notas, :es_nuevo)");
            $this->db->bind(':caid', $cotizacionId);
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':prov', $proveedorId);
            $this->db->bind(':desc', mb_strtoupper($descripcion, 'UTF-8'));
            $this->db->bind(':cant', $cantidad);
            $this->db->bind(':precio', $precioUnitario);
            $this->db->bind(':costo', $costoUnitario);
            $this->db->bind(':cond', mb_strtoupper($condicionItem, 'UTF-8'));
            $this->db->bind(':tipo', mb_strtoupper($tipoItem, 'UTF-8'));
            $this->db->bind(':subtotal', $subtotal);
            $this->db->bind(':iva_pct', $ivaPorcentaje);
            $this->db->bind(':iva_monto', $ivaMonto);
            $this->db->bind(':total', $total);
            $this->db->bind(':orden', $ordenVisual);
            $this->db->bind(':notas', $notas ? mb_strtoupper($notas, 'UTF-8') : null);
            $this->db->bind(':es_nuevo', $esNuevoHallazgo);
            $this->db->execute();
        }
        return true;
    }

    /**
     * Obtiene una cotización adicional con sus items
     * @param int $cotizacionId
     * @return object|null
     */
    public function obtenerCotizacionAdicional($cotizacionId) {
        $this->db->query("SELECT ca.*, os.placa, os.cliente_id, c.nombre as cliente_nombre, c.email as cliente_email,
                                 u.username as creador_username, s.nombre as creador_nombre
                          FROM table_orden_cotizaciones_adicionales ca
                          INNER JOIN table_ordenes_servicio os ON ca.orden_id = os.id
                          INNER JOIN table_clientes c ON os.cliente_id = c.id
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

    /**
     * Obtiene items de una cotización adicional
     * @param int $cotizacionId
     * @return array
     */
    public function obtenerCotizacionAdicionalItems($cotizacionId) {
        $this->db->query("SELECT cad.*, i.nombre as producto_nombre, i.codigo as producto_codigo,
                                 i.marca as producto_marca, p.nombre as proveedor_nombre
                          FROM table_orden_cotizaciones_adicionales_detalle cad
                          LEFT JOIN table_inventario i ON cad.producto_id = i.id
                          LEFT JOIN table_proveedores p ON cad.proveedor_id = p.id
                          WHERE cad.cotizacion_adicional_id = :caid
                          ORDER BY cad.tipo_item DESC, cad.orden_visual ASC, cad.id ASC");
        $this->db->bind(':caid', $cotizacionId);
        return $this->db->resultSet();
    }

    /**
     * Obtiene adjuntos de una cotización adicional
     * @param int $cotizacionId
     * @return array
     */
    public function obtenerCotizacionAdicionalAdjuntos($cotizacionId) {
        $this->db->query("SELECT * FROM table_orden_cotizaciones_adjuntos 
                          WHERE cotizacion_adicional_id = :caid ORDER BY fecha_subida DESC");
        $this->db->bind(':caid', $cotizacionId);
        return $this->db->resultSet();
    }

    /**
     * Obtiene cotizaciones adicionales de una orden
     * @param int $ordenId
     * @return array
     */
    public function obtenerCotizacionesAdicionales($ordenId) {
        $this->db->query("SELECT * FROM table_orden_cotizaciones_adicionales 
                          WHERE orden_id = :oid ORDER BY fecha_creacion DESC");
        $this->db->bind(':oid', $ordenId);
        return $this->db->resultSet();
    }

    /**
     * Actualiza estado de cotización adicional (aprobación/rechazo cliente)
     * @param int $cotizacionId
     * @param string $estado APROBADA|RECHAZADA|EXPIRADA
     * @param array $data: aprobado_por_cliente, comentario_cliente, usuario_aprobador_id
     * @return bool
     */
    public function actualizarEstadoCotizacionAdicional($cotizacionId, $estado, $data = []) {
        $sets = ["estado = :estado"];
        $binds = [':caid' => $cotizacionId, ':estado' => mb_strtoupper($estado, 'UTF-8')];

        if (isset($data['aprobado_por_cliente'])) {
            $sets[] = "aprobado_por_cliente = :aprobado";
            $binds[':aprobado'] = (int)$data['aprobado_por_cliente'];
            $sets[] = "fecha_respuesta_cliente = NOW()";
        }
        if (isset($data['comentario_cliente'])) {
            $sets[] = "comentario_cliente = :comentario";
            $binds[':comentario'] = mb_strtoupper($data['comentario_cliente'], 'UTF-8');
        }
        if (isset($data['usuario_aprobador_id'])) {
            $sets[] = "usuario_aprobador_id = :uap";
            $sets[] = "fecha_aprobacion_sistema = NOW()";
            $binds[':uap'] = $data['usuario_aprobador_id'];
        }
        if (isset($data['fecha_envio_cliente'])) {
            $sets[] = "fecha_envio_cliente = :fenv";
            $binds[':fenv'] = $data['fecha_envio_cliente'];
        }

        $sql = "UPDATE table_orden_cotizaciones_adicionales SET " . implode(', ', $sets) . " WHERE id = :caid";
        $this->db->query($sql);
        foreach ($binds as $k => $v) $this->db->bind($k, $v);
        $result = $this->db->execute();

        // Si se aprueba, actualizar orden y limpiar cotización activa
        if ($result && $estado === 'APROBADA') {
            $this->db->query("SELECT orden_id FROM table_orden_cotizaciones_adicionales WHERE id = :caid");
            $this->db->bind(':caid', $cotizacionId);
            $ca = $this->db->single();
            
            if ($ca) {
                $this->db->query("UPDATE table_ordenes_servicio 
                                  SET cotizacion_adicional_activa_id = NULL,
                                      estado_aprobacion = 'APROBADA'
                                  WHERE id = :oid");
                $this->db->bind(':oid', $ca->orden_id);
                $this->db->execute();
            }
        }

        return $result;
    }

    /**
     * Sube adjunto a cotización adicional
     * @param int $cotizacionId
     * @param array $data
     * @return int|false
     */
    public function subirAdjuntoCotizacionAdicional($cotizacionId, $data) {
        $this->db->query("INSERT INTO table_orden_cotizaciones_adjuntos 
                          (cotizacion_adicional_id, nombre_archivo, ruta_archivo, mime_type, tamano_bytes, descripcion)
                          VALUES 
                          (:caid, :nombre, :ruta, :mime, :tamano, :desc)");
        $this->db->bind(':caid', $cotizacionId);
        $this->db->bind(':nombre', $data['nombre_archivo']);
        $this->db->bind(':ruta', $data['ruta_archivo']);
        $this->db->bind(':mime', $data['mime_type'] ?? null);
        $this->db->bind(':tamano', $data['tamano_bytes'] ?? null);
        $this->db->bind(':desc', $data['descripcion'] ? mb_strtoupper($data['descripcion'], 'UTF-8') : null);
        
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Obtiene detalle completo de orden para facturación (incluye repuestos y servicios)
     * @param int $ordenId
     * @return object|null
     */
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

    /**
     * Verifica si la orden tiene repuestos/items
     * @param int $ordenId
     * @return bool
     */
    public function tieneRepuestos($ordenId) {
        $this->db->query("SELECT COUNT(*) as total FROM table_orden_repuestos WHERE orden_id = :oid");
        $this->db->bind(':oid', $ordenId);
        return (int)$this->db->single()->total > 0;
    }

    /**
     * Obtiene órdenes que requieren aprobación (estado PENDIENTE o ENVIADA)
     * @return array
     */
    public function obtenerOrdenesPendientesAprobacion() {
        $this->db->query("SELECT os.*, c.nombre as cliente_nombre, c.email as cliente_email,
                                 v.marca, v.modelo
                          FROM table_ordenes_servicio os
                          INNER JOIN table_clientes c ON os.cliente_id = c.id
                          INNER JOIN table_vehiculos v ON os.placa = v.placa
                          WHERE os.estado_aprobacion IN ('PENDIENTE', 'ENVIADA')
                          ORDER BY os.fecha_ingreso DESC");
        return $this->db->resultSet();
    }
}